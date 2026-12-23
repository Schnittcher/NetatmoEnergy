<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/data.php';

class NetatmoEnergySplitter extends IPSModuleStrict
{
    use NetatmoDataHelper;

    private const PARENT_DATA_ID = '{49AF9FD0-B49D-4E9B-BCDF-8FDBCC23E0B5}';
    private const CHILD_DATA_ID = '{CE473B2A-C23E-9561-BC09-6A09E286C22D}';
    private const CLOUD_MODULE = '{E09148EF-7EA2-AE8D-7244-5B0BB30F8534}';

    //Netatmo erlaubt 500 Anfragen je Stunde und Benutzer: 360 für den Status und 12 für die Zeitpläne bleiben darunter
    private const MIN_INTERVAL_STATUS = 10;
    private const MIN_INTERVAL_SCHEDULES = 300;

    //Werden mehrere Instanzen nacheinander angelegt, genügt eine gemeinsame Abfrage kurz danach
    private const REQUEST_DELAY = 2000;

    public function Create(): void
    {
        //Never delete this line!
        parent::Create();

        $this->RegisterPropertyString('HomeID', '');
        $this->RegisterPropertyInteger('UpdateInterval', 60);

        $this->RegisterTimer('NA_UpdateStatus', 0, 'NA_updateStatus($_IPS[\'TARGET\']);');
        $this->RegisterTimer('NA_UpdateSchedules', 0, 'NA_updateSchedules($_IPS[\'TARGET\']);');
    }

    public function GetCompatibleParents(): string
    {
        return json_encode(['type' => 'connect', 'moduleIDs' => [self::CLOUD_MODULE]]);
    }

    public function ApplyChanges(): void
    {
        //Never delete this line!
        parent::ApplyChanges();

        $this->SetStatus($this->ReadPropertyString('HomeID') === '' ? IS_INACTIVE : IS_ACTIVE);
        //Die erste Abfrage folgt sofort, danach gilt der eingestellte Abstand
        $this->SetTimerInterval('NA_UpdateStatus', min($this->getInterval(self::MIN_INTERVAL_STATUS), self::REQUEST_DELAY));
        $this->SetTimerInterval('NA_UpdateSchedules', min($this->getInterval(self::MIN_INTERVAL_SCHEDULES), self::REQUEST_DELAY));
    }

    public function updateStatus(): void
    {
        $this->restoreInterval('NA_UpdateStatus', self::MIN_INTERVAL_STATUS);
        $this->distribute('/homestatus');
    }

    public function updateSchedules(): void
    {
        $this->restoreInterval('NA_UpdateSchedules', self::MIN_INTERVAL_SCHEDULES);
        $this->distribute('/homesdata');
    }

    public function ForwardData(string $JSONString): string
    {
        $data = json_decode($JSONString, true);

        switch ($data['Function'] ?? '') {
            case 'updateSchedules':
                $this->updateSchedules();
                return '';
            case 'updateStatus':
                if ($this->ReadPropertyString('HomeID') !== '') {
                    $this->SetTimerInterval('NA_UpdateStatus', self::REQUEST_DELAY);
                }
                return '';
        }

        return json_encode($this->sendRequest(
            strval($data['Method'] ?? 'GET'),
            strval($data['Endpoint'] ?? ''),
            ['home_id' => $this->ReadPropertyString('HomeID')] + ($data['Params'] ?? [])
        ));
    }

    private function getInterval(int $Minimum): int
    {
        $interval = $this->ReadPropertyInteger('UpdateInterval');
        if ($interval <= 0 || $this->ReadPropertyString('HomeID') === '') {
            return 0;
        }
        return max($interval, $Minimum) * 1000;
    }

    private function restoreInterval(string $Timer, int $Minimum): void
    {
        $interval = $this->getInterval($Minimum);
        if ($this->GetTimerInterval($Timer) !== $interval) {
            $this->SetTimerInterval($Timer, $interval);
        }
    }

    private function distribute(string $Endpoint): void
    {
        if ($this->ReadPropertyString('HomeID') === '') {
            return;
        }
        $result = $this->getData($Endpoint, ['home_id' => $this->ReadPropertyString('HomeID')]);
        if (isset($result['error'])) {
            return;
        }
        $this->SendDataToChildren(json_encode(['DataID' => self::CHILD_DATA_ID, 'Buffer' => $result]));
    }
}
