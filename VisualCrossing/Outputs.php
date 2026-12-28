<?php declare(strict_types=1);

trait VISCOutputs
{
    private const ICONS = ['unknown','snow','rain','fog','wind','cloudy','partly-cloudy-day',
        'partly-cloudy-night','clear-day','clear-night',
                'showers-day', 'showers-night', 'snow-showers-day', 'snow-showers-night', 'thunder-rain', 'thunder-showers-day', 'thunder-showers-night'];
    private const MOONS = ['New moon','Waxing crescent','First quarter','Waxing gibbous',
        'Full moon','Waning gibbous','Last quarter','Waning crescent'];
    private const COMPASS = ['N','NNE','NE','ENE','E','ESE','SE','SSE','S','SSW','SW','WSW','W','WNW','NW','NNW'];
    private const UNITS = ['temp'=>'TemperatureUnit','wind'=>'WindSpeedUnit','dir'=>'WindDirectionUnit',
                            'rain'=>'PrecipitationUnit','energy'=>'SolarEnergyUnit'];

    private function Unit(string $kind): string
    {
        return isset(self::UNITS[$kind]) ? $this->ReadPropertyString(self::UNITS[$kind]) :
            (['pct'=>'%', 'snow'=>'cm','visibility'=>'km','pressure'=>'hPa','solar'=>'W/m²'][$kind] ?? '');
    }

    private function DataType(string $kind): int
    {
        return match ($kind) {
            'bool'=>0,
            'mask','moon','icon','time','clock','count','risk','pct'=>1,
            'text'=>3,
            default=>2
        };
    }

    // Keep disabled overrides explicit for the Symcon presentation editor.
    private const OPTION_DEFAULTS = [
        'IconActive'=>false, 'IconValue'=>'',
        'ColorActive'=>false, 'ColorValue'=>-1,
        'ContentColorActive'=>false, 'ContentColorValue'=>-1
    ];
    private const INTERVAL_DEFAULTS = self::OPTION_DEFAULTS + [
        'PrefixActive'=>false, 'PrefixValue'=>'',
        'SuffixActive'=>false, 'SuffixValue'=>'',
        'DigitsActive'=>false, 'DigitsValue'=>0
    ];

    private function LabelledValues(string $kind): array
    {
        $labels = [];
        $icons = [];
        if ($kind === 'mask') {
            $labels[] = $this->Translate('No precipitation reported');
            for ($mask=1; $mask<=15; $mask++) {
                $parts = [];
                foreach ([1=>'Rain',2=>'Snow',4=>'Freezing rain',8=>'Ice'] as $bit=>$name) {
                    if ($mask & $bit) {
                        $parts[] = $this->Translate($name);
                    }
                }
                $labels[] = implode(', ', $parts);
            }
        } elseif ($kind === 'icon') {
            $labels = array_map(fn($s)=>$this->Translate($s), ['Unknown','Snow','Rain','Fog','Wind','Cloudy',
                'Partly cloudy (day)','Partly cloudy (night)','Clear (day)','Clear (night)',
                'Showers (day)', 'Showers (night)', 'Snow showers (day)', 'Snow showers (night)', 'Thunderstorm with rain', 'Thunder showers (day)', 'Thunder showers (night)']);
            $icons = ['circle-question','snowflake','cloud-rain','smog','wind','cloud','cloud-sun','cloud-moon','sun','moon',
                'cloud-sun-rain', 'cloud-moon-rain', 'snowflake', 'snowflake', 'cloud-bolt', 'cloud-bolt', 'cloud-bolt'];
        } else {
            foreach (self::MOONS as $i=>$label) {
                $labels[] = ['🌑','🌒','🌓','🌔','🌕','🌖','🌗','🌘'][$i] . ' ' . $this->Translate($label);
            }
        }
        return $this->IntegerLabels($labels, $icons);
    }

    // Read-only integers use single-value intervals, never an action selector.
    private function IntegerLabels(array $labels, array $icons = []): array
    {
        $intervals = [];
        foreach ($labels as $value=>$caption) {
            $interval = [
                'IntervalMinValue'=>$value, 'IntervalMaxValue'=>$value,
                'ConstantActive'=>true, 'ConstantValue'=>$caption
            ];
            if (isset($icons[$value])) {
                $interval += ['IconActive'=>true, 'IconValue'=>$icons[$value]];
            }
            $intervals[] = $interval + self::INTERVAL_DEFAULTS;
        }
        return [
            'PRESENTATION'=>VARIABLE_PRESENTATION_VALUE_PRESENTATION, 'DIGITS'=>0,
            'INTERVALS_ACTIVE'=>true, 'INTERVALS'=>$this->Encode($intervals)
        ];
    }

