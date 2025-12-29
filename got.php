<?php
/**
 * Plugin Name: Custom Data Search - Step 1
 * Description: Creates database tables for lot number search system
 * Version: 1.0
 */

// Prevent direct access
if (!defined("ABSPATH")) {
    exit();
}


add_action('acf/init', 'register_got_disclaimer_acf_fields');
function register_got_disclaimer_acf_fields() {

    if (!function_exists('acf_add_local_field_group')) {
        return;
    }

acf_add_local_field_group([
    'key'   => 'group_got_disclaimer',
    'title' => 'GOT Disclaimer',
    'fields' => [
        [
            'key'   => 'field_disclaimer_title',
            'label' => 'Disclaimer Title',
            'name'  => 'disclaimer_title',
            'type'  => 'text',
            'default_value' => 'Disclaimer:',
        ],
        [
            'key'   => 'field_disclaimer_search_title',
            'label' => 'Search Title',
            'name'  => 'disclaimer_search_title',
            'type'  => 'text',
            'instructions' => 'Title used for search section or search results',
            'placeholder'  => 'Enter search title',
        ],
        [
            'key'   => 'field_disclaimer_points',
            'label' => 'Disclaimer Points',
            'name'  => 'disclaimer_points',
            'type'  => 'repeater',
            'button_label' => 'Add Point',
            'sub_fields' => [
                [
                    'key'   => 'field_disclaimer_point_text',
                    'label' => 'Point',
                    'name'  => 'point_text',
                    'type'  => 'textarea',
                    'rows'  => 1,
                ],
            ],
        ],
    ],
    'location' => [
        [
            [
                'param'    => 'options_page',
                'operator' => '==',
                'value'    => 'global-settings',
            ],
        ],
    ],
]);

}


/**
 * Retrieve search logs with simple pagination.
 *
 * @param int $paged Page number (1-based)
 * @param int $per_page Items per page
 * @return array Array with 'results' => array of rows, 'total' => total count
 */
function get_search_logs($paged = 1, $per_page = 10) {
    global $wpdb;
    $table = $wpdb->prefix . 'search_logs';

    $offset = ($paged - 1) * $per_page;

    // Get total entries
    $total = $wpdb->get_var("SELECT COUNT(*) FROM $table");

    // Get paginated results
    $results = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT * FROM $table ORDER BY created_at DESC LIMIT %d, %d",
            $offset,
            $per_page
        )
    );

    return [
        "results" => $results,
        "total" => $total
    ];
}


/**
 * Admin page callback: display search logs.
 */
function search_logs_admin_page() {
    if (!current_user_can("manage_options")) {
        wp_die("Insufficient permissions");
    }

    $paged = isset($_GET["paged"]) ? max(1, intval($_GET["paged"])) : 1;
    $per_page = 20;

    $data = get_search_logs($paged, $per_page);
    $results = $data["results"];
    $total = $data["total"];
    $total_pages = $per_page > 0 ? ceil($total / $per_page) : 1;
    ?>
    <div class="wrap">
        <h1>Search Logs</h1>
        <p>Total entries: <?php echo esc_html($total); ?></p>

        <?php if ($results && count($results) > 0): ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Lot Number</th>
                        <th>Phone Number</th>
                        <th>Full Address</th>
                         <th>View on Map</th>
                        <th>Created At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($results as $row): ?>
                   <tr id="row-<?php echo esc_attr($row->id); ?>">
                        <td><?php echo esc_html($row->id); ?></td>
                        <td><?php echo esc_html($row->lotnumber); ?></td>
                        <td><?php echo esc_html($row->phone_number); ?></td>
                        <td>
                            <?php $clean = trim(stripslashes($row->full_address), '"');
echo $clean;
?>
                        </td>
                        <td>

                          <?php
$address = $row->full_address ?? '';

if (!empty($address)) {
    $map_url = 'https://www.google.com/maps/search/?api=1&query=' . urlencode($address);
    echo '<a href="' . $map_url . '" target="_blank">View on map</a>';
}
?>
                            
                        </td>
                        <td><?php echo esc_html($row->created_at); ?></td>
                       <td>
    <?php $delete_nonce = wp_create_nonce('delete_search_log_nonce'); ?>
    <button class="button button-small delete-btn delete-search-log" 
        data-id="<?php echo esc_attr($row->id); ?>" 
        data-lot="<?php echo esc_attr($row->lotnumber); ?>" 
        data-nonce="<?php echo esc_attr($delete_nonce); ?>">
        Delete
    </button>
</td>
                       
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

            <div style="margin-top:12px;">
                <?php
                $base_url = remove_query_arg("paged");
                if ($total_pages > 1):
                    echo '<span style="margin-right:10px;">Page:</span>';
                    for ($p = 1; $p <= $total_pages; $p++) {
                        $link = esc_url(add_query_arg("paged", $p, $base_url));
                        if ($p == $paged) {
                            echo '<strong style="margin-right:6px;">' . $p . "</strong>";
                        } else {
                            echo '<a href="' . $link . '" style="margin-right:6px;">' . $p . "</a>";
                        }
                    }
                endif;
                ?>
            </div>
        <?php else: ?>
            <p>No search log entries found.</p>
        <?php endif; ?>
    </div>

<script type="text/javascript">
jQuery(document).ready(function($) {

    $(document).on('click', '.delete-search-log', function() {
        var recordId = $(this).data('id');
        var lotNumber = $(this).data('lot');
        var nonce = $(this).data('nonce');

        if (confirm('Are you sure you want to delete record ' + recordId + ' (Lot ' + lotNumber + ')?')) {
            deleteRecord(recordId, lotNumber, nonce);
        }
    });

    function deleteRecord(recordId, lotNumber, nonce) {
        $.post(ajaxurl, {
            action: 'delete_search_log',
            record_id: recordId,
            nonce: nonce
        }, function(response) {
            if (response.success) {
                // showMessage('success', response.data.message);

                // Remove the row
                $('#row-' + recordId).fadeOut(300, function() {
                    $(this).remove();

                    // If no rows left, refresh table
                    // if ($('#data-table-container tbody tr').length === 0) {
                    //     refreshDataTable();
                    // }
                });
            } else {
                // showMessage('error', response.data.message);
            }
        });
    }

});
</script>

    <?php
}


