<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/data.php';

class NetatmoEnergyHome extends IPSModuleStrict
{
    use NetatmoDataHelper;

    private const PARENT_DATA_ID = '{2FD9D574-BB1D-EE43-6B7F-304C8940DBD9}';
    private const SPLITTER_MODULE = '{19718E4A-B0D5-21ED-2106-B48BB368C14E}';

    private const MODES = ['schedule' => 1, 'away' => 2, 'hg' => 3];
    //Nur diese Modi können ein Ende haben, danach folgt das Zuhause wieder dem Zeitplan
    private const TIMED_MODES = ['away', 'hg'];

    public function Create(): void
    {
        //Never delete this line!
        parent::Create();

        $this->RegisterAttributeString('Schedules', '');
    }

    public function GetCompatibleParents(): string
    {
        return json_encode(['type' => 'connect', 'moduleIDs' => [self::SPLITTER_MODULE]]);
    }

    public function ApplyChanges(): void
    {
        //Never delete this line!
        parent::ApplyChanges();

        $this->registerSchedules();
        $modes = [];
        foreach (self::MODES as $mode => $value) {
            $modes[] = $this->getOption($value, $this->Translate($mode));
        }
        $this->RegisterVariableInteger('Mode', $this->Translate('Mode'), [
            'PRESENTATION' => VARIABLE_PRESENTATION_ENUMERATION,
            'ICON'         => 'heat',
            'OPTIONS'      => json_encode($modes)
        ], 0);

        $this->RegisterVariableInteger('ModeEnd', $this->Translate('End of Away and Frost Guard'), [
            'PRESENTATION'    => VARIABLE_PRESENTATION_DATE_TIME,
            'DATE'            => 1,
            'MONTH_TEXT'      => false,
            'DAY_OF_THE_WEEK' => false,
            'TIME'            => 1
        ], 0);

        $this->EnableAction('Schedules');
        $this->EnableAction('Mode');
        $this->EnableAction('ModeEnd');

        $this->SetReceiveDataFilter('.*homes.*');

        if (IPS_GetKernelRunlevel() === KR_READY && $this->HasActiveParent()) {
            $this->RegisterOnceTimer('InitialUpdate', 'NA_updateSchedules($_IPS[\'TARGET\']);');
        }
    }

    public function RequestAction(string $Ident, mixed $Value): void
    {
        switch ($Ident) {
            case 'Schedules':
                $schedules = $this->getSchedules();
                if (!isset($schedules[$Value]['id'])) {
                    echo $this->Translate('The schedule does not exist.');
                    return;
                }
                $result = $this->postData('/switchhomeschedule', ['schedule_id' => $schedules[$Value]['id']]);
                //Ein Zeitplan wirkt nur im Modus Zeitplan, sonst bliebe das Haus auf Abwesend oder Frostschutz
                if (!isset($result['error']) && $this->GetValue('Mode') !== self::MODES['schedule']) {
                    $result = $this->setMode('schedule', 0);
                }
                if (isset($result['error'])) {
                    echo $this->getError($result);
                    return;
                }
                $this->SetValue('Schedules', $Value);
                break;
            case 'Mode':
                $mode = array_search($Value, self::MODES, true);
                if ($mode === false) {
                    echo $this->Translate('This mode can not be set');
                    return;
                }
                $result = $this->setMode($mode, $this->GetValue('ModeEnd'));
                if (isset($result['error'])) {
                    echo $this->getError($result);
                }
                break;
            case 'ModeEnd':
                if ($Value !== 0 && $Value <= time()) {
                    echo $this->Translate('The end must be in the future.');
                    return;
                }
                $mode = array_search($this->GetValue('Mode'), self::MODES, true);
                if (!in_array($mode, self::TIMED_MODES, true)) {
                    //Im Zeitplan gibt es kein Ende, der Wert gilt für den nächsten Wechsel
                    $this->SetValue('ModeEnd', $Value);
                    return;
                }
                $result = $this->setMode($mode, $Value);
                if (isset($result['error'])) {
                    echo $this->getError($result);
                }
                break;
            default:
                throw new Exception('Invalid Ident');
        }
    }

    public function ReceiveData(string $JSONString): string
    {
        $home = json_decode($JSONString, true)['Buffer']['body']['homes'][0] ?? null;
        if (!is_array($home)) {
            return '';
        }

        //Der Wert der Variable ist die Position in der Antwort von Netatmo. Andere Zeitpläne (zum Beispiel Kühlung) fallen weg.
        $schedules = [];
        $selected = null;
        foreach ($home['schedules'] ?? [] as $index => $schedule) {
            if (($schedule['type'] ?? 'therm') !== 'therm') {
                continue;
            }
            $schedules[$index] = ['name' => strval($schedule['name'] ?? $index), 'id' => strval($schedule['id'] ?? '')];
            if ($schedule['selected'] ?? false) {
                $selected = $index;
            }
        }

        if (count($schedules) > 0) {
            $encoded = json_encode($schedules);
            if ($encoded !== $this->ReadAttributeString('Schedules')) {
                $this->WriteAttributeString('Schedules', $encoded);
                $this->registerSchedules();
            }
        }
        if ($selected !== null) {
            $this->SetValue('Schedules', $selected);
        }
        $this->SendDebug('Mode', json_encode(array_filter($home, fn (string $Key): bool => str_starts_with($Key, 'therm_'), ARRAY_FILTER_USE_KEY)), 0);
        if (isset(self::MODES[$home['therm_mode'] ?? ''])) {
            $this->updateMode($home['therm_mode']);
        }
        return '';
    }

    public function updateSchedules(): void
    {
        if (!$this->HasActiveParent()) {
            return;
        }
        $this->SendDataToParent(json_encode(['DataID' => self::PARENT_DATA_ID, 'Function' => 'updateSchedules']));
    }

    private function setMode(string $Mode, int $End): array
    {
        $params = ['mode' => $Mode];
        if (!in_array($Mode, self::TIMED_MODES, true) || $End <= time()) {
            $End = 0;
        }
        if ($End > 0) {
            $params['endtime'] = $End;
        }
        $result = $this->postData('/setthermmode', $params);
        if (!isset($result['error'])) {
            $this->SetValue('Mode', self::MODES[$Mode]);
            $this->SetValue('ModeEnd', $End);
        }
        return $result;
    }

    private function updateMode(string $Mode): void
    {
        //Das Ende gilt nur bis zur Rückkehr in den Zeitplan. Ein im Zeitplan vorgemerktes Ende bleibt erhalten.
        if ($Mode === 'schedule' && $this->GetValue('Mode') !== self::MODES['schedule']) {
            $this->SetValue('ModeEnd', 0);
        }
        $this->SetValue('Mode', self::MODES[$Mode]);
    }

    private function registerSchedules(): void
    {
        $options = [];
        foreach ($this->getSchedules() as $index => $schedule) {
            $options[] = $this->getOption($index, $schedule['name']);
        }
        $this->RegisterVariableInteger('Schedules', $this->Translate('Schedules'), [
            'PRESENTATION' => VARIABLE_PRESENTATION_ENUMERATION,
            'ICON'         => 'calendar-days',
            'OPTIONS'      => json_encode($options)
        ], 0);
    }

    private function getSchedules(): array
    {
        $schedules = json_decode($this->ReadAttributeString('Schedules'), true);
        return is_array($schedules) ? $schedules : [];
    }

    private function getOption(int $Value, string $Caption): array
    {
        return ['Value' => $Value, 'Caption' => $Caption, 'IconActive' => false, 'IconValue' => '', 'Color' => -1];
    }
}
