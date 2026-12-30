<?php
/**
 * Desinstalación de Biblioteca VeJ.
 * Se ejecuta solo al pulsar «Borrar» el plugin en WordPress (no al desactivarlo)
 * y elimina de forma definitiva sus tablas, opciones, rol y capacidades.
 */
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

global $wpdb;

$vej_tablas = array(
    'vej_prestamos',
    'vej_resenas',
    'vej_bajas',
    'vej_ejemplares',
    'vej_obras',
    'vej_propuestas',
    'vej_iniciativas',
    'vej_ubicaciones',
);
foreach ($vej_tablas as $vej_tabla) {
    $wpdb->query("DROP TABLE IF EXISTS `{$wpdb->prefix}{$vej_tabla}`");
}

delete_option('vej_biblio_db_version');
delete_option('vej_biblio_layout');
delete_option('vej_biblio_audience');
delete_metadata('user', 0, '_vej_biblio_trial_' . get_current_blog_id(), '', true);
wp_unschedule_hook('vej_enrich_book_event');

remove_role('moderador_vej');
$vej_admin_role = get_role('administrator');
if ($vej_admin_role) {
    $vej_admin_role->remove_cap('vej_manage_biblio');
}