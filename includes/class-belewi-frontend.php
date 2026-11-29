<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Frontend-Ausgabe für das Pflegeplatz.care Widget.
 *
 * Shortcodes:
 *  - [pflegeplatz_care_widget]  (neuer offizieller Shortcode)
 *  - [belegung_live_widget]     (alter Shortcode, bleibt aus Kompatibilitätsgründen aktiv)
 */
class BELEWI_Frontend {

    /**
     * Anzahl bereits gerenderter Widgets auf der aktuellen Seite.
     * widget.js unterstützt nur einen Container (#pflege-widget) pro Seite.
     *
     * @var int
     */
    private $rendered = 0;

    public function __construct() {
        // Neuer offizieller Shortcode
        add_shortcode( 'pflegeplatz_care_widget', [ $this, 'shortcode' ] );

        // Alter Shortcode als Fallback, damit bestehende Seiten weiter funktionieren
        add_shortcode( 'belegung_live_widget', [ $this, 'shortcode' ] );
    }

    /**
     * Rendert das Widget-Container-DIV und lädt das externe Script.
     *
     * @param array $atts Shortcode-Attribute (base_url bzw. url).
     * @return string HTML-Ausgabe.
     */
    public function shortcode( $atts = [] ) {
        $opts = get_option( 'belewi_options', belewi_default_options() );

        // AGB müssen akzeptiert sein, sonst nur Hinweis für Admins.
        if ( empty( $opts['agb_accepted'] ) ) {
            if ( current_user_can( 'manage_options' ) ) {
                $url = esc_url( admin_url( 'admin.php?page=belewi-setup' ) );
                return '<em>' . sprintf(
                    /* translators: %s: link to the setup page */
                    esc_html__( 'Bitte zuerst die Widget-AGB akzeptieren: %s', 'belegung-live-widget' ),
                    '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Setup öffnen', 'belegung-live-widget' ) . '</a>'
                ) . '</em>';
            }
            return '';
        }

        // Nur ein Widget pro Seite möglich (widget.js nutzt feste IDs).
        if ( $this->rendered > 0 ) {
            if ( current_user_can( 'manage_options' ) ) {
                return '<em>' . esc_html__( 'Hinweis: Das Pflegeplatz.care Widget kann nur einmal pro Seite eingebunden werden. Dieser Shortcode wird ignoriert.', 'belegung-live-widget' ) . '</em>';
            }
            return '';
        }

        // Attribute erlauben – speziell base_url für mehrere Häuser / Ketten
        $atts = shortcode_atts(
            [
                'base_url' => '', // offizielle Option
                'url'      => '', // Alias / Fallback
            ],
            $atts,
            'pflegeplatz_care_widget'
        );

        $override_base = $atts['base_url'] ?: $atts['url'];

        if ( ! empty( $override_base ) ) {
            // Wenn im Shortcode eine base_url angegeben wurde, verwenden wir genau diese,
            // ohne sie auf die Host-Domain zu reduzieren – so können auch Pfade oder
            // Subdomains differenziert werden (z. B. /standort-1, /standort-2).
            $base = $override_base;
        } else {
            // Standard-Fall: globale Logik aus dem Setup verwenden

            // 1) Bevorzugt die im Domain-Check gefundene Base-URL
            if ( ! empty( $opts['resolved_base_url'] ) ) {
                $base = $opts['resolved_base_url'];
            } else {
                // 2) Fallback: Domain aus der eingegebenen URL normalisieren
                if ( function_exists( 'belewi_normalize_domain' ) ) {
                    $base = belewi_normalize_domain( $opts['check_url'] ?? home_url() );
                } else {
                    $base = $opts['check_url'] ?? home_url();
                }

                if ( ! $base ) {
                    // 3) Sicherheits-Fallback
                    $base = home_url();
                }
            }
        }

        // Sicherheit: in HTML-Kontext esc_attr, aber keine harte Umformung der URL mehr
        $base = esc_attr( $base );

        // Externes Widget-Script per wp_enqueue_script laden (WP.org-konform).
        wp_register_script(
            'belewi-widget',
            'https://api.pflegeplatz.care/widget.js',
            [],
            BELEWI_VERSION,
            true
        );
        wp_enqueue_script( 'belewi-widget' );

        $this->rendered++;

        // Script liest data-base-url aus diesem Container.
        return '<div id="pflege-widget" data-base-url="' . $base . '"></div>';
    }

}

new BELEWI_Frontend();
