<?php

declare(strict_types=1);

namespace MedLaw\Core;

final class Query
{
    public static function get_related_posts(string $from_type, int $from_id, string $relation_type = '', string $lang = 'en'): array
    {
        $edges = Relationships::find($from_type, $from_id, $relation_type, $lang);
        if ($edges === array()) {
            return array();
        }

        $grouped = array();
        foreach ($edges as $edge) {
            $post_id = (int) $edge['to_id'];
            if ($post_id > 0) {
                $grouped[] = $post_id;
            }
        }

        if ($grouped === array()) {
            return array();
        }

        $query = new \WP_Query(
            array(
                'post_type' => 'any',
                'post__in' => $grouped,
                'orderby' => 'post__in',
                'posts_per_page' => count($grouped),
                'post_status' => 'publish',
            )
        );

        return $query->posts;
    }

    public static function normalize_post(\WP_Post $post): array
    {
        return array(
            'id' => $post->ID,
            'slug' => $post->post_name,
            'title' => get_the_title($post),
            'excerpt' => get_the_excerpt($post),
            'date' => get_the_date('c', $post),
            'type' => $post->post_type,
            'link' => get_permalink($post),
        );
    }
}

