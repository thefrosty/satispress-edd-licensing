<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPressEddLicensing\WpAdmin;

use TheFrosty\SatisPressEddLicensing\Edd\ComposerDownloads;
use TheFrosty\SatisPressEddLicensing\Edd\ComposerSettings;
use TheFrosty\SatisPressEddLicensing\Edd\SoftwareLicensing;
use TheFrosty\SatisPressEddLicensing\Integration\PackageSource;
use TheFrosty\SatisPressEddLicensing\WpAdmin\DownloadSettings;
use TheFrosty\SatisPressEddLicensing\WpAdmin\ReleaseNotice;
use TheFrosty\WpUtilities\PostMeta\FieldsRegistrar;
use TheFrosty\WpUtilities\PostMeta\MetaManagerInterface;
use WP_UnitTestCase;

/**
 * Tests for the Composer settings on EDD downloads.
 * @package TheFrosty\Tests\SatisPressEddLicensing\WpAdmin
 */
class DownloadSettingsTest extends WP_UnitTestCase
{

    public static function set_up_before_class(): void
    {
        parent::set_up_before_class();

        if (!post_type_exists(ComposerSettings::POST_TYPE)) {
            register_post_type(ComposerSettings::POST_TYPE);
        }

        // Run the provider's init callback alone: firing `init` again would re-run every plugin's init hooks.
        $register = new \ReflectionMethod(DownloadSettings::class, 'register');
        $settings = new ComposerSettings();
        $source = new PackageSource(new ComposerDownloads($settings), $settings, new SoftwareLicensing());
        $register->invoke(new DownloadSettings(new ReleaseNotice($settings, $source)));
    }

    public function testMetaKeysAreRegistered(): void
    {
        foreach ([ComposerSettings::META_ENABLED, ComposerSettings::META_SLUG, ComposerSettings::META_TYPE] as $key) {
            $this->assertTrue(registered_meta_key_exists('post', $key, ComposerSettings::POST_TYPE), $key);
        }
    }

    public function testSlugIsSanitized(): void
    {
        $download_id = self::factory()->post->create(['post_type' => ComposerSettings::POST_TYPE]);

        update_post_meta($download_id, ComposerSettings::META_SLUG, 'My Premium Plugin!');

        $this->assertSame('my-premium-plugin', get_post_meta($download_id, ComposerSettings::META_SLUG, true));
    }

    public function testEmptySlugStaysEmpty(): void
    {
        $download_id = self::factory()->post->create([
            'post_name' => 'premium-plugin',
            'post_type' => ComposerSettings::POST_TYPE,
        ]);

        update_post_meta($download_id, ComposerSettings::META_SLUG, '');

        $this->assertSame('', get_post_meta($download_id, ComposerSettings::META_SLUG, true));
        $this->assertSame('premium-plugin', new ComposerSettings()->getSlug($download_id));
    }

    public function testSlugFieldIsDescribed(): void
    {
        $manager = $this->createStub(MetaManagerInterface::class);
        $manager->method('value')->willReturn('premium-plugin');

        $field = FieldsRegistrar::get(ComposerSettings::META_SLUG, ComposerSettings::POST_TYPE);
        $field->manager = $manager;

        ob_start();
        $field->render();
        $html = (string)ob_get_clean();

        $this->assertStringContainsString('value="premium-plugin"', $html);
        $this->assertStringContainsString('for="' . ComposerSettings::META_SLUG . '"', $html);
        $this->assertStringContainsString('aria-describedby="' . ComposerSettings::META_SLUG . '-description"', $html);
        $this->assertStringContainsString('id="' . ComposerSettings::META_SLUG . '-description"', $html);
    }
}