// Create tables when plugin is activated
register_activation_hook(__FILE__, "create_custom_tables");

function create_custom_tables(){
    global $wpdb;

    // Load WordPress upgrade functions
    if (!function_exists("dbDelta")) {
        require_once ABSPATH . "wp-admin/includes/upgrade.php";
    }

    $charset_collate = $wpdb->get_charset_collate();

    // Table 1: Custom data table
    $table1_name = $wpdb->prefix . "custom_data";

$sql1 = "CREATE TABLE $table1_name (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        lotnumber varchar(50) NOT NULL,
        crop_name varchar(100) NOT NULL,
        variety_name varchar(100) NOT NULL,
        date_of_testing varchar(50) NOT NULL,
        genetic_purity decimal(5,2) NOT NULL,
        germination decimal(5,2) NOT NULL,
        packing_size varchar(50),
        seed_count varchar(11),
        created_at varchar(50) DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY lotnumber (lotnumber)
    ) $charset_collate;";

    // Table 2: Enhanced search logs table with location and phone
    $table2_name = $wpdb->prefix . "search_logs";

    
    $sql2 = "CREATE TABLE {$wpdb->prefix}search_logs (
    id mediumint(9) NOT NULL AUTO_INCREMENT,
    lotnumber varchar(50) NOT NULL,
    phone_number varchar(20) DEFAULT '',
    full_address varchar(255) DEFAULT '',
    map_address varchar(255) DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) $charset_collate;";

    // Create tables
    dbDelta($sql1);
    dbDelta($sql2);
}
// Data operation functions
function insert_custom_data($lotnumber, $crop_name, $variety_name, $date_of_testing, $genetic_purity, $germination, $packing_size, $seed_count) {
    global $wpdb;

    $table_name = $wpdb->prefix . "custom_data";

    $result = $wpdb->insert(
        $table_name,
        [
            "lotnumber" => sanitize_text_field($lotnumber),
            "crop_name" => sanitize_text_field($crop_name),
            "variety_name" => sanitize_text_field($variety_name),
            "date_of_testing" => sanitize_text_field($date_of_testing),
            "genetic_purity" => floatval($genetic_purity),
            "germination" => floatval($germination),
            "packing_size" => sanitize_text_field($packing_size),
            "seed_count" => intval($seed_count),
        ],
        ["%s", "%s", "%s", "%s", "%f", "%f", "%s", "%d"]
    );

    return $result ? $wpdb->insert_id : false;
}


function get_custom_data($id = null, $lotnumber = null, $paged = 1, $per_page = 30) {
    global $wpdb;

    $table_name = $wpdb->prefix . "custom_data";

    if ($id) {
        // Get single record by ID
        return $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", $id)
        );
    } elseif ($lotnumber) {
        // Get single record by lot number
        return $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM $table_name WHERE lotnumber = %s", $lotnumber)
        );
    } else {
        // Get paginated records
        $offset = ($paged - 1) * $per_page;

        // Total records
        $total = $wpdb->get_var("SELECT COUNT(*) FROM $table_name");

        // Paginated results
        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM $table_name ORDER BY id DESC LIMIT %d, %d",
                $offset,
                $per_page
            )
        );

        return [
            'results' => $results,
            'total' => $total
        ];
    }
}



function search_custom_data($search_term)
{
    global $wpdb;

    $table_name = $wpdb->prefix . "custom_data";

    // If search term is numeric, also search in numeric fields
    if (is_numeric($search_term)) {
        $search_term_like = "%" . $wpdb->esc_like($search_term) . "%";
        
        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM $table_name 
                 WHERE lotnumber LIKE %s 
                    OR crop_name LIKE %s 
                    OR variety_name LIKE %s 
                    OR packing_size LIKE %s 
                    OR genetic_purity = %f 
                    OR germination = %f 
                    OR seed_count = %d 
                 ORDER BY created_at DESC",
                $search_term_like,
                $search_term_like,
                $search_term_like,
                $search_term_like,
                floatval($search_term),
                floatval($search_term),
                intval($search_term)
            )
        );
    } else {
        // For text searches only
        $search_term_like = "%" . $wpdb->esc_like($search_term) . "%";
        
        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM $table_name 
                 WHERE lotnumber LIKE %s 
                    OR crop_name LIKE %s 
                    OR variety_name LIKE %s 
                    OR packing_size LIKE %s 
                 ORDER BY created_at DESC",
                $search_term_like,
                $search_term_like,
                $search_term_like,
                $search_term_like
            )
        );
    }
}


function get_data_by_lotnumber($lotnumber)
{
    global $wpdb;

    $table_name = $wpdb->prefix . "custom_data";

    return $wpdb->get_row(
        $wpdb->prepare(
            "SELECT * FROM $table_name WHERE lotnumber = %s",
            $lotnumber
        )
    );
}

function update_custom_data($id, $crop_name, $variety_name, $date_of_testing, $genetic_purity, $germination, $packing_size, $seed_count) {
    global $wpdb;

    $table_name = $wpdb->prefix . "custom_data";

    $result = $wpdb->update(
        $table_name,
        [
            "crop_name" => sanitize_text_field($crop_name),
            "variety_name" => sanitize_text_field($variety_name),
            "date_of_testing" => sanitize_text_field($date_of_testing),
            "genetic_purity" => floatval($genetic_purity),
            "germination" => floatval($germination),
            "packing_size" => sanitize_text_field($packing_size),
            "seed_count" => intval($seed_count),
        ],
        ["id" => $id],
        ["%s", "%s", "%s", "%f", "%f", "%s", "%d"],
        ["%d"]
    );

    return $result !== false;
}


