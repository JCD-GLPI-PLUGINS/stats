<?php

/**
 * Onglet « Stats satisfaction » : taux de réponse aux enquêtes, répartition des réponses, évolution par mois et
 * derniers commentaires des clients.
 *
 * Lecture seule des tables de Satisfaction client, avec les filtres de l'onglet (entités, techniciens, dates,
 * canal). Le taux de réponse et le canal n'existent qu'à partir de Satisfaction client 1.0.0
 * (version officielle) : sans eux, ces blocs ne s'affichent pas (PluginStatsSources le signale à l'administrateur).
 *
 * Plusieurs questions « note » (Satisfaction client 1.0.2) : chacune a ses chiffres, et le choix « Toutes les notes »
 * calcule sur une ligne par enquête (ticket, client, date de réponse) dont la note est la moyenne de ses notes. Chaque
 * client compte ainsi pour un, et sa moyenne dit s'il est satisfait.
 */
class PluginStatsSatisfaction
{
    private const REQUESTS_TABLE = 'glpi_plugin_satisfactionclient_requests';

    /** Valeur du choix « Toutes les notes » dans la liste des questions. */
    public const ALL_RATINGS = '__all__';

    /** Les questions « note » actives de Satisfaction client. */
    public static function ratingQuestions(): array
    {
        return array_values(array_filter(
            PluginStatsSources::satisfactionQuestions(true),
            static fn(array $q): bool => $q['type'] === 'rating'
        ));
    }

    /**
     * Échelle de calcul de la moyenne de plusieurs notes : celle des questions si elles ont toutes la même (par
     * exemple 5), sinon la plus grande. Même règle que Satisfaction client (PluginSatisfactionclientQuestion::commonScale).
     */
    public static function commonScale(array $ratingQuestions): int
    {
        $scales = array_values(array_unique(array_map(static fn(array $q): int => max(2, (int) $q['scale']), $ratingQuestions)));
        if ($scales === []) {
            return 5;
        }
        return count($scales) === 1 ? $scales[0] : max($scales);
    }

    /** Une note ramenée sur l'échelle commune : 1 reste 1 et le maximum reste le maximum (3 / 5 vaut 5,5 / 10). */
    public static function toScale(float $value, int $from, int $to): float
    {
        $from = max(2, $from);
        $to = max(2, $to);
        return $from === $to ? $value : 1 + ($value - 1) * ($to - 1) / ($from - 1);
    }

    /** La même conversion en SQL, question par question. */
    private static function normalizedSql(array $ratingQuestions, int $common): string
    {
        global $DB;

        $value = 'CAST(' . $DB->quoteName('answer_value') . ' AS DECIMAL(10,4))';
        $sql = 'CASE ' . $DB->quoteName('question_key');
        foreach ($ratingQuestions as $question) {
            $scale = max(2, (int) $question['scale']);
            $expr = $scale === $common ? $value : '(1 + (' . $value . ' - 1) * ' . ($common - 1) . ' / ' . ($scale - 1) . ')';
            $sql .= ' WHEN ' . $DB->quote((string) $question['key']) . ' THEN ' . $expr;
        }
        return $sql . ' END';
    }

    /**
     * Une ligne par enquête : ticket, client, date de réponse, entité, technicien (et canal), et sa note moyenne dans
     * `answer_value`. S'emploie comme une table (FROM) à la place des réponses.
     *
     * @param array $where filtres sur les réponses (question_key sur les questions « note » compris)
     */
    public static function surveysFrom(string $answersTable, array $where, array $ratingQuestions, int $common, bool $hasChannel): \Glpi\DBAL\QuerySubQuery
    {
        global $DB;

        $select = [
            'tickets_id',
            'users_id_requester',
            'date_answered',
            new \Glpi\DBAL\QueryExpression('MAX(' . $DB->quoteName('entities_id') . ') AS ' . $DB->quoteName('entities_id')),
            new \Glpi\DBAL\QueryExpression('MAX(' . $DB->quoteName('users_id_technician') . ') AS ' . $DB->quoteName('users_id_technician')),
            new \Glpi\DBAL\QueryExpression('AVG(' . self::normalizedSql($ratingQuestions, $common) . ') AS ' . $DB->quoteName('answer_value')),
        ];
        if ($hasChannel) {
            $select[] = new \Glpi\DBAL\QueryExpression('MAX(' . $DB->quoteName('channel') . ') AS ' . $DB->quoteName('channel'));
        }
        return new \Glpi\DBAL\QuerySubQuery([
            'SELECT'  => $select,
            'FROM'    => $answersTable,
            'WHERE'   => $where,
            'GROUPBY' => ['tickets_id', 'users_id_requester', 'date_answered'],
        ], 'stats_surveys');
    }

