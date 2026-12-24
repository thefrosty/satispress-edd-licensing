<?php

declare(strict_types=1);

namespace TheFrosty\SatisPressEddLicensing\WpAdmin;

use Override;
use TheFrosty\WpUtilities\PostMeta\Fields\Text;
use function esc_attr;
use function esc_html;
use function esc_html_e;
use function is_scalar;

/**
 * The package slug's field, which explains what the slug is for.
 * @package TheFrosty\SatisPressEddLicensing\WpAdmin
 */
class SlugField extends Text
{

    #[Override]
    public function render(): void
    {
        $value = $this->value();
        $id = $this->getId();
        ?>
        <label for="<?php echo esc_attr($id); ?>"><?php echo esc_html($this->getLabel()); ?></label>
        <input type="text" id="<?php echo esc_attr($id); ?>" name="<?php echo esc_attr($id); ?>"
               value="<?php echo esc_attr(is_scalar($value) ? (string)$value : ''); ?>"
               aria-describedby="<?php echo esc_attr($id); ?>-description">
        <p class="description" id="<?php echo esc_attr($id); ?>-description">
            <?php
            esc_html_e(
                'The Composer package name after the vendor. Leave empty to use the download slug.',
                'satispress-edd-licensing'
            );
            ?>
        </p>
        <?php
    }
}