function delete_custom_data($id) {
    global $wpdb;

    $table_name = $wpdb->prefix . "custom_data";

    $result = $wpdb->delete(
        $table_name,
        ["id" => $id],
        ["%d"]
    );

    return $result !== false;
}
function lot_number_exists($lotnumber)
{
    global $wpdb;

    $table_name = $wpdb->prefix . "custom_data";

    $count = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT COUNT(*) FROM $table_name WHERE lotnumber = %s",
            $lotnumber
        )
    );

    return $count > 0;
}

// Admin menu
add_action("admin_menu", "my_custom_data_admin_menu");

function my_custom_data_admin_menu()
{
    add_menu_page(
        "GOT Data",
        "GOT Data",
        "manage_options",
        "custom-data",
        "custom_data_admin_page",
        "dashicons-database",
        30
    );
    // Submenu: Search Logs (display entries from the search_logs table)
    add_submenu_page(
        "custom-data",
        "Search Logs",
        "Search Logs",
        "manage_options",
        "custom-data-search-logs",
        "search_logs_admin_page"
    );
}

function custom_data_admin_page(){
    ?>
    <div class="wrap">
        <h1>Seed Testing Data Management</h1>
        
        <h2>Add New Seed Testing Data</h2>
        <div id="message-area"></div>
        <form id="custom-data-form" method="post">
            <?php wp_nonce_field('add_custom_data', 'custom_data_nonce'); ?>
            <table class="form-table">
                <tr>
                    <th><label for="lotnumber">Lot Number</label></th>
                    <td><input type="text" name="lotnumber" id="lotnumber" class="regular-text" required></td>
                </tr>
                <tr>
                    <th><label for="crop_name">Crop Name</label></th>
                    <td><input type="text" name="crop_name" id="crop_name" class="regular-text" required></td>
                </tr>
                <tr>
                    <th><label for="variety_name">Variety Name</label></th>
                    <td><input type="text" name="variety_name" id="variety_name" class="regular-text" required></td>
                </tr>
                <tr>
                    <th><label for="date_of_testing">Date of Testing</label></th>
                    <td><input type="date" name="date_of_testing" id="date_of_testing" class="regular-text" required></td>
                </tr>
                <tr>
                    <th><label for="genetic_purity">Genetic Purity (%)</label></th>
                    <td><input type="number" name="genetic_purity" id="genetic_purity" class="small-text" step="0.01" min="0" max="100" required></td>
                </tr>
                <tr>
                    <th><label for="germination">Germination (%)</label></th>
                    <td><input type="number" name="germination" id="germination" class="small-text" step="0.01" min="0" max="100" required></td>
                </tr>
                <tr>
                    <th><label for="packing_size">Packing Size</label></th>
                    <td><input type="text" name="packing_size" id="packing_size" class="regular-text"></td>
                </tr>
                <tr>
                    <th><label for="seed_count">Seed Count</label></th>
                    <td><input type="number" name="seed_count" id="seed_count" class="small-text" min="0"></td>
                </tr>
            </table>
            <input type="submit" name="submit_data" class="button button-primary" value="Save Seed Data">
            <span id="loading-spinner" style="display:none;">Saving...</span>
        </form>
        
        <hr>
        
        <h2>Stored Seed Testing Data</h2>
        <div id="data-table-container">
            <?php display_data_table(); ?>
        </div>
    </div>
    
    <script type="text/javascript">
    jQuery(document).ready(function($) {
        // Save data form submission
        $('#custom-data-form').on('submit', function(e) {
            e.preventDefault();
            
            var formData = {
                'action': 'save_custom_data',
                'lotnumber': $('#lotnumber').val(),
                'crop_name': $('#crop_name').val(),
                'variety_name': $('#variety_name').val(),
                'date_of_testing': $('#date_of_testing').val(),
                'genetic_purity': $('#genetic_purity').val(),
                'germination': $('#germination').val(),
                'packing_size': $('#packing_size').val(),
                'seed_count': $('#seed_count').val(),
                'nonce': '<?php echo wp_create_nonce('save_custom_data_ajax'); ?>'
            };
            
            $('#loading-spinner').show();
            
            $.post(ajaxurl, formData, function(response) {
                $('#loading-spinner').hide();
                
                if (response.success) {
                    showMessage('success', response.data.message);
                    $('#custom-data-form')[0].reset();
                    refreshDataTable();
                } else {
                    showMessage('error', response.data.message);
                }
            });
        });
        
        // Delete button click handler
        $(document).on('click', '.delete-btn', function() {
            var recordId = $(this).data('id');
            var lotNumber = $(this).data('lot');
            
            if (confirm('Are you sure you want to delete lot number: ' + lotNumber + '?')) {
                deleteRecord(recordId);
            }
        });
        
        function deleteRecord(recordId) {
            $.post(ajaxurl, {
                'action': 'delete_custom_data',
                'record_id': recordId,
                'nonce': '<?php echo wp_create_nonce('delete_custom_data_ajax'); ?>'
            }, function(response) {
                if (response.success) {
                    showMessage('success', response.data.message);
                    // Remove the row from table
                    $('#row-' + recordId).fadeOut(300, function() {
                        $(this).remove();
                        // If no rows left, refresh entire table
                        // if ($('#data-table-container tbody tr').length === 0) {
                        //     refreshDataTable();
                        // }
                    });
                } else {
                    showMessage('error', response.data.message);
                }
            });
        }
        
        function refreshDataTable() {
            $.post(ajaxurl, {
                'action': 'refresh_data_table',
                'nonce': '<?php echo wp_create_nonce('refresh_data_table_ajax'); ?>'
            }, function(response) {
                if (response.success) {
                    $('#data-table-container').html(response.data.html);
                }
            });
        }
        
        function showMessage(type, message) {
            var cssClass = type === 'success' ? 'alert-success' : 'notice-error';
            $('#message-area').html('<div class="notice ' + cssClass + '"><p>' + message + '</p></div>');
            
            // Auto-hide messages after 3 seconds
            setTimeout(function() {
                $('#message-area').empty();
            }, 3000);
        }
        
        // Set today's date as default for date field
        $('#date_of_testing').val(new Date().toISOString().split('T')[0]);
    });
    </script>
    <?php
}


