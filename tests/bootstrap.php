<?php declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

$_tests_dir = getenv('WP_TESTS_DIR') ?: getenv('WP_PHPUNIT__DIR');

if (!$_tests_dir) {
    $_tests_dir = rtrim(sys_get_temp_dir(), '/\\') . '/wordpress-tests-lib';
}

if (!file_exists($_tests_dir . '/includes/functions.php')) {
    echo "Could not find $_tests_dir/includes/functions.php, have you run bin/install-wp-tests.sh ?" . PHP_EOL;
    exit(1);
}

// Give access to tests_add_filter() function.
require_once $_tests_dir . '/includes/functions.php';
tests_add_filter('muplugins_loaded', function () {
    add_filter('wp_die_handler', static function (): void {
        throw new WPDieException();
    });
});

// Load Easy Digital Downloads from the dev dependencies, and EDD Software Licensing when a path to it is given
// (it's a paid plugin, so CI doesn't have it): EDD_SL_PLUGIN_FILE=/path/to/edd-software-licensing.php composer phpunit
// EDD_DOING_TESTS makes EDD create its database tables as it loads, as in EDD's own tests.
define('EDD_DOING_TESTS', true);

tests_add_filter('muplugins_loaded', static function (): void {
    require dirname(__DIR__) . '/vendor/wp-plugin/easy-digital-downloads/easy-digital-downloads.php';

    $software_licensing = getenv('EDD_SL_PLUGIN_FILE');

    if (is_string($software_licensing) && $software_licensing !== '') {
        require $software_licensing;
    }
});

tests_add_filter('muplugins_loaded', static function (): void {
    require dirname(__DIR__) . '/satispress-edd-licensing.php';
});

// Run as multisite when WP_MULTISITE=1 (CI matrix); wp-tests-config.php then defines the network constants.
// Defined here, not in wp-tests-config.php: core's install.php loads that config in a separate process,
// before the network tables exist, and must not boot as multisite.
if (getenv('WP_MULTISITE') === '1' && !defined('WP_TESTS_MULTISITE')) {
    define('WP_TESTS_MULTISITE', true);
}

// Start up the WP testing environment.
require $_tests_dir . '/includes/bootstrap.php';

// SatisPress loads this when it needs it, but it isn't active in these tests.
require_once ABSPATH . 'wp-admin/includes/class-pclzip.php';

// Set up EDD's options and post types.
edd_install();

// Stand-ins for the Software Licensing functions, unless the real plugin is loaded.
require __DIR__ . '/unit/Fixtures/edd-functions.php';
