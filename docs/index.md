---
title: Accueil
nav_order: 1
permalink: /
---

# Statistiques

Statistiques (*stats*) est un plugin pour GLPI qui rassemble sur une page, **Outils → Statistiques**, les tableaux de
bord de l'activité : crédits vendus et consommés, temps passé sur les tickets, satisfaction des clients, rapports et
bons de livraison signés. Chaque chiffre se
filtre par entité, technicien et période, s'ouvre en détail et s'exporte en CSV.

![L'onglet Stats crédits](images/credits.png)

## Par où commencer ?

| Vous êtes… | Lisez | Ce que vous y trouverez |
|---|---|---|
| **Utilisateur** : responsable, technicien | [Guide utilisateur](utilisateur/index.md) | Les filtres et les recherches sauvegardées, chaque onglet, les détails et les exports |
| **Administrateur** : vous installez et réglez le plugin | [Guide administrateur](administrateur/index.md) | Installation, plugins associés, droits par onglet, dépannage |
| **Développeur** : vous reprenez le code | [Documentation développeur](developpeur/index.md) | Architecture, données lues, tests |

## Un onglet par source

Chaque onglet lit les données d'un autre plugin. Il n'apparaît que si ce plugin est installé et actif, et si votre
profil a le droit de le voir.

```mermaid
flowchart LR
    C["Crédit + Crédit alerte"] --> SC["Stats crédits"]
    T["Tickets et tâches de GLPI<br/>(temps de trajet : RT)"] --> ST["Stats tickets"]
    S["Satisfaction client"] --> SS["Stats satisfaction"]
    R["RP"] --> SR["Stats rapports"]
    G["Gestion"] --> SB["Stats bons de livraison"]
```

{: .note }
La liste *Rapports hotline à générer* a quitté Statistiques (depuis la 1.0.0) : elle est
dans le plugin **RP**, module *Rapports à générer*, avec une liste nouvelle, *Rapports d'intervention*.

Statistiques ne fait que **lire** les tables de ces plugins : il n'appelle pas leur code et n'écrit rien chez eux.
Quand l'un d'eux ne correspond plus (trop ancien, ou plus récent que prévu), c'est Statistiques qui le dit à
l'administrateur et indique quoi mettre à jour : voir [Plugins lus par Statistiques](administrateur/plugins-lus.md).

## Versions

| GLPI | Version du plugin | Branche |
|---|---|---|
| GLPI 11.0.x | 1.0.8 | `GLPI_11` |
| GLPI 12.0.x | 1.0.8 | `GLPI_12` |

Les écrans sont les mêmes dans les deux versions. Les captures de cette documentation viennent d'une instance de
test : **toutes les données sont fictives** (clients, crédits, tickets, techniciens).
