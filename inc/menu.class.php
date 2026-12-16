<?php

class PluginStatsMenu extends CommonGLPI
{
    // Droit de secours pour les méthodes canXxx() héritées
    public static string $rightname = PluginStatsProfile::RIGHTNAME_TICKETS;

    public static function getMenuName()
    {
        return __('Statistiques', 'stats');
    }

    /**
     * Vrai si l'utilisateur a accès à au moins un onglet.
     *
     * Parcourt la liste des droits plutôt que de les énumérer : un onglet ajouté
     * sans être repris ici serait accessible par son URL mais introuvable dans le
     * menu.
     */
    public static function canView(): bool
    {
        foreach (PluginStatsProfile::getRightNames() as $right) {
            if (Session::haveRight($right, PluginStatsProfile::RIGHT_READ)) {
                return true;
            }
        }
        return false;
    }

    public static function getMenuContent()
    {
        $menu = [];
        if (self::canView()) {
            $menu['title']           = self::getMenuName();
            $menu['page']            = '/plugins/stats/front/stats.php';
            $menu['links']['search'] = '/plugins/stats/front/stats.php';
            $menu['icon']            = self::getIcon();
        }
        return $menu;
    }

    public static function getIcon()
    {
        return 'fa-solid fa-line-chart';
    }

    /**
     * Onglets de la page Statistiques : lesquels peuvent exister (plugin source
     * présent) et lesquels l'utilisateur peut ouvrir.
     *
     * Calcul UNIQUE, celui de la barre d'onglets et des droits de front/stats.php.
     *
     * Un onglet n'existe que si son plugin source est installé, actif, ET que
     * sa table est bien là. Un plugin désinstallé laisse parfois ses fichiers
     * derrière lui, mais jamais ses tables.
     *
     * @return array{enabled: array<string, bool>, access: array<string, bool>}
     *         dans l'ordre d'affichage des onglets
     */
    /**
     * Entités comptées : celles que l'utilisateur voit dans GLPI (entités actives de sa session).
     *
     * Sans choix, toutes celles-là ; un choix est réduit à ce périmètre, et un choix entièrement hors
     * périmètre ne donne rien (-1 : aucune entité). Les onglets crédits, tickets et satisfaction comptaient
     * jusque-là toute la base ; les onglets rapports et bons s'en tenaient déjà aux entités de l'utilisateur
     * (getEntitiesRestrictCriteria, cf. PluginStatsSignature::entityCriteria).
     *
     * @param int[] $scope entités demandées, sous-entités déjà ajoutées
     * @return int[]
     */
    public static function restrictEntities(array $scope): array
    {
        $allowed = array_values(array_unique(array_map('intval', (array) ($_SESSION['glpiactiveentities'] ?? []))));
        if ($scope === []) {
            return $allowed !== [] ? $allowed : [-1];
        }
        $kept = array_values(array_intersect(array_map('intval', $scope), $allowed));
        return $kept !== [] ? $kept : [-1];
    }

    public static function getViews(): array
    {
        global $DB;

        static $views = null;
        if ($views !== null) {
            return $views;
        }

        // Un onglet n'existe que si ses plugins sources sont actifs et que les tables et colonnes qu'il lit sont là
        // (PluginStatsSources : lecture seule, rien n'est appelé ni écrit chez eux).
        $enabled = [
            'credits'      => PluginStatsSources::usable('credit') && PluginStatsSources::usable('creditalert'),
            'tickets'      => true,
            'satisfaction' => PluginStatsSources::usable('satisfactionclient'),
            // Statistiques de signature : plugins RP (rapports) et Gestion (bons de livraison).
            'rp'           => PluginStatsSources::usable('rp'),
            'gestion'      => PluginStatsSources::usable('gestion'),
        ];

        $rights = [
            'credits'                => PluginStatsProfile::RIGHTNAME_CREDITS,
            'tickets'                => PluginStatsProfile::RIGHTNAME_TICKETS,
            'satisfaction'           => PluginStatsProfile::RIGHTNAME_SATISFACTION,
            'rp'                     => PluginStatsProfile::RIGHTNAME_RP,
            'gestion'                => PluginStatsProfile::RIGHTNAME_GESTION,
        ];

        $access = [];
        foreach ($enabled as $view => $ok) {
            $access[$view] = $ok && Session::haveRight($rights[$view], PluginStatsProfile::RIGHT_READ);
        }

        return $views = ['enabled' => $enabled, 'access' => $access];
    }

    /**
     * Adresse d'un onglet.
     */
    public static function getViewURL(string $view): string
    {
        global $CFG_GLPI;

        return $CFG_GLPI['root_doc'] . '/plugins/stats/front/stats.php?view=' . rawurlencode($view);
    }

    /** Barre d'onglets de la page Statistiques. */
    public static function showTabs(string $active): void
    {
        $labels = [
            'credits'                => __('Stats crédits', 'stats'),
            'tickets'                => __('Stats tickets', 'stats'),
            'satisfaction'           => __('Stats satisfaction', 'stats'),
            'rp'                     => __('Stats rapports', 'stats'),
            'gestion'                => __('Stats bons de livraison', 'stats'),
        ];

        $icons = [
            'credits'      => 'ti ti-coins',
            'tickets'      => 'ti ti-ticket',
            'satisfaction' => 'ti ti-mood-smile',
            'rp'           => 'ti ti-file-certificate',
            'gestion'      => 'ti ti-truck-delivery',
        ];

        $access = self::getViews()['access'];

        // Onglets soulignés, comme Gestion, RP et Print Gestion : trait sous l'onglet choisi, libellé en gras.
        echo "<style>
.nav.plugin-stats-tabs .nav-link { color: var(--tblr-secondary, #6c757d); padding-left: .75rem; padding-right: .75rem; }
.nav.plugin-stats-tabs .nav-item + .nav-item { margin-left: 0; }
.nav.plugin-stats-tabs .nav-link:hover, .nav.plugin-stats-tabs .nav-link:focus { color: var(--tblr-body-color); }
.nav.plugin-stats-tabs .nav-link.active { color: var(--tblr-body-color); font-weight: 600; }
</style>";
        echo "<div class='card mb-3'><div class='card-body py-2 px-3'>";
        echo "<ul class='nav nav-tabs nav-bordered plugin-stats-tabs border-0 flex-wrap mb-0' role='tablist'>";
        foreach ($labels as $view => $label) {
            if (empty($access[$view])) {
                continue;
            }
            echo "<li class='nav-item' role='presentation'>";
            echo "<a class='nav-link" . ($view === $active ? ' active' : '') . "'"
                . " href='" . htmlescape(self::getViewURL($view)) . "'><i class='" . $icons[$view] . " me-1'></i>" . htmlescape($label) . "</a>";
            echo "</li>";
        }
        echo "</ul>";
        echo "</div></div>";
    }
}