function display_data_table() {
    // Pagination setup
    $paged = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
    $per_page = 30; // records per page

    $data = get_custom_data(null, null, $paged, $per_page);
    $all_data = $data['results'];
    $total = $data['total'];
    $total_pages = $per_page > 0 ? ceil($total / $per_page) : 1;

    if ($all_data) {
        echo '<table class="wp-list-table widefat fixed striped">';
        echo '<thead><tr>
                <th>ID</th>
                <th>Lot Number</th>
                <th>Crop Name</th>
                <th>Variety Name</th>
                <th>Date of Testing</th>
                <th>Genetic Purity (%)</th>
                <th>Germination (%)</th>
                <th>Packing Size</th>
                <th>Seed Count</th>
                <th>Created At</th>
                <th>Actions</th>
            </tr></thead>';
        echo '<tbody>';
        foreach ($all_data as $data) {
            echo '<tr id="row-' . esc_attr($data->id) . '">';
            echo '<td>' . esc_html($data->id) . '</td>';
            echo '<td><strong>' . esc_html($data->lotnumber) . '</strong></td>';
            echo '<td>' . esc_html($data->crop_name) . '</td>';
            echo '<td>' . esc_html($data->variety_name) . '</td>';
            echo '<td>' . esc_html($data->date_of_testing) . '</td>';
            echo '<td>' . esc_html($data->genetic_purity) . ' %</td>';
            echo '<td>' . esc_html($data->germination) . ' %</td>';
            echo '<td>' . esc_html($data->packing_size) . '</td>';
            echo '<td>' . esc_html($data->seed_count) . '</td>';
            echo '<td>' . esc_html($data->created_at) . '</td>';
            echo '<td>';
            // Edit button
            echo '<button class="button button-small edit-btn" 
                    data-id="' . esc_attr($data->id) . '"
                    data-lotnumber="' . esc_attr($data->lotnumber) . '"
                    data-crop_name="' . esc_attr($data->crop_name) . '"
                    data-variety_name="' . esc_attr($data->variety_name) . '"
                    data-date_of_testing="' . esc_attr($data->date_of_testing) . '"
                    data-genetic_purity="' . esc_attr($data->genetic_purity) . '"
                    data-germination="' . esc_attr($data->germination) . '"
                    data-packing_size="' . esc_attr($data->packing_size) . '"
                    data-seed_count="' . esc_attr($data->seed_count) . '">Edit</button>';

            // Delete button
            echo '<button class="button button-small delete-btn" 
                    data-id="' . esc_attr($data->id) . '" 
                    data-lot="' . esc_attr($data->lotnumber) . '">Delete</button>';

            echo '</td>';
            echo '</tr>';
        }
        echo '</tbody></table>'; ?>
        <div id="edit-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999;">
            <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 20px; border-radius: 5px; width: 600px; max-height: 90vh; overflow-y: auto;">
                <h3>Edit Seed Testing Data</h3>
                <form id="edit-form" method="post">
                    <?php echo wp_nonce_field('edit_custom_data', 'edit_nonce', true, false); ?>
                    <input type="hidden" name="action" value="edit_custom_data">
                    <input type="hidden" id="edit-id" name="id" value="">
                    
                    <table class="form-table">
                        <tr>
                            <th><label for="edit-lotnumber">Lot Number</label></th>
                            <td>
                                <input type="text" id="edit-lotnumber" name="lotnumber" class="regular-text" readonly>
                                <p class="description">Lot Number cannot be changed</p>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="edit-crop_name">Crop Name</label></th>
                            <td><input type="text" id="edit-crop_name" name="crop_name" class="regular-text" required></td>
                        </tr>
                        <tr>
                            <th><label for="edit-variety_name">Variety Name</label></th>
                            <td><input type="text" id="edit-variety_name" name="variety_name" class="regular-text" required></td>
                        </tr>
                        <tr>
                            <th><label for="edit-date_of_testing">Date of Testing</label></th>
                            <td><input type="date" id="edit-date_of_testing" name="date_of_testing" class="regular-text" required></td>
                        </tr>
                        <tr>
                            <th><label for="edit-genetic_purity">Genetic Purity (%)</label></th>
                            <td><input type="number" id="edit-genetic_purity" name="genetic_purity" class="small-text" step="0.01" min="0" max="100" required></td>
                        </tr>
                        <tr>
                            <th><label for="edit-germination">Germination (%)</label></th>
                            <td><input type="number" id="edit-germination" name="germination" class="small-text" step="0.01" min="0" max="100" required></td>
                        </tr>
                        <tr>
                            <th><label for="edit-packing_size">Packing Size</label></th>
                            <td><input type="text" id="edit-packing_size" name="packing_size" class="regular-text"></td>
                        </tr>
                        <tr>
                            <th><label for="edit-seed_count">Seed Count</label></th>
                            <td><input type="number" id="edit-seed_count" name="seed_count" class="small-text" min="0"></td>
                        </tr>
                    </table>
                    
                    <p style="margin-top: 20px;">
                        <button type="submit" class="button button-primary">Update Data</button>
                        <button type="button" class="button" onclick="closeEditModal()">Cancel</button>
                    </p>
                </form>
            </div>
        </div>

        
        
        <script>
        jQuery(document).ready(function($) {
            // Open edit modal
            $(".edit-btn").on("click", function() {
                var id = $(this).data("id");
                var lotnumber = $(this).data("lotnumber");
                var crop_name = $(this).data("crop_name");
                var variety_name = $(this).data("variety_name");
                var date_of_testing = $(this).data("date_of_testing");
                var genetic_purity = $(this).data("genetic_purity");
                var germination = $(this).data("germination");
                var packing_size = $(this).data("packing_size");
                var seed_count = $(this).data("seed_count");
                
                $("#edit-id").val(id);
                $("#edit-lotnumber").val(lotnumber);
                $("#edit-crop_name").val(crop_name);
                $("#edit-variety_name").val(variety_name);
                $("#edit-date_of_testing").val(date_of_testing);
                $("#edit-genetic_purity").val(genetic_purity);
                $("#edit-germination").val(germination);
                $("#edit-packing_size").val(packing_size);
                $("#edit-seed_count").val(seed_count);
                
                $("#edit-modal").show();
            });
            
            // Handle form submission via AJAX
            $("#edit-form").on("submit", function(e) {
                e.preventDefault();
                
                var formData = $(this).serialize();
                
                $.ajax({
                    type: "POST",
                    url: "' . admin_url('admin-ajax.php') . '",
                    data: formData,
                    success: function(response) {
                        if (response.success) {
                            alert("Seed testing data updated successfully!");
                            location.reload();
                        } else {
                            alert("Error: " + response.data);
                        }
                    },
                    error: function() {
                        alert("Error updating data.");
                    }
                });
            });
        });
        
        function closeEditModal() {
            document.getElementById("edit-modal").style.display = "none";
        }
        
        // Close modal when clicking outside
        document.getElementById("edit-modal").addEventListener("click", function(e) {
            if (e.target.id === "edit-modal") {
                closeEditModal();
            }
        });
        </script>
        <?php if ($total_pages > 1) {
            $base_url = remove_query_arg('paged');
            echo '<div style="margin-top:12px;">';
            echo '<span style="margin-right:10px;">Page:</span>';
            for ($p = 1; $p <= $total_pages; $p++) {
                $link = esc_url(add_query_arg('paged', $p, $base_url));
                if ($p == $paged) {
                    echo '<strong style="margin-right:6px;">' . $p . '</strong>';
                } else {
                    echo '<a href="' . $link . '" style="margin-right:6px;">' . $p . '</a>';
                }
            }
            echo '</div>';
        }

        // Your existing Edit Modal and JS code here...
    } else {
        echo '<p>No seed testing data found.</p>';
    }
}




