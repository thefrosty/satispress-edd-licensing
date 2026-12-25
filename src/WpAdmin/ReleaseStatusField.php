<?php

declare(strict_types=1);

namespace TheFrosty\SatisPressEddLicensing\WpAdmin;

use Override;
use TheFrosty\SatisPressEddLicensing\RestApi\ReleaseStatusRoute;
use TheFrosty\WpUtilities\PostMeta\Fields\AbstractField;
use function esc_attr;
use function esc_html;
use function get_the_ID;

/**
 * Shows the download's release status in the meta box. It has no input, so nothing is saved.
 * @package TheFrosty\SatisPressEddLicensing\WpAdmin
 */
class ReleaseStatusField extends AbstractField
{

    /**
     * Field ID.
     */
    public const string ID = 'satispress_edd_release_status';

    /**
     * ReleaseStatusField constructor.
     * @param ReleaseNotice $notice Release status messages.
     */
    public function __construct(private readonly ReleaseNotice $notice)
    {
        parent::__construct(['id' => self::ID]);
    }

    #[Override]
    public function render(): void
    {
        $download_id = (int)get_the_ID();
        $status = $this->notice->getStatus($download_id);
        ?>
        <p id="<?php echo esc_attr(ReleaseNotice::ELEMENT_ID); ?>"
           class="notice inline <?php echo $this->notice->isProblem($status) ? 'notice-warning' : 'notice-info'; ?>"
           data-path="<?php echo esc_attr(ReleaseStatusRoute::getPath($download_id)); ?>"
           <?php echo $status === null ? 'hidden' : ''; ?>
        ><?php echo esc_html($this->notice->getMessage($download_id, $status)); ?></p>
        <?php
    }
}
