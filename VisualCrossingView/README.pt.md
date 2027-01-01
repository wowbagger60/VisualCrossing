# Visual Crossing View · VISV

[English](README.md) · [Deutsch](README.de.md) · [Français](README.fr.md) · [Português (Brasil)](README.pt.md)

Cassanis Automation · IP-Symcon ≥ 8.1 · 1.0 Beta · Build 21

[VisualCrossing](../README.pt.md) · [VisualCrossing](../VisualCrossing/README.pt.md)

## Configuração

Crie **Visual Crossing View**, selecione a instância VISC e aplique. Adicione a visualização ao painel. Ela usa as cinco variáveis JSON sem exigir variáveis individuais ou outra chave de API.

**Cores dos cartões** – Padrão mantém o azul das medições. Apenas condições atuais aplica as cores da paisagem às medições. Todos os cartões podem ter um tom suave (padrão) ou intenso. Mar e Colinas são opções separadas. A seleção anterior Mar / Colinas passa a ser Mar.

**Dias de previsão** – 0 oculta a previsão, 1 mostra hoje e 15 é o padrão. As condições atuais e as marés continuam disponíveis. Use o título do cartão para o local. O botão laranja no canto superior direito abre os alertas. Após duas falhas consecutivas, aparece a última atualização bem-sucedida no horário local. Tela cheia disponível a partir do Symcon 9.1.

## Previsão

Selecione **Tempo atual**, **Tendência do tempo** e **Previsão do tempo** separadamente. O tempo atual e a previsão estão ativos por padrão. Ocultar o tempo atual também oculta os alertas e as marés atuais. Sem seleção, o bloco fica vazio.

O gráfico recolhível mostra temperaturas mínimas e máximas, probabilidade e volume de precipitação, vento, rajadas e direção do vento. O modo padrão mostra valores diários. O detalhado inclui curvas horárias, noites sombreadas, hora atual, fases principais da Lua e a curva interpolada das marés quando disponível. Apenas a primeira abre a tendência se estiver visível ou o primeiro dia se estiver oculta. Nenhuma recolhe todas as seções. Todas abre todas as seções visíveis. Em telas estreitas, deslize na horizontal. Com a previsão do tempo ativada, toque em um dia na tendência para ver o resumo e a previsão horária, se estiver completa. Zero dias oculta toda a previsão. Nenhuma consulta adicional é necessária.

**Configurações avançadas**

Modo de compatibilidade com IPSView — Opção de teste para IPSView. Desativa a tela cheia deste bloco a partir do Symcon 9.1.

Toque no dia para abrir ou fechar a previsão horária completa. Deslize na horizontal e toque na hora para ver detalhes. A linha vertical tracejada indica a hora local e a curva tracejada mostra a sensação térmica. O raio a partir de 70 pontos indica potencial de tempestade. Toque no símbolo laranja para ler os alertas.

O Symcon controla o tema claro ou escuro. Configure a paisagem, a exibição estática ou animada, a curva de sensação térmica e as marés na instância.

## Idiomas

Associe uma variável de texto com `de`, `en`, `fr` ou `pt` (Brasil). A escolha vale para todos os clientes da visualização. Valores inválidos usam o idioma configurado. Para grupos independentes, crie visualizações separadas com a mesma VISC.

Rótulos e termos comuns são traduzidos localmente. Se os idiomas diferirem, o TextTranslator opcional pode enviar descrições, termos desconhecidos e alertas ao serviço configurado, que pode cobrar pela tradução. O original permanece até chegar a tradução do cache ou do serviço. A troca de idioma não gera outra consulta meteorológica.

Use o mesmo idioma de origem da instância Weather. Para exibir `pt`, configure o destino `pt-BR` no TextTranslator. A depuração mostra o código e a mensagem de erro.

[TextTranslator](https://github.com/wowbagger60/TextTranslator)

## Estação e destinos

Associe sensores numéricos nas unidades indicadas. Apenas as condições atuais mudam. Use mm/h para chuva. O ponto de orvalho medido tem prioridade, seguido do cálculo pela temperatura e umidade locais e do valor do fornecedor. Se os dados voltarem ao fornecedor, confira `VariableUpdated`. O limite padrão é de 30 minutos. Zero desativa a verificação de idade.

Por padrão, a visualização verifica cada medição separadamente. Para estações que só informam mudanças, selecione uma variável de monitoramento atualizada regularmente, como o relógio da estação. Apenas o horário `VariableUpdated` é usado. Se a variável estiver ausente ou desatualizada, a visualização usa os dados do provedor. Falhas de sensores individuais podem passar despercebidas.

O toque executa scripts, inclusive por link. Outros destinos abrem com `openObject`. Confira o acesso de hóspedes. 1 = sem destino, 0 = raiz.

## Marés

Associe uma string JSON atualizada externamente. Use segundos Unix, maré alta (1) ou baixa (0) e metros em relação ao nível de referência da fonte. A curva estimada liga extremos opostos separados por menos de nove horas.

```json
[{"time":1798275420,"type":1,"height":0.81},{"time":1798297740,"type":0,"height":-0.7}]
```

## Estado

102 pronto · 201 verificar a origem · 202 aguardando dados completos. `VISV_Refresh($id)` atualiza a visualização com dados locais.
