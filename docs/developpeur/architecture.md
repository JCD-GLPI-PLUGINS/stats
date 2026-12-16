---
title: Architecture
parent: Documentation développeur
nav_order: 1
---

# Architecture

## Les fichiers

| Fichier | Rôle |
|---|---|
| `setup.php` | Version, bornes GLPI, crochets (`plugin_init_stats`). |
| `hook.php`, `sql/install.php`, `sql/uninstall.php` | Installation et mise à jour (même code : droits, reprise des anciens favoris en recherches sauvegardées, retrait de ce que laissait l'ancienne liste hotline : `PluginStatsInstall::dropHotlineList()`, messages de compatibilité) et désinstallation. |
| `front/stats.php` | La page : barre d'onglets, bandeau des plugins lus, filtres et recherches sauvegardées, onglets crédits, tickets et satisfaction, exports CSV. |
| `front/tickets.modal.php`, `front/satisfaction.modal.php`, `front/satisfaction.details.php` | Fenêtres de détail (tickets d'un technicien ou d'une entité, réponses, réponses d'un ticket) et leurs exports. |
| `inc/menu.class.php` | `PluginStatsMenu` : entrée de menu, onglets disponibles et autorisés (`getViews`), barre d'onglets, périmètre des entités (`restrictEntities`). |
| `inc/profile.class.php` | `PluginStatsProfile` : un droit par onglet, onglet *Statistiques* des profils, migration de l'ancien droit unique. |
| `inc/sources.class.php` | `PluginStatsSources` : ce que lit chaque onglet (`spec()`), lectures SQL des autres plugins, versions vérifiées, états et messages de compatibilité. |
| `inc/satisfaction.class.php` | `PluginStatsSatisfaction` : taux de réponse, répartition, évolution par mois, derniers commentaires ; plusieurs notes : tableau « Notes par question » (`recap`), échelle commune (`commonScale`, `toScale`), une ligne par enquête pour « Toutes les notes » (`surveysFrom`, sous-requête utilisée comme table). |
| `inc/savedsearch.class.php`, `inc/view*.class.php` | `PluginStatsSavedsearch` : recherches sauvegardées de GLPI (panneau, boutons, recherche par défaut, reprise des anciens favoris) ; un type `PluginStatsView<onglet>` par onglet (`getSearchURL()` → l'onglet). |
| `inc/signature.class.php` | Briques communes des onglets rapports et bons : période, entités, tuiles, graphiques. |
| `inc/rp.class.php`, `inc/gestion.class.php` | Onglets *Stats rapports* (table de RP) et *Stats bons de livraison* (table de Gestion). |

## Crochets GLPI

| Crochet | Valeur | Effet |
|---|---|---|
| `change_profile` | `PluginStatsProfile::initProfile` | Recharge les droits du plugin dans la session. |
| `menu_toadd` | `['tools' => PluginStatsMenu::class]` | Entrée **Outils → Statistiques**. |
| `submenu_entry` | `front/stats.php` | Lien de recherche du menu. |
| `registerClass` | `Profile` (`addtabon`) | Onglet *Statistiques* des profils. |
| `display_central` | `PluginStatsSources::displayCentral` | Ligne sur l'accueil de GLPI pour l'administrateur quand un onglet est fermé. |
| `pre_item_add`, `pre_item_update` (`SavedSearch`) | `PluginStatsSavedsearch::disableCount` | Pas de compteur dans le panneau pour les recherches des onglets. |

## Onglets, droits et périmètre

```mermaid
flowchart TD
    A["Requête sur stats.php?view=…"] --> B["PluginStatsMenu::getViews()"]
    B --> C{"Plugin source actif<br/>et lisible ? (PluginStatsSources)"}
    C -->|non| X["onglet absent"]
    C -->|oui| D{"Droit du profil ?"}
    D -->|non| X
    D -->|oui| E["Onglet affiché"]
    E --> F["Filtres : entités choisies<br/>+ sous-entités"]
    F --> G["restrictEntities() :<br/>∩ entités actives de la session"]
    G --> H["Requêtes, graphiques,<br/>fenêtres de détail, CSV"]
```

`restrictEntities()` renvoie les entités actives quand rien n'est choisi, l'intersection sinon, et `[-1]` (aucune
entité) quand le choix sort entièrement du périmètre : une entité interdite passée dans l'adresse ne donne rien.

## Lecture seule des autres plugins

`PluginStatsSources` est la seule porte vers les autres plugins : il lit `information_schema.COLUMNS` (tables **et**
vues) pour savoir si ce qu'il lit est là, lit leurs tables par des `SELECT`, et ne charge ni n'appelle aucune de
leurs classes. Avant cette version, Statistiques appelait `PluginCreditalertConfig::ensureViews()` (qui recrée des
vues de Crédit alerte), la classe de questions de Satisfaction client (qui ajoutait des colonnes) et
`PluginRpConfig::getInstance()`.

`statuses()` donne, par plugin : `absent`, `inactive`, `ok`, `plugin_old` (éléments manquants, version plus ancienne
que `TESTED`), `stats_old` (plus récente) ou `check` (même version) ; `usable()` dit si l'onglet peut s'ouvrir,
`complete()` si les éléments facultatifs sont là aussi. Les fenêtres de détail de la satisfaction et leur export
appellent `usable('satisfactionclient')` avant de lire, et affichent `unreadableNotice()` sinon ; un élément
facultatif n'est lu qu'après `hasColumns()` ou `complete()` (canal, enquêtes envoyées, paraphes de RP, trajets).

## Recherches sauvegardées

Un type par onglet (`PluginStatsViewcredits`, `…tickets`, `…satisfaction`, `…rp`, `…gestion`, dérivés de
`PluginStatsView`) : le panneau natif liste les recherches de l'onglet, et `SavedSearch::load()` rouvre
`getSearchURL()` (`stats.php?view=<onglet>`) avec les paramètres enregistrés. Le bouton d'enregistrement reprend les
champs non vides du formulaire de la carte *Filtres* et ouvre `ajax/savedsearch.php` de GLPI. `loadDefault()` ouvre
la recherche par défaut (étoile) à la première arrivée de la session sur l'onglet, sans filtre.
