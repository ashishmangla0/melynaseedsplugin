<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class GOT_Admin {

    public function __construct() {
        add_action( 'admin_menu', [ $this, 'add_menu_page' ] );
        add_action( 'admin_post_got_add_entry', [ $this, 'save_entry' ] );
    }

    public function add_menu_page() {
        add_menu_page(
            'GOT Data',
            'GOT',
            'manage_options',
            'got',
            [ $this, 'render_page' ],
            'dashicons-database',
            25
        );
    }

    public function render_page() {
        ?>
        <div class="wrap">
            <h1>Add New GOT Record</h1>

            <form method="POST" action="<?php echo esc_url( admin_url('admin-post.php') ); ?>">
                <?php wp_nonce_field( 'got_add_entry', 'got_nonce' ); ?>
                <input type="hidden" name="action" value="got_add_entry" />

                <table class="form-table">
                    <tr>
                        <th><label for="name">Name</label></th>
                        <td><input type="text" id="name" name="name" class="regular-text" required></td>
                    </tr>
                    <tr>
                        <th><label for="description">Description</label></th>
                        <td><textarea id="description" name="description" rows="4" class="large-text" required></textarea></td>
                    </tr>
                </table>

                <?php submit_button( 'Save Entry' ); ?>
            </form>
        </div>
        <?php
    }

    public function save_entry() {
        if (
            ! current_user_can( 'manage_options' ) ||
            ! isset($_POST['got_nonce']) ||
            ! wp_verify_nonce( $_POST['got_nonce'], 'got_add_entry' )
        ) {
            wp_die( 'Unauthorized action' );
        }

        global $wpdb;
        $table = $wpdb->prefix . 'got_master';

        $wpdb->insert(
            $table,
            [
                'name' => sanitize_text_field( $_POST['name'] ),
                'description' => sanitize_textarea_field( $_POST['description'] ),
            ],
            [ '%s', '%s' ]
        );

        wp_redirect( admin_url( 'admin.php?page=got&msg=added' ) );
        exit;
    }
}
