<?php

declare(strict_types=1);

namespace TheFrosty\SatisPressEddLicensing\Integration;

use DI\Container;
use TheFrosty\SatisPress\Bootstrap as SatisPress;
use TheFrosty\SatisPress\ServiceProvider;
use TheFrosty\SatisPressEddLicensing\Authentication\LicenseServer;
use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use TheFrosty\WpUtilities\Plugin\PluginInterface;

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
        $this->addAction(SatisPress::ACTION_COMPOSE, [$this, 'compose'], 10, 2);
        $this->addFilter(ServiceProvider::FILTER_AUTHENTICATION_SERVERS, [$this, 'addServer']);
    }

    /**
     * Register the server in SatisPress' container.
     * @param PluginInterface $satispress SatisPress plugin instance.
     * @param Container $container SatisPress container.
     */
    protected function compose(PluginInterface $satispress, Container $container): void
    {
        $container->set(self::SERVER_ID, $this->server);
    }

    /**
     * Add the server to SatisPress' authentication servers.
     * @param array<int, string> $servers Container entries, keyed by priority.
     * @return array<int, string>
     */
    protected function addServer(array $servers): array
    {
        $servers[self::PRIORITY] = self::SERVER_ID;

        return $servers;
    }
}
