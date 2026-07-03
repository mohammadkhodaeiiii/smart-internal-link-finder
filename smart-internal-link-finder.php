<?php
/**
 * Plugin Name:       Smart Internal Link Finder
 * Plugin URI:        https://github.com/mohammadkhodaei/smart-internal-link-finder
 * Description:       اسکن محتوای سایت، شناسایی فرصت‌های لینک‌سازی داخلی، تشخیص صفحات یتیم و پیشنهاد لینک‌های متنی برای بهبود سئو و ساختار سایت.
 * Version:           1.0.0
 * Requires at least: 6.8
 * Requires PHP:      8.0
 * Author:            Mohammad Khodaei
 * Author URI:        https://github.com/mohammadkhodaei
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       smart-internal-link-finder
 * Domain Path:       /languages
 *
 * @package SmartInternalLinkFinder
 */

declare(strict_types=1);

namespace SmartInternalLinkFinder;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'SILF_VERSION' ) ) {
	return;
}

/**
 * Plugin version.
 */
define( 'SILF_VERSION', '1.0.0' );

/**
 * Absolute path to the main plugin file.
 */
define( 'SILF_FILE', __FILE__ );

/**
 * Filesystem path to the plugin directory (trailing slash).
 */
define( 'SILF_PATH', plugin_dir_path( __FILE__ ) );

/**
 * URL to the plugin directory (trailing slash).
 */
define( 'SILF_URL', plugin_dir_url( __FILE__ ) );

/**
 * Option key that stores all plugin settings.
 */
define( 'SILF_OPTION', 'silf_settings' );

require_once SILF_PATH . 'includes/autoload.php';

register_activation_hook( __FILE__, array( Activator::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( Deactivator::class, 'deactivate' ) );

/**
 * Boot the plugin once all plugins are loaded.
 *
 * @return void
 */
function silf_bootstrap(): void {
	Plugin::instance()->run();
}

add_action( 'plugins_loaded', __NAMESPACE__ . '\\silf_bootstrap' );
