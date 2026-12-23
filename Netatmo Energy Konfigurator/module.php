<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/data.php';

class NetatmoEnergyKonfigurator extends IPSModuleStrict
{
    use NetatmoDataHelper;

    private const PARENT_DATA_ID = '{2FD9D574-BB1D-EE43-6B7F-304C8940DBD9}';
    private const CLOUD_MODULE = '{E09148EF-7EA2-AE8D-7244-5B0BB30F8534}';
    private const SPLITTER_MODULE = '{19718E4A-B0D5-21ED-2106-B48BB368C14E}';
    private const HOME_MODULE = '{C945480C-F0C3-3D03-A8F1-7651B5C747BF}';
    private const ROOM_MODULE = '{FB29D1C4-26CF-4F36-9ED2-EDDEA87977DC}';
    private const DEVICE_MODULE = '{77923143-C6A1-DD4E-BD0D-5BD7187729F3}';

    //Heizungsgeräte laut Netatmo-Doku. Das Konto liefert auch Kameras, Rauchmelder und Wetterstationen, für die gibt es keine Werte.
    private const ENERGY_TYPES = ['NAPlug', 'NATherm1', 'NRV', 'OTH', 'OTM', 'BNS', 'NTG', 'NTE', 'NTDC'];

    //IDs der Zeilen im Baum, die Räume zählen ab ROW_FIRST_ROOM
    private const ROW_ROOMS = 1;
    private const ROW_UNSORTED = 2;
    private const ROW_HOME = 3;
    private const ROW_FIRST_ROOM = 10;

    public function Create(): void
    {
        //Never delete this line!
        parent::Create();

        $this->RegisterPropertyString('HomeID', '');
    }

    public function GetCompatibleParents(): string
    {
        return json_encode([
            'type'    => 'connect',
            'modules' => [
                [
                    'moduleID'      => self::SPLITTER_MODULE,
                    'configuration' => ['HomeID' => $this->ReadPropertyString('HomeID')]
                ]
            ]
        ]);
    }

    public function ApplyChanges(): void
    {
        //Never delete this line!
        parent::ApplyChanges();

        $this->SetStatus($this->ReadPropertyString('HomeID') === '' ? IS_INACTIVE : IS_ACTIVE);
    }

    public function GetConfigurationForm(): string
    {
        $form = json_decode(file_get_contents(__DIR__ . '/form.json'), true);
        if ($this->ReadPropertyString('HomeID') === '') {
            $form['actions'][0]['caption'] = $this->Translate('The Home ID is missing. Please create the configurator with the Netatmo Energy Discovery.');
            $form['actions'][0]['visible'] = true;
            return json_encode($form);
        }

        $result = $this->getData('/homesdata');
        $home = $result['body']['homes'][0] ?? null;
        if ($home === null) {
            $error = $this->getError($result);
            $form['actions'][0]['caption'] = $error !== '' ? $error : $this->Translate('The home was not found.');
            $form['actions'][0]['visible'] = true;
            return json_encode($form);
        }

        $form['actions'][1]['values'] = $this->getValues($home);
        return json_encode($form);
    }

    public function ReceiveData(string $JSONString): string
    {
        //Der Splitter verteilt den Status an alle Instanzen, der Konfigurator braucht ihn nicht
        return '';
    }

