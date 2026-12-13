<?php
/**
 * Plugin Name: TBB Contact Invoicer
 * Description: Contact form for TBB that will generate and email invoices, with admin tracking and management
 * Version: 1.0.0
 * Author: James Lehart | Lehart Productions Limited
 * Author URI: https://lehartpro.co.uk
 * Text Domain: tbb-contact-invoicer
 */

if (!defined('ABSPATH')) {
    exit;
}

class TBB_Invoice_Plugin {
    const VERSION = '1.0.0';
    const OPTION_KEY = 'tbbip_settings';
    const FORM_POST_TYPE = 'tbbi_form';
    const INVOICE_POST_TYPE = 'tbbi_invoice';
    const NONCE_ACTION = 'tbbi_submit_form';

    public function __construct() {
        add_action('init', [$this, 'register_post_types']);
        add_action('add_meta_boxes', [$this, 'register_meta_boxes']);
        add_action('save_post_' . self::FORM_POST_TYPE, [$this, 'save_form_meta']);
        add_action('admin_menu', [$this, 'register_admin_menu']);
        add_action('admin_init', [$this, 'register_settings']);
        add_action('admin_enqueue_scripts', [$this, 'admin_assets']);
        add_action('wp_enqueue_scripts', [$this, 'frontend_assets']);
        add_action('admin_post_tbbip_submit_form', [$this, 'handle_form_submission']);
        add_action('admin_post_nopriv_tbbip_submit_form', [$this, 'handle_form_submission']);
        add_shortcode('tbb_invoice_form', [$this, 'render_form_shortcode']);
        add_filter('manage_' . self::FORM_POST_TYPE . '_posts_columns', [$this, 'form_columns']);
        add_action('manage_' . self::FORM_POST_TYPE . '_posts_custom_columns', [$this, 'render_form_columns']);
        add_filter('manage_' . self::INVOICE_POST_TYPE . '_posts_columns', [$this, 'invoice_columns']);
        add_action('manage_' . self::INVOICE_POST_TYPE . '_posts_custom_columns', [$this, 'render_invoice_columns']);
        add_filter('post_row_actions', [$this, 'invoice_row_actions'], 10, 2);
        add_action('admin_post_tbbip_invoice_action', [$this, 'handle_invoice_action']);
        add_action('restrict_manage_posts', [$this, 'invoice_filter_dropdown']);
        add_action('pre_get_posts', [$this, 'filter_invoices_by_status']);
    }

    public static function activate() {
        $self = new self();
        $self->register_post_types();
        flush_rewrite_rules();

        if (!get_option(self::OPTION_KEY)) {
            add_option(self::OPTION_KEY, [
                'admin_email' => get_option('admin_email'),
                'currency_symbol' => '£',
                'default_price' => '59.99',
                'invoice_prefix' => 'INV-',
                'company_name' => get_bloginfo('name'),
                'company_phone' => '',
                'company_email' => get_option('admin_email'),
                'email_subject' => 'Your invoice from ' . get_bloginfo('name'),
                'email_heading' => 'Thank you for your enquiry',
                'invoice_notes' => 'Please contact us if you have any questions about this invoice',
                'primary_color' => self::get_default_primary_color(),
                'accent_color' => '#222222',
                'logo_url' => '',
            ]);
        }

        if (!get_posts([
            'post_type' => self::FORM_POST_TYPE,
            'post_status' => 'publish',
            'posts_per_page' => 1,
            'fields' => 'ids',
        ])) {
            wp_insert_post([
                'post_type' => self::FORM_POST_TYPE,
                'post_status' => 'publish',
                'post_title' => 'Default Invoice Form',
                'meta_input' => [
                    '_tbbip_price' => '59.99',
                    '_tbbip_description' => 'Default enquiry and invoice form',
                    '_tbbip_success_message' => 'Thank you. Your request has been received and an invoic has been emailed to you.',
                    '_tbbip_admin_email' => get_option('admin_email'),
                ],
            ]);
        }
    }

    public static function deactivate() {
        flush_rewrite_rules();
    }

    public static function get_default_primary_color() {
        $mods = ['custom_logo', 'background_color', 'header_textcolor'];
        foreach ($mods as $mod) {
            $value = get_theme_mod($mod);
            if (!empty($value) && preg_match('/^#?[A-Fa-f0-9]{6}$/', $value)) {
                return '#' . ltrim($value, '#');
            }
        }
        return '#2271b1';
    }

    public function register_post_types() {
        register_post_type(self::FORM_POST_TYPE, [
            'labels' => [
                'name' => __('Invoice Forms', 'tbb-invoice-plugin'),
                'singular_name' => __('Invoice Form', 'tbb-invoice-plugin'),
                'add_new_item' => __('Add New Invoice Form', 'tbb-invoice-plugin'),
                'edit_item' => __('Edit Invoice Form', 'tbb-invoice-plugin'),
            ],
            'public' => false,
            'show_ui' => true,
            'show_in_menu' => false,
            'supports' => ['title'],
            'menu_icon' => 'dashicons-feedback',
        ]);

        register_post_type(self::INVOICE_POST_TYPE, [
            'labels' => [
                'name' => __('Invoices', 'tbb-invoice-plugin'),
                'singular_name' => __('Invoice', 'tbb-invoice-plugin'),
                'edit_item' => __('View Invoice', 'tbb-invoice-plugin'),
            ],
            'public' => false,
            'show_ui' => true,
            'show_in_menu' => false,
            'supports' => ['title'],
            'capability_type' => 'post',
            'menu_icon' => 'dashicons-media-spreadsheet'
        ]);
    }

