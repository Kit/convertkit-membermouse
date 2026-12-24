<?php
/**
 * General plugin functions.
 *
 * @package    ConvertKit_MM
 * @author     ConvertKit
 */

/**
 * Debug log.
 *
 * @since   1.0.2
 *
 * @param   string $log        Log name.
 * @param   string $message    Message to put in the log.
 */
function convertkit_mm_log( $log, $message ) {

	// Initialize settings class.
	$settings = new ConvertKit_MM_Settings();

	// Bail if debugging isn't enabled.
	if ( ! $settings->debug_enabled() ) {
		return;
	}

	// Write to log.
	$logger = new ConvertKit_Log( CONVERTKIT_MM_PATH );
	$logger->add( '[' . $log . '] ' . $message );

}

/**
 * Saves the new access token, refresh token and its expiry, and schedules
 * a WordPress Cron event to refresh the token on expiry.
 *
 * @since   1.3.7
 *
 * @param   array  $result      New Access Token, Refresh Token and Expiry.
 * @param   string $client_id   OAuth Client ID used for the Access and Refresh Tokens.
 */
function convertkit_mm_maybe_update_credentials( $result, $client_id ) {

	// Don't save these credentials if they're not for this Client ID.
	// They're for another Kit Plugin that uses OAuth.
	if ( $client_id !== CONVERTKIT_MM_OAUTH_CLIENT_ID ) {
		return;
	}

	$settings = new ConvertKit_MM_Settings();
	$settings->update_credentials( $result );

}

/**
 * Deletes the stored access token, refresh token and its expiry from the Plugin settings,
 * and clears any existing scheduled WordPress Cron event to refresh the token on expiry,
 * when either:
 * - The access token is invalid
 * - The access token expired, and refreshing failed
 *
 * @since   1.3.7
 *
 * @param   WP_Error $result                  Error result.
 * @param   string   $client_id               OAuth Client ID used for the Access and Refresh Tokens.
 * @param   string   $invalid_access_token    Access Token that resulted in the error.
 */
function convertkit_mm_maybe_delete_credentials( $result, $client_id, $invalid_access_token = '' ) {

	// Don't save these credentials if they're not for this Client ID.
	// They're for another Kit Plugin that uses OAuth.
	if ( $client_id !== CONVERTKIT_MM_OAUTH_CLIENT_ID ) {
		return;
	}

	// If the error isn't a 401, don't delete credentials.
	// This could be e.g. a temporary network error, rate limit or similar.
	if ( $result->get_error_data( 'convertkit_api_error' ) !== 401 ) {
		return;
	}

	// Bypass the options cache, as another request may have refreshed the tokens.
	wp_cache_delete( 'alloptions', 'options' );
	wp_cache_delete( ConvertKit_MM_Settings::SETTINGS_NAME, 'options' );
	$settings = new ConvertKit_MM_Settings();

	// Don't delete credentials if the stored access token isn't the one that failed, as another request refreshed it.
	if ( ! empty( $invalid_access_token ) && $settings->get_access_token() !== $invalid_access_token ) {
		return;
	}

	// Persist an error notice in the WordPress Administration until the user fixes the problem.
	$admin_notices = new ConvertKit_MM_Admin_Notices();
	$admin_notices->add( 'authorization_failed' );

	$settings->delete_credentials();

}

/**
 * Deletes the stored access token, refresh token and its expiry from the Plugin settings,
 * and clears any existing scheduled WordPress Cron event to refresh the token on expiry,
 * when the user revokes the access token.
 *
 * @since   1.4.1
 *
 * @param   string $client_id   OAuth Client ID used for the Access and Refresh Tokens.
 */
function convertkit_mm_delete_credentials( $client_id ) {

	// Don't delete these credentials if they're not for this Client ID.
	// They're for another Kit Plugin that uses OAuth.
	if ( $client_id !== CONVERTKIT_MM_OAUTH_CLIENT_ID ) {
		return;
	}

	// Delete Access and Refresh Tokens.
	$settings = new ConvertKit_MM_Settings();
	$settings->delete_credentials();

}

/**
 * Returns the URL Kit redirects to after OAuth authorization, including a nonce
 * that is verified before the authorization code is exchanged for an access token.
 *
 * @since   1.4.8
 *
 * @return  string
 */
function convertkit_mm_get_oauth_return_url() {

	return add_query_arg(
		array(
			'page'  => 'convertkit-mm',
			'nonce' => wp_create_nonce( CONVERTKIT_MM_NONCE_ACTION_OAUTH_CONNECT ),
		),
		admin_url( 'options-general.php' )
	);

}

// Update Access Token when refreshed by the API class.
add_action( 'convertkit_api_get_access_token', 'convertkit_mm_maybe_update_credentials', 10, 2 );
add_action( 'convertkit_api_refresh_token', 'convertkit_mm_maybe_update_credentials', 10, 2 );

// Delete credentials when the user revokes the access and refresh tokens.
add_action( 'convertkit_api_revoke_tokens', 'convertkit_mm_delete_credentials', 10, 1 );

// Delete credentials if the API class uses a invalid access token.
// This prevents the Plugin making repetitive API requests that will 401.
add_action( 'convertkit_api_access_token_invalid', 'convertkit_mm_maybe_delete_credentials', 10, 3 );
