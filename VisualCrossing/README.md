# Visual Crossing Weather · VISC

[English](README.md) · [Deutsch](README.de.md) · [Français](README.fr.md) · [Português (Brasil)](README.pt.md)

Cassanis Automation · IP-Symcon ≥ 8.1 · 1.0 Beta · Build 17

[VisualCrossing](../README.md) · [Visual Crossing View](../VisualCrossingView/README.md)

## Configuration

Sign up with [Visual Crossing](https://www.visualcrossing.com/sign-up/) to find your free API key in your account. The free plan currently includes 1,000 weather records per day.

1. Create **Visual Crossing Weather** and enter your API key. Protect configuration exports.
2. Verify latitude and longitude copied from Location Control at creation. Missing coordinates default to 0, 0.
3. Choose the forecast language and apply. Check `Metadata.status.last_success` after the first scheduled request (about three seconds plus network time).

The interval is 5–60 minutes (default 15). The next request may advance to five seconds past the local hour. Manual refresh uses another request. Monitor `Metadata.queryCost` and your account quota. Change the View language for guests.

## JSON

Five read-only strings support events. Units are metric, Unix timestamps use seconds. `HourlyForecast` includes earlier hours today. `DailyForecast` omits nested hours. `Alerts` is an empty list when there are no alerts.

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

Replace 12345 with your instance ID. Reads return arrays or `false`. Without a timestamp both forecasts start at the current period. A timestamp selects one hour or local day. Past or unavailable periods return `false`. Only `VISC_Refresh($id)` requests new data (bool).

## Optional variables

Select fields by group. Slot 0 means the current hour or today (up to 72 hours and 15 days). Deselected variables stop updating. Custom presentations are preserved. Missing readings generally retain the last value even when slots advance. Check JSON for freshness. Explicit null gusts become 0, missing moon events use timestamp 0.

For a home page, use `Alerts_AlertHeadline` for short messages and `Alerts_AlertText` for details. `Alerts_AlertActive` and `Alerts_AlertCount` reflect active warnings at refresh time. Coverage depends on the provider.

**Upcoming warnings** and **Upcoming warning headlines** include only warnings with a future start time. At that time they move to the active warnings. (`Alerts_AlertAny`, `Alerts_AlertAnyHeadline`)

## Status

102 ready · 201 missing key · 202 invalid coordinates · 203 access denied. After HTTP 401/403, correct the key and apply. HTTP 429 delays retries by one hour. Check `Metadata.status.error` and `last_success` if old data persists.

[Timeline API](https://www.visualcrossing.com/resources/documentation/weather-api/timeline-weather-api/)
