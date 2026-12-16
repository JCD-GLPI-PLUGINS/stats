<?php

/**
 * Les plugins que lit Statistiques, et leur compatibilité avec cette version.
 *
 * Statistiques ne fait que LIRE leurs tables : il n'appelle aucun de leurs codes et n'écrit rien chez eux. Chaque
 * onglet ne s'ouvre que si les tables et colonnes qu'il lit sont là. Sinon, c'est Statistiques qui le dit à
 * l'administrateur, avec ce qu'il faut faire :
 *  - plugin plus ancien que la version vérifiée → mettre à jour ce plugin ;
 *  - plugin plus récent que la version vérifiée → mettre à jour Statistiques, si une version plus récente existe ;
 *  - même version, élément absent → relancer la mise à jour du plugin.
 *
 * SOURCE UNIQUE de ce que lit chaque onglet : spec(). Un onglet qui lit une colonne de plus la déclare ici.
 */
class PluginStatsSources
{
    /** Versions des plugins avec lesquelles cette version de Statistiques a été vérifiée (GLPI 11). */
    public const TESTED = [
        'credit'             => '1.15.8',
        'creditalert'        => '1.2.3',
        'rt'                 => '1.6.4',
        'rp'                 => '3.3.5',
        'gestion'            => '1.8.6',
        'satisfactionclient' => '1.0.2',
    ];

    /**
     * Numéros d'avant le numéro commun GLPI 11 / GLPI 12 (20/11/2026) et versions d'essai de Satisfaction client : plus
     * grands que les numéros vérifiés, ils sont pourtant plus anciens. Un élément manquant dit alors « mettez à jour
     * le plugin », pas « mettez à jour Statistiques ».
     */
    public const OLD_NUMBERS = [
        'creditalert'        => ['1.3.0', '1.3.1', '1.3.2'],
        'rt'                 => ['1.7.0', '1.7.1'],
        'rp'                 => ['3.4.0', '3.4.1', '3.4.2', '3.4.3'],
        'gestion'            => ['1.9.0', '1.9.1', '1.9.2', '1.9.3'],
        'satisfactionclient' => ['1.1.0', '1.1.1', '1.1.2', '1.1.3', '1.1.4', '1.1.5', '1.1.6', '1.2.0', '1.2.1', '1.2.2'],
    ];

    public const LABELS = [
        'credit'             => 'Crédit',
        'creditalert'        => 'Crédit alerte',
        'rt'                 => 'Temps de trajet (rt)',
        'rp'                 => 'RP (rapports)',
        'gestion'            => 'Gestion (bons de livraison)',
        'satisfactionclient' => 'Satisfaction client',
    ];

    private const TAB_LABELS = [
        'credits'      => 'Stats crédits',
        'tickets'      => 'Stats tickets',
        'satisfaction' => 'Stats satisfaction',
        'rp'           => 'Stats rapports',
        'gestion'      => 'Stats bons de livraison',
    ];

    private static array $columns = [];
    private static ?array $statuses = null;
    private static ?array $creditalertConfig = null;

