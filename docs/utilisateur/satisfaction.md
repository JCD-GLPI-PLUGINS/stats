---
title: Stats satisfaction
parent: Guide utilisateur
nav_order: 4
---

# Stats satisfaction

L'onglet analyse les réponses à l'enquête du plugin Satisfaction client (dépôt `satisfactionclient`, dossier `docs/`),
question par question : réponses données dans la fenêtre, à l'approbation, ou par le lien reçu par mail. Quand
l'enquête a **plusieurs questions notées**, il donne aussi la **moyenne globale** de chaque client.

![L'onglet Stats satisfaction](../images/satisfaction.png)

## Les filtres

| Filtre | Effet |
|---|---|
| **Entités**, **Techniciens** | Comme ailleurs ; le technicien est celui du ticket au moment de la réponse. |
| **Question** | La question analysée : une question de type **note** ou **oui/non**. Les autres types (texte, date…) ne se moyennent pas. Avec plusieurs notes, le premier choix, proposé par défaut, est **Toutes les notes (moyenne par enquête)** (voir plus bas). |
| **Date de début**, **Date de fin** | Portent sur la date de la réponse (sur la date où l'enquête a été proposée pour les compteurs du taux de réponse). |
| **Canal** | *Tous*, *Fenêtre à l'approbation* ou *Mail*. Présent avec Satisfaction client 1.0.0. |

## Plusieurs questions notées

Avec Satisfaction client 1.0.2, l'enquête peut poser plusieurs notes (par exemple *Rapidité*, *Qualité de la
solution*, *Amabilité*). L'onglet affiche alors en haut le tableau **Notes par question** :

![Le tableau Notes par question](../images/satisfaction_notes.png)

- une ligne par question notée : nombre de réponses, **note moyenne** et une jauge du rouge au vert ;
- une dernière ligne, **Moyenne globale (par enquête)** : chaque enquête (un client sur un ticket) a pour note la
  **moyenne de ses notes**, puis l'onglet fait la moyenne de ces enquêtes. Chaque client compte ainsi pour un.

Un clic sur une ligne ouvre l'onglet sur cette question ; la ligne choisie est surlignée.

Avec le choix **Toutes les notes (moyenne par enquête)**, tout l'onglet (chiffres, graphiques, classements,
tableaux, exports, détail d'un technicien ou d'une entité) se calcule sur les enquêtes et leur note moyenne. La
**répartition** montre alors combien de clients sont peu ou très satisfaits (une moyenne de 4,33 compte pour 4).

**Échelles** : quand toutes les notes ont la même échelle (par exemple sur 5), elles sont prises telles quelles.
Sinon, elles sont ramenées sur la plus grande échelle avant la moyenne : 1 reste 1 et le maximum reste le maximum
(3 / 5 compte pour 5,5 / 10). La ligne de la moyenne globale le signale (*notes ramenées sur 10*).

Avec une seule question notée, ni le tableau ni le choix *Toutes les notes* n'apparaissent : l'onglet est le même
qu'avant.

## Les chiffres

- **Réponses** : le nombre de réponses à la question choisie (avec *Toutes les notes* : le nombre d'enquêtes).
- **Note moyenne** (question de type note) ou **taux moyen** de *Oui* (question oui/non), avec une jauge du rouge au
  vert.
- **Taux de réponse** (Satisfaction client 1.0.0) : **Enquêtes envoyées par mail** (dont celles encore
  sans réponse), **Réponses par mail** et leur taux, **Réponses à l'approbation** et leur taux, **Fenêtres passées**
  (clients qui ont approuvé en cliquant sur *Passer*). Le filtre Techniciens ne s'applique pas à ces compteurs.

## Les graphiques

| Graphique | Contenu |
|---|---|
| **Répartition des réponses** | Le nombre de réponses par note (du rouge au vert), ou Oui / Non. |
| **Évolution par mois** | La moyenne de chaque mois (courbe) et le nombre de réponses (barres), sur les 24 derniers mois qui ont des réponses. |
| **Top clients satisfaits** / **non satisfaits** | Les 5 entités à la meilleure / à la moins bonne moyenne. |
| **Top techniciens** | Les 5 techniciens à la meilleure moyenne. |

## Les derniers commentaires

Les 10 derniers commentaires des clients (questions de type texte long), avec la date, le client, la note de la même
enquête (la moyenne de ses notes quand il y en a plusieurs), le canal et le lien vers le ticket (son onglet
*Satisfaction*).

## Les tableaux

**Satisfaction par technicien** et **par entité** : nombre de réponses et moyenne, pour chacun. Cliquez sur un
technicien ou une entité pour voir ses réponses une à une, avec le ticket, le demandeur et toutes les réponses à
l'enquête ; le canal choisi s'applique aussi à ce détail. Chaque tableau s'exporte en CSV.
