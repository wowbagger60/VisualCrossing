# Visual Crossing Weather · VISC

[English](README.md) · [Deutsch](README.de.md) · [Français](README.fr.md) · [Português (Brasil)](README.pt.md)

Cassanis Automation · IP-Symcon ≥ 8.1 · 1.0 Beta · Build 21

[VisualCrossing](../README.fr.md) · [Visual Crossing View](../VisualCrossingView/README.fr.md)

## Configuration

Après votre inscription sur [Visual Crossing](https://www.visualcrossing.com/sign-up/), vous trouverez votre clé API gratuite dans votre compte. L’offre gratuite inclut actuellement 1 000 enregistrements météo par jour.

1. Créez **Visual Crossing Weather** et saisissez la clé API. Protégez les exports de configuration.
2. Vérifiez les coordonnées copiées depuis Location Control à la création. Sans position, elles valent 0, 0.
3. Choisissez la langue des prévisions et validez. Vérifiez `Metadata.status.last_success` après la première requête (environ trois secondes plus le délai réseau).

L’intervalle est de 5 à 60 minutes (15 par défaut). La requête peut être avancée à cinq secondes après l’heure pleine locale. Une actualisation manuelle ajoute une requête. Surveillez `Metadata.queryCost` et votre quota. Pour les visiteurs, changez la langue de la vue.

## Données JSON

Cinq chaînes en lecture seule permettent de déclencher des événements. Unités métriques et temps Unix en secondes. `HourlyForecast` inclut les heures passées du jour. `DailyForecast` exclut les heures imbriquées. Sans alerte, `Alerts` contient une liste vide.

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

Remplacez 12345 par l’ID de l’instance. Les lectures renvoient un tableau ou `false`. Sans date, les prévisions commencent à la période courante. Un horodatage sélectionne une heure ou un jour local. Une période passée ou absente donne `false`. Seul `VISC_Refresh($id)` interroge le service (bool).

## Variables facultatives

Choisissez les champs par groupe. Le rang 0 représente l’heure en cours ou aujourd’hui (72 heures et 15 jours maximum). Les variables désélectionnées restent sans mise à jour. Les présentations personnalisées sont conservées. Une valeur absente conserve généralement la précédente, même au changement de période. Vérifiez le JSON. Une rafale à null donne 0, un événement lunaire absent donne un horodatage de 0.

Pour l’accueil, utilisez `Alerts_AlertHeadline` pour les titres et `Alerts_AlertText` pour les détails. `Alerts_AlertActive` et `Alerts_AlertCount` indiquent les alertes actives lors de la requête. La couverture dépend du fournisseur.

**Alertes à venir** et **Alertes à venir - Résumé** incluent uniquement les alertes dont le début est à venir. Dès leur début, elles passent aux alertes en cours. (`Alerts_AlertAny`, `Alerts_AlertAnyHeadline`)

## État

102 prêt · 201 clé absente · 202 coordonnées invalides · 203 accès refusé. Après HTTP 401/403, corrigez la clé et validez. HTTP 429 reporte la tentative d’une heure. Si les données restent anciennes, vérifiez `Metadata.status.error` et `last_success`.

[Timeline API](https://www.visualcrossing.com/resources/documentation/weather-api/timeline-weather-api/)