    /**
     * Ce que lit chaque onglet, plugin par plugin.
     * 'required' : sans ces éléments, l'onglet ne s'ouvre pas ; 'optional' : sans eux, une partie seulement
     * manque ('optional_label' dit laquelle).
     */
    private static function spec(): array
    {
        $cfg = self::creditalertConfig();
        return [
            'creditalert' => [
                'tab'      => 'credits',
                'required' => [
                    'glpi_plugin_creditalert_configs'  => ['consumption_table', 'field_ticket', 'field_used'],
                    'glpi_plugin_creditalert_vcredits' => ['entities_id', 'client_label', 'quantity_sold', 'quantity_used', 'percentage_used', 'is_active', 'status', 'end_date'],
                ],
            ],
            'credit' => [
                'tab'            => 'credits',
                'required'       => [$cfg['consumption_table'] => [$cfg['field_ticket'], $cfg['field_used']]],
                'optional'       => [$cfg['consumption_table'] => ['users_id']],
                'optional_label' => 'le crédit consommé par technicien',
            ],
            'rt' => [
                'tab'            => 'tickets',
                'optional'       => ['glpi_plugin_rt_tickets' => ['tasks_id', 'routetime']],
                'optional_label' => 'les temps de trajet',
            ],
            'satisfactionclient' => [
                'tab'      => 'satisfaction',
                'required' => [
                    'glpi_plugin_satisfactionclient_answers'   => ['tickets_id', 'entities_id', 'users_id_requester', 'users_id_technician', 'question_key', 'question_label', 'answer_value', 'answer_text', 'date_answered'],
                    'glpi_plugin_satisfactionclient_questions' => ['question_key', 'question_label', 'question_type', 'scale', 'position', 'is_active'],
                ],
                'optional' => [
                    'glpi_plugin_satisfactionclient_answers'  => ['channel', 'requests_id'],
                    'glpi_plugin_satisfactionclient_requests' => ['tickets_id', 'entities_id', 'channel', 'status', 'rating', 'date_creation', 'date_sent', 'date_answered'],
                ],
                'optional_label' => 'le canal des réponses (fenêtre ou mail) et le taux de réponse aux enquêtes',
            ],
            'rp' => [
                'tab'      => 'rp',
                'required' => ['glpi_plugin_rp_cridetails' => ['id_ticket', 'type', 'date', 'nameclient', 'users_id', 'entities_id']],
                'optional' => [
                    'glpi_plugin_rp_signtech' => ['user_id', 'seing'],
                    'glpi_plugin_rp_configs'  => ['use_publictask', 'multi_doc'],
                ],
                'optional_label' => 'les signatures des techniciens et les réglages de RP (tâches publiques, documents multiples)',
            ],
            // `tech_ext` n'est pas contrôlée : Gestion la crée à la première signature d'un technicien extérieur (hors
            // installation), son absence est donc normale ; PluginStatsGestion la lit seulement si elle existe.
            'gestion' => [
                'tab'      => 'gestion',
                'required' => ['glpi_plugin_gestion_surveys' => ['tickets_id', 'users_id', 'entities_id', 'doc_date', 'signed', 'bl', 'date_creation', 'users_ext']],
            ],
        ];
    }

    // ---- Lectures ----------------------------------------------------------------------------------------

    /** Colonnes d'une table ou d'une vue (information_schema : lecture seule, vues comprises). */
    public static function columnsOf(string $table): array
    {
        global $DB;

        if (isset(self::$columns[$table])) {
            return self::$columns[$table];
        }
        $cols = [];
        if (preg_match('/^[A-Za-z0-9_]+$/', $table)) {
            foreach ($DB->request([
                'SELECT' => ['COLUMN_NAME'],
                'FROM'   => 'information_schema.COLUMNS',
                'WHERE'  => ['TABLE_SCHEMA' => $DB->dbdefault, 'TABLE_NAME' => $table],
            ]) as $row) {
                $name = (string) ($row['COLUMN_NAME'] ?? $row['column_name'] ?? '');
                if ($name !== '') {
                    $cols[strtolower($name)] = true;
                }
            }
        }
        return self::$columns[$table] = $cols;
    }

    public static function hasColumns(string $table, array $columns): bool
    {
        $have = self::columnsOf($table);
        if ($have === []) {
            return false;
        }
        foreach ($columns as $column) {
            if (!isset($have[strtolower((string) $column)])) {
                return false;
            }
        }
        return true;
    }

    /** Réglages de Crédit alerte lus dans sa table (noms de table et de colonnes contrôlés). */
    public static function creditalertConfig(): array
    {
        global $DB;

        if (self::$creditalertConfig !== null) {
            return self::$creditalertConfig;
        }
        $config = ['consumption_table' => 'glpi_plugin_credit_tickets', 'field_ticket' => 'tickets_id', 'field_used' => 'consumed'];
        if (self::columnsOf('glpi_plugin_creditalert_configs') !== []) {
            $row = $DB->request(['FROM' => 'glpi_plugin_creditalert_configs', 'ORDER' => 'id ASC', 'LIMIT' => 1])->current() ?: [];
            foreach (array_keys($config) as $key) {
                $value = trim((string) ($row[$key] ?? ''));
                if ($value !== '' && preg_match('/^[A-Za-z0-9_]+$/', $value)) {
                    $config[$key] = $value;
                }
            }
        }
        return self::$creditalertConfig = $config;
    }

