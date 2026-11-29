<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class BELEWI_API {
    private $base;

    public function __construct( $base ) {
        $this->base = trailingslashit( $base );
    }

    /**
     * Domain-Check gegen die belegung.live / pflegeplatz.care API.
     *
     * Gibt im Erfolgsfall immer ein Array zurück, das neben den API-Daten
     * auch den HTTP-Status-Code unter _http_code enthält.
     *
     * Nur bei Netzwerkfehlern oder komplett ungültigem JSON wird WP_Error zurückgegeben.
     */
    public function check_domain( $url ) {
        $endpoint = $this->base . 'availability?base_url=' . rawurlencode( $url );

        $res = wp_remote_get(
            $endpoint,
            array(
                'timeout' => 10,
                'headers' => array(
                    'Accept' => 'application/json',
                ),
            )
        );

        if ( is_wp_error( $res ) ) {
            return $res;
        }

        $code = wp_remote_retrieve_response_code( $res );
        $body = wp_remote_retrieve_body( $res );

        $json = json_decode( $body, true );

        if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $json ) ) {
            return new WP_Error( 'belewi_json', 'Ungültige API-Antwort (kein gültiges JSON).' );
        }

        // HTTP-Status mitgeben, damit der Aufrufer zwischen 200/400 etc. unterscheiden kann.
        $json['_http_code'] = (int) $code;

        return $json;
    }
}
