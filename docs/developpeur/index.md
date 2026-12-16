---
title: Documentation développeur
nav_order: 4
has_children: true
permalink: /developpeur/
---

# Documentation développeur

Pour qui reprend le code du plugin. Clé technique : `stats` (dossier, tables, droits) ; nom affiché : « Stats » dans
la liste des plugins, « Statistiques » dans le menu.

| Page | Contenu |
|---|---|
| [Architecture](architecture.md) | Fichiers, classes, crochets GLPI, onglets et périmètre des entités (schéma) |
| [Données](donnees.md) | Ce que le plugin lit chez les autres plugins, ses tables |
| [Tests et CI](tests.md) | Ce que vérifie la CI, le test des règles, publier une version |

## En bref

- Une page, `front/stats.php`, dessine les onglets *crédits*, *tickets* et *satisfaction* (paramètre `view`) et
  délègue *rapports* et *bons de livraison* à `PluginStatsRp` et `PluginStatsGestion`. L'onglet *Rapports à
  générer* est un lien vers la page du plugin RP.
- `PluginStatsMenu::getViews()` décide, une fois par requête, des onglets disponibles (plugins sources actifs) et
  autorisés (droits du profil).
- Toutes les requêtes s'en tiennent aux entités actives de l'utilisateur (`PluginStatsMenu::restrictEntities()` pour
  les onglets de `stats.php` et leurs fenêtres, `getEntitiesRestrictCriteria()` pour les autres).
- Les graphiques utilisent ECharts, celui que GLPI livre (`lib/echarts.min.js`, ou `lib/echarts.js` sur un GLPI
  installé depuis les sources).

## Deux branches, deux versions de GLPI

| Branche | GLPI | Version | Particularités |
|---|---|---|---|
| `GLPI_11` | 11.0.x | 1.0.8 | Branche par défaut ; ce site est publié depuis son dossier `docs/`. `include('../../../inc/includes.php')` en tête des pages, `use Glpi\DBAL\QueryExpression`. |
| `GLPI_12` | 12.0.x | 1.0.8 | Propriétés typées, pas de jeton CSRF (contrôle d'origine du noyau), `\Glpi\DBAL\QueryExpression`, `htmlescape()`, configuration de GLPI en objet (`ConfigContainer`). |

Toute correction se fait sur les **deux** branches.
