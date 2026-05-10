<?php

declare(strict_types=1);

namespace MedLaw\Core;

final class PostTypes
{
    public static function register(): void
    {
        $enable_archives = (bool) apply_filters('medlaw_enable_cpt_archives', false);

        $types = array(
            'med_topic' => array(
                'label' => __('Topics', 'medlaw'),
                'singular' => __('Topic', 'medlaw'),
                'menu_icon' => 'dashicons-index-card',
            ),
            'med_product' => array(
                'label' => __('Products', 'medlaw'),
                'singular' => __('Product', 'medlaw'),
                'menu_icon' => 'dashicons-products',
            ),
            'med_injury' => array(
                'label' => __('Injuries', 'medlaw'),
                'singular' => __('Injury', 'medlaw'),
                'menu_icon' => 'dashicons-heart',
            ),
            'med_litigation' => array(
                'label' => __('Litigations', 'medlaw'),
                'singular' => __('Litigation', 'medlaw'),
                'menu_icon' => 'dashicons-hammer',
            ),
            'med_update' => array(
                'label' => __('Updates', 'medlaw'),
                'singular' => __('Update', 'medlaw'),
                'menu_icon' => 'dashicons-update',
            ),
            'med_faq' => array(
                'label' => __('FAQs', 'medlaw'),
                'singular' => __('FAQ', 'medlaw'),
                'menu_icon' => 'dashicons-editor-help',
            ),
            'med_profile' => array(
                'label' => __('Profiles', 'medlaw'),
                'singular' => __('Profile', 'medlaw'),
                'menu_icon' => 'dashicons-businessperson',
            ),
        );

        foreach ($types as $post_type => $cfg) {
            $has_archive = $enable_archives && in_array($post_type, array('med_topic', 'med_product', 'med_injury', 'med_litigation', 'med_update'), true);

            register_post_type(
                $post_type,
                array(
                    'label' => $cfg['label'],
                    'labels' => array(
                        'name' => $cfg['label'],
                        'singular_name' => $cfg['singular'],
                    ),
                    'public' => true,
                    'show_in_rest' => true,
                    'menu_icon' => $cfg['menu_icon'],
                    'supports' => array('title', 'editor', 'excerpt', 'thumbnail', 'revisions'),
                    'has_archive' => $has_archive,
                    'rewrite' => array('slug' => str_replace('med_', '', $post_type)),
                )
            );
        }
    }
}