    /** « 4 / 5 », « 4,33 / 5 ». */
    public static function formatRating(float $value, int $scale): string
    {
        return rtrim(rtrim(number_format($value, 2, ',', ''), '0'), ',') . ' / ' . $scale;
    }

    private static function ratingBadge(float $value, int $scale): string
    {
        $scale = max(2, $scale);
        $hue = (int) round(120 * max(0, min(1, ($value - 1) / ($scale - 1))));
        return "<span class='badge' style='background:hsl(" . $hue . ", 72%, 38%);color:#fff'>" . htmlescape(self::formatRating($value, $scale)) . '</span>';
    }

    /**
     * Tableau « Notes par question » : une ligne par question « note » (réponses, moyenne), puis la moyenne globale
     * (une note par enquête, sur l'échelle commune). Chaque ligne ouvre l'onglet sur cette question.
     *
     * @param array $o answers_table, filter_where (filtres sans question), rating_questions, common_scale, has_channel,
     *                 question_key (choix en cours), link_params ($_GET), info_icon
     */
    public static function recap(array $o): string
    {
        global $CFG_GLPI, $DB;

        $questions = $o['rating_questions'];
        $common = (int) $o['common_scale'];
        $keys = array_column($questions, 'key');
        $where = $o['filter_where'];
        $where['question_key'] = $keys;

        $perQuestion = [];
        foreach ($DB->request([
            'SELECT'  => [
                'question_key',
                new \Glpi\DBAL\QueryExpression('COUNT(*) AS responses'),
                new \Glpi\DBAL\QueryExpression('AVG(CAST(' . $DB->quoteName('answer_value') . ' AS DECIMAL(10,4))) AS avg_value'),
            ],
            'FROM'    => $o['answers_table'],
            'WHERE'   => $where,
            'GROUPBY' => ['question_key'],
        ]) as $row) {
            $perQuestion[(string) $row['question_key']] = [(int) $row['responses'], (float) $row['avg_value']];
        }
        $global = $DB->request([
            'SELECT' => [
                new \Glpi\DBAL\QueryExpression('COUNT(*) AS responses'),
                new \Glpi\DBAL\QueryExpression('AVG(' . $DB->quoteName('answer_value') . ') AS avg_value'),
            ],
            'FROM'   => self::surveysFrom($o['answers_table'], $where, $questions, $common, false),
        ])->current() ?: [];

        $link = static function (string $key) use ($o, $CFG_GLPI): string {
            $params = $o['link_params'];
            unset($params['start'], $params['export']);
            $params['view'] = 'satisfaction';
            $params['question_key'] = $key;
            return $CFG_GLPI['root_doc'] . '/plugins/stats/front/stats.php?' . http_build_query($params);
        };
        $line = static function (string $label, string $key, int $responses, float $avg, int $scale, bool $strong) use ($link, $o): string {
            $current = $o['question_key'] === $key;
            $percent = $responses > 0 ? max(0, min(100, 100 * ($avg - 1) / (max(2, $scale) - 1))) : 0;
            $hue = (int) round(1.2 * $percent);
            return '<tr' . ($current ? " class='table-active'" : '') . '>'
                . '<td' . ($strong ? " class='fw-semibold'" : '') . "><a href='" . htmlescape($link($key)) . "'>" . htmlescape($label) . '</a></td>'
                . "<td class='text-end'>" . $responses . '</td>'
                . "<td class='text-end text-nowrap" . ($strong ? ' fw-semibold' : '') . "'>" . ($responses > 0 ? htmlescape(self::formatRating($avg, $scale)) : '-') . '</td>'
                . "<td style='width:30%'><div class='progress' style='height:8px'><div class='progress-bar' style='width:" . round($percent, 1)
                . '%;background:hsl(' . $hue . ", 72%, 38%)'></div></div></td>"
                . '</tr>';
        };

        $icon = $o['info_icon'];
        $html = "<div class='card mb-3'><div class='card-body'>"
            . "<div class='text-muted small mb-2'>" . __('Notes par question', 'stats')
            . $icon(__s('Pour chaque question notée : nombre de réponses et note moyenne, avec les filtres. La moyenne globale fait la moyenne des notes de chaque enquête, puis la moyenne de ces enquêtes : chaque client compte pour un. Cliquez sur une ligne pour en voir le détail.')) . '</div>'
            . "<div class='table-responsive'><table class='table table-sm mb-0'><thead><tr>"
            . '<th>' . __('Question', 'stats') . "</th><th class='text-end'>" . __('Réponses', 'stats') . "</th><th class='text-end'>"
            . __('Note moyenne', 'stats') . '</th><th></th></tr></thead><tbody>';
        foreach ($questions as $question) {
            [$responses, $avg] = $perQuestion[$question['key']] ?? [0, 0.0];
            $html .= $line((string) $question['label'], (string) $question['key'], $responses, $avg, max(2, (int) $question['scale']), false);
        }
        $globalLabel = __('Moyenne globale (par enquête)', 'stats');
        if (count(array_unique(array_map(static fn(array $q): int => max(2, (int) $q['scale']), $questions))) > 1) {
            $globalLabel .= ' – ' . sprintf(__('notes ramenées sur %d', 'stats'), $common);
        }
        $html .= $line($globalLabel, self::ALL_RATINGS, (int) ($global['responses'] ?? 0), (float) ($global['avg_value'] ?? 0), $common, true);
        return $html . '</tbody></table></div></div></div>';
    }