    private function getValues(array $Home): array
    {
        $homes = $this->getInstances(self::HOME_MODULE);
        $rooms = $this->getInstances(self::ROOM_MODULE, 'RoomID');
        $devices = $this->getInstances(self::DEVICE_MODULE, 'ModuleID');

        $values = [
            $this->getRow($this->Translate('Rooms')) + ['id' => self::ROW_ROOMS],
            $this->getRow($this->Translate('Home')) + [
                'id'         => self::ROW_HOME,
                'instanceID' => $this->takeInstance($homes),
                'create'     => $this->getCreate(self::HOME_MODULE, [])
            ]
        ];

        $modules = $this->getEnergyModules($Home['modules'] ?? []);
        $heatedRooms = array_map(fn (array $Module): string => strval($Module['room_id'] ?? ''), $modules);

        $rows = [];
        foreach ($Home['rooms'] ?? [] as $index => $room) {
            $roomID = strval($room['id']);
            if (!in_array($roomID, $heatedRooms, true)) {
                continue;
            }
            $rows[$roomID] = self::ROW_FIRST_ROOM + $index;
            $values[] = $this->getRow(strval($room['name'] ?? $roomID)) + [
                'parent'     => self::ROW_ROOMS,
                'id'         => $rows[$roomID],
                'instanceID' => $this->takeInstance($rooms, $roomID),
                'create'     => $this->getCreate(self::ROOM_MODULE, ['RoomID' => $roomID])
            ];
        }

        foreach ($modules as $module) {
            $moduleID = strval($module['id']);
            $values[] = $this->getRow(strval($module['name'] ?? $moduleID), $moduleID, strval($module['type'] ?? '')) + [
                'parent'     => $rows[strval($module['room_id'] ?? '')] ?? self::ROW_UNSORTED,
                'instanceID' => $this->takeInstance($devices, $moduleID),
                'create'     => $this->getCreate(self::DEVICE_MODULE, ['ModuleID' => $moduleID])
            ];
        }

        //Übrige Instanzen am eigenen Splitter bleiben sichtbar, auch wenn Netatmo sie nicht mehr meldet
        foreach (array_keys($homes) as $instanceID) {
            $values[] = $this->getRow(IPS_GetName($instanceID)) + ['instanceID' => $instanceID];
        }
        foreach (array_keys($rooms) as $instanceID) {
            $values[] = $this->getRow(IPS_GetName($instanceID)) + ['parent' => self::ROW_ROOMS, 'instanceID' => $instanceID];
        }
        foreach ($devices as $instanceID => $moduleID) {
            $values[] = $this->getRow(IPS_GetName($instanceID), $moduleID) + ['parent' => self::ROW_UNSORTED, 'instanceID' => $instanceID];
        }

        //Der Eintrag für Geräte ohne Raum erscheint nur, wenn es solche Geräte gibt
        if (in_array(self::ROW_UNSORTED, array_column($values, 'parent'), true)) {
            array_unshift($values, $this->getRow($this->Translate('Unsorted')) + ['id' => self::ROW_UNSORTED]);
        }
        return $values;
    }

    /**
     * Heizungsgeräte und alles, was an einem Heizungs-Gateway hängt.
     */
    private function getEnergyModules(array $Modules): array
    {
        $types = array_column($Modules, 'type', 'id');
        return array_values(array_filter($Modules, function (array $Module) use ($types): bool
        {
            return in_array($Module['type'] ?? '', self::ENERGY_TYPES, true)
                || in_array($types[$Module['bridge'] ?? ''] ?? '', self::ENERGY_TYPES, true);
        }));
    }

    private function getRow(string $Name, string $DeviceID = '', string $Type = ''): array
    {
        return [
            'name'        => $Name,
            'DisplayName' => $Name,
            'DeviceID'    => $DeviceID,
            'hwtype'      => $Type
        ];
    }

    private function getCreate(string $ModuleID, array $Configuration): array
    {
        return [
            [
                'moduleID'      => $ModuleID,
                'configuration' => (object) $Configuration
            ],
            [
                'moduleID'      => self::SPLITTER_MODULE,
                'configuration' => ['HomeID' => $this->ReadPropertyString('HomeID')]
            ],
            [
                'moduleID'      => self::CLOUD_MODULE,
                'configuration' => new stdClass()
            ]
        ];
    }

    /**
     * Instanzen am Splitter dieses Konfigurators, als Instanz-ID => Wert der Eigenschaft.
     */
    private function getInstances(string $ModuleID, string $Property = ''): array
    {
        $splitterID = IPS_GetInstance($this->InstanceID)['ConnectionID'];
        $instances = [];
        foreach (IPS_GetInstanceListByModuleID($ModuleID) as $instanceID) {
            if (IPS_GetInstance($instanceID)['ConnectionID'] === $splitterID) {
                $instances[$instanceID] = $Property === '' ? '' : strval(IPS_GetProperty($instanceID, $Property));
            }
        }
        return $instances;
    }

    /**
     * Sucht die passende Instanz und nimmt sie aus der Liste, übrig bleiben die ohne Eintrag bei Netatmo.
     */
    private function takeInstance(array &$Instances, string $Value = ''): int
    {
        $instanceID = array_search($Value, $Instances, true);
        if ($instanceID === false) {
            return 0;
        }
        unset($Instances[$instanceID]);
        return $instanceID;
    }
}
