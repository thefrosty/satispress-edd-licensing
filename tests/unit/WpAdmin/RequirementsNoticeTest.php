<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPressEddLicensing\WpAdmin;

use TheFrosty\SatisPressEddLicensing\WpAdmin\RequirementsNotice;
use WP_UnitTestCase;

/**
 * Tests for the admin notice shown when requirements aren't met.
 * @package TheFrosty\Tests\SatisPressEddLicensing\WpAdmin
 */
class RequirementsNoticeTest extends WP_UnitTestCase
{

    private const array ERRORS = ['First problem.', 'Second <problem>.'];

    public function testHooksAreAdded(): void
    {
        $notice = new RequirementsNotice(self::ERRORS);
        $notice->addHooks();

        $this->assertSame(10, has_action('admin_notices', [$notice, 'render']));
        $this->assertSame(10, has_action('network_admin_notices', [$notice, 'render']));
    }

    public function testRendersEachErrorEscaped(): void
    {
        wp_set_current_user(self::factory()->user->create(['role' => 'administrator']));

        $output = $this->render();

        $this->assertSame(2, substr_count($output, 'notice-error'));
        $this->assertStringContainsString('First problem.', $output);
        $this->assertStringContainsString('Second &lt;problem&gt;.', $output);
    }

    public function testHiddenFromUsersWhoCannotActivatePlugins(): void
    {
        wp_set_current_user(self::factory()->user->create(['role' => 'editor']));

        $this->assertSame('', $this->render());
    }

    private function render(): string
    {
        \ob_start();
        (new RequirementsNotice(self::ERRORS))->render();

        return (string)\ob_get_clean();
    }
}