    public function register_admin_menu() {
        add_menu_page(
            __('Invoice Forms', 'tbb-invoice-plugin'),
            __('Invoice Forms', 'tbb-invoice-plugin'),
            'manage_options',
            'tbbip-dashboard',
            [$this, 'render_dashboard_page'],
            'dashicons-media-spreadsheet',
            26
        );

        add_submenu_page('tbbip-dashboard', __('Dashboard', 'tbb-invoice-plugin'), __('Dashboard', 'tbb-invoice-plugin'), 'manage_options', 'tbbip-dashboard', [$this, 'render_dashboard_page']);
        add_submenu_page('tbbip-dashboard', __('Forms', 'tbb-invoice-plugin'), __('Forms', 'tbb-invoice-plugin'), 'manage_options', 'edit.php?post_type='. self::FORM_POST_TYPE);
        add_submenu_page('tbbip-dashboard', __('Invoices', 'tbb-invoice-plugin'), __('Invoices', 'tbb-invoice-plugin'), 'manage_options', 'edit.php?post_type='. self::INVOICE_POST_TYPE);
        add_submenu_page('tbbip-dashboard', __('Settings', 'tbb-invoice-plugin'), __('Settings', 'tbb-invoice-plugin'), 'manage_options', 'tbbip-settings', [$this, 'render_settings_page']);
    }

    public function register_settings() {
        register_setting('tbbip_settings_group', self::OPTION_KEY, [$this, 'sanitize_settings']);

        add_settings_section('tbbip_company', __('Company Details', 'tbb-invoice-plugin'), '__return_false', 'tbbip-settings');
        add_settings_field('admin_email', __('Admin email', 'tbb-invoice-plugin'), [$this, 'render_text_field'], 'tbbip-settings', 'tbbip_company', ['key' => 'admin_email', 'type' => 'email']);
        add_settings_field('company_name', __('Company name', 'tbb-invoice-plugin'), [$this, 'render_text_field'], 'tbbip-settings', 'tbbip_company', ['key' => 'company_name']);
        add_settings_field('company_address', __('Company address', 'tbb-invoice-plugin'), [$this, 'render_textarea_field'], 'tbbip-settings', 'tbbip_company', ['key' => 'company_address']);
        add_settings_field('company_email', __('Company email', 'tbb-invoice-plugin'), [$this, 'render_text_field'], 'tbbip-settings', 'tbbip_company', ['key' => 'company_email', 'type' => 'email']);
        add_settings_field('logo_url', __('LOGO URL', 'tbb-invoice-plugin'), [$this, 'render_text_field'], 'tbbip-settings', 'tbbip_company', ['key' => 'logo_url', 'type' => 'url']);

        add_settings_section('tbbip_invoice', __('Invoice Defaults', 'tbb-invoice-plugin'), '__return_false', 'tbbip-settings');
        add_settings_field('currency_symbol', __('Currency symbol', 'tbb-invoice-plugin'), [$this, 'render_text_field'], 'tbbip-settings', 'tbbip_invoice', ['key' => 'currency_symbol']);
        add_settings_field('default_price', __('Default price', 'tbb-invoice-plugin'), [$this, 'render_text_field'], 'tbbip-settings', 'tbbip_invoice', ['key' => 'default_price', 'type' => 'number', 'step' => '0.01']);
        add_settings_field('invoice_prefix', __('Invoice prefix', 'tbb-invoice-plugin'), [$this, 'render_text_field'], 'tbbip-settings', 'tbbip_invoice', ['key' => 'invoice_prefix']);
        add_settings_field('invoice_notes', __('Invoice notes', 'tbb-invoice-plugin'), [$this, 'render_textarea_field'], 'tbbip-settings', 'tbbip_invoice', ['key' => 'invoice_notes']);
        add_settings_field('email_subject', __('Email subject', 'tbb-invoice-plugin'), [$this, 'render_text_field'], 'tbbip-settings', 'tbbip_invoice', ['key' => 'email_subject']);
        add_settings_field('email_heading', __('Email heading', 'tbb-invoice-plugin'), [$this, 'render_text_field'], 'tbbip-settings', 'tbbip_invoice', ['key' => 'email_heading']);

        add_settings_section('tbbip_style', __('Invoice Styling', 'tbb-invoice-plugin'), '__return_false', 'tbbip-settings');
        add_settings_field('primary_color', __('Primary colour', 'tbb-invoice-plugin'), [$this, 'render_text_field'], 'tbbip-settings', 'tbbip-style', ['key' => 'primary_color', 'class' => 'regular-text']);
        add_settings_field('accent_color', __('Accent colour', 'tbb-invoice-plugin'), [$this, 'render_text_field'], 'tbbip-settings', 'tbbip-style', ['key' => 'accent_color', 'class' => 'regular-text']);
    }

