<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPressEddLicensing\Edd;

use TheFrosty\SatisPressEddLicensing\Edd\ComposerSettings;
use TheFrosty\WpUtilities\PostMeta\Fields\Checkbox;
use WP_UnitTestCase;

/**
 * Tests for reading a download's Composer settings.
 * @package TheFrosty\Tests\SatisPressEddLicensing\Edd
 */
class ComposerSettingsTest extends WP_UnitTestCase
{

    public function testDefaults(): void
    {
        $download_id = self::factory()->post->create(['post_name' => 'premium-plugin']);
        $settings = new ComposerSettings();

        $this->assertFalse($settings->isEnabled($download_id));
        $this->assertSame('premium-plugin', $settings->getSlug($download_id));
        $this->assertSame(ComposerSettings::TYPE_PLUGIN, $settings->getType($download_id));
    }

    public function testSavedSettings(): void
    {
        $download_id = self::factory()->post->create(['post_name' => 'premium-plugin']);
        update_post_meta($download_id, ComposerSettings::META_ENABLED, Checkbox::DEFAULT_OPTION_VALUE);
        update_post_meta($download_id, ComposerSettings::META_SLUG, 'My Theme!');
        update_post_meta($download_id, ComposerSettings::META_TYPE, ComposerSettings::TYPE_THEME);
        $settings = new ComposerSettings();

        $this->assertTrue($settings->isEnabled($download_id));
        $this->assertSame('my-theme', $settings->getSlug($download_id));
        $this->assertSame(ComposerSettings::TYPE_THEME, $settings->getType($download_id));
    }

    public function testUnknownTypeFallsBackToPlugin(): void
    {
        $download_id = self::factory()->post->create();
        update_post_meta($download_id, ComposerSettings::META_TYPE, 'library');

        $this->assertSame(ComposerSettings::TYPE_PLUGIN, (new ComposerSettings())->getType($download_id));
    }
}
