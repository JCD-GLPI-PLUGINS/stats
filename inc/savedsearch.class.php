<?php

use Glpi\Application\View\TemplateRenderer;

/**
 * Recherches sauvegardées de GLPI dans chaque onglet de Statistiques : même panneau, mêmes boutons, même fenêtre
 * que les listes de GLPI (à la place des anciens favoris « Mes filtres »).
 *
 * GLPI enregistre l'adresse du formulaire de l'onglet une fois envoyé et la rouvre telle quelle
 * (SavedSearch::load() → PluginStatsView::getSearchURL() + paramètres). Le compteur du panneau est coupé pour ces
 * types : GLPI ne compterait que ses propres critères, pas les filtres de Statistiques.
 */
class PluginStatsSavedsearch
{
    public const ITEMTYPES = [
        'credits'      => PluginStatsViewcredits::class,
        'tickets'      => PluginStatsViewtickets::class,
        'satisfaction' => PluginStatsViewsatisfaction::class,
        'rp'           => PluginStatsViewrp::class,
        'gestion'      => PluginStatsViewgestion::class,
    ];

    public const LABELS = [
        'credits'      => 'Stats crédits',
        'tickets'      => 'Stats tickets',
        'satisfaction' => 'Stats satisfaction',
        'rp'           => 'Stats rapports',
        'gestion'      => 'Stats bons de livraison',
    ];

    public const RIGHTS = [
        'credits'      => PluginStatsProfile::RIGHTNAME_CREDITS,
        'tickets'      => PluginStatsProfile::RIGHTNAME_TICKETS,
        'satisfaction' => PluginStatsProfile::RIGHTNAME_SATISFACTION,
        'rp'           => PluginStatsProfile::RIGHTNAME_RP,
        'gestion'      => PluginStatsProfile::RIGHTNAME_GESTION,
    ];

    public static function itemtype(string $view): string
    {
        return self::ITEMTYPES[$view] ?? self::ITEMTYPES['tickets'];
    }

    /** Panneau « Recherches sauvegardées » de GLPI (colonne de gauche, masquée tant qu'on ne l'ouvre pas). */
    public static function panel(string $view): string
    {
        ob_start();
        TemplateRenderer::getInstance()->display('layout/parts/saved_searches.html.twig', [
            'itemtype' => self::itemtype($view),
        ]);
        return (string) ob_get_clean();
    }

