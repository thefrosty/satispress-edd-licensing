<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPressEddLicensing\WpAdmin;

use TheFrosty\SatisPressEddLicensing\Requirements;
use TheFrosty\SatisPressEddLicensing\WpAdmin\RequirementsNotice;
use WP_UnitTestCase;

/**
 * Tests for the admin notice shown when requirements aren't met.
 * @package TheFrosty\Tests\SatisPressEddLicensing\WpAdmin
 */
class RequirementsNoticeTest extends WP_UnitTestCase
{

    private const array UNMET = ['First plugin', 'Second <plugin>'];

    public function testNoticesRenderOnAdminNoticeHooks(): void
    {
        $this->setAdministrator();

        // Only this notice: EDD's own notices need the full admin. Hooks are restored after each test.
        remove_all_actions('admin_notices');
        remove_all_actions('network_admin_notices');
        (new RequirementsNotice($this->getRequirements()))->addHooks();

        foreach (['admin_notices', 'network_admin_notices'] as $hook) {
            \ob_start();
            do_action($hook);
            $output = (string)\ob_get_clean();

            $this->assertStringContainsString('First plugin', $output, $hook);
        }
    }

    public function testListsEveryRequirementInOneNotice(): void
    {
        $this->setAdministrator();

        $output = $this->render();

        $this->assertSame(1, substr_count($output, 'notice-error'));
        $this->assertStringContainsString('<li>First plugin</li><li>Second &lt;plugin&gt;</li>', $output);
    }

    public function testHiddenFromUsersWhoCannotActivatePlugins(): void
    {
        wp_set_current_user(self::factory()->user->create(['role' => 'editor']));

        $this->assertSame('', $this->render());
    }

    /**
     * Requirements that aren't met.
     */
    private function getRequirements(): Requirements
    {
        return new class (self::UNMET) extends Requirements {

            /**
             * @param string[] $unmet Unmet requirements.
             */
            public function __construct(private readonly array $unmet)
            {
            }

            public function getUnmet(): array
            {
                return $this->unmet;
            }
        };
    }

    /**
     * Log in as a user who can activate plugins: on multisite, only super admins can.
     */
    private function setAdministrator(): void
    {
        $user_id = self::factory()->user->create(['role' => 'administrator']);

        if (is_multisite()) {
            grant_super_admin($user_id);
        }

        wp_set_current_user($user_id);
    }

    private function render(): string
    {
        \ob_start();
        (new RequirementsNotice($this->getRequirements()))->render();

        return (string)\ob_get_clean();
    }
}
