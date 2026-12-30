<?php
if (!defined('ABSPATH')) { exit; }

final class VEJ_Biblio_Access {
    const LABELS = array('lector'=>'Lector', 'moderador'=>'Moderador', 'admin'=>'Administrador de Biblioteca');

    public static function members_enabled() {
        return get_option('vej_biblio_audience', 'staff') === 'members';
    }

    public static function can_open() {
        if (!is_user_logged_in()) return false;
        $user = wp_get_current_user();
        if (in_array(self::role($user), array('moderador','admin'), true)) return true;
        // Sin configuración o ante un valor desconocido, mantener el acceso de pruebas.
        return (self::members_enabled() || self::trial_enabled($user->ID))
            && self::member($user) && VEJS_Socios::status($user->ID) === 'active';
    }

    private static function trial_key() {
        return '_vej_biblio_trial_' . get_current_blog_id();
    }

    public static function trial_enabled($id) {
        return get_user_meta($id, self::trial_key(), true) === '1';
    }

    public static function set_trial($user, $enabled) {
        if (!current_user_can('manage_options') || !is_bool($enabled) || !self::member($user)
            || VEJS_Socios::status($user->ID) !== 'active' || user_can($user,'manage_options')) return false;
        if ($enabled) {
            if (self::role($user) !== 'lector') return false;
            update_user_meta($user->ID, self::trial_key(), '1');
        } else {
            delete_user_meta($user->ID, self::trial_key());
        }
        return self::trial_enabled($user->ID) === $enabled;
    }

    private static function key() {
        return '_vej_biblio_role_' . get_current_blog_id();
    }

    public static function member($user) {
        if (!$user || !class_exists('VEJS_Socios') || !is_user_member_of_blog($user->ID)) return false;
        return VEJS_Socios::rank($user->ID) !== 'unclassified'
            || trim((string)get_user_meta($user->ID, VEJS_Socios::NUMBER, true)) !== ''
            || in_array('vej_socio', (array)$user->roles, true);
    }

    public static function role($user) {
        if (!$user || !$user->ID) return 'lector';
        if (user_can($user, 'manage_options')) return 'admin';
        if (class_exists('VEJS_Socios') && VEJS_Socios::status($user->ID) !== 'active') return 'lector';
        $stored = get_user_meta($user->ID, self::key(), true);
        if ($stored !== '') {
            return self::member($user) && is_string($stored) && isset(self::LABELS[$stored]) ? $stored : 'lector';
        }
        // Compatibilidad con moderadores anteriores hasta la primera asignación explícita.
        return user_can($user, 'vej_manage_biblio') ? 'moderador' : 'lector';
    }

    public static function assign($user, $role) {
        if (!current_user_can('manage_options') || !self::member($user)
            || VEJS_Socios::status($user->ID) !== 'active' || user_can($user, 'manage_options')
            || !is_string($role) || !isset(self::LABELS[$role])) return false;
        update_user_meta($user->ID, self::key(), $role);
        return get_user_meta($user->ID, self::key(), true) === $role;
    }
}
