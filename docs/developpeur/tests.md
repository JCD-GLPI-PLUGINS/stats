---
title: Tests et CI
parent: Documentation développeur
nav_order: 3
---

# Tests et CI

Le workflow `.github/workflows/ci.yml` tourne à chaque poussée sur la branche (`GLPI_11` ou `GLPI_12`), sur les
demandes de fusion, et à la demande (*workflow_dispatch*).

| Tâche | Ce qu'elle vérifie |
|---|---|
| **Syntaxe** | `php -l` sur chaque fichier, PHP 8.2 à 8.5 (GLPI 11) ou 8.3 à 8.5 (GLPI 12). |
| **GLPI — installation** | Vrai GLPI (11.0.12 ou 12.0.1) sur MariaDB, plugin installé et activé. |
| **GLPI — mise à jour** | Même chose en partant de la dernière release de la branche, puis `plugin:install --force`. |
| **Chargement des classes** | `.github/ci/load_classes.php`. |
| **Parcours des pages** | `.github/ci/smoke.py` : pages de GLPI et du plugin ; échoue sur une erreur 500 ou une ligne nouvelle dans `php-errors.log`. Sans les plugins sources, seuls l'onglet tickets et la page des profils s'y voient. |
| **Règles du plugin** | `.github/ci/test_regles.php` (ci-dessous). |

## Le test des règles

| Règle | Contrôle |
|---|---|
| Périmètre des entités | `restrictEntities()` : sans choix, les entités actives ; un choix réduit au périmètre ; hors périmètre, rien. Les trois onglets de `stats.php` et les fenêtres de détail l'appellent. |
| Droits à l'installation | Sur la base de la CI : installation neuve (le profil qui installe lit tout, les autres rien), mise à jour (rien de plus), migration de l'ancien droit unique. Les droits d'origine sont remis à la fin. |
| Onglet rapports | `PluginStatsRp::render()` accepte un `ArrayAccess` (configuration de GLPI 12). |
| Droits | Une seule colonne *Lecture* ; détails de satisfaction derrière le droit satisfaction. |
| Textes et graphiques | Plus de textes sans accents connus ; une légende sous chaque camembert et sous la courbe d'évolution ; lien vers la documentation. |
| Lecture seule des autres plugins | Plus aucun appel à leur code dans `front/`, `inc/` et `sql/` (`PluginCreditalertConfig::`, `PluginSatisfactionclientQuestion::`, `PluginRpConfig::`, `ensureViews(`). |
| Plugins lus | Les six plugins sont contrôlés, chacun dans un état connu ; ligne sur l'accueil (`display_central`) ; les fenêtres de détail de la satisfaction contrôlent Satisfaction client avant de lire ; paraphes de RP lus seulement si leurs colonnes sont là. |
| Recherches sauvegardées | Plus de table ni de fichiers de favoris ; un type par onglet, dont l'adresse rouvre `stats.php?view=<onglet>`. |

Le reste se vérifie à la main sur le GLPI 12 de test, qui a les plugins sources et des données fictives : chaque
onglet, les fenêtres de détail, les exports, les recherches sauvegardées (enregistrer, rouvrir, étoile), le bandeau
des plugins lus (un plugin source plus ancien, simulé), et une entité active réduite (par exemple MAIRIEEXEMPLE
seule) pour contrôler le périmètre.

## Avant de pousser

- `php -l` sur les fichiers touchés ;
- les fichiers sont en LF : contrôler avec `git ls-files --eol` ;
- appliquer d'abord sur `GLPI_12`, puis sur `GLPI_11`.

## Publier une version

1. Monter `PLUGIN_STATS_VERSION` dans `setup.php` et écrire la section du `CHANGELOG.md`.
2. Si la base change : compléter `sql/install.php` sans recréer les tables ; un nouvel onglet ajoute son droit dans
   `PluginStatsProfile::getAllRights()` (il est créé fermé pour tous les profils à la mise à jour).
3. Pousser, attendre la CI verte, créer la release (`stats-x.y.z_glpi11` sur `GLPI_11`, `stats-x.y.z_glpi12` sur `GLPI_12`, même numéro sur les deux).
