---
title: Stats crédits
parent: Guide utilisateur
nav_order: 2
---

# Stats crédits

L'onglet fait le point sur les **crédits** (forfaits d'heures ou d'interventions) des plugins *Crédit* et *Crédit
alerte* : ce qui a été vendu, ce qui a été consommé, et l'état de chaque crédit.

![L'onglet Stats crédits](../images/credits.png)

## Les filtres

| Filtre | Effet |
|---|---|
| **Entité** | Une entité, sous-entités comprises. Vide : toutes les entités que vous voyez. |
| **Date de début**, **Date de fin** | Portent sur la **date de fin** des crédits : un crédit compte s'il se termine dans la période. |

## Les graphiques

| Graphique | Ce qu'il compte |
|---|---|
| **Statuts des crédits** | Les crédits par état, tel que *Crédit alerte* le calcule : *OK*, *Alerte* (seuil d'alerte atteint), *Dépassement* (plus consommé que vendu), *Expiré*. |
| **Crédits actifs / inactifs** | Les crédits actifs ou désactivés dans le plugin *Crédit*. |
| **Crédits avec consommation** | Les crédits qui ont au moins une consommation, et les autres. |
| **Crédits PROV** | Les crédits dont le libellé commence par *PROV* (provisoires), et les autres. |

Le nom de chaque part est dans la légende, sous le graphique ; le nombre est dans l'anneau. Survolez une part pour
voir son pourcentage.

## Les chiffres et les classements

- **Quantité vendue totale**, **Quantité consommée totale**, **Consommation globale** (consommé / vendu).
- **Top entités par consommation** : les 8 entités qui ont le plus consommé.
- **Top crédits consommés** : les 5 crédits au plus fort pourcentage consommé, avec leur entité, le vendu, le
  consommé, le pourcentage et l'état.

## Une entité choisie

Quand une entité est choisie dans les filtres, une partie de plus détaille **cette entité** : nombre de crédits,
quantités vendue et consommée, pourcentage, répartition des états, et la liste de ses crédits (libellé, vendu,
consommé, état, expiration, actif).
