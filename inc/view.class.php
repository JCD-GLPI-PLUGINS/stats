<?php

/**
 * Type d'un onglet de Statistiques pour les recherches sauvegardées de GLPI : chaque onglet a son type, donc sa
 * propre liste dans le panneau « Recherches sauvegardées ». GLPI rouvre une recherche sur getSearchURL() avec les
 * paramètres enregistrés (SavedSearch::load()) : le formulaire de l'onglet, envoyé en GET, se restaure entier.
 */
abstract class PluginStatsView extends CommonGLPI
{
    /** Clé de l'onglet (paramètre « view » de front/stats.php). */
    public const VIEW = '';

    public static function getTypeName($nb = 0)
    {
        return PluginStatsSavedsearch::LABELS[static::VIEW] ?? __('Statistiques', 'stats');
    }

    public static function getIcon()
    {
        return 'fa-solid fa-line-chart';
    }

    public static function getSearchURL($full = true)
    {
        /** @var array $CFG_GLPI */
        global $CFG_GLPI;

        return ($full ? $CFG_GLPI['root_doc'] : '') . '/plugins/stats/front/stats.php?view=' . static::VIEW;
    }

    public static function canView(): bool
    {
        $right = PluginStatsSavedsearch::RIGHTS[static::VIEW] ?? '';
        return $right !== '' && Session::haveRight($right, PluginStatsProfile::RIGHT_READ);
    }
}
