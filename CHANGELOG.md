# Journal des changements

## 1.0.8 — 2026-12-16

Numéro 1.0.8 : les numéros 1.0.1 à 1.0.7 ont déjà servi avant la version officielle et ne sont pas réutilisés.

**Stats satisfaction : plusieurs questions de type Note** (Satisfaction client 1.0.2).

- **Notes par question** : un tableau en haut de l'onglet donne, pour chaque question notée, le nombre de réponses
  et la note moyenne, puis la **moyenne globale**. Un clic sur une ligne ouvre l'onglet sur cette question.
- **Toutes les notes (moyenne par enquête)** : nouveau choix dans la liste **Question**, proposé par défaut quand
  l'enquête a plusieurs notes. Chaque enquête (un client sur un ticket) a pour note la moyenne de ses notes ; tous
  les chiffres de l'onglet se calculent sur ces enquêtes : chaque client compte pour un, et la **répartition** montre
  combien de clients sont peu satisfaits. Les classements, les tableaux par technicien et par entité, leurs exports
  et leurs fenêtres de détail suivent ce choix.
- **Échelles** : les notes sont prises telles quelles si elles ont toutes la même échelle (par exemple 5) ; sinon,
  elles sont ramenées sur la plus grande échelle (1 reste 1, le maximum reste le maximum). Même règle que
  Satisfaction client.
- **Derniers commentaires** : la note affichée est celle de l'enquête (la moyenne de ses notes), et non plus la
  première note trouvée.
- Une seule question notée : l'onglet ne change pas.
- Version vérifiée de Satisfaction client : 1.0.2.

**Mise à jour** : remplacer le dossier `plugins/stats`, puis « Mettre à jour » et « Activer » dans
*Configuration › Plugins*. Rien ne change dans la base.

## 1.0.0 — 2026-11-20

Licence (20/11/2026) : GNU GPL v3 ou ultérieure, la même pour tous les plugins ; texte complet dans `LICENSE`.

**Première version officielle de Statistiques**, la même pour GLPI 11 et GLPI 12 (étiquettes
`stats-1.0.0_glpi11` et `stats-1.0.0_glpi12`). Les versions précédentes, d'avant cette version officielle, ne sont plus publiées.

**Mise à jour** : remplacer le dossier `plugins/stats` (ne pas copier par-dessus : des fichiers sont retirés), puis
« Mettre à jour » et « Activer » dans *Configuration › Plugins*. GLPI le propose dès que le numéro installé est
différent ; sur un GLPI qui aurait encore une toute première version au même numéro, lancer
`php bin/console plugin:install stats --username=glpi --force`. Une installation neuve crée tout d'un coup ; une mise
à jour remet la base au propre sans rien perdre.

### Ce que fait cette version

- Onglets **Stats crédits**, **Stats tickets**, **Stats satisfaction**, **Stats rapports**, **Stats bons de
  livraison**, un droit de lecture par onglet, chiffres limités aux entités actives de l'utilisateur, détails et
  exports CSV.
- **Lecture seule des autres plugins** : Statistiques lit leurs tables et vues (`PluginStatsSources`), sans appeler leur
  code ni rien écrire chez eux. Avant, il recréait des vues de Crédit alerte (`ensureViews()`), passait par la classe
  de questions de Satisfaction client (qui ajoutait des colonnes) et par la configuration de RP.
- **Compatibilité dite par Statistiques** : pour chaque plugin lu, les tables et colonnes attendues sont contrôlées ;
  un plugin trop ancien (« mettez à jour le plugin »), plus récent que prévu (« mettez à jour Statistiques si une
  version plus récente existe ») ou incomplet est signalé à l'administrateur : après la mise à jour, en haut de la page
  (bandeau *Plugins lus par Statistiques*) et sur l'accueil de GLPI quand un onglet est fermé. Versions vérifiées :
  Crédit 1.16.1, Crédit alerte 1.2.3, RT 1.6.4, RP 3.3.5, Gestion 1.8.6, Satisfaction client 1.0.0 (numéros
  communs à GLPI 11 et GLPI 12 ; les anciens numéros, plus grands, sont reconnus comme plus anciens). Les fenêtres de détail (et leurs exports) contrôlent aussi avant de lire : sans les
  éléments attendus, le message à la place des chiffres. La colonne `tech_ext` de Gestion, créée par Gestion à la
  première signature d'un technicien extérieur, est lue si elle existe, sans message.
- **Recherches sauvegardées de GLPI** dans chaque onglet, à la place des favoris *Mes filtres* : panneau, boutons
  *Afficher les recherches sauvegardées* et *Sauvegarder la recherche courante* dans l'en-tête des filtres, étoile =
  recherche par défaut de l'onglet, pas de compteur. Les anciens favoris sont repris (privés, à leur propriétaire,
  celui par défaut compris), puis leur table est retirée.
- **Stats satisfaction** : filtre **Canal** (fenêtre à l'approbation, mail), **taux de réponse** (enquêtes envoyées par
  mail, réponses par mail, réponses et fenêtres passées à l'approbation), **répartition** des réponses, **évolution
  par mois**, **derniers commentaires** des clients avec leur note et le lien vers le ticket (Satisfaction client
  1.0.0 ; avec une version d'essai plus ancienne, l'onglet s'ouvre sans ces chiffres).
- La liste *Rapports hotline à générer* n'est plus dans Statistiques : elle est dans le plugin RP (module *Rapports à
  générer*). Le droit *Rapports hotline à générer* n'est pas recopié dans RP : y donner *Liste des rapports (tableau) →
  Lecture* aux profils qui s'en servaient.

- **Bandeau des filtres** de chaque onglet au style de Crédit alerte (« Stats … — filtres »), barre fine : un clic
  n'importe où sur la barre l'ouvre ou le referme. **Onglets soulignés**, avec icônes, comme Gestion, RP et Print
  Gestion.

### Ce que fait la mise à jour

- garde les droits déjà donnés (un onglet ajouté arrive fermé) ; migre l'ancien droit unique `plugin_stats` des très
  anciennes versions ;
- reprend les favoris de `glpi_plugin_stats_filters` en recherches sauvegardées, puis retire la table ;
- efface ce que laissait l'ancienne liste hotline : vue `glpi_plugin_stats_hotlinetickets`, colonnes, recherches
  sauvegardées, droit `plugin_stats_hotline` ;
- dit en message ce qui ne va pas chez les plugins lus.

### Fichiers retirés

`ajax/filters.php`, `inc/filter.class.php` (favoris maison) ; les fichiers de l'ancienne liste hotline.
