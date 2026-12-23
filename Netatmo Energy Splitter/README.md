# Netatmo Energy Splitter
Verbindet die Cloud mit den Instanzen eines Zuhauses und fragt den Status in einem festen Abstand ab. Die Instanz wird über die Discovery oder den Konfigurator angelegt.

## Inhaltsverzeichnis
- [Netatmo Energy Splitter](#netatmo-energy-splitter)
  - [Inhaltsverzeichnis](#inhaltsverzeichnis)
  - [1. Konfiguration](#1-konfiguration)
  - [2. Variablen](#2-variablen)
  - [3. Funktionen](#3-funktionen)
  - [4. Spenden](#4-spenden)
  - [5. Lizenz](#5-lizenz)

## 1. Konfiguration

Feld | Beschreibung
------------ | ----------------
Home ID | Die ID des Zuhauses, wird beim Anlegen gefüllt.
Abfrageabstand | Abstand der Statusabfrage in Sekunden, Standard 60. 0 schaltet die Abfrage aus, dann kommen keine Werte an.

Netatmo erlaubt 500 Anfragen je Stunde und Benutzer. Der Status der Räume und Geräte wird deshalb höchstens alle 10 Sekunden abgefragt, Zeitpläne und Modus des Zuhauses höchstens alle 5 Minuten. Kleinere Werte werden angehoben. Bei mehreren Häusern in einem Konto den Abstand entsprechend größer wählen.

## 2. Variablen

Keine Variablen vorhanden.

## 3. Funktionen

`void NA_updateStatus(integer $InstanzID);`
Fragt den Status der Räume und Geräte sofort ab.

`void NA_updateSchedules(integer $InstanzID);`
Fragt die Zeitpläne und den Modus des Zuhauses sofort ab.

## 4. Spenden

Dieses Modul ist für die nicht kommerzielle Nutzung kostenlos, Schenkungen als Unterstützung für den Autor werden hier akzeptiert:

[![PayPal](https://img.shields.io/badge/PayPal-Spenden-00457C?logo=paypal&logoColor=white&style=for-the-badge)](https://www.paypal.com/donate?hosted_button_id=EK4JRP87XLSHW) [![Amazon Wunschzettel](https://img.shields.io/badge/Amazon-Wunschzettel-FF9900?logo=amazon&logoColor=white&style=for-the-badge)](https://www.amazon.de/hz/wishlist/ls/3JVWED9SZMDPK?ref_=wl_share)

## 5. Lizenz

[CC BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/)
