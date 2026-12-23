# Netatmo Energy Cloud
Stellt die Verbindung zur Netatmo-Cloud her. Die Anmeldung läuft über OAuth, das Passwort des Netatmo-Kontos wird nicht gespeichert.

## Inhaltsverzeichnis
- [Netatmo Energy Cloud](#netatmo-energy-cloud)
  - [Inhaltsverzeichnis](#inhaltsverzeichnis)
  - [1. Konfiguration](#1-konfiguration)
  - [2. Variablen](#2-variablen)
  - [3. Funktionen](#3-funktionen)
  - [4. Spenden](#4-spenden)
  - [5. Lizenz](#5-lizenz)

## 1. Konfiguration

Keine Einstellungsmöglichkeiten vorhanden.

Mit der Schaltfläche "Registrieren" wird das Netatmo-Konto verbunden. "Verbindung testen" fragt die Cloud ab und zeigt das Ergebnis an.

Status | Bedeutung
------------ | ----------------
Noch nicht registriert | Es wurde noch kein Netatmo-Konto verbunden.
Bei Netatmo registriert | Die Verbindung ist eingerichtet.
Netatmo hat die Anmeldung abgelehnt | Die Anmeldung ist abgelaufen oder wurde widerrufen. Bitte erneut registrieren.

## 2. Variablen

Keine Variablen vorhanden.

## 3. Funktionen

`string NA_RequestStatus(integer $InstanzID);`
Prüft die Verbindung zur Cloud und liefert das Ergebnis als Text.

## 4. Spenden

Dieses Modul ist für die nicht kommerzielle Nutzung kostenlos, Schenkungen als Unterstützung für den Autor werden hier akzeptiert:

[![PayPal](https://img.shields.io/badge/PayPal-Spenden-00457C?logo=paypal&logoColor=white&style=for-the-badge)](https://www.paypal.com/donate?hosted_button_id=EK4JRP87XLSHW) [![Amazon Wunschzettel](https://img.shields.io/badge/Amazon-Wunschzettel-FF9900?logo=amazon&logoColor=white&style=for-the-badge)](https://www.amazon.de/hz/wishlist/ls/3JVWED9SZMDPK?ref_=wl_share)

## 5. Lizenz

[CC BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/)
