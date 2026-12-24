<?php

declare(strict_types=1);

namespace TheFrosty\SatisPressEddLicensing\Edd;

use TheFrosty\WpUtilities\Api\WpQueryTrait;
use TheFrosty\WpUtilities\PostMeta\Fields\Checkbox;
use function array_map;
use function array_values;

/**
 * Finds the published downloads that are served through Composer.
 * @package TheFrosty\SatisPressEddLicensing\Edd
 */
class ComposerDownloads
{

    use WpQueryTrait;

    /**
     * Only published downloads are served.
     */
    public const string POST_STATUS = 'publish';

    /**
     * ComposerDownloads constructor.
     * @param ComposerSettings $settings Download Composer settings.
     */
    public function __construct(private readonly ComposerSettings $settings)
    {
    }

    /**
     * IDs of published downloads served through Composer.
     * @return int[]
     */
    public function getIds(): array
    {
        // phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value
        $ids = $this->wpQueryGetAllIds(ComposerSettings::POST_TYPE, [
            'meta_key' => ComposerSettings::META_ENABLED,
            'meta_value' => Checkbox::DEFAULT_OPTION_VALUE,
            'post_status' => self::POST_STATUS,
        ]);
        // phpcs:enable

        return array_values(array_map('intval', $ids));
    }

    /**
     * Package slugs of the served downloads, keyed by download ID.
     * @return array<int, string>
     */
    public function getSlugs(): array
    {
        $slugs = [];

        foreach ($this->getIds() as $download_id) {
            $slugs[$download_id] = $this->settings->getSlug($download_id);
        }

        return $slugs;
    }
}
