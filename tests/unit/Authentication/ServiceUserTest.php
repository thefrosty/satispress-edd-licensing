<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPressEddLicensing\Authentication;

use TheFrosty\SatisPressEddLicensing\Authentication\ServiceUser;
use WP_Error;
use WP_UnitTestCase;

/**
 * Tests for the user license key requests act as.
 * @package TheFrosty\Tests\SatisPressEddLicensing\Authentication
 */
class ServiceUserTest extends WP_UnitTestCase
{

    public function testCreatesOneUserWithNoRole(): void
    {
        $service = new ServiceUser();
        $user_id = $service->getId();
        $user = get_userdata($user_id);

        $this->assertGreaterThan(0, $user_id);
        $this->assertSame(ServiceUser::LOGIN, $user->user_login);
        $this->assertSame([], $user->roles);
        $this->assertSame($user_id, $service->getId());
        $this->assertTrue($service->is($user_id));
    }

    public function testFindsTheUserAgainWhenTheOptionIsLost(): void
    {
        $service = new ServiceUser();
        $user_id = $service->getId();
        delete_option(ServiceUser::OPTION);

        $this->assertSame($user_id, $service->getId());
    }

    public function testOtherUsersAreNotTheServiceUser(): void
    {
        $service = new ServiceUser();
        $service->getId();

        $this->assertFalse($service->is(self::factory()->user->create()));
        $this->assertFalse($service->is(0));
    }

    public function testCannotLogInOrUseApplicationPasswords(): void
    {
        $service = new ServiceUser();
        $service->addHooks();
        $user = get_userdata($service->getId());
        wp_set_password('known-password', $user->ID);

        $result = wp_authenticate(ServiceUser::LOGIN, 'known-password');

        $this->assertInstanceOf(WP_Error::class, $result);
        $this->assertSame('satispress_edd_licensing_service_user', $result->get_error_code());
        $this->assertFalse(apply_filters('wp_is_application_passwords_available_for_user', true, $user));

        $other = get_userdata(self::factory()->user->create());
        $this->assertTrue(apply_filters('wp_is_application_passwords_available_for_user', true, $other));
    }
}
