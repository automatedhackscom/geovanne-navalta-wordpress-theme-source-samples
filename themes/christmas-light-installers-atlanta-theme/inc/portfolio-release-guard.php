<?php
/**
 * Portfolio preview safety gate. Local WordPress operations are preserved.
 * External HTTP and mail are blocked by default; configure only your own accounts.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! defined( 'GEO_PORTFOLIO_ENABLE_EXTERNAL_INTEGRATIONS' ) || ! GEO_PORTFOLIO_ENABLE_EXTERNAL_INTEGRATIONS ) {
    add_filter( 'pre_http_request', static function( $pre, $args, $url ) {
        $target = wp_parse_url( $url, PHP_URL_HOST );
        $local = wp_parse_url( home_url(), PHP_URL_HOST );
        if ( $target && $local && strcasecmp( $target, $local ) === 0 ) { return $pre; }
        return new WP_Error( 'geo_portfolio_external_disabled', 'External HTTP is disabled in the portfolio preview.' );
    }, PHP_INT_MAX, 3 );
    add_filter( 'pre_wp_mail', static function( $result ) { return false; }, PHP_INT_MAX, 1 );
}
