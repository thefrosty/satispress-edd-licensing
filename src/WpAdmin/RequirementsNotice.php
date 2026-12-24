<?php

declare(strict_types=1);

namespace TheFrosty\SatisPressEddLicensing\WpAdmin;

use TheFrosty\SatisPressEddLicensing\Requirements;
use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use function current_user_can;
use function esc_html;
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
     * @param Requirements $requirements The requirements, whose messages are only translated when they're shown.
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
     * Render one error notice per unmet requirement.
     */
    public function render(): void
    {
        if (!current_user_can(self::CAPABILITY)) {
            return;
        }

        foreach ($this->requirements->getErrors() as $error) {
            wp_admin_notice(esc_html($error), ['type' => 'error']);
        }
    }
}
