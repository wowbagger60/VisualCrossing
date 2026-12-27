<?php declare(strict_types=1);

require_once __DIR__ . '/Fields.php';
require_once __DIR__ . '/Outputs.php';

class VisualCrossing extends IPSModuleStrict
{
    use VISCFields, VISCOutputs;

    private const LOCATION_CONTROL_MODULE_ID = '{45E97A63-F870-408A-B259-2933F7EABF74}';
    private const URL = 'https://weather.visualcrossing.com/VisualCrossingWebServices/rest/services/timeline/';
    private const ELEMENTS = 'datetime,datetimeEpoch,temp,tempmin,tempmax,feelslike,feelslikemin,feelslikemax,humidity,dew,'
        . 'precip,precipprob,precipcover,preciptype,snow,snowdepth,windgust,windspeed,winddir,pressure,'
        . 'cloudcover,visibility,solarradiation,solarenergy,uvindex,severerisk,sunrise,sunriseEpoch,'
        . 'sunset,sunsetEpoch,moonphase,moonrise,moonriseEpoch,moonset,moonsetEpoch,conditions,description,icon,stations,source';

    public function Create(): void
    {
        parent::Create();
        $location = $this->GetDefaultLocation();
        $this->RegisterPropertyFloat('Latitude', $location['latitude']);
        $this->RegisterPropertyFloat('Longitude', $location['longitude']);
        foreach (['APIKey'=>'', 'Language'=>'auto', 'TemperatureUnit'=>'°C', 'WindSpeedUnit'=>'km/h',
                  'WindDirectionUnit'=>'°', 'PrecipitationUnit'=>'mm', 'SolarEnergyUnit'=>'MJ/m²'] as $key=>$default) {
            $this->RegisterPropertyString($key, $default);
        }
        $this->RegisterPropertyInteger('UpdateInterval', 15);
        $this->RegisterPropertyInteger('HourlySlots', 0);
        $this->RegisterPropertyInteger('DailySlots', 0);
        foreach (self::KEYS as $group=>$keys) {
            foreach ($keys as $field) {
                $this->RegisterPropertyBoolean($group . '_' . $field, false);
            }
        }
        foreach (['Metadata'=>'Metadata','CurrentWeather'=>'Current weather','HourlyForecast'=>'Hourly forecast',
                  'DailyForecast'=>'Daily forecast','Alerts'=>'Weather alerts'] as $key=>$title) {
            $this->RegisterVariableString($key, $this->Translate($title));
        }
        $this->RegisterAttributeString('VariableMap', '{}');
        $this->RegisterTimer('AlertTimer', 0, 'VISC_CheckAlerts($_IPS["TARGET"]);');
        $this->RegisterTimer('RefreshTimer', 0, 'VISC_Refresh($_IPS["TARGET"]);');
    }

    public function ApplyChanges(): void
    {
        parent::ApplyChanges();
        $this->SetTimerInterval('AlertTimer', 0);
        $this->SetTimerInterval('RefreshTimer', 0);
        if (!IPS_SemaphoreEnter('VISC.' . $this->InstanceID, 20000)) {
            $this->SetTimerInterval('RefreshTimer', 60000);
            return;
        }
        try {
            $this->ConfigureVariables();
            $this->SetTimerInterval('AlertTimer', 1000);
            if ($this->Configured()) {
                $this->SetStatus(102);
                $this->SetTimerInterval('RefreshTimer', 3000);
            }
        } finally {
            IPS_SemaphoreLeave('VISC.' . $this->InstanceID);
        }
    }

    private function Configured(): bool
    {
        $status = trim($this->ReadPropertyString('APIKey')) === '' ? 201 : 0;
        if (abs($this->ReadPropertyFloat('Latitude')) > 90 || abs($this->ReadPropertyFloat('Longitude')) > 180) {
            $status = 202;
        }
        if ($status) {
            $this->SetStatus($status);
            $this->SetTimerInterval('RefreshTimer', 0);
            return false;
        }
        return true;
    }

    private function Language(): string
    {
        $lang = $this->ReadPropertyString('Language');
        if ($lang === 'auto') {
            $lang = strtolower(substr(IPS_GetSystemLanguage(), 0, 2));
        }
        return in_array($lang, ['de','en','fr','pt','es','it','nl'], true) ? $lang : 'en';
    }

