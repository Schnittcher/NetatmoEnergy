<?php

declare(strict_types=1);

trait NetatmoPresentationHelper
{
    private function getBooleanPresentation(): array
    {
        return [
            'PRESENTATION' => VARIABLE_PRESENTATION_VALUE_PRESENTATION,
            'OPTIONS'      => json_encode([
                $this->getValueOption(false, $this->Translate('No')),
                $this->getValueOption(true, $this->Translate('Yes'))
            ])
        ];
    }

    private function getValueOption(bool|string $Value, string $Caption): array
    {
        return [
            'Value'              => $Value,
            'Caption'            => $Caption,
            'IconActive'         => false,
            'IconValue'          => '',
            'ColorActive'        => false,
            'ColorValue'         => -1,
            'ContentColorActive' => false,
            'ContentColorValue'  => -1
        ];
    }

    private function variableExists(string $Ident): bool
    {
        return @IPS_GetObjectIDByIdent($Ident, $this->InstanceID) !== false;
    }
}
