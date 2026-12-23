# Netatmo Energy Room
Zeigt die Werte eines Raums und stellt dessen Temperatur und Modus ein. Die Instanz wird über den Konfigurator angelegt.

## Inhaltsverzeichnis
- [Netatmo Energy Room](#netatmo-energy-room)
  - [Inhaltsverzeichnis](#inhaltsverzeichnis)
  - [1. Konfiguration](#1-konfiguration)
  - [2. Variablen](#2-variablen)
  - [3. Funktionen](#3-funktionen)
  - [4. Spenden](#4-spenden)
  - [5. Lizenz](#5-lizenz)

## 1. Konfiguration

Feld | Beschreibung
------------ | ----------------
Raum ID | Die ID des Raums, wird vom Konfigurator gefüllt.
Dauer für Manuell und Max | So viele Minuten gilt eine manuell eingestellte Temperatur oder der Modus Max, zum Beispiel 120. Danach folgt der Raum wieder dem Zuhause. Bei 0 gilt die Standarddauer aus dem Netatmo-Konto. Die Dauer wirkt nur beim Schalten über Symcon und erst ab der nächsten Änderung.

## 2. Variablen

Variable | Ident | Typ | Beschreibung
------------ | ------------ | ------------ | ----------------
Gemessene Temperatur | `measured_temperature` | Kommazahl (°C) | Gemessene Temperatur im Raum
Soll Temperatur | `setpoint_temperature` | Kommazahl (°C) | Solltemperatur, steuerbar. Eine Änderung schaltet den Raum in den Modus Manuell.
Modus | `setpoint_mode` | Ganzzahl | 1 = Manuell, 2 = Zuhause (folgt dem Modus des Zuhauses), 3 = Max, 4 = Aus, 5 = Zeitplan, 6 = außer Haus, 7 = Frostschutz. Einstellbar sind nur 1 bis 3, die übrigen meldet Netatmo.
Restzeit manuell | `remaining_time` | Ganzzahl (min) | So lange gelten Manuell oder Max noch, danach folgt der Raum wieder dem Zuhause. Wird bei jeder Statusabfrage aktualisiert. 0 in allen anderen Modi oder wenn Netatmo keine Endzeit meldet.
Erreichbar | `reachable` | Ja/Nein | Mindestens ein Gerät im Raum ist erreichbar. "Nein" auch, wenn Netatmo den Raum nicht mehr meldet.
Vorausschauendes Heizen | `anticipating` | Ja/Nein | Es wird bereits geheizt, damit die nächste Solltemperatur rechtzeitig erreicht ist
Geöffnete Fenster | `open_windows` | Ja/Nein | Ein offenes Fenster wurde erkannt
Heizanforderung | `heating_power_request` | Ganzzahl (%) | Angeforderte Heizleistung. Entsteht nur bei Räumen, die den Wert melden.

## 3. Funktionen

`RequestAction($VariablenID, $Wert);`
Stellt die Temperatur oder den Modus ein, zum Beispiel `RequestAction(12345, 20.5);`.

## 4. Spenden

Dieses Modul ist für die nicht kommerzielle Nutzung kostenlos, Schenkungen als Unterstützung für den Autor werden hier akzeptiert:

[![PayPal](https://img.shields.io/badge/PayPal-Spenden-00457C?logo=paypal&logoColor=white&style=for-the-badge)](https://www.paypal.com/donate?hosted_button_id=EK4JRP87XLSHW) [![Amazon Wunschzettel](https://img.shields.io/badge/Amazon-Wunschzettel-FF9900?logo=amazon&logoColor=white&style=for-the-badge)](https://www.amazon.de/hz/wishlist/ls/3JVWED9SZMDPK?ref_=wl_share)

## 5. Lizenz

[CC BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/)