    public function sanitize_settings($input) {
        $clean = [];
        $clean['admin_email'] = sanitize_text_field($input['admin_email'] ?? get_option('admin_email'));
        $clean['currency_symbol'] = sanitize_text_field($input['currency_symbol'] ?? '£');
        $clean['default_price'] = number_format((float)($input['default_price'] ?? 0), 2, '.', '');
        $clean['invoice_prefix'] = sanitize_text_field($input['invoice_prefix'] ?? 'INV-');
        $clean['company_name'] = sanitize_text_field($input['company_name'] ?? '');
        $clean['company_address'] = sanitize_textarea_field($input['company_address'] ?? '');
        $clean['company_phone'] = sanitize_text_field($input['company_phone'] ?? '');
        $clean['company_email'] = sanitize_email($input['company_email'] ?? '');
        $clean['email_subject'] = sanitize_text_field($input['email_subject'] ?? '');
        $clean['email_heading'] = sanitize_text_field($input['email_heading'] ?? '');
        $clean['invoice_notes'] = sanitize_textarea_field($input['invoice_notes'] ?? '');
        $clean['primary_color'] = sanitize_hex_color($input['primary_color'] ?? '#2271b1');
        $clean['accent_color'] = sanitize_hex_color($input['accent_color'] ?? '#222222');
        $clean['logo_url'] = esc_url_raw($input['logo_url'] ?? '');
        return $clean;
    }

    public function render_text_field($args) {
        $settings = $this->get_settings();
        $key = $args['key'];
        $type = $args['type'] ?? 'text';
        $class = $args['class'] ?? 'regular-text';
        $step = isset($args['step']) ? ' step="' . esc_attr($args['step']) . '"' : '';
        printf(
            '<input type="%1$s" class="%2$s" name="%3$s[%4$s]" value="%5$s"%6$s>',
            esc_attr($type),
            esc_attr($class),
            esc_attr(self::OPTION_KEY),
            esc_attr($key),
            esc_attr($settings[$key] ?? ''),
            $step
        );
    }

    public function render_textarea_field($args) {
        $settings = $this->get_settings();
        $key = $args['key'];
        printf(
            '<textarea class="large-text" rows="4" name="%1$s[%2$s]">%3$s</textarea>',
            esc_attr(self::OPTION_KEY),
            esc_attr($key),
            esc_textarea($settings[$key] ?? '')
        );
    }

    public function get_settings() {
        $defaults = [
            'admin_email' => get_option('admin_email'),
            'currency_symbol' => '£',
            'default_price' => '49.00',
            'invoice_prefix' => 'INV-',
            'company_name' => get_bloginfo('name'),
            'company_address' => '',
            'company_phone' => '',
            'company_email' => get_option('admin_email'),
            'email_subject' => 'Your invoice from ' . get_bloginfo('name'),
            'email_heading' => 'Thank you for your enquiry',
            'invoice_notes' => '',
            'primary_color' => self::get_default_primary_color(),
            'accent_color' => '#222222',
            'logo_url' => '',
        ];
        return wp_parse_args(get_option(self::OPTION_KEY, []), $defaults);
    }

    public function register_meta_boxes() {
        add_meta_box('tbbip-form-settings', __('Form Settings', 'tbb-invoice-plugin'), [$this, 'render_form_meta_box'], self::FORM_POST_TYPE, 'normal', 'high');
        add_meta_box('tbbip-form-shortcode', __('Shortcode', 'tbb-invoice-plugin'), [$this, 'render_form_shortcode_meta_box'], self::FORM_POST_TYPE, 'side');
        add_meta_box('tbbip-invoice-details', __('Invoice Details', 'tbb-invoice-plugin'), [$this, 'render_invoice_meta_box'], self::INVOICE_POST_TYPE, 'normal', 'high');
    }
    
        public function render_form_meta_box($post) {
        wp_nonce_field('tbbip_form_meta', 'tbbip_form_meta_nonce');
        $settings = $this->get_settings();
        $price = get_post_meta($post->ID, '_tbbip_price', true) ?: $settings['default_price'];
        $description = get_post_meta($post->ID, '_tbbip_description', true);
        $success_message = get_post_meta($post->ID, '_tbbip_success_message', true) ?: 'Thank you. Your request has been received and an invoice has been emailed to you.';
        $admin_email = get_post_meta($post->ID, '_tbbip_admin_email', true) ?: $settings['admin_email'];
        ?>
        <table class="form-table">
            <tr>
                <th><label for="tbbip_price"><?php esc_html_e('Invoice price', 'tbb-invoice-plugin'); ?></label></th>
                <td><input type="number" step="0.01" id="tbbip_price" name="tbbip_price" value="<?php echo esc_attr($price); ?>"></td>
            </tr>
            <tr>
                <th><label for="tbbip_admin_email"><?php esc_html_e('Override admin email', 'tbb-invoice-plugin'); ?></label></th>
                <td><input type="email" class="regular-text" id="tbbip_admin_email" name="tbbip_admin_email" value="<?php echo esc_attr($admin_email); ?>"></td>
            </tr>
            <tr>
                <th><label for="tbbip_description"><?php esc_html_e('Description', 'tbb-invoice-plugin'); ?></label></th>
                <td><textarea class="large-text" rows="3" id="tbbip_description" name="tbbip_description"><?php echo esc_textarea($description); ?></textarea></td>
            </tr>
            <tr>
                <th><label for="tbbip_success_message"><?php esc_html_e('Success message', 'tbb-invoice-plugin'); ?></label></th>
                <td><textarea class="large-text" rows="3" id="tbbip_success_message" name="tbbip_success_message"><?php echo esc_textarea($success_message); ?></textarea></td>
            </tr>
        </table>
        <?php
    }

    public function render_form_shortcode_meta_box($post) {
        echo '<p><code>[tbb_invoice_form id="' . esc_html($post->ID) . '"]</code></p>';
        echo '<p>' . esc_html__('Add this shortcode to any page or post.', 'tbb-invoice-plugin') . '</p>';
    }

