<?php

declare(strict_types=1);

namespace TheFrosty\SatisPressEddLicensing\Authentication;

use SatisPress\Authentication\Server;
use SatisPress\Exception\AuthenticationException;
use SatisPress\HTTP\Request;
use TheFrosty\SatisPressEddLicensing\Edd\Licenses;
use function str_starts_with;
use function strtolower;
use function trim;

/**
 * SatisPress authentication with an EDD Software Licensing key.
 *
 * Composer sends HTTP Basic credentials with the license key as the username and `license` as the password:
 * `composer config http-basic.example.com <license-key> license`.
 * @package TheFrosty\SatisPressEddLicensing\Authentication
 */
class LicenseServer implements Server
{

    /**
     * Error code for an expired or revoked license.
     */
    public const string ERROR_INVALID_LICENSE = 'invalid_license';

    /**
     * Error code for a key with no license.
     */
    public const string ERROR_UNKNOWN_LICENSE = 'unknown_license';

    /**
     * The password that marks a license key login, like SatisPress' `satispress` for API keys.
     */
    public const string REALM = 'license';

    /**
     * Basic authorization scheme prefix.
     */
    public const string SCHEME = 'basic ';

    /**
     * LicenseServer constructor.
     * @param Licenses $licenses License lookups.
     * @param LicenseContext $context The request's license context.
     * @param ServiceUser $user The user license key requests act as.
     */
    public function __construct(
        private readonly Licenses $licenses,
        private readonly LicenseContext $context,
        private readonly ServiceUser $user
    ) {
    }

    /**
     * Whether the request uses Basic authentication with the `license` password.
     * @param Request $request Request instance.
     * @return bool
     */
    public function check_scheme(Request $request): bool // phpcs:ignore PSR1.Methods.CamelCapsMethodName.NotCamelCaps
    {
        $header = (string)$request->get_header('authorization');

        return str_starts_with(strtolower($header), self::SCHEME)
            && $request->get_header('PHP_AUTH_PW') === self::REALM;
    }

    /**
     * Authenticate a license key, and grant the request the downloads it covers.
     * @param Request $request Request instance.
     * @return int The service user's ID.
     * @throws \SatisPress\Exception\HttpException When the key is missing, unknown, expired or revoked.
     */
    public function authenticate(Request $request): int
    {
        $key = trim((string)$request->get_header('PHP_AUTH_USER'));

        if ($key === '') {
            throw AuthenticationException::forMissingAuthorizationHeader();
        }

        $license = $this->licenses->find($key);

        if ($license === null) {
            throw AuthenticationException::forInvalidCredentials([], self::ERROR_UNKNOWN_LICENSE);
        }

        if (!$this->licenses->isValid($license)) {
            throw AuthenticationException::forInvalidCredentials([], self::ERROR_INVALID_LICENSE);
        }

        $user_id = $this->user->getId();

        if ($user_id === 0) {
            throw AuthenticationException::forInvalidCredentials();
        }

        $this->context->grant($this->licenses->getDownloadIds($license));

        return $user_id;
    }
}
