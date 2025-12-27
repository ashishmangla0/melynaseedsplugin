<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class GOT_DB {

    public static function create_tables() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();

        $master = $wpdb->prefix . 'got_master';
        $submissions = $wpdb->prefix . 'got_submissions';

        $sql = "
        CREATE TABLE $master (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(255) NOT NULL,
            description TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) $charset_collate;

        CREATE TABLE $submissions (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            user_data LONGTEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) $charset_collate;
        ";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );
    }
}
