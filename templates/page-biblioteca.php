<?php
if (!defined('ABSPATH')) {
    exit;
}

// Cargar solo los recursos del catálogo, sin widgets ni navegación del tema.
$library = vej_biblio_render_shortcode(array());
$allowed = VEJ_Biblio_Access::can_open();
$compact = $allowed && get_option('vej_biblio_layout', 'compact') !== 'classic';
$theme = is_user_logged_in() && is_callable(array('VEJA_Integrated_Appearance', 'theme'))
    ? VEJA_Integrated_Appearance::theme() : '';
// Esta plantilla no ejecuta wp_head ni wp_footer del tema.
$shared_theme = $theme && is_callable(array('VEJA_Integrated_Appearance', 'head'))
    && is_callable(array('VEJA_Integrated_Appearance', 'assets'));
if ($shared_theme) {
    add_filter('vej_appearance_private_page', '__return_true');
}
if ($compact) {
    wp_enqueue_script('vej-biblio-mobile', VEJ_BIBLIO_PLUGIN_URL . 'assets/js/mobile.js', array('vej-biblio-forms'), VEJ_BIBLIO_VERSION, true);
}
?>
<!doctype html>
<html <?php language_attributes(); ?><?php if ($theme) : ?> data-member-theme="<?php echo esc_attr($theme); ?>" data-theme="<?php echo esc_attr($theme); ?>"<?php endif; ?>>
<head>
    <meta charset="<?php echo esc_attr(get_bloginfo('charset')); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Biblioteca VeJ</title>
    <?php if (is_user_logged_in()) {
        if ($shared_theme) {
            VEJA_Integrated_Appearance::head();
            VEJA_Integrated_Appearance::assets();
            wp_enqueue_style('vej-biblio-member-theme', VEJ_BIBLIO_PLUGIN_URL . 'assets/css/member-theme.css', array('vej-appearance'), VEJ_BIBLIO_VERSION);
        }
        if ($allowed) wp_print_styles(array('vej-biblio-styles'));
        do_action('vej_library_head');
        if ($shared_theme) wp_print_styles(array('vej-biblio-member-theme'));
    } ?>
    <style>
        html, body { margin: 0; padding: 0; min-height: 100%; }
        body { font-family: system-ui, sans-serif; }
        .vej-library-notice { color:#202d42; }
        html.vej-appearance-dark .vej-library-notice { color:#f1f5f9; }
        html.vej-appearance-dark .vej-library-notice a { background:#7952a2!important; }
    </style>
</head>
<body class="vej-member-screen">
<?php if (is_user_logged_in()) do_action('vej_library_open'); ?>
<div class="vej-library-shell">
<?php
echo $library;
echo '</div>';
if (is_user_logged_in()) {
    do_action('vej_library_footer');
    if ($shared_theme) wp_print_scripts(array('vej-appearance'));
    if ($allowed) wp_print_scripts(array($compact ? 'vej-biblio-mobile' : 'vej-biblio-forms'));
}
?>
</body>
</html>
