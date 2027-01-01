<?php declare(strict_types=1);

require_once __DIR__ . '/Translation.php';

class VisualCrossingView extends IPSModuleStrict
{
    use VISVTranslation;

    private const SOURCE = '{F1ED509B-4E00-4439-B59A-319CE5F92147}';
    private const FIELDS = [
        'feelslike'=>[-150,150], 'temp'=>[-100,80], 'humidity'=>[0,100], 'dew'=>[-120,80],
        'precip'=>[0,2000], 'windspeed'=>[0,500], 'windgust'=>[0,500],
        'winddir'=>[0,360], 'pressure'=>[100,1200], 'visibility'=>[0,1000],
        'cloudcover'=>[0,100], 'uvindex'=>[0,50], 'solarradiation'=>[0,2500],
        'solarenergy'=>[0,100]
    ];

    public function Create(): void
    {
        parent::Create();
        $this->RegisterPropertyInteger('LanguageID', 1);
        $this->RegisterPropertyInteger('TranslatorID', 1);
        $this->RegisterTimer('TranslateTimer', 0, 'VISV_TranslatePending($_IPS["TARGET"]);');
        $this->RegisterPropertyString('Landscape', 'sea');
        $this->RegisterPropertyString('SceneMode', 'static');
        $this->RegisterPropertyString('BoxColors', 'subtle');
        $this->RegisterPropertyBoolean('IPSViewCompatibility', false);
        $this->RegisterPropertyBoolean('ShowTides', true);
        $this->RegisterPropertyInteger('TidesID', 0);
        $this->RegisterPropertyBoolean('ShowFeelsLike', true);
        $this->RegisterPropertyBoolean('ShowTidesCurrent', true);
        $this->RegisterPropertyBoolean('ShowTideChart', true);
        $this->RegisterPropertyBoolean('ShowTideHeights', true);
        $this->RegisterPropertyInteger('Source', 0);
        $this->RegisterPropertyInteger('MaxAge', 30);
        $this->RegisterPropertyInteger('StationMonitorID', 1);
        $this->RegisterPropertyInteger('ForecastDays', 15);
        $this->RegisterPropertyString('TrendDetail', 'standard');
        $this->RegisterPropertyString('InitialDetails', 'first');
        $this->RegisterPropertyString('ForecastMode', ''); // Legacy setting through build 21
        $this->RegisterPropertyBoolean('ShowCurrent', true);
        $this->RegisterPropertyBoolean('ShowTrend', false);
        $this->RegisterPropertyBoolean('ShowForecast', true);
        $this->RegisterPropertyString('UILanguage', 'auto');
        foreach (self::FIELDS as $key=>$range) {
            if ($key !== 'winddir') {
                $this->RegisterPropertyInteger('Target_' . $key, 1);
            }
            $this->RegisterPropertyInteger('Local_' . $key, 0);
        }
        $this->RegisterAttributeString('Watches', '[]');
        $this->RegisterTimer('AgeCheck', 0, 'VISV_CheckStation($_IPS["TARGET"]);');
        $this->ConfigureVisualization();
    }

    public function ApplyChanges(): void
    {
        parent::ApplyChanges();
        $legacy = $this->ReadPropertyString('ForecastMode');
        if ($legacy !== '') {
            IPS_SetProperty($this->InstanceID, 'ShowCurrent', true);
            IPS_SetProperty($this->InstanceID, 'ShowTrend', in_array($legacy, ['trend', 'both'], true));
            IPS_SetProperty($this->InstanceID, 'ShowForecast', $legacy !== 'trend');
            IPS_SetProperty($this->InstanceID, 'ForecastMode', '');
            IPS_ApplyChanges($this->InstanceID);
            return;
        }
        $this->ConfigureVisualization();
        $this->Refresh();
    }

    private function ConfigureVisualization(): void
    {
        $compatibility = $this->ReadPropertyBoolean('IPSViewCompatibility');
        $type = !$compatibility && version_compare(IPS_GetKernelVersion(), '9.1', '>=') ? 2 : 1;
        $this->SetVisualizationType($type);
        $this->SendDebug('Visualization', sprintf('IPSViewCompatibility=%d, requested type=%d', $compatibility, $type), 0);
    }

    private function SourceID(): int
    {
        $id = $this->ReadPropertyInteger('Source');
        return $id > 0 && IPS_InstanceExists($id) && IPS_GetInstance($id)['ModuleInfo']['ModuleID'] === self::SOURCE ? $id : 0;
    }

