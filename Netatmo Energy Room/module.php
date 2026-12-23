<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/data.php';
require_once __DIR__ . '/../libs/presentation.php';

class NetatmoEnergyRoom extends IPSModuleStrict
{
    use NetatmoDataHelper;
    use NetatmoPresentationHelper;

    private const PARENT_DATA_ID = '{2FD9D574-BB1D-EE43-6B7F-304C8940DBD9}';
    private const SPLITTER_MODULE = '{19718E4A-B0D5-21ED-2106-B48BB368C14E}';

    private const MODES = ['manual' => 1, 'home' => 2, 'max' => 3, 'off' => 4, 'schedule' => 5, 'away' => 6, 'hg' => 7];
    //Die API kann einen Raum nur in diese Modi schalten, die übrigen meldet sie nur
    private const SETTABLE_MODES = ['manual', 'home', 'max'];
    //Diese Modi enden von selbst, danach folgt der Raum wieder dem Zuhause
    private const TIMED_MODES = ['manual', 'max'];

    public function Create(): void
    {
        //Never delete this line!
        parent::Create();

        $this->RegisterPropertyString('RoomID', '');
        $this->RegisterPropertyInteger('Duration', 0);
    }

    public function GetCompatibleParents(): string
    {
        return json_encode(['type' => 'connect', 'moduleIDs' => [self::SPLITTER_MODULE]]);
    }

    public function ApplyChanges(): void
    {
        //Never delete this line!
        parent::ApplyChanges();

        $this->RegisterVariableFloat('measured_temperature', $this->Translate('Measured Temperature'), [
            'PRESENTATION' => VARIABLE_PRESENTATION_VALUE_PRESENTATION,
            'USAGE_TYPE'   => 1,
            'SUFFIX'       => ' °C',
            'DIGITS'       => 1
        ], 0);
        $this->RegisterVariableFloat('setpoint_temperature', $this->Translate('Setpoint Temperature'), [
            'PRESENTATION'  => VARIABLE_PRESENTATION_SLIDER,
            'USAGE_TYPE'    => 0,
            'GRADIENT_TYPE' => 1,
            'MIN'           => 5,
            'MAX'           => 30,
            'STEP_SIZE'     => 0.5,
            'SUFFIX'        => ' °C',
            'DIGITS'        => 1
        ], 0);

        $modes = [];
        foreach (self::MODES as $mode => $value) {
            $modes[] = ['Value' => $value, 'Caption' => $this->Translate($mode), 'IconActive' => false, 'IconValue' => '', 'Color' => -1];
        }
        $this->RegisterVariableInteger('setpoint_mode', $this->Translate('Mode'), [
            'PRESENTATION' => VARIABLE_PRESENTATION_ENUMERATION,
            'ICON'         => 'heat',
            'OPTIONS'      => json_encode($modes)
        ], 0);
        $this->RegisterVariableInteger('remaining_time', $this->Translate('Remaining Time Manual'), [
            'PRESENTATION' => VARIABLE_PRESENTATION_VALUE_PRESENTATION,
            'SUFFIX'       => ' min'
        ], 0);
        $this->RegisterVariableBoolean('reachable', $this->Translate('Reachable'), $this->getBooleanPresentation(), 0);
        $this->RegisterVariableBoolean('anticipating', $this->Translate('Anticipating'), $this->getBooleanPresentation(), 0);
        $this->RegisterVariableBoolean('open_windows', $this->Translate('Open Windows'), $this->getBooleanPresentation(), 0);

        $this->EnableAction('setpoint_temperature');
        $this->EnableAction('setpoint_mode');

        $this->SetReceiveDataFilter('.*rooms.*');

        if ($this->ReadPropertyString('RoomID') !== '') {
            $this->requestStatusUpdate();
        }
    }

