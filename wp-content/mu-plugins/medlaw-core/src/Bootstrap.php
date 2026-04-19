<?php

declare(strict_types=1);

namespace MedLaw\Core;

use MedLaw\Core\CaseReview\Migration as CaseReviewMigration;
use MedLaw\Core\CaseReview\NoIndex;
use MedLaw\Core\CaseReview\Permissions;
use MedLaw\Core\CaseReview\AdminScreen;
use MedLaw\Core\CaseReview\FormBlock;
use MedLaw\Core\CaseReview\KeyRotation;

final class Bootstrap
{
    public static function init(): void
    {
        add_action('init', array(PostTypes::class, 'register'));
        add_action('init', array(Taxonomies::class, 'register'));
        add_action('init', array(Relationships::class, 'maybe_migrate'));
        add_action('init', array(CaseReviewMigration::class, 'maybe_migrate'));
        add_action('init', array(Permissions::class, 'ensure_caps'));
        add_action('init', array(NoIndex::class, 'register'));
        add_action('init', array(FormBlock::class, 'register'));
        add_action('init', array(I18nWorkflow::class, 'register'));
        add_action('init', array(SeoBaseline::class, 'register'));
        add_action('init', array(ContentMap::class, 'register'));
        PolylangBridge::register();
        add_action('add_meta_boxes', array(AdminMeta::class, 'register_meta_boxes'));
        add_action('save_post', array(AdminMeta::class, 'save_meta_boxes'));
        add_action('save_post', array(Cache::class, 'bump_version'));
        add_action('deleted_post', array(Cache::class, 'bump_version'));
        add_action('admin_menu', array(AdminScreen::class, 'register_menu'));
        add_action('rest_api_init', array(Routes::class, 'register'));

        if (defined('WP_CLI') && WP_CLI) {
            KeyRotation::register_cli();
        }
    }
}