    private function WeatherIDs(int $source): array
    {
        $ids = [];
        if ($source) {
            foreach (['Metadata','CurrentWeather','HourlyForecast','DailyForecast','Alerts'] as $name) {
                $id = @IPS_GetObjectIDByIdent($name, $source);
                if ($id && IPS_VariableExists($id)) {
                    $ids[$name] = $id;
                }
            }
        }
        return $ids;
    }

    private function Subscribe(int $source, array $ids): void
    {
        // Metadata is written last, once per provider request, including failures.
        $watched = $ids['Metadata'] ?? 0;
        $next = $source ? [$source=>false] : [];
        foreach ($ids as $id) {
            $next[$id] = $id === $watched;
        }
        foreach (self::FIELDS as $field=>$range) {
            $id = $this->ReadPropertyInteger('Local_' . $field);
            if ($id > 0 && IPS_VariableExists($id)) {
                $next[$id] = true;
            }
        }
        $monitor = $this->ReadPropertyInteger('StationMonitorID');
        if ($monitor > 1 && IPS_VariableExists($monitor)) {
            $next[$monitor] = true;
        }
        $tide = $this->ReadPropertyBoolean('ShowTides') ? $this->ReadPropertyInteger('TidesID') : 0;
        if ($tide > 0 && IPS_VariableExists($tide)) {
            $next[$tide] = true;
        }
        foreach (self::FIELDS as $field=>$_) {
            // Include configured links, intermediate links and the resolved destination.
            $references = [];
            $this->Target($field, $references);
            foreach ($references as $id) {
                $next[$id] ??= false;
            }
        }
        $language = $this->ReadPropertyInteger('LanguageID');
        if ($language > 1 && IPS_VariableExists($language)) {
            $next[$language] = true;
        }
        $translator = $this->Translator();
        if ($translator) {
            $next[$translator] ??= false;
        }
        $old = json_decode($this->ReadAttributeString('Watches'), true) ?: [];
        foreach ($old as $id=>$listen) {
            if ($listen && empty($next[$id])) {
                $this->UnregisterMessage($id, VM_UPDATE);
            }
            if (!isset($next[$id])) {
                $this->UnregisterReference($id);
            }
        }
        foreach ($next as $id=>$listen) {
            $this->RegisterReference($id);
            if ($listen) {
                $this->RegisterMessage($id, VM_UPDATE);
            }
        }
        $this->WriteAttributeString('Watches', json_encode($next));
        $this->SetBuffer('MetadataID', (string)$watched);
    }

    private function Target(string $field, array &$references = []): array
    {
        if (!isset(self::FIELDS[$field]) || $field === 'winddir') {
            return [1, 0];
        }
        $id = $this->ReadPropertyInteger('Target_' . $field);
        if ($id === 0) {
            return [0, 0];
        }
        if ($id <= 1 || !IPS_ObjectExists($id)) {
            return [1, 0];
        }
        $references[] = $id;
        $destination = $id;
        $visited = [];
        while (IPS_LinkExists($destination)) {
            if (isset($visited[$destination])) {
                return [1, 0];
            }
            $visited[$destination] = true;
            $destination = IPS_GetLink($destination)['TargetID'];
            if ($destination === 0) {
                return [$id, 0];
            }
            if ($destination === 1 || !IPS_ObjectExists($destination)) {
                return [1, 0];
            }
            $references[] = $destination;
        }
        return [$id, IPS_ScriptExists($destination) ? $destination : 0];
    }

    private function Targets(): object
    {
        $targets = [];
        foreach (self::FIELDS as $field=>$_) {
            [$id, $script] = $this->Target($field);
            if ($id !== 1) {
                $targets[$field] = $script ? 'script' : $id;
            }
        }
        return (object)$targets;
    }

    public function RequestAction($Ident, $Value): void
    {
        if ($Ident !== 'WeatherTarget' || !is_string($Value)) {
            return;
        }
        // Resolve the configured destination on the server. Never accept a client-supplied ID.
        [, $script] = $this->Target($Value);
        if (!$script) {
            return;
        }
        $ids = $this->WeatherIDs($this->SourceID());
        if (empty($ids['CurrentWeather'])) {
            return;
        }
        $current = json_decode(GetValueString($ids['CurrentWeather']), true);
        $station = $this->Station(time());
        $local = (array)$station['local'];
        $value = $local[$Value] ?? $current[$Value] ?? null;
        $variable = isset($local[$Value]) ? $this->ReadPropertyInteger('Local_' . $Value) : 0;
        $this->SendDebug('WeatherTarget', $Value . ' -> ' . $script, 0);
        IPS_RunScriptEx($script, ['INSTANCE'=>$this->InstanceID, 'FIELD'=>$Value,
            'VARIABLE'=>$variable, 'VALUE'=>is_numeric($value) ? (float)$value : '']);
    }