// AJAX handler for editing data
add_action("wp_ajax_edit_custom_data", "handle_edit_custom_data");

function handle_edit_custom_data(){
    // Verify nonce
    if (!wp_verify_nonce($_POST["edit_nonce"], "edit_custom_data")) {
        wp_die("Security check failed");
    }

    // Check permissions
    if (!current_user_can("manage_options")) {
        wp_die("Insufficient permissions");
    }

    global $wpdb;
    $data_table = $wpdb->prefix . "custom_data";

   $id              = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $crop_name       = isset($_POST['crop_name']) ? sanitize_text_field($_POST['crop_name']) : '';
    $variety_name    = isset($_POST['variety_name']) ? sanitize_text_field($_POST['variety_name']) : '';
    $date_of_testing = isset($_POST['date_of_testing']) ? sanitize_text_field($_POST['date_of_testing']) : '';
    $genetic_purity  = isset($_POST['genetic_purity']) ? floatval($_POST['genetic_purity']) : 0;
    $germination     = isset($_POST['germination']) ? floatval($_POST['germination']) : 0;
    $packing_size    = isset($_POST['packing_size']) ? sanitize_text_field($_POST['packing_size']) : '';
    $seed_count      = isset($_POST['seed_count']) ? sanitize_text_field($_POST['seed_count']) : '';

    $result = $wpdb->update(
        $data_table,
        [
            'crop_name'       => $crop_name,
            'variety_name'    => $variety_name,
            'date_of_testing' => $date_of_testing,
            'genetic_purity'  => $genetic_purity,
            'germination'     => $germination,
            'packing_size'    => $packing_size,
            'seed_count'      => $seed_count,
        ],
        ['id' => $id],
        ['%s', '%s', '%s', '%f', '%f', '%s', '%s'],
        ['%d']
    );

    if ($result !== false) {
        wp_send_json_success("Data updated successfully");
    } else {
        wp_send_json_error("Failed to update data");
    }
}

// Register AJAX handlers
add_action("wp_ajax_save_custom_data", "handle_save_custom_data_ajax");
add_action("wp_ajax_refresh_data_table", "handle_refresh_data_table_ajax");
add_action("wp_ajax_delete_custom_data", "handle_delete_custom_data_ajax");
add_action("wp_ajax_search_custom_data", "handle_search_custom_data_ajax");
add_action(
    "wp_ajax_nopriv_search_custom_data",
    "handle_search_custom_data_ajax"
); // For non-logged in users

