---
title: Droits et onglets
parent: Guide administrateur
nav_order: 2
---

# Droits et onglets

**Administration → Profils → (le profil) → onglet Statistiques** : un droit de **lecture** par onglet.

![Les droits du plugin dans un profil](../images/droits.png)

| Droit | Ouvre |
|---|---|
| Stats crédits | L'onglet *Stats crédits* |
| Stats tickets | L'onglet *Stats tickets* et le détail de ses tableaux |
| Satisfaction | L'onglet *Stats satisfaction* et le détail des réponses |
| Stats rapports (RP) | L'onglet *Stats rapports* |
| Stats bons de livraison (Gestion) | L'onglet *Stats bons de livraison* |

L'ancien droit *Rapports hotline à générer* est retiré des profils à la mise à jour : cette liste est désormais dans
le plugin RP, module *Rapports à générer*, à côté d'une liste nouvelle, *Rapports d'intervention*. Le droit n'est pas
recopié : dans RP, donnez *Liste des rapports (tableau) → Lecture* aux profils qui s'en servaient.

Le menu **Outils → Statistiques** apparaît dès qu'un onglet est ouvert **et** que son plugin source est actif. Un
profil qui n'a droit qu'à des onglets dont le plugin manque reçoit un refus d'accès. Les utilisateurs déjà connectés
voient un changement de droit après avoir changé de profil ou s'être reconnectés.

## Ce que chacun voit

Tous les onglets s'en tiennent aux **entités actives** de l'utilisateur, comme le reste de GLPI : un responsable
d'agence ne voit que les chiffres de ses entités, même en choisissant une autre entité dans les filtres. Un profil
qui travaille sur l'entité racine, sous-entités comprises, voit tout.

Les recherches sauvegardées sont privées par défaut : chacun ne voit que les siennes, sauf celles qu'un profil
autorisé rend publiques (droit de GLPI sur les recherches sauvegardées publiques).
