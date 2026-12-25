<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPressEddLicensing\WpAdmin;

use DI\Container;
use Psr\Log\NullLogger;
use TheFrosty\SatisPress\Bootstrap;
use TheFrosty\SatisPress\ServiceProvider;
use TheFrosty\SatisPressEddLicensing\Edd\ComposerDownloads;
use TheFrosty\SatisPressEddLicensing\Edd\ComposerSettings;
use TheFrosty\SatisPressEddLicensing\Edd\SoftwareLicensing;
use TheFrosty\SatisPressEddLicensing\Integration\PackageSource;
use TheFrosty\SatisPressEddLicensing\RestApi\ReleaseStatusRoute;
use TheFrosty\SatisPressEddLicensing\WpAdmin\ReleaseNotice;
use TheFrosty\SatisPressEddLicensing\WpAdmin\ReleaseStatusField;
use TheFrosty\Tests\SatisPressEddLicensing\Fixtures\PackageTestTrait;
use TheFrosty\WpUtilities\Plugin\Plugin;
use WP_Http;
use WP_REST_Request;
use WP_REST_Response;
use WP_UnitTestCase;
use function delete_post_meta;
use function do_action;
use function ob_get_clean;
use function ob_start;
use function rest_do_request;
use function rest_get_server;
use function setup_postdata;
use function wp_set_current_user;

/**
 * Tests for the release status in the meta box, and for its REST route.
 * @package TheFrosty\Tests\SatisPressEddLicensing\WpAdmin
 */
class ReleaseNoticeTest extends WP_UnitTestCase
{

    use PackageTestTrait;

    private ReleaseNotice $notice;

    private PackageSource $source;

    public function set_up(): void
    {
        parent::set_up();
        $this->setUpPackages();

        $settings = new ComposerSettings();
        $this->source = new PackageSource(new ComposerDownloads($settings), $settings, new SoftwareLicensing());
        $this->source->addHooks();
        $this->notice = new ReleaseNotice($settings, $this->source);
        // Before the REST server starts, which runs `rest_api_init`.
        $GLOBALS['wp_rest_server'] = null;
        (new ReleaseStatusRoute($this->notice))->addHooks();
        rest_get_server();
        wp_set_current_user(self::factory()->user->create(['role' => 'administrator']));
    }

    public function tear_down(): void
    {
        $GLOBALS['wp_rest_server'] = null;
        $this->tearDownPackages();
        parent::tear_down();
    }

    public function testMissingVersionIsAProblem(): void
    {
        $this->compose();
        $download_id = $this->createDownload();
        delete_post_meta($download_id, SoftwareLicensing::META_VERSION);

        $data = $this->getStatus($download_id)->get_data();

        $this->assertTrue($data['problem']);
        $this->assertStringContainsString('set its version number', $data['message']);

        $html = $this->render($download_id);

        $this->assertStringContainsString('notice-warning', $html);
        $this->assertStringContainsString($data['message'], $html);
        $this->assertStringContainsString(ReleaseStatusRoute::getPath($download_id), $html);
        $this->assertStringNotContainsString('hidden', $html);
    }

    public function testArchivedVersionIsAvailable(): void
    {
        $this->compose();
        $download_id = $this->createDownload(['version' => '1.2.0']);
        $this->source->getReleases()->archive($download_id);

        $this->assertSame(
            ['message' => 'Customers can install version 1.2.0 with Composer.', 'problem' => false],
            $this->getStatus($download_id)->get_data()
        );
        $this->assertStringContainsString('notice-info', $this->render($download_id));
    }

    public function testDownloadThatIsNotServedHasNoMessage(): void
    {
        $this->compose();
        $download_id = $this->createDownload(['enabled' => false]);

        $this->assertSame(['message' => '', 'problem' => false], $this->getStatus($download_id)->get_data());
        $this->assertStringContainsString('hidden', $this->render($download_id));
    }

    public function testThereIsNoMessageWithoutSatisPress(): void
    {
        $this->assertSame(
            ['message' => '', 'problem' => false],
            $this->getStatus($this->createDownload())->get_data()
        );
    }

    public function testOnlyEditorsOfTheDownloadSeeItsStatus(): void
    {
        $this->compose();
        $download_id = $this->createDownload();
        $page_id = self::factory()->post->create(['post_type' => 'page']);

        $this->assertSame(WP_Http::FORBIDDEN, $this->getStatus($page_id)->get_status());

        wp_set_current_user(self::factory()->user->create(['role' => 'subscriber']));

        $this->assertSame(WP_Http::FORBIDDEN, $this->getStatus($download_id)->get_status());

        wp_set_current_user(0);

        $this->assertSame(WP_Http::UNAUTHORIZED, $this->getStatus($download_id)->get_status());
    }

    /**
     * Build SatisPress' container, like SatisPress does.
     */
    private function compose(): void
    {
        $container = new Container();

        foreach ((new ServiceProvider())->getDefinitions() as $id => $definition) {
            $container->set($id, $definition);
        }

        $container->set(ServiceProvider::LOGGER, new NullLogger());
        $container->set(ServiceProvider::STORAGE_LOCAL, $this->getStorage());

        do_action(Bootstrap::ACTION_COMPOSE, new Plugin(), $container);
    }

    private function getStatus(int $download_id): WP_REST_Response
    {
        return rest_do_request(new WP_REST_Request('GET', ReleaseStatusRoute::getPath($download_id)));
    }

    private function render(int $download_id): string
    {
        $GLOBALS['post'] = get_post($download_id);
        setup_postdata($GLOBALS['post']);
        ob_start();
        (new ReleaseStatusField($this->notice))->render();

        return (string)ob_get_clean();
    }
}
