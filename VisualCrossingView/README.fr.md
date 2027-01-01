# Visual Crossing View · VISV

[English](README.md) · [Deutsch](README.de.md) · [Français](README.fr.md) · [Português (Brasil)](README.pt.md)

Cassanis Automation · IP-Symcon ≥ 8.1 · 1.0 Beta · Build 21

[VisualCrossing](../README.fr.md) · [VisualCrossing](../VisualCrossing/README.fr.md)

## Mise en service

Créez **Visual Crossing View**, sélectionnez l’instance VISC et validez. Ajoutez la vue aux tuiles. Elle lit les cinq variables JSON sans exiger de variables individuelles ni de deuxième clé API.

**Couleur des panneaux** – Standard conserve le bleu des mesures. Météo actuelle uniquement applique les couleurs du paysage aux mesures. Tous les panneaux peuvent recevoir une teinte légère (par défaut) ou soutenue. Mer et Collines sont désormais distincts. Le choix Mer / Collines devient Mer.

**Nombre de jours de prévision** – 0 masque les prévisions, 1 affiche la journée en cours, 15 est la valeur par défaut. La météo actuelle et les marées restent disponibles. Utilisez le titre de la tuile pour le lieu. Le bouton orange en haut à droite ouvre les alertes. Après deux échecs consécutifs, la dernière mise à jour réussie apparaît en heure locale. Le plein écran est pris en charge dès Symcon 9.1.

## Prévisions

Activez séparément **Météo actuelle**, **Tendance météo** et **Prévisions météo**. La météo actuelle et les prévisions sont activées par défaut. Masquer la météo actuelle masque aussi les alertes et les marées actuelles. Sans sélection, la tuile reste vide.

Le graphique repliable indique les températures minimales et maximales, la probabilité et la quantité de précipitations, le vent, les rafales et la direction du vent. Le mode standard affiche les valeurs quotidiennes. Le mode détaillé ajoute les courbes horaires, les nuits ombrées, l’heure actuelle, les principales phases lunaires et la courbe interpolée des marées si disponible. La première uniquement ouvre la tendance si elle est visible, sinon le premier jour. Aucune replie toutes les sections. Toutes ouvre toutes les sections visibles. Faites défiler horizontalement sur les petites tuiles. Si les prévisions météo sont activées, touchez un jour de la tendance pour afficher ses données et les prévisions horaires si elles sont complètes. Zéro jour masque les prévisions. Aucune requête météo supplémentaire.

**Paramètres avancés**

Mode de compatibilité IPSView — Option de test pour IPSView. Désactive le plein écran de cette tuile à partir de Symcon 9.1.

Touchez un jour pour déplier ou replier les prévisions horaires complètes. Faites défiler horizontalement et touchez une heure pour les détails. La verticale en pointillés suit l’heure locale, la courbe en tirets indique le ressenti. L’éclair dès 70 points signale un potentiel orageux. Touchez le symbole orange pour lire les alertes.

Symcon gère le thème clair ou sombre. Réglez le paysage, la météo fixe ou animée, la courbe du ressenti et les marées dans l’instance.

## Langues

Associez une variable texte contenant `de`, `en`, `fr` ou `pt` (Brésil). Le choix vaut pour tous les clients de cette vue. Une valeur invalide rétablit la langue configurée. Pour des groupes indépendants, créez plusieurs vues sur la même instance VISC.

Les libellés et termes courants sont traduits localement. Si les langues diffèrent, TextTranslator peut transmettre les descriptions, termes inconnus et alertes au service configuré, potentiellement payant. L’original reste affiché jusqu’à réception de la traduction du cache ou du service. Changer de langue ne relance aucune requête météo.

Utilisez la même langue source que dans l’instance Weather. Pour afficher la langue `pt`, configurez la cible `pt-BR` dans TextTranslator. Le journal de débogage indique le code et le message d’erreur.

[TextTranslator](https://github.com/wowbagger60/TextTranslator)

## Station et cibles

Associez des capteurs numériques dans les unités indiquées. Seules les conditions actuelles changent. Utilisez les mm/h pour la pluie. Le point de rosée mesuré prime, suivi du calcul à partir de la température et de l’humidité locales, puis de la valeur du fournisseur. En cas de retour au fournisseur, vérifiez `VariableUpdated`. Le délai par défaut est de 30 minutes. Zéro désactive le contrôle d’âge.

Par défaut, la vue vérifie chaque mesure séparément. Si la station ne signale que les changements, choisissez une variable de surveillance régulièrement actualisée, par exemple l’horloge de la station. Seul son horodatage `VariableUpdated` compte. Si elle manque ou devient obsolète, la vue utilise les données du fournisseur. Une panne isolée peut passer inaperçue.

Un appui exécute le script ciblé, même via un lien. Les autres cibles s’ouvrent avec `openObject`. Vérifiez les accès invités. 1 = aucune cible, 0 = racine.

## Marées

Associez une chaîne JSON mise à jour séparément. Utilisez des secondes Unix, pleine mer (1) ou basse mer (0) et des mètres par rapport au niveau de référence de la source. La courbe estimée relie les extrêmes opposés espacés de moins de neuf heures.

```json
[{"time":1798275420,"type":1,"height":0.81},{"time":1798297740,"type":0,"height":-0.7}]
```

## État

102 prêt · 201 vérifier la source · 202 en attente de données complètes. `VISV_Refresh($id)` actualise la vue avec les données locales.
