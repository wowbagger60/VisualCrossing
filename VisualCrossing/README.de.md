# Visual Crossing Weather · VISC

[English](README.md) · [Deutsch](README.de.md) · [Français](README.fr.md) · [Português (Brasil)](README.pt.md)

Cassanis Automation · IP-Symcon ≥ 8.1 · 1.0 Beta · Build 18

[VisualCrossing](../README.de.md) · [Visual Crossing View](../VisualCrossingView/README.de.md)

## Einrichtung

Nach der Registrierung bei [Visual Crossing](https://www.visualcrossing.com/sign-up/) findest Du den kostenlosen API-Schlüssel in Deinem Benutzerkonto. Der Gratistarif umfasst derzeit 1’000 Wetterdatensätze pro Tag.

1. **Visual Crossing Weather** anlegen und API-Schlüssel eintragen. Konfigurationsexporte vertraulich behandeln.
2. Die beim Anlegen aus Location Control kopierten Koordinaten prüfen. Ohne Standort stehen beide auf 0.
3. Sprache der Wettertexte auswählen und übernehmen. Nach dem ersten Abruf (etwa drei Sekunden plus Netzlaufzeit) `Metadata.status.last_success` prüfen.

Das Intervall beträgt 5–60 Minuten (Vorgabe 15). Der nächste Abruf kann auf fünf Sekunden nach der vollen Ortsstunde vorgezogen werden. Manuelles Aktualisieren kostet einen weiteren Abruf. `Metadata.queryCost` und Kontingent im Auge behalten. Für Gäste die Sprache der View wechseln.

## JSON-Daten

Fünf schreibgeschützte Strings unterstützen Ereignisse. Einheiten sind metrisch, Unix-Zeiten in Sekunden. `HourlyForecast` enthält auch vergangene Stunden des heutigen Tages. In `DailyForecast` fehlen die verschachtelten Stunden. Ohne Warnungen enthält `Alerts` eine leere Liste.

## PHP

```php
$id = 12345; // VISC
$meta = VISC_Metadata($id);
$now = VISC_CurrentWeather($id);
$hours = VISC_HourlyForecast($id);
$day = VISC_DailyForecast($id, time() + 86400);
$alerts = VISC_Alerts($id);
if (is_array($now) && isset($now['temp'])) {
    echo $now['temp'] . ' °C';
}
```

12345 durch die Instanz-ID ersetzen. Lesemethoden liefern Arrays oder `false`. Ohne Zeitangabe beginnen beide Prognosen im laufenden Zeitraum. Ein Zeitstempel wählt eine Stunde oder einen lokalen Tag. Vergangene oder fehlende Zeiträume ergeben `false`. Nur `VISC_Refresh($id)` ruft neue Daten ab (bool).

## Optionale Einzelvariablen

Felder je Gruppe wählen. Slot 0 steht für die laufende Stunde oder heute (bis 72 Stunden und 15 Tage). Abgewählte Variablen bleiben ohne Updates erhalten. Eigene Darstellungen bleiben bestehen. Fehlende Werte behalten meist den letzten Stand, auch beim Slotwechsel. Für Aktualität JSON prüfen. Explizit leere Böenwerte (null) ergeben 0, fehlende Mondereignisse Zeitstempel 0.

Für die Startseite liefert `Alerts_AlertHeadline` die Kurzfassung und `Alerts_AlertText` die Details. `Alerts_AlertActive` und `Alerts_AlertCount` beziehen sich auf aktive Warnungen beim Abruf. Die Abdeckung hängt vom Anbieter ab.

**Angekündigte Warnungen** und **Angekündigte Warnungen - Kurzfassung** enthalten nur Meldungen mit künftigem Beginn. Ab Beginn zählen sie zu den aktiven Warnungen. (`Alerts_AlertAny`, `Alerts_AlertAnyHeadline`)

## Status

102 bereit · 201 Schlüssel fehlt · 202 Koordinaten ungültig · 203 Zugriff verweigert. Bei HTTP 401/403 Schlüssel korrigieren und übernehmen. HTTP 429 verschiebt den nächsten Versuch um eine Stunde. Bei alten Daten `Metadata.status.error` und `last_success` prüfen.

[Timeline API](https://www.visualcrossing.com/resources/documentation/weather-api/timeline-weather-api/)
