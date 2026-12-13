<?php

/**

 * Astra Child Theme functions and definitions

 *

 * @link https://developer.wordpress.org/themes/basics/theme-functions/

 *

 * @package Astra Child

 * @since 1.0.0

 */



/**

 * Define Constants

 */

define( 'CHILD_THEME_ASTRA_CHILD_VERSION', '1.0.0' );



/**

 * Enqueue styles

 */

function child_enqueue_styles() {

wp_dequeue_style( 'mp-theme' );

	wp_enqueue_style( 'astra-child-theme-css', get_stylesheet_directory_uri() . '/style.css', array('astra-theme-css'), CHILD_THEME_ASTRA_CHILD_VERSION, 'all' );
wp_enqueue_style( 'my_child_styles', get_stylesheet_directory_uri().'/portal-style.css' );
wp_enqueue_style( 'font-awesome-css','https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css');


}



add_action( 'wp_enqueue_scripts', 'child_enqueue_styles', 15 );



function add_nav_menus() {
    register_nav_menus( array(
        'balance_zone'=>'Balance Zone',
    ));
}
add_action('init', 'add_nav_menus');


add_action('mepr-user-signup-fields', function() { 
 
global $wp_roles;
 $included_role_ids = array("parents", "teacher");
    $current_user_id = get_current_user_id();
  $user = wp_get_current_user();
       $role = (array) $user->roles;
if( is_user_logged_in() ) { 
   if (in_array("school", $role )){ ?>
<select name="role">
<?php foreach ( $wp_roles->roles as $key=>$value ): ?>
<?php if (in_array($key, $included_role_ids)) { ?>
<option value="<?php echo $key; ?>"><?php echo $value['name']; ?></option>
<?php } ?>
<?php endforeach; ?>
</select>
                                      
                                                                        
<?php  
    }     
    }                                      
 });







add_action( 'user_register', 'myplugin_user_register' );
function myplugin_user_register( $user_id ) {

   $user_id = wp_update_user( array( 'ID' => $user_id, 'role' => $_POST['role'] ) );
}


add_filter( 'body_class', 'custom_class' );
function custom_class( $classes ) {
    if ( is_page( 'account' ) ) {
        $classes[] = 'account-page';
    }
    
    return $classes; 
    }




    
if( function_exists('acf_add_options_page') ) {

    acf_add_options_page();

}


/*add_action('mpca-sub-accounts-th', 'sub_accounts_table' );

function sub_accounts_table() {

echo "<th>Role</th>";

}*/


add_action('mpca-sub-accounts-td', 'sub_accounts_link' );

function sub_accounts_link($ca) {

   global $user_ID; 

   
    /*echo "<pre>";
    print_r($user_ID);
    echo "</pre>";*/



}




 function add_active_class($classes, $item) {
    if (in_array('current-menu-item', $classes)) {
        $classes[] = 'active';
    }
    return $classes;
}
add_filter('nav_menu_css_class', 'add_active_class', 10, 2);


function addcustommenu(){
    $user = wp_get_current_user();
    if (  in_array( 'teacher', $user->roles ) || in_array( 'parents', $user->roles ) ) {
        ?>
            <div class="bheavbutton">
                <a href="/welcome/">My Dashboard </a> 
                <a href="/account/">My Account</a> 
            </div>
        <?php 
    }elseif(in_array( 'school', (array) $user->roles )){ ?>

        <div class="bheavbutton">
                <a href="/account/">My Account</a> 
            </div>     
   <?php } else{
        if ( is_user_logged_in() ) {
        ?>
            
        <?php 
        }
        else{
            ?>
            <div class="bheavbutton">
                <a href="/login/">Behaviour Bank Portal Login</a> 
                <a href="/plans/">Select Plan</a> 
            </div>
            <?php 
        }   
    }
}
add_shortcode('custommun', 'addcustommenu');


add_action('wp_logout','auto_redirect_after_logout');
function auto_redirect_after_logout(){
  wp_safe_redirect('/login/');
  exit;
}



function bp_logged_out_page_template_redirect() {
    if ( ! is_user_logged_in() && is_page( 'account' ) ) {
        wp_redirect( home_url( 'login' ) );
        exit();
    }
}
add_action( 'template_redirect', 'bp_logged_out_page_template_redirect' );



function custom_memberpress_login_redirect($redirect_to, $request, $user) {
    // Check if the user is an administrator
    if (isset($user->roles) && is_array($user->roles) && in_array('administrator', $user->roles)) {
        // Redirect administrators to the WordPress admin dashboard
        return admin_url();
    }
}

add_filter('mepr-login-redirect', 'custom_memberpress_login_redirect', 10, 3);

// Ensure that the login redirect occurs after authentication
add_action('wp_login', 'custom_memberpress_wp_login_redirect', 10, 2);

function custom_memberpress_wp_login_redirect($user_login, $user) {
    // Check if the user is an administrator
    if (isset($user->roles) && is_array($user->roles) && in_array('administrator', $user->roles)) {
        // Redirect administrators to the WordPress admin dashboard
        wp_redirect(admin_url());
        exit;
    }
}





