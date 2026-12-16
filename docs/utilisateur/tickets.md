---
title: Stats tickets
parent: Guide utilisateur
nav_order: 3
---

# Stats tickets

L'onglet compte le **temps passé** sur les tickets : temps des tâches, temps de trajet (plugin *RT*) et crédits
consommés, par technicien et par entité.

![L'onglet Stats tickets](../images/tickets.png)

## Les filtres

| Filtre | Effet |
|---|---|
| **Entités** | Entités choisies, sous-entités comprises. Vide : toutes celles que vous voyez. |
| **Techniciens** | Les tâches de ces techniciens. Vide : toutes les tâches attribuées à un technicien. |
| **Catégorie** | Catégories de ticket, sous-catégories comprises. |
| **Mots-clés** | Mots cherchés dans le titre ou la description du ticket ; un seul mot suffit. |
| **Opérateur Catégorie / Mots-clés** | **ET** : le ticket doit être dans la catégorie *et* contenir un mot. **OU** : l'un ou l'autre. |
| **Date de début**, **Date de fin** | Portent sur la **date des tâches** (le jour du travail), pas sur la date du ticket. |

Les tickets en corbeille ne comptent pas.

## Les chiffres

| Chiffre | Ce qu'il additionne |
|---|---|
| **Temps total tâche** | La durée de toutes les tâches retenues. |
| **Temps total trajet** | Les temps de trajet saisis sur ces tâches (plugin *RT*), déplacements sans temps d'action compris. N'apparaît que si *RT* est installé. |
| **Temps total crédit** | Les crédits consommés sur ces tickets (plugin *Crédit*). Avec un filtre technicien, seulement les crédits qu'il a saisis. |

## Par technicien, par entité

Deux graphiques (**Temps par technicien**, **Temps par entité**) et deux tableaux :

- **par technicien** : tâches (nombre de tickets où il intervient), tickets qu'il a créés sur la période, temps de
  tâche, temps de trajet, temps de crédit qu'il a saisi ;
- **par entité** : nombre de tickets, temps de tâche, temps de trajet, crédits consommés sur ces tickets.

Cliquez sur un nom pour voir les tickets qui font le chiffre (voir [Les détails](filtres.md)) ; le bouton de
téléchargement exporte le tableau en CSV.
