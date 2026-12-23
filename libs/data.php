<?php

declare(strict_types=1);

/**
 * Anfragen an die übergeordnete Instanz. Die Klasse legt mit der Konstante PARENT_DATA_ID fest, ob sie mit der Cloud
 * oder mit dem Splitter spricht. Der Splitter ergänzt die home_id selbst.
 */
trait NetatmoDataHelper
{
    private function getData(string $Endpoint, array $Params = []): array
    {
        return $this->sendRequest('GET', $Endpoint, $Params);
    }

    private function postData(string $Endpoint, array $Params = []): array
    {
        return $this->sendRequest('POST', $Endpoint, $Params);
    }

    /**
     * Liefert die Antwort der API. Im Fehlerfall enthält sie immer error.message, so wie Netatmo Fehler meldet.
     */
    private function sendRequest(string $Method, string $Endpoint, array $Params): array
    {
        if (!$this->HasActiveParent()) {
            return ['error' => ['message' => $this->Translate('The parent instance is not active.')]];
        }

        $response = $this->SendDataToParent(json_encode([
            'DataID'   => self::PARENT_DATA_ID,
            'Method'   => $Method,
            'Endpoint' => $Endpoint,
            'Params'   => (object) $Params
        ]));
        $result = is_string($response) ? json_decode($response, true) : null;
        if (!is_array($result)) {
            $result = ['error' => ['message' => $this->Translate('No valid response was received.')]];
        }
        if (isset($result['error'])) {
            $this->SendDebug($Method . ' ' . $Endpoint, 'Error: ' . $this->getError($result), 0);
        }
        return $result;
    }

    /**
     * Bittet den Splitter um eine baldige Statusabfrage, damit neue Instanzen nicht auf den nächsten Abruf warten.
     */
    private function requestStatusUpdate(): void
    {
        if (IPS_GetKernelRunlevel() === KR_READY && $this->HasActiveParent()) {
            $this->SendDataToParent(json_encode(['DataID' => self::PARENT_DATA_ID, 'Function' => 'updateStatus']));
        }
    }

    private function getError(array $Result): string
    {
        return strval($Result['error']['message'] ?? '');
    }
}
