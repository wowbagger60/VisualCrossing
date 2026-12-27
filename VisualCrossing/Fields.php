<?php declare(strict_types=1);

trait VISCFields
{
    private const FIELDS = [
        'datetimeEpoch' => ['time', 'Timestamp'],
        'temp' => ['temp', 'Temperature'],
        'tempmin' => ['temp', 'Minimum temperature'],
        'tempmax' => ['temp', 'Maximum temperature'],
        'feelslike' => ['temp', 'Feels like'],
        'feelslikemin' => ['temp', 'Minimum apparent temperature'],
        'feelslikemax' => ['temp', 'Maximum apparent temperature'],
        'humidity' => ['pct', 'Humidity'],
        'dew' => ['temp', 'Dew point'],
        'precip' => ['rain', 'Precipitation'],
        'precipprob' => ['pct', 'Probability of precipitation'],
        'precipcover' => ['pct', 'Precipitation coverage'],
        'preciptype' => ['mask', 'Precipitation type'],
        'snow' => ['snow', 'Snowfall'],
        'snowdepth' => ['snow', 'Snow depth'],
        'windspeed' => ['wind', 'Wind speed'],
        'windgust' => ['wind', 'Wind gust'],
        'winddir' => ['dir', 'Wind direction'],
        'pressure' => ['pressure', 'Pressure'],
        'cloudcover' => ['pct', 'Cloud cover'],
        'visibility' => ['visibility', 'Visibility'],
        'sunriseEpoch' => ['clock', 'Sunrise'],
        'sunsetEpoch' => ['clock', 'Sunset'],
        'moonriseEpoch' => ['clock', 'Moonrise'],
        'moonsetEpoch' => ['clock', 'Moonset'],
        'moonphase' => ['phase', 'Moon phase'],
        'MoonPhaseText' => ['moon', 'Moon phase text'],
        'solarradiation' => ['solar', 'Solar radiation'],
        'solarenergy' => ['energy', 'Solar energy'],
        'uvindex' => ['uv', 'UV index'],
        'severerisk' => ['risk', 'Thunderstorm potential'],
        'conditions' => ['text', 'Conditions'],
        'icon' => ['icon', 'Weather icon'],
        'description' => ['text', 'Description'],
        'AlertAny' => ['bool', 'Upcoming warnings'],
        'AlertAnyHeadline' => ['text', 'Upcoming warning headlines'],
        'AlertActive' => ['bool', 'Active warning'],
        'AlertHeadline' => ['text', 'Active warning headlines'],
        'AlertText' => ['text', 'Active warning texts'],
        'AlertCount' => ['count', 'Active warnings'],
    ];
    private const GROUPS = [
        'Current' => 'Current weather',
        'Hourly' => 'Hourly forecast',
        'Daily' => 'Daily forecast',
        'Alerts' => 'Weather alerts',
    ];
    private const KEYS = [
        'Current' => ['datetimeEpoch', 'temp', 'feelslike', 'humidity', 'dew', 'precip', 'precipprob', 'preciptype', 'snow', 'snowdepth', 'windspeed', 'windgust', 'winddir', 'pressure', 'cloudcover', 'visibility', 'sunriseEpoch', 'sunsetEpoch', 'moonriseEpoch', 'moonsetEpoch', 'moonphase', 'MoonPhaseText', 'solarradiation', 'solarenergy', 'uvindex', 'conditions', 'icon'],
        'Hourly' => ['datetimeEpoch', 'temp', 'feelslike', 'humidity', 'dew', 'precip', 'precipprob', 'preciptype', 'snow', 'snowdepth', 'windspeed', 'windgust', 'winddir', 'pressure', 'cloudcover', 'visibility', 'solarradiation', 'solarenergy', 'uvindex', 'severerisk', 'conditions', 'icon'],
        'Daily' => ['datetimeEpoch', 'temp', 'tempmin', 'tempmax', 'feelslike', 'feelslikemin', 'feelslikemax', 'humidity', 'dew', 'precip', 'precipprob', 'precipcover', 'preciptype', 'snow', 'snowdepth', 'windspeed', 'windgust', 'winddir', 'pressure', 'cloudcover', 'visibility', 'sunriseEpoch', 'sunsetEpoch', 'moonriseEpoch', 'moonsetEpoch', 'moonphase', 'MoonPhaseText', 'solarradiation', 'solarenergy', 'uvindex', 'severerisk', 'conditions', 'icon', 'description'],
        'Alerts' => ['AlertActive', 'AlertCount', 'AlertHeadline', 'AlertText', 'AlertAny', 'AlertAnyHeadline'],
    ];
}
