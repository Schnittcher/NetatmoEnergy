# Netatmo Energy Home
Stellt den Zeitplan und den Modus für das ganze Zuhause ein. Die Instanz wird über den Konfigurator angelegt.

## Inhaltsverzeichnis
- [Netatmo Energy Home](#netatmo-energy-home)
  - [Inhaltsverzeichnis](#inhaltsverzeichnis)
  - [1. Konfiguration](#1-konfiguration)
  - [2. Variablen](#2-variablen)
  - [3. Funktionen](#3-funktionen)
  - [4. Spenden](#4-spenden)
  - [5. Lizenz](#5-lizenz)

## 1. Konfiguration

Keine Einstellungsmöglichkeiten vorhanden.

## 2. Variablen

Variable | Ident | Typ | Beschreibung
------------ | ------------ | ------------ | ----------------
Modus | `Mode` | Ganzzahl | Modus des Zuhauses, steuerbar: 1 = Zeitplan, 2 = außer Haus, 3 = Frostschutz
Ende außer Haus und Frostschutz | `ModeEnd` | Ganzzahl (Unix-Zeitstempel) | So lange gelten außer Haus oder Frostschutz, steuerbar. Danach schaltet Netatmo zurück in den Zeitplan. Ohne Angabe (0, angezeigt als "-") bleibt der Modus, bis er geändert wird.
Zeitpläne | `Schedules` | Ganzzahl | Aktiver Heizplan, steuerbar. Der Wert ist die Position des Zeitplans in Netatmo. Beim Wechsel wird das Zuhause in den Modus Zeitplan geschaltet.

## 3. Funktionen

`void NA_updateSchedules(integer $InstanzID);`
Fragt die Zeitpläne und den Modus des Zuhauses sofort ab.

`RequestAction($VariablenID, $Wert);`
Schaltet den Modus oder den Zeitplan, zum Beispiel `RequestAction(12345, 2);`.

Das Ende lässt sich vor oder nach dem Wechsel des Modus einstellen:
- Im Zeitplan wird es vorgemerkt und beim nächsten Wechsel auf außer Haus oder Frostschutz mitgeschickt.
- Ist einer der beiden Modi schon aktiv, gilt das neue Ende sofort.
- Beim Wechsel zurück in den Zeitplan wird es gelöscht.

Beispiel für 14 Tage Urlaub, 12345 ist die Variable für das Ende, 23456 der Modus:
```php
RequestAction(12345, strtotime('+14 days'));
RequestAction(23456, 2);
```

## 4. Spenden

Dieses Modul ist für die nicht kommerzielle Nutzung kostenlos, Schenkungen als Unterstützung für den Autor werden hier akzeptiert:

[![PayPal](https://img.shields.io/badge/PayPal-Spenden-00457C?logo=paypal&logoColor=white&style=for-the-badge)](https://www.paypal.com/donate?hosted_button_id=EK4JRP87XLSHW) [![Amazon Wunschzettel](https://img.shields.io/badge/Amazon-Wunschzettel-FF9900?logo=amazon&logoColor=white&style=for-the-badge)](https://www.amazon.de/hz/wishlist/ls/3JVWED9SZMDPK?ref_=wl_share)

## 5. Lizenz

[CC BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/)
