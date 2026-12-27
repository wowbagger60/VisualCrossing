# Visual Crossing Weather · VISC

[English](README.md) · [Deutsch](README.de.md) · [Français](README.fr.md) · [Português (Brasil)](README.pt.md)

Cassanis Automation · IP-Symcon ≥ 8.1 · 1.0 Beta · Build 17

[VisualCrossing](../README.pt.md) · [Visual Crossing View](../VisualCrossingView/README.pt.md)

## Configuração

Após se cadastrar no [Visual Crossing](https://www.visualcrossing.com/sign-up/), você encontrará a chave gratuita da API na sua conta. O plano gratuito inclui atualmente 1.000 registros meteorológicos por dia.

1. Crie **Visual Crossing Weather** e informe a chave da API. Proteja as exportações da configuração.
2. Confira as coordenadas copiadas do Location Control na criação. Sem localização, ambas ficam em 0.
3. Escolha o idioma da previsão e aplique. Confira `Metadata.status.last_success` após a primeira consulta (cerca de três segundos mais o tempo de rede).

O intervalo é de 5 a 60 minutos (padrão 15). A consulta pode ser antecipada para cinco segundos após a hora cheia local. Atualizar manualmente gera outra consulta. Monitore `Metadata.queryCost` e a cota da conta. Para hóspedes, altere o idioma da visualização.

## Dados JSON

Cinco strings somente para leitura permitem disparar eventos. Unidades métricas e horários Unix em segundos. `HourlyForecast` inclui horas anteriores de hoje. `DailyForecast` exclui as horas aninhadas. Sem alertas, `Alerts` contém uma lista vazia.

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

Substitua 12345 pelo ID da instância. As leituras retornam arrays ou `false`. Sem horário, as previsões começam no período atual. Um timestamp seleciona uma hora ou um dia local. Períodos passados ou indisponíveis retornam `false`. Apenas `VISC_Refresh($id)` consulta o serviço (bool).

## Variáveis opcionais

Escolha os campos por grupo. A posição 0 indica a hora atual ou hoje (até 72 horas e 15 dias). Variáveis desmarcadas deixam de receber atualizações. As apresentações personalizadas são mantidas. Em geral, dados ausentes mantêm o valor anterior mesmo na troca de período. Confira o JSON. Rajadas com valor null resultam em 0 e eventos lunares ausentes usam timestamp 0.

Na página inicial, use `Alerts_AlertHeadline` para títulos e `Alerts_AlertText` para detalhes. `Alerts_AlertActive` e `Alerts_AlertCount` refletem os alertas ativos na consulta. A cobertura depende do fornecedor.

**Alertas futuros** e **Alertas futuros - Resumo** incluem apenas avisos com início no futuro. No horário de início, passam para os alertas ativos. (`Alerts_AlertAny`, `Alerts_AlertAnyHeadline`)

## Estado

102 pronto · 201 chave ausente · 202 coordenadas inválidas · 203 acesso negado. Após HTTP 401/403, corrija a chave e aplique. HTTP 429 adia a tentativa por uma hora. Para dados antigos, confira `Metadata.status.error` e `last_success`.

[Timeline API](https://www.visualcrossing.com/resources/documentation/weather-api/timeline-weather-api/)
