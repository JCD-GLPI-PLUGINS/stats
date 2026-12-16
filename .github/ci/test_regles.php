<?php
/**
 * Règles du plugin Statistiques vérifiées sur un vrai GLPI (base jetable de la CI, plugin installé et activé).
 *
 *  - périmètre : chaque onglet s'en tient aux entités actives de l'utilisateur (restrictEntities) ;
 *  - installation neuve : le profil qui installe reçoit la lecture de chaque onglet, les autres rien ; une mise à
 *    jour ne donne rien de plus ; l'ancien droit unique est migré ;
 *  - onglet rapports : accepte la configuration de GLPI 12 (objet ConfigContainer) ;
 *  - droits : une seule colonne « Lecture » ; détails de satisfaction derrière le droit satisfaction ;
 *  - textes accentués, camemberts avec légende, lien vers la documentation ;
 *  - lecture seule des autres plugins (aucun de leurs codes appelé), plugins lus contrôlés, recherches sauvegardées
 *    de GLPI dans chaque onglet (plus de table de favoris).
 *
 * Usage : php test_regles.php <dossier GLPI>
 */

$glpi = rtrim($argv[1], '/');
chdir($glpi);
require "$glpi/vendor/autoload.php";
$kernel = new \Glpi\Kernel\Kernel();
$kernel->boot();

/** @var DBmysql $DB */
global $DB;

$failures = 0;
$check = static function (string $label, bool $ok, string $detail = '') use (&$failures): void {
    echo ($ok ? 'OK   ' : 'FAIL ') . $label . ($ok || $detail === '' ? '' : " — $detail") . "\n";
    if (!$ok) {
        $failures++;
    }
};
$plugin = "$glpi/plugins/stats";
defined('GLPI_ROOT') || define('GLPI_ROOT', $glpi);
foreach (['profile', 'menu', 'rp'] as $class) {
    require_once "$plugin/inc/$class.class.php";
}

// --- Périmètre des entités ------------------------------------------------------------------------------------------
$_SESSION['glpiactiveentities'] = [1, 2];
$check('entités : sans choix, les entités actives', PluginStatsMenu::restrictEntities([]) === [1, 2]);
$check('entités : un choix est réduit au périmètre', PluginStatsMenu::restrictEntities([2, 3]) === [2]);
$check('entités : un choix hors périmètre ne donne rien', PluginStatsMenu::restrictEntities([3]) === [-1]);
$_SESSION['glpiactiveentities'] = [];
$check('entités : session sans entité, rien', PluginStatsMenu::restrictEntities([]) === [-1]);
$stats = (string) file_get_contents("$plugin/front/stats.php");
$check('entités : onglets tickets et satisfaction restreints',
    substr_count($stats, 'PluginStatsMenu::restrictEntities($expandEntityScope($selectedEntities))') === 2);
$check('entités : onglet crédits restreint', str_contains($stats, "\$baseCreditsWhere = ['entities_id' => PluginStatsMenu::restrictEntities([])];"));
foreach (['front/tickets.modal.php' => 2, 'front/satisfaction.modal.php' => 2, 'front/satisfaction.details.php' => 2] as $file => $n) {
    $src = (string) file_get_contents("$plugin/$file");
    $check("entités : $file restreint", substr_count($src, 'PluginStatsMenu::restrictEntities(') >= $n);
}

// --- Droits à l'installation ----------------------------------------------------------------------------------------
$names = array_merge(PluginStatsProfile::getRightNames(), ['plugin_stats']);
$backup = iterator_to_array($DB->request(['FROM' => 'glpi_profilerights', 'WHERE' => ['name' => $names]]), false);
$profiles = array_map(static fn($r) => (int) $r['id'], iterator_to_array($DB->request(['SELECT' => ['id'], 'FROM' => 'glpi_profiles', 'ORDER' => 'id']), false));
[$installer, $other] = [$profiles[0], $profiles[1]];
$rightsOf = static function (int $profile) use ($DB): array {
    $out = [];
    foreach ($DB->request(['FROM' => 'glpi_profilerights', 'WHERE' => ['profiles_id' => $profile, 'name' => PluginStatsProfile::getRightNames()]]) as $r) {
        $out[$r['name']] = (int) $r['rights'];
    }
    ksort($out);
    return $out;
};
$all = static fn(int $v): array => array_fill_keys(PluginStatsProfile::getRightNames(), $v);

$DB->delete('glpi_profilerights', ['name' => $names]);
$_SESSION['glpiactiveprofile'] = ['id' => $installer];
PluginStatsProfile::install(new Migration('0'));
$expected = $all(1);
ksort($expected);
$check('installation neuve : le profil qui installe lit tous les onglets', $rightsOf($installer) === $expected, json_encode($rightsOf($installer)));
$expected = $all(0);
ksort($expected);
$check('installation neuve : les autres profils, rien', $rightsOf($other) === $expected, json_encode($rightsOf($other)));

$_SESSION['glpiactiveprofile'] = ['id' => $other];
PluginStatsProfile::install(new Migration('0'));
$check('mise à jour : rien de plus pour le profil qui met à jour', $rightsOf($other) === $expected, json_encode($rightsOf($other)));