    /**
     * @param array $o answers_table, base_where, question_key, question_type, scale, entity_scope, techs,
     *                 date_start, date_stop, channel, has_channel, has_requests, info_icon (callable) ;
     *                 answers_from / stats_where : source des chiffres (une ligne par enquête pour « Toutes les notes ») ;
     *                 rating_questions, common_scale : pour la note des commentaires
     * @return array{html: string, distribution: array, monthly: array}
     */
    public static function render(array $o): array
    {
        $html = '';
        if (!empty($o['has_requests'])) {
            $html .= self::rateCards($o);
        }
        [$distribution, $monthly] = self::chartsData($o);
        $html .= self::chartCards($o);
        $html .= self::comments($o);
        return ['html' => $html, 'distribution' => $distribution, 'monthly' => $monthly];
    }

    private static function card(string $label, string $tooltip, string $value, string $hint, callable $infoIcon, string $col = 'col-md-3'): string
    {
        return "<div class='" . $col . "'><div class='card h-100'><div class='card-body'>"
            . "<div class='text-muted small'>" . htmlescape($label) . $infoIcon($tooltip) . '</div>'
            . "<div class='fs-4 fw-semibold'>" . htmlescape($value) . '</div>'
            . ($hint !== '' ? "<div class='text-muted small'>" . htmlescape($hint) . '</div>' : '')
            . '</div></div></div>';
    }

