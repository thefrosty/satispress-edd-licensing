<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPressEddLicensing;

use Dwnload\EddSoftwareLicenseManager\Edd\LicenseManager;
use Dwnload\EddSoftwareLicenseManager\Edd\PluginUpdater;
use Dwnload\WpSettingsApi\Api\SettingField;
use Dwnload\WpSettingsApi\Settings\FieldManager;
use Dwnload\WpSettingsApi\Settings\SectionManager;
use Dwnload\WpSettingsApi\WpSettingsApi;
use ReflectionProperty;
use TheFrosty\SatisPressEddLicensing\Bootstrap;
use TheFrosty\WpUtilities\Plugin\Plugin;
use TheFrosty\WpUtilities\Plugin\PluginFactory;
use TheFrosty\WpUtilities\WpAdmin\DisablePluginAutoUpdates;
use TheFrosty\WpUtilities\WpAdmin\DisablePluginUpdateCheck;
use WP_UnitTestCase;

/**
 * Tests for this plugin's own license and updates.
 * @package TheFrosty\Tests\SatisPressEddLicensing
 */
class BootstrapTest extends WP_UnitTestCase
{

    private string $directory;

    /**
     * The plugins that already started. PluginFactory only creates one plugin for each slug.
     * @var array<string, Plugin>
     */
    private array $plugins;

    public function set_up(): void
    {
        parent::set_up();
        $instances = new ReflectionProperty(PluginFactory::class, 'instances');
        $this->plugins = $instances->getValue();
        $instances->setValue(null, []);
        // The plugin that already started also has a license field.
        remove_all_actions(WpSettingsApi::HOOK_INIT);
        (new ReflectionProperty(FieldManager::class, 'settings_fields'))->setValue(null, []);
        $this->directory = get_temp_dir() . uniqid('satispress-edd-', true);
        wp_mkdir_p($this->directory . '/vendor');
        touch($this->directory . '/plugin.php');
    }

    public function tear_down(): void
    {
        array_map(wp_delete_file(...), glob($this->directory . '/{,vendor/}*.php', GLOB_BRACE));
        rmdir($this->directory . '/vendor');
        rmdir($this->directory);
        (new ReflectionProperty(PluginFactory::class, 'instances'))->setValue(null, $this->plugins);
        parent::tear_down();
    }

    public function testLicenseAndUpdatesWorkOutsideTheAdmin(): void
    {
        touch($this->directory . '/vendor/autoload.php');
        $this->assertFalse(is_admin());

        $providers = $this->getProviders();

        $this->assertContains(WpSettingsApi::class, $providers);
        $this->assertContains(LicenseManager::class, $providers);
        $this->assertContains(PluginUpdater::class, $providers);
        $this->assertNotContains(DisablePluginUpdateCheck::class, $providers);
    }

    public function testComposerInstallIsNotUpdatedByWordPress(): void
    {
        $providers = $this->getProviders();

        $this->assertContains(LicenseManager::class, $providers);
        $this->assertNotContains(PluginUpdater::class, $providers);
        $this->assertContains(DisablePluginAutoUpdates::class, $providers);
        $this->assertContains(DisablePluginUpdateCheck::class, $providers);
    }

    public function testLicenseFieldIsOnTheSettingsPage(): void
    {
        $settings = Bootstrap::init($this->directory . '/plugin.php')->getInit()->getWpHookObject(WpSettingsApi::class);

        do_action(WpSettingsApi::HOOK_INIT, new SectionManager($settings), new FieldManager(), $settings);

        $fields = FieldManager::getFields()[LicenseManager::SETTINGS_SECTION_ID] ?? [];

        $this->assertCount(1, $fields);
        $this->assertInstanceOf(SettingField::class, $fields[0]);
        $this->assertSame(Bootstrap::SLUG, $fields[0]->getName());
        $this->assertSame($fields[0]->getLabel(), $fields[0]->getAttributes()['aria-label']);
    }

    /**
     * Start the plugin, and get the classes of its hook providers.
     * @return string[]
     */
    private function getProviders(): array
    {
        $plugin = Bootstrap::init($this->directory . '/plugin.php');

        return array_values(array_map(get_class(...), $plugin->getInit()->getWpHooks()));
    }
}