    private function Presentation(string $kind, string $unit): array
    {
        if (in_array($kind, ['moon','mask','icon'], true)) {
            return $this->LabelledValues($kind);
        }
        if ($kind === 'time' || $kind === 'clock') {
            return ['PRESENTATION'=>VARIABLE_PRESENTATION_DATE_TIME,'DATE'=>$kind === 'time' ? 1 : 0,'TIME'=>1];
        }
        $p = ['PRESENTATION'=>VARIABLE_PRESENTATION_VALUE_PRESENTATION];
        if ($kind === 'bool') {
            return $p + [
                'OPTIONS'=>$this->Encode([
                    ['Value'=>false,'Caption'=>$this->Translate('No warning')] + self::OPTION_DEFAULTS,
                    ['Value'=>true,'Caption'=>$this->Translate('Warning')] + self::OPTION_DEFAULTS
                ])];
        }
        if ($kind === 'text') {
            return $p;
        }
        if ($unit === 'compass') {
            $intervals = [];
            for ($i=0; $i<=16; $i++) {
                $label = $this->Translate(self::COMPASS[$i%16]);
                $intervals[] = ['IntervalMinValue'=>max(0, $i*22.5-11.25),'IntervalMaxValue'=>min(360, $i*22.5+11.25),
                    'ConstantActive'=>true,'ConstantValue'=>$label] + self::INTERVAL_DEFAULTS;
            }
            return $p + ['INTERVALS_ACTIVE'=>true,'INTERVALS'=>$this->Encode($intervals)];
        }
        $digits = match ($kind) {
            'phase'=>3, 'rain','energy'=>2, 'pct','count','risk','dir'=>0, default=>1
        };
        return $p + ['DIGITS'=>$digits,'SUFFIX'=>$unit === '' ? '' : ' ' . $unit];
    }

    private function ConfigureVariables(): void
    {
        $map = json_decode($this->ReadAttributeString('VariableMap'), true) ?: [];
        foreach ($map as $entry) {
            if (!empty($entry['active'])) {
                $this->UnregisterReference($entry['id']);
            }
        }
        foreach ($map as $index=>$entry) {
            $map[$index]['active'] = false;
        }
        foreach (self::KEYS as $group=>$keys) {
            $slots = match ($group) {
                'Hourly'=>min(72, $this->ReadPropertyInteger('HourlySlots')),
                'Daily'=>min(15, $this->ReadPropertyInteger('DailySlots')),
                default=>1
            };
            $category = $group . 'Category';
            $parent = $map[$category]['id'] ?? 0;
            $forecast = in_array($group, ['Hourly','Daily'], true);
            foreach ($keys as $pos=>$key) {
                if (!$this->ReadPropertyBoolean($group . '_' . $key) || $slots < 1) {
                    continue;
                }
                if (!$parent || !IPS_CategoryExists($parent)) {
                    $parent = IPS_CreateCategory();
                    IPS_SetParent($parent, $this->InstanceID);
                    IPS_SetIdent($parent, $category);
                    IPS_SetName($parent, $this->Translate(self::GROUPS[$group]));
                    $map[$category] = ['id'=>$parent];
                }
                [$kind,$label] = self::FIELDS[$key];
                $unit = $this->Unit($kind);
                $presentation = $this->Presentation($kind, $unit);
                $standard = md5(serialize($presentation));
                for ($slot=0; $slot<$slots; $slot++) {
                    $ident = $group . '_' . ($forecast ? $slot . '_' : '') . $key;
                    $entry = $map[$ident] ?? [];
                    $id = $entry['id'] ?? 0;
                    $new = !$id || !IPS_VariableExists($id);
                    if ($new) {
                        $id = IPS_CreateVariable($this->DataType($kind));
                        IPS_SetParent($id, $parent);
                        IPS_SetIdent($id, $ident);
                        IPS_SetName($id, ($forecast ? 'Slot ' . $slot . ' ' : '') . $this->Translate($label));
                        IPS_SetPosition($id, $slot*100 + $pos);
                        $entry = ['id'=>$id,'group'=>$group,'slot'=>$slot,'key'=>$key,'unit'=>$unit];
                    }
                    // Migrate only original Build 15 labels, once per variable.
                    if (in_array($key, ['AlertAny', 'AlertAnyHeadline'], true) && empty($entry['upcomingLabel'])) {
                        $old = $key === 'AlertAny'
                            ? ['Warnings', 'Warnungen', 'Alertes', 'Alertas']
                            : ['Warning headlines', 'Warnungen - Kurzfassung', 'Alertes - Résumé', 'Alertas - Resumo'];
                        if (!$new && in_array(IPS_GetName($id), $old, true)) {
                            IPS_SetName($id, $this->Translate($label));
                        }
                        $entry['upcomingLabel'] = true;
                    }
                    // Only update an unchanged, previously installed module default.
                    $noMoon = !$new && in_array($key, ['moonriseEpoch','moonsetEpoch'], true) && GetValue($id) === 0;
                    if ($noMoon) {
                        $this->MoonDisplay($entry, true);
                    } elseif ($new || (($entry['standard'] ?? '') !== $standard &&
                        ($entry['snapshot'] ?? '') === $this->Snapshot($id))) {
                        if (IPS_SetVariableCustomPresentation($id, $presentation)) {
                            $entry['standard'] = $standard;
                            $entry['snapshot'] = $this->Snapshot($id);
                            $entry['unit'] = $unit;
                        }
                    }
                    $this->RegisterReference($id);
                    $entry['active'] = true;
                    $map[$ident] = $entry;
                }
            }
        }
        $this->WriteAttributeString('VariableMap', $this->Encode($map));
    }

