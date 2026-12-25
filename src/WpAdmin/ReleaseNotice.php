<?php

declare(strict_types=1);

namespace TheFrosty\SatisPressEddLicensing\WpAdmin;

use TheFrosty\SatisPressEddLicensing\Edd\ComposerSettings;
use TheFrosty\SatisPressEddLicensing\Integration\PackageSource;
use TheFrosty\SatisPressEddLicensing\Release\DownloadReleases;
use TheFrosty\SatisPressEddLicensing\Release\ReleaseStatus;
use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use function __;
use function get_current_screen;
use function in_array;
use function sprintf;
use function wp_enqueue_script;
use const TheFrosty\SatisPressEddLicensing\VERSION;

/**
 * Says on the download's edit screen whether customers can install its current version, or what's missing.
 *
 * It's in the "Composer (SatisPress)" box. The block editor saves meta boxes without loading them again, so a script
 * updates the box after a save, and shows problems as an editor notice too.
 * @package TheFrosty\SatisPressEddLicensing\WpAdmin
 */
class ReleaseNotice extends AbstractHookProvider
{

    /**
     * ID of the element with the message.
     */
    public const string ELEMENT_ID = 'satispress-edd-release-status';

    /**
     * Handle of the script for the block editor.
     */
    public const string SCRIPT_HANDLE = 'satispress-edd-release-status';

    /**
     * ReleaseNotice constructor.
     * @param ComposerSettings $settings Download Composer settings.
     * @param PackageSource $source Has the downloads' releases.
     */
    public function __construct(
        private readonly ComposerSettings $settings,
        private readonly PackageSource $source
    ) {
    }

    /**
     * Add class hooks.
     */
    public function addHooks(): void
    {
        $this->addAction('enqueue_block_editor_assets', [$this, 'enqueueScript']);
    }

    /**
     * The download's release status, or null if it isn't served through Composer.
     * @param int $download_id EDD download ID.
     * @return ReleaseStatus|null
     */
    public function getStatus(int $download_id): ?ReleaseStatus
    {
        return $this->settings->isEnabled($download_id) ?
            $this->source->getReleases()?->getStatus($download_id) : null;
    }

    /**
     * Whether someone has to change the download before customers can install its current version.
     * @param ReleaseStatus|null $status Release status.
     * @return bool
     */
    public function isProblem(?ReleaseStatus $status): bool
    {
        return in_array($status, DownloadReleases::PROBLEMS, true);
    }

    /**
     * What the status means for the download, or an empty string without a status.
     * @param int $download_id EDD download ID.
     * @param ReleaseStatus|null $status Release status.
     * @return string
     */
    public function getMessage(int $download_id, ?ReleaseStatus $status): string
    {
        $message = match ($status) {
            /* translators: %s: Version number. */
            ReleaseStatus::Available => __(
                'Customers can install version %s with Composer.',
                'satispress-edd-licensing'
            ),
            /* translators: %s: Version number. */
            ReleaseStatus::FailedDownload => __(
                'Composer can\'t install version %s: its file can\'t be downloaded, or isn\'t a valid zip.',
                'satispress-edd-licensing'
            ),
            /* translators: %s: Version number. */
            ReleaseStatus::InvalidFile => __(
                'Composer can\'t install version %s: its file isn\'t a valid zip, or has a __MACOSX folder.',
                'satispress-edd-licensing'
            ),
            ReleaseStatus::MissingFile => __(
                'To serve this with Composer, add its zip to the product\'s files.',
                'satispress-edd-licensing'
            ),
            ReleaseStatus::MissingVersion => __(
                'To serve this with Composer, set its version number in the licensing settings, under Versions.',
                'satispress-edd-licensing'
            ),
            /* translators: %s: Version number. */
            ReleaseStatus::NotPublished => __(
                'Customers can install version %s with Composer when the product is published.',
                'satispress-edd-licensing'
            ),
            /* translators: %s: Version number. */
            ReleaseStatus::Pending => __(
                'Version %s is ready for Composer. SatisPress adds it the next time it loads its packages.',
                'satispress-edd-licensing'
            ),
            null => '',
        };

        return sprintf($message, (string)$this->source->getReleases()?->getVersion($download_id));
    }

    /**
     * Load the script that updates the message on the download's block editor.
     */
    protected function enqueueScript(): void
    {
        if (get_current_screen()?->post_type !== ComposerSettings::POST_TYPE) {
            return;
        }

        wp_enqueue_script(
            self::SCRIPT_HANDLE,
            $this->getPlugin()->getUrl('assets/js/release-status.js'),
            ['wp-a11y', 'wp-api-fetch', 'wp-data', 'wp-edit-post', 'wp-notices'],
            VERSION,
            true
        );
    }
}
