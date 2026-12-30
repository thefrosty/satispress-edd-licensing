<?php

/**
 * Prints whether the plugin finds an old copy of wp-utilities. PHP can't load a class twice, so this runs in its own
 * process, with the class from before 4.8.0.
 */

declare(strict_types=1);

namespace TheFrosty\WpUtilities\PostMeta {

    class PostMetaManager
    {
    }
}

namespace {

    use TheFrosty\SatisPressEddLicensing\WpAdmin\OutdatedLibraryNotice;

    require dirname(__DIR__, 3) . '/vendor/autoload.php';

    echo OutdatedLibraryNotice::isOutdated() ? 'outdated' : 'current';
}