    private function Snapshot(int $id): string
    {
        $variable = IPS_GetVariable($id);
        return md5(serialize([IPS_GetVariablePresentation($id), $variable['VariableCustomPresentation'] ?? null]));
    }

    private function Convert(string $kind, mixed $value, string $unit): mixed
    {
        if ($kind === 'mask') {
            $mask = 0;
            foreach ((array)$value as $type) {
                $mask |= ['rain'=>1,'snow'=>2,'freezingrain'=>4,'ice'=>8][$type] ?? 0;
            }
            return $mask;
        }
        if ($kind === 'icon') {
            return (int)array_search($value, self::ICONS, true);
        }
        if ($kind === 'text') {
            return is_string($value) ? $value : null;
        }
        if ($kind === 'bool') {
            return (bool)$value;
        }
        if (!is_numeric($value)) {
            return null;
        }
        if ($kind === 'moon') {
            return ((int)round((float)$value*8)) % 8;
        }
        if ($this->DataType($kind) === 1) {
            return is_int($value) ? $value : (int)round((float)$value);
        }
        $number = (float)$value;
        return match ($unit) {
            '°F'=>$number*1.8+32, 'm/s','kWh/m²'=>$number/3.6, 'mph'=>$number/1.609344,
            'kn'=>$number/1.852, 'inch'=>$number/25.4, default=>$number
        };
    }

    private function MoonDisplay(array &$entry, bool $absent): bool
    {
        $id = $entry['id'];
        $presentation = $absent
            ? $this->IntegerLabels([0=>$this->Translate('No event')])
            : $this->Presentation('clock', '');
        $standard = md5(serialize($presentation));
        if (($entry['standard'] ?? '') === $standard || ($entry['snapshot'] ?? '') !== $this->Snapshot($id)) {
            return false;
        }
        if (!IPS_SetVariableCustomPresentation($id, $presentation)) {
            return false;
        }
        $entry['standard'] = $standard;
        $entry['snapshot'] = $this->Snapshot($id);
        return true;
    }

    private function AlertTime(array $alert, array $names, DateTimeZone $tz): ?int
    {
        foreach ($names as $name) {
            foreach ([$name . 'Epoch', $name] as $key) {
                $value = $alert[$key] ?? null;
                if (is_numeric($value)) {
                    return (int)$value;
                }
                if (is_string($value) && trim($value) !== '') {
                    try {
                        return (new DateTimeImmutable($value, $tz))->getTimestamp();
                    } catch (Throwable) {
                        $this->SendDebug('Alerts', 'Invalid ' . $key, 0);
                    }
                }
            }
        }
        return null;
    }

