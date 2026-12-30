<?php
if (!defined('ABSPATH')) exit;
$testing = !VEJ_Biblio_Access::members_enabled();
?>
<section class="vej-library-notice" style="box-sizing:border-box;max-width:38rem;margin:auto;text-align:center;padding:clamp(24px,6vh,64px) 20px 36px;font-family:system-ui,sans-serif">
    <?php if ($testing) : ?>
        <img src="<?php echo esc_url(VEJ_BIBLIO_PLUGIN_URL . 'assets/img/valorin-libros.webp'); ?>"
             alt="Valorín colocando libros en una estantería" style="display:block;width:min(78%,360px);height:auto;max-height:42vh;object-fit:contain;margin:0 auto 24px">
        <h1 style="font-size:clamp(26px,6vw,36px);line-height:1.12;letter-spacing:-.03em;margin:0 auto 14px;text-wrap:balance">Biblioteca en construcción</h1>
        <p style="font-size:17px;line-height:1.55;max-width:32ch;margin:0 auto 24px;text-wrap:balance">Valorín está colocando los libros. ¡Pronto podrás explorar el catálogo!</p>
    <?php else : ?>
        <h1>Biblioteca VeJ</h1>
        <p>Para consultar el catálogo necesitas una cuenta de socio activa.</p>
    <?php endif; ?>
    <?php if (!is_user_logged_in()) : ?>
        <a style="display:inline-block;background:#694392;color:white;padding:13px 22px;border-radius:12px;text-decoration:none;font-weight:650" href="<?php echo esc_url(wp_login_url(get_permalink())); ?>">Iniciar sesión</a>
    <?php elseif (!class_exists('VEJ_Bar_Users') || VEJ_Bar_Users::user_can_view_bar()) : ?>
        <a style="display:inline-block;background:#694392;color:white;padding:13px 22px;border-radius:12px;text-decoration:none;font-weight:650" href="<?php echo esc_url(home_url('/bar/')); ?>">Volver al Bar</a>
    <?php endif; ?>
</section>