    /** Réglages de RP lus dans sa table : tâches publiques seulement, plusieurs documents par ticket. */
    public static function rpConfig(): array
    {
        global $DB;

        $out = ['use_publictask' => 0, 'multi_doc' => 1];
        if (self::hasColumns('glpi_plugin_rp_configs', ['use_publictask', 'multi_doc'])) {
            $row = $DB->request(['SELECT' => ['use_publictask', 'multi_doc'], 'FROM' => 'glpi_plugin_rp_configs', 'WHERE' => ['id' => 1]])->current();
            if ($row) {
                $out = ['use_publictask' => (int) $row['use_publictask'], 'multi_doc' => (int) $row['multi_doc']];
            }
        }
        return $out;
    }

    /**
     * Texte de la tâche de livraison posée par RP (constante PluginRpTicketActions::LIVRAISON_MARQUEUR) : lu dans la
     * classe de RP si elle est déjà chargée, sinon le texte connu.
     */
    public static function rpDeliveryMarker(): string
    {
        if (class_exists('PluginRpTicketActions', false) && defined('PluginRpTicketActions::LIVRAISON_MARQUEUR')) {
            return (string) constant('PluginRpTicketActions::LIVRAISON_MARQUEUR');
        }
        return 'Matériel à livrer au client.';
    }

    /**
     * Questions de Satisfaction client, lues dans sa table.
     *
     * @return array<int, array{key:string, label:string, type:string, required:bool, scale:int}>
     */
    public static function satisfactionQuestions(bool $activeOnly = true): array
    {
        global $DB;

        if (self::columnsOf('glpi_plugin_satisfactionclient_questions') === []) {
            return [];
        }
        $out = [];
        foreach ($DB->request([
            'FROM'  => 'glpi_plugin_satisfactionclient_questions',
            'WHERE' => $activeOnly ? ['is_active' => 1] : [],
            'ORDER' => ['position ASC', 'id ASC'],
        ]) as $row) {
            $out[] = [
                'key'      => (string) $row['question_key'],
                'label'    => (string) $row['question_label'],
                'type'     => (string) $row['question_type'],
                'required' => !empty($row['is_required']),
                'scale'    => (int) ($row['scale'] ?? 5),
            ];
        }
        return $out;
    }

    // ---- Compatibilité -----------------------------------------------------------------------------------

    private static function pluginRow(string $directory): ?array
    {
        global $DB;

        $row = $DB->request(['SELECT' => ['version', 'state'], 'FROM' => 'glpi_plugins', 'WHERE' => ['directory' => $directory]])->current();
        return $row ?: null;
    }

    /** Éléments absents : « table.colonne », ou « table (absente) ». */
    private static function missing(array $elements): array
    {
        $out = [];
        foreach ($elements as $table => $columns) {
            $have = self::columnsOf((string) $table);
            if ($have === []) {
                $out[] = $table . ' (absente)';
                continue;
            }
            foreach ($columns as $column) {
                if (!isset($have[strtolower((string) $column)])) {
                    $out[] = $table . '.' . $column;
                }
            }
        }
        return $out;
    }

