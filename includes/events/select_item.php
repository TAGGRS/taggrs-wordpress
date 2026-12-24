<?php
if (! defined('ABSPATH')) exit;

function tggr_select_item_event()
{
    $options = get_option('tggr_options');
    if (!isset($options['select_item']) || !$options['select_item']) {
        return;
    }

    global $product;
    if (!$product) {
        return;
    }

    $item_list_id = 'default_list_id';
    $item_list_name = 'Default List';

    if (is_product_category()) {
        $queried_object = get_queried_object();
        if ($queried_object) {
            $item_list_id = 'category_' . $queried_object->term_id;
            $item_list_name = $queried_object->name;
        }
    } elseif (is_search()) {
        $item_list_id = 'search_results';
        $item_list_name = 'Search Results for "' . get_search_query() . '"';
    } elseif (is_shop()) {
        $item_list_id = 'shop_page';
        $item_list_name = 'Shop Page';
    }

    // Product and list information is safe to include in cacheable page HTML.
    $GLOBALS['tggr_select_item_data'] = array(
        'event' => 'select_item',
        'ecommerce' => array(
            'item_list_id' => $item_list_id,
            'item_list_name' => $item_list_name,
            'items' => array(tggr_format_item($product->get_id()))
        )
    );
}
add_action('woocommerce_before_single_product', 'tggr_select_item_event');

function tggr_select_item_user_data()
{
    $current_user = wp_get_current_user();
    $email = $current_user->exists() ? $current_user->user_email : '';

    wp_send_json_success(array(
        'email_hashed' => $email ? tggr_hash_email($email) : '',
        'email' => $email
    ));
}
add_action('wp_ajax_tggr_select_item_user_data', 'tggr_select_item_user_data');
add_action('wp_ajax_nopriv_tggr_select_item_user_data', 'tggr_select_item_user_data');

function tggr_print_select_item_script()
{
    $options = get_option('tggr_options');
    if (!isset($options['select_item']) || !$options['select_item'] || empty($GLOBALS['tggr_select_item_data'])) {
        return;
    }

    $event_json = wp_json_encode(
        $GLOBALS['tggr_select_item_data'],
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
    );
    $ajax_url = admin_url('admin-ajax.php');
?>
    <script>
        (function() {
            var eventData = <?php echo $event_json; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped 
                            ?>;
            var ajaxUrl = <?php echo wp_json_encode($ajax_url); ?>;

            function pushSelectItemData(userData) {
                eventData.user_data = userData || {
                    email_hashed: '',
                    email: ''
                };
                window.dataLayer = window.dataLayer || [];
                window.dataLayer.push(eventData);
            }

            fetch(ajaxUrl + '?action=tggr_select_item_user_data', {
                credentials: 'same-origin',
                cache: 'no-store'
            }).then(function(response) {
                if (!response.ok) throw new Error('User data request failed');
                return response.json();
            }).then(function(response) {
                pushSelectItemData(response && response.success && response.data ? response.data : null);
            }).catch(function() {
                // Keep the select_item measurement if the optional user data request fails.
                pushSelectItemData(null);
            });
        })();
    </script>
<?php
}
add_action('wp_footer', 'tggr_print_select_item_script');
?>