<?php

declare(strict_types=1);

namespace MedLaw\Core\CaseReview;

final class FormBlock
{
    public static function register(): void
    {
        register_block_type(
            'medlaw/case-review-form',
            array(
                'api_version' => 3,
                'render_callback' => array(self::class, 'render'),
                'attributes' => array(
                    'title' => array(
                        'type' => 'string',
                        'default' => 'Secure Case Review',
                    ),
                ),
            )
        );
    }

    public static function render(array $attributes = array()): string
    {
        $title = isset($attributes['title']) ? (string) $attributes['title'] : 'Secure Case Review';
        $api_base = esc_url(rest_url('medlaw/v1'));
        $locale = determine_locale();
        if (function_exists('pll_current_language')) {
            $lang = sanitize_key((string) pll_current_language('slug'));
            if ($lang === 'zh') {
                $locale = 'zh_CN';
            } elseif ($lang === 'en') {
                $locale = 'en_US';
            }
        }
        $locale = esc_attr($locale);
        $id = esc_attr(wp_unique_id('medlaw-case-review-'));
        $payment_enabled = Payments::checkout_enabled() ? '1' : '0';
        $payment_amount_cents = (string) Payments::priority_amount_cents();
        $payment_currency = Payments::currency();

        ob_start();
        ?>
        <div
            id="<?php echo $id; ?>"
            class="medlaw-case-review-form medlaw-surface"
            style="padding:24px"
            data-medlaw-case-review="1"
            data-api-base="<?php echo $api_base; ?>"
            data-locale="<?php echo $locale; ?>"
            data-priority-payment-enabled="<?php echo esc_attr($payment_enabled); ?>"
            data-priority-payment-amount-cents="<?php echo esc_attr($payment_amount_cents); ?>"
            data-priority-payment-currency="<?php echo esc_attr($payment_currency); ?>"
        >
            <h3><?php echo esc_html($title); ?></h3>
            <p><?php esc_html_e('Complete all steps for individualized review. Submission does not create attorney-client relationship.', 'medlaw'); ?></p>
            <ol class="medlaw-case-review-stepper" aria-label="<?php esc_attr_e('Case review steps', 'medlaw'); ?>">
                <li class="is-active" data-step-indicator="1"><?php esc_html_e('1. Product', 'medlaw'); ?></li>
                <li data-step-indicator="2"><?php esc_html_e('2. Injury', 'medlaw'); ?></li>
                <li data-step-indicator="3"><?php esc_html_e('3. Timeline', 'medlaw'); ?></li>
                <li data-step-indicator="4"><?php esc_html_e('4. Contact', 'medlaw'); ?></li>
                <li data-step-indicator="5"><?php esc_html_e('5. Confirm', 'medlaw'); ?></li>
            </ol>
            <form method="post" novalidate>
                <input type="text" name="website" class="medlaw-honeypot" autocomplete="off" tabindex="-1" aria-hidden="true" />

                <fieldset data-step-panel="1" class="is-active">
                    <legend><?php esc_html_e('Step 1: Product and exposure', 'medlaw'); ?></legend>
                    <label for="<?php echo $id; ?>-product_slug">
                        <?php esc_html_e('Product slug', 'medlaw'); ?>
                        <input id="<?php echo $id; ?>-product_slug" type="text" name="product_slug" required />
                    </label>
                    <label for="<?php echo $id; ?>-exposure_start">
                        <?php esc_html_e('Approximate start date', 'medlaw'); ?>
                        <input id="<?php echo $id; ?>-exposure_start" type="date" name="exposure_start" />
                    </label>
                    <label for="<?php echo $id; ?>-exposure_end">
                        <?php esc_html_e('Approximate end date', 'medlaw'); ?>
                        <input id="<?php echo $id; ?>-exposure_end" type="date" name="exposure_end" />
                    </label>
                    <label>
                        <input type="checkbox" name="still_using" value="1" />
                        <?php esc_html_e('I am still using this product.', 'medlaw'); ?>
                    </label>
                </fieldset>

                <fieldset data-step-panel="2">
                    <legend><?php esc_html_e('Step 2: Injury and diagnosis', 'medlaw'); ?></legend>
                    <label for="<?php echo $id; ?>-injury_slug">
                        <?php esc_html_e('Injury slug', 'medlaw'); ?>
                        <input id="<?php echo $id; ?>-injury_slug" type="text" name="injury_slug" />
                    </label>
                    <label for="<?php echo $id; ?>-diagnosis_summary">
                        <?php esc_html_e('Diagnosis summary', 'medlaw'); ?>
                        <textarea id="<?php echo $id; ?>-diagnosis_summary" name="diagnosis_summary" rows="3" required></textarea>
                    </label>
                    <label for="<?php echo $id; ?>-diagnosis_date">
                        <?php esc_html_e('First diagnosis date', 'medlaw'); ?>
                        <input id="<?php echo $id; ?>-diagnosis_date" type="date" name="diagnosis_date" />
                    </label>
                </fieldset>

                <fieldset data-step-panel="3">
                    <legend><?php esc_html_e('Step 3: Timeline and records', 'medlaw'); ?></legend>
                    <label for="<?php echo $id; ?>-timeline">
                        <?php esc_html_e('Treatment timeline', 'medlaw'); ?>
                        <textarea id="<?php echo $id; ?>-timeline" name="timeline" rows="4" required></textarea>
                    </label>
                    <label>
                        <input type="checkbox" name="has_medical_records" value="1" />
                        <?php esc_html_e('I have medical records available.', 'medlaw'); ?>
                    </label>
                    <label>
                        <input type="checkbox" name="has_prescription_records" value="1" />
                        <?php esc_html_e('I have prescription records available.', 'medlaw'); ?>
                    </label>
                </fieldset>

                <fieldset data-step-panel="4">
                    <legend><?php esc_html_e('Step 4: Contact and consent', 'medlaw'); ?></legend>
                    <label for="<?php echo $id; ?>-name">
                        <?php esc_html_e('Name', 'medlaw'); ?>
                        <input id="<?php echo $id; ?>-name" type="text" name="name" required />
                    </label>
                    <label for="<?php echo $id; ?>-email">
                        <?php esc_html_e('Email', 'medlaw'); ?>
                        <input id="<?php echo $id; ?>-email" type="email" name="email" required />
                    </label>
                    <label for="<?php echo $id; ?>-phone">
                        <?php esc_html_e('Phone', 'medlaw'); ?>
                        <input id="<?php echo $id; ?>-phone" type="text" name="phone" />
                    </label>
                    <label for="<?php echo $id; ?>-state">
                        <?php esc_html_e('State/Region', 'medlaw'); ?>
                        <input id="<?php echo $id; ?>-state" type="text" name="state" />
                    </label>
                    <label for="<?php echo $id; ?>-contact_preference">
                        <?php esc_html_e('Preferred contact method', 'medlaw'); ?>
                        <select id="<?php echo $id; ?>-contact_preference" name="contact_preference">
                            <option value="email"><?php esc_html_e('Email', 'medlaw'); ?></option>
                            <option value="phone"><?php esc_html_e('Phone', 'medlaw'); ?></option>
                        </select>
                    </label>
                    <label>
                        <input type="checkbox" name="consent" value="1" required />
                        <?php esc_html_e('I agree to privacy and contact terms.', 'medlaw'); ?>
                    </label>
                </fieldset>

                <fieldset data-step-panel="5">
                    <legend><?php esc_html_e('Step 5: Review and submit', 'medlaw'); ?></legend>
                    <div class="medlaw-review-summary" data-review-summary="1"></div>
                    <label for="<?php echo $id; ?>-attachments">
                        <?php esc_html_e('Optional attachments', 'medlaw'); ?>
                        <input id="<?php echo $id; ?>-attachments" type="file" name="attachments" multiple />
                    </label>
                    <p class="has-small-font-size"><?php esc_html_e('Attachments are uploaded to encrypted private storage after submission.', 'medlaw'); ?></p>
                </fieldset>

                <input type="hidden" name="locale" value="<?php echo $locale; ?>" />

                <div class="medlaw-case-review-feedback" aria-live="polite" data-form-feedback="1"></div>
                <div class="medlaw-case-review-actions">
                    <button type="button" data-step-prev="1" disabled><?php esc_html_e('Back', 'medlaw'); ?></button>
                    <button type="button" data-step-next="1"><?php esc_html_e('Next', 'medlaw'); ?></button>
                    <button type="submit" data-step-submit="1" hidden><?php esc_html_e('Submit Review', 'medlaw'); ?></button>
                </div>

                <div class="medlaw-case-review-success" data-success-panel="1" hidden>
                    <h4><?php esc_html_e('Submission received', 'medlaw'); ?></h4>
                    <p><?php esc_html_e('Your submission ID:', 'medlaw'); ?> <strong data-submission-id="1"></strong></p>
                    <p data-upload-result="1"></p>
                </div>
            </form>
        </div>
        <?php
        return (string) ob_get_clean();
    }
}
