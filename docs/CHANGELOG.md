# Changelog

## 23.12.2026 - Version 2.0

### Neu
- Das Modul nutzt die aktuelle Adresse und die aktuellen Endpunkte der Netatmo-API.
- Räume lassen sich in den Modus "Max" schalten.
- Das Zuhause lässt sich direkt in den Modus "Zeitplan" zurückschalten.
- Der Modus des Zuhauses wird aus Netatmo übernommen, auch wenn er in der App geändert wurde.
- Neue Variablen: "Heizanforderung" je Raum, "Erreichbar" und "Kessel aktiv" je Gerät. Sie entstehen, sobald Netatmo den Wert meldet.
- Schaltfläche "Verbindung testen" und Statusmeldungen in der Cloud-Instanz.
- Discovery und Konfigurator zeigen an, warum keine Einträge geladen werden konnten.
- Der Konfigurator zeigt nur noch Heizungsgeräte und deren Räume, keine Kameras, Rauchmelder oder Wetterstationen.
- Räume und Geräte, die Netatmo nicht mehr meldet, gelten als nicht erreichbar.
- Neu angelegte Splitter fragen den Status alle 60 Sekunden ab. Bisher war die Abfrage ausgeschaltet, bis ein Abstand eingetragen wurde.
- Neue Variable "Restzeit manuell" je Raum: So lange gilt eine manuell eingestellte Temperatur noch.
- Für "außer Haus" und "Frostschutz" lässt sich am Zuhause ein Ende einstellen, zum Beispiel für den Urlaub.
- Je Raum lässt sich einstellen, wie lange "Manuell" und "Max" gelten.
- Neu angelegte Räume und Geräte erhalten ihre Werte nach wenigen Sekunden.
- Geräte legen nur noch Variablen für Werte an, die sie auch liefern. Vorhandene Variablen bleiben bestehen.
- Das Batterie Level wird in Millivolt angezeigt.
- Der Konfigurator weist auf eine fehlende Home ID hin.
- Variablen nutzen die neuen Darstellungen von Symcon 9.
- Achtung: Das Modul benötigt jetzt Symcon 9.0.
- Achtung: Der Status wird höchstens alle 10 Sekunden abgefragt, Zeitpläne höchstens alle 5 Minuten, damit das Limit von Netatmo eingehalten wird.
- Achtung: Das Modul verwendet die Profile NA.SetPointMode, NA.HomeMode und NA.Schedules nicht mehr. Sie bleiben bestehen und können gelöscht werden, wenn keine eigenen Variablen sie nutzen.

### Fixes
- Geräte zeigen nur noch ihre eigenen Werte. Bisher standen in jeder Instanz die Werte des letzten Geräts.
- Der Modus eines Raums wird richtig angezeigt. Bisher erschien zum Beispiel "Aus" statt "Zeitplan".
- Achtung: Skripte und Ereignisse, die den Modus eines Raums auswerten, bitte prüfen: Max = 3, Aus = 4, Zeitplan = 5, außer Haus = 6, Frostschutz = 7.
- Die WLAN-Signalstärke wird auch in der tatsächlich gelieferten Schreibweise von Netatmo erkannt.
- Der Modus "Manuell" sendet keine Solltemperatur von 0 °C mehr, wenn noch kein Wert bekannt ist.
- Nicht erreichbare Räume und Geräte führen nicht mehr zu Fehlern.
- Fehlermeldungen von Netatmo werden angezeigt.
- Gleichzeitige Abfragen erneuern die Anmeldung nicht mehr doppelt.
- Die Discovery zeigt die Anzahl der Geräte an.
- Der Konfigurator ordnet die Home-Instanz bei mehreren Häusern richtig zu.
- Der Konfigurator zeigt nur noch angelegte Instanzen, die am eigenen Splitter hängen.
- Angelegte Räume und Geräte bleiben im Konfigurator sichtbar, auch wenn Netatmo sie nicht mehr meldet.
- Die Liste der Zeitpläne enthält nur noch Heizpläne.

## 09.01.2023 - Version 1.0.1

### Fixes
- Die Discovery funktioniert auch, wenn Geräte oder Räume eines Hauses nicht gezählt werden können.

## 14.04.2020 - Version 1.0

### Neu
- Erste Version.
