<?php

class PluginStatsInstall
{
    public static function install(): bool
    {
        global $DB;

        // Chargement de tous les fichiers de classes inc/
        foreach (glob(__DIR__ . '/../inc/*.class.php') as $filepath) {
            if (preg_match("/inc.(.+)\\.class.php/", $filepath) !== 0) {
                include_once $filepath;
            }
        }

        // Anciens favoris « Mes filtres » : repris en recherches sauvegardées de GLPI (privées, à leur propriétaire,
        // « par défaut » compris), puis l'ancienne table est retirée. Un favori non repris garde la table.
        PluginStatsSavedsearch::migrateIfNeeded();

        $migration = new Migration(PLUGIN_STATS_VERSION);

        // Droits (migration ancien droit unique → un droit par onglet)
        if (class_exists(PluginStatsProfile::class)) {
            PluginStatsProfile::install($migration);
        }

        // La liste « Rapports hotline à générer » est partie dans le plugin RP (18/11/2026) : ce qu'elle laissait ici
        // (vue SQL, colonnes, recherches sauvegardées, droit de profil) est retiré.
        self::dropHotlineList();

        $migration->executeMigration();

        // Les plugins lus par Statistiques : ce qui manque est dit tout de suite à l'administrateur.
        PluginStatsSources::messageAfterInstall();

        return true;
    }

    /** Ancienne liste « Rapports hotline à générer » (partie dans le plugin RP) : tout ce qu'elle laissait. */
    private static function dropHotlineList(): void
    {
        global $DB;
        try {
            $DB->doQuery('DROP VIEW IF EXISTS `glpi_plugin_stats_hotlinetickets`');
            $DB->delete('glpi_displaypreferences', ['itemtype' => 'PluginStatsHotlineticket']);
            $DB->delete('glpi_savedsearches', ['itemtype' => 'PluginStatsHotlineticket']);
            $DB->delete('glpi_profilerights', ['name' => 'plugin_stats_hotline']);
        } catch (\Throwable $e) {
            Toolbox::logInFile('plugin-stats', 'Retrait de l\'ancienne liste hotline : ' . $e->getMessage() . "\n");
        }
    }

    public static function uninstall(): bool
    {
        global $DB;

        foreach (glob(__DIR__ . '/../inc/*.class.php') as $filepath) {
            if (preg_match("/inc.(.+)\\.class.php/", $filepath) !== 0) {
                include_once $filepath;
            }
        }

        if ($DB->tableExists('glpi_plugin_stats_filters')) {
            $DB->doQuery('DROP TABLE `glpi_plugin_stats_filters`');
        }
        // Recherches sauvegardées des onglets de Statistiques.
        PluginStatsSavedsearch::removeAll();

        $migration = new Migration(PLUGIN_STATS_VERSION);

        if (class_exists(PluginStatsProfile::class)) {
            PluginStatsProfile::removeRights();
        }

        // Ancienne liste « Rapports hotline à générer », partie dans le plugin RP.
        self::dropHotlineList();

        $migration->executeMigration();

        return true;
    }
}
