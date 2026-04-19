<?php

declare(strict_types=1);

namespace MedLaw\Core;

final class I18nWorkflow
{
    public static function register(): void
    {
        $post_types = array(
            'med_topic',
            'med_product',
            'med_injury',
            'med_litigation',
            'med_update',
            'med_faq',
            'med_profile',
        );

        foreach ($post_types as $post_type) {
            register_post_meta(
                $post_type,
                '_medlaw_translation_status',
                array(
                    'type' => 'string',
                    'single' => true,
                    'show_in_rest' => true,
                    'default' => 'sync',
                    'sanitize_callback' => array(self::class, 'sanitize_status'),
                    'auth_callback' => fn() => current_user_can('edit_posts'),
                )
            );

            register_post_meta(
                $post_type,
                '_medlaw_source_locale',
                array(
                    'type' => 'string',
                    'single' => true,
                    'show_in_rest' => true,
                    'default' => 'en',
                    'sanitize_callback' => 'sanitize_key',
                    'auth_callback' => fn() => current_user_can('edit_posts'),
                )
            );
        }
    }

    public static function sanitize_status(mixed $value): string
    {
        $allowed = array('sync', 'needs-update', 'in-review', 'translated');
        $status = sanitize_key((string) $value);
        return in_array($status, $allowed, true) ? $status : 'sync';
    }
}

