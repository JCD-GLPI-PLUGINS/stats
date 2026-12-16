---
title: Données
parent: Documentation développeur
nav_order: 2
---

# Données

## Tables du plugin

| Objet | Contenu |
|---|---|
| `glpi_plugin_stats_filters` (retirée) | Anciens favoris *Mes filtres* : repris en recherches sauvegardées de GLPI (`glpi_savedsearches`, type `PluginStatsView<onglet>`, privées ; défaut dans `glpi_savedsearches_users`), puis la table est retirée. |
| `glpi_plugin_stats_hotlinetickets` (retirée) | Ancienne **vue** de la liste hotline, partie dans le plugin RP : la mise à jour la retire, avec ses colonnes, ses recherches sauvegardées et le droit `plugin_stats_hotline`. |

## Droits

| Droit | Valeur |
|---|---|
| `plugin_stats_credits`, `plugin_stats_tickets`, `plugin_stats_satisfaction`, `plugin_stats_rp`, `plugin_stats_gestion` | `1` (lecture) ou `0` |

L'ancien droit unique `plugin_stats` est migré à l'installation : un profil qui l'avait reçoit tous les droits par
onglet, puis il est supprimé. Sur une installation neuve, le profil courant reçoit la lecture de tous les onglets.

## Ce que le plugin lit ailleurs

| Onglet | Tables lues |
|---|---|
| Crédits | `glpi_plugin_creditalert_configs` (`consumption_table`, `field_ticket`, `field_used`) ; `glpi_plugin_creditalert_vcredits` (vue : `entities_id`, `client_label`, `quantity_sold`, `quantity_used`, `percentage_used`, `is_active`, `status`, `end_date`) |
| Tickets | `glpi_tickets`, `glpi_tickettasks` ; `glpi_plugin_rt_tickets` (trajets, *RT*) ; `glpi_plugin_credit_tickets` (consommations) |
| Satisfaction | `glpi_plugin_satisfactionclient_answers` (`tickets_id`, `entities_id`, `users_id_requester`, `users_id_technician`, `question_key`, `question_label`, `answer_value`, `answer_text`, `date_answered` ; facultatif : `channel`, `requests_id`), `…_questions` (`question_key`, `question_label`, `question_type`, `scale`, `position`, `is_active`), facultatif `…_requests` (`channel`, `status`, `rating`, dates) |
| Rapports | `glpi_plugin_rp_cridetails` (`id_ticket`, `type` 0, 1 et 3, `date`, `nameclient`, `users_id`, `entities_id`), `glpi_plugin_rp_signtech` (`user_id`, `seing`), `glpi_plugin_rp_configs` (`use_publictask`, `multi_doc`), tâches des tickets |
| Bons de livraison | `glpi_plugin_gestion_surveys` (`tickets_id`, `users_id`, `entities_id`, `doc_date`, `signed`, `bl`, `date_creation`, `users_ext` ; `tech_ext` lue si elle existe, sans message : Gestion la crée à la première signature d'un technicien extérieur) |

Rien n'est écrit chez les autres plugins, et aucun de leurs codes n'est appelé (`PluginStatsSources`). L'index `id_ticket_type` (`id_ticket`, `type`) de
`glpi_plugin_rp_cridetails`, que ce plugin posait pour la liste hotline, est désormais posé par RP lui-même.
