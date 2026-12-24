<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPressEddLicensing\Integration;

use DI\Container;
use TheFrosty\SatisPressEddLicensing\Authentication\LicenseContext;
use TheFrosty\SatisPressEddLicensing\Authentication\LicenseServer;
use TheFrosty\SatisPressEddLicensing\Authentication\ServiceUser;
use TheFrosty\SatisPressEddLicensing\Edd\Licenses;
use TheFrosty\SatisPressEddLicensing\Integration\LicenseAuthentication;
use TheFrosty\WpUtilities\Plugin\Plugin;
use WP_UnitTestCase;

/**
 * Tests for adding license key authentication to SatisPress.
 * @package TheFrosty\Tests\SatisPressEddLicensing\Integration
 */
class LicenseAuthenticationTest extends WP_UnitTestCase
{

    private LicenseServer $server;

    public function set_up(): void
    {
        parent::set_up();
        $this->server = new LicenseServer(new Licenses(), new LicenseContext(), new ServiceUser());
        (new LicenseAuthentication($this->server))->addHooks();
    }

    public function testServerRunsAfterApiKeysAndBeforeTheFallback(): void
    {
        $servers = (array)apply_filters('satispress_authentication_servers', [
            20 => 'authentication.api_key',
            100 => 'authentication.unauthorized',
        ]);

        ksort($servers);

        $this->assertSame(
            ['authentication.api_key', LicenseAuthentication::SERVER_ID, 'authentication.unauthorized'],
            array_values($servers)
        );
    }

    public function testServerIsRegisteredInTheContainer(): void
    {
        $container = new Container();

        do_action('satispress_compose', new Plugin(), $container);

        $this->assertSame($this->server, $container->get(LicenseAuthentication::SERVER_ID));
    }
}
