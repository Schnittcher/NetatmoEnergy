<?php

declare(strict_types=1);

class NetatmoEnergyCloud extends IPSModuleStrict
{
    private const OAUTH_IDENTIFIER = 'netatmo';
    private const OAUTH_URL = 'https://oauth.ipmagic.de';
    private const API_URL = 'https://api.netatmo.com/api';

    private const STATUS_AUTHORIZATION_EXPIRED = 201;

    //Fehlercodes der API: Access Token ungültig (2) oder abgelaufen (3)
    private const TOKEN_ERRORS = [2, 3];

    public function Create(): void
    {
        //Never delete this line!
        parent::Create();

        $this->RegisterAttributeString('Token', '');
        $this->RegisterOAuth(self::OAUTH_IDENTIFIER);
    }

    public function ApplyChanges(): void
    {
        //Never delete this line!
        parent::ApplyChanges();

        $this->SetStatus($this->ReadAttributeString('Token') === '' ? IS_INACTIVE : IS_ACTIVE);
    }

    public function ForwardData(string $JSONString): string
    {
        $data = json_decode($JSONString, true);
        return json_encode($this->callAPI(
            strval($data['Method'] ?? 'GET'),
            strval($data['Endpoint'] ?? ''),
            $data['Params'] ?? []
        ));
    }

    /**
     * This function will be called by the register button on the property page!
     */
    public function Register(): string
    {
        return self::OAUTH_URL . '/authorize/' . self::OAUTH_IDENTIFIER . '?username=' . urlencode(IPS_GetLicensee());
    }

    /**
     * Prüft die Verbindung zur Cloud und liefert das Ergebnis als Text.
     */
    public function RequestStatus(): string
    {
        $result = $this->callAPI('GET', '/homesdata', []);
        if (isset($result['error'])) {
            return $this->Translate('Connection failed:') . ' ' . $result['error']['message'];
        }
        return sprintf($this->Translate('Connection successful, %d home(s) found.'), count($result['body']['homes'] ?? []));
    }

    /**
     * This function will be called by the OAuth control. Visibility should be protected!
     */
    protected function ProcessOAuthData(): void
    {
        if (!isset($_GET['code'])) {
            echo $this->Translate('The authorization was not granted.');
            return;
        }

        $error = $this->requestToken(['code' => strval($_GET['code'])]);
        if ($error !== '') {
            echo $this->Translate('The registration failed:') . ' ' . htmlspecialchars($error);
            return;
        }
        echo $this->Translate('The registration was successful. You can close this window.');
    }

    private function callAPI(string $Method, string $Endpoint, array $Params): array
    {
        $url = self::API_URL . $Endpoint;
        if (count($Params) > 0) {
            $url .= '?' . http_build_query($Params);
        }

        $result = [];
        //Lehnt Netatmo den Access Token vor seinem Ablauf ab, wird einmal ein neuer geholt
        for ($attempt = 0; $attempt < 2; $attempt++) {
            $error = '';
            $token = $this->getAccessToken($error);
            if ($token === '') {
                return $this->buildError($error);
            }

            $response = $this->sendHTTP($Method, $url, '', ['Authorization: Bearer ' . $token, 'Accept: application/json']);
            $this->SendDebug($Method . ' ' . $Endpoint, 'HTTP ' . $response['code'] . ': ' . substr($response['body'], 0, 2000), 0);

            $result = $this->evaluateResponse($response);
            if (!in_array($result['error']['code'] ?? 0, self::TOKEN_ERRORS, true)) {
                break;
            }
            //Nur den abgelehnten Token verwerfen, ein paralleler Aufruf kann schon einen neuen geholt haben
            $this->discardAccessToken($token);
        }

        if (isset($result['error'])) {
            $this->LogMessage($Endpoint . ': ' . $result['error']['message'], KL_WARNING);
        }
        return $result;
    }