    private function Station(int $now): array
    {
        $limit = max(0, $this->ReadPropertyInteger('MaxAge')) * 60;
        // Only the update timestamp matters, even for string or boolean heartbeats.
        $monitor = $this->ReadPropertyInteger('StationMonitorID');
        $sharedUpdate = null;
        if ($limit && $monitor > 1) {
            $sharedUpdate = IPS_VariableExists($monitor) ? IPS_GetVariable($monitor)['VariableUpdated'] : 0;
        }
        $values = $fallback = [];
        foreach (self::FIELDS as $field=>[$min,$max]) {
            $id = $this->ReadPropertyInteger('Local_' . $field);
            if ($id <= 0) {
                continue;
            }
            $fallback[$field] = true;
            if (!IPS_VariableExists($id)) {
                continue;
            }
            $meta = IPS_GetVariable($id);
            $updated = $sharedUpdate ?? $meta['VariableUpdated'];
            // Never use the initial value of a sensor that has never reported.
            if (!$meta['VariableUpdated'] || ($limit && (!$updated || $now - $updated > $limit)) ||
                !in_array($meta['VariableType'], [1,2], true)) {
                continue;
            }
            $value = (float)GetValue($id);
            if (is_finite($value) && $value >= $min && $value <= $max) {
                $values[$field] = $value;
                unset($fallback[$field]);
            }
        }
        $derived = false;
        if (!isset($values['dew']) && isset($values['temp'], $values['humidity']) && $values['humidity'] > 0) {
            $t = $values['temp'];
            $gamma = log($values['humidity']/100) + (17.62*$t)/(243.12+$t);
            $values['dew'] = round(243.12*$gamma/(17.62-$gamma), 2);
            $derived = true;
            unset($fallback['dew']);
        }
        $missing = implode(', ', array_keys($fallback));
        if ($missing !== $this->GetBuffer('Missing')) {
            $this->SendDebug('Station', $missing === '' ? 'Fallback cleared' : 'Provider fallback: ' . $missing, 0);
            $this->SetBuffer('Missing', $missing);
        }
        return ['local'=>(object)$values,'fallback'=>array_keys($fallback),'derived'=>$derived];
    }

    private function Tides(int $now): array
    {
        $id = $this->ReadPropertyInteger('TidesID');
        if (!$id || !IPS_VariableExists($id) || IPS_GetVariable($id)['VariableType'] !== 3) {
            return [];
        }
        $rows = json_decode(GetValueString($id), true);
        if (!is_array($rows) || !array_is_list($rows)) {
            return [];
        }
        $result = [];
        foreach ($rows as $row) {
            $time = $row['time'] ?? null;
            if (!is_int($time) || $time < $now - 172800 || $time > $now + 17 * 86400 ||
                !in_array($row['type'] ?? null, [0, 1], true) ||
                !is_numeric($row['height'] ?? null) || !is_finite((float)$row['height'])) {
                continue;
            }
            $result[$time] = ['time'=>$time, 'type'=>$row['type'], 'height'=>(float)$row['height']];
        }
        ksort($result);
        return array_values($result);
    }