function handle_save_custom_data_ajax(){
 // Verify nonce
    if (!wp_verify_nonce($_POST['nonce'], 'save_custom_data_ajax')) {
        wp_die('Security check failed');
    }

    // Validate required fields
    $required_fields = ['lotnumber', 'crop_name', 'variety_name', 'date_of_testing', 'genetic_purity', 'germination'];
    
    foreach ($required_fields as $field) {
        if (empty($_POST[$field])) {
            wp_send_json_error(['message' => 'All fields are required.']);
        }
    }

    // Sanitize and validate data
    $lotnumber = sanitize_text_field($_POST['lotnumber']);
    $crop_name = sanitize_text_field($_POST['crop_name']);
    $variety_name = sanitize_text_field($_POST['variety_name']);
    $date_of_testing = sanitize_text_field($_POST['date_of_testing']);
    $genetic_purity = floatval($_POST['genetic_purity']);
    $germination = floatval($_POST['germination']);
    $packing_size = sanitize_text_field($_POST['packing_size']);
    $seed_count = intval($_POST['seed_count']);

    // Validate numeric ranges
    if ($genetic_purity < 0 || $genetic_purity > 100) {
        wp_send_json_error(['message' => 'Genetic purity must be between 0 and 100.']);
    }

    if ($germination < 0 || $germination > 100) {
        wp_send_json_error(['message' => 'Germination must be between 0 and 100.']);
    }

    if ($seed_count < 0) {
        wp_send_json_error(['message' => 'Seed count must be a positive number.']);
    }

    // Check if lot number already exists
    $existing_record = get_custom_data(null, $lotnumber);
    if ($existing_record) {
        wp_send_json_error(['message' => 'Lot number already exists. Please use a unique lot number.']);
    }

    // Insert data
    $result = insert_custom_data($lotnumber, $crop_name, $variety_name, $date_of_testing, $genetic_purity, $germination, $packing_size, $seed_count);

    if ($result) {
        wp_send_json_success(['message' => 'Seed testing data saved successfully!']);
    } else {
        wp_send_json_error(['message' => 'Failed to save data. Please try again.']);
    }
}

function handle_refresh_data_table_ajax()
{
    // Verify nonce
    if (!wp_verify_nonce($_POST["nonce"], "refresh_data_table_ajax")) {
        wp_send_json_error(["message" => "Security check failed."]);
        return;
    }

    // Check user capabilities
    if (!current_user_can("manage_options")) {
        wp_send_json_error(["message" => "Insufficient permissions."]);
        return;
    }

    ob_start();
    display_data_table();
    $html = ob_get_clean();

    wp_send_json_success(["html" => $html]);
}

function handle_delete_custom_data_ajax()
{
    // Verify nonce
    if (!wp_verify_nonce($_POST["nonce"], "delete_custom_data_ajax")) {
        wp_send_json_error(["message" => "Security check failed."]);
        return;
    }

    // Check user capabilities
    if (!current_user_can("manage_options")) {
        wp_send_json_error(["message" => "Insufficient permissions."]);
        return;
    }

    // Validate record ID
    if (!isset($_POST["record_id"]) || !is_numeric($_POST["record_id"])) {
        wp_send_json_error(["message" => "Invalid record ID."]);
        return;
    }

    $record_id = intval($_POST["record_id"]);

    // Delete the record
    $result = delete_custom_data($record_id);

    if ($result !== false) {
        wp_send_json_success(["message" => "Record deleted successfully!"]);
    } else {
        wp_send_json_error([
            "message" => "Error deleting record. Please try again.",
        ]);
    }
}

function handle_search_custom_data_ajax(){
    // Verify nonce
    if (!wp_verify_nonce($_POST["nonce"], "search_custom_data_ajax")) {
        wp_send_json_error(["message" => "Security check failed."]);
        return;
    }

    // Sanitize search term
    $search_term = sanitize_text_field($_POST["search_term"]);

    if (empty($search_term)) {
        wp_send_json_error(["message" => "Please enter a search term."]);
        return;
    }

    // Perform search
    $results = search_custom_data($search_term);

    // Generate HTML for results
    ob_start();
    if ($results) {
        echo '<div class="search-results-count">Found ' .
            count($results) .
            " result(s)</div>";
        echo '<table class="wp-list-table widefat fixed striped search-result-table">';
        echo "<thead><tr>
                <th>Lot Number</th>
                <th>Crop Name</th>
                <th>Variety Name</th>
                <th>Date of Testing</th>
                <th>Genetic Purity</th>
                <th>Germination</th>
                <th>Packing Size</th>
                <th>Seed Count</th>
                <th>Created At</th>
            </tr></thead>";
        echo "<tbody>";
        foreach ($results as $data) {
            echo "<tr>";
            echo "<td><strong>" . esc_html($data->lotnumber) . "</strong></td>";
            echo "<td>" . esc_html($data->crop_name) . "</td>";
            echo "<td>" . esc_html($data->variety_name) . "</td>";
            echo "<td>" . esc_html($data->date_of_testing) . "</td>";
            echo "<td>" . esc_html($data->genetic_purity) . "%</td>";
            echo "<td>" . esc_html($data->germination) . "%</td>";
            echo "<td>" . esc_html($data->packing_size) . "</td>";
            echo "<td>" . number_format($data->seed_count) . "</td>";
            echo "<td>" . esc_html($data->created_at) . "</td>";
            echo "</tr>";
        }
        echo "</tbody></table>";
    } else {
        echo '<p>No results found for "' . esc_html($search_term) . '".</p>';
    }
    $html = ob_get_clean();

    wp_send_json_success([
        "html" => $html,
        "count" => count($results),
    ]);
}


// Register the shortcode
add_shortcode("custom_data_search", "custom_data_search_shortcode");