    private function evaluateResponse(array $Response): array
    {
        if ($Response['error'] !== '') {
            return $this->buildError($this->Translate('The Netatmo cloud is not reachable:') . ' ' . $Response['error']);
        }
        $result = json_decode($Response['body'], true);
        if (is_array($result) && isset($result['error'])) {
            $message = is_array($result['error']) ? strval($result['error']['message'] ?? '') : strval($result['error']);
            $code = is_array($result['error']) ? intval($result['error']['code'] ?? 0) : 0;
            return $this->buildError($message !== '' ? $message : 'HTTP ' . $Response['code'], $code);
        }
        if ($Response['code'] !== 200 || !is_array($result)) {
            return $this->buildError('HTTP ' . $Response['code']);
        }
        return $result;
    }

    private function buildError(string $Message, int $Code = 0): array
    {
        return ['error' => ['code' => $Code, 'message' => $Message]];
    }

    private function getAccessToken(string &$Error): string
    {
        //Netatmo macht den alten Refresh Token beim Erneuern sofort ungültig: nie zweimal gleichzeitig erneuern
        $lock = 'NetatmoEnergyCloud' . $this->InstanceID;
        if (!IPS_SemaphoreEnter($lock, 40000)) {
            $Error = $this->Translate('The access token could not be renewed.');
            return '';
        }
        try {
            $cached = json_decode($this->GetBuffer('AccessToken'), true);
            if (is_array($cached) && time() < $cached['Expires']) {
                return $cached['Token'];
            }

            $refreshToken = $this->ReadAttributeString('Token');
            if ($refreshToken === '') {
                $Error = $this->Translate('Please register with Netatmo first.');
                return '';
            }
            $Error = $this->requestToken(['refresh_token' => $refreshToken]);
            if ($Error !== '') {
                return '';
            }
            return json_decode($this->GetBuffer('AccessToken'), true)['Token'];
        } finally {
            IPS_SemaphoreLeave($lock);
        }
    }

    private function discardAccessToken(string $Token): void
    {
        $cached = json_decode($this->GetBuffer('AccessToken'), true);
        if (is_array($cached) && $cached['Token'] === $Token) {
            $this->SetBuffer('AccessToken', '');
        }
    }

    /**
     * Holt Access und Refresh Token über den OAuth-Dienst von Symcon. Liefert den Fehlertext oder einen leeren Text.
     */
    private function requestToken(array $Fields): string
    {
        $response = $this->sendHTTP(
            'POST',
            self::OAUTH_URL . '/access_token/' . self::OAUTH_IDENTIFIER,
            http_build_query($Fields),
            ['Content-Type: application/x-www-form-urlencoded']
        );
        $data = json_decode($response['body'], true);

        if ($response['error'] !== '' || !is_array($data) || !isset($data['access_token'], $data['expires_in'])) {
            $this->SendDebug('Token', 'HTTP ' . $response['code'] . ' ' . $response['error'], 0);
            //Nur eine eindeutige Ablehnung ändert den Status. Eine Störung soll die Abfrage nicht dauerhaft anhalten.
            if (in_array($response['code'], [400, 401], true) || ($data['error'] ?? '') === 'invalid_grant') {
                $this->SetStatus(self::STATUS_AUTHORIZATION_EXPIRED);
                return $this->Translate('Netatmo rejected the authorization. Please register again.');
            }
            return $this->Translate('The access token could not be renewed.');
        }

        if (isset($data['refresh_token'])) {
            $this->WriteAttributeString('Token', $data['refresh_token']);
        }
        $this->SetBuffer('AccessToken', json_encode([
            'Token'   => $data['access_token'],
            'Expires' => time() + intval($data['expires_in']) - 60
        ]));
        $this->SendDebug('Token', 'New access token, valid for ' . intval($data['expires_in']) . ' seconds', 0);
        if ($this->GetStatus() !== IS_ACTIVE) {
            $this->SetStatus(IS_ACTIVE);
        }
        return '';
    }

    private function sendHTTP(string $Method, string $URL, string $Content, array $Header): array
    {
        $ch = curl_init($URL);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_HTTPHEADER     => $Header
        ]);
        if ($Method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $Content);
        }
        $body = curl_exec($ch);
        return [
            'code'  => intval(curl_getinfo($ch, CURLINFO_HTTP_CODE)),
            'body'  => is_string($body) ? $body : '',
            'error' => curl_error($ch)
        ];
    }
}
