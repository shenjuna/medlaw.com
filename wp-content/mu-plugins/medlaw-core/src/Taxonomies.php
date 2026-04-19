<?php

declare(strict_types=1);

namespace MedLaw\Core;

final class Taxonomies
{
    public static function register(): void
    {
        $map = array(
            'med_topic_area' => array('med_topic'),
            'med_product_type' => array('med_product'),
            'med_injury_system' => array('med_injury'),
            'med_diagnosis_type' => array('med_injury'),
            'med_litigation_stage' => array('med_litigation'),
            'med_jurisdiction' => array('med_litigation'),
            'med_update_type' => array('med_update'),
            'med_faq_group' => array('med_faq'),
            'med_language_capability' => array('med_profile'),
        );

        foreach ($map as $taxonomy => $post_types) {
            register_taxonomy(
                $taxonomy,
                $post_types,
                array(
                    'label' => ucwords(str_replace('_', ' ', $taxonomy)),
                    'public' => true,
                    'show_in_rest' => true,
                    'hierarchical' => true,
                )
            );
        }
    }
}

