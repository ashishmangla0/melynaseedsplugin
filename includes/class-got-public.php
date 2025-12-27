<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class GOT_Public {

    public function __construct() {
        add_shortcode( 'got_search_form', [ $this, 'render_form' ] );
        add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_scripts' ] );
        add_action( 'wp_ajax_got_save_data', [ $this, 'save_user_data' ] );
        add_action( 'wp_ajax_nopriv_got_save_data', [ $this, 'save_user_data' ] );
    }

    public function enqueue_scripts() {
        wp_enqueue_script(
            'got-public',
            GOT_URL . 'includes/js/got-public.js',
            [ 'jquery' ],
            '1.0',
            true
        );
        wp_localize_script( 'got-public', 'GOT', [
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'got_public_nonce' ),
        ]);
    }

    public function render_form() {
        ob_start(); ?>
        <div id="got-search">
            <input type="text" id="got-search-term" placeholder="Search name">
            <button id="got-search-btn">Search</button>
            <div id="got-results"></div>
            <button id="got-save-btn" style="display:none;">Save Data</button>
        </div>
        <?php
        return ob_get_clean();
    }

    public function save_user_data() {
        check_ajax_referer( 'got_public_nonce', 'nonce' );

        if ( empty( $_POST['data'] ) ) {
            wp_send_json_error( 'No data found' );
        }

        global $wpdb;
        $table = $wpdb->prefix . 'got_submissions';
        $wpdb->insert(
            $table,
            [ 'user_data' => wp_json_encode( $_POST['data'] ) ],
            [ '%s' ]
        );

        wp_send_json_success( 'Saved successfully' );
    }
}
