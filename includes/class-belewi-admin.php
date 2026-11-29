<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class BELEWI_Admin {

    public function __construct() {
        add_action( 'admin_menu', [ $this, 'register_menu' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue' ] );
    }

    public function register_menu() {
        add_menu_page(
            __( 'Pflegeplatz.care Widget', 'belegung-live-widget' ),
            __( 'Pflegeplatz.care Widget', 'belegung-live-widget' ),
            'manage_options',
            'belewi-setup',
            [ $this, 'render_setup' ],
            'dashicons-admin-home',
            58
        );
    }

    public function enqueue( $hook ) {
        if ( $hook !== 'toplevel_page_belewi-setup' ) {
            return;
        }
        wp_enqueue_style( 'belewi-admin', BELEWI_PLUGIN_URL . 'assets/css/admin.css', [], BELEWI_VERSION );
    }

    public function render_setup() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $opts = get_option( 'belewi_options', belewi_default_options() );

        $message = '';
        if ( isset( $_POST['belewi_save'] ) && check_admin_referer( 'belewi_save_settings', 'belewi_nonce' ) ) {
            $opts['check_url']    = esc_url_raw( wp_unslash( $_POST['check_url'] ?? home_url() ) );
            $opts['agb_accepted'] = ! empty( $_POST['agb_accepted'] );
            update_option( 'belewi_options', $opts );
            $message = '<div class="updated notice"><p>' . esc_html__( 'Einstellungen gespeichert.', 'belegung-live-widget' ) . '</p></div>';
        }

        $api     = new BELEWI_API( $opts['api_base'] );
        $agb_url = 'https://blog.pflegeplatz.care/nutzungsbedingungen-fuer-das-pflegeplatz-care-widget-belegung-live/';

        echo '<div class="wrap belewi-wrap">';
        echo '<h1>' . esc_html__( 'Pflegeplatz.care Widget – Setup', 'belegung-live-widget' ) . '</h1>';
        echo '<p><code>[pflegeplatz_care_widget]</code></p>';
        echo '<div class="notice notice-info" style="margin-top:10px;padding:10px;">' . wp_kses_post(
            '<strong>💡 Hinweis:</strong> Platzieren Sie den Shortcode <code>[pflegeplatz_care_widget]</code> an der Stelle, an der das Widget auf Ihrer Website erscheinen soll – in der Regel auf der <strong>Startseite</strong> oder einer <strong>Unterseite mit freien Pflegeplätzen</strong>.<br><br>'
            . 'Für Einrichtungen mit mehreren Häusern auf derselben Domain können Sie optional eine eigene <code>base_url</code> im Shortcode angeben, z.&nbsp;B.: '
            . '<code>[pflegeplatz_care_widget base_url="https://www.alpenland-berlin.de/standort-1"]</code> und '
            . '<code>[pflegeplatz_care_widget base_url="https://www.alpenland-berlin.de/standort-2"]</code>.'
        ) . '</div>';

        if ( $message ) {
            echo wp_kses_post( $message );
        }

        echo '<div class="belewi-grid">';

        // Karte 1: Einstellungen
        echo '<div class="belewi-card">';
        echo '<h2>' . esc_html__( '1) Einrichtung', 'belegung-live-widget' ) . '</h2>';
        echo '<form method="post">';
        wp_nonce_field( 'belewi_save_settings', 'belewi_nonce' );

        echo '<table class="form-table" role="presentation"><tbody>';

        echo '<tr><th scope="row">' . esc_html__( 'Ihre Website-URL', 'belegung-live-widget' ) . '</th><td>';
        echo '<input type="text" name="check_url" class="regular-text" value="' . esc_attr( $opts['check_url'] ) . '">';
        echo '<p class="description">' . esc_html__( 'Wird für den Domain-Check und als data-base-url im Widget verwendet.', 'belegung-live-widget' ) . '</p>';
        echo '</td></tr>';

        echo '<tr><th scope="row">' . esc_html__( 'AGB Zustimmung', 'belegung-live-widget' ) . '</th><td>';
        echo '<label><input type="checkbox" name="agb_accepted" value="1" ' . checked( (bool) $opts['agb_accepted'], true, false ) . '> ' . wp_kses_post(
            'Ich habe die <a target="_blank" rel="noopener" href="' . esc_url( $agb_url ) . '">Nutzungsbedingungen für das pflegeplatz.care Widget (belegung.live)</a> gelesen und stimme zu.'
        ) . '</label>';
        echo '</td></tr>';

        echo '</tbody></table>';
        submit_button( __( 'Einstellungen speichern', 'belegung-live-widget' ), 'primary', 'belewi_save' );
        echo '</form>';
        echo '</div>'; // .belewi-card

        // Karte 2: Domain-Check
        echo '<div class="belewi-card">';
        echo '<h2>' . esc_html__( '2) Domain-Check', 'belegung-live-widget' ) . '</h2>';

        // === Domain-Normalisierung wie im JS-Checker ===
        $raw_url = $opts['check_url'];
        $host    = function_exists( 'belewi_normalize_domain' ) ? belewi_normalize_domain( $raw_url ) : $raw_url;

        $domains_to_try = [];

        if ( $host ) {
            $host = strtolower( $host );
            $domains_to_try[] = $host;

            if ( 0 === strpos( $host, 'www.' ) ) {
                $domains_to_try[] = substr( $host, 4 );      // ohne www.
            } else {
                $domains_to_try[] = 'www.' . $host;          // mit www.
            }

            $domains_to_try = array_values( array_unique( $domains_to_try ) );
        }

        $check_result = null;
        $matched_base = null;

        if ( ! empty( $domains_to_try ) ) {
            foreach ( $domains_to_try as $candidate ) {
                $tmp = $api->check_domain( $candidate );

                if ( is_wp_error( $tmp ) ) {
                    // Netzwerk-/JSON-Fehler -> weiter zur nächsten Variante
                    continue;
                }

                // HTTP-Fehler oder kein Datensatz -> nächste Variante (www / ohne www) probieren
                $tmp_code  = isset( $tmp['_http_code'] ) ? (int) $tmp['_http_code'] : 200;
                $tmp_found = ! empty( $tmp['care_home_id'] ) || ! empty( $tmp['exists'] )
                    || ! empty( $tmp['care_home_name'] ) || ! empty( $tmp['city'] );

                if ( $tmp_code >= 400 || ! $tmp_found ) {
                    if ( null === $check_result ) {
                        $check_result = $tmp; // für die Rohdaten-Anzeige merken
                    }
                    continue;
                }

                $check_result = $tmp;
                $matched_base = $candidate;
                break;
            }
        }

        // Erfolgreich gefundene base_url in den Optionen speichern, damit der Shortcode sie nutzt.
        if ( $matched_base && ( $opts['resolved_base_url'] ?? '' ) !== $matched_base ) {
            $opts['resolved_base_url'] = $matched_base;
            update_option( 'belewi_options', $opts );
        }

        // Ausgabe der geprüften URL
        $display_base = $matched_base ? $matched_base : $host;

        if ( $display_base ) {
            echo '<p>' . esc_html__( 'Prüfung gegen API:', 'belegung-live-widget' ) . ' <code>' .
                 esc_html( $opts['api_base'] . 'availability?base_url=' . rawurlencode( $display_base ) ) .
                 '</code></p>';
        }

        // === Auswertung ===
        if ( null === $check_result ) {
            // Nichts gefunden oder nur Fehler -> Hinweis, dass wir nichts kennen
            echo wp_kses_post(
                '<p>❌ Kein Datensatz in der API gefunden. '
                . 'Bitte kontaktieren Sie <a href="mailto:hilfe@pflegeplatz.care">hilfe@pflegeplatz.care</a>, '
                . 'damit wir Ihre Einrichtung freischalten können.</p>'
            );
        } elseif ( is_wp_error( $check_result ) ) {
            echo '<p><strong>' . esc_html__( 'Fehler:', 'belegung-live-widget' ) . '</strong> ' . esc_html( $check_result->get_error_message() ) . '</p>';
            echo wp_kses_post(
                '<p>❌ Die API konnte nicht zuverlässig geprüft werden. '
                . 'Bitte versuchen Sie es später erneut oder kontaktieren Sie <a href="mailto:hilfe@pflegeplatz.care">hilfe@pflegeplatz.care</a>.</p>'
            );
        } else {
            $http_code = isset( $check_result['_http_code'] ) ? (int) $check_result['_http_code'] : 200;

            $short = isset( $check_result['available_short_time'] ) ? (int) $check_result['available_short_time'] : 0;
            $long  = isset( $check_result['available_long_time'] ) ? (int) $check_result['available_long_time'] : 0;

            $has_meta = ! empty( $check_result['care_home_id'] )
                || ! empty( $check_result['exists'] )
                || ! empty( $check_result['care_home_name'] )
                || ! empty( $check_result['city'] );

            $has_availability = ( $short > 0 || $long > 0 );

            if ( $has_meta && $has_availability ) {
                // Einrichtung + Verfügbarkeiten
                echo '<p>✅ ' . esc_html__( 'Datensatz gefunden – es liegen aktuelle Verfügbarkeiten vor.', 'belegung-live-widget' ) . '</p>';
            } elseif ( $has_meta && ! $has_availability ) {
                // Einrichtung, aber keine Verfügbarkeiten
                echo '<p>ℹ️ ' . esc_html__( 'Ihre Einrichtung wurde gefunden. Aktuell sind keine Plätze hinterlegt.', 'belegung-live-widget' ) . '</p>';
                echo wp_kses_post(
                    '<p>Sie können die Verfügbarkeiten jederzeit manuell pflegen, indem Sie sich im Pflegeplatz.care Widget registrieren. '
                    . 'Öffnen Sie dazu das Widget auf Ihrer Website und folgen Sie der Registrierung direkt im Widget.</p>'
                );
            } else {
                // Fallback – keine sinnvollen Metadaten
                echo wp_kses_post(
                    '<p>❌ Kein Datensatz in der API gefunden. '
                    . 'Bitte kontaktieren Sie <a href="mailto:hilfe@pflegeplatz.care">hilfe@pflegeplatz.care</a>, '
                    . 'damit wir Ihre Einrichtung freischalten können.</p>'
                );
            }

            // Rohdaten zur Diagnose
            echo '<details><summary>' . esc_html__( 'Rohdaten anzeigen', 'belegung-live-widget' ) . '</summary><pre style="max-height:240px;overflow:auto;">'
                . esc_html( wp_json_encode( $check_result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) )
                . '</pre></details>';
        }

        echo '</div>'; // .belewi-card
        echo '</div>'; // .belewi-grid
        echo '</div>'; // .wrap
    }
}

new BELEWI_Admin();
