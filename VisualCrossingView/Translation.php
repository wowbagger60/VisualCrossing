<?php declare(strict_types=1);

trait VISVTranslation
{
    private const LANGUAGES = ['de','en','fr','pt'];

    private function DisplayLanguage(): string
    {
        $id = $this->ReadPropertyInteger('LanguageID');
        if ($id > 1 && IPS_VariableExists($id) && IPS_GetVariable($id)['VariableType'] === 3) {
            $code = strtolower(trim(GetValueString($id)));
            if (in_array($code, self::LANGUAGES, true)) {
                return $code;
            }
        }
        $code = $this->ReadPropertyString('UILanguage');
        if ($code === 'auto') {
            $code = strtolower(substr(IPS_GetSystemLanguage(), 0, 2));
        }
        return in_array($code, self::LANGUAGES, true) ? $code : 'en';
    }

    private function Translator(): int
    {
        $id = $this->ReadPropertyInteger('TranslatorID');
        if ($id <= 1 || !IPS_InstanceExists($id) || !function_exists('TEXTR_TranslateText')) {
            return 0;
        }
        $module = IPS_GetInstance($id)['ModuleInfo']['ModuleID'];
        $name = IPS_GetModule($module)['ModuleName'];
        return strtolower(str_replace(' ', '', $name)) === 'texttranslator' ? $id : 0;
    }

    public function GetConfigurationForm(): string
    {
        $form = json_decode(file_get_contents(__DIR__ . '/form.json'), true, 512, JSON_THROW_ON_ERROR);
        foreach (IPS_GetModuleList() as $module) {
            if (strtolower(str_replace(' ', '', IPS_GetModule($module)['ModuleName'])) === 'texttranslator') {
                foreach ($form['elements'] as &$item) {
                    if (($item['name'] ?? '') === 'TranslatorID') {
                        $item['type'] = 'SelectModule';
                        $item['moduleID'] = $module;
                    }
                }
                unset($item);
                break;
            }
        }
        return $this->EncodeView($form);
    }

    private function Localize(array &$records, string $lang, bool $schedule): void
    {
        $source = $records['Metadata']['lang'] ?? '';
        $id = $this->Translator();
        $target = $lang === 'pt' ? 'pt-BR' : $lang;
        $cache = json_decode($this->GetBuffer('Translations'), true) ?: [];
        $jobs = [];
        $dictionary = [];
        $rows = json_decode(file_get_contents(__DIR__ . '/conditions.json'), true, 512, JSON_THROW_ON_ERROR);
        $column = array_search($lang, self::LANGUAGES, true);
        $from = array_search($source, self::LANGUAGES, true);
        foreach ($rows as $row) {
            if ($from !== false) {
                foreach (explode('|', $row[$from]) as $term) {
                    $dictionary[strtolower($term)] = explode('|', $row[$column])[0];
                }
            }
        }
        $lookup = function (string $text, string $context) use ($id, $target, $source, &$jobs, $cache): string {
            if (!$id || trim($text) === '') {
                return $text;
            }
            $key = hash('sha256', $this->EncodeView([$id,$source,$target,$context,$text]));
            if (isset($cache[$key])) {
                return $cache[$key];
            }
            $jobs[$key] = [$id,$target,$context,$text];
            return $text;
        };
        if ($lang !== $source) {
            foreach ($records['Alerts'] as &$alert) {
                foreach (['event','headline','description'] as $key) {
                    if (!empty($alert[$key]) && is_string($alert[$key])) {
                        $translated = $lookup($alert[$key], 'Official weather warning or headline. Translate fully and faithfully. Preserve severity, certainty, affected areas, timing, quantities, units and protective instructions. Do not add advice or infer a warning level.');
                        if ($translated !== $alert[$key]) {
                            $alert['original'][$key] = $alert[$key];
                            $alert[$key] = $translated;
                        }
                    }
                }
            }
            unset($alert);
            $conditions = function (array &$record) use ($dictionary,$lookup): void {
                if (empty($record['conditions']) || !is_string($record['conditions'])) {
                    return;
                }
                $parts = [];
                foreach (explode(',', $record['conditions']) as $term) {
                    $term = trim($term);
                    $parts[] = $dictionary[strtolower($term)] ?? $lookup($term, 'Short weather condition for a compact weather tile. Use a concise, idiomatic meteorological label. Preserve intensity and precipitation type. Do not add a full sentence.');
                }
                $record['displayConditions'] = implode(', ', $parts);
            };
            $conditions($records['CurrentWeather']);
            foreach ($records['DailyForecast'] as &$day) {
                $conditions($day);
                if (!empty($day['description'])) {
                    $day['description'] = $lookup($day['description'], 'Daily weather forecast for a compact display. Use natural local weather terminology. Preserve timing, uncertainty, intensity, quantities and units. Distinguish precipitation amount, rate and probability. Do not convert units.');
                }
            }
            unset($day);
            foreach ($records['HourlyForecast'] as &$hour) {
                $conditions($hour);
            }
            unset($hour);
        }
        if ($schedule) {
            $this->SetBuffer('TranslationQueue', $this->EncodeView($jobs));
            $this->SetTimerInterval('TranslateTimer', $jobs ? 1000 : 0);
        }
    }

    // Only the timer may call a paid service. Render and language updates never wait for it.
    public function TranslatePending(): void
    {
        $lock = 'VISV.Translate.' . $this->InstanceID;
        if (!IPS_SemaphoreEnter($lock, 0)) {
            return;
        }
        try {
            $this->SetTimerInterval('TranslateTimer', 0);
            $queue = json_decode($this->GetBuffer('TranslationQueue'), true) ?: [];
            $started = microtime(true);
            $changed = false;
            $delay = 1000;
            foreach (array_slice($queue, 0, 6, true) as $key=>[$id,$target,$context,$text]) {
                $lang = $this->DisplayLanguage();
                if ($id !== $this->Translator() || ($lang === 'pt' ? 'pt-BR' : $lang) !== $target) {
                    break;
                }
                $result = TEXTR_TranslateText($id, $text, $target, $context);
                if (($result['Status'] ?? -1) !== 0 || !is_string($result['Text'] ?? null) || trim($result['Text']) === '') {
                    $status = $result['Status'] ?? -1;
                    $message = trim((string)($result['Message'] ?? ''));
                    $this->SendDebug('TextTranslator', 'Status ' . $status . ($message === '' ? '' : ' - ' . $message), 0);
                    $delay = $status === 2 ? 15000 : 900000;
                    break;
                }
                $cache = json_decode($this->GetBuffer('Translations'), true) ?: [];
                $cache[$key] = $result['Text'];
                $this->SetBuffer('Translations', $this->EncodeView(array_slice($cache, -256, null, true)));
                $changed = true;
                if (microtime(true) - $started > 2) {
                    break;
                }
            }
            if ($changed) {
                $this->Refresh();
            }
            if ($delay !== 1000) {
                $this->SetTimerInterval('TranslateTimer', $delay);
            }
        } catch (Throwable $e) {
            $this->SendDebug('TextTranslator', get_class($e), 0);
            $this->SetTimerInterval('TranslateTimer', 900000);
        } finally {
            IPS_SemaphoreLeave($lock);
        }
    }
}
