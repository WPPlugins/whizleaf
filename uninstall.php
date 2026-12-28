<?php
/**
 * Removes the plugin's settings. The link in Whizleaf stays until the team removes it or the token is used again.
 *
 * @package Whizleaf
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'whizleaf_token' );
delete_option( 'whizleaf_team' );