    /** Enquêtes proposées sur la période : envoyées par mail, réponses, taux de réponse, fenêtres passées. */
    private static function rateCards(array $o): string
    {
        global $DB;

        $where = [];
        if (!empty($o['entity_scope'])) {
            $where['entities_id'] = $o['entity_scope'];
        }
        $dates = [];
        if ($o['date_start'] !== '') {
            $dates[] = ['date_creation' => ['>=', $o['date_start']]];
        }
        if ($o['date_stop'] !== '') {
            $dates[] = ['date_creation' => ['<=', $o['date_stop']]];
        }
        if ($dates !== []) {
            $where['AND'] = $dates;
        }
        if ($o['channel'] !== '') {
            $where['channel'] = $o['channel'];
        }

        $count = ['mail' => [], 'window' => []];
        foreach ($DB->request([
            'SELECT'  => ['channel', 'status', 'COUNT' => 'id AS n'],
            'FROM'    => self::REQUESTS_TABLE,
            'WHERE'   => $where,
            'GROUPBY' => ['channel', 'status'],
        ]) as $row) {
            $count[(string) $row['channel']][(string) $row['status']] = (int) $row['n'];
        }
        $get = static fn(string $channel, array $statuses): int => array_sum(array_intersect_key($count[$channel] ?? [], array_flip($statuses)));

        $sent = $get('mail', ['sent', 'answered', 'expired', 'removed']);
        $mailAnswered = $get('mail', ['answered', 'removed']);
        $waiting = $get('mail', ['sent']);
        $windowAnswered = $get('window', ['answered', 'removed']);
        $windowSkipped = $get('window', ['skipped']);
        $rate = $sent > 0 ? Html::formatNumber(100 * $mailAnswered / $sent, false, 0) . ' %' : '-';
        $windowRate = ($windowAnswered + $windowSkipped) > 0
            ? Html::formatNumber(100 * $windowAnswered / ($windowAnswered + $windowSkipped), false, 0) . ' %'
            : '-';

        $icon = $o['info_icon'];
        $period = __s('Enquêtes proposées sur la période choisie, dans les entités choisies (le filtre Techniciens ne s\'applique pas ici).');
        $html = "<div class='row g-3 mb-3'>";
        $html .= self::card(__('Enquêtes envoyées par mail', 'stats'), $period, (string) $sent,
            $waiting > 0 ? sprintf(__('dont %d sans réponse pour l\'instant', 'stats'), $waiting) : '', $icon);
        $html .= self::card(__('Réponses par mail', 'stats'), __s('Clients qui ont répondu au lien reçu par mail, et part des mails envoyés.'),
            (string) $mailAnswered, sprintf(__('Taux de réponse : %s', 'stats'), $rate), $icon);
        $html .= self::card(__('Réponses à l\'approbation', 'stats'), __s('Clients qui ont répondu dans la fenêtre, en approuvant la solution eux-mêmes.'),
            (string) $windowAnswered, sprintf(__('Taux de réponse : %s', 'stats'), $windowRate), $icon);
        $html .= self::card(__('Fenêtres passées', 'stats'), __s('Clients qui ont approuvé la solution en cliquant sur « Passer », sans répondre.'),
            (string) $windowSkipped, '', $icon);
        $html .= '</div>';
        return $html;
    }

