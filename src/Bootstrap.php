<?php

declare(strict_types=1);

namespace TheFrosty\SatisPressEddLicensing;

use Dwnload\EddSoftwareLicenseManager\Edd\License;
use Dwnload\EddSoftwareLicenseManager\Edd\LicenseManager;
use Dwnload\EddSoftwareLicenseManager\Edd\PluginUpdater;
use Dwnload\WpSettingsApi\SettingsApiFactory;
use Dwnload\WpSettingsApi\WpSettingsApi;
use TheFrosty\SatisPressEddLicensing\Authentication\LicenseContext;
use TheFrosty\SatisPressEddLicensing\Authentication\LicensePermissions;
use TheFrosty\SatisPressEddLicensing\Authentication\LicenseServer;
use TheFrosty\SatisPressEddLicensing\Authentication\ServiceUser;
use TheFrosty\SatisPressEddLicensing\Edd\ComposerDownloads;
use TheFrosty\SatisPressEddLicensing\Edd\ComposerSettings;
use TheFrosty\SatisPressEddLicensing\Edd\Licenses;
use TheFrosty\SatisPressEddLicensing\Edd\SoftwareLicensing;
use TheFrosty\SatisPressEddLicensing\Integration\LicenseAuthentication;
use TheFrosty\SatisPressEddLicensing\Integration\PackageSource;
use TheFrosty\SatisPressEddLicensing\RestApi\ReleaseStatusRoute;
use TheFrosty\SatisPressEddLicensing\WpAdmin\DownloadSettings;
use TheFrosty\SatisPressEddLicensing\WpAdmin\LicenseField;
use TheFrosty\SatisPressEddLicensing\WpAdmin\OutdatedLibraryNotice;
use TheFrosty\SatisPressEddLicensing\WpAdmin\ReleaseNotice;
use TheFrosty\SatisPressEddLicensing\WpAdmin\RequirementsNotice;
use TheFrosty\WpUtilities\Plugin\Plugin;
use TheFrosty\WpUtilities\Plugin\PluginFactory;
use TheFrosty\WpUtilities\Utils\Composer;
use TheFrosty\WpUtilities\WpAdmin\AddPluginIcons;
use TheFrosty\WpUtilities\WpAdmin\DisablePluginAutoUpdates;
use TheFrosty\WpUtilities\WpAdmin\DisablePluginUpdateCheck;

/**
 * Builds the plugin once every other plugin has loaded.
 * @package TheFrosty\SatisPressEddLicensing
 */
class Bootstrap
{

    /**
     * Store that sells and updates this plugin.
     */
    public const string API_URL = 'https://frosty.media/';

    /**
     * Author name sent to the store.
     */
    public const string AUTHOR = 'Frosty Media';

    /**
     * AddPluginIcons' key for an SVG icon. Its own constant is new in wp-utilities 4.8.4, and another plugin can load
     * an older version of that class.
     */
    public const string ICON_SVG = 'svg';

    /**
     * EDD download ID of this plugin on the store.
     */
    public const int ITEM_ID = 248223;

    /**
     * Product name on the store; must match the EDD download title.
     */
    public const string ITEM_NAME = 'SatisPress EDD Licensing';

    /**
     * Prefix of the settings page's options.
     */
    public const string SETTINGS_PREFIX = 'satispress_edd_licensing_';

    /**
     * Plugin slug. The license's settings page has the same slug.
     */
    public const string SLUG = 'satispress-edd-licensing';

    /**
     * Build and initialize the plugin.
     * @param string $file Main plugin file.
     * @return Plugin
     */
    public static function init(string $file = FILE): Plugin
    {
        $plugin = PluginFactory::create(self::SLUG, $file);
        self::addLicensing($plugin, $file);
        // PluginUpdater only shows icons the store sends, so add the plugin's own.
        $plugin->add(new AddPluginIcons([self::ICON_SVG => $plugin->getUrl('assets/icon.svg')]));
        $requirements = new Requirements();

        if (!$requirements->areMet()) {
            $plugin->add(new RequirementsNotice($requirements));
            $plugin->initialize();

            return $plugin;
        }

        $settings = new ComposerSettings();
        $downloads = new ComposerDownloads($settings);
        $context = new LicenseContext();
        $user = new ServiceUser();
        $source = new PackageSource($downloads, $settings, new SoftwareLicensing());
        $notice = new ReleaseNotice($settings, $source);

        $plugin
            ->add($source)
            ->add($notice)
            ->add(new ReleaseStatusRoute($notice))
            ->add(new DownloadSettings($notice))
            ->add(new OutdatedLibraryNotice())
            ->add($user)
            ->add(new LicensePermissions($context, $user, $downloads))
            ->add(new LicenseAuthentication(new LicenseServer(new Licenses(), $context, $user)));

        $plugin->initialize();

        return $plugin;
    }

    /**
     * This plugin's own license: its settings page and updates from the store.
     *
     * A lapsed license stops updates, but never Composer access for the store's customers. This runs for every
     * request, because WordPress checks licenses and updates with cron, and even if the requirements aren't met,
     * because an update can be what fixes that. Composer updates the plugin if it was installed with Composer.
     * @param Plugin $plugin Plugin instance.
     * @param string $file Main plugin file.
     */
    protected static function addLicensing(Plugin $plugin, string $file): void
    {
        $data = [
            'api_url' => self::API_URL,
            'author' => self::AUTHOR,
            'item_id' => self::ITEM_ID,
            'item_name' => self::ITEM_NAME,
            'license' => License::getLicenseKey(self::SLUG),
            'version' => VERSION,
        ];

        $settings = SettingsApiFactory::create([
            'domain' => self::SLUG,
            'file' => $file,
            'menu-slug' => self::SLUG,
            'menu-title' => self::ITEM_NAME,
            'page-title' => self::ITEM_NAME,
            'prefix' => self::SETTINGS_PREFIX,
            'version' => VERSION,
        ]);

        $plugin
            ->add(new WpSettingsApi($settings))
            ->add(new LicenseManager($plugin, $data))
            ->add(new LicenseField());

        if (Composer::isComposerInstall($plugin)) {
            $plugin
                ->add(new DisablePluginAutoUpdates())
                ->add(new DisablePluginUpdateCheck());

            return;
        }

        $plugin->add(new PluginUpdater(self::API_URL, $file, $data));
    }
}