function show_alert_on_home_page() {
    $current_template = get_page_template_slug();

    if ($current_template === 'template-welcome.php' || $current_template === 'template-sub-child.php' || $current_template === 'template-inner.php') {
        //echo $user_id = get_current_user_id();



        $user_id = get_current_user_id();
        $user = new MeprUser($user_id);

        // Get all user memberships
        $memberships = $user->active_product_subscriptions();


        if ( empty($memberships)) { 
            //echo "user expire";
            ?>

            <script>
                window.location = "<?php echo home_url('/account/?action=subscriptions'); ?>"
            </script> 

            <?php
        }




        $corporate_account_id = get_user_meta($user_id, 'mpca_corporate_account_id', true);

        if ($corporate_account_id) {
            //echo 'Nickname: ' . $corporate_account_id;

            global $wpdb;

            $id_to_check = $corporate_account_id; // Replace 5 with the ID you want to check

            $table_name = $wpdb->prefix . 'mepr_corporate_accounts'; // Replace 'mepr' with your actual MemberPress prefix

            // Query to check if the ID exists in the table
            $query = $wpdb->prepare("SELECT id FROM $table_name WHERE id = %d", $id_to_check);

            $result = $wpdb->get_var($query);

            if ($result) {

                
                $querybtm = $wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", $result);
                $entrybtm = $wpdb->get_row($querybtm, ARRAY_A); // Get a single row as an associative array

                if ($entrybtm) {
                    // Data found for the specific ID
                    // $entry variable contains the row data
                    $user_idprent = $entrybtm['user_id'];

                    $userinner = new MeprUser($user_idprent);

                    // Get all user memberships
                    $membershipschild = $userinner->active_product_subscriptions();

                    if ( empty($membershipschild)) { 


                        ?>

                            <script>
                                window.location = "<?php echo home_url('/account/?action=subscriptions'); ?>"
                            </script> 

                        <?php

                    }

                } 

            } 
        }




    }
}
add_action('wp', 'show_alert_on_home_page');



/*we write this code to user stop to auto upgtade user plan*/
/*
add_filter('mepr-subscr-upgrade', 'prevent_subscription_upgrade', 10, 3);
function prevent_subscription_upgrade($new_subscription, $old_subscription, $user) {
    $user_roles = $user->roles;

    // Check if the user is a corporate user
    if (in_array('corporate', $user_roles)) {
        // If the user is a corporate user, allow the upgrade
        return $new_subscription;
    }

    // For non-corporate users
    return $old_subscription; // Prevent the upgrade for non-corporate users
}   
*/

/*end we write this code to user stop to auto upgtade user plan*/


/*we write this code to user stop to auto upgtade user plan*/

add_filter('mepr-subscr-upgrade', 'prevent_subscription_actions', 10, 3);

function prevent_subscription_actions($new_subscription, $old_subscription, $user) {
    $user_roles = $user->roles;

    // Check if the user is a corporate user
    if (in_array('corporate', $user_roles)) {
        // If the user is a corporate user, allow the upgrade
        return $new_subscription;
    }
    // Check if the user already has an active subscription
   if (user_has_active_subscription($user->ID,$product_id) && (in_array('parents', $user_roles) || in_array('teacher', $user_roles))) {
        // If the user already has an active subscription, prevent the upgrade
        return $old_subscription;
    }
        // error_log('User does not have an active subscription. Subscription upgrade allowed.');
    // For non-corporate users without an active subscription, allow the upgrade
   return $new_subscription;
}

function user_has_active_subscription($user_id, $product_id) {
     $is_subscribed = MeprUser::get_or_create($user_id)->is_already_subscribed($product_id);

    return $is_subscribed;
}

/*end we write this code to user stop to auto upgtade user plan*/



add_action('mepr-event-subscription-stopped', 'prevent_membership_upgrade_on_card_expiry', 10, 2);

function prevent_membership_upgrade_on_card_expiry($subscription, $event) {
    // Check if the subscription stopped event is due to a failed payment
    if ($event->type == MeprSubscription::$stopped_payment_failed_str) {
        // Check if the failure reason is due to a card expiration
        if ($event->failed_reason == 'card_expired') {
            // Get the user's membership level
            $user = new MeprUser($subscription->user_id);
            $membership = $user->membership();
            
            // Check if the user has an active membership
            if ($membership && $membership->is_active()) {
                // Cancel the membership upgrade
                $membership->cancel(true); // Set 'true' to cancel immediately
                // Display an error message to the user
              //  $error_message = __('Your membership upgrade has been canceled because your card has expired. Please update your payment information to continue accessing your membership.', 'SPD');
               // MeprUtils::add_error($error_message);
            }
        }
    }
}
function custom_admin_css() {
    echo '<style>
        span.ure_switch_to {
            display: none !important;
        }
    </style>';
}
add_action('admin_head', 'custom_admin_css');


