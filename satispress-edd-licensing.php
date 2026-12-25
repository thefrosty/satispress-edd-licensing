<?php
/**
 * Plugin Name: SatisPress EDD Licensing
 * Plugin URI: https://github.com/thefrosty/satispress-edd-licensing
 * Description: Serve Easy Digital Downloads products with SatisPress, using license keys for Composer access.
 * Version: 0.1.2
 * Author: Austin Passy
 * Author URI: https://austin.passy.co/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: satispress-edd-licensing
 * Requires at least: 7.0
 * Tested up to: 7.2
 * Requires PHP: 8.4
 * Requires Plugins: satispress
 *
 * @package TheFrosty\SatisPressEddLicensing
 */

declare(strict_types=1);

namespace TheFrosty\SatisPressEddLicensing;

use function add_action;
use function is_readable;

defined('ABSPATH') || exit;

/**
 * Main plugin file.
 */
const FILE = __FILE__;

/**
 * Plugin version.
 */
const VERSION = '0.1.2';

// Zip installs bundle their own dependencies; Composer installs use the project's autoloader.
if (is_readable(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}

// Every plugin's main file is loaded by now, so SatisPress, EDD and Software Licensing can be checked.
// Priority 1 runs before SatisPress composes its container (priority 5), and before Software Licensing adds its
// functions (priority 10).
// No arguments: WordPress would otherwise pass an empty string, in place of the default file.
add_action('plugins_loaded', Bootstrap::init(...), 1, 0);