    public function render_invoice_meta_box($post) {
        $meta = get_post_meta($post->ID);
        $invoice_number = $meta['_tbbip_invoice_number'][0] ?? '';
        $status = $meta['_tbbip_status'][0] ?? 'pending';
        $amount = $meta['_tbbip_amount'][0] ?? '';
        $form_id = $meta['_tbbip_form_id'][0] ?? '';
        $customer = [
            'First Name' => $meta['_tbbip_first_name'][0] ?? '',
            'Last Name' => $meta['_tbbip_last_name'][0] ?? '',
            'Address' => $meta['_tbbip_address'][0] ?? '',
            'Business Name' => $meta['_tbbip_business_name'][0] ?? '',
            'Contact Number' => $meta['_tbbip_contact_number'][0] ?? '',
            'Email Address' => $meta['_tbbip_email'][0] ?? '',
        ];
        echo '<div class="tbbip-invoice-grid">';
        echo '<p><strong>' . esc_html__('Invoice Number:', 'tbb-invoice-plugin') . '</strong> ' . esc_html($invoice_number) . '</p>';
        echo '<p><strong>' . esc_html__('Status:', 'tbb-invoice-plugin') . '</strong> ' . esc_html(ucfirst($status)) . '</p>';
        echo '<p><strong>' . esc_html__('Amount:', 'tbb-invoice-plugin') . '</strong> ' . esc_html($amount) . '</p>';
        if ($form_id) {
            echo '<p><strong>' . esc_html__('Source Form:', 'tbb-invoice-plugin') . '</strong> ' . esc_html(get_the_title((int)$form_id)) . '</p>';
        }
        echo '</div>';
        echo '<table class="widefat striped"><tbody>';
        foreach ($customer as $label => $value) {
            echo '<tr><th style="width:220px;">' . esc_html($label) . '</th><td>' . nl2br(esc_html($value)) . '</td></tr>';
        }
        echo '</tbody></table>';

        $resend_url = wp_nonce_url(admin_url('admin-post.php?action=tbbip_invoice_action&invoice_id=' . $post->ID . '&do=resend'), 'tbbip_invoice_action_' . $post->ID);
        $resolve_url = wp_nonce_url(admin_url('admin-post.php?action=tbbip_invoice_action&invoice_id=' . $post->ID . '&do=resolved'), 'tbbip_invoice_action_' . $post->ID);
        $cancel_url = wp_nonce_url(admin_url('admin-post.php?action=tbbip_invoice_action&invoice_id=' . $post->ID . '&do=cancelled'), 'tbbip_invoice_action_' . $post->ID);
        echo '<p style="margin-top:16px;">';
        echo '<a class="button button-primary" href="' . esc_url($resend_url) . '">' . esc_html__('Resend Invoice', 'tbb-invoice-plugin') . '</a> ';
        echo '<a class="button" href="' . esc_url($resolve_url) . '">' . esc_html__('Mark Resolved', 'tbb-invoice-plugin') . '</a> ';
        echo '<a class="button" href="' . esc_url($cancel_url) . '">' . esc_html__('Cancel Invoice', 'tbb-invoice-plugin') . '</a>';
        echo '</p>';
    }

