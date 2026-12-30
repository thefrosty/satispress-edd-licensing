<?php

declare(strict_types=1);

namespace TheFrosty\SatisPressEddLicensing\WpAdmin;

use TheFrosty\SatisPressEddLicensing\Edd\ComposerSettings;
use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use TheFrosty\WpUtilities\PostMeta\Fields\Checkbox;
use TheFrosty\WpUtilities\PostMeta\Fields\Select;
use TheFrosty\WpUtilities\PostMeta\FieldsRegistrar;
use TheFrosty\WpUtilities\PostMeta\MetaBoxContext;
use TheFrosty\WpUtilities\PostMeta\PostMetaManager;
use function __;
use function get_current_screen;
use function is_admin;
use function sanitize_title;
use function wp_enqueue_style;
use const TheFrosty\SatisPressEddLicensing\VERSION;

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
     * Handle of the meta box's stylesheet.
     */
    public const string STYLE_HANDLE = 'satispress-edd-download-settings';

    /**
     * DownloadSettings constructor.
     * @param ReleaseNotice $notice Release status messages.
     */
    public function __construct(private readonly ReleaseNotice $notice)
    {
    }

    /**
     * Add class hooks.
     */
    public function addHooks(): void
    {
        $this->addAction('admin_enqueue_scripts', [$this, 'enqueueStyle']);
        $this->addAction('init', [$this, 'register']);
    }

    /**
     * Load the meta box's stylesheet on the download's edit screen.
     */
    protected function enqueueStyle(): void
    {
        $screen = get_current_screen();

        if ($screen?->base !== 'post' || $screen->post_type !== ComposerSettings::POST_TYPE) {
            return;
        }

        wp_enqueue_style(
            self::STYLE_HANDLE,
            $this->getPlugin()->getUrl('assets/css/download-settings.css'),
            [],
            VERSION
        );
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
            'field' => SlugField::class,
            'id' => ComposerSettings::META_SLUG,
            'label' => __('Package slug', 'satispress-edd-licensing'),
            // Not `sanitize_title` itself: WordPress also passes the meta key, its fallback for an empty title.
            'sanitize_callback' => static fn(mixed $slug): string => sanitize_title((string)$slug),
            'single' => true,
        ], ComposerSettings::POST_TYPE);

        if (!is_admin() || OutdatedLibraryNotice::isOutdated()) {
            return;
        }

        $manager = new PostMetaManager(
            self::BOX_ID,
            __('Composer (SatisPress)', 'satispress-edd-licensing'),
            [
                ReleaseStatusField::ID => new ReleaseStatusField($this->notice),
                ...FieldsRegistrar::all(PostMetaManager::OBJECT_TYPE)[ComposerSettings::POST_TYPE] ?? [],
            ],
            ComposerSettings::POST_TYPE,
            MetaBoxContext::SIDE
        );
        $manager->addHooks();
    }
}
