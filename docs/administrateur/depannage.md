---
title: Dépannage
parent: Guide administrateur
nav_order: 4
---

# Dépannage

## Le menu Outils → Statistiques n'apparaît pas

- Aucun droit du plugin n'est ouvert sur le profil (voir [Droits](droits.md)) ; après l'avoir ouvert, l'utilisateur
  change de profil ou se reconnecte.
- Le plugin est *À mettre à jour* ou désactivé dans **Configuration → Plugins**.

## « Vous n'avez pas les droits requis »

Le profil n'a droit qu'à des onglets dont le plugin source est absent ou désactivé (par exemple *Stats crédits* sans le
plugin *Crédit*). Activez le plugin, ou ouvrez un autre onglet au profil.

## Un onglet manque

Son plugin source n'est pas installé et actif (voir le tableau de l'[Installation](installation.md)), ou le profil
n'a pas son droit, ou une table ou une colonne qu'il lit manque. Dans ce dernier cas, le bandeau *Plugins lus par
Statistiques* en haut de la page dit lequel et quoi mettre à jour (voir [Plugins lus par Statistiques](plugins-lus.md)).

## Les chiffres semblent trop bas

- Les filtres : une période porte sur la date des **tâches** (tickets), la date de **fin** des crédits, la date de
  **réponse** (satisfaction) ou de **signature** (rapports, bons).
- Les entités : seules les entités actives de l'utilisateur comptent. Basculez sur l'entité racine, sous-entités
  comprises, pour tout voir.
- Les tickets en corbeille ne comptent jamais ; les tâches sans technicien non plus (onglet tickets).

## Couverture basse dans Stats rapports

Le technicien n'a peut-être pas enregistré sa signature dans RP : l'encadré *Techniciens sans paraphe enregistré*
le dit. Sans paraphe, il ne peut produire aucun rapport signé.

## Journaux

| Fichier | Contenu |
|---|---|
| `files/_log/php-errors.log` | Erreurs PHP de GLPI et des plugins. |
| `files/_log/plugin-stats.log` | Échecs des onglets *Stats rapports* et *Stats bons de livraison*, et de la mise à jour du plugin. |
