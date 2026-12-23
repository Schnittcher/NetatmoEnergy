<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/data.php';
require_once __DIR__ . '/../libs/presentation.php';

class NetatmoEnergyDevice extends IPSModuleStrict
{
    use NetatmoDataHelper;
    use NetatmoPresentationHelper;

    private const PARENT_DATA_ID = '{2FD9D574-BB1D-EE43-6B7F-304C8940DBD9}';
    private const SPLITTER_MODULE = '{19718E4A-B0D5-21ED-2106-B48BB368C14E}';

    private const VARIABLES = [
        'firmware_revision' => 'Firmware Revision',
        'rf_strength'       => 'RF Strength',
        'wifi_strenght'     => 'Wifi Strength',
        'battery_level'     => 'Battery Level',
        'battery_state'     => 'Battery State',
        'bridge'            => 'Bridge',
        'reachable'         => 'Reachable',
        'boiler_status'     => 'Boiler Active'
    ];
    private const BATTERY_STATES = ['very_low', 'low', 'medium', 'high', 'full'];
    private const ERROR_UNREACHABLE = 6;

    public function Create(): void
    {
        //Never delete this line!
        parent::Create();

        $this->RegisterPropertyString('ModuleID', '');
    }

    public function GetCompatibleParents(): string
    {
        return json_encode(['type' => 'connect', 'moduleIDs' => [self::SPLITTER_MODULE]]);
    }

    public function ApplyChanges(): void
    {
        //Never delete this line!
        parent::ApplyChanges();

        //Nicht jedes Gerät kennt alle Werte: Variablen entstehen mit dem ersten Wert, vorhandene werden hier aktualisiert
        foreach (array_keys(self::VARIABLES) as $ident) {
            if ($this->variableExists($ident)) {
                $this->registerValue($ident);
            }
        }

        $this->SetReceiveDataFilter('.*modules.*');

        if ($this->ReadPropertyString('ModuleID') !== '') {
            $this->requestStatusUpdate();
        }
    }

    public function ReceiveData(string $JSONString): string
    {
        $body = json_decode($JSONString, true)['Buffer']['body'] ?? [];
        $moduleID = $this->ReadPropertyString('ModuleID');

        //homesdata enthält ebenfalls Geräte, aber keinen Status
        if (!isset($body['home']['modules'])) {
            return '';
        }

        //Ist das Relais ausgefallen, fehlen seine Geräte in der Antwort
        $reachable = false;
        foreach ($body['home']['modules'] as $module) {
            if (strval($module['id'] ?? '') === $moduleID) {
                $this->updateModule($module);
                //Relais melden keine Erreichbarkeit, bei ihnen zählt nur die Fehlerliste
                $reachable = boolval($module['reachable'] ?? true);
                break;
            }
        }
        foreach ($body['errors'] ?? [] as $error) {
            if (strval($error['id'] ?? '') === $moduleID && intval($error['code'] ?? 0) === self::ERROR_UNREACHABLE) {
                $reachable = false;
            }
        }
        $this->updateValue('reachable', $reachable);
        return '';
    }

    private function updateModule(array $Module): void
    {
        //Die Dokumentation schreibt rf_strenght und wifi_strenght, die API liefert rf_strength und wifi_strength
        $values = [
            'firmware_revision' => $Module['firmware_revision'] ?? null,
            'rf_strength'       => $Module['rf_strength'] ?? $Module['rf_strenght'] ?? null,
            'wifi_strenght'     => $Module['wifi_strength'] ?? $Module['wifi_strenght'] ?? null,
            'battery_level'     => $Module['battery_level'] ?? null
        ];
        foreach ($values as $ident => $value) {
            if ($value !== null) {
                $this->updateValue($ident, intval($value));
            }
        }
        foreach (['battery_state', 'bridge'] as $ident) {
            if (isset($Module[$ident])) {
                $this->updateValue($ident, strval($Module[$ident]));
            }
        }
        if (isset($Module['boiler_status'])) {
            $this->updateValue('boiler_status', boolval($Module['boiler_status']));
        }
    }

    private function updateValue(string $Ident, bool|int|string $Value): void
    {
        if (!$this->variableExists($Ident)) {
            $this->registerValue($Ident);
        }
        $this->SetValue($Ident, $Value);
    }

    private function registerValue(string $Ident): void
    {
        $name = $this->Translate(self::VARIABLES[$Ident]);
        $presentation = ['PRESENTATION' => VARIABLE_PRESENTATION_VALUE_PRESENTATION];
        switch ($Ident) {
            case 'reachable':
            case 'boiler_status':
                $this->RegisterVariableBoolean($Ident, $name, $this->getBooleanPresentation(), 0);
                break;
            case 'battery_state':
                $states = [];
                foreach (self::BATTERY_STATES as $state) {
                    $states[] = $this->getValueOption($state, $this->Translate($state));
                }
                $this->RegisterVariableString($Ident, $name, $presentation + ['OPTIONS' => json_encode($states)], 0);
                break;
            case 'bridge':
                $this->RegisterVariableString($Ident, $name, $presentation, 0);
                break;
            default:
                $presentation['THOUSANDS_SEPARATOR'] = '';
                if ($Ident === 'battery_level') {
                    $presentation['SUFFIX'] = ' mV';
                }
                $this->RegisterVariableInteger($Ident, $name, $presentation, 0);
        }
    }
}