    public function save_form_meta($post_id) {
        if (!isset($_POST['tbbip_form_meta_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['tbbip_form_meta_nonce'])), 'tbbip_form_meta')) {
            return;
        }
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        update_post_meta($post_id, '_tbbip_price', number_format((float)($_POST['tbbip_price'] ?? 0), 2, '.', ''));
        update_post_meta($post_id, '_tbbip_admin_email', sanitize_email(wp_unslash($_POST['tbbip_admin_email'] ?? '')));
        update_post_meta($post_id, '_tbbip_description', sanitize_textarea_field(wp_unslash($_POST['tbbip_description'] ?? '')));
        update_post_meta($post_id, '_tbbip_success_message', sanitize_textarea_field(wp_unslash($_POST['tbbip_success_message'] ?? '')));
    }

    public function render_form_shortcode($atts) {
        $atts = shortcode_atts(['id' => 0], $atts, 'tbb_invoice_form');
        $form_id = absint($atts['id']);
        if (!$form_id || get_post_type($form_id) !== self::FORM_POST_TYPE) {
            return '<div class="tbbip-message tbbip-error">Invalid form ID.</div>';
        }

        $form = get_post($form_id);
        $message = '';
        if (isset($_GET['tbbip_status'])) {
            $status = sanitize_text_field(wp_unslash($_GET['tbbip_status']));
            if ($status === 'success') {
                $message = '<div class="tbbip-message tbbip-success">' . esc_html(get_post_meta($form_id, '_tbbip_success_message', true)) . '</div>';
            } elseif ($status === 'error') {
                $message = '<div class="tbbip-message tbbip-error">There was a problem sending your invoice. Please try again.</div>';
            }
        }

        ob_start();
        echo $message;
        ?>
        <form class="tbbip-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <h3><?php echo esc_html(get_the_title($form)); ?></h3>
            <?php $description = get_post_meta($form_id, '_tbbip_description', true); ?>
            <?php if ($description) : ?>
                <p class="tbbip-description"><?php echo esc_html($description); ?></p>
            <?php endif; ?>
            <input type="hidden" name="action" value="tbbip_submit_form">
            <input type="hidden" name="form_id" value="<?php echo esc_attr($form_id); ?>">
            <?php wp_nonce_field(self::NONCE_ACTION, 'tbbip_nonce'); ?>
            <div class="tbbip-grid">
                <?php echo $this->text_input('first_name', 'First Name*', true); ?>
                <?php echo $this->text_input('last_name', 'Last Name*', true); ?>
                <?php echo $this->textarea_input('address', 'Address*', true); ?>
                <?php echo $this->text_input('business_name', 'Business Name', false); ?>
                <?php echo $this->text_input('contact_number', 'Contact Number*', true); ?>
                <?php echo $this->text_input('email', 'Email Address*', true, 'email'); ?>
            </div>
            <button type="submit" class="tbbip-submit-button">Submit</button>
        </form>
        <?php
        return ob_get_clean();
    }

public function admin_assets($hook) {
    if (
        strpos($hook, 'tbbip') === false &&
        get_post_type() !== self::FORM_POST_TYPE &&
        get_post_type() !== self::INVOICE_POST_TYPE
    ) {
        return;
    }

    wp_register_style('tbbip-admin', false, [], self::VERSION);
    wp_enqueue_style('tbbip-admin');

    $css = '
        .tbbip-dashboard-cards{
            display:grid;
            grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
            gap:16px;
            margin:20px 0;
        }
        .tbbip-card{
            background:#fff;
            border:1px solid #ddd;
            border-radius:10px;
            padding:20px;
            box-shadow:0 1px 2px rgba(0,0,0,.05);
        }
        .tbbip-card h2{
            margin:0 0 8px 0;
            font-size:28px;
            line-height:1.2;
        }
        .tbbip-card p{
            margin:0;
        }
        .tbbip-status{
            display:inline-block;
            padding:4px 8px;
            border-radius:999px;
            font-size:12px;
            font-weight:600;
        }
        .tbbip-status-pending{
            background:#fff7ed;
            color:#9a3412;
        }
        .tbbip-status-resolved{
            background:#ecfdf3;
            color:#166534;
        }
        .tbbip-status-cancelled{
            background:#fef2f2;
            color:#991b1b;
        }
    ';
    wp_add_inline_style('tbbip-admin', $css);
}

public function frontend_assets() {
    wp_register_style('tbbip-frontend', false, [], self::VERSION);
    wp_enqueue_style('tbbip-frontend');

    $css = '
        .tbbip-form{
            max-width:760px;
            margin:20px 0;
            padding:24px;
            background:#fff;
            border:1px solid rgba(0,0,0,.08);
            border-radius:12px;
            box-shadow:0 1px 2px rgba(0,0,0,.04);
        }
        .tbbip-grid{
            display:grid;
            grid-template-columns:1fr 1fr;
            gap:16px;
        }
        .tbbip-field{
            margin:0;
            display:flex;
            flex-direction:column;
        }
        .tbbip-field-full{
            grid-column:1 / -1;
        }
        .tbbip-form label{
            font-weight:600;
            margin-bottom:6px;
        }
        .tbbip-form input,
        .tbbip-form textarea{
            width:100%;
            padding:12px;
            border:1px solid #ccc;
            border-radius:8px;
            box-sizing:border-box;
        }
        .tbbip-submit-button{
            margin-top:18px;
            background:#2271b1;
            color:#fff;
            border:none;
            padding:12px 18px;
            border-radius:8px;
            cursor:pointer;
            font-weight:600;
        }
        .tbbip-message{
            margin:0 0 16px 0;
            padding:12px 14px;
            border-radius:8px;
        }
        .tbbip-success{
            background:#ecfdf3;
            border:1px solid #b7ebc6;
            color:#166534;
        }
        .tbbip-error{
            background:#fff1f2;
            border:1px solid #fecdd3;
            color:#9f1239;
        }
        @media (max-width:700px){
            .tbbip-grid{
                grid-template-columns:1fr;
            }
            .tbbip-field-full{
                grid-column:auto;
            }
        }
    ';
    wp_add_inline_style('tbbip-frontend', $css);
}

    private function text_input($name, $label, $required = false, $type = 'text') {
        ob_start(); ?>
        <p class="tbbip-field">
            <label for="tbbip_<?php echo esc_attr($name); ?>"><?php echo esc_html($label); ?></label>
            <input type="<?php echo esc_attr($type); ?>" id="tbbip_<?php echo esc_attr($name); ?>" name="<?php echo esc_attr($name); ?>" <?php echo $required ? 'required' : ''; ?>>
        </p>
        <?php return ob_get_clean();
    }

    private function textarea_input($name, $label, $required = false) {
        ob_start(); ?>
        <p class="tbbip-field tbbip-field-full">
            <label for="tbbip_<?php echo esc_attr($name); ?>"><?php echo esc_html($label); ?></label>
            <textarea id="tbbip_<?php echo esc_attr($name); ?>" name="<?php echo esc_attr($name); ?>" rows="4" <?php echo $required ? 'required' : ''; ?>></textarea>
        </p>
        <?php return ob_get_clean();
    }
    
    public function handle_form_submission() {
        if (!isset($_POST['tbbip_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['tbbip_nonce'])), self::NONCE_ACTION)) {
            wp_die(__('Security check failed.', 'tbb-invoice-plugin'));
        }

        $form_id = absint($_POST['form_id'] ?? 0);
        if (!$form_id || get_post_type($form_id) !== self::FORM_POST_TYPE) {
            wp_die(__('Invalid form.', 'tbb-invoice-plugin'));
        }

        $data = [
            'first_name' => sanitize_text_field(wp_unslash($_POST['first_name'] ?? '')),
            'last_name' => sanitize_text_field(wp_unslash($_POST['last_name'] ?? '')),
            'address' => sanitize_textarea_field(wp_unslash($_POST['address'] ?? '')),
            'business_name' => sanitize_text_field(wp_unslash($_POST['business_name'] ?? '')),
            'contact_number' => sanitize_text_field(wp_unslash($_POST['contact_number'] ?? '')),
            'email' => sanitize_email(wp_unslash($_POST['email'] ?? '')),
        ];

        foreach (['first_name', 'last_name', 'address', 'contact_number', 'email'] as $required) {
            if (empty($data[$required])) {
                $this->redirect_after_submission($form_id, 'error');
            }
        }

        $invoice_id = $this->create_invoice($form_id, $data);
        $sent = $this->send_invoice_email($invoice_id);

        if ($sent) {
            update_post_meta($invoice_id, '_tbbip_last_sent', current_time('mysql'));
            $this->redirect_after_submission($form_id, 'success');
        }

        $this->redirect_after_submission($form_id, 'error');
    }

    private function redirect_after_submission($form_id, $status) {
        $url = wp_get_referer();
        if (!$url) {
            $url = get_permalink();
        }
        $url = add_query_arg('tbbip_status', $status, $url);
        wp_safe_redirect($url);
        exit;
    }
    private function create_invoice($form_id, $data) {
        $settings = $this->get_settings();
        $price = get_post_meta($form_id, '_tbbip_price', true) ?: $settings['default_price'];
        $invoice_number = $settings['invoice_prefix'] . str_pad((string)time(), 8, '0', STR_PAD_LEFT);

        $invoice_id = wp_insert_post([
            'post_type' => self::INVOICE_POST_TYPE,
            'post_status' => 'publish',
            'post_title' => $invoice_number . ' - ' . $data['first_name'] . ' ' . $data['last_name'],
        ]);

        update_post_meta($invoice_id, '_tbbip_invoice_number', $invoice_number);
        update_post_meta($invoice_id, '_tbbip_status', 'pending');
        update_post_meta($invoice_id, '_tbbip_form_id', $form_id);
        update_post_meta($invoice_id, '_tbbip_amount', number_format((float)$price, 2, '.', ''));
        update_post_meta($invoice_id, '_tbbip_first_name', $data['first_name']);
        update_post_meta($invoice_id, '_tbbip_last_name', $data['last_name']);
        update_post_meta($invoice_id, '_tbbip_address', $data['address']);
        update_post_meta($invoice_id, '_tbbip_business_name', $data['business_name']);
        update_post_meta($invoice_id, '_tbbip_contact_number', $data['contact_number']);
        update_post_meta($invoice_id, '_tbbip_email', $data['email']);
        update_post_meta($invoice_id, '_tbbip_created_at', current_time('mysql'));

        return $invoice_id;
    }

        private function build_invoice_html($invoice_id) {
        $settings = $this->get_settings();
        $invoice_number = get_post_meta($invoice_id, '_tbbip_invoice_number', true);
        $amount = get_post_meta($invoice_id, '_tbbip_amount', true);
        $currency = $settings['currency_symbol'];
        $customer_name = trim(get_post_meta($invoice_id, '_tbbip_first_name', true) . ' ' . get_post_meta($invoice_id, '_tbbip_last_name', true));
        $business_name = get_post_meta($invoice_id, '_tbbip_business_name', true);
        $address = nl2br(esc_html(get_post_meta($invoice_id, '_tbbip_address', true)));
        $contact_number = get_post_meta($invoice_id, '_tbbip_contact_number', true);
        $email = get_post_meta($invoice_id, '_tbbip_email', true);
        $date = mysql2date(get_option('date_format'), get_post_meta($invoice_id, '_tbbip_created_at', true));
        $form_id = (int)get_post_meta($invoice_id, '_tbbip_form_id', true);
        $service = get_the_title($form_id);
        $description = get_post_meta($form_id, '_tbbip_description', true);

        ob_start();
        ?>
        <div style="font-family:Arial,sans-serif;max-width:760px;margin:0 auto;background:#fff;border:1px solid #e5e5e5;">
            <div style="padding:30px;background:<?php echo esc_attr($settings['primary_color']); ?>;color:#fff;">
                <?php if (!empty($settings['logo_url'])) : ?>
                    <p><img src="<?php echo esc_url($settings['logo_url']); ?>" alt="" style="max-height:60px;width:auto;"></p>
                <?php endif; ?>
                <h1 style="margin:0;font-size:28px;"><?php echo esc_html($settings['company_name']); ?></h1>
                <p style="margin:8px 0 0 0;"><?php echo esc_html($settings['email_heading']); ?></p>
            </div>
            <div style="padding:30px;color:<?php echo esc_attr($settings['accent_color']); ?>;">
                <table style="width:100%;border-collapse:collapse;margin-bottom:20px;">
                    <tr>
                        <td><strong>Invoice Number:</strong> <?php echo esc_html($invoice_number); ?></td>
                        <td style="text-align:right;"><strong>Date:</strong> <?php echo esc_html($date); ?></td>
                    </tr>
                </table>
                <table style="width:100%;border-collapse:collapse;margin-bottom:24px;">
                    <tr>
                        <td style="vertical-align:top;width:50%;padding-right:12px;">
                            <h3 style="margin:0 0 8px 0;">From</h3>
                            <div><?php echo esc_html($settings['company_name']); ?></div>
                            <div><?php echo nl2br(esc_html($settings['company_address'])); ?></div>
                            <div><?php echo esc_html($settings['company_phone']); ?></div>
                            <div><?php echo esc_html($settings['company_email']); ?></div>
                        </td>
                        <td style="vertical-align:top;width:50%;padding-left:12px;">
                            <h3 style="margin:0 0 8px 0;">Bill To</h3>
                            <div><?php echo esc_html($customer_name); ?></div>
                            <?php if ($business_name) : ?><div><?php echo esc_html($business_name); ?></div><?php endif; ?>
                            <div><?php echo $address; ?></div>
                            <div><?php echo esc_html($contact_number); ?></div>
                            <div><?php echo esc_html($email); ?></div>
                        </td>
                    </tr>
                </table>
                <table style="width:100%;border-collapse:collapse;border:1px solid #ddd;margin-bottom:24px;">
                    <thead>
                        <tr>
                            <th style="text-align:left;padding:12px;border-bottom:1px solid #ddd;background:#f8f8f8;">Service</th>
                            <th style="text-align:left;padding:12px;border-bottom:1px solid #ddd;background:#f8f8f8;">Description</th>
                            <th style="text-align:right;padding:12px;border-bottom:1px solid #ddd;background:#f8f8f8;">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td style="padding:12px;border-bottom:1px solid #eee;"><?php echo esc_html($service); ?></td>
                            <td style="padding:12px;border-bottom:1px solid #eee;"><?php echo esc_html($description); ?></td>
                            <td style="padding:12px;border-bottom:1px solid #eee;text-align:right;"><?php echo esc_html($currency . number_format((float)$amount, 2)); ?></td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="2" style="text-align:right;padding:12px;">Total</th>
                            <th style="text-align:right;padding:12px;"><?php echo esc_html($currency . number_format((float)$amount, 2)); ?></th>
                        </tr>
                    </tfoot>
                </table>
                <?php if (!empty($settings['invoice_notes'])) : ?>
                    <p><strong>Notes:</strong><br><?php echo nl2br(esc_html($settings['invoice_notes'])); ?></p>
                <?php endif; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    private function send_invoice_email($invoice_id) {
        $settings = $this->get_settings();
        $form_id = (int)get_post_meta($invoice_id, '_tbbip_form_id', true);
        $customer_email = get_post_meta($invoice_id, '_tbbip_email', true);
        $admin_email = get_post_meta($form_id, '_tbbip_admin_email', true) ?: $settings['admin_email'];
        $subject = $settings['email_subject'] . ' #' . get_post_meta($invoice_id, '_tbbip_invoice_number', true);
        $body = $this->build_invoice_html($invoice_id);
        $headers = [
            'Content-Type: text/html; charset=UTF-8',
        ];

        $sent_customer = wp_mail($customer_email, $subject, $body, $headers);
        $sent_admin = wp_mail($admin_email, '[Admin Copy] ' . $subject, $body, $headers);
        return $sent_customer && $sent_admin;
    }

    public function form_columns($columns) {
        $columns['price'] = __('Price', 'tbb-invoice-plugin');
        $columns['shortcode'] = __('Shortcode', 'tbb-invoice-plugin');
        return $columns;
    }

    public function render_form_columns($column, $post_id) {
        if ($column === 'price') {
            echo esc_html($this->get_settings()['currency_symbol'] . number_format((float)get_post_meta($post_id, '_tbbip_price', true), 2));
        }
        if ($column === 'shortcode') {
            echo '<code>[tbb_invoice_form id="' . esc_html($post_id) . '"]</code>';
        }
    }

    public function invoice_columns($columns) {
        unset($columns['date']);
        $columns['invoice_number'] = __('Invoice #', 'tbb-invoice-plugin');
        $columns['customer_email'] = __('Customer', 'tbb-invoice-plugin');
        $columns['amount'] = __('Amount', 'tbb-invoice-plugin');
        $columns['status'] = __('Status', 'tbb-invoice-plugin');
        $columns['last_sent'] = __('Last Sent', 'tbb-invoice-plugin');
        $columns['date'] = __('Created', 'tbb-invoice-plugin');
        return $columns;
    }

    public function render_invoice_columns($column, $post_id) {
        switch ($column) {
            case 'invoice_number':
                echo esc_html(get_post_meta($post_id, '_tbbip_invoice_number', true));
                break;
            case 'customer_email':
                echo esc_html(get_post_meta($post_id, '_tbbip_email', true));
                break;
            case 'amount':
                echo esc_html($this->get_settings()['currency_symbol'] . number_format((float)get_post_meta($post_id, '_tbbip_amount', true), 2));
                break;
            case 'status':
                $status = get_post_meta($post_id, '_tbbip_status', true) ?: 'pending';
                echo '<span class="tbbip-status tbbip-status-' . esc_attr($status) . '">' . esc_html(ucfirst($status)) . '</span>';
                break;
            case 'last_sent':
                echo esc_html(get_post_meta($post_id, '_tbbip_last_sent', true) ?: '—');
                break;
        }
    }

    public function invoice_row_actions($actions, $post) {
        if ($post->post_type !== self::INVOICE_POST_TYPE) {
            return $actions;
        }
        $base = admin_url('admin-post.php?action=tbbip_invoice_action&invoice_id=' . $post->ID . '&do=');
        $actions['tbbip_resend'] = '<a href="' . esc_url(wp_nonce_url($base . 'resend', 'tbbip_invoice_action_' . $post->ID)) . '">Resend</a>';
        $actions['tbbip_resolved'] = '<a href="' . esc_url(wp_nonce_url($base . 'resolved', 'tbbip_invoice_action_' . $post->ID)) . '">Mark Resolved</a>';
        $actions['tbbip_cancelled'] = '<a href="' . esc_url(wp_nonce_url($base . 'cancelled', 'tbbip_invoice_action_' . $post->ID)) . '">Cancel</a>';
        return $actions;
    }

    public function handle_invoice_action() {
        if (!current_user_can('manage_options')) {
            wp_die(__('Permission denied.', 'tbb-invoice-plugin'));
        }

        $invoice_id = absint($_GET['invoice_id'] ?? 0);
        $action = sanitize_text_field(wp_unslash($_GET['do'] ?? ''));
        if (!$invoice_id || get_post_type($invoice_id) !== self::INVOICE_POST_TYPE) {
            wp_die(__('Invalid invoice.', 'tbb-invoice-plugin'));
        }
        check_admin_referer('tbbip_invoice_action_' . $invoice_id);

        if ($action === 'resend') {
            $this->send_invoice_email($invoice_id);
            update_post_meta($invoice_id, '_tbbip_last_sent', current_time('mysql'));
        }

        if (in_array($action, ['pending', 'resolved', 'cancelled'], true)) {
            update_post_meta($invoice_id, '_tbbip_status', $action);
        }

        wp_safe_redirect(admin_url('edit.php?post_type=' . self::INVOICE_POST_TYPE));
        exit;
    }

    public function invoice_filter_dropdown() {
        global $typenow;
        if ($typenow !== self::INVOICE_POST_TYPE) {
            return;
        }
        $current = sanitize_text_field($_GET['tbbip_status_filter'] ?? '');
        ?>
        <select name="tbbip_status_filter">
            <option value=""><?php esc_html_e('All statuses', 'tbb-invoice-plugin'); ?></option>
            <option value="pending" <?php selected($current, 'pending'); ?>><?php esc_html_e('Pending', 'tbb-invoice-plugin'); ?></option>
            <option value="resolved" <?php selected($current, 'resolved'); ?>><?php esc_html_e('Resolved', 'tbb-invoice-plugin'); ?></option>
            <option value="cancelled" <?php selected($current, 'cancelled'); ?>><?php esc_html_e('Cancelled', 'tbb-invoice-plugin'); ?></option>
        </select>
        <?php
    }

    public function filter_invoices_by_status($query) {
        global $pagenow;
        if (!is_admin() || $pagenow !== 'edit.php' || !$query->is_main_query()) {
            return;
        }
        if (($query->get('post_type')) !== self::INVOICE_POST_TYPE) {
            return;
        }
        $status = sanitize_text_field($_GET['tbbip_status_filter'] ?? '');
        if ($status) {
            $query->set('meta_query', [[
                'key' => '_tbbip_status',
                'value' => $status,
            ]]);
        }
    }

    public function render_dashboard_page() {
        $invoice_query = new WP_Query([
            'post_type' => self::INVOICE_POST_TYPE,
            'posts_per_page' => -1,
            'post_status' => 'publish',
            'fields' => 'ids',
        ]);
        $invoices = $invoice_query->posts;
        $totals = [
            'pending' => 0,
            'resolved' => 0,
            'cancelled' => 0,
            'total_value' => 0,
        ];
        foreach ($invoices as $invoice_id) {
            $status = get_post_meta($invoice_id, '_tbbip_status', true) ?: 'pending';
            if (isset($totals[$status])) {
                $totals[$status]++;
            }
            $totals['total_value'] += (float)get_post_meta($invoice_id, '_tbbip_amount', true);
        }
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Invoice Dashboard', 'tbb-invoice-plugin'); ?></h1>
            <div class="tbbip-dashboard-cards">
                <div class="tbbip-card"><h2><?php echo esc_html(count($invoices)); ?></h2><p><?php esc_html_e('Total invoices', 'tbb-invoice-plugin'); ?></p></div>
                <div class="tbbip-card"><h2><?php echo esc_html($totals['pending']); ?></h2><p><?php esc_html_e('Pending', 'tbb-invoice-plugin'); ?></p></div>
                <div class="tbbip-card"><h2><?php echo esc_html($totals['resolved']); ?></h2><p><?php esc_html_e('Resolved', 'tbb-invoice-plugin'); ?></p></div>
                <div class="tbbip-card"><h2><?php echo esc_html($this->get_settings()['currency_symbol'] . number_format($totals['total_value'], 2)); ?></h2><p><?php esc_html_e('Total invoice value', 'tbb-invoice-plugin'); ?></p></div>
            </div>
            <p>
                <a class="button button-primary" href="<?php echo esc_url(admin_url('post-new.php?post_type=' . self::FORM_POST_TYPE)); ?>"><?php esc_html_e('Create New Form', 'tbb-invoice-plugin'); ?></a>
                <a class="button" href="<?php echo esc_url(admin_url('edit.php?post_type=' . self::INVOICE_POST_TYPE)); ?>"><?php esc_html_e('View Invoices', 'tbb-invoice-plugin'); ?></a>
                <a class="button" href="<?php echo esc_url(admin_url('admin.php?page=tbbip-settings')); ?>"><?php esc_html_e('Plugin Settings', 'tbb-invoice-plugin'); ?></a>
            </p>
        </div>
        <?php
    }

    public function render_settings_page() {
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Invoice Plugin Settings', 'tbb-invoice-plugin'); ?></h1>
            <form method="post" action="options.php">
                <?php
                settings_fields('tbbip_settings_group');
                do_settings_sections('tbbip-settings');
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }
}

register_activation_hook(__FILE__, ['TBB_Invoice_Plugin', 'activate']);
register_deactivation_hook(__FILE__, ['TBB_Invoice_Plugin', 'deactivate']);
new TBB_Invoice_Plugin();