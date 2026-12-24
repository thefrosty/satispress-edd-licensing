<?php

declare(strict_types=1);

namespace TheFrosty\SatisPressEddLicensing\WpAdmin;

use Dwnload\EddSoftwareLicenseManager\Edd\LicenseManager;
use Dwnload\WpSettingsApi\Settings\FieldManager;
use Dwnload\WpSettingsApi\Settings\SectionManager;
use Dwnload\WpSettingsApi\WpSettingsApi;
use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;

/**
 * Gives the license key's field a name for screen readers.
 *
 * WpSettingsApi doesn't connect a field's label to its input. This can go once it does.
 * @package TheFrosty\SatisPressEddLicensing\WpAdmin
 */
class LicenseField extends AbstractHookProvider
{

    /**
     * Add class hooks.
     */
    public function addHooks(): void
    {
        // After LicenseManager adds the field (priority 299).
        $this->addAction(WpSettingsApi::HOOK_INIT, [$this, 'addName'], 300, 3);
    }

    /**
     * Use the field's label as its name.
     * @param SectionManager $section_manager Settings sections.
     * @param FieldManager $field_manager Settings fields.
     * @param WpSettingsApi $settings The settings page.
     */
    protected function addName(
        SectionManager $section_manager,
        FieldManager $field_manager,
        WpSettingsApi $settings
    ): void {
        $slug = $this->getPlugin()->getSlug();

        if (!$settings->isCurrentMenuSlug($slug)) {
            return;
        }

        foreach ($field_manager::getFields()[LicenseManager::SETTINGS_SECTION_ID] ?? [] as $field) {
            if ($field->getName() === $slug) {
                $field->setAttributes([...$field->getAttributes(), 'aria-label' => $field->getLabel()]);
            }
        }
    }
}
