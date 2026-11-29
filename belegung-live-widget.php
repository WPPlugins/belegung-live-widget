<?php
/**
 * Plugin Name:       Pflegeplatz.care Widget
 * Plugin URI:        https://blog.pflegeplatz.care/belegung-live-ihre-digitale-belegungsliste-fuer-die-eigene-homepage/
 * Description:       Bindet das Pflegeplatz.care Widget als Code-Snippet per Shortcode ein. Inklusive Domain-Check & AGB-Zustimmung.
 * Version:           1.7.9
 * Requires at least: 5.8
 * Requires PHP:      7.0
 * Author:            belegung.live
 * Author URI:        https://belegung.live
 * License:           GPL-2.0+
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain:       belegung-live-widget
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'BELEWI_VERSION', '1.7.9' );
define( 'BELEWI_PLUGIN_FILE', __FILE__ );
define( 'BELEWI_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'BELEWI_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Normalisiert eine eingegebene URL auf die Host-Domain,
 * ähnlich wie die JS-Funktion normalizeDomain().
 *
 * Beispiele:
 *  - https://www.alpenland-berlin.de/test -> www.alpenland-berlin.de
 *  - http://alpenland-berlin.de          -> alpenland-berlin.de
 *  - alpenland-berlin.de                 -> alpenland-berlin.de
 */
function belewi_normalize_domain( $url ) {
    $url = trim( strtolower( (string) $url ) );
    if ( '' === $url ) {
        return '';
    }

    // Falls kein Protokoll angegeben ist, https:// ergänzen, damit wp_parse_url funktioniert
    if ( ! preg_match( '#^https?://#', $url ) ) {
        $url = 'https://' . $url;
    }

    $parts = wp_parse_url( $url );
    if ( empty( $parts['host'] ) ) {
        return '';
    }

    return $parts['host']; // z.B. www.alpenland-berlin.de
}

function belewi_default_options() {
    return array(
        'agb_accepted' => false,
        'api_base'     => 'https://api.pflegeplatz.care/',
        'check_url'    => home_url(),
    );
}

function belewi_activate() {
    if ( ! get_option( 'belewi_options' ) ) {
        add_option( 'belewi_options', belewi_default_options() );
    }
    set_transient( 'belewi_do_activation_redirect', true, 30 );
}
register_activation_hook( __FILE__, 'belewi_activate' );

add_action( 'admin_init', function() {
    if ( get_transient( 'belewi_do_activation_redirect' ) ) {
        delete_transient( 'belewi_do_activation_redirect' );
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading core activation flag only
        $activate_multi = isset( $_GET['activate-multi'] ) ? sanitize_text_field( wp_unslash( $_GET['activate-multi'] ) ) : '';
        if ( '' === $activate_multi ) {
            wp_safe_redirect( admin_url( 'admin.php?page=belewi-setup' ) );
            exit;
        }
    }
});

require_once BELEWI_PLUGIN_DIR . 'includes/class-belewi-api.php';
require_once BELEWI_PLUGIN_DIR . 'includes/class-belewi-admin.php';
require_once BELEWI_PLUGIN_DIR . 'includes/class-belewi-frontend.php';

add_action( 'admin_notices', function() {
    if ( ! current_user_can( 'manage_options' ) ) return;
    $opts = get_option( 'belewi_options', belewi_default_options() );
    if ( empty( $opts['agb_accepted'] ) ) {
        $url = esc_url( admin_url( 'admin.php?page=belewi-setup' ) );
        echo '<div class="notice notice-warning"><p>'
            . esc_html__( 'Bitte schließen Sie die Einrichtung des Pflegeplatz.care Widgets ab und akzeptieren Sie die Widget-AGB.', 'belegung-live-widget' )
            . ' <a href="' . esc_url( $url ) . '">' . esc_html__( 'Zum Setup-Assistenten', 'belegung-live-widget' ) . '</a></p></div>';
    }
});

add_filter( 'plugin_action_links_' . plugin_basename(__FILE__), function( $links ) {
    $url = admin_url( 'admin.php?page=belewi-setup' );
    $links[] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Einrichten', 'belegung-live-widget' ) . '</a>';
    return $links;
});
