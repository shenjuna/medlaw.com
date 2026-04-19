<?php

declare(strict_types=1);

namespace MedLaw\Core;

final class AdminMeta
{
    private const META_KEY = '_medlaw_relations_json';

    public static function register_meta_boxes(): void
    {
        foreach (array('med_topic', 'med_product', 'med_injury', 'med_litigation', 'med_update', 'med_faq') as $post_type) {
            add_meta_box(
                'medlaw-relations',
                __('MedLaw Relations', 'medlaw'),
                array(self::class, 'render_meta_box'),
                $post_type,
                'normal',
                'default'
            );
        }
    }

    public static function render_meta_box(\WP_Post $post): void
    {
        wp_nonce_field('medlaw_relations_save', 'medlaw_relations_nonce');
        $value = (string) get_post_meta($post->ID, self::META_KEY, true);

        echo '<p>' . esc_html__('Provide relation edges in JSON array format.', 'medlaw') . '</p>';
        echo '<p><code>[{"to_type":"med_product","to_id":123,"relation_type":"topic_featured_product","sort_order":10,"lang":"en"}]</code></p>';
        echo '<textarea style="width:100%;min-height:220px" name="medlaw_relations_json">' . esc_textarea($value) . '</textarea>';
    }

    public static function save_meta_boxes(int $post_id): void
    {
        if (!isset($_POST['medlaw_relations_nonce']) || !wp_verify_nonce(sanitize_text_field((string) $_POST['medlaw_relations_nonce']), 'medlaw_relations_save')) {
            return;
        }

        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        $raw = isset($_POST['medlaw_relations_json']) ? wp_unslash((string) $_POST['medlaw_relations_json']) : '';
        update_post_meta($post_id, self::META_KEY, $raw);

        if ($raw === '') {
            return;
        }

        $rows = json_decode($raw, true);
        if (!is_array($rows)) {
            return;
        }

        $from_type = get_post_type($post_id) ?: '';
        if ($from_type === '') {
            return;
        }

        foreach ($rows as $row) {
            if (!is_array($row) || empty($row['to_type']) || empty($row['to_id']) || empty($row['relation_type'])) {
                continue;
            }

            Relationships::upsert(
                array(
                    'from_type' => $from_type,
                    'from_id' => $post_id,
                    'to_type' => (string) $row['to_type'],
                    'to_id' => (int) $row['to_id'],
                    'relation_type' => (string) $row['relation_type'],
                    'sort_order' => (int) ($row['sort_order'] ?? 0),
                    'note' => isset($row['note']) ? (string) $row['note'] : null,
                    'lang' => (string) ($row['lang'] ?? 'en'),
                )
            );
        }
    }
}

