<div class="mp_wrapper">
  <h3 class="mpca-fat-bottom">
    <?php printf(__('Corporate account for %s', 'memberpress-corporate'), $owner_name); ?>
  </h3>

  <div id="mpca_sub_accounts_used" class="mpca-fat-bottom">
    <h4>
      <?php printf(__('%1$s of %2$s Sub Accounts Used', 'memberpress-corporate'), $ca->num_sub_accounts_used(), $ca->num_sub_accounts); ?>
    </h4>
  </div>

  <?php MeprView::render('/shared/errors', compact('errors','message')); ?>

  <?php if ( $active_sub ) { ?>
    <div id="mpca-add-sub-user" class="mpca-fat-bottom">

      <?php
        // Checkbox state for welcome email
        $sub_welcome_checked = isset($_POST['action']) ? isset($_POST['userdata']['welcome']) : false;

        // Which form variant is running? ('add', 'edit_email', 'import', etc.)
        // FIXED: actually store the string, not a bool
        $manage_sub_accounts_form = isset($_POST['manage_sub_accounts_form']) ? $_POST['manage_sub_accounts_form'] : false;

        $mpca_class = 'mpca-hidden';

        $form_data = array(
          'user_login'  => '',
          'user_email'  => '',
          'first_name'  => '',
          'last_name'   => '',
          'sub_role'    => '',  // NEW: selected Teacher/Parent
        );

        // 1) ROLE ASSIGNMENT (new + existing users) – only when ADD, no errors
        if (
          $manage_sub_accounts_form === 'add' &&
          empty( $errors ) &&
          ! empty( $_POST['userdata']['sub_role'] ) &&
          isset( $_POST['action'] ) &&
          $_POST['action'] === 'manage_sub_accounts'
        ) {
          $sub_role      = sanitize_key( $_POST['userdata']['sub_role'] );
          $allowed_roles = array( 'teacher', 'parents' );

          if ( in_array( $sub_role, $allowed_roles, true ) ) {
            $role_target_user = null;

            // If an existing username was provided, use that
            if ( ! empty( $_POST['userdata']['existing_login'] ) ) {
              $existing_login = sanitize_text_field( wp_unslash( $_POST['userdata']['existing_login'] ) );
              // Try by login first
              $role_target_user = get_user_by( 'login', $existing_login );
              // If not found and it looks like email, try email
              if ( ! $role_target_user && is_email( $existing_login ) ) {
                $role_target_user = get_user_by( 'email', $existing_login );
              }
            } else {
              // New user path – look up just-created user by email
              if ( ! empty( $_POST['userdata']['user_email'] ) ) {
                $email = sanitize_email( $_POST['userdata']['user_email'] );
                if ( $email ) {
                  $role_target_user = get_user_by( 'email', $email );
                }
              }
            }

            if ( $role_target_user instanceof WP_User ) {
              $role_target_user->add_role( $sub_role );
            }
          }
        }

        // 2) If ADD had errors, keep form open and repopulate fields
        if ( $manage_sub_accounts_form === 'add' && ! empty( $errors ) ) {
          $mpca_class = '';
          if ( isset( $_POST['userdata'] ) && is_array( $_POST['userdata'] ) ) {
            $form_data['user_login'] = isset($_POST['userdata']['user_login']) ? $_POST['userdata']['user_login'] : '';
            $form_data['user_email'] = isset($_POST['userdata']['user_email']) ? $_POST['userdata']['user_email'] : '';
            $form_data['first_name'] = isset($_POST['userdata']['first_name']) ? $_POST['userdata']['first_name'] : '';
            $form_data['last_name']  = isset($_POST['userdata']['last_name'])  ? $_POST['userdata']['last_name']  : '';
            $form_data['sub_role']   = isset($_POST['userdata']['sub_role'])   ? $_POST['userdata']['sub_role']   : '';
            $form_data = wp_unslash( $form_data );
          }
        }
        // 3) Inline email edit handler
        elseif ( $manage_sub_accounts_form === 'edit_email' ) {
          $user_id   = isset($_POST['user_id'])   ? intval($_POST['user_id'])   : 0;
          $new_email = isset($_POST['new_email']) ? sanitize_email($_POST['new_email']) : '';

          if ( empty( $new_email ) ) {
            $errors[] = __('Email cannot be empty.', 'memberpress-corporate');
          } elseif ( email_exists( $new_email ) && intval( email_exists( $new_email ) ) !== $user_id ) {
            $errors[] = __('That email address is already in use.', 'memberpress-corporate');
          } else {
            $result = wp_update_user(
              array(
                'ID'         => $user_id,
                'user_email' => $new_email,
              )
            );
            if ( is_wp_error( $result ) ) {
              $errors[] = $result->get_error_message();
            } else {
              $message = __('Email updated successfully.', 'memberpress-corporate');
            }
          }
        }
      ?>

      <?php if ( $ca->num_sub_accounts > $ca->num_sub_accounts_used() ) : ?>
        <button id="mpca-add-sub-user-btn" class="mpca-fat-bottom" type="button">
          <?php _e('Add Sub Account', 'memberpress-corporate'); ?>
        </button>
      <?php endif; ?>

      <form action="" method="post" id="mpca-add-sub-user-form" class="<?php echo esc_attr( $mpca_class ); ?> sub_accounts_form">
        <input type="hidden" name="action" value="manage_sub_accounts" />
        <input type="hidden" name="manage_sub_accounts_form" value="add" />
        <input type="hidden" name="mepr_product_id" value="<?php echo esc_attr( $product_id ); ?>" />

        <div class="main_row">
          <div class="mp-form-row">
            <label><?php _e('Existing Username', 'memberpress-corporate'); ?></label>
            <?php if ( MeprUtils::is_mepr_admin() ) : ?>
              <input value="" type="text" name="userdata[existing_login]" class="mepr_suggest_user" placeholder="<?php _e('Begin Typing Name', 'memberpress-corporate'); ?>" />
            <?php else : ?>
              <input value="" type="text" name="userdata[existing_login]" />
            <?php endif; ?>
          </div>

          <label>
            <span><?php echo '- '; _e('OR', 'memberpress-corporate'); echo ' -'; ?></span>
          </label>

          <div class="mp-form-row">
            <?php if ( ! $mepr_options->username_is_email ) : ?>
              <label><?php _e('Username', 'memberpress-corporate'); ?></label>
              <input id="" type="text" name="userdata[user_login]" value="<?php echo esc_attr( $form_data['user_login'] ); ?>" />
            <?php endif; ?>
          </div>
        </div>

        <div class="mp-form-row">
          <label><?php _e('Email', 'memberpress-corporate'); ?></label>
          <input id="" type="text" name="userdata[user_email]" value="<?php echo esc_attr( $form_data['user_email'] ); ?>" />
        </div>

        <div class="main_row">
          <?php if ( $mepr_options->show_fname_lname ) : ?>
            <div class="mp-form-row">
              <label><?php _e('First Name', 'memberpress-corporate'); ?></label>
              <input id="" type="text" name="userdata[first_name]" value="<?php echo esc_attr( $form_data['first_name'] ); ?>" />
            </div>

            <div class="mp-form-row">
              <label><?php _e('Last Name', 'memberpress-corporate'); ?></label>
              <input id="" type="text" name="userdata[last_name]" value="<?php echo esc_attr( $form_data['last_name'] ); ?>" />
            </div>
          <?php endif; ?>
        </div>

        <!-- Role dropdown: Teacher / Parent -->
        <div class="mp-form-row">
          <label><?php _e('Role', 'memberpress-corporate'); ?></label>
          <select name="userdata[sub_role]">
            <option value=""><?php _e('Select role', 'memberpress-corporate'); ?></option>
            <option value="teacher" <?php selected( $form_data['sub_role'], 'teacher' ); ?>>
              <?php _e('Teacher', 'memberpress-corporate'); ?>
            </option>
            <option value="parents" <?php selected( $form_data['sub_role'], 'parents' ); ?>>
              <?php _e('Parent', 'memberpress-corporate'); ?>
            </option>
          </select>
        </div>

        <div class="mp-form-row">
          <label class="checkboxe_input">
            <input type="checkbox" name="userdata[welcome]" <?php checked( $sub_welcome_checked ); ?> />
            <span><?php _e('Send NEW members the welcome email', 'memberpress-corporate'); ?></span>
          </label>
        </div>

        <div class="mp-form-row">
          <?php MeprHooks::do_action('mepr-user-signup-fields'); ?>
        </div>

        <input class="mpca-fat-top" type="submit" value="<?php _e('Submit', 'memberpress-corporate'); ?>" />
      </form>
    </div>
  <?php } // end if active_sub ?>

  <div class="mpca-search mpca-fat-bottom">
    <input
      id="mpca_sub_account_search"
      type="text"
      placeholder="<?php _e('Search Sub Accounts...', 'memberpress-corporate'); ?>"
      value="<?php echo esc_attr( $search ); ?>" />
  </div>

  <?php if ( ! empty( $sub_accounts ) ) : ?>
    <?php $alt = false; ?>

    <div class="mpca-sub-account-page-info">
      <?php printf(__('Page %1$s of %2$s (%3$s Sub Accounts)', 'memberpress-corporate'), $currpage, $total_pages, $total_sub_accounts); ?>
    </div>

    <div class="mpca-table-overflow">
      <?php if ( ! empty( $message ) ) : ?>
        <div class="mepr_updated"><?php echo esc_html( $message ); ?></div>
      <?php endif; ?>

      <table id="mpca-sub-accounts-table" class="mepr-account-table">
        <thead>
          <tr>
            <th><?php _ex('Username', 'ui', 'memberpress-corporate'); ?></th>
            <th><?php _ex('Email', 'ui', 'memberpress-corporate'); ?></th>
            <th><?php _ex('First Name', 'ui', 'memberpress-corporate'); ?></th>
            <th><?php _ex('Last Name', 'ui', 'memberpress-corporate'); ?></th>
            <th> </th>
            <th><?php _ex('Role', 'ui', 'memberpress-corporate'); ?></th>
            <?php do_action('mpca-sub-accounts-th', $mepr_current_user, $sub_accounts); ?>
            <th><?php _ex('Login activity', 'ui', 'memberpress-corporate'); ?></th>
          </tr>
        </thead>
        <tbody>
          <?php
          // Activity helper
          if ( ! function_exists( 'tbb_get_user_activity_page_url' ) ) {
            function tbb_get_user_activity_page_url() {
              $pages = get_pages(
                array(
                  'meta_key'   => '_wp_page_template',
                  'meta_value' => 'template-user-activity.php',
                  'number'     => 1,
                )
              );
              if ( ! empty( $pages ) ) {
                return get_permalink( $pages[0]->ID );
              }
              return home_url( '/user-activity-log/' );
            }
          }

          $activity_tracker   = class_exists( 'TBB_Login_Activity_Tracker' ) ? TBB_Login_Activity_Tracker::instance() : null;
          $activity_page_link = tbb_get_user_activity_page_url();

          foreach ( $sub_accounts as $sa ) :
            $user      = new MeprUser( $sa->ID );
            $user_id   = $sa->ID;
            $user_meta = get_userdata( $user_id );
            $user_roles = $user_meta ? (array) $user_meta->roles : array();
          ?>
            <tr id="mpca-sub-accounts-row-<?php echo $sa->ID; ?>" class="mpca-sub-accounts-row <?php echo ( isset( $alt ) && ! $alt ) ? 'mepr-alt-row' : ''; ?>">
              <td><?php echo esc_html( $sa->user_login ); ?></td>

              <td>
                <form method="post" class="mpca-edit-email-form" style="display:flex; gap:4px; align-items:center;">
                  <input type="hidden" name="action" value="manage_sub_accounts" />
                  <input type="hidden" name="manage_sub_accounts_form" value="edit_email" />
                  <input type="hidden" name="user_id" value="<?php echo esc_attr( $sa->ID ); ?>" />
                  <input type="email" name="new_email" value="<?php echo esc_attr( $sa->user_email ); ?>" style="width: 180px; font-size:12px; padding:2px 4px;" />
                  <input type="submit" value="<?php esc_attr_e('Save', 'memberpress-corporate'); ?>" style="font-size:12px; padding:2px 6px;" />
                </form>
              </td>

              <td><?php echo esc_html( $sa->first_name ); ?></td>
              <td><?php echo esc_html( $sa->last_name ); ?></td>

              <td>
                <a href="" data-ca="<?php echo esc_attr( $ca->id ); ?>" data-sa="<?php echo esc_attr( $sa->ID ); ?>" class="mpca-remove-sub-account">
                  <svg width="24px" height="24px" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M6 7V18C6 19.1046 6.89543 20 8 20H16C17.1046 20 18 19.1046 18 18V7M6 7H5M6 7H8M18 7H19M18 7H16M10 11V16M14 11V16M8 7V5C8 3.89543 8.89543 3 10 3H14C15.1046 3 16 3.89543 16 5V7M8 7H16" stroke="red" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                  </svg>
                </a>
                <?php do_action('mpca-sub-accounts-links', $mepr_current_user, $ca, $sa); ?>
              </td>

              <td>
                <?php
                  if ( in_array( 'teacher', $user_roles, true ) ) {
                    echo 'Teacher';
                  }
                  if ( in_array( 'parents', $user_roles, true ) ) {
                    echo 'Parents';
                  }
                ?>
              </td>

              <?php do_action('mpca-sub-accounts-td', $mepr_current_user, $sa); ?>

              <?php
                $login_count    = 0;
                $latest_session = null;

                if ( $activity_tracker ) {
                  $user_stats   = $activity_tracker->get_user_stats( $user_id );
                  $login_count  = isset( $user_stats['total_logins'] ) ? (int) $user_stats['total_logins'] : 0;
                  $sessions     = $activity_tracker->get_user_sessions(
                    $user_id,
                    array(
                      'limit' => 1,
                      'order' => 'DESC',
                    )
                  );
                  $latest_session = ! empty( $sessions ) ? $sessions[0] : null;
                }

                if ( $login_count > 0 && $activity_page_link ) {
                  $is_active      = $latest_session && empty( $latest_session->logout_time );
                  $last_login_raw = $latest_session ? $latest_session->login_time : null;
                  $last_login_ago = $last_login_raw ? human_time_diff( strtotime( $last_login_raw ), current_time( 'timestamp' ) ) : '';
                  $activity_url   = add_query_arg(
                    array(
                      'user' => base64_encode( $user_id ),
                    ),
                    $activity_page_link
                  );
              ?>
                <td style="text-align: center;">
                  <a href="<?php echo esc_url( $activity_url ); ?>"
                     class="mpca-sub-accounts-button mpca-sub-accounts-button-light"
                     style="text-decoration: none; display: inline-block; margin-bottom: 5px;">
                    📊 <?php echo esc_html( $login_count ); ?> Login<?php echo $login_count !== 1 ? 's' : ''; ?>
                  </a>
                  <?php if ( $is_active ) : ?>
                    <br><small style="color: #00a32a; font-weight: 600; display: inline-block;">● Online Now</small>
                  <?php elseif ( $last_login_ago ) : ?>
                    <br><small style="color: #666; display: inline-block;">
                      Last: <?php echo esc_html( $last_login_ago ); ?> ago
                    </small>
                  <?php endif; ?>
                </td>
              <?php } else { ?>
                <td style="text-align: center;">
                  <em style="color: #999; font-size: 12px;">No logins yet</em>
                </td>
              <?php } ?>
            </tr>
          <?php
            $alt = ! $alt;
          endforeach;
          do_action( 'mpca-sub-accounts-table', $mepr_current_user, $sub_accounts );
          ?>
        </tbody>
      </table>
    </div>

    <br/>

    <div id="mepr-sub-account-paging">
      <?php $sub_account_search = ! empty( $search ) ? "&search={$search}" : ''; ?>

      <?php if ( $prev_page ) : ?>
        <a href="<?php echo esc_url( "{$account_url}{$delim}action=manage_sub_accounts&ca={$ca->uuid}&currpage={$prev_page}{$sub_account_search}" ); ?>">
          &lt;&lt; <?php _ex('Previous Page', 'ui', 'memberpress-corporate'); ?>
        </a>
      <?php endif; ?>

      <?php if ( $next_page ) : ?>
        <a href="<?php echo esc_url( "{$account_url}{$delim}action=manage_sub_accounts&ca={$ca->uuid}&currpage={$next_page}{$sub_account_search}" ); ?>" style="float:right;">
          <?php _ex('Next Page', 'ui', 'memberpress-corporate'); ?> &gt;&gt;
        </a>
      <?php endif; ?>
    </div>

    <div style="clear:both">&nbsp;</div>

  <?php else : ?>

    <?php _ex('You have no sub accounts to display.', 'ui', 'memberpress-corporate'); ?>

  <?php endif; ?>

  <div id="mpca_export_sub_accounts" class="mpca-fat-bottom">
    <a href="<?php echo esc_url( $ca->export_url() ); ?>">
      <?php _e('Export Sub Accounts', 'memberpress-corporate'); ?>
    </a>
  </div>

  <?php if ( $active_sub ) { ?>
    <div id="mpca_signup_url" class="mpca-fat-bottom">
      <h4><?php _e('Signup URL', 'memberpress-corporate'); ?></h4>
      <p><?php _e('People signing up with this link will be automatically added to your account', 'memberpress-corporate'); ?></p>

      <?php $app_helper->clipboard_input( $ca->signup_url(), '', 'mpca-20' ); ?>
    </div>

    <?php do_action( 'mpca_after_signup_url', $ca ); ?>
  <?php } ?>

  <?php if ( $active_sub && $ca->num_sub_accounts > $ca->num_sub_accounts_used() && defined( 'MPCA_IMPORTERS_PATH' ) === true ) : ?>
    <div id="mpca_import_sub_accounts">
      <h4><?php _e('Import Sub Accounts via CSV', 'memberpress-corporate'); ?></h4>
      <div><small><em><?php _e('(Maximum 200 Sub Accounts per CSV file)', 'memberpress-corporate'); ?></em></small></div>

      <?php
        $csv_notice_checked  = isset($_POST['action']) ? isset($_POST['notice'])  : true;
        $csv_welcome_checked = isset($_POST['action']) ? isset($_POST['welcome']) : false;
      ?>

      <form action="" method="post" enctype="multipart/form-data">
        <input type="hidden" name="action" value="manage_sub_accounts" />
        <input type="hidden" name="manage_sub_accounts_form" value="import" />
        <input type="hidden" name="ca" value="<?php echo esc_attr( $ca->uuid ); ?>" />
        <input type="hidden" name="mepr_product_id" value="<?php echo esc_attr( $product_id ); ?>" />

        <br/>
        <input type="checkbox" name="notice" <?php checked( $csv_notice_checked ); ?> />
        <?php _e('Send NEW members a password reset link (does not email existing members)', 'memberpress-corporate'); ?>
        <br/>
        <input type="checkbox" name="welcome" <?php checked( $csv_welcome_checked ); ?> />
        <?php _e('Send NEW members the welcome email if they haven\'t received it already for the membership.', 'memberpress-corporate'); ?>
        <br/>
        <?php MeprHooks::do_action('mepr-user-signup-fields'); ?>
        <br/><br/>
        <input type="file" name="mpca_sub_accounts_csv" id="mpca_sub_accounts_csv">
        <input type="submit" value="<?php _e('Upload CSV', 'memberpress-corporate'); ?>" name="submit">
        <span class="mpca-loading-gif" style="display: none;">
          <img src="<?php echo esc_url( admin_url('images/loading.gif') ); ?>" />
          <em><?php _e('Importing sub accounts...', 'memberpress-corporate'); ?></em>
        </span>
      </form>
    </div>
  <?php endif; ?>

  <?php do_action( 'mpca-restrictions' ); ?>
</div>
