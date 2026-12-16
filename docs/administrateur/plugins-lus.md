---
title: Plugins lus par Statistiques
parent: Guide administrateur
nav_order: 3
---

# Plugins lus par Statistiques

Statistiques **lit** les tables d'autres plugins pour ses onglets. Il n'appelle pas leur code et n'écrit rien chez eux.
Chaque version de Statistiques sait quelles tables et quelles colonnes elle lit, et avec quelles versions de ces
plugins elle a été vérifiée. C'est elle qui contrôle et qui prévient : les autres plugins n'ont rien à faire.

## Ce que lit chaque onglet

| Onglet | Plugin | Ce qui est lu |
|---|---|---|
| Stats crédits | Crédit alerte | sa configuration (table et colonnes des consommations), sa vue `glpi_plugin_creditalert_vcredits` |
| Stats crédits, Stats tickets | Crédit | la table des consommations (`glpi_plugin_credit_tickets` par défaut) ; par technicien si elle a `users_id` |
| Stats tickets | RT (temps de trajet) | `glpi_plugin_rt_tickets` (facultatif : sans lui, pas de temps de trajet) |
| Stats satisfaction | Satisfaction client | réponses et questions ; le canal et les enquêtes envoyées (taux de réponse) en facultatif |
| Stats rapports | RP | `glpi_plugin_rp_cridetails` ; paraphes des techniciens et réglages (tâches publiques, documents multiples) en facultatif |
| Stats bons de livraison | Gestion | `glpi_plugin_gestion_surveys` |

Le détail, colonne par colonne, est dans la [documentation développeur](../developpeur/donnees.md).

## Versions vérifiées

| Plugin | GLPI 11 | GLPI 12 |
|---|---|---|
| Crédit | 1.15.8 | 1.16.1 |
| Crédit alerte | 1.2.3 | 1.2.3 |
| RT | 1.6.4 | 1.6.4 |
| RP | 3.3.5 | 3.3.5 |
| Gestion | 1.8.6 | 1.8.6 |
| Satisfaction client | 1.0.2 | 1.0.2 |

Depuis le 20/11/2026, chaque plugin a le même numéro sur GLPI 11 et GLPI 12 (Crédit, qui n'est pas de JCD, garde les
siens). Les numéros d'avant, plus grands (par exemple RP 3.4.3 sur GLPI 12, ou les versions d'essai 1.1.x et 1.2.x de
Satisfaction client), sont reconnus comme **plus anciens** : Statistiques dit alors de mettre à jour le plugin.

## Quand un plugin ne correspond plus

| Situation | Ce que dit Statistiques |
|---|---|
| Un élément manque et le plugin est **plus ancien** que la version vérifiée, ou porte un ancien numéro | *Mettez à jour <plugin> (version … installée, Statistiques est vérifié avec la …)*, avec ce qui manque ; « ancienne numérotation » s'ajoute pour un ancien numéro |
| Un élément manque et le plugin est **plus récent** que la version vérifiée | *<plugin> … a changé sa base : mettez à jour Statistiques si une version plus récente existe*, avec ce qui n'est plus là |
| Un élément manque, même version | *Éléments absents de la base de <plugin> : relancez sa mise à jour* (pour Crédit alerte : ouvrir une de ses pages, qui recrée ses vues) |
| Plugin installé mais pas activé | *<plugin> est installé mais pas activé : l'onglet … est fermé* |
| Plugin absent | Rien : son onglet ne s'affiche pas |

Un élément **obligatoire** absent ferme l'onglet ; un élément **facultatif** absent laisse l'onglet ouvert, sans la
partie qui en dépend (par exemple Stats satisfaction sans le canal et le taux de réponse).

## Où l'administrateur le voit

- **Juste après « Mettre à jour » ou « Installer »** de Statistiques, en message ;
- **en haut de la page Statistiques**, dans un bandeau replié *Plugins lus par Statistiques : … point(s) à vérifier* ;
- **sur l'accueil de GLPI**, une ligne quand un onglet est fermé, avec le lien vers le détail ;
- **dans une fenêtre de détail** de Stats satisfaction ouverte par un lien gardé, si Satisfaction client ne
  correspond plus : le même message à la place des chiffres (rien n'est lu, pas d'erreur).

![Le bandeau en haut de Statistiques](../images/plugins_lus.png)

Ces messages ne s'affichent qu'aux profils qui ont **Configuration → Mettre à jour**. Les autres utilisateurs voient
seulement, sur l'onglet concerné : *Une partie des données de cet onglet n'est pas lisible : prévenez
l'administrateur de GLPI.*
