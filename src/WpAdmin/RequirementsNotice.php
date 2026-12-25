<?php

declare(strict_types=1);

namespace TheFrosty\SatisPressEddLicensing\WpAdmin;

use TheFrosty\SatisPressEddLicensing\Requirements;
use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use function _n;
use function array_map;
use function count;
use function current_user_can;
use function esc_html;
use function implode;
use function sprintf;
use function wp_admin_notice;

/**
 * Explains in the admin why the plugin isn't running.
 * @package TheFrosty\SatisPressEddLicensing\WpAdmin
 */
class RequirementsNotice extends AbstractHookProvider
{

    /**
     * Capability needed to see the notice.
     */
    public const string CAPABILITY = 'activate_plugins';

    /**
     * RequirementsNotice constructor.
     * @param Requirements $requirements The requirements. They're only translated when the notice is shown.
     */
    public function __construct(private readonly Requirements $requirements)
    {
    }

    /**
     * Add class hooks.
     */
    public function addHooks(): void
    {
        $this->addAction('admin_notices', [$this, 'render']);
        $this->addAction('network_admin_notices', [$this, 'render']);
    }

    /**
     * Render one error notice that lists the unmet requirements.
     */
    public function render(): void
    {
        if (!current_user_can(self::CAPABILITY)) {
            return;
        }

        $unmet = $this->requirements->getUnmet();
        $message = sprintf(
            '<p>%s</p><ul class="ul-disc"><li>%s</li></ul>',
            esc_html(
                _n(
                    'SatisPress EDD Licensing is not running. This plugin needs to be active:',
                    'SatisPress EDD Licensing is not running. These plugins need to be active:',
                    count($unmet),
                    'satispress-edd-licensing'
                )
            ),
            implode('</li><li>', array_map(esc_html(...), $unmet))
        );

        wp_admin_notice($message, ['paragraph_wrap' => false, 'type' => 'error']);
    }
}
