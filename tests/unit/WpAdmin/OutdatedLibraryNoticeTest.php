<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPressEddLicensing\WpAdmin;

use ReflectionMethod;
use TheFrosty\SatisPressEddLicensing\WpAdmin\OutdatedLibraryNotice;
use WP_UnitTestCase;
use function dirname;
use function escapeshellarg;
use function exec;
use function realpath;
use function symlink;
use function uniqid;

/**
 * Tests for the notice about an old copy of wp-utilities.
 * @package TheFrosty\Tests\SatisPressEddLicensing\WpAdmin
 */
class OutdatedLibraryNoticeTest extends WP_UnitTestCase
{

    public function testOldLibraryIsFound(): void
    {
        $this->assertFalse(OutdatedLibraryNotice::isOutdated());
        $this->assertSame(
            'outdated',
            exec(PHP_BINARY . ' ' . escapeshellarg(dirname(__DIR__) . '/Fixtures/old-wp-utilities.php'))
        );
    }

    public function testThereIsNoNoticeWithACurrentLibrary(): void
    {
        wp_set_current_user(self::factory()->user->create(['role' => 'administrator']));
        \ob_start();
        (new ReflectionMethod(OutdatedLibraryNotice::class, 'render'))->invoke(new OutdatedLibraryNotice());

        $this->assertSame('', \ob_get_clean());
    }

    /**
     * A symbolic link, as on a local site that uses plugins from their repositories.
     */
    public function testFindsTheNameOfALinkedPlugin(): void
    {
        $target = get_temp_dir() . uniqid('old-library-', true);
        $link = WP_PLUGIN_DIR . '/old-library';
        // A new WordPress install may not have the directory.
        wp_mkdir_p(WP_PLUGIN_DIR);
        wp_mkdir_p($target);
        file_put_contents("$target/old-library.php", "<?php\n/* Plugin Name: Old Library */");
        symlink($target, $link);
        wp_register_plugin_realpath("$link/old-library.php");
        wp_cache_delete('plugins', 'plugins');

        $name = $this->getPluginName(realpath($target) . '/vendor/thefrosty/wp-utilities/src/PostMetaManager.php');

        unlink($link);
        unlink("$target/old-library.php");
        rmdir($target);
        unset($GLOBALS['wp_plugin_paths'][$link]);
        wp_cache_delete('plugins', 'plugins');

        $this->assertSame('Old Library', $name);
    }

    public function testFileOutsidePluginsHasNoPluginName(): void
    {
        $this->assertNull($this->getPluginName('/srv/site/vendor/thefrosty/wp-utilities/src/PostMetaManager.php'));
    }

    private function getPluginName(string $path): ?string
    {
        return (new ReflectionMethod(OutdatedLibraryNotice::class, 'getPluginName'))
            ->invoke(new OutdatedLibraryNotice(), $path);
    }
}
