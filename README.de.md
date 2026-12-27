# VisualCrossing

[English](README.md) · [Deutsch](README.de.md) · [Français](README.fr.md) · [Português (Brasil)](README.pt.md)

Cassanis Automation · IP-Symcon ≥ 8.1 · 1.0 Beta · Build 13

Pro Standort genügt eine Wetterinstanz. Mehrere Kacheln können dieselbe Prognose mit jeweils eigener Sprache, Sensorwahl und Landschaft zeigen.

## [Visual Crossing Weather · VISC](VisualCrossing/README.de.md)

Hier beginnen. API-Schlüssel und Koordinaten eintragen, um aktuelles Wetter, Stunden- und Tagesprognosen, astronomische Ereignisse und Warnungen abzurufen. Ereignisse und PHP-Skripte können die Daten direkt nutzen.

## [Visual Crossing View · VISV](VisualCrossingView/README.de.md)

Optionale interaktive Kachel mit Stundendiagrammen. Wetterstation, Gezeiten und TextTranslator lassen sich einzeln ergänzen. Das Öffnen der Kachel kostet keinen zusätzlichen Wetterabruf.

## Installation und Update

Bei manueller Installation das Archiv in ein eigenes Bibliotheksverzeichnis entpacken. Dort muss `library.json` direkt liegen. Bibliothek in Symcon neu laden. Zuerst VISC anlegen, Daten prüfen und danach VISV verbinden.

**Von 0.1** Bestehende Instanzen behalten. Gespeicherte Klickziele vor dem Übernehmen prüfen. ID 1 deaktiviert das Ziel, ID 0 öffnet das Stammverzeichnis. Kachel neu laden. Build 12 korrigiert den Sprachwechsel für alle acht Mondphasen.

[Visual Crossing](https://www.visualcrossing.com/) · [LICENSE](LICENSE)

## Unterstützung

Dieses Modul ist kostenlos. Schenkungen als Unterstützung für den Autor werden gerne angenommen: PayPal an [ueli.schweizer@cassanis.fr](mailto:ueli.schweizer@cassanis.fr)
