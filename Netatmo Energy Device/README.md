# Netatmo Energy Device
Zeigt die Werte eines Geräts, zum Beispiel Batterie und Signalstärke. Die Instanz wird über den Konfigurator angelegt.

## Inhaltsverzeichnis
- [Netatmo Energy Device](#netatmo-energy-device)
  - [Inhaltsverzeichnis](#inhaltsverzeichnis)
  - [1. Konfiguration](#1-konfiguration)
  - [2. Variablen](#2-variablen)
  - [3. Funktionen](#3-funktionen)
  - [4. Spenden](#4-spenden)
  - [5. Lizenz](#5-lizenz)

## 1. Konfiguration

Feld | Beschreibung
------------ | ----------------
Modul ID | Die ID des Geräts, wird vom Konfigurator gefüllt.

## 2. Variablen

Nicht jedes Gerät meldet alle Werte. Eine Variable entsteht, sobald Netatmo den Wert zum ersten Mal liefert.

Variable | Ident | Typ | Beschreibung
------------ | ------------ | ------------ | ----------------
Firmware Revision | `firmware_revision` | Ganzzahl | Firmware des Geräts
RF Stärke | `rf_strength` | Ganzzahl | Funksignal zum Relais: 60 = sehr gut, 70 = gut, 80 = mittel, 90 = schlecht
Wifi Stärke | `wifi_strenght` | Ganzzahl | WLAN-Signal des Relais: 56 = gut, 86 = schlecht
Batterie Level | `battery_level` | Ganzzahl (mV) | Batteriespannung
Batterie Status | `battery_state` | Text | `very_low`, `low`, `medium`, `high` oder `full`, wird übersetzt angezeigt
Bridge | `bridge` | Text | ID des Relais, mit dem das Gerät verbunden ist
Erreichbar | `reachable` | Ja/Nein | Das Gerät ist mit Netatmo verbunden. "Nein" auch, wenn Netatmo das Gerät nicht mehr meldet.
Kessel aktiv | `boiler_status` | Ja/Nein | Der Kessel heizt gerade. Entsteht nur bei Thermostaten.

## 3. Funktionen

Keine Funktionen vorhanden.

## 4. Spenden

Dieses Modul ist für die nicht kommerzielle Nutzung kostenlos, Schenkungen als Unterstützung für den Autor werden hier akzeptiert:

[![PayPal](https://img.shields.io/badge/PayPal-Spenden-00457C?logo=paypal&logoColor=white&style=for-the-badge)](https://www.paypal.com/donate?hosted_button_id=EK4JRP87XLSHW) [![Amazon Wunschzettel](https://img.shields.io/badge/Amazon-Wunschzettel-FF9900?logo=amazon&logoColor=white&style=for-the-badge)](https://www.amazon.de/hz/wishlist/ls/3JVWED9SZMDPK?ref_=wl_share)

## 5. Lizenz

[CC BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/)
