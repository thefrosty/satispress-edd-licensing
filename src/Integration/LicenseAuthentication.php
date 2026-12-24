<?php

declare(strict_types=1);

namespace TheFrosty\SatisPressEddLicensing\Integration;

use Pimple\Container;
use SatisPress\Plugin as SatisPress;
use TheFrosty\SatisPressEddLicensing\Authentication\LicenseServer;
use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use function ksort;

/**
 * Adds license key authentication to SatisPress.
 * @package TheFrosty\SatisPressEddLicensing\Integration
 */
class LicenseAuthentication extends AbstractHookProvider
{

    /**
     * Order among SatisPress' servers: after API keys (20), before the unauthorized fallback (100).
     */
    public const int PRIORITY = 30;

    /**
     * SatisPress container entry for the server.
     */
    public const string SERVER_ID = 'authentication.edd_license';

    /**
     * LicenseAuthentication constructor.
     * @param LicenseServer $server License key authentication server.
     */
    public function __construct(private readonly LicenseServer $server)
    {
    }

    /**
     * Add class hooks.
     */
    public function addHooks(): void
    {
        $this->addAction('satispress_compose', [$this, 'compose'], 10, 2);
        $this->addFilter('satispress_authentication_servers', [$this, 'addServer']);
    }

    /**
     * Register the server in SatisPress' container.
     * @param SatisPress $satispress SatisPress plugin instance.
     * @param Container $container SatisPress container.
     */
    protected function compose(SatisPress $satispress, Container $container): void
    {
        $container[self::SERVER_ID] = fn(): LicenseServer => $this->server;
    }

    /**
     * Add the server to SatisPress' authentication servers.
     * @param array<int, string> $servers Container entries, keyed by priority.
     * @return array<int, string>
     */
    protected function addServer(array $servers): array
    {
        $servers[self::PRIORITY] = self::SERVER_ID;
        ksort($servers);

        return $servers;
    }
}
