<?php
/**
 * Plugin Name:       SazM Ad Spots
 * Plugin URI:        https://sazm.in/projects
 * Description:       Run every ad on your site from one screen: image, HTML and link banners in named spots, with weights, on/off and paid flags, a locked-down login for your ad manager, and a ready advertising page. Works with full-page caching. Moves your AdRotate ads across in one step.
 * Version:           1.0.5
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            SazM
 * Author URI:        https://sazm.in
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       sazm-ad-spots
 *
 * @package SazM_Ad_Spots
 */

defined( 'ABSPATH' ) || exit;

define( 'SAZM_ADSPOTS_VERSION', '1.0.5' );
define( 'SAZM_ADSPOTS_FILE', __FILE__ );
define( 'SAZM_ADSPOTS_DIR', plugin_dir_path( __FILE__ ) );
define( 'SAZM_ADSPOTS_URL', plugin_dir_url( __FILE__ ) );

/** Post type for one banner. */
const SAZM_ADSPOTS_AD = 'sazm_ad';
/** Taxonomy for the places banners show. */
const SAZM_ADSPOTS_SPOT = 'sazm_ad_spot';

require_once SAZM_ADSPOTS_DIR . 'includes/data.php';
require_once SAZM_ADSPOTS_DIR . 'includes/roles.php';
require_once SAZM_ADSPOTS_DIR . 'includes/render.php';
require_once SAZM_ADSPOTS_DIR . 'includes/widget.php';
require_once SAZM_ADSPOTS_DIR . 'includes/rate-card.php';
require_once SAZM_ADSPOTS_DIR . 'includes/compat-adrotate.php';

if ( is_admin() ) {
	require_once SAZM_ADSPOTS_DIR . 'includes/admin-ad.php';
	require_once SAZM_ADSPOTS_DIR . 'includes/admin-spot.php';
	require_once SAZM_ADSPOTS_DIR . 'includes/import-adrotate.php';
	require_once SAZM_ADSPOTS_DIR . 'includes/plugins-screen.php';
}

register_activation_hook( __FILE__, 'sazm_adspots_activate' );
register_deactivation_hook( __FILE__, 'sazm_adspots_deactivate' );

/**
 * Activation: register types so rewrite rules and caps exist, add the role.
 */
function sazm_adspots_activate() {
	sazm_adspots_register_types();
	sazm_adspots_install_roles();
	flush_rewrite_rules();
}

/**
 * Deactivation keeps all data and the role; uninstall.php removes them.
 */
function sazm_adspots_deactivate() {
	flush_rewrite_rules();
}

// Translations load automatically from translate.wordpress.org (WordPress 4.6+).
