<?php
/**
 * Plugin Name: BippyChat Live Chat with Telegram
 * Plugin URI:  https://bippychat.com/integrations/wordpress
 * Description: Connect BippyChat online live chat widget to your WordPress & WooCommerce website. Reply to visitors directly from Telegram.
 * Version:     1.0.0
 * Author:      BippyChat
 * Author URI:  https://bippychat.com
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: bippychat
 * Domain Path: /languages
 * Requires at least: 5.0
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

define( 'BIPPYCHAT_VERSION', '1.0.0' );
define( 'BIPPYCHAT_DOMAIN', 'bippychat.com' );

/**
 * Register settings and sanitize inputs
 */
add_action( 'admin_init', 'bippychat_register_settings' );
function bippychat_register_settings() {
    register_setting( 'bippychat_settings_group', 'bippychat_site_id', array(
        'type'              => 'string',
        'sanitize_callback' => 'bippychat_sanitize_site_id',
        'default'           => '',
    ) );

    register_setting( 'bippychat_settings_group', 'bippychat_enabled', array(
        'type'              => 'string',
        'sanitize_callback' => 'bippychat_sanitize_checkbox',
        'default'           => '1',
    ) );

    register_setting( 'bippychat_settings_group', 'bippychat_hide_for_admin', array(
        'type'              => 'string',
        'sanitize_callback' => 'bippychat_sanitize_checkbox',
        'default'           => '0',
    ) );
}

/**
 * Smart sanitizer: accepts raw token, full script tag, or URL,
 * and extracts only the clean uid token.
 */
function bippychat_sanitize_site_id( $input ) {
    if ( empty( $input ) ) {
        return '';
    }

    $input = trim( (string) $input );

    // If full script or URL was pasted, extract uid parameter
    if ( preg_match( '/[?&]uid=([a-zA-Z0-9_\-]+)/', $input, $matches ) ) {
        return sanitize_text_field( $matches[1] );
    }

    // Strip any HTML tags and keep alphanumeric, dashes, and underscores
    $clean = preg_replace( '/[^a-zA-Z0-9_\-]/', '', $input );
    return sanitize_text_field( $clean );
}

function bippychat_sanitize_checkbox( $input ) {
    return ( $input === '1' || $input === 1 || $input === true || $input === 'on' ) ? '1' : '0';
}

/**
 * Add admin menu item with custom brand logo
 */
add_action( 'admin_menu', 'bippychat_add_admin_menu' );
function bippychat_add_admin_menu() {
    $icon_url = plugins_url( 'assets/logo.svg', __FILE__ );

    add_menu_page(
        'BippyChat',
        'BippyChat',
        'manage_options',
        'bippychat',
        'bippychat_render_settings_page',
        $icon_url,
        85
    );
}

/**
 * Enqueue custom admin styles
 */
add_action( 'admin_enqueue_scripts', 'bippychat_admin_enqueue_styles' );
function bippychat_admin_enqueue_styles() {
    wp_enqueue_style(
        'bippychat-admin',
        plugins_url( 'assets/admin.css', __FILE__ ),
        array(),
        BIPPYCHAT_VERSION
    );
}

/**
 * Add settings shortcut link to the Plugins list table
 */
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'bippychat_action_links' );
function bippychat_action_links( $links ) {
    $settings_link = '<a href="' . esc_url( admin_url( 'admin.php?page=bippychat' ) ) . '">' . esc_html__( 'Settings', 'bippychat' ) . '</a>';
    array_unshift( $links, $settings_link );
    return $links;
}

/**
 * Enqueue BippyChat widget script in frontend footer
 */
add_action( 'wp_enqueue_scripts', 'bippychat_enqueue_widget' );
function bippychat_enqueue_widget() {
    if ( is_admin() ) {
        return;
    }

    $enabled = get_option( 'bippychat_enabled', '1' );
    if ( '1' !== $enabled ) {
        return;
    }

    $site_id = get_option( 'bippychat_site_id', '' );
    if ( empty( $site_id ) ) {
        return;
    }

    $hide_admin = get_option( 'bippychat_hide_for_admin', '0' );
    if ( '1' === $hide_admin && current_user_can( 'manage_options' ) ) {
        return;
    }

    $domain = apply_filters( 'bippychat_service_domain', BIPPYCHAT_DOMAIN );
    $widget_url = 'https://' . $domain . '/widget.js?uid=' . rawurlencode( $site_id );

    wp_enqueue_script(
        'bippychat-widget',
        $widget_url,
        array(),
        BIPPYCHAT_VERSION,
        array(
            'in_footer' => true,
            'strategy'  => 'async',
        )
    );
}

/**
 * Ensure async loading attribute for BippyChat widget script tag
 *
 * @param string $tag    The script tag for the enqueued script.
 * @param string $handle The script handle.
 * @return string Modified script tag.
 */