    /**
     * Boutons « Recherches sauvegardées » et « Enregistrer la recherche » de GLPI, pour l'en-tête de la carte de
     * filtres. La recherche enregistrée est l'adresse du formulaire de la carte, une fois envoyé.
     */
    public static function buttons(string $view): string
    {
        $itemtype = self::itemtype($view);
        $params = ['action' => 'create', 'itemtype' => $itemtype, 'type' => SavedSearch::SEARCH];
        $loaded = (int) ($_GET['savedsearches_id'] ?? 0);
        if ($loaded > 0) {
            // Recherche ouverte depuis le panneau : GLPI propose de la mettre à jour ou d'en créer une autre.
            $params['id'] = $loaded;
        }
        $json = static fn($value): string => json_encode($value, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);

        $html = "<span class='d-inline-flex gap-1' data-stats-nocollapse>"
            . "<button type='button' class='btn btn-sm btn-icon btn-ghost-secondary show-saved-searches' data-itemtype='" . htmlescape($itemtype) . "'"
            . " title='" . htmlescape(__('Show saved searches')) . "' data-bs-toggle='tooltip' data-bs-placement='top'><i class='ti ti-bookmarks'></i></button>"
            . "<button type='button' class='btn btn-sm btn-icon btn-ghost-secondary' data-stats-save-search"
            . " title='" . htmlescape(__('Save current search')) . "' data-bs-toggle='tooltip' data-bs-placement='top'>"
            . "<i class='ti ti-bookmark-plus" . ($loaded > 0 ? ' text-yellow' : '') . "'></i></button>"
            . '</span>';

        $paramsJs = $json($params);
        $titleJs = $json(__('Save current search'));
        $closeJs = $json(__('Close'));
        $js = <<<JS
(function () {
    document.querySelectorAll('[data-stats-save-search]').forEach(function (button) {
        if (button.dataset.bound === '1') {
            return;
        }
        button.dataset.bound = '1';
        button.addEventListener('click', function () {
            var card = button.closest('.stats-filter-card');
            var form = card ? card.querySelector('form') : null;
            if (!form) {
                return;
            }
            // Adresse du formulaire une fois envoyé, sans le jeton CSRF ni les champs vides.
            var query = new URLSearchParams();
            new FormData(form).forEach(function (value, key) {
                if (typeof value === 'string' && value !== '' && key !== '_glpi_csrf_token') {
                    query.append(key, value);
                }
            });
            var path = new URL(form.getAttribute('action') || window.location.href, window.location.href).pathname;
            var params = Object.assign({}, {$paramsJs}, {url: path + '?' + query.toString()});

            // Même fenêtre que le bouton des listes de GLPI, contenu servi par GLPI.
            var modal = document.getElementById('stats-savedsearch-modal');
            if (!modal) {
                modal = document.createElement('div');
                modal.id = 'stats-savedsearch-modal';
                modal.className = 'modal';
                modal.tabIndex = -1;
                document.body.appendChild(modal);
            }
            modal.innerHTML = '<div class="modal-dialog modal-lg"><div class="modal-content">'
                + '<div class="modal-header"><h5 class="modal-title"></h5>'
                + '<button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>'
                + '<div class="modal-body"></div></div></div>';
            modal.querySelector('.modal-title').textContent = {$titleJs};
            modal.querySelector('.btn-close').setAttribute('aria-label', {$closeJs});
            var bsModal = bootstrap.Modal.getOrCreateInstance(modal);
            $(modal).find('.modal-body').load(CFG_GLPI.root_doc + '/ajax/savedsearch.php', params);
            bsModal.show();
        });
    });
})();
JS;
        return $html . Html::scriptBlock($js);
    }

    /**
     * Recherche par défaut (étoile du panneau) : ouverte à la première arrivée sur l'onglet dans la session, sans
     * filtre. Comme dans les listes de GLPI, revenir ensuite sur l'onglet le montre sans filtre. Avant tout
     * affichage (redirection).
     */
    public static function loadDefault(string $view): void
    {
        /** @var array $CFG_GLPI */
        global $CFG_GLPI;

        $userId = (int) Session::getLoginUserID();
        if ($userId <= 0 || !isset(self::ITEMTYPES[$view])) {
            return;
        }
        if (!empty($_SESSION['plugin_stats']['default_loaded'][$view])) {
            return;
        }
        $_SESSION['plugin_stats']['default_loaded'][$view] = true;
        $default = SavedSearch_User::getDefault($userId, self::itemtype($view));
        $savedSearchId = is_array($default) ? (int) ($default['savedsearches_id'] ?? 0) : 0;
        if ($savedSearchId > 0) {
            Html::redirect($CFG_GLPI['root_doc'] . '/front/savedsearch.php?action=load&id=' . $savedSearchId);
        }
    }

    /** Crochet pre_item_add / pre_item_update de SavedSearch : pas de compteur pour les onglets de Statistiques. */
    public static function disableCount($item): void
    {
        if (!($item instanceof SavedSearch) || !is_array($item->input)) {
            return;
        }
        $itemtype = (string) ($item->input['itemtype'] ?? ($item->fields['itemtype'] ?? ''));
        if (in_array($itemtype, self::ITEMTYPES, true)) {
            $item->input['do_count'] = SavedSearch::COUNT_NO;
        }
    }

