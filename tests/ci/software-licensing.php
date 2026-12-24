<?php

/**
 * Plugin Name: Software Licensing stand-in
 * Description: EDD Software Licensing is a paid plugin, so CI can't install it. This finds licenses in an option.
 */

declare(strict_types=1);

function edd_software_licensing(): object
{
    return new class {

        public function get_license(int|string $id_or_key, bool $by_key = false): object|false // phpcs:ignore
        {
            $license = $by_key ? get_option('ci_licenses', [])[$id_or_key] ?? null : null;

            return is_array($license) ? (object)$license : false;
        }
    };
}
