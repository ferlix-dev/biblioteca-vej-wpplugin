<?php
/**
 * Plugin Name:       Biblioteca VeJ
 * Plugin URI:        https://valoresenjuego.com
 * Description:       Sistema integral de catálogo, ejemplares físicos, propuestas de asamblea, préstamos, reseñas comunitarias e iniciativas para Valores en Juego.
 * Version:           1.2.0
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

define('VEJ_BIBLIO_VERSION', '1.2.0');
define('VEJ_BIBLIO_DB_VERSION', '1.1.0');
define('VEJ_BIBLIO_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('VEJ_BIBLIO_PLUGIN_URL', plugin_dir_url(__FILE__));

require_once VEJ_BIBLIO_PLUGIN_DIR . 'includes/class-vej-activator.php';
require_once VEJ_BIBLIO_PLUGIN_DIR . 'includes/class-vej-deactivator.php';
require_once VEJ_BIBLIO_PLUGIN_DIR . 'includes/class-vej-rest-api.php';
require_once VEJ_BIBLIO_PLUGIN_DIR . 'includes/class-vej-enricher.php';
require_once VEJ_BIBLIO_PLUGIN_DIR . 'includes/class-vej-importer.php';
require_once VEJ_BIBLIO_PLUGIN_DIR . 'includes/class-vej-admin.php';

register_activation_hook(__FILE__, array('VEJ_Activator', 'activate'));
register_deactivation_hook(__FILE__, array('VEJ_Deactivator', 'deactivate'));

add_action('plugins_loaded', array('VEJ_Activator', 'maybe_upgrade'));
add_action('rest_api_init', array('VEJ_Rest_Api', 'register_routes'));

add_action('init', 'vej_biblio_register_cron_jobs');
function vej_biblio_register_cron_jobs() {
    add_action('vej_enrich_book_event', array('VEJ_Enricher', 'handle_enrich_book_event'), 10, 4);
}

add_shortcode('biblioteca_vej', 'vej_biblio_render_shortcode');
function vej_biblio_render_shortcode($atts) {
    if (!is_user_logged_in()) {
        $login_url = wp_login_url(get_permalink());
        return '<div class="vej-login-required" style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:32px 24px; text-align:center; max-width:600px; margin:40px auto; font-family:inherit;">
            <div style="font-size:3rem; margin-bottom:12px;">🔒</div>
            <h3 style="margin:0 0 10px; color:#0f172a; font-size:20px;">Acceso Exclusivo para Socios</h3>
            <p style="color:#475569; font-size:14px; margin:0 0 24px; line-height:1.6;">
                La Biblioteca VeJ es un espacio comunitario exclusivo para los socios de <strong>Valores en Juego</strong>. Inicia sesión con tu cuenta para consultar el catálogo, solicitar préstamos y participar en las propuestas.
            </p>
            <a href="' . esc_url($login_url) . '" style="display:inline-block; background:#0284c7; color:#ffffff; font-weight:700; text-decoration:none; padding:12px 28px; border-radius:8px; font-size:14px;">
                🔑 Iniciar Sesión en Valores en Juego
            </a>
        </div>';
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

    $is_admin = current_user_can('manage_options');
    $is_moderator = current_user_can('vej_manage_biblio') || $is_admin;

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