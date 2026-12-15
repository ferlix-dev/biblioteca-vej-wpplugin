<?php
if (!defined('ABSPATH')) {
    exit;
}

class VEJ_Deactivator {
    public static function deactivate() {
        wp_unschedule_hook('vej_enrich_book_event');
    }
}