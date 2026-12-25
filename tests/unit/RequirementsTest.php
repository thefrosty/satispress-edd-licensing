<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPressEddLicensing;

use MockAction;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use TheFrosty\SatisPressEddLicensing\Requirements;
use WP_UnitTestCase;
use function add_filter;
use const UNMET_WHEN_LOADED;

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
        $this->assertSame([], $requirements->getUnmet());
    }

    public static function unmetProvider(): array
    {
        return [
            'SatisPress missing' => [null, true, true, 'SatisPress'],
            'SatisPress too old' => ['4.2.1', true, true, 'SatisPress ' . Requirements::MINIMUM_SATISPRESS_VERSION . ' or later (you have 4.2.1)'],
            'EDD missing' => [Requirements::MINIMUM_SATISPRESS_VERSION, false, true, 'Easy Digital Downloads'],
            'Software Licensing missing' => [Requirements::MINIMUM_SATISPRESS_VERSION, true, false, 'EDD Software Licensing'],
        ];
    }

    #[DataProvider('unmetProvider')]
    public function testUnmetRequirementIsReported(?string $version, bool $edd, bool $licensing, string $message): void
    {
        $requirements = $this->getRequirements($version, $edd, $licensing);
        $unmet = $requirements->getUnmet();

        $this->assertFalse($requirements->areMet());
        $this->assertSame([$message], $unmet);
    }

    public function testEveryUnmetRequirementIsReported(): void
    {
        $this->assertCount(3, $this->getRequirements(null, false, false)->getUnmet());
    }

    #[TestWith(['5.0.0-RC1'])]
    #[TestWith(['5.0.0'])]
    #[TestWith(['5.1.0'])]
    public function testSatisPress5IsAccepted(string $version): void
    {
        $this->assertTrue($this->getRequirements($version, true, true)->areMet());
    }

    /**
     * Software Licensing only adds its functions after the plugin checks the requirements. SatisPress isn't active in
     * these tests.
     */
    public function testSoftwareLicensingIsFoundBeforeItAddsItsFunctions(): void
    {
        $this->assertSame(['SatisPress'], UNMET_WHEN_LOADED);
    }

    /**
     * WordPress reports translations that are loaded before `init`, and the requirements are checked before that.
     */
    public function testCheckingDoesNotTranslate(): void
    {
        $translations = new MockAction();
        add_filter('gettext_satispress-edd-licensing', [$translations, 'filter']);

        $this->assertFalse($this->getRequirements('4.2.1', false, false)->areMet());
        $this->assertSame(0, $translations->get_call_count());

        $this->getRequirements('4.2.1', false, false)->getUnmet();
        $this->assertSame(1, $translations->get_call_count());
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
