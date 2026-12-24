<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPressEddLicensing;

use WP_UnitTestCase;
use const TheFrosty\SatisPressEddLicensing\VERSION;

/**
 * A release sets the version in two places. The publish workflow only checks the plugin's header.
 * @package TheFrosty\Tests\SatisPressEddLicensing
 */
class VersionTest extends WP_UnitTestCase
{

    public function testHeaderHasTheSameVersion(): void
    {
        $header = get_file_data(dirname(__DIR__, 2) . '/satispress-edd-licensing.php', ['version' => 'Version']);

        $this->assertSame(VERSION, $header['version']);
    }
}
