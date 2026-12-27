# VisualCrossing

[English](README.md) · [Deutsch](README.de.md) · [Français](README.fr.md) · [Português (Brasil)](README.pt.md)

Cassanis Automation · IP-Symcon ≥ 8.1 · 1.0 Beta · Build 17

Use one weather instance per location. Several tiles can share its forecasts, each with its own language, sensors and landscape.

## [Visual Crossing Weather · VISC](VisualCrossing/README.md)

Start here. Enter your API key and coordinates to retrieve current conditions, hourly and daily forecasts, astronomical events and alerts. Use the data directly in events and PHP scripts.

## [Visual Crossing View · VISV](VisualCrossingView/README.md)

Optional interactive tile with hourly charts. Add a local weather station, tides or TextTranslator as needed. Opening a tile consumes no additional Visual Crossing requests.

## Installation and upgrade

For a manual installation, extract the archive into a dedicated library directory with `library.json` at its root. Reload the library in Symcon. Create VISC first and verify the data before linking VISV.

**From 0.1** Keep existing instances. Review saved click targets before applying settings. ID 1 disables the target, ID 0 opens the root. Reload the tile. Build 12 fixes all eight moon phase labels when switching languages.

[Visual Crossing](https://www.visualcrossing.com/) · [LICENSE](LICENSE)

## Support

This module is free. If you would like to support the author, gifts are welcome via PayPal at [ueli.schweizer@cassanis.fr](mailto:ueli.schweizer@cassanis.fr)
