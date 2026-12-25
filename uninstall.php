<?php
/**
 * Runs when the plugin is deleted from the Plugins screen. Removes the saved settings.
 *
 * @package SiteLumi
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'sitelumi_widget' );