    /** Répartition des réponses à la question choisie, et évolution par mois. */
    private static function chartsData(array $o): array
    {
        global $DB;

        $table = $o['answers_from'] ?? $o['answers_table'];
        $where = $o['stats_where'] ?? $o['base_where'];
        $type = (string) $o['question_type'];
        $scale = max(2, (int) $o['scale']);

        // Arrondi : une moyenne d'enquête (4,33) compte dans la colonne 4.
        $counts = [];
        foreach ($DB->request([
            'SELECT'  => [
                new \Glpi\DBAL\QueryExpression('ROUND(CAST(' . $DB->quoteName('answer_value') . ' AS DECIMAL(10,4))) AS bucket'),
                new \Glpi\DBAL\QueryExpression('COUNT(*) AS n'),
            ],
            'FROM'    => $table,
            'WHERE'   => $where,
            'GROUPBY' => ['bucket'],
        ]) as $row) {
            $counts[(string) (int) $row['bucket']] = (int) $row['n'];
        }
        $distribution = [];
        if ($type === 'yesno') {
            $distribution[] = ['name' => __('Oui', 'stats'), 'value' => $counts['1'] ?? 0, 'color' => '#2fb344'];
            $distribution[] = ['name' => __('Non', 'stats'), 'value' => $counts['0'] ?? 0, 'color' => '#d63939'];
        } else {
            for ($i = 1; $i <= $scale; $i++) {
                $hue = (int) round(120 * ($i - 1) / ($scale - 1));
                $distribution[] = ['name' => (string) $i, 'value' => $counts[(string) $i] ?? 0, 'color' => 'hsl(' . $hue . ', 72%, 38%)'];
            }
        }

        $monthly = [];
        foreach ($DB->request([
            'SELECT'  => [
                new \Glpi\DBAL\QueryExpression("DATE_FORMAT(" . $DB->quoteName('date_answered') . ", '%Y-%m') AS month"),
                new \Glpi\DBAL\QueryExpression('COUNT(*) AS n'),
                new \Glpi\DBAL\QueryExpression('AVG(CAST(' . $DB->quoteName('answer_value') . ' AS DECIMAL(10,2))) AS avg_value'),
            ],
            'FROM'    => $table,
            'WHERE'   => $where,
            'GROUPBY' => ['month'],
            'ORDER'   => ['month DESC'],
            'LIMIT'   => 24,
        ]) as $row) {
            $avg = (float) $row['avg_value'];
            $monthly[] = [
                'month' => (string) $row['month'],
                'count' => (int) $row['n'],
                'avg'   => round($type === 'yesno' ? $avg * 100 : $avg, 2),
            ];
        }
        return [$distribution, array_reverse($monthly)];
    }

    private static function chartCards(array $o): string
    {
        $icon = $o['info_icon'];
        return "<div class='row g-3 mb-3'>"
            . "<div class='col-md-6'><div class='card h-100'><div class='card-body'>"
            . "<div class='text-muted small mb-2'>" . __('Répartition des réponses', 'stats')
            . $icon(($o['question_key'] ?? '') === self::ALL_RATINGS
                ? __s('Nombre d\'enquêtes par note moyenne (arrondie : 4,33 compte pour 4), avec les filtres. Les enquêtes à gauche sont celles des clients pas satisfaits.')
                : __s('Nombre de réponses par note (ou Oui / Non) à la question choisie, avec les filtres.')) . '</div>'
            . "<div id='stats_satisfaction_distribution' style='height:240px'></div>"
            . '</div></div></div>'
            . "<div class='col-md-6'><div class='card h-100'><div class='card-body'>"
            . "<div class='text-muted small mb-2'>" . __('Évolution par mois', 'stats')
            . $icon(__s('Moyenne (courbe) et nombre de réponses (barres) de chaque mois, sur les 24 derniers mois qui ont des réponses.')) . '</div>'
            . "<div id='stats_satisfaction_monthly' style='height:240px'></div>"
            . '</div></div></div>'
            . '</div>';
    }