    private function AlertValues(array $alerts, int $now): array
    {
        $tz = $this->GetTimezone();
        $upcomingHeadlines = $headlines = $texts = [];
        $upcoming = false;
        $count = 0;
        $next = null;
        foreach ($alerts as $alert) {
            $start = $this->AlertTime($alert, ['onset','effective'], $tz);
            $end = $this->AlertTime($alert, ['ends','expires'], $tz);
            if ($end !== null && ($end <= $now || ($start !== null && $end <= $start))) {
                continue;
            }
            $boundary = $start > $now ? $start : $end;
            if ($boundary !== null && ($next === null || $next > $boundary)) {
                $next = $boundary;
            }
            $title = trim((string)($alert['headline'] ?? ''));
            if ($title === '') {
                $title = trim((string)($alert['event'] ?? ''));
            }
            $title = str_replace(["\r\n","\r","\n"], ' ', $title);
            if ($start !== null && $start > $now) {
                $upcoming = true;
                if ($title !== '') {
                    $upcomingHeadlines[] = $title;
                }
                continue;
            }
            $count++;
            if ($title !== '') {
                $headlines[] = $title;
            }
            $dates = [];
            foreach ([$start, $end] as $time) {
                if ($time !== null) {
                    $dates[] = (new DateTimeImmutable('@' . $time))->setTimezone($tz)->format('d.m.Y H:i');
                }
            }
            $range = implode(' – ', $dates);
            if (count($dates) === 1) {
                $range = $this->Translate($start === null ? 'Until' : 'From') . ' ' . $range;
            }
            $body = trim((string)($alert['description'] ?? ''));
            $text = trim(implode("\n", array_filter([$title, $range, $body], 'strlen')));
            if ($text !== '') {
                $texts[] = $text;
            }
        }
        $this->SetTimerInterval('AlertTimer', $next === null ? 0 : min(86400, max(1, $next - $now)) * 1000);
        return ['AlertAnyHeadline'=>implode("\n", $upcomingHeadlines), 'AlertAny'=>$upcoming,
                'AlertActive'=>$count > 0, 'AlertCount'=>$count,
                'AlertHeadline'=>implode("\n", $headlines), 'AlertText'=>implode("\n\n", $texts)];
    }

    public function CheckAlerts(): void
    {
        if (!IPS_SemaphoreEnter('VISC.' . $this->InstanceID, 20000)) {
            $this->SetTimerInterval('AlertTimer', 5000);
            return;
        }
        try {
            $this->SetTimerInterval('AlertTimer', 0);
            $values = $this->AlertValues($this->Alerts() ?: [], time());
            $map = json_decode($this->ReadAttributeString('VariableMap'), true) ?: [];
            foreach ($values as $key=>$value) {
                $entry = $map['Alerts_' . $key] ?? [];
                if (!empty($entry['active']) && IPS_VariableExists($entry['id']) && GetValue($entry['id']) !== $value) {
                    SetValue($entry['id'], $value);
                }
            }
        } finally {
            IPS_SemaphoreLeave('VISC.' . $this->InstanceID);
        }
    }

    private function UpdateOutputs(array $payload): void
    {
        $now = time();
        $days = $this->ValidDailyForecast() ?: [];
        $current = $payload['CurrentWeather'];
        if (($days[0]['datetime'] ?? '') === (new DateTimeImmutable('now', $this->GetTimezone()))->format('Y-m-d')) {
            foreach (['moonriseEpoch','moonsetEpoch'] as $key) {
                $current[$key] = $days[0][$key] ?? 0;
            }
        }
        $records = ['Current'=>[$current],'Daily'=>$days,'Hourly'=>$this->ValidHourlyForecast() ?: [],
                    'Alerts'=>[$this->AlertValues($payload['Alerts'], $now)]];
        $map = json_decode($this->ReadAttributeString('VariableMap'), true) ?: [];
        $changed = false;
        foreach ($map as $index=>$entry) {
            if (empty($entry['active']) || !IPS_VariableExists($entry['id'])) {
                continue;
            }
            $row = $records[$entry['group']][$entry['slot']] ?? null;
            if (!$row) {
                continue;
            }
            $key = $entry['key'];
            $field = $key === 'MoonPhaseText' ? 'moonphase' : $key;
            $value = $row[$field] ?? null;
            if ($value === null) {
                if (in_array($key, ['moonriseEpoch','moonsetEpoch'], true)
                    || ($key === 'windgust' && array_key_exists($field, $row))) {
                    $value = 0;
                } elseif ($key === 'preciptype' && array_key_exists($field, $row)) {
                    $value = [];
                } else {
                    continue;
                }
            }
            $result = $this->Convert(self::FIELDS[$key][0], $value, $entry['unit']);
            if ($result !== null) {
                if (in_array($key, ['moonriseEpoch','moonsetEpoch'], true) && $this->MoonDisplay($map[$index], $result === 0)) {
                    $changed = true;
                }
                SetValue($entry['id'], $result);
            }
        }
        if ($changed) {
            $this->WriteAttributeString('VariableMap', $this->Encode($map));
        }
    }
}
