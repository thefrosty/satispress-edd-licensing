<?php

declare(strict_types=1);

namespace TheFrosty\SatisPressEddLicensing;

use Dwnload\EddSoftwareLicenseManager\Edd\License;
use Dwnload\EddSoftwareLicenseManager\Edd\LicenseManager;
use Dwnload\EddSoftwareLicenseManager\Edd\PluginUpdater;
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
use TheFrosty\SatisPressEddLicensing\WpAdmin\DownloadSettings;
use TheFrosty\SatisPressEddLicensing\WpAdmin\RequirementsNotice;
use TheFrosty\WpUtilities\Plugin\Plugin;
use TheFrosty\WpUtilities\Plugin\PluginFactory;
use function is_admin;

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
     * EDD download ID of this plugin on the store.
     *
     * @todo Set once the product exists on frosty.media.
     */
    public const int ITEM_ID = 0;

    /**
     * Product name on the store; must match the EDD download title.
     */
    public const string ITEM_NAME = 'SatisPress EDD Licensing';

    /**
     * Plugin slug.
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
        $requirements = new Requirements();

        if (!$requirements->areMet()) {
            $plugin->add(new RequirementsNotice($requirements->getErrors()));
            $plugin->initialize();

            return $plugin;
        }

        $settings = new ComposerSettings();
        $downloads = new ComposerDownloads($settings);
        $context = new LicenseContext();
        $user = new ServiceUser();

        $plugin
            ->add(new DownloadSettings())
            ->add(new PackageSource($downloads, $settings, new SoftwareLicensing()))
            ->add($user)
            ->add(new LicensePermissions($context, $user, $downloads))
            ->add(new LicenseAuthentication(new LicenseServer(new Licenses(), $context, $user)));

        if (is_admin()) {
            self::addLicensing($plugin, $file);
        }

        $plugin->initialize();

        return $plugin;
    }

    /**
     * This plugin's own license: its settings field and updates from the store.
     *
     * A lapsed license stops updates, but never Composer access for the store's customers.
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

        $plugin
            ->add(new LicenseManager($plugin, $data))
            ->add(new PluginUpdater(self::API_URL, $file, $data));
    }
}