$DB->delete('glpi_profilerights', ['name' => $names]);
$DB->insert('glpi_profilerights', ['profiles_id' => $other, 'name' => 'plugin_stats', 'rights' => 1]);
$_SESSION['glpiactiveprofile'] = ['id' => $installer];
PluginStatsProfile::install(new Migration('0'));
$expected = $all(1);
ksort($expected);
$check('ancien droit unique : migré vers chaque onglet', $rightsOf($other) === $expected, json_encode($rightsOf($other)));
$expected = $all(0);
ksort($expected);
$check('ancien droit unique : pas d\'ajout pour le profil qui met à jour', $rightsOf($installer) === $expected, json_encode($rightsOf($installer)));

$DB->delete('glpi_profilerights', ['name' => $names]);
foreach ($backup as $row) {
    unset($row['id']);
    $DB->insert('glpi_profilerights', $row);
}

// --- Onglet rapports, droits, textes --------------------------------------------------------------------------------
$type = (string) (new ReflectionMethod('PluginStatsRp', 'render'))->getParameters()[6]->getType();
$check('rapports : configuration de GLPI 12 acceptée (ArrayAccess)', str_contains($type, 'ArrayAccess'), $type);
$labels = array_map(static fn($r) => $r['rights'], PluginStatsProfile::getAllRights());
$check('droits : une seule colonne « Lecture »', count(array_unique(array_map('json_encode', $labels))) === 1);
foreach (['front/satisfaction.modal.php', 'front/satisfaction.details.php'] as $file) {
    $check("droits : $file derrière le droit satisfaction",
        str_contains((string) file_get_contents("$plugin/$file"), 'Session::checkRight(PluginStatsProfile::RIGHTNAME_SATISFACTION'));
}
$texts = '';
foreach (array_merge(glob("$plugin/front/*.php"), glob("$plugin/inc/*.php")) as $file) {
    $texts .= file_get_contents($file);
}
foreach (["'Aucune donnee", "'Quantite", 'l entite', "'Repartition", "'Stats credits'", "'Date de debut'", "'Parametres invalides", "'Mots-cles'", "'Consomme'"] as $typo) {
    $check("textes : plus de « " . trim($typo, "'") . " »", !str_contains($texts, $typo));
}
// Trois camemberts et la courbe d'évolution de l'onglet satisfaction : légende sous le graphique.
$check('graphiques : légende sous chaque camembert',
    substr_count($stats, "legend: { bottom: 0") === 4
    && str_contains((string) file_get_contents("$plugin/inc/signature.class.php"), "legend: { bottom: 0"));
$check('setup : lien vers la documentation',
    str_contains((string) file_get_contents("$plugin/setup.php"), "'homepage'     => 'https://jcd-glpi-plugins.github.io/stats/'"));

// --- Lecture seule des autres plugins -----------------------------------------------------------------------------
$code = '';
foreach (array_merge(glob("$plugin/front/*.php"), glob("$plugin/inc/*.php"), glob("$plugin/sql/*.php")) as $file) {
    $code .= file_get_contents($file);
}
foreach (['PluginCreditalertConfig::', 'PluginSatisfactionclientQuestion::', 'PluginRpConfig::', 'creditalert/inc/config.class.php',
          'satisfactionclient/inc/question.class.php', 'ensureViews('] as $call) {
    $check("lecture seule : plus d'appel « $call »", !str_contains($code, $call));
}
$statuses = PluginStatsSources::statuses();
$check('plugins lus : les six sont contrôlés',
    array_keys($statuses) === ['creditalert', 'credit', 'rt', 'satisfactionclient', 'rp', 'gestion'], implode(',', array_keys($statuses)));
foreach ($statuses as $name => $entry) {
    $check("plugins lus : état connu pour $name", in_array($entry['state'], ['absent', 'inactive', 'ok', 'plugin_old', 'stats_old', 'check'], true), $entry['state']);
}
foreach (['front/satisfaction.modal.php', 'front/satisfaction.details.php'] as $file) {
    $check("plugins lus : $file contrôle Satisfaction client avant de lire",
        str_contains((string) file_get_contents("$plugin/$file"), "PluginStatsSources::usable('satisfactionclient')"));
}
$check('plugins lus : paraphes de RP lus seulement si leurs colonnes sont là',
    str_contains((string) file_get_contents("$plugin/inc/rp.class.php"), "hasColumns('glpi_plugin_rp_signtech'"));
$check('plugins lus : bandeau sur l\'accueil (display_central)', str_contains((string) file_get_contents("$plugin/setup.php"), "['display_central']['stats']"));

// --- Recherches sauvegardées de GLPI ------------------------------------------------------------------------------
$check('recherches sauvegardées : plus de table de favoris', !$DB->tableExists('glpi_plugin_stats_filters'));
$check('recherches sauvegardées : plus de fichiers de favoris', !is_file("$plugin/ajax/filters.php") && !is_file("$plugin/inc/filter.class.php"));
foreach (PluginStatsSavedsearch::ITEMTYPES as $tab => $itemtype) {
    $check("recherches sauvegardées : onglet $tab", class_exists($itemtype) && str_ends_with($itemtype::getSearchURL(false), '/plugins/stats/front/stats.php?view=' . $tab));
}

echo $failures === 0 ? "\nToutes les règles sont respectées.\n" : "\n$failures règle(s) en échec.\n";
exit($failures === 0 ? 0 : 1);