    /**
     * État de chaque plugin source.
     *
     * state : absent | inactive | ok | plugin_old | stats_old | check
     *
     * @return array<string, array{plugin:string, label:string, tab:string, state:string, version:string,
     *   tested:string, missing:string[], missing_optional:string[], usable:bool, message:string, level:string}>
     */
    public static function statuses(): array
    {
        if (self::$statuses !== null) {
            return self::$statuses;
        }
        $out = [];
        foreach (self::spec() as $plugin => $spec) {
            $row = self::pluginRow($plugin);
            $version = (string) ($row['version'] ?? '');
            $tested = self::TESTED[$plugin] ?? '';
            $tab = self::TAB_LABELS[$spec['tab']];
            $entry = [
                'plugin'           => $plugin,
                'label'            => self::LABELS[$plugin] ?? $plugin,
                'tab'              => $spec['tab'],
                'state'            => 'ok',
                'version'          => $version,
                'tested'           => $tested,
                'missing'          => [],
                'missing_optional' => [],
                'usable'           => false,
                'message'          => '',
                'level'            => '',
            ];
            if ($row === null) {
                $entry['state'] = 'absent';
                $out[$plugin] = $entry;
                continue;
            }
            if ((int) $row['state'] !== Plugin::ACTIVATED) {
                $entry['state'] = 'inactive';
                $entry['level'] = 'info';
                $entry['message'] = sprintf(
                    '%s (%s) est installé mais pas activé : %s.',
                    $entry['label'],
                    $version,
                    isset($spec['required']) ? 'l\'onglet « ' . $tab . ' » est fermé' : 'ses données ne sont pas lues'
                );
                $out[$plugin] = $entry;
                continue;
            }
            $entry['missing'] = self::missing($spec['required'] ?? []);
            $entry['missing_optional'] = self::missing($spec['optional'] ?? []);
            $entry['usable'] = $entry['missing'] === [];
            if ($entry['missing'] === [] && $entry['missing_optional'] === []) {
                $out[$plugin] = $entry;
                continue;
            }
            $oldNumbering = in_array($version, self::OLD_NUMBERS[$plugin] ?? [], true);
            $compare = $oldNumbering
                ? -1
                : ($tested !== '' && $version !== '' ? version_compare($version, $tested) : 0);
            $entry['state'] = $compare < 0 ? 'plugin_old' : ($compare > 0 ? 'stats_old' : 'check');
            $entry['level'] = $entry['missing'] !== [] ? 'warning' : 'info';
            $impact = $entry['missing'] !== []
                ? 'l\'onglet « ' . $tab . ' » est fermé'
                : 'l\'onglet « ' . $tab . ' » s\'ouvre sans ' . ($spec['optional_label'] ?? 'une partie de ses données');
            $list = implode(', ', $entry['missing'] !== [] ? $entry['missing'] : $entry['missing_optional']);
            if ($entry['state'] === 'plugin_old') {
                $entry['message'] = sprintf(
                    'Mettez à jour %s (version %s installée%s, Statistiques est vérifié avec la %s) : %s. Éléments attendus : %s.',
                    $entry['label'], $version, $oldNumbering ? ', ancienne numérotation' : '', $tested, $impact, $list
                );
            } elseif ($entry['state'] === 'stats_old') {
                $entry['message'] = sprintf(
                    '%s %s a changé sa base (Statistiques est vérifié jusqu\'à la %s) : %s. Mettez à jour Statistiques si une version plus récente existe. Éléments qui ne sont plus là : %s.',
                    $entry['label'], $version, $tested, $impact, $list
                );
            } else {
                $entry['message'] = sprintf(
                    'Éléments absents de la base de %s %s : %s (%s). Relancez sa mise à jour (« Mettre à jour », ou plugin:install --force)%s.',
                    $entry['label'], $version, $list, $impact,
                    str_contains($list, 'vcredits') ? ', ou ouvrez une page de Crédit alerte, qui recrée ses vues' : ''
                );
            }
            $out[$plugin] = $entry;
        }
        return self::$statuses = $out;
    }

    /** Un plugin source est-il actif et lisible (éléments obligatoires présents) ? */
    public static function usable(string $plugin): bool
    {
        return (bool) (self::statuses()[$plugin]['usable'] ?? false);
    }

    /** Un plugin source est-il actif et complet, éléments facultatifs compris ? */
    public static function complete(string $plugin): bool
    {
        $entry = self::statuses()[$plugin] ?? null;
        return $entry !== null && $entry['usable'] && $entry['missing_optional'] === [];
    }

