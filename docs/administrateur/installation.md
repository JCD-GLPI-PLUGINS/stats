---
title: Installation et mise à jour
parent: Guide administrateur
nav_order: 1
---

# Installation et mise à jour

## Prérequis

| Composant | GLPI 11 (branche `GLPI_11`) | GLPI 12 (branche `GLPI_12`) |
|---|---|---|
| GLPI | 11.0.x | 12.0.x |
| Version du plugin | 1.0.8 | 1.0.8 |
| PHP | 8.2 ou plus | 8.3 ou plus |

Chaque onglet a besoin d'un ou deux autres plugins, **installés et actifs** :

| Onglet | Plugins nécessaires |
|---|---|
| Stats crédits | *Crédit* (*credit*) et *Crédit alerte* (*creditalert*) |
| Stats tickets | Aucun ; *RT* ajoute le temps de trajet, *Crédit* le temps de crédit |
| Stats satisfaction | *Satisfaction client* (*satisfactionclient*) ; 1.0.0 pour le canal et le taux de réponse, 1.0.2 pour plusieurs questions notées |
| Stats rapports | *RP* (*rp*) |
| Stats bons de livraison | *Gestion* (*gestion*) |

Un plugin absent n'empêche rien : son onglet ne s'affiche pas. Un plugin présent mais qui ne correspond plus est
signalé à l'administrateur (voir [Plugins lus par Statistiques](plugins-lus.md)).

## Installer

1. Téléchargez l'archive de la version qui correspond à votre GLPI, depuis les
   releases du dépôt.
2. Décompressez-la dans le dossier `plugins` de GLPI : le dossier doit s'appeler `stats`.
3. **Configuration → Plugins** : **Installer**, puis **Activer** le plugin **Stats**.

L'installation crée :

- un droit par onglet. Le profil de la personne qui installe reçoit la lecture de tous les onglets ; les autres
  profils, aucun (voir [Droits](droits.md)).

## Mettre à jour

1. Remplacez le dossier `plugins/stats` par celui de la nouvelle version.
2. **Configuration → Plugins** : cliquez sur **Mettre à jour** en face du plugin, puis **Activer** si GLPI le demande.

En ligne de commande : `php bin/console plugin:install stats --force`, puis `php bin/console plugin:activate stats`
(en tant qu'utilisateur du serveur web).

La version 1.0.0, la même pour GLPI 11 et GLPI 12, est la **version officielle** : une installation neuve crée tout d'un
coup, et la mise à jour depuis n'importe quelle version précédente (1.0.x, 1.1.x) remet la base au propre, sans rien
perdre :

- les droits déjà donnés sont gardés ; un onglet ajouté arrive **fermé** pour tous les profils ;
- les anciens favoris *Mes filtres* deviennent des **recherches sauvegardées** de GLPI (privées, à leur propriétaire,
  celui qui était par défaut compris), puis l'ancienne table `glpi_plugin_stats_filters` est retirée ;
- ce que laissait l'ancienne liste *Rapports hotline à générer* (vue SQL, colonnes, recherches sauvegardées, droit)
  est effacé : cette liste est désormais dans le plugin RP ;
- à la fin, Statistiques dit en message ce qui ne va pas chez les plugins qu'il lit.

GLPI propose **Mettre à jour** dès que le numéro installé est différent (1.0.6, 1.0.7, 1.1.0, 1.1.1…). Seul un GLPI qui a
encore une **toute première** version portant le même numéro (une ancienne 1.0.0, d'avant la version officielle) ne le
propose pas : lancez alors `php bin/console plugin:install stats --username=glpi --force`. Les anciens
favoris sont aussi repris à la première ouverture de Statistiques.

## Désinstaller

**Configuration → Plugins** : **Désactiver**, puis **Désinstaller**. Les droits et les recherches sauvegardées des
onglets sont supprimés.
Les données des autres plugins ne sont jamais touchées.
