<?php

declare(strict_types=1);

namespace TheFrosty\SatisPressEddLicensing\Edd;

use TheFrosty\WpUtilities\PostMeta\Fields\Checkbox;
use function get_post_field;
use function get_post_meta;
use function in_array;
use function sanitize_title;

/**
 * Reads a download's Composer settings: whether it's served, as which package type and slug.
 * @package TheFrosty\SatisPressEddLicensing\Edd
 */
class ComposerSettings
{

    /**
     * Meta key: whether the download is served through Composer.
     */
    public const string META_ENABLED = '_satispress_edd_enabled';

    /**
     * Meta key: the package slug, which is also the Composer package name after the vendor.
     */
    public const string META_SLUG = '_satispress_edd_slug';

    /**
     * Meta key: the package type, one of `TYPES`.
     */
    public const string META_TYPE = '_satispress_edd_type';

    /**
     * EDD's download post type.
     */
    public const string POST_TYPE = 'download';

    /**
     * Package types a download can be served as.
     */
    public const array TYPES = [self::TYPE_PLUGIN, self::TYPE_THEME];

    /**
     * Package type for WordPress plugins (SatisPress' `plugin`).
     */
    public const string TYPE_PLUGIN = 'plugin';

    /**
     * Package type for WordPress themes (SatisPress' `theme`).
     */
    public const string TYPE_THEME = 'theme';

    /**
     * Whether the download is served through Composer.
     * @param int $download_id EDD download ID.
     * @return bool
     */
    public function isEnabled(int $download_id): bool
    {
        return get_post_meta($download_id, self::META_ENABLED, true) === Checkbox::DEFAULT_OPTION_VALUE;
    }

    /**
     * The package slug: the saved slug, or the download's post slug.
     * @param int $download_id EDD download ID.
     * @return string
     */
    public function getSlug(int $download_id): string
    {
        $slug = sanitize_title((string)get_post_meta($download_id, self::META_SLUG, true));

        return $slug !== '' ? $slug : (string)get_post_field('post_name', $download_id);
    }

    /**
     * The package type, defaulting to a plugin.
     * @param int $download_id EDD download ID.
     * @return string
     */
    public function getType(int $download_id): string
    {
        $type = (string)get_post_meta($download_id, self::META_TYPE, true);

        return in_array($type, self::TYPES, true) ? $type : self::TYPE_PLUGIN;
    }
}