function custom_data_search_shortcode($atts){
    wp_enqueue_script("jquery");

    // Generate separate nonces
    $search_nonce = wp_create_nonce("search_by_lotnumber_ajax");
    $log_nonce = wp_create_nonce("save_search_logs_ajax");

    ob_start(); ?>
    
<div id="custom-data-search-container">

<?php $search_title = get_field('disclaimer_search_title', 'option');?>
    <h3><?php echo esc_html($search_title)?></h3>
    
    <div id="search-message-area"></div>
    
    <form id="lot-number-search-form" method="post" class="row">
        <div class="col-md-12 col-xl-6 form-group">
            <label for="lotnumber_search">Lot Number</label>
            <input type="text" name="lotnumber_search" id="lotnumber_search" required class="form-control" maxlength="8"/>
        </div>
        <div class="col-md-12 col-xl-6 form-group">
            <label for="mobile_number">Farmer Mobile Number</label>
            <input type="text" name="mobile_number" id="mobile_number" required class="form-control" maxlength="10"/>
        </div>
        <div class="col-md-12 form-group lot_number_search_actions">
            <button type="submit" id="search-btn" class="btn btn-primary">Search</button>
            <button type="button" id="clear-search" class="btn btn-outline-primary">Clear</button>
        </div>
        <span id="search-loading" style="display:none; margin-left: 10px;">Searching...</span>
    </form>
    
    <div id="search-results" style="margin-top: 20px;"></div>
</div>

<script type="text/javascript">
jQuery(document).ready(function($) {

    $('#lot-number-search-form').on('submit', function(e) {
        e.preventDefault();
        performSearch();
    });

    $('#clear-search').on('click', function() {
        $('#lotnumber_search, #mobile_number').val('');
        $('#search-results').html('<p>Enter details to search.</p>');
        $('#search-message-area').empty();
        $('#lotnumber_search').focus();
    });

    function performSearch() {

        var lotNumber = $('#lotnumber_search').val().trim();
        var mobileNumber = $('#mobile_number').val().trim();
        var fullAddress = sessionStorage.getItem('fullAddress');

        if (lotNumber === '') {
            showSearchMessage('error', 'Please enter a Lot Number.');
            return;
        }

        if (mobileNumber === '') {
            showSearchMessage('error', 'Please enter your Mobile Number.');
            $('#mobile_number').focus();
            return;
        }

        var mobilePattern = /^[6-9]\d{9}$/;
        if (!mobilePattern.test(mobileNumber)) {
            showSearchMessage('error', 'Please enter a valid 10-digit Mobile Number.');
            $('#mobile_number').focus();
            return;
        }

         var lotPattern = /^[A-Za-z0-9]{8}$/;
        if (!lotPattern.test(lotNumber)) {
            showSearchMessage('error', 'Lot Number must be 8 characters long and alphanumeric.');
            $('#lotnumber_search').focus();
            return;
        }

         var mobilePattern = /^[6-9][0-9]{9}$/;
        if (!mobilePattern.test(mobileNumber)) {
            showSearchMessage('error', 'Please enter a valid 10-digit mobile number starting with 6-9.');
            $('#mobile_number').focus();
            return;
        }

        $('#search-loading').show();

        // Limit Lot Number to 8 chars
$('#lotnumber_search').on('input', function() {
    this.value = this.value.replace(/[^A-Za-z0-9]/g, '').slice(0, 8);
});

// Limit Mobile Number to 10 digits
$('#mobile_number').on('input', function() {
    this.value = this.value.replace(/\D/g, '').slice(0, 10);
});

        // 1️⃣ SEARCH AJAX REQUEST
        $.post('<?php echo admin_url("admin-ajax.php"); ?>', {
            action: 'search_by_lotnumber',
            lotnumber: lotNumber,
            mobile: mobileNumber,
            nonce: '<?php echo $search_nonce; ?>'
        }, function(response) {

            $('#search-loading').hide();

            if (response.success) {

                $('#search-results').html(response.data.html);

                if (response.data.found) {
                    showSearchMessage('success', 'Data found for Lot Number: ' + lotNumber);
                } else {
                    showSearchMessage('info', 'Please enter a valid LOT number.');
                    $('#lotnumber_search').focus();
                }

                // 2️⃣ SAVE LOGS AFTER SEARCH
                $.post('<?php echo admin_url("admin-ajax.php"); ?>', {
                    action: 'save_search_logs',
                    lotnumber: lotNumber,
                    mobile: mobileNumber,
                    full_address: fullAddress,
                    nonce: '<?php echo $log_nonce; ?>'
                });

            } else {
                showSearchMessage('error', response.data.message || 'Search error.');
            }

        }).fail(function() {
            $('#search-loading').hide();
            showSearchMessage('error', 'Search failed. Please try again.');
        });
    }

    function showSearchMessage(type, message) {
        var cssClass = 'alert-' + (type === 'success' ? 'success' : (type === 'error' ? 'danger' : 'warning'));
        $('#search-message-area').html('<div class="notice alert ' + cssClass + '"><p>' + message + '</p></div>');
        setTimeout(function() { $('#search-message-area').empty(); }, 5000);
    }

});
</script>

<style>
#custom-data-search-container {
    max-width: 100%;
    margin: 20px 0;
    padding: 20px;
    border: 1px solid #ccd0d4;
    background: #fff;
    border-radius: 4px;
    text-align: left;
}

.search-result-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
}

.search-result-table th,
.search-result-table td {
    padding: 12px;
    border: 1px solid #ccd0d4;
    text-align: left;
}

.search-result-table th {
    background: #f1f1f1;
    font-weight: bold;
    width: 150px;
}

.notice p {
    margin: 0;
}

.got-disclaimer h5 {
    font-size: 0.875rem;
}

.got-disclaimer {
    font-size: 0.75rem;
}

.got-disclaimer p {
    margin-bottom: 0.25rem;
}

/* Default: Mobile */
.table-desktop {
    display: none;
}

/* Desktop */
@media screen and (min-width: 992px) {
    .table-mobile {
        display: none;
    }

    .table-desktop {
        display: table;
    }
}
</style>

<?php
return ob_get_clean();
}



// Add this AJAX handler function
add_action("wp_ajax_search_by_lotnumber", "handle_search_by_lotnumber_ajax");
add_action("wp_ajax_nopriv_search_by_lotnumber", "handle_search_by_lotnumber_ajax");