    /** Texte d'une page de détail qui ne peut pas lire un plugin source : le message pour l'administrateur, une ligne pour les autres. */
    public static function unreadableNotice(string $plugin): string
    {
        if (!self::isAdmin()) {
            return "Une partie des données de cette page n'est pas lisible : prévenez l'administrateur de GLPI.";
        }
        $entry = self::statuses()[$plugin] ?? null;
        if ($entry === null || $entry['state'] === 'absent' || $entry['message'] === '') {
            return sprintf("%s n'est pas installé : ces données ne sont pas lisibles.", self::LABELS[$plugin] ?? $plugin);
        }
        return $entry['message'];
    }

    /** Les points à signaler (sans les plugins absents). */
    public static function problems(bool $withInfo = true): array
    {
        $out = [];
        foreach (self::statuses() as $entry) {
            if ($entry['message'] === '' || (!$withInfo && $entry['level'] !== 'warning')) {
                continue;
            }
            $out[] = $entry;
        }
        return $out;
    }

    private static function isAdmin(): bool
    {
        return Session::haveRight('config', UPDATE);
    }

    /** Bandeau en haut de Statistiques : le détail pour l'administrateur, une ligne pour les autres. */
    public static function showBanner(string $view): void
    {
        $problems = self::problems();
        if ($problems === []) {
            return;
        }
        if (!self::isAdmin()) {
            foreach ($problems as $entry) {
                if ($entry['tab'] === $view) {
                    echo "<div class='alert alert-info'>Une partie des données de cet onglet n'est pas lisible : prévenez l'administrateur de GLPI.</div>";
                    return;
                }
            }
            return;
        }
        $warnings = count(array_filter($problems, static fn(array $p): bool => $p['level'] === 'warning'));
        echo "<details class='card mb-3' style='border-left:3px solid var(--tblr-" . ($warnings > 0 ? 'warning' : 'info') . ")'>";
        echo "<summary class='card-body py-2' style='cursor:pointer'><i class='ti ti-plug-connected me-2'></i>";
        echo htmlescape(sprintf('Plugins lus par Statistiques : %d point%s à vérifier', count($problems), count($problems) > 1 ? 's' : ''));
        echo "</summary><div class='card-body pt-0'><ul class='mb-0'>";
        foreach ($problems as $entry) {
            $icon = $entry['level'] === 'warning' ? 'ti-alert-triangle text-warning' : 'ti-info-circle text-info';
            echo "<li class='mb-1'><i class='ti " . $icon . " me-1'></i>" . htmlescape($entry['message']) . '</li>';
        }
        echo '</ul></div></details>';
    }

    /** Accueil de GLPI (crochet display_central) : une ligne pour l'administrateur quand un onglet est fermé. */
    public static function displayCentral(): void
    {
        global $CFG_GLPI;

        if (!self::isAdmin()) {
            return;
        }
        try {
            $warnings = self::problems(false);
        } catch (\Throwable $e) {
            return;
        }
        if ($warnings === []) {
            return;
        }
        $names = implode(', ', array_map(static fn(array $p): string => $p['label'], $warnings));
        echo "<div class='alert alert-warning m-2'><i class='ti ti-plug-connected me-2'></i>"
            . htmlescape('Statistiques ne peut plus lire : ' . $names . '.')
            . " <a href='" . htmlescape($CFG_GLPI['root_doc'] . '/plugins/stats/front/stats.php') . "'>Voir le détail</a></div>";
    }

    /** Après l'installation ou la mise à jour de Statistiques : les points à vérifier, en message. */
    public static function messageAfterInstall(): void
    {
        try {
            self::$statuses = null;
            self::$columns = [];
            foreach (self::problems() as $entry) {
                Session::addMessageAfterRedirect(htmlescape('Statistiques : ' . $entry['message']), false, $entry['level'] === 'warning' ? WARNING : INFO);
            }
        } catch (\Throwable $e) {
            // L'installation ne dépend pas de ce contrôle.
        }
    }
}