    private function Payload(int $source, array $ids, bool $schedule = false): array
    {
        $now = time();
        $language = $this->DisplayLanguage();
        $payload = [
            'source'=>$source, 'now'=>$now, 'lang'=>$language,
            'trendDetail'=>$this->ReadPropertyString('TrendDetail'),
            'initialDetails'=>$this->ReadPropertyString('InitialDetails'),
            'showCurrent'=>$this->ReadPropertyBoolean('ShowCurrent'),
            'showTrend'=>$this->ReadPropertyBoolean('ShowTrend'),
            'showForecast'=>$this->ReadPropertyBoolean('ShowForecast'),
            'forecastDays'=>max(0, min(15, $this->ReadPropertyInteger('ForecastDays'))),
            'ready'=>false
        ] + $this->Station($now);
        if (count($ids) !== 5) {
            return $payload;
        }
        foreach ($ids as $key=>$id) {
            $records[$key] = json_decode(GetValueString($id), true);
            if (!is_array($records[$key])) {
                return $payload;
            }
        }
        $meta = $records['Metadata'];
        if (empty($meta['status']['last_success']) || !$records['DailyForecast'] || !$records['CurrentWeather']) {
            return $payload;
        }
        $this->Localize($records, $language, $schedule);
        $tz = new DateTimeZone($meta['timezone'] ?? 'UTC');
        $today = (new DateTimeImmutable('now', $tz))->format('Y-m-d');
        $days = [];
        foreach ($records['DailyForecast'] as $day) {
            if ($day['datetime'] >= $today) {
                $day['endEpoch'] = (new DateTimeImmutable($day['datetime'], $tz))->modify('+1 day')->getTimestamp();
                $days[] = $day;
            }
        }
        // Store the column names only once in the tile transport.
        $hourKeys = explode(',', 'datetime,datetimeEpoch,temp,feelslike,humidity,dew,precip,precipprob,preciptype,snow,snowdepth,windgust,windspeed,winddir,pressure,cloudcover,visibility,solarradiation,solarenergy,uvindex,severerisk,conditions,displayConditions,icon,source');
        $hours = [];
        foreach ($records['HourlyForecast'] as $hour) {
            $row = [];
            foreach ($hourKeys as $key) {
                $row[] = $hour[$key] ?? null;
            }
            $hours[] = $row;
        }
        $payload['ready'] = true;
        return $payload + [
            'targets'=>$this->Targets(),
            'Landscape'=>$this->ReadPropertyString('Landscape'),
            'SceneMode'=>$this->ReadPropertyString('SceneMode'),
            'BoxColors'=>$this->ReadPropertyString('BoxColors'),
            'tides'=>$this->ReadPropertyBoolean('ShowTides') ? $this->Tides($now) : [],
            'ShowFeelsLike'=>$this->ReadPropertyBoolean('ShowFeelsLike'),
            'ShowTidesCurrent'=>$this->ReadPropertyBoolean('ShowTidesCurrent'),
            'ShowTideChart'=>$this->ReadPropertyBoolean('ShowTideChart'),
            'ShowTideHeights'=>$this->ReadPropertyBoolean('ShowTideHeights'),
            'tz'=>$tz->getName(),'today'=>$today,'status'=>$meta['status'],
            'current'=>$records['CurrentWeather'],'days'=>$days,
            'hourKeys'=>$hourKeys, 'hours'=>$hours,'alerts'=>$records['Alerts']
        ];
    }

    private function EncodeView(array $data): string
    {
        return json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
    }

    public function GetVisualizationTile(): string
    {
        $start = hrtime(true);
        $source = $this->SourceID();
        $data = $this->Payload($source, $this->WeatherIDs($source));
        $json = $this->EncodeView($data);
        $html = file_get_contents(__DIR__ . '/assets/index.html');
        $ms = round((hrtime(true) - $start) / 1e6, 1);
        $tile = str_replace('/*VISV_DATA*/', $json, $html);
        $this->SendDebug('GetVisualizationTile', sprintf('%.1f ms, %d bytes', $ms, strlen($tile)), 0);
        return $tile;
    }

    public function MessageSink(int $TimeStamp, int $SenderID, int $Message, array $Data): void
    {
        if ($Message !== VM_UPDATE) {
            return;
        }
        if ($SenderID === $this->ReadPropertyInteger('LanguageID') || $SenderID === $this->ReadPropertyInteger('TidesID') || $SenderID === (int)$this->GetBuffer('MetadataID')) {
            $this->Refresh();
        } else {
            $this->CheckStation();
        }
    }

    public function Refresh(): void
    {
        $source = $this->SourceID();
        $ids = $this->WeatherIDs($source);
        $this->Subscribe($source, $ids);
        $this->SetTimerInterval('TranslateTimer', 0);
        $this->SetBuffer('TranslationQueue', '[]');
        $data = $this->Payload($source, $ids, true);
        $this->SendDebug('Refresh', sprintf('Ready: %d, hours: %d, days: %d, last fetch: %s',
            $data['ready'], count($data['hours'] ?? []), count($data['days'] ?? []),
            !empty($data['status']['success']) ? 'OK' : 'unavailable'), 0);
        $this->SetStatus(!$source ? 201 : ($data['ready'] ? 102 : 202));
        $this->SetTimerInterval('AgeCheck', $source ? 60000 : 0);
        $this->SetBuffer('ViewHour', (string)intdiv($data['now'], 3600));
        $this->SetBuffer('StationState', $this->EncodeView([
            'local'=>$data['local'], 'fallback'=>$data['fallback'], 'derived'=>$data['derived']
        ]));
        $this->UpdateVisualizationValue($this->EncodeView($data));
    }

    public function CheckStation(): void
    {
        $now = time();
        if ((int)$this->GetBuffer('ViewHour') !== intdiv($now, 3600) ||
            !$this->SourceID() || !(int)$this->GetBuffer('MetadataID')) {
            $this->Refresh();
            return;
        }
        $json = $this->EncodeView($this->Station($now));
        if ($json !== $this->GetBuffer('StationState')) {
            $this->SetBuffer('StationState', $json);
            $this->UpdateVisualizationValue($json);
        }
    }
}
