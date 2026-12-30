<?php
if (!defined('ABSPATH')) {
    exit;
}

class VEJ_Admin {

    public static function init() {
        add_action('admin_init', function () {
            register_setting('vej_biblio_display', 'vej_biblio_layout', array(
                'type' => 'string',
                'default' => 'compact',
                'sanitize_callback' => function ($value) {
                    return $value === 'classic' ? 'classic' : 'compact';
                },
            ));
        });
        add_action('admin_menu', array(__CLASS__, 'add_admin_menu'));
    }

    public static function add_admin_menu() {
        if (!VEJ_Rest_Api::check_moderator_permission()) return;
        add_menu_page(
            'Biblioteca VeJ',
            'Biblioteca VeJ',
            'read',
            'biblioteca-vej',
            array(__CLASS__, 'render_admin_dashboard'),
            'dashicons-book-alt',
            26
        );
    }

    public static function render_admin_dashboard() {
        if (!VEJ_Rest_Api::check_moderator_permission()) wp_die('Sin permisos.', '', array('response'=>403));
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
            <?php if (current_user_can('manage_options')) :
                $layout = get_option('vej_biblio_layout', 'compact');
                settings_errors();
            ?>
            <form method="post" action="<?php echo esc_url(admin_url('options.php')); ?>" class="card">
                <?php settings_fields('vej_biblio_display'); ?>
                <h2><label for="vej_biblio_layout">Diseño móvil</label></h2>
                <select id="vej_biblio_layout" name="vej_biblio_layout">
                    <option value="compact" <?php selected($layout, 'compact'); ?>>Compacto · Menú Más y filtros plegables</option>
                    <option value="classic" <?php selected($layout, 'classic'); ?>>Clásico · Diseño anterior</option>
                </select>
                <p>Afecta a todos los socios al recargar la Biblioteca. Ambos diseños respetan el tema de cada socio.</p>
                <?php submit_button('Guardar diseño'); ?>
            </form>
            <?php endif; ?>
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
                <p>Al activar el plugin se crea la página <code>/biblioteca/</code> si no existe. Si ya existía, se conserva intacta. Para mostrar el catálogo en esa página o en otra, añade este shortcode si falta.</p>
                <code style="font-size:16px; background:#f1f5f9; padding:8px 14px; border-radius:6px; display:inline-block; margin-bottom:14px;">[biblioteca_vej]</code>
                <p>Los socios que estén conectados podrán pedir libros, devolver lecturas y redactar reseñas con su usuario. Los moderadores pueden gestionar el catálogo. Las bajas requieren administración de Biblioteca.</p>
            </div>
        </div>
        <?php
    }
}

VEJ_Admin::init();