    private function Fetch(): array
    {
        $params = ['include'=>'current,days,hours,alerts', 'unitGroup'=>'metric', 'lang'=>$this->Language(),
                   'iconSet'=>'icons2', 'contentType'=>'json', 'elements'=>self::ELEMENTS, 'key'=>trim($this->ReadPropertyString('APIKey'))];
        $coords = sprintf('%.7F,%.7F', $this->ReadPropertyFloat('Latitude'), $this->ReadPropertyFloat('Longitude'));
        $ch = curl_init(self::URL . $coords . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986));
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_CONNECTTIMEOUT=>5,
            CURLOPT_TIMEOUT=>15, CURLOPT_ENCODING=>'', CURLOPT_FOLLOWLOCATION=>false]);
        $body = curl_exec($ch);
        $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if (!is_string($body)) {
            throw new RuntimeException('cURL ' . curl_errno($ch));
        }
        if ($http !== 200) {
            throw new RuntimeException('HTTP ' . $http, $http);
        }
        $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($data)) {
            throw new UnexpectedValueException('Invalid response');
        }
        return $data;
    }

    private function Parse(array $data): array
    {
        $current = $data['currentConditions'] ?? null;
        $alerts = $data['alerts'] ?? null;
        if (!is_array($current) || !is_int($current['datetimeEpoch'] ?? null) || !isset($current['datetime'])
            || !is_array($alerts) || !array_is_list($alerts) || !is_string($data['timezone'] ?? null)
            || empty($data['days']) || !is_array($data['days'])) {
            throw new UnexpectedValueException('Incomplete timeline');
        }
        new DateTimeZone($data['timezone']);
        foreach ($alerts as $alert) {
            if (!is_array($alert) || !$alert) {
                throw new UnexpectedValueException('Invalid warning');
            }
        }
        $daily = $hourly = [];
        foreach ($data['days'] as $day) {
            if (!is_int($day['datetimeEpoch'] ?? null) || !isset($day['datetime'])
                || empty($day['hours']) || !is_array($day['hours'])) {
                throw new UnexpectedValueException('Incomplete day');
            }
            foreach ($day['hours'] as $hour) {
                if (!is_int($hour['datetimeEpoch'] ?? null) || !isset($hour['datetime'])) {
                    throw new UnexpectedValueException('Incomplete hour');
                }
                $hourly[] = $hour;
            }
            unset($day['hours']);
            $daily[] = $day;
        }
        unset($data['currentConditions'], $data['days'], $data['alerts']);
        $data['unitGroup'] = 'metric';
        $data['lang'] = $this->Language();
        $data['units'] = ['temperature'=>'°C','wind'=>'km/h','precip'=>'mm','snow'=>'cm',
            'pressure'=>'hPa','visibility'=>'km','solarenergy'=>'MJ/m²','solarradiation'=>'W/m²'];
        return ['CurrentWeather'=>$current,'HourlyForecast'=>$hourly,'DailyForecast'=>$daily,
                'Alerts'=>$alerts,'Metadata'=>$data];
    }

    public function Refresh(): bool
    {
        $lock = 'VISC.' . $this->InstanceID;
        if (!IPS_SemaphoreEnter($lock, 1)) {
            return false;
        }
        try {
            if (!$this->Configured()) {
                return false;
            }
            $attempt = time();
            try {
                $payload = $this->Parse($this->Fetch());
                $payload['Metadata']['status'] = ['last_attempt'=>$attempt,'last_success'=>time(),'success'=>true,'consecutive_failures'=>0,'error'=>''];
                $encoded = array_map([$this, 'Encode'], $payload);
            } catch (Throwable $e) {
                $meta = $this->Metadata() ?: [];
                $error = $e instanceof RuntimeException ? $e->getMessage() : 'Invalid response or transport error';
                $meta['status'] = ['last_attempt'=>$attempt,'last_success'=>$meta['status']['last_success'] ?? 0,
                                   'success'=>false,'consecutive_failures'=>(int)($meta['status']['consecutive_failures'] ?? 0) + 1,
                                   'error'=>$error];
                $this->SetValue('Metadata', $this->Encode($meta));
                $this->SendDebug('Refresh', $error, 0);
                if (in_array($e->getCode(), [401,403], true)) {
                    $this->SetStatus(203);
                    $this->SetTimerInterval('RefreshTimer', 0);
                } else {
                    $this->SetTimerInterval('RefreshTimer', $e->getCode() === 429 ? 3600000 : $this->Interval() * 1000);
                }
                return false;
            }
            $this->SetStatus(102);
            foreach ($encoded as $ident=>$json) {
                $this->SetValue($ident, $json);
            }
            $this->ScheduleNextRefresh();
            $this->UpdateOutputs($payload);
            $this->SendDebug('Refresh', sprintf('%d days, %d hours, %d alerts, cost %s',
                count($payload['DailyForecast']), count($payload['HourlyForecast']), count($payload['Alerts']),
                $payload['Metadata']['queryCost'] ?? '?'), 0);
            return true;
        } finally {
            IPS_SemaphoreLeave($lock);
        }
    }

    private function Interval(): int
    {
        return max(5, min(60, $this->ReadPropertyInteger('UpdateInterval'))) * 60;
    }

    private function ScheduleNextRefresh(): void
    {
        $now = new DateTimeImmutable('now', $this->GetTimezone());
        $seconds = (int)$now->format('i') * 60 + (int)$now->format('s');
        $this->SetTimerInterval('RefreshTimer', min(3600 - $seconds + 5, $this->Interval()) * 1000);
    }

    public function Alerts(): array|false { return $this->ReadJSONVariable('Alerts'); }
    public function CurrentWeather(): array|false { return $this->ReadJSONVariable('CurrentWeather'); }
    public function Metadata(): array|false { return $this->ReadJSONVariable('Metadata'); }

    public function HourlyForecast(int $Timestamp = 0): array|false
    {
        $forecast = $this->ValidHourlyForecast();
        if ($forecast === false || $Timestamp === 0) return $forecast;
        foreach ($forecast as $slot) {
            $start=(int)($slot['datetimeEpoch']??0);
            if ($Timestamp >= $start && $Timestamp < $start+3600) return $slot;
        }
        return false;
    }

    public function DailyForecast(int $Timestamp = 0): array|false
    {
        $forecast = $this->ValidDailyForecast();
        if ($forecast === false || $Timestamp === 0) return $forecast;
        $tz=$this->GetTimezone();
        $wanted=(new DateTimeImmutable('@'.$Timestamp))->setTimezone($tz)->format('Y-m-d');
        foreach ($forecast as $slot) if (($slot['datetime']??'') === $wanted) return $slot;
        return false;
    }

    private function ValidHourlyForecast(): array|false
    {
        $forecast=$this->ReadJSONVariable('HourlyForecast'); if ($forecast===false) return false;
        $start = time() - 3599;
        return array_values(array_filter($forecast, static fn(array $slot): bool => (int)($slot['datetimeEpoch']??0) >= $start));
    }

    private function ValidDailyForecast(): array|false
    {
        $forecast=$this->ReadJSONVariable('DailyForecast'); if ($forecast===false) return false;
        $today=(new DateTimeImmutable('now',$this->GetTimezone()))->format('Y-m-d');
        return array_values(array_filter($forecast, static fn(array $slot): bool => (string)($slot['datetime']??'') >= $today));
    }

    private function GetTimezone(): DateTimeZone { $m=$this->Metadata(); try { return new DateTimeZone((string)(($m!==false?$m['timezone']??null:null)??'UTC')); } catch(Throwable) { return new DateTimeZone('UTC'); } }
    private function ReadJSONVariable(string $ident): array|false { $raw=GetValue($this->GetIDForIdent($ident)); if(!is_string($raw)||$raw==='') return false; $d=json_decode($raw,true); return is_array($d)?$d:false; }
    private function GetDefaultLocation(): array
    {
        $default=['latitude'=>0.0,'longitude'=>0.0]; $instances=IPS_GetInstanceListByModuleID(self::LOCATION_CONTROL_MODULE_ID); if(count($instances)===0)return $default;
        $cfg=json_decode(IPS_GetConfiguration($instances[0]),true); if(!is_array($cfg)||!isset($cfg['Location']))return $default; $loc=json_decode((string)$cfg['Location'],true); if(!is_array($loc)||!isset($loc['latitude'],$loc['longitude']))return $default;
        return ['latitude'=>(float)$loc['latitude'],'longitude'=>(float)$loc['longitude']];
    }

    private function Encode(array $data): string
    {
        return json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