function customsearch( $atts ){
    $user_id = get_current_user_id();
    $user = new MeprUser($user_id);

    // Get all user memberships
    $memberships = $user->active_product_subscriptions();

    if ( !empty($memberships)) { ?>
         
        <div class="search_form_outer otherpage">
            <div class="search_form_outer_form">
                <form action="<?php echo site_url('/search/'); ?>" method="GET">
                    <input type="text" name="custom_search" id="custom_search_input" placeholder="Search your problems and find TBB Solutions e.g. chatting, refusing"
                        value="<?php echo esc_attr($_GET['custom_search'] ?? ''); ?>" required>
                    <button type="submit">Search</button>
                </form>
            </div>
        </div>

        <script>
            document.addEventListener("DOMContentLoaded", function() {
                var inputField = document.getElementById("custom_search_input");
                if (window.innerWidth <= 768) { // Mobile breakpoint
                    inputField.placeholder = "Search for Solution e.g. chatting, refusing";
                }
            });
        </script>
        
    <?php }
}
add_shortcode( 'custom_search', 'customsearch' );

function hide_most_used_for_custom_tag($taxonomy) {
    if ($taxonomy === 'custom_tag') {
        echo '<style>
            .editor-post-taxonomies__flat-term-most-used { display: none !important; }
        </style>';
    }
}
add_action('admin_head', function() {
    global $pagenow;
    if ($pagenow === 'post.php' || $pagenow === 'post-new.php') {
        hide_most_used_for_custom_tag('custom_tag');
    }
});

function current_year_shortcode() {
	return date("Y");
}
add_shortcode('year', 'current_year_shortcode');

function spd_current_year() {
	return esc_html( wp_date( 'Y' ) );
}
function spd_current_year_shortcode() {
	return spd_current_year();
}
add_shortcode( 'current_year', 'spd_current_year_shortcode' );

//Woocommerce process shortcode in email footer text.
add_filter('woocommerce_email_footer_text', 'do_shortcode');

//MemberPress
add_filter('mepr_wp_mail_subject', 'do_shortcode');
add_filter('mepr_wp_mail_message', 'do_shortcode');


// ====== Subscription Cancellation Nofitications ==== 
add_action( 'shutdown', function () {
    if (
        is_admin()
        || ! isset( $_SERVER['REQUEST_URI'] )
        || strpos( $_SERVER['REQUEST_URI'], '/account/' ) === false
        || ! isset( $_GET['action'] )
        || $_GET['action'] !== 'cancel'
        || ! isset( $_GET['sub'] )
    ) {
        return;
    }

    $redirect_url = home_url( '/account/?action=subscriptions&cancelled=1' );
    ?>
    <script>
        window.location.replace(<?php echo wp_json_encode( $redirect_url ); ?>);
    </script>
    <?php
}, PHP_INT_MAX );

add_action( 'wp_footer', function () {
    if (
        ! is_page( 'account' )
        || ! isset( $_GET['cancelled'] )
        || $_GET['cancelled'] !== '1'
    ) {
        return;
    }
    ?>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const table = document.querySelector('#mepr-account-subscriptions-table');

        if (!table || document.querySelector('.tbb-cancelled-membership-notice')) {
            return;
        }

        const notice = document.createElement('div');
        notice.className = 'mepr_updated tbb-cancelled-membership-notice';
        notice.innerHTML = `
            <strong>Your membership has been cancelled.</strong><br>
            Your subscription has been stopped. You may continue to access your membership until the expiry date shown in your account.
        `;

        table.insertAdjacentElement('beforebegin', notice);
    });
    </script>

    <style>
        .tbb-cancelled-membership-notice {
            display: block;
            width: 100%;
            box-sizing: border-box;
            margin: 0 0 24px 0;
            padding: 18px 22px;
            background: #ecfdf3;
            border-left: 4px solid #2e8b57;
            color: #166534;
        }
    </style>
    <?php
});

/* Redirection URL */

add_action('template_redirect', function () {
    if (!is_page()) {
        return;
    }

    if (!function_exists('get_field')) {
        return;
    }

    $redirect_url = get_field('redirect_url', get_queried_object_id());

    if (!empty($redirect_url)) {
        wp_safe_redirect(esc_url_raw($redirect_url), 302);
        exit;
    }
});


/*add_action('wp_ajax_load_more_posts', 'load_more_posts');
add_action('wp_ajax_nopriv_load_more_posts', 'load_more_posts');

function load_more_posts() {
    // Get the page number from the AJAX request
    $paged = isset($_GET['page']) ? $_GET['page'] : 1;

    // Set up the query for video_ppt and video_bites (video posts)
    $args_video = [
        'post_type'      => ['video_ppt', 'video_bites'],
        'posts_per_page' => 12, // Posts per page
        'paged'          => $paged, // The current page
    ];


    // Prepare the response content variable
    $response = '';

    // Query for video posts
    $query_video = new WP_Query($args_video);
    if ($query_video->have_posts()) {
        while ($query_video->have_posts()) {
            $query_video->the_post();

            ?>
            <div class="col-4">
                <?php echo do_shortcode(get_field('videos_ppt_shortcode')); ?>
                <?php echo do_shortcode(get_field('short_video')); ?>
            </div>
            <?php
            
        }
    }

   


    // Return the content (HTML) for the new posts
    wp_die(); // Always terminate with wp_die() after processing the request
}*/