    /**
     * Mise à jour : les anciens favoris « Mes filtres » (glpi_plugin_stats_filters) deviennent des recherches
     * sauvegardées de GLPI, privées, à leur propriétaire ; un favori « par défaut » devient la recherche par défaut
     * de l'onglet. Relancer la mise à jour ne crée pas de doublon. Renvoie false si un favori n'a pas pu être
     * repris : l'ancienne table est alors gardée.
     */
    public static function migrateFavorites(string $table): bool
    {
        /** @var DBmysql $DB */
        global $DB;

        $ok = true;
        foreach ($DB->request(['FROM' => $table, 'ORDER' => 'id']) as $favorite) {
            try {
                $userId = (int) ($favorite['users_id'] ?? 0);
                $view = (string) ($favorite['view'] ?? 'tickets');
                if ($userId <= 0 || !isset(self::ITEMTYPES[$view])) {
                    continue;
                }
                $itemtype = self::ITEMTYPES[$view];
                $name = trim((string) ($favorite['name'] ?? '')) ?: (__('Favori', 'stats') . ' ' . (int) $favorite['id']);

                $params = [];
                parse_str((string) ($favorite['params'] ?? ''), $params);
                unset($params['ajax'], $params['export'], $params['start'], $params['_glpi_csrf_token']);
                $params = array_filter($params, static fn($value): bool => $value !== '' && $value !== []);
                $params['view'] = $view;
                $query = Toolbox::append_params($params);

                $existing = $DB->request([
                    'SELECT' => ['id'],
                    'FROM'   => 'glpi_savedsearches',
                    'WHERE'  => ['itemtype' => $itemtype, 'users_id' => $userId, 'name' => $name],
                    'LIMIT'  => 1,
                ])->current();
                $savedId = (int) ($existing['id'] ?? 0);
                if ($savedId <= 0) {
                    $DB->insert('glpi_savedsearches', [
                        'name'         => $name,
                        'type'         => SavedSearch::SEARCH,
                        'itemtype'     => $itemtype,
                        'users_id'     => $userId,
                        'is_private'   => 1,
                        'entities_id'  => 0,
                        'is_recursive' => 1,
                        'query'        => $query,
                        'do_count'     => SavedSearch::COUNT_NO,
                    ]);
                    $savedId = (int) $DB->insertId();
                }
                if (!empty($favorite['is_default']) && $savedId > 0
                    && countElementsInTable('glpi_savedsearches_users', ['users_id' => $userId, 'itemtype' => $itemtype]) === 0) {
                    $DB->insert('glpi_savedsearches_users', [
                        'users_id'         => $userId,
                        'itemtype'         => $itemtype,
                        'savedsearches_id' => $savedId,
                    ]);
                }
            } catch (\Throwable $e) {
                $ok = false;
                trigger_error(
                    sprintf('stats : favori %d non repris en recherche sauvegardée (%s)', (int) ($favorite['id'] ?? 0), $e->getMessage()),
                    E_USER_WARNING
                );
            }
        }
        return $ok;
    }

    /**
     * Anciens favoris encore là (base mise à jour sans relancer « Mettre à jour », même numéro de version) : repris
     * une fois, à l'ouverture de Statistiques, puis l'ancienne table de Statistiques est retirée.
     */
    public static function migrateIfNeeded(): void
    {
        /** @var DBmysql $DB */
        global $DB;

        $table = 'glpi_plugin_stats_filters';
        if ($DB->tableExists($table) && self::migrateFavorites($table)) {
            $DB->doQuery('DROP TABLE `' . $table . '`');
        }
    }

    /** Désinstallation : les recherches sauvegardées des onglets partent avec le plugin. */
    public static function removeAll(): void
    {
        /** @var DBmysql $DB */
        global $DB;

        $ids = [];
        foreach ($DB->request(['SELECT' => ['id'], 'FROM' => 'glpi_savedsearches', 'WHERE' => ['itemtype' => array_values(self::ITEMTYPES)]]) as $row) {
            $ids[] = (int) $row['id'];
        }
        if ($ids !== []) {
            foreach (['glpi_savedsearches_users', 'glpi_savedsearches_alerts'] as $link) {
                if ($DB->tableExists($link)) {
                    $DB->delete($link, ['savedsearches_id' => $ids]);
                }
            }
            $DB->delete('glpi_savedsearches', ['id' => $ids]);
        }
        $DB->delete('glpi_savedsearches_users', ['itemtype' => array_values(self::ITEMTYPES)]);
    }
}