add_filter( 'script_loader_tag', 'bippychat_add_async_attribute', 10, 2 );
function bippychat_add_async_attribute( $tag, $handle ) {
    if ( 'bippychat-widget' === $handle && false === strpos( $tag, ' async' ) ) {
        return str_replace( ' src', ' async src', $tag );
    }
    return $tag;
}

/**
 * Render Settings Page in WP Admin with Telegram Mini App Dark Design
 */
function bippychat_render_settings_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $site_id    = get_option( 'bippychat_site_id', '' );
    $enabled    = get_option( 'bippychat_enabled', '1' );
    $hide_admin = get_option( 'bippychat_hide_for_admin', '0' );
    $is_active  = ! empty( $site_id ) && $enabled === '1';
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Safe read of core options.php redirect parameter.
    $is_saved   = ! empty( $_GET['settings-updated'] );
    $logo_url   = plugins_url( 'assets/logo.svg', __FILE__ );
    ?>
    <div class="bippy-wrap">
      <div class="bippy-container">

        <!-- Top Header & Branding -->
        <div class="bippy-header">
          <div class="bippy-brand">
            <div class="bippy-logo-wrap">
              <img src="<?php echo esc_url( $logo_url ); ?>" alt="BippyChat" class="bippy-logo-img">
            </div>
            <div>
              <div class="bippy-title-row">
                <h1 class="bippy-title">BippyChat</h1>
                <span class="bippy-badge-ver">v<?php echo esc_html( BIPPYCHAT_VERSION ); ?></span>
              </div>
              <p class="bippy-subtitle">
                <?php esc_html_e( 'Live chat in Telegram for your WordPress website', 'bippychat' ); ?>
              </p>
            </div>
          </div>
          <a href="https://t.me/bippychatbot" target="_blank" rel="noopener noreferrer" class="bippy-tg-btn">
            <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm4.64 6.8c-.15 1.58-.8 5.42-1.13 7.19-.14.75-.42 1-.68 1.03-.58.05-1.02-.38-1.58-.75-.88-.58-1.38-.94-2.23-1.5-.99-.65-.35-1.01.22-1.59.15-.15 2.71-2.48 2.76-2.69a.2.2 0 00-.05-.18c-.06-.05-.14-.03-.21-.02-.09.02-1.49.95-4.22 2.79-.4.27-.76.41-1.08.4-.36-.01-1.04-.2-1.55-.37-.63-.2-1.12-.31-1.08-.66.02-.18.27-.36.74-.55 2.92-1.27 4.86-2.11 5.83-2.51 2.78-1.16 3.35-1.36 3.73-1.36.08 0 .27.02.39.12.1.08.13.19.14.27-.01.06.01.24 0 .38z"/></svg>
            <span><?php esc_html_e( 'Open @bippychatbot', 'bippychat' ); ?></span>
          </a>
        </div>

        <!-- Success Toast after Save -->
        <?php if ( $is_saved ) : ?>
          <div class="bippy-toast">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
            <span><?php esc_html_e( 'Settings saved successfully!', 'bippychat' ); ?></span>
          </div>
        <?php endif; ?>

        <!-- Connection Status Card -->
        <div class="bippy-status-card">
          <div class="bippy-status-content">
            <span class="bippy-pulse-dot <?php echo $is_active ? 'active' : ( empty( $site_id ) ? 'warn' : 'off' ); ?>"></span>
            <div>
              <div class="bippy-status-label"><?php esc_html_e( 'Connection Status', 'bippychat' ); ?></div>
              <div class="bippy-status-title">
                <?php if ( $is_active ) : ?>
                  <?php esc_html_e( 'Widget is active and visible on your website', 'bippychat' ); ?>
                <?php elseif ( empty( $site_id ) ) : ?>
                  <?php esc_html_e( 'Site ID required', 'bippychat' ); ?>
                <?php else : ?>
                  <?php esc_html_e( 'Widget is disabled in settings', 'bippychat' ); ?>
                <?php endif; ?>
              </div>
            </div>
          </div>
          <?php if ( $is_active ) : ?>
            <span class="bippy-status-pill bippy-pill-active"><?php esc_html_e( 'Connected', 'bippychat' ); ?></span>
          <?php elseif ( empty( $site_id ) ) : ?>
            <span class="bippy-status-pill bippy-pill-warn"><?php esc_html_e( 'Not configured', 'bippychat' ); ?></span>
          <?php endif; ?>
        </div>

        <!-- Settings Form Card -->
        <div class="bippy-form-card">
          <form method="post" action="options.php">
            <?php settings_fields( 'bippychat_settings_group' ); ?>

            <!-- Field 1: Site ID or Code -->
            <div class="bippy-input-group">
              <label for="bippychat_site_id" class="bippy-label">
                <?php esc_html_e( 'Site ID or snippet:', 'bippychat' ); ?>
              </label>
              <input 
                type="text" 
                id="bippychat_site_id" 
                name="bippychat_site_id" 
                value="<?php echo esc_attr( $site_id ); ?>" 
                placeholder="<?php esc_attr_e( 'Example: YOUR_SITE_ID or paste widget code', 'bippychat' ); ?>" 
                class="bippy-input"
              />
              <p class="bippy-input-hint">
                <?php esc_html_e( 'Enter your unique site identifier. You can paste either the clean Site ID or the full snippet code from the bot — the plugin will extract the key automatically.', 'bippychat' ); ?>
              </p>
            </div>

            <!-- Toggles List (Telegram Mini App Style) -->
            <div class="bippy-row-list">
              
              <!-- Row 1: Enable / Disable -->
              <div class="bippy-row">
                <div class="bippy-row-text">
                  <div class="bippy-row-title"><?php esc_html_e( 'Enable chat widget on website', 'bippychat' ); ?></div>
                  <div class="bippy-row-desc"><?php esc_html_e( 'Display the floating chat launcher button on all frontend pages', 'bippychat' ); ?></div>
                </div>
                <label class="bippy-switch">
                  <input type="checkbox" name="bippychat_enabled" value="1" <?php checked( $enabled, '1' ); ?>>
                  <span class="bippy-slider"></span>
                </label>
              </div>

              <!-- Row 2: Hide for admin -->
              <div class="bippy-row">
                <div class="bippy-row-text">
                  <div class="bippy-row-title"><?php esc_html_e( 'Hide widget for administrators', 'bippychat' ); ?></div>
                  <div class="bippy-row-desc"><?php esc_html_e( 'Do not display the chat widget to logged-in admins while designing or editing', 'bippychat' ); ?></div>
                </div>
                <label class="bippy-switch">
                  <input type="checkbox" name="bippychat_hide_for_admin" value="1" <?php checked( $hide_admin, '1' ); ?>>
                  <span class="bippy-slider"></span>
                </label>
              </div>

            </div>

            <!-- Action Button: No shadow -->
            <div>
              <button type="submit" class="bippy-btn-primary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                <span><?php esc_html_e( 'Save Settings', 'bippychat' ); ?></span>
              </button>
            </div>

          </form>
        </div>

        <!-- Quick 4-Step Guide Card (Vertical layout) -->
        <div class="bippy-guide-card">
          <h3 class="bippy-guide-title">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#93aed1" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="10"></circle>
              <line x1="12" y1="16" x2="12" y2="12"></line>
              <line x1="12" y1="8" x2="12.01" y2="8"></line>
            </svg>
            <span><?php esc_html_e( 'How to get your Site ID:', 'bippychat' ); ?></span>
          </h3>
          
          <div class="bippy-steps-list">
            
            <div class="bippy-step-row">
              <div class="bippy-step-num">01</div>
              <div class="bippy-step-text">
                <?php 
                printf(
                    /* translators: %s: Telegram bot link */
                    esc_html__( 'Open Telegram bot %s.', 'bippychat' ),
                    '<a href="https://t.me/bippychatbot" target="_blank" rel="noopener noreferrer">@bippychatbot</a>'
                ); 
                ?>
              </div>
            </div>

            <div class="bippy-step-row">
              <div class="bippy-step-num">02</div>
              <div class="bippy-step-text">
                <?php esc_html_e( 'Click the «Settings» button (Mini App will open) and choose «Connect Site».', 'bippychat' ); ?>
              </div>
            </div>

            <div class="bippy-step-row">
              <div class="bippy-step-num">03</div>
              <div class="bippy-step-text">
                <?php esc_html_e( 'Enter your website domain and copy the generated Site ID.', 'bippychat' ); ?>
              </div>
            </div>

            <div class="bippy-step-row">
              <div class="bippy-step-num">04</div>
              <div class="bippy-step-text">
                <?php esc_html_e( 'Paste the copied value into the field above and click «Save Settings».', 'bippychat' ); ?>
              </div>
            </div>

          </div>

          <!-- Need Help Banner -->
          <div class="bippy-support-banner">
            <svg class="bippy-support-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
            </svg>
            <div>
              <?php 
              printf(
                  /* translators: %s: bippychat.com link */
                  esc_html__( 'Need help? %s — message us directly in the chat on our website.', 'bippychat' ),
                  '<a href="https://bippychat.com" target="_blank" rel="noopener noreferrer">bippychat.com</a>'
              ); 
              ?>
            </div>
          </div>

        </div>

      </div>
    </div>
    <?php
}
