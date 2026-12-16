---
title: Filtres, recherches sauvegardées, détails et exports
parent: Guide utilisateur
nav_order: 1
---

# Filtres, recherches sauvegardées, détails et exports

## Les filtres

Chaque onglet a un bandeau de filtres (*Stats crédits — filtres*, *Stats tickets — filtres*…), replié par défaut :
un clic n'importe où sur la barre l'ouvre ou le referme (le chevron à droite le montre). Choisissez, puis cliquez sur
**Filtrer**.

![Le bandeau des filtres](../images/filtres.png)

| Filtre | Onglets | Effet |
|---|---|---|
| **Entité** / **Entités** | Tous | Limite aux entités choisies, **sous-entités comprises**. Vide : toutes les entités que votre profil voit. |
| **Techniciens** | Tickets, satisfaction, rapports, bons | Limite aux techniciens choisis. |
| **Catégorie**, **Mots-clés**, **Opérateur** | Tickets | Catégorie de ticket (sous-catégories comprises) et mots cherchés dans le titre ou la description. L'opérateur dit si un ticket doit remplir les deux (**ET**) ou l'un des deux (**OU**). Plusieurs mots : un seul suffit. |
| **Question** | Satisfaction | La question de l'enquête à analyser (note ou oui/non). |
| **Date de début**, **Date de fin** / **Du**, **Au** | Tous | La période. Sans date, les onglets crédits, tickets et satisfaction prennent tout ; les onglets rapports et bons prennent les 12 derniers mois. |

Les chiffres respectent toujours vos droits GLPI : une entité que votre profil ne voit pas n'est jamais comptée.

## Les recherches sauvegardées

Un jeu de filtres se garde sous un nom, avec les **recherches sauvegardées de GLPI**, comme dans les listes de GLPI.
Les deux boutons sont dans la barre du bandeau des filtres de chaque onglet :

| Bouton | Effet |
|---|---|
| **Afficher les recherches sauvegardées** (icône de marque-pages) | Ouvre le panneau des recherches sauvegardées de l'onglet. |
| **Sauvegarder la recherche courante** (marque-page **+**) | Ouvre la fenêtre de GLPI pour enregistrer les filtres en cours sous un nom. |

1. réglez les filtres ;
2. cliquez sur **Sauvegarder la recherche courante**, donnez un **Nom**, gardez la **Visibilité** *Privé* (ou
   *Public* pour la partager, si votre profil le permet), puis **Ajouter** ;

   ![Enregistrer la recherche](../images/recherche_enregistrer.png)

3. pour la reprendre : **Afficher les recherches sauvegardées**, puis un clic sur son nom ; l'onglet s'ouvre avec ses
   filtres. L'**étoile** en face d'une recherche en fait la recherche **par défaut** de l'onglet : elle s'ouvre à la
   première arrivée sur l'onglet de la session ;

   ![Le panneau des recherches sauvegardées](../images/recherches.png)

4. les gérer toutes (renommer, partager, supprimer) : la roue dentée du panneau ouvre **Recherches sauvegardées** de
   GLPI.

Chaque onglet a sa propre liste (le panneau a aussi un onglet **Autres** pour les recherches des autres pages de
GLPI). Le panneau n'affiche pas de compteur pour ces recherches : GLPI ne saurait pas compter avec les filtres de
Statistiques. Les anciens favoris *Mes filtres* ont été repris en recherches sauvegardées privées, au nom de leur
propriétaire, celui qui était *par défaut* compris.

## Les infobulles

L'icône **i** à côté d'un titre explique comment le chiffre est calculé : ce qui est compté, et quels filtres
s'appliquent.

## Les détails

Dans les tableaux des onglets tickets et satisfaction, cliquez sur un technicien ou une entité : une fenêtre liste les
tickets (ou les réponses) qui font le chiffre, avec un lien vers chaque ticket.

![Le détail des tickets d'une entité](../images/detail_tickets.png)

## Les exports

Le bouton de téléchargement en haut d'un tableau (ou d'une fenêtre de détail) exporte ses lignes en **CSV**, avec les
filtres en cours. Le tableau se pagine (*Affichage (nombre d'éléments)*), l'export prend toutes les lignes.
