<?php
if (!defined('ABSPATH')) {
    exit;
}

class VEJ_Admin {

    public static function init() {
        add_action('admin_menu', array(__CLASS__, 'add_admin_menu'));
    }

    public static function add_admin_menu() {
        add_menu_page(
            'Biblioteca VeJ',
            'Biblioteca VeJ',
            'vej_manage_biblio',
            'biblioteca-vej',
            array(__CLASS__, 'render_admin_dashboard'),
            'dashicons-book-alt',
            26
        );
    }

    public static function render_admin_dashboard() {
        global $wpdb;

        $t_obras = $wpdb->prefix . 'vej_obras';
        $t_ejemplares = $wpdb->prefix . 'vej_ejemplares';
        $t_propuestas = $wpdb->prefix . 'vej_propuestas';
        $t_prestamos = $wpdb->prefix . 'vej_prestamos';
        $t_resenas = $wpdb->prefix . 'vej_resenas';
        $t_bajas = $wpdb->prefix . 'vej_bajas';
        $t_iniciativas = $wpdb->prefix . 'vej_iniciativas';

        $total_obras = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$t_obras} WHERE estado_catalogo != 'baja'");
        $total_ej = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$t_ejemplares} WHERE estado != 'Baja'");
        $prestados = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$t_ejemplares} WHERE estado = 'Prestado'");
        $total_props = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$t_propuestas} WHERE estado != 'baja' AND estado != 'rechazada'");
        $total_resenas = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$t_resenas} WHERE estado_moderacion = 'aprobada'");
        $total_bajas = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$t_bajas}");
        $total_ini = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$t_iniciativas}");
        ?>
        <div class="wrap">
            <h1>📚 Biblioteca VeJ — Panel de Control y Base de Datos</h1>
            <p>Bienvenido al administrador central de la Biblioteca Comunitaria de <strong>Valores en Juego</strong>.</p>

            <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap:16px; margin:20px 0;">
                <div class="card" style="padding:16px; margin:0; border-left:4px solid #0284c7;">
                    <h3 style="margin:0 0 8px;">📖 Fichas en Catálogo</h3>
                    <p style="font-size:28px; font-weight:700; margin:0; color:#0284c7;"><?php echo esc_html(number_format_i18n($total_obras)); ?></p>
                    <small style="color:#64748b;">Tabla <code><?php echo esc_html($t_obras); ?></code></small>
                </div>
                <div class="card" style="padding:16px; margin:0; border-left:4px solid #10b981;">
                    <h3 style="margin:0 0 8px;">📦 Ejemplares Físicos</h3>
                    <p style="font-size:28px; font-weight:700; margin:0; color:#10b981;"><?php echo esc_html(number_format_i18n($total_ej)); ?> <span style="font-size:14px; font-weight:normal; color:#64748b;">(<?php echo esc_html(number_format_i18n($prestados)); ?> prestados)</span></p>
                    <small style="color:#64748b;">Tabla <code><?php echo esc_html($t_ejemplares); ?></code></small>
                </div>
                <div class="card" style="padding:16px; margin:0; border-left:4px solid #f59e0b;">
                    <h3 style="margin:0 0 8px;">💡 Propuestas Activas</h3>
                    <p style="font-size:28px; font-weight:700; margin:0; color:#f59e0b;"><?php echo esc_html(number_format_i18n($total_props)); ?></p>
                    <small style="color:#64748b;">Tabla <code><?php echo esc_html($t_propuestas); ?></code></small>
                </div>
                <div class="card" style="padding:16px; margin:0; border-left:4px solid #8b5cf6;">
                    <h3 style="margin:0 0 8px;">⭐ Reseñas de Socios</h3>
                    <p style="font-size:28px; font-weight:700; margin:0; color:#8b5cf6;"><?php echo esc_html(number_format_i18n($total_resenas)); ?></p>
                    <small style="color:#64748b;">Tabla <code><?php echo esc_html($t_resenas); ?></code></small>
                </div>
                <div class="card" style="padding:16px; margin:0; border-left:4px solid #ef4444;">
                    <h3 style="margin:0 0 8px;">🗑️ Bajas y Retiradas</h3>
                    <p style="font-size:28px; font-weight:700; margin:0; color:#ef4444;"><?php echo esc_html(number_format_i18n($total_bajas)); ?></p>
                    <small style="color:#64748b;">Tabla <code><?php echo esc_html($t_bajas); ?></code></small>
                </div>
                <div class="card" style="padding:16px; margin:0; border-left:4px solid #06b6d4;">
                    <h3 style="margin:0 0 8px;">🚀 Iniciativas en Roadmap</h3>
                    <p style="font-size:28px; font-weight:700; margin:0; color:#06b6d4;"><?php echo esc_html(number_format_i18n($total_ini)); ?></p>
                    <small style="color:#64748b;">Tabla <code><?php echo esc_html($t_iniciativas); ?></code></small>
                </div>
            </div>

            <div class="card" style="max-width:800px; padding:20px; margin-top:20px;">
                <h2>⚙️ Integración en tu Web</h2>
                <p>Para mostrar la aplicación completa de la Biblioteca en cualquier página o entrada de tu WordPress, simplemente pega el siguiente shortcode:</p>
                <code style="font-size:16px; background:#f1f5f9; padding:8px 14px; border-radius:6px; display:inline-block; margin-bottom:14px;">[biblioteca_vej]</code>
                <p>Los socios que estén conectados podrán pedir libros, devolver lecturas y redactar reseñas con su usuario. Los moderadores y administradores tendrán activos los botones de gestión, bajas y carga masiva automáticamente.</p>
            </div>
        </div>
        <?php
    }
}

VEJ_Admin::init();