<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPressEddLicensing;

use DI\Container;
use Psr\Log\NullLogger;
use TheFrosty\SatisPress\Bootstrap;
use TheFrosty\SatisPress\Exception\HttpException;
use TheFrosty\SatisPress\HTTP\Request;
use TheFrosty\SatisPress\HTTP\Response;
use TheFrosty\SatisPress\Provider\Authentication;
use TheFrosty\SatisPress\Provider\Capabilities;
use TheFrosty\SatisPress\ServiceProvider;
use TheFrosty\SatisPressEddLicensing\Authentication\LicenseContext;
use TheFrosty\SatisPressEddLicensing\Authentication\LicensePermissions;
use TheFrosty\SatisPressEddLicensing\Authentication\LicenseServer;
use TheFrosty\SatisPressEddLicensing\Authentication\ServiceUser;
use TheFrosty\SatisPressEddLicensing\Edd\ComposerDownloads;
use TheFrosty\SatisPressEddLicensing\Edd\ComposerSettings;
use TheFrosty\SatisPressEddLicensing\Edd\Licenses;
use TheFrosty\SatisPressEddLicensing\Edd\SoftwareLicensing;
use TheFrosty\SatisPressEddLicensing\Integration\LicenseAuthentication;
use TheFrosty\SatisPressEddLicensing\Integration\PackageSource;
use TheFrosty\Tests\SatisPressEddLicensing\Fixtures\FakeLicense;
use TheFrosty\Tests\SatisPressEddLicensing\Fixtures\FakeSoftwareLicensing;
use TheFrosty\Tests\SatisPressEddLicensing\Fixtures\PackageTestTrait;
use TheFrosty\WpUtilities\Plugin\Plugin;
use WP_Http;
use WP_UnitTestCase;

/**
 * Tests what a customer can do with a license key: from the credentials that Composer sends to SatisPress' responses.
 * @package TheFrosty\Tests\SatisPressEddLicensing
 */
class ComposerAccessTest extends WP_UnitTestCase
{

    use PackageTestTrait;

    private const string KEY = 'c5e4f7a1b2';

    private const string OTHER_PACKAGE = 'satispress/other-plugin';

    private const string PACKAGE = 'satispress/premium-plugin';

    private Container $container;

    private int $download_id;

    public function set_up(): void
    {
        parent::set_up();
        FakeSoftwareLicensing::requireStandIn($this);
        $this->setUpPackages();
        update_option('permalink_structure', '/%postname%/');

        $settings = new ComposerSettings();
        $downloads = new ComposerDownloads($settings);
        $context = new LicenseContext();
        $user = new ServiceUser();

        foreach (
            [
                new Capabilities(),
                new PackageSource($downloads, $settings, new SoftwareLicensing()),
                $user,
                new LicensePermissions($context, $user, $downloads),
                new LicenseAuthentication(new LicenseServer(new Licenses(), $context, $user)),
            ] as $provider
        ) {
            $provider->addHooks();
        }

        $this->container = new Container();

        foreach ((new ServiceProvider())->getDefinitions() as $id => $definition) {
            $this->container->set($id, $definition);
        }

        $this->container->set(ServiceProvider::LOGGER, new NullLogger());
        $this->container->set(ServiceProvider::STORAGE_LOCAL, $this->getStorage());
        do_action(Bootstrap::ACTION_COMPOSE, new Plugin(), $this->container);

        $this->download_id = $this->createDownload(['version' => '1.2.0']);
        $this->createDownload(['post_name' => 'other-plugin', 'post_title' => 'Other Plugin']);
    }

    public function tear_down(): void
    {
        FakeSoftwareLicensing::reset();
        $this->tearDownPackages();
        parent::tear_down();
    }

    public function testCustomerCanInstallWhatTheLicenseCovers(): void
    {
        FakeSoftwareLicensing::add(new FakeLicense(self::KEY, $this->download_id));
        $this->logInWithKey();

        $this->assertSame([self::PACKAGE], $this->getJson(ServiceProvider::ROUTE_COMPOSER)['available-packages']);

        $metadata = $this->getJson(ServiceProvider::ROUTE_METADATA, ['package' => self::PACKAGE]);
        $version = $metadata['packages'][self::PACKAGE][0];

        $this->assertSame('1.2.0', $version['version']);
        $this->assertSame('wordpress-plugin', $version['type']);
        $this->assertSame(home_url('/satispress/premium-plugin/1.2.0'), $version['dist']['url']);
        $this->assertSame(
            sha1_file($this->storage_directory . '/premium-plugin/premium-plugin-1.2.0.zip'),
            $version['dist']['shasum']
        );

        $response = $this->getResponse(
            ServiceProvider::ROUTE_DOWNLOAD,
            ['slug' => 'premium-plugin', 'version' => '1.2.0']
        );

        $this->assertSame(WP_Http::OK, $response->getStatus());
    }

    public function testOtherProductsAreRefused(): void
    {
        FakeSoftwareLicensing::add(new FakeLicense(self::KEY, $this->download_id));
        $this->logInWithKey();

        $this->assertRefused(WP_Http::NOT_FOUND, ServiceProvider::ROUTE_METADATA, ['package' => self::OTHER_PACKAGE]);
        $this->assertRefused(
            WP_Http::FORBIDDEN,
            ServiceProvider::ROUTE_DOWNLOAD,
            ['slug' => 'other-plugin', 'version' => '1.0.0']
        );
    }

    public function testExpiredLicenseHasNoAccess(): void
    {
        FakeSoftwareLicensing::add(new FakeLicense(self::KEY, $this->download_id, 'expired'));
        $this->logInWithKey();

        $this->assertSame(0, get_current_user_id());
        $this->assertRefused(WP_Http::FORBIDDEN, ServiceProvider::ROUTE_COMPOSER, []);
        $this->assertRefused(
            WP_Http::FORBIDDEN,
            ServiceProvider::ROUTE_DOWNLOAD,
            ['slug' => 'premium-plugin', 'version' => '1.2.0']
        );
    }

    /**
     * Authenticate the way SatisPress does, with the license key as the username.
     */
    private function logInWithKey(): void
    {
        $request = new Request();
        $request->set_header('Authorization', 'Basic ' . base64_encode(self::KEY . ':' . LicenseServer::REALM));
        $request->set_header('PHP_AUTH_USER', self::KEY);
        $request->set_header('PHP_AUTH_PW', LicenseServer::REALM);

        $authentication = new Authentication(
            fn() => $this->container->get(ServiceProvider::AUTHENTICATION_SERVERS),
            $request
        );

        wp_set_current_user((int)$authentication->determineCurrentUser(false));
    }

    private function getJson(string $route, array $params = []): array
    {
        ob_start();
        $this->getResponse($route, $params)->getBody()->emit();

        return json_decode((string)ob_get_clean(), true);
    }

    private function getResponse(string $route, array $params): Response
    {
        $request = new Request();
        $request->set_url_params($params);

        return $this->container->get($route)->handle($request);
    }

    private function assertRefused(int $status, string $route, array $params): void
    {
        try {
            $this->getResponse($route, $params);
        } catch (HttpException $exception) {
            $this->assertSame($status, $exception->getStatusCode());

            return;
        }

        $this->fail('Expected the request to be refused.');
    }
}
