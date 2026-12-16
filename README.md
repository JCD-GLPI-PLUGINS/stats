# Statistiques

[![Documentation](https://img.shields.io/badge/documentation-en%20ligne-1f6feb?style=for-the-badge)](https://jcd-glpi-plugins.github.io/stats/) ![GLPI](https://img.shields.io/badge/GLPI-11%20%7C%2012-0e8a16) ![Licence](https://img.shields.io/badge/licence-GPL%20v3%2B-6e7781)

> 📖 **Documentation complète : [lire la documentation](https://jcd-glpi-plugins.github.io/stats/)**
>
> Guide utilisateur pas à pas, guide administrateur et documentation développeur, avec des captures.

Statistiques (*stats*) est un plugin pour GLPI qui rassemble sur une page, **Outils → Statistiques**, les tableaux de bord de l'activité : **crédits** vendus et consommés, **temps** passé sur les tickets, **satisfaction** des clients, **rapports** et **bons de livraison** signés. Chaque chiffre se filtre par entité, technicien et période, s'ouvre en détail et s'exporte en CSV.

![L'onglet Stats crédits](docs/images/credits.png)

## Ce que fait le plugin

- **Stats crédits** : vendu, consommé, états (OK, alerte, dépassement, expiré), classements (plugins Crédit et Crédit alerte).
- **Stats tickets** : temps de tâche, de trajet (plugin RT) et de crédit, par technicien et par entité.
- **Stats satisfaction** : notes, taux de réponse, canal (fenêtre ou mail), répartition, évolution par mois, derniers commentaires (plugin Satisfaction client).
- **Stats rapports et bons de livraison** : signatures, couverture des tickets, délais, bons en retard (plugins RP et Gestion).
- **Recherches sauvegardées de GLPI** dans chaque onglet, détails, exports CSV, un droit par onglet, chiffres limités aux entités de l'utilisateur.
- **Lecture seule** des autres plugins : Statistiques n'écrit rien chez eux, et dit lui-même à l'administrateur quand l'un d'eux ne correspond plus et quoi mettre à jour.

## Versions

| GLPI | Branche | Version du plugin | Étiquette |
|---|---|---|---|
| 12.0.x | `GLPI_12` | 1.0.8 | `stats-1.0.8_glpi12` |
| 11.0.x | `GLPI_11` | 1.0.8 | `stats-1.0.8_glpi11` |

Prenez la version qui correspond à votre GLPI : une version prévue pour une série de GLPI ne s'installe pas sur une autre.

## Prérequis

- GLPI : la série indiquée dans le tableau des versions, avec la version de PHP qu'elle demande.
- Selon les onglets voulus : les plugins **Crédit** et **Crédit alerte**, **RT**, **Satisfaction client**, **RP**, **Gestion** (versions vérifiées : voir la page *Plugins lus par Statistiques* de la documentation). Un plugin absent masque seulement son onglet.

## Installation

1. Téléchargez l'archive de la version qui correspond à votre GLPI (tableau ci-dessus).
2. Décompressez-la dans le dossier `plugins` de GLPI : le dossier doit s'appeler `stats` (pour une mise à jour, remplacez le dossier).
3. Dans GLPI, ouvrez **Configuration > Plugins**, cliquez sur **Installer** (ou **Mettre à jour**), puis sur **Activer**.

Pour les droits et les plugins lus, suivez le [guide administrateur](https://jcd-glpi-plugins.github.io/stats/administrateur/).

## Documentation

- [Guide utilisateur](https://jcd-glpi-plugins.github.io/stats/utilisateur/) : filtres et recherches sauvegardées, chaque onglet, détails et exports
- [Guide administrateur](https://jcd-glpi-plugins.github.io/stats/administrateur/) : installation, plugins lus et compatibilité, droits par onglet, dépannage
- [Documentation développeur](https://jcd-glpi-plugins.github.io/stats/developpeur/) : architecture, données lues, tests
- [Journal des modifications](CHANGELOG.md)

## Licence

Distribué sous licence GNU GPL v3 ou ultérieure. © JCD Groupe — Joris Reinert. Le texte complet est dans le fichier [LICENSE](LICENSE).
