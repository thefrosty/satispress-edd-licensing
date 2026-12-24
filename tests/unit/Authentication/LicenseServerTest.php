<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPressEddLicensing\Authentication;

use TheFrosty\SatisPress\Exception\AuthenticationException;
use TheFrosty\SatisPress\HTTP\Request;
use TheFrosty\SatisPressEddLicensing\Authentication\LicenseContext;
use TheFrosty\SatisPressEddLicensing\Authentication\LicenseServer;
use TheFrosty\SatisPressEddLicensing\Authentication\ServiceUser;
use TheFrosty\SatisPressEddLicensing\Edd\Licenses;
use TheFrosty\Tests\SatisPressEddLicensing\Fixtures\FakeLicense;
use TheFrosty\Tests\SatisPressEddLicensing\Fixtures\FakeSoftwareLicensing;
use WP_Http;
use WP_UnitTestCase;

/**
 * Tests for license key authentication.
 * @package TheFrosty\Tests\SatisPressEddLicensing\Authentication
 */
class LicenseServerTest extends WP_UnitTestCase
{

    private LicenseContext $context;

    private LicenseServer $server;

    public function set_up(): void
    {
        parent::set_up();
        FakeSoftwareLicensing::requireStandIn($this);
        $this->context = new LicenseContext();
        $this->server = new LicenseServer(new Licenses(), $this->context, new ServiceUser());
    }

    public function tear_down(): void
    {
        FakeSoftwareLicensing::reset();
        parent::tear_down();
    }

    public function testSchemeRequiresBasicAuthWithTheLicensePassword(): void
    {
        $this->assertTrue($this->server->checkScheme($this->getRequest('key', LicenseServer::REALM)));
        $this->assertFalse($this->server->checkScheme($this->getRequest('key', 'satispress')));
        $this->assertFalse($this->server->checkScheme($this->getRequest('key', LicenseServer::REALM, 'Bearer abc')));
    }

    public function testValidLicenseAuthenticatesAsTheServiceUser(): void
    {
        FakeSoftwareLicensing::add(new FakeLicense('abc123', 10, 'inactive'));

        $user_id = $this->server->authenticate($this->getRequest('abc123', LicenseServer::REALM));

        $this->assertSame((new ServiceUser())->getId(), $user_id);
        $this->assertTrue($this->context->isGranted());
        $this->assertSame([10], $this->context->getDownloadIds());
    }

    public function testMissingKeyIsRefused(): void
    {
        $this->assertRefused($this->getRequest('', LicenseServer::REALM), 'invalid_credentials');
    }

    public function testUnknownKeyIsRefused(): void
    {
        $this->assertRefused($this->getRequest('nope', LicenseServer::REALM), LicenseServer::ERROR_UNKNOWN_LICENSE);
    }

    public function testExpiredOrRevokedLicenseIsRefused(): void
    {
        FakeSoftwareLicensing::add(new FakeLicense('expired', 10, 'expired'));
        FakeSoftwareLicensing::add(new FakeLicense('revoked', 11, 'disabled'));

        $this->assertRefused($this->getRequest('expired', LicenseServer::REALM), LicenseServer::ERROR_INVALID_LICENSE);
        $this->assertRefused($this->getRequest('revoked', LicenseServer::REALM), LicenseServer::ERROR_INVALID_LICENSE);
    }

    private function assertRefused(Request $request, string $code): void
    {
        try {
            $this->server->authenticate($request);
        } catch (AuthenticationException $exception) {
            $this->assertSame(WP_Http::UNAUTHORIZED, $exception->getStatusCode());
            $this->assertSame($code, $exception->getErrorCode());
            $this->assertFalse($this->context->isGranted());

            return;
        }

        $this->fail('Expected the license to be refused.');
    }

    private function getRequest(string $key, string $password, ?string $authorization = null): Request
    {
        $request = new Request('GET');
        $request->set_header('Authorization', $authorization ?? 'Basic ' . base64_encode("{$key}:{$password}"));
        $request->set_header('PHP_AUTH_USER', $key);
        $request->set_header('PHP_AUTH_PW', $password);

        return $request;
    }
}
