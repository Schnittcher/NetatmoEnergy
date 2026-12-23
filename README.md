[![Version](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
![Version](https://img.shields.io/badge/Symcon%20Version-9.0%20%3E-blue.svg)
[![License](https://img.shields.io/badge/License-CC%20BY--NC--SA%204.0-green.svg)](https://creativecommons.org/licenses/by-nc-sa/4.0/)
[![Check Style](https://github.com/Schnittcher/NetatmoEnergy/actions/workflows/style.yml/badge.svg)](https://github.com/Schnittcher/NetatmoEnergy/actions/workflows/style.yml)
[![Tests](https://github.com/Schnittcher/NetatmoEnergy/actions/workflows/tests.yml/badge.svg)](https://github.com/Schnittcher/NetatmoEnergy/actions/workflows/tests.yml)

# Netatmo Energy
Bindet Thermostate und Heizkörperventile von Netatmo über die Netatmo-Cloud in Symcon ein.

## Inhaltsverzeichnis
- [Netatmo Energy](#netatmo-energy)
  - [Inhaltsverzeichnis](#inhaltsverzeichnis)
  - [1. Voraussetzungen](#1-voraussetzungen)
  - [2. Funktionsumfang](#2-funktionsumfang)
  - [3. Enthaltene Module](#3-enthaltene-module)
  - [4. Installation](#4-installation)
  - [5. Konfiguration in Symcon](#5-konfiguration-in-symcon)
  - [6. Spenden](#6-spenden)
  - [7. Lizenz](#7-lizenz)

## 1. Voraussetzungen

* mindestens Symcon Version 9.0
* eine gültige Symcon Subskription
* ein Netatmo-Konto mit Thermostat oder Heizkörperventilen

## 2. Funktionsumfang

* Temperatur und Modus je Raum anzeigen und einstellen
* Dauer für eine manuell eingestellte Temperatur festlegen und die Restzeit anzeigen
* Zeitplan und Modus für das ganze Zuhause einstellen
* Ende für "außer Haus" und "Frostschutz" festlegen, zum Beispiel für den Urlaub
* Batterie, Signalstärke, Erreichbarkeit und Kesselstatus der Geräte anzeigen
* Häuser, Räume und Geräte über Discovery und Konfigurator anlegen

Die einzelnen Funktionen stehen bei den Instanzen unter "Enthaltene Module" und in der README des jeweiligen Moduls.

## 3. Enthaltene Module

* [Netatmo Energy Discovery](Netatmo%20Energy%20Discovery/README.md)
  * Listet alle Häuser des verbundenen Netatmo-Kontos auf und legt den passenden Konfigurator an.
* [Netatmo Energy Konfigurator](Netatmo%20Energy%20Konfigurator/README.md)
  * Zeigt die Räume und Geräte eines Zuhauses und legt die Instanzen dafür an.
* [Netatmo Energy Cloud](Netatmo%20Energy%20Cloud/README.md)
  * Stellt die Verbindung zur Netatmo-Cloud her. Die Anmeldung läuft über OAuth, das Passwort des Netatmo-Kontos wird nicht gespeichert.
* [Netatmo Energy Splitter](Netatmo%20Energy%20Splitter/README.md)
  * Verbindet die Cloud mit den Instanzen eines Zuhauses und fragt den Status in einem festen Abstand ab. Die Instanz wird über die Discovery oder den Konfigurator angelegt.
* [Netatmo Energy Home](Netatmo%20Energy%20Home/README.md)
  * Stellt den Zeitplan und den Modus für das ganze Zuhause ein. Die Instanz wird über den Konfigurator angelegt.
* [Netatmo Energy Room](Netatmo%20Energy%20Room/README.md)
  * Zeigt die Werte eines Raums und stellt dessen Temperatur und Modus ein. Die Instanz wird über den Konfigurator angelegt.
* [Netatmo Energy Device](Netatmo%20Energy%20Device/README.md)
  * Zeigt die Werte eines Geräts, zum Beispiel Batterie und Signalstärke. Die Instanz wird über den Konfigurator angelegt.

## 4. Installation

Die Installation erfolgt über den Module Store.

## 5. Konfiguration in Symcon

Zuerst die Discovery-Instanz "Netatmo Energy Discovery" anlegen.

![Discovery Instanz erstellen](imgs/discovery-erstellen.png)

Dabei entsteht auch die Instanz "Netatmo Energy Cloud". Dort das Netatmo-Konto über die Schaltfläche "Registrieren" verbinden.

![Netatmo Cloud registrieren](imgs/nacloud.png)

Danach zeigt die Discovery alle Häuser des Kontos und legt für das gewählte Zuhause einen Konfigurator an.

![Discovery Instanz](imgs/discovery.png)

Über den Konfigurator werden die Instanzen für Zuhause, Räume und Geräte angelegt.

![Konfigurator Instanz](imgs/configurator.png)

Der Status wird alle 60 Sekunden abgefragt. Der Abstand lässt sich in der Splitter-Instanz ändern, bei 0 ist die Abfrage ausgeschaltet.

![Splitter Instanz](imgs/splitter.png)

## 6. Spenden

Dieses Modul ist für die nicht kommerzielle Nutzung kostenlos, Schenkungen als Unterstützung für den Autor werden hier akzeptiert:

[![PayPal](https://img.shields.io/badge/PayPal-Spenden-00457C?logo=paypal&logoColor=white&style=for-the-badge)](https://www.paypal.com/donate?hosted_button_id=EK4JRP87XLSHW) [![Amazon Wunschzettel](https://img.shields.io/badge/Amazon-Wunschzettel-FF9900?logo=amazon&logoColor=white&style=for-the-badge)](https://www.amazon.de/hz/wishlist/ls/3JVWED9SZMDPK?ref_=wl_share)

## 7. Lizenz

[CC BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/)
