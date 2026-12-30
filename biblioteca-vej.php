<?php
/**
 * Plugin Name:       Valores en Juego - Biblioteca
 * Plugin URI:        https://valoresenjuego.com
 * Description:       Sistema integral de catálogo, ejemplares físicos, propuestas de asamblea, préstamos, reseñas comunitarias e iniciativas para Valores en Juego.
 * Version:           1.10.3
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Valores en Juego
 * Author URI:        https://valoresenjuego.com
 * License:           GPL v2 or later
 * Text Domain:       biblioteca-vej
 * Domain Path:       /languages
 */

if (!defined('ABSPATH')) {
    exit;
}

define('VEJ_BIBLIO_VERSION', '1.10.3');
define('VEJ_BIBLIO_DB_VERSION', '1.2.0');
define('VEJ_BIBLIO_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('VEJ_BIBLIO_PLUGIN_URL', plugin_dir_url(__FILE__));

require_once VEJ_BIBLIO_PLUGIN_DIR . 'includes/class-vej-biblio-access.php';
require_once VEJ_BIBLIO_PLUGIN_DIR . 'includes/class-vej-activator.php';
require_once VEJ_BIBLIO_PLUGIN_DIR . 'includes/class-vej-deactivator.php';
require_once VEJ_BIBLIO_PLUGIN_DIR . 'includes/class-vej-rest-api.php';
require_once VEJ_BIBLIO_PLUGIN_DIR . 'includes/class-vej-enricher.php';
require_once VEJ_BIBLIO_PLUGIN_DIR . 'includes/class-vej-importer.php';
require_once VEJ_BIBLIO_PLUGIN_DIR . 'includes/class-vej-admin.php';

register_activation_hook(__FILE__, array('VEJ_Activator', 'activate'));
register_activation_hook(__FILE__, array('VEJ_Activator', 'ensure_library_page'));
register_deactivation_hook(__FILE__, array('VEJ_Deactivator', 'deactivate'));

add_action('plugins_loaded', array('VEJ_Activator', 'maybe_upgrade'));
add_action('rest_api_init', array('VEJ_Rest_Api', 'register_routes'));

add_action('init', 'vej_biblio_register_cron_jobs');
function vej_biblio_register_cron_jobs() {
    add_action('vej_enrich_book_event', array('VEJ_Enricher', 'handle_enrich_book_event'), 10, 6);
}

add_shortcode('biblioteca_vej', 'vej_biblio_render_shortcode');
function vej_biblio_render_shortcode($atts) {
    if (!VEJ_Biblio_Access::can_open()) {
        ob_start();
        include VEJ_BIBLIO_PLUGIN_DIR . 'templates/coming-soon.php';
        return ob_get_clean();
    }

    vej_biblio_enqueue_frontend_assets();
    ob_start();
    include VEJ_BIBLIO_PLUGIN_DIR . 'templates/shortcode-biblioteca.php';
    return ob_get_clean();
}

function vej_biblio_enqueue_frontend_assets() {
    wp_enqueue_style(
        'vej-biblio-styles',
        VEJ_BIBLIO_PLUGIN_URL . 'assets/css/biblioteca.css',
        array(),
        VEJ_BIBLIO_VERSION
    );

    wp_enqueue_script(
        'vej-xlsx',
        VEJ_BIBLIO_PLUGIN_URL . 'assets/js/vendor/xlsx.full.min.js',
        array(),
        '0.20.3',
        true
    );

    wp_enqueue_script(
        'vej-biblio-app',
        VEJ_BIBLIO_PLUGIN_URL . 'assets/js/biblioteca.js',
        array('vej-xlsx'),
        VEJ_BIBLIO_VERSION,
        true
    );

    wp_enqueue_script(
        'vej-biblio-forms',
        VEJ_BIBLIO_PLUGIN_URL . 'assets/js/vej-forms.js',
        array('vej-biblio-app'),
        VEJ_BIBLIO_VERSION,
        true
    );

    $current_user = wp_get_current_user();
    $is_logged = is_user_logged_in();
    $user_id = $is_logged ? $current_user->ID : 0;
    $alias = $is_logged ? ($current_user->display_name ?: $current_user->user_login) : 'Invitado';

    $is_admin = VEJ_Rest_Api::check_admin_permission();
    $is_moderator = $is_admin || VEJ_Rest_Api::check_moderator_permission();

    $role_name = 'socio';
    if ($is_admin) {
        $role_name = 'admin';
    } elseif ($is_moderator) {
        $role_name = 'moderador';
    } elseif ($is_logged) {
        $role_name = 'socio';
    }

    wp_localize_script('vej-biblio-app', 'VEJ_CONFIG', array(
        'apiUrl'      => esc_url_raw(rest_url('biblioteca-vej/v1')),
        'nonce'       => wp_create_nonce('wp_rest'),
        'isLoggedIn'  => $is_logged,
        'userId'      => $user_id,
        'userAlias'   => $alias,
        'userRole'    => $role_name,
        'isModerator' => $is_moderator,
        'isAdmin'     => $is_admin,
    ));
}

add_filter('template_include', 'vej_biblio_page_template', 99);
function vej_biblio_page_template($template) {
    if (!is_page() || is_preview() || is_embed() || is_feed()) {
        return $template;
    }

    $page = get_queried_object();
    if (!$page || $page->post_name !== 'biblioteca' || (int) $page->post_parent !== 0
        || post_password_required($page) || !has_shortcode($page->post_content, 'biblioteca_vej')) {
        return $template;
    }

    show_admin_bar(false);
    nocache_headers();
    return VEJ_BIBLIO_PLUGIN_DIR . 'templates/page-biblioteca.php';
}
