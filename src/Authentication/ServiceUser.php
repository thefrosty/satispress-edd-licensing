<?php

declare(strict_types=1);

namespace TheFrosty\SatisPressEddLicensing\Authentication;

use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use WP_Error;
use WP_User;
use function __;
use function get_option;
use function get_user_by;
use function get_userdata;
use function is_wp_error;
use function update_option;
use function wp_generate_password;
use function wp_insert_user;

/**
 * The user that license key requests act as.
 *
 * Licenses may belong to guests, and a customer's own account could hold more capabilities than Composer needs, so
 * every license key request runs as one user with no role. It can't log in or use application passwords: its only
 * capabilities are the ones `LicensePermissions` grants for the request.
 * @package TheFrosty\SatisPressEddLicensing\Authentication
 */
class ServiceUser extends AbstractHookProvider
{

    /**
     * Display name.
     */
    public const string DISPLAY_NAME = 'SatisPress EDD Licensing';

    /**
     * Login name.
     */
    public const string LOGIN = 'satispress-edd-licensing';

    /**
     * Option storing the user ID.
     */
    public const string OPTION = 'satispress_edd_licensing_user_id';

    /**
     * Length of the user's random password, which nobody knows.
     */
    public const int PASSWORD_LENGTH = 64;

    /**
     * Add class hooks.
     */
    public function addHooks(): void
    {
        $this->addFilter('wp_authenticate_user', [$this, 'preventLogin'], 10, 1);
        $this->addFilter(
            'wp_is_application_passwords_available_for_user',
            [$this, 'preventApplicationPasswords'],
            10,
            2
        );
    }

    /**
     * The service user's ID, creating the user when it doesn't exist.
     * @return int User ID, or 0 if it couldn't be created.
     */
    public function getId(): int
    {
        $user_id = (int)get_option(self::OPTION, 0);

        if ($user_id > 0 && get_userdata($user_id) instanceof WP_User) {
            return $user_id;
        }

        $user = get_user_by('login', self::LOGIN);
        $user_id = $user instanceof WP_User ? $user->ID : $this->create();

        if ($user_id > 0) {
            update_option(self::OPTION, $user_id);
        }

        return $user_id;
    }

    /**
     * Whether the user is the service user, without creating it.
     * @param int $user_id User ID.
     * @return bool
     */
    public function is(int $user_id): bool
    {
        return $user_id > 0 && $user_id === (int)get_option(self::OPTION, 0);
    }

    /**
     * Refuse password logins as the service user.
     * @param WP_User|WP_Error $user User being authenticated.
     * @return WP_User|WP_Error
     */
    protected function preventLogin(WP_User|WP_Error $user): WP_User|WP_Error
    {
        if ($user instanceof WP_User && $this->is($user->ID)) {
            return new WP_Error(
                'satispress_edd_licensing_service_user',
                __('This account is only used for Composer license keys.', 'satispress-edd-licensing')
            );
        }

        return $user;
    }

    /**
     * Refuse application passwords for the service user.
     * @param bool $available Whether application passwords are available.
     * @param WP_User $user The user.
     * @return bool
     */
    protected function preventApplicationPasswords(bool $available, WP_User $user): bool
    {
        return $available && !$this->is($user->ID);
    }

    /**
     * Create the service user, with no role.
     * @return int
     */
    protected function create(): int
    {
        $user_id = wp_insert_user([
            'display_name' => self::DISPLAY_NAME,
            'role' => '',
            'user_login' => self::LOGIN,
            'user_pass' => wp_generate_password(self::PASSWORD_LENGTH, true, true),
        ]);

        return is_wp_error($user_id) ? 0 : (int)$user_id;
    }
}