add_action("wp_ajax_save_search_logs", "handle_save_search_logs_ajax");
add_action("wp_ajax_nopriv_save_search_logs", "handle_save_search_logs_ajax");


function handle_search_by_lotnumber_ajax(){

    if (!wp_verify_nonce($_POST["nonce"], "search_by_lotnumber_ajax")) {
        wp_send_json_error(["message" => "Security check failed."]);
    }

    $lotnumber = sanitize_text_field($_POST["lotnumber"]);
    $mobile_number = sanitize_text_field($_POST["mobile"]);

    if (empty($lotnumber)) {
        wp_send_json_error(["message" => "Please enter a Lot Number."]);
    }

    $data = get_data_by_lotnumber($lotnumber);

    ob_start();

    if ($data) { ?>
        <h4>Grow Out Test (GOT) Result</h4>
        <div class="table-responsive">
            <table class="table table-striped table-desktop">
                <tbody>
                    <tr>
                        <th>Lot Number</th>
                        <th>Crop Name</th>
                        <th>Variety Name</th>
                        <th>Genetic Purity (%)</th>
                        <th>Germination (%)</th>
                        <th>Packing Size</th>
                        <th>Seed Count</th>
                     
                    </tr>
                    <tr>
                        <td><?= esc_html($data->lotnumber)?></td>
                        <td><?= esc_html($data->crop_name)?></td>
                        <td><?= esc_html($data->variety_name)?></td>
                        <td><?= esc_html($data->genetic_purity) ?>%</td>
                        <td><?= esc_html($data->germination) ?>%</td>
                        <td><?= esc_html($data->packing_size) ?></td>
                        <td><?= esc_html($data->seed_count) ?></td>
                    </tr>
                </tbody>
            </table>
              <table class="table table-striped table-mobile">
                <tbody>
                    <tr>
                        <th>Lot Number</th>
                        <td><?= esc_html($data->lotnumber)?></td>
                    </tr>
                     <tr>
                       <th>Crop Name</th>
                        <td><?= esc_html($data->crop_name)?></td> 
                    </tr>
                     <tr>
                        <th>Variety Name</th>
                        <td><?= esc_html($data->variety_name)?></td>
                    </tr>
                     <tr>
                       <th>Genetic Purity (%)</th>
                        <td><?= esc_html($data->genetic_purity) ?>%</td>
                    </tr>
                     <tr>
                       <th>Germination (%)</th>
                        <td><?= esc_html($data->germination) ?>%</td>
                    </tr>
                     <tr>
                        <th>Packing Size</th>
                        <td><?= esc_html($data->packing_size) ?></td>
                    </tr>
                     <tr>
                       <th>Seed Count</th>
                        <td><?= esc_html($data->seed_count) ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
        
        <div class="got-disclaimer">
   <?php
$title = get_field('disclaimer_title', 'option');
?>

<div class="got-disclaimer">

    <?php if ( $title ) : ?>
        <h5><?php echo esc_html( $title ); ?></h5>
    <?php endif; ?>

    <?php if ( have_rows( 'disclaimer_points', 'option' ) ) : ?>
        <?php while ( have_rows( 'disclaimer_points', 'option' ) ) : the_row(); ?>
            <p><?php echo esc_html( get_sub_field( 'point_text' ) ); ?></p>
        <?php endwhile; ?>
    <?php endif; ?>

</div>

</div>

    <?php
        $html = ob_get_clean();
        wp_send_json_success(["html" => $html, "found" => true]);

    } else {

        echo '<div class="no-results">
                <p><strong>No data found for Lot Number: </strong>' . esc_html($lotnumber) . '</p>
                <p>Please check the Lot Number and try again.</p>
              </div>';

        $html = ob_get_clean();
        wp_send_json_success(["html" => $html, "found" => false]);
    }
}


function handle_save_search_logs_ajax() {

    if (!wp_verify_nonce($_POST["nonce"], "save_search_logs_ajax")) {
        wp_send_json_error(["message" => "Security check failed."]);
    }

    global $wpdb;

    // ✅ Define table ONCE
    $table = $wpdb->prefix . 'search_logs';

    $lot     = sanitize_text_field($_POST['lotnumber'] ?? '');
    $mobile  = sanitize_text_field($_POST['mobile'] ?? '');
    $address = sanitize_text_field($_POST['full_address'] ?? '');

    $insert = $wpdb->insert(
        $table,
        [
            'lotnumber'    => $lot,
            'phone_number' => $mobile,
            'full_address' => $address,
            'created_at'   => current_time('mysql'),
        ],
        ['%s', '%s', '%s', '%s']
    );

    if (!$insert) {
        wp_send_json_error([
            'message' => 'DB insert failed',
            'error'   => $wpdb->last_error,
        ]);
    }

    wp_send_json_success(['message' => 'Log saved']);
}




add_action('wp_ajax_delete_search_log', 'delete_search_log_callback');

function delete_search_log_callback() {
    // Permissions check
    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => 'Insufficient permissions']);
    }

    // Check nonce
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'delete_search_log_nonce')) {
        wp_send_json_error(['message' => 'Invalid nonce']);
    }

    // Get ID (match JS parameter name)
    $id = isset($_POST['record_id']) ? intval($_POST['record_id']) : 0;
    if ($id <= 0) {
        wp_send_json_error(['message' => 'Invalid ID']);
    }

    global $wpdb;
    $table_name = $wpdb->prefix . 'search_logs'; // Your table

    $deleted = $wpdb->delete($table_name, ['id' => $id], ['%d']);

    if ($deleted) {
        wp_send_json_success(['message' => 'Record deleted successfully']);
    } else {
        wp_send_json_error(['message' => 'Failed to delete record']);
    }
}

?>
