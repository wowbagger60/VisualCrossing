# Visual Crossing View · VISV

[English](README.md) · [Deutsch](README.de.md) · [Français](README.fr.md) · [Português (Brasil)](README.pt.md)

Cassanis Automation · IP-Symcon ≥ 8.1 · 1.0 Beta · Build 21

[VisualCrossing](../README.md) · [VisualCrossing](../VisualCrossing/README.md)

## Setup

Create **Visual Crossing View**, select the VISC instance and apply. Add the view to the tile visualization. It reads the five JSON variables. No individual variables or second API key are required.

**Box colors** — Standard keeps the blue panels. Current weather only extends the landscape palette to the readings. All boxes can use a subtle tint (default) or a strong tint. Sea and Hills are separate landscapes. Existing Sea / Hills selections remain Sea.

**Number of forecast days** – 0 hides the forecast, 1 shows today and 15 is the default. Current weather and optional tides remain visible. Use the Symcon tile title for the location. The orange button at the top right opens alerts. Two consecutive failed requests reveal the last successful update in local time. Symcon 9.1 and later retain the view in full screen.

## Forecast

Select **Current weather**, **Weather trend** and **Weather forecast** independently. Current weather and the forecast are enabled by default. Hiding current weather also hides warnings and current tides. Clearing all three leaves the tile empty.

The collapsible chart shows the temperature range, precipitation probability and amount, wind, gusts and direction for the selected number of days. Standard uses daily values. Detailed adds hourly curves, night shading, current time, main moon phases and an interpolated tide curve when tide data is available. First only opens just the trend if visible, otherwise the first day. None collapses all sections. All expands all visible sections. Scroll horizontally on narrow tiles. With Weather forecast enabled, tap a day in the trend to see the daily row and its hourly forecast if complete. Zero days hides the entire forecast. No extra weather requests are made.

**Advanced settings**

IPSView compatibility mode — Test option for IPSView. Disables full-screen support for this tile in Symcon 9.1 and later.

Tap a day to toggle a complete hourly forecast. Scroll horizontally and tap an hour for details. The vertical dashed line tracks local time. The dashed temperature curve shows how it feels. A lightning badge from 70 points indicates thunderstorm potential. Open the orange warning symbol for actual alerts.

Symcon controls light and dark mode. Configure the landscape, static or animated weather, feels-like curve and tides in the instance.

## Languages

Assign a string variable containing `de`, `en`, `fr` or `pt` (Brazil). All clients of this View share it. Invalid values use the configured language. For independent groups, create separate views linked to the same VISC.

Labels and common conditions use local translations. If languages differ, optional TextTranslator can send descriptions, unknown terms and warnings to its configured service, which may charge for translation. The original appears until a cached or new translation arrives. Changing languages requires no new weather request.

Match the source language to the Weather instance. For display language `pt`, configure the target code `pt-BR` in TextTranslator. Debug output includes the error status and message.

[TextTranslator](https://github.com/wowbagger60/TextTranslator)

## Weather station and targets

Assign numeric sensors in the units shown. Only current conditions change. Use mm/h for rain. Measured dew point takes priority, followed by calculation from local temperature and humidity, then provider data. Check `VariableUpdated` if readings revert to provider data. The default age limit is 30 minutes. Zero disables the age check.

By default, the view checks the age of each reading separately. For stations that report changes only, select a regularly updated monitoring variable such as the station clock. Only its `VariableUpdated` timestamp matters. If it is missing or stale, the view uses provider data. Individual sensor failures can go undetected.

Tapping a configured value executes scripts, including linked scripts. Other targets open via `openObject`. Review guest access. 1 = unset, 0 = root.

## Tides

Assign an externally updated JSON string. Use Unix seconds, high (1) or low (0) water and metres relative to the source datum. The estimated curve connects opposite extremes less than nine hours apart.

```json
[{"time":1798275420,"type":1,"height":0.81},{"time":1798297740,"type":0,"height":-0.7}]
```

## Status

102 ready · 201 check source instance · 202 awaiting complete data. `VISV_Refresh($id)` refreshes the view from local data.
