<?php

declare(strict_types=1);

namespace TheFrosty\SatisPressEddLicensing\WpAdmin;

use ReflectionClass;
use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use TheFrosty\WpUtilities\PostMeta\PostMetaManager;
use function __;
use function array_first;
use function current_user_can;
use function defined;
use function esc_html;
use function explode;
use function get_plugins;
use function plugin_basename;
use function sprintf;
use function wp_admin_notice;

/**
 * Says which plugin has a copy of wp-utilities that's too old for the "Composer (SatisPress)" box.
 *
 * Many plugins bundle wp-utilities, and PHP uses the first copy it finds for all of them. So it can be older than the
 * version this plugin requires. Everything except the box works with older versions, so customers keep their access.
 * @package TheFrosty\SatisPressEddLicensing\WpAdmin
 */
class OutdatedLibraryNotice extends AbstractHookProvider
{

    /**
     * Constant that's new in wp-utilities 4.8.0. Older versions can't add a meta box to downloads.
     */
    private const string NEW_CONSTANT = PostMetaManager::class . '::OBJECT_TYPE';

    /**
     * Whether the loaded copy of wp-utilities can't add the box.
     * @return bool
     */
    public static function isOutdated(): bool
    {
        return !defined(self::NEW_CONSTANT);
    }

    /**
     * Add class hooks.
     */
    public function addHooks(): void
    {
        $this->addAction('admin_notices', [$this, 'render']);
    }

    /**
     * Render the notice, for people who can update plugins or turn them off.
     */
    protected function render(): void
    {
        if (!self::isOutdated() || !current_user_can(RequirementsNotice::CAPABILITY)) {
            return;
        }

        $path = $this->getLibraryPath();
        $name = $this->getPluginName($path);
        $message = $name === null ?
            /* translators: %s: Path of a file. */
            __(
                'Products don\'t have their Composer settings. Update the wp-utilities library: %s',
                'satispress-edd-licensing'
            ) :
            /* translators: %s: Plugin name. */
            __(
                'Products don\'t have their Composer settings. Update or deactivate %s: its wp-utilities library is old.',
                'satispress-edd-licensing'
            );

        wp_admin_notice(
            sprintf('<strong>SatisPress EDD Licensing:</strong> %s', esc_html(sprintf($message, $name ?? $path))),
            ['type' => 'warning']
        );
    }

    /**
     * Path of a file in the loaded copy of wp-utilities.
     * @return string
     */
    protected function getLibraryPath(): string
    {
        return (string)new ReflectionClass(PostMetaManager::class)->getFileName();
    }

    /**
     * Name of the plugin that a file belongs to, or null if it isn't in a plugin.
     * @param string $path Absolute path of the file. Plugins can be symbolic links.
     * @return string|null
     */
    protected function getPluginName(string $path): ?string
    {
        $directory = explode('/', plugin_basename($path))[0];

        return array_first(get_plugins("/$directory"))['Name'] ?? null;
    }
}
