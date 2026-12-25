<?php

declare(strict_types=1);

namespace TheFrosty\SatisPressEddLicensing\Release;

/**
 * Whether customers can install a download's current version, or why not.
 * @package TheFrosty\SatisPressEddLicensing\Release
 */
enum ReleaseStatus
{

    /**
     * SatisPress has the version.
     */
    case Available;

    /**
     * SatisPress couldn't download the file, or it's not a zip that Composer can install.
     */
    case FailedDownload;

    /**
     * The file in uploads isn't a zip that Composer can install.
     */
    case InvalidFile;

    /**
     * The download has no file.
     */
    case MissingFile;

    /**
     * The download has no version number in Software Licensing.
     */
    case MissingVersion;

    /**
     * The download has everything it needs, except that it isn't published.
     */
    case NotPublished;

    /**
     * SatisPress stores the version the next time it loads its packages.
     */
    case Pending;
}
