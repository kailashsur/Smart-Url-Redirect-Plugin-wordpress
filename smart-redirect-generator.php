<?php
/*
Plugin Name: Smart Redirect Generator
Plugin URI:  https://example.com/
Description: Countdown + scroll + redirect flow. Admin settings, shortcode, styling/animation, category restriction, responsive. (Modular: separate CSS/JS files)
Version: 1.0.0
Author: ChatGPT
Text Domain: srg
*/

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Constants
 */
define( 'SRG_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SRG_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'SRG_OPTION_KEY', 'srg_options_v1' );

/**
 * Default options
 */
function srg_get_defaults() {
    return array(
        'enabled'                   => '1',
        'countdown_seconds'         => 12,
        'post_types'                => array( 'post', 'page' ),
        'final_button_after_footer' => '1',
        'allow_shortcode'           => '1',
    );
}

/**
 
 * Get merged options
 */
function srg_get_options() {
    $opts = get_option( SRG_OPTION_KEY, array() );
    return wp_parse_args( $opts, srg_get_defaults() );
}

/**
 * Activation hook: ensure defaults exist
 */
function srg_activate() {
    if ( ! get_option( SRG_OPTION_KEY ) ) {
        add_option( SRG_OPTION_KEY, srg_get_defaults() );
    }
}
register_activation_hook( __FILE__, 'srg_activate' );

/* -------------------------------
   Admin Settings
   ------------------------------- */

add_action( 'admin_menu', 'srg_admin_menu' );
add_action( 'admin_init', 'srg_admin_init' );

function srg_admin_menu() {
    add_options_page(
        'Smart Redirect Generator',
        'Smart Redirect Generator',
        'manage_options',
        'srg-settings',
        'srg_render_settings_page'
    );
}

function srg_admin_init() {
    register_setting( 'srg_options_group', SRG_OPTION_KEY, 'srg_sanitize_options' );
}

function srg_sanitize_options( $input ) {
    $defaults = srg_get_defaults();
    $out = array();

    $out['enabled'] = ( isset( $input['enabled'] ) && $input['enabled'] === '1' ) ? '1' : '0';
    $out['countdown_seconds'] = ( isset( $input['countdown_seconds'] ) && intval( $input['countdown_seconds'] ) > 0 ) ? intval( $input['countdown_seconds'] ) : $defaults['countdown_seconds'];
    $out['post_types'] = ( isset( $input['post_types'] ) && is_array( $input['post_types'] ) ) ? array_map( 'sanitize_text_field', $input['post_types'] ) : $defaults['post_types'];
    // $out['categories'] = ( isset( $input['categories'] ) && is_array( $input['categories'] ) ) ? array_map( 'intval', $input['categories'] ) : array();
    $out['final_button_after_footer'] = ( isset( $input['final_button_after_footer'] ) && $input['final_button_after_footer'] === '1' ) ? '1' : '0';
    $out['allow_shortcode'] = ( isset( $input['allow_shortcode'] ) && $input['allow_shortcode'] === '1' ) ? '1' : '0';

    return $out;
}

function srg_render_settings_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $opts = srg_get_options();
    $post_types = get_post_types( array( 'public' => true ), 'objects' );
    $categories = get_terms( array( 'taxonomy' => 'category', 'hide_empty' => false ) );
    ?>
    <div class="wrap">
        <h1>Smart Redirect Generator — Settings</h1>
        <form method="post" action="options.php">
            <?php settings_fields( 'srg_options_group' ); ?>
            <?php do_settings_sections( 'srg_options_group' ); ?>

            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row">Enable plugin</th>
                    <td>
                        <input type="checkbox" name="<?php echo esc_attr( SRG_OPTION_KEY ); ?>[enabled]" value="1" <?php checked( '1', $opts['enabled'] ); ?> />
                        <p class="description">Toggle plugin globally on/off.</p>
                    </td>
                </tr>

                <tr>
                    <th scope="row">Countdown seconds</th>
                    <td>
                        <input type="number" min="1" max="300" name="<?php echo esc_attr( SRG_OPTION_KEY ); ?>[countdown_seconds]" value="<?php echo esc_attr( $opts['countdown_seconds'] ); ?>" />
                    </td>
                </tr>

                <tr>
                    <th scope="row">Enable for post types</th>
                    <td>
                        <?php foreach ( $post_types as $pt ) : ?>
                            <label style="margin-right:10px;">
                                <input type="checkbox" name="<?php echo esc_attr( SRG_OPTION_KEY ); ?>[post_types][]" value="<?php echo esc_attr( $pt->name ); ?>" <?php echo in_array( $pt->name, (array) $opts['post_types'] ) ? 'checked' : ''; ?> />
                                <?php echo esc_html( $pt->labels->singular_name ); ?>
                            </label>
                        <?php endforeach; ?>
                        <p class="description">Select content types where automatic injection (via ?redirect=) is allowed.</p>
                    </td>
                </tr>

                <!-- <tr>
                    <th scope="row">Restrict to categories</th>
                    <td>
                        <select name="<?php echo esc_attr( SRG_OPTION_KEY ); ?>[categories][]" multiple size="6" style="min-width:250px;">
                            <?php foreach ( $categories as $cat ) : ?>
                                <option value="<?php echo esc_attr( $cat->term_id ); ?>" <?php echo in_array( $cat->term_id, (array) $opts['categories'] ) ? 'selected' : ''; ?>>
                                    <?php echo esc_html( $cat->name ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description">Leave empty to allow all categories.</p>
                    </td>
                </tr> -->

                <tr>
                    <th scope="row">Final Continue button</th>
                    <td>
                        <label>
                            <input type="checkbox" name="<?php echo esc_attr( SRG_OPTION_KEY ); ?>[final_button_after_footer]" value="1" <?php checked( '1', $opts['final_button_after_footer'] ); ?> />
                            Place the final "Continue to Link" button after the footer (wp_footer). Uncheck to place it after the content.
                        </label>
                    </td>
                </tr>

                <tr>
                    <th scope="row">Allow shortcode</th>
                    <td>
                        <label>
                            <input type="checkbox" name="<?php echo esc_attr( SRG_OPTION_KEY ); ?>[allow_shortcode]" value="1" <?php checked( '1', $opts['allow_shortcode'] ); ?> />
                            Enable shortcode <code>[srg_generate redirect="https://..." seconds="12"]</code>.
                        </label>
                    </td>
                </tr>
            </table>

            <?php submit_button(); ?>
        </form>

        <h2>Usage</h2>
        <p>To run automatically on a post/page, append the redirect parameter: <code>?redirect=https://example.com</code></p>
        <p>Shortcode example: <code>[srg_generate redirect="https://example.com" seconds="10"]</code></p>
    </div>
    <?php
}

/* -------------------------------
   Public: Enqueue assets
   ------------------------------- */

add_action( 'wp_enqueue_scripts', 'srg_enqueue_assets' );

function srg_enqueue_assets() {
    $opts = srg_get_options();
    if ( '1' !== $opts['enabled'] ) {
        return;
    }

    // Register and enqueue CSS
    wp_register_style( 'srg-style', SRG_PLUGIN_URL . 'assets/css/srg-style.css', array(), '1.0.0' );
    wp_enqueue_style( 'srg-style' );

    // Register JS
    wp_register_script( 'srg-main', SRG_PLUGIN_URL . 'assets/js/srg-main.js', array(), '1.0.0', true );

    // Localize settings to JS
    wp_localize_script( 'srg-main', 'srgData', array(
        'countdown'            => intval( $opts['countdown_seconds'] ),
        'final_after_footer'   => ( $opts['final_button_after_footer'] === '1' ) ? true : false,
        'ajax_url'             => admin_url( 'admin-ajax.php' ),
    ) );

    wp_enqueue_script( 'srg-main' );
}

/* -------------------------------
   Public: Helpers for running conditions
   ------------------------------- */

function srg_should_run_on_post( $post = null ) {
    $opts = srg_get_options();
    if ( '1' !== $opts['enabled'] ) {
        return false;
    }

    if ( ! $post ) {
        global $post;
    }

    if ( ! isset( $post ) || ! is_object( $post ) ) {
        return false;
    }

    // post type
    if ( ! in_array( $post->post_type, (array) $opts['post_types'], true ) ) {
        return false;
    }

    // category restriction
    // if ( ! empty( $opts['categories'] ) && ! is_wp_error( $post ) ) {
    //     $post_cats = wp_get_post_terms( $post->ID, 'category', array( 'fields' => 'ids' ) );
    //     if ( is_wp_error( $post_cats ) ) {
    //         return false;
    //     }
    //     $intersect = array_intersect( $opts['categories'], (array) $post_cats );
    //     if ( empty( $intersect ) ) {
    //         return false;
    //     }
    // }

    return true;
}

/* -------------------------------
   Public: Content injection and shortcode
   ------------------------------- */

// Automatic injection before content when ?redirect= is present and conditions allow
add_filter( 'the_content', 'srg_inject_before_content', 10, 1 );

function srg_inject_before_content( $content ) {
    if ( ! is_singular() ) {
        return $content;
    }

    $opts = srg_get_options();
    if ( '1' !== $opts['enabled'] ) {
        return $content;
    }

    global $post;
    if ( ! srg_should_run_on_post( $post ) ) {
        return $content;
    }

    // Only proceed if redirect param exists in URL
    if ( empty( $_GET['redirect'] ) ) {
        return $content;
    }

    $redirect = esc_url_raw( wp_unslash( $_GET['redirect'] ) );
    if ( empty( $redirect ) ) {
        return $content;
    }

    // Build the container (no heavy inline JS)
    $html = '<div id="srg-container" class="srg-container" data-srg-redirect="'. esc_attr( $redirect ) .'" aria-hidden="false"></div>';

    return $html . $content;
}

/**
 * Shortcode [srg_generate redirect="..." seconds="..."]
 * Shortcode respects 'allow_shortcode' option. Shortcode works anywhere if enabled.
 */
add_shortcode( 'srg_generate', 'srg_shortcode_handler' );

function srg_shortcode_handler( $atts ) {
    $opts = srg_get_options();
    if ( '1' !== $opts['enabled'] ) {
        return '';
    }
    if ( '1' !== $opts['allow_shortcode'] ) {
        return '';
    }

    $a = shortcode_atts( array(
        'redirect' => '',
        'seconds'  => $opts['countdown_seconds'],
    ), $atts, 'srg_generate' );

    $redirect = esc_url_raw( $a['redirect'] );
    $seconds = intval( $a['seconds'] );
    if ( $seconds <= 0 ) {
        $seconds = intval( $opts['countdown_seconds'] );
    }

    if ( empty( $redirect ) ) {
        return '<!-- srg: missing redirect -->';
    }

    // Shortcode container will be initialized by JS
    $html = '<div class="srg-shortcode" data-srg-redirect="'. esc_attr( $redirect ) .'" data-srg-seconds="'. esc_attr( $seconds ) .'" aria-hidden="false"></div>';
    return $html;
}

/* -------------------------------
   Final Continue button output (after footer) if enabled
   ------------------------------- */

add_action( 'wp_footer', 'srg_output_final_button' );

function srg_output_final_button() {
    $opts = srg_get_options();
    if ( '1' !== $opts['enabled'] ) {
        return;
    }
    if ( '1' !== $opts['final_button_after_footer'] ) {
        return;
    }

    // Render a wrapper and a hidden button — JS will set the data-link and show it when appropriate.
    echo '<div id="srg-final-wrapper" class="srg-final-wrapper" aria-hidden="true">';
    echo '<button id="srg-final-btn" class="srg-btn srg-final-btn" style="display:none;" data-link="" aria-label="Continue to Link">Continue to Link</button>';
    echo '</div>';
}

/* -------------------------------
   End of plugin
   ------------------------------- */
