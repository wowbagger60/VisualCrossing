# Visual Crossing View · VISV

[English](README.md) · [Deutsch](README.de.md) · [Français](README.fr.md) · [Português (Brasil)](README.pt.md)

Cassanis Automation · IP-Symcon ≥ 8.1 · 1.0 Beta · Build 21

[VisualCrossing](../README.de.md) · [VisualCrossing](../VisualCrossing/README.de.md)

## Einrichtung

**Visual Crossing View** anlegen, VISC-Instanz auswählen und übernehmen. View zur Kachelvisualisierung hinzufügen. Sie liest die fünf JSON-Variablen und benötigt weder Einzelvariablen noch einen zweiten API-Schlüssel.

**Farbgestaltung der Boxen** – Standard behält die blauen Messwertflächen bei. Nur aktuelles Wetter übernimmt die Landschaftsfarben auch für die Messwerte. Alle Boxen lassen sich dezent (Vorgabe) oder kräftig tönen. Meer und Hügel sind getrennt wählbar. Die bisherige Auswahl Meer / Hügel bleibt als Meer erhalten.

**Anzahl Vorhersagetage** – 0 blendet die Vorhersage aus, 1 zeigt den heutigen Tag, 15 ist die Vorgabe. Aktuelles Wetter und optionale Gezeiten bleiben sichtbar. Den Ort bei Bedarf als Kacheltitel in Symcon eintragen. Die orange Schaltfläche rechts oben öffnet Wetterwarnungen. Nach zwei fehlgeschlagenen Abrufen in Folge erscheint der letzte erfolgreiche Abruf in Ortszeit. Ab Symcon 9.1 bleibt die Darstellung beim Maximieren erhalten.

## Vorhersage

**Aktuelles Wetter**, **Wettertrend** und **Wetterprognose** lassen sich einzeln einblenden. Standardmässig sind aktuelles Wetter und Wetterprognose aktiv. Mit dem aktuellen Wetter verschwinden auch die Wetterwarnungen und die aktuelle Gezeitenanzeige. Ohne Auswahl bleibt die Kachel leer.

Der aufklappbare Trend zeigt Temperaturspanne, Niederschlagswahrscheinlichkeit und -menge sowie Wind, Böen und Windrichtung über die eingestellte Tageszahl. Standard zeigt Tageswerte. Detailliert zeigt Stundenkurven, Nachtflächen, die aktuelle Zeit, Hauptmondphasen und bei vorhandenen Gezeitendaten eine interpolierte Kurve. Bei «Nur die oberste» öffnet sich allein der Wettertrend, sofern eingeblendet, sonst der erste Tag. «Keine» schliesst alle Bereiche, «Alle» öffnet alle eingeblendeten Bereiche. Auf schmalen Kacheln horizontal scrollen. Bei aktivierter Wetterprognose einen Tag im Trend antippen, um die Tageszeile und, falls vollständig vorhanden, die Stundenprognose zu öffnen. Bei 0 Tagen entfällt die gesamte Vorhersage. Es gibt keine zusätzlichen Wetterabfragen.

**Erweiterte Einstellungen**

IPSView-Kompatibilitätsmodus — Testoption für IPSView. Deaktiviert die Vollbildunterstützung dieser Kachel ab Symcon 9.1.

Tageszeile antippen, um vollständige Stundenprognosen ein- oder auszuklappen. Horizontal scrollen und für Details eine Stunde antippen. Die vertikale Strichlinie zeigt die Ortszeit, die gestrichelte Temperaturkurve den gefühlten Wert. Ein Blitz ab 70 Punkten steht für Gewitterpotenzial. Warnungen über das orange Warnsymbol öffnen.

Symcon steuert das Hell- und Dunkeldesign. Landschaft, Standbild oder Animation, gefühlte Temperaturkurve und Gezeiten in der Instanz einstellen.

## Sprachen

Stringvariable mit `de`, `en`, `fr` oder `pt` (Brasilien) zuweisen. Die Auswahl gilt für alle Clients dieser View. Ungültige Werte führen zur konfigurierten Sprache zurück. Für unabhängige Gruppen eigene Views mit derselben VISC-Instanz anlegen.

Beschriftungen und geläufige Wetterbegriffe werden lokal übersetzt. Bei abweichender Sprache kann der optionale TextTranslator Beschreibungen, unbekannte Begriffe und Warnungen an seinen konfigurierten Dienst übermitteln. Dabei können Kosten entstehen. Bis eine Übersetzung aus dem Cache oder vom Dienst eintrifft, bleibt das Original sichtbar. Ein Sprachwechsel benötigt keinen weiteren Wetterabruf.

Die Quellsprache muss zur Weather-Instanz passen. Für die Anzeigesprache `pt` im TextTranslator den Zielcode `pt-BR` konfigurieren. Fehler erscheinen mit Status und Meldung im Debug.

[TextTranslator](https://github.com/wowbagger60/TextTranslator)

## Wetterstation und Klickziele

Numerische Sensoren in den angegebenen Einheiten wählen. Nur das aktuelle Wetter ändert sich. Regenrate in mm/h zuweisen. Beim Taupunkt hat die Messung Vorrang, danach folgen die Berechnung aus lokaler Temperatur und Luftfeuchte und zuletzt der Anbieterwert. Bei Rückfall auf Anbieterdaten `VariableUpdated` prüfen. Die Altersgrenze beträgt standardmässig 30 Minuten. Null deaktiviert die Altersprüfung.

Ohne Überwachungsvariable prüft die View jeden Messwert einzeln. Für Stationen, die nur Änderungen melden, eine regelmässig aktualisierte Variable wählen, etwa die Stationsuhr. Nur ihr Zeitpunkt `VariableUpdated` zählt. Bei fehlender oder veralteter Überwachungsvariable verwendet die View die Anbieterdaten. Der Ausfall einzelner Sensoren kann dabei unbemerkt bleiben.

Antippen eines konfigurierten Werts führt Skripte und verlinkte Skripte aus. Andere Ziele öffnen sich über `openObject`. Gastzugriff prüfen. 1 = kein Ziel, 0 = Stammverzeichnis.

## Gezeiten

Extern aktualisierte JSON-Stringvariable zuweisen. Unix-Sekunden, Hochwasser (1) oder Niedrigwasser (0) und Meter relativ zum Bezugsniveau der Quelle verwenden. Die geschätzte Kurve verbindet gegensätzliche Extrema mit weniger als neun Stunden Abstand.

```json
[{"time":1798275420,"type":1,"height":0.81},{"time":1798297740,"type":0,"height":-0.7}]
```

## Status

102 bereit · 201 Quellinstanz prüfen · 202 wartet auf vollständige Daten. `VISV_Refresh($id)` aktualisiert die View aus lokalen Daten.
