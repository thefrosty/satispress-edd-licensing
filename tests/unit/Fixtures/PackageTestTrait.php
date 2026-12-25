<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPressEddLicensing\Fixtures;

use Psr\Log\NullLogger;
use TheFrosty\SatisPress\Archiver;
use TheFrosty\SatisPress\PackageFactory;
use TheFrosty\SatisPress\ReleaseManager;
use TheFrosty\SatisPress\Repository\ManagedPackages;
use TheFrosty\SatisPress\Repository\PackageRepository;
use TheFrosty\SatisPress\Storage\Local;
use TheFrosty\SatisPress\Validator\ArtifactValidator;
use TheFrosty\SatisPress\Validator\HiddenDirectoryValidator;
use TheFrosty\SatisPress\Validator\ZipValidator;
use TheFrosty\SatisPressEddLicensing\Edd\ComposerDownloads;
use TheFrosty\SatisPressEddLicensing\Edd\ComposerSettings;
use TheFrosty\SatisPressEddLicensing\Edd\SoftwareLicensing;
use TheFrosty\SatisPressEddLicensing\Release\DownloadReleases;
use TheFrosty\SatisPressEddLicensing\Release\EddFileArchiver;
use TheFrosty\SatisPressEddLicensing\Repository\EddDownloads;
use TheFrosty\WpUtilities\PostMeta\Fields\Checkbox;
use ZipArchive;

/**
 * Builds SatisPress objects on temporary storage, and EDD downloads with release files.
 * @package TheFrosty\Tests\SatisPressEddLicensing\Fixtures
 */
trait PackageTestTrait
{

    protected string $storage_directory = '';

    /**
     * @var string[]
     */
    protected array $created_files = [];

    protected function setUpPackages(): void
    {
        if (!post_type_exists(ComposerSettings::POST_TYPE)) {
            register_post_type(ComposerSettings::POST_TYPE, ['public' => true]);
        }

        $this->storage_directory = get_temp_dir() . 'satispress-edd-' . wp_generate_password(8, false);
        wp_mkdir_p($this->storage_directory);
    }

    protected function tearDownPackages(): void
    {
        foreach ($this->created_files as $file) {
            wp_delete_file($file);
        }

        $this->removeDirectory($this->storage_directory);
    }

    protected function getStorage(): Local
    {
        return new Local($this->storage_directory);
    }

    protected function getReleaseManager(): ReleaseManager
    {
        $archiver = new Archiver(new NullLogger())
            ->registerValidators($this->getValidators());

        return new ReleaseManager($this->getStorage(), $archiver);
    }

    /**
     * SatisPress' validators.
     * @return ArtifactValidator[]
     */
    protected function getValidators(): array
    {
        return [new ZipValidator(), new HiddenDirectoryValidator()];
    }

    protected function getReleases(): DownloadReleases
    {
        return new DownloadReleases(
            new PackageFactory($this->getReleaseManager()),
            $this->getArchiver(),
            new ComposerSettings(),
            new SoftwareLicensing()
        );
    }

    protected function getArchiver(): EddFileArchiver
    {
        return new EddFileArchiver($this->getReleaseManager(), new NullLogger(), $this->getValidators());
    }

    /**
     * The EDD downloads, with the archived releases that SatisPress adds.
     */
    protected function getRepository(): PackageRepository
    {
        $downloads = new EddDownloads(new ComposerDownloads(new ComposerSettings()), $this->getReleases());

        return new ManagedPackages($downloads, new PackageFactory($this->getReleaseManager()));
    }

    /**
     * Create a download served through Composer, with a release file in uploads.
     * @param array<string, mixed> $args Post args, plus `version`, `enabled`, `type` and `slug`.
     */
    protected function createDownload(array $args = []): int
    {
        $download_id = self::factory()->post->create([
            'post_excerpt' => $args['post_excerpt'] ?? 'A premium plugin.',
            'post_name' => $args['post_name'] ?? 'premium-plugin',
            'post_status' => $args['post_status'] ?? 'publish',
            'post_title' => $args['post_title'] ?? 'Premium Plugin',
            'post_type' => ComposerSettings::POST_TYPE,
        ]);

        if ($args['enabled'] ?? true) {
            update_post_meta($download_id, ComposerSettings::META_ENABLED, Checkbox::DEFAULT_OPTION_VALUE);
        }

        foreach (['type' => ComposerSettings::META_TYPE, 'slug' => ComposerSettings::META_SLUG] as $arg => $key) {
            if (isset($args[$arg])) {
                update_post_meta($download_id, $key, $args[$arg]);
            }
        }

        $this->setRelease($download_id, $args['version'] ?? '1.0.0');

        return $download_id;
    }

    /**
     * Set the download's Software Licensing version and upgrade file.
     */
    protected function setRelease(int $download_id, string $version, ?string $file_url = null): void
    {
        $file_url ??= $this->createZip("premium-plugin-{$version}.zip");

        update_post_meta($download_id, 'edd_download_files', [3 => ['name' => 'Plugin', 'file' => $file_url]]);
        update_post_meta($download_id, SoftwareLicensing::META_UPGRADE_FILE_KEY, 3);
        update_post_meta($download_id, SoftwareLicensing::META_VERSION, $version);
    }

    /**
     * Create a plugin zip in EDD's uploads folder and return its URL.
     */
    protected function createZip(string $filename, bool $valid = true): string
    {
        $uploads = wp_get_upload_dir();
        $path = $uploads['basedir'] . '/edd/' . $filename;
        wp_mkdir_p(dirname($path));

        if ($valid) {
            $zip = new ZipArchive();
            $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
            $zip->addFromString('premium-plugin/premium-plugin.php', '<?php // Plugin Name: Premium Plugin');
            $zip->close();
        } else {
            file_put_contents($path, 'not a zip');
        }

        $this->created_files[] = $path;

        return $uploads['baseurl'] . '/edd/' . $filename;
    }

    private function removeDirectory(string $directory): void
    {
        if ($directory === '' || !is_dir($directory)) {
            return;
        }

        foreach (array_diff((array)scandir($directory), ['.', '..']) as $item) {
            $path = $directory . '/' . $item;
            is_dir($path) ? $this->removeDirectory($path) : wp_delete_file($path);
        }

        rmdir($directory);
    }
}
