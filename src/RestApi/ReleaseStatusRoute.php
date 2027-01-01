<?php

declare(strict_types=1);

namespace TheFrosty\SatisPressEddLicensing\RestApi;

use Override;
use TheFrosty\SatisPressEddLicensing\Edd\ComposerSettings;
use TheFrosty\SatisPressEddLicensing\WpAdmin\ReleaseNotice;
use TheFrosty\WpUtilities\RestApi\Http\RegisterGetRoute;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
use function current_user_can;
use function get_post_type;
use function rest_ensure_response;
use function sprintf;

/**
 * REST route with a download's release status, for the block editor.
 * @package TheFrosty\SatisPressEddLicensing\RestApi
 */
class ReleaseStatusRoute extends RegisterGetRoute
{

    /**
     * Request parameter with the EDD download ID.
     */
    public const string PARAM_ID = 'id';

    /**
     * REST namespace.
     */
    public const string ROUTE_NAMESPACE = 'satispress-edd-licensing/v1';

    /**
     * Route of a download's release status. `%s` is the download ID, or its pattern.
     */
    private const string ROUTE = '/downloads/%s/release-status';

    /**
     * ReleaseStatusRoute constructor.
     * @param ReleaseNotice $notice Release status messages.
     */
    public function __construct(private readonly ReleaseNotice $notice)
    {
    }

    /**
     * Path of a download's release status, for `wp.apiFetch()`.
     * @param int $download_id EDD download ID.
     * @return string
     */
    public static function getPath(int $download_id): string
    {
        return '/' . self::ROUTE_NAMESPACE . sprintf(self::ROUTE, $download_id);
    }

    #[Override]
    public function initializeRoute(WP_REST_Server $server): void
    {
        $this->registerRoute(
            self::ROUTE_NAMESPACE,
            sprintf(self::ROUTE, '(?P<' . self::PARAM_ID . '>\d+)'),
            [$this, 'getStatus'],
            ['permission_callback' => [$this, 'canRead']]
        );
    }

    /**
     * Only people who can edit the download see its status.
     * @param WP_REST_Request $request Request.
     * @return bool
     */
    public function canRead(WP_REST_Request $request): bool
    {
        $download_id = (int)$request->get_param(self::PARAM_ID);

        return get_post_type($download_id) === ComposerSettings::POST_TYPE &&
            current_user_can('edit_post', $download_id);
    }

    /**
     * Get a download's release status.
     * @param WP_REST_Request $request Request.
     * @return WP_REST_Response
     */
    public function getStatus(WP_REST_Request $request): WP_REST_Response
    {
        $download_id = (int)$request->get_param(self::PARAM_ID);
        $status = $this->notice->getStatus($download_id);

        return rest_ensure_response([
            'message' => $this->notice->getMessage($download_id, $status),
            'problem' => $this->notice->isProblem($status),
        ]);
    }
}
