<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPressEddLicensing;

use PHPUnit\Framework\Attributes\DataProvider;
use TheFrosty\SatisPressEddLicensing\Requirements;
use WP_UnitTestCase;

/**
 * Tests for the SatisPress, EDD and Software Licensing checks.
 * @package TheFrosty\Tests\SatisPressEddLicensing
 */
class RequirementsTest extends WP_UnitTestCase
{

    public function testMetWhenEverythingIsActive(): void
    {
        $requirements = $this->getRequirements(Requirements::MINIMUM_SATISPRESS_VERSION, true, true);

        $this->assertTrue($requirements->areMet());
        $this->assertSame([], $requirements->getErrors());
    }

    public static function unmetProvider(): array
    {
        return [
            'SatisPress missing' => [null, true, true, 'requires SatisPress to be installed'],
            'SatisPress too old' => ['4.1.0', true, true, 'requires SatisPress ' . Requirements::MINIMUM_SATISPRESS_VERSION],
            'EDD missing' => [Requirements::MINIMUM_SATISPRESS_VERSION, false, true, 'requires Easy Digital Downloads'],
            'Software Licensing missing' => [Requirements::MINIMUM_SATISPRESS_VERSION, true, false, 'requires EDD Software Licensing'],
        ];
    }

    #[DataProvider('unmetProvider')]
    public function testUnmetRequirementIsReported(?string $version, bool $edd, bool $licensing, string $message): void
    {
        $requirements = $this->getRequirements($version, $edd, $licensing);
        $errors = $requirements->getErrors();

        $this->assertFalse($requirements->areMet());
        $this->assertCount(1, $errors);
        $this->assertStringContainsString($message, $errors[0]);
    }

    public function testEveryUnmetRequirementIsReported(): void
    {
        $this->assertCount(3, $this->getRequirements(null, false, false)->getErrors());
    }

    public function testNewerSatisPressIsAccepted(): void
    {
        $this->assertTrue($this->getRequirements('5.0.0', true, true)->areMet());
    }

    private function getRequirements(?string $version, bool $edd, bool $licensing): Requirements
    {
        return new class ($version, $edd, $licensing) extends Requirements {

            public function __construct(
                private readonly ?string $version,
                private readonly bool $edd,
                private readonly bool $licensing
            ) {
            }

            protected function getSatisPressVersion(): ?string
            {
                return $this->version;
            }

            protected function isEasyDigitalDownloadsActive(): bool
            {
                return $this->edd;
            }

            protected function isSoftwareLicensingActive(): bool
            {
                return $this->licensing;
            }
        };
    }
}
