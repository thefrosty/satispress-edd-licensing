<?php

declare(strict_types=1);

namespace TheFrosty\SatisPressEddLicensing\WpAdmin;

use TheFrosty\SatisPressEddLicensing\Edd\ComposerSettings;
use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use TheFrosty\WpUtilities\PostMeta\Fields\Checkbox;
use TheFrosty\WpUtilities\PostMeta\Fields\Select;
use TheFrosty\WpUtilities\PostMeta\Fields\Text;
use TheFrosty\WpUtilities\PostMeta\FieldsRegistrar;
use TheFrosty\WpUtilities\PostMeta\MetaBoxContext;
use TheFrosty\WpUtilities\PostMeta\PostMetaManager;
use function __;
use function is_admin;

/**
 * Composer settings on each EDD download: whether it's served, and as which package type and slug.
 * @package TheFrosty\SatisPressEddLicensing\WpAdmin
 */
class DownloadSettings extends AbstractHookProvider
{

    /**
     * Meta box ID.
     */
    public const string BOX_ID = 'satispress_edd_composer';

    /**
     * Add class hooks.
     */
    public function addHooks(): void
    {
        $this->addAction('init', [$this, 'register']);
    }

    /**
     * Register the meta keys, and the meta box in the admin.
     */
    protected function register(): void
    {
        FieldsRegistrar::add([
            'default' => Checkbox::UNCHECKED,
            'field' => Checkbox::class,
            'id' => ComposerSettings::META_ENABLED,
            'label' => __('Serve with Composer', 'satispress-edd-licensing'),
            'single' => true,
        ], ComposerSettings::POST_TYPE);

        FieldsRegistrar::add([
            'default' => ComposerSettings::TYPE_PLUGIN,
            'field' => Select::class,
            'id' => ComposerSettings::META_TYPE,
            'label' => __('Package type', 'satispress-edd-licensing'),
            'options' => [
                ComposerSettings::TYPE_PLUGIN => __('Plugin', 'satispress-edd-licensing'),
                ComposerSettings::TYPE_THEME => __('Theme', 'satispress-edd-licensing'),
            ],
            'single' => true,
        ], ComposerSettings::POST_TYPE);

        FieldsRegistrar::add([
            'description' => __(
                'The Composer package name after the vendor. Leave empty to use the download slug.',
                'satispress-edd-licensing'
            ),
            'field' => Text::class,
            'id' => ComposerSettings::META_SLUG,
            'label' => __('Package slug', 'satispress-edd-licensing'),
            'sanitize_callback' => 'sanitize_title',
            'single' => true,
        ], ComposerSettings::POST_TYPE);

        if (!is_admin()) {
            return;
        }

        $manager = new PostMetaManager(
            self::BOX_ID,
            __('Composer (SatisPress)', 'satispress-edd-licensing'),
            null,
            ComposerSettings::POST_TYPE,
            MetaBoxContext::SIDE
        );
        $manager->addHooks();
    }
}