    /** Les 10 derniers commentaires des clients, avec leur note et leur ticket. */
    private static function comments(array $o): string
    {
        global $DB;

        $table = $o['answers_table'];
        $questions = PluginStatsSources::satisfactionQuestions(false);
        $textKeys = [];
        foreach ($questions as $question) {
            if ($question['type'] === 'text') {
                $textKeys[] = $question['key'];
            }
        }
        $ratingQuestions = self::ratingQuestions();
        $ratingScale = self::commonScale($ratingQuestions);
        $ratingScales = [];
        foreach ($ratingQuestions as $question) {
            $ratingScales[$question['key']] = max(2, (int) $question['scale']);
        }
        if ($textKeys === []) {
            return '';
        }

        $where = $o['base_where'];
        unset($where['question_key'], $where['answer_value']);
        $where['question_key'] = $textKeys;
        $where['answer_text'] = ['<>', ''];

        $rows = [];
        foreach ($DB->request([
            'FROM'  => $table,
            'WHERE' => $where,
            'ORDER' => ['date_answered DESC', 'id DESC'],
            'LIMIT' => 10,
        ]) as $row) {
            $rows[] = $row;
        }

        $icon = $o['info_icon'];
        $html = "<div class='card mb-3'><div class='card-body'>"
            . "<div class='text-muted small mb-2'>" . __('Derniers commentaires des clients', 'stats')
            . $icon(__s('Les 10 derniers commentaires laissés dans l\'enquête, avec les filtres Entités, Techniciens, Dates et Canal.')) . '</div>';
        if ($rows === []) {
            return $html . "<div class='text-muted'>" . __('Aucun commentaire sur la période.', 'stats') . '</div></div></div>';
        }

        $html .= "<div class='table-responsive'><table class='table table-sm mb-0'><thead><tr>"
            . '<th>' . __('Date', 'stats') . '</th><th>' . __('Client', 'stats') . "</th><th class='text-center'>" . __('Note', 'stats')
            . '</th><th>' . __('Commentaire', 'stats') . '</th><th>' . __('Ticket', 'stats') . '</th>'
            . ($o['has_channel'] ? '<th>' . __('Canal', 'stats') . '</th>' : '')
            . '</tr></thead><tbody>';
        foreach ($rows as $row) {
            // Note de l'enquête du commentaire : sa note, ou la moyenne de ses notes s'il y en a plusieurs.
            $note = '';
            if ($ratingScales !== []) {
                $match = [
                    'tickets_id'         => (int) $row['tickets_id'],
                    'question_key'       => array_keys($ratingScales),
                    'users_id_requester' => (int) $row['users_id_requester'],
                    'answer_value'       => ['<>', ''],
                ];
                if ((int) ($row['requests_id'] ?? 0) > 0) {
                    $match['requests_id'] = (int) $row['requests_id'];
                } else {
                    $match['itilfollowups_id'] = $row['itilfollowups_id'];
                }
                $sum = 0.0;
                $count = 0;
                foreach ($DB->request(['SELECT' => ['question_key', 'answer_value'], 'FROM' => $table, 'WHERE' => $match]) as $value) {
                    $sum += self::toScale((float) $value['answer_value'], $ratingScales[$value['question_key']] ?? $ratingScale, $ratingScale);
                    $count++;
                }
                if ($count > 0) {
                    $note = self::ratingBadge($sum / $count, $ratingScale);
                }
            }
            $ticketId = (int) $row['tickets_id'];
            $url = Ticket::getFormURLWithID($ticketId) . (!empty($o['has_requests']) ? '&forcetab=PluginSatisfactionclientAnswer$1' : '');
            $text = (string) $row['answer_text'];
            $short = mb_strlen($text) > 220 ? mb_substr($text, 0, 220) . '…' : $text;
            $html .= '<tr><td class="text-nowrap">' . htmlescape(Html::convDateTime($row['date_answered'])) . '</td>'
                . '<td>' . htmlescape(self::entityName((int) $row['entities_id'])) . '</td>'
                . "<td class='text-center'>" . $note . '</td>'
                . '<td title="' . htmlescape($text) . '">' . nl2br(htmlescape($short)) . '</td>'
                . "<td><a href='" . htmlescape($url) . "'>" . $ticketId . '</a></td>'
                . ($o['has_channel'] ? '<td>' . htmlescape(((string) ($row['channel'] ?? '')) === 'mail' ? __('Mail', 'stats') : __('Fenêtre', 'stats')) . '</td>' : '')
                . '</tr>';
        }
        return $html . '</tbody></table></div></div></div>';
    }

    private static function entityName(int $entityId): string
    {
        static $names = [];
        if (!isset($names[$entityId])) {
            $entity = new Entity();
            $names[$entityId] = $entity->getFromDB($entityId) ? (string) $entity->fields['name'] : (string) $entityId;
        }
        return $names[$entityId];
    }
}
