---
title: Stats rapports et bons de livraison
parent: Guide utilisateur
nav_order: 5
---

# Stats rapports et bons de livraison

Deux onglets construits de la même façon : l'un compte les **rapports signés** du plugin
RP (dépôt `rp`, dossier `docs/`), l'autre les **bons de livraison signés** du plugin
Gestion (dépôt `gestion`, dossier `docs/`).

Filtres : **Entités**, **Techniciens**, et la période **Du** / **Au**. Sans date, les **12 derniers mois**.

## Stats rapports

![L'onglet Stats rapports](../images/rp.png)

| Élément | Ce qu'il montre |
|---|---|
| **Rapports signés** | Les rapports d'intervention, fiches de prise en charge et rapports d'atelier signés par le client sur la période. Les rapports hotline ne comptent pas : l'export en masse du plugin RP les attribue tous à la personne qui le lance. |
| **Techniciens actifs** | Ceux qui ont fait signer un rapport ou travaillé sur un ticket. |
| **Par mois** | Moyenne mensuelle sur la période. |
| **Couverture** | Part des tickets travaillés (au moins une tâche) qui portent un rapport signé, quel qu'en soit l'auteur. |
| **Par technicien** | Rapports signés, par mois, tickets travaillés, couverture, **délai moyen** entre sa dernière tâche et le rapport signé, dernier rapport. |
| **Techniciens sans paraphe enregistré** | Ceux qui ne peuvent produire aucun rapport signé tant qu'ils n'ont pas enregistré leur signature dans RP. Une couverture à zéro vient souvent de là. |
| **Graphiques et liste** | Rapports signés par mois, répartition par type, les 30 derniers rapports signés. |

## Stats bons de livraison

![L'onglet Stats bons de livraison](../images/gestion.png)

| Élément | Ce qu'il montre |
|---|---|
| **Bons signés** | Les bons de livraison signés sur la période. |
| **Techniciens** | Ceux qui ont fait signer au moins un bon. |
| **Par jour travaillé** | Bons signés par journée où le technicien en a fait signer au moins un. |
| **Par mois** | Moyenne mensuelle sur la période. |
| **En retard (+14 j)** | Bons **non signés** depuis plus de 14 jours, quelle que soit la période choisie. |
| **Par technicien** | Bons signés, jours actifs, par jour, par mois, dernier bon. Un bon signé sans technicien identifié apparaît sur la ligne *Non attribué*. |
| **Graphique et liste** | Bons signés par mois, les 30 derniers bons signés. |
