<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/data.php';

class NetatmoEnergyDiscovery extends IPSModuleStrict
{
    use NetatmoDataHelper;

    private const PARENT_DATA_ID = '{49AF9FD0-B49D-4E9B-BCDF-8FDBCC23E0B5}';
    private const CLOUD_MODULE = '{E09148EF-7EA2-AE8D-7244-5B0BB30F8534}';
    private const SPLITTER_MODULE = '{19718E4A-B0D5-21ED-2106-B48BB368C14E}';
    private const CONFIGURATOR_MODULE = '{0F90DCFC-B606-4D94-A579-49AD85AC5A78}';

    public function GetCompatibleParents(): string
    {
        return json_encode(['type' => 'connect', 'moduleIDs' => [self::CLOUD_MODULE]]);
    }

    public function GetConfigurationForm(): string
    {
        $form = json_decode(file_get_contents(__DIR__ . '/form.json'), true);

        $result = $this->getData('/homesdata');
        if (isset($result['error'])) {
            $form['actions'][0]['caption'] = $this->getError($result);
            $form['actions'][0]['visible'] = true;
            return json_encode($form);
        }

        $values = [];
        foreach ($result['body']['homes'] ?? [] as $home) {
            $homeID = strval($home['id']);
            $name = strval($home['name'] ?? $homeID);
            $values[] = [
                'name'       => $name,
                'home'       => $name,
                'country'    => strval($home['country'] ?? '-'),
                'rooms'      => strval(count($home['rooms'] ?? [])),
                'devices'    => strval(count($home['modules'] ?? [])),
                'instanceID' => $this->searchHome($homeID),
                'create'     => [
                    [
                        'moduleID'      => self::CONFIGURATOR_MODULE,
                        'configuration' => ['HomeID' => $homeID]
                    ],
                    [
                        'moduleID'      => self::SPLITTER_MODULE,
                        'configuration' => ['HomeID' => $homeID]
                    ],
                    [
                        'moduleID'      => self::CLOUD_MODULE,
                        'configuration' => new stdClass()
                    ]
                ]
            ];
        }
        $form['actions'][1]['values'] = $values;
        return json_encode($form);
    }

    private function searchHome(string $HomeID): int
    {
        foreach (IPS_GetInstanceListByModuleID(self::CONFIGURATOR_MODULE) as $instanceID) {
            if (IPS_GetProperty($instanceID, 'HomeID') === $HomeID) {
                return $instanceID;
            }
        }
        return 0;
    }
}