    public function RequestAction(string $Ident, mixed $Value): void
    {
        switch ($Ident) {
            case 'setpoint_mode':
                $mode = array_search($Value, self::MODES, true);
                if (!in_array($mode, self::SETTABLE_MODES, true)) {
                    echo $this->Translate('This mode can not be set');
                    return;
                }
                $params = [];
                if ($mode === 'manual') {
                    $temperature = $this->GetValue('setpoint_temperature');
                    //Vor der ersten Abfrage ist die Solltemperatur noch unbekannt
                    if ($temperature <= 0) {
                        echo $this->Translate('Please set a setpoint temperature first.');
                        return;
                    }
                    $params['temp'] = $temperature;
                }
                if ($this->setRoom($mode, $params)) {
                    $this->SetValue('setpoint_mode', $Value);
                }
                break;
            case 'setpoint_temperature':
                if ($this->setRoom('manual', ['temp' => $Value])) {
                    $this->SetValue('setpoint_mode', self::MODES['manual']);
                    $this->SetValue('setpoint_temperature', $Value);
                }
                break;
            default:
                throw new Exception('Invalid Ident');
        }
    }

    public function ReceiveData(string $JSONString): string
    {
        $rooms = json_decode($JSONString, true)['Buffer']['body']['home']['rooms'] ?? null;
        //homesdata enthält ebenfalls Räume, aber keinen Status
        if (!is_array($rooms)) {
            return '';
        }
        foreach ($rooms as $room) {
            if (strval($room['id'] ?? '') === $this->ReadPropertyString('RoomID')) {
                $this->updateRoom($room);
                return '';
            }
        }
        //Sind alle Geräte eines Raums ausgefallen, fehlt der Raum in der Antwort
        $this->SetValue('reachable', false);
        return '';
    }

    private function setRoom(string $Mode, array $Params): bool
    {
        //Ohne Endzeit gilt die Standarddauer aus dem Netatmo-Konto
        $duration = $this->ReadPropertyInteger('Duration');
        if ($duration > 0 && in_array($Mode, self::TIMED_MODES, true)) {
            $Params['endtime'] = time() + $duration * 60;
        }
        $result = $this->postData('/setroomthermpoint', ['room_id' => $this->ReadPropertyString('RoomID'), 'mode' => $Mode] + $Params);
        if (isset($result['error'])) {
            echo $this->getError($result);
            return false;
        }
        //Die Endzeit legt Netatmo fest, sie steht erst im Status
        $this->requestStatusUpdate();
        return true;
    }

    private function getRemainingTime(array $Room): int
    {
        if (!in_array($Room['therm_setpoint_mode'], self::TIMED_MODES, true)) {
            return 0;
        }
        return max(0, intval(ceil((intval($Room['therm_setpoint_end_time'] ?? 0) - time()) / 60)));
    }

    private function updateRoom(array $Room): void
    {
        //Nicht erreichbare Räume melden nur einen Teil der Werte, fehlende behalten ihren letzten Stand
        if (isset($Room['reachable'])) {
            $this->SetValue('reachable', boolval($Room['reachable']));
        }
        if (isset($Room['therm_measured_temperature'])) {
            $this->SetValue('measured_temperature', floatval($Room['therm_measured_temperature']));
        }
        if (isset($Room['therm_setpoint_temperature'])) {
            $this->SetValue('setpoint_temperature', floatval($Room['therm_setpoint_temperature']));
        }
        if (isset(self::MODES[$Room['therm_setpoint_mode'] ?? ''])) {
            $this->SetValue('setpoint_mode', self::MODES[$Room['therm_setpoint_mode']]);
            $this->SetValue('remaining_time', $this->getRemainingTime($Room));
        }
        if (isset($Room['anticipating'])) {
            $this->SetValue('anticipating', boolval($Room['anticipating']));
        }
        //Die Dokumentation nennt open_windows, die API liefert open_window
        $openWindow = $Room['open_window'] ?? $Room['open_windows'] ?? null;
        if ($openWindow !== null) {
            $this->SetValue('open_windows', boolval($openWindow));
        }
        //Nicht jeder Raum meldet eine Heizanforderung
        if (isset($Room['heating_power_request'])) {
            if (!$this->variableExists('heating_power_request')) {
                $this->RegisterVariableInteger('heating_power_request', $this->Translate('Heating Power Request'), [
                    'PRESENTATION' => VARIABLE_PRESENTATION_VALUE_PRESENTATION,
                    'SUFFIX'       => ' %',
                    'MIN'          => 0,
                    'MAX'          => 100
                ], 0);
            }
            $this->SetValue('heating_power_request', intval($Room['heating_power_request']));
        }
    }
}
