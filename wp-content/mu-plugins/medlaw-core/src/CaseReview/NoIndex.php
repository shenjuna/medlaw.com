<?php

declare(strict_types=1);

namespace MedLaw\Core\CaseReview;

final class NoIndex
{
    public static function register(): void
    {
        add_filter('wp_robots', array(self::class, 'apply_noindex'));
    }

    public static function apply_noindex(array $robots): array
    {
        if (is_admin()) {
            return $robots;
        }

        if (is_page('case-review-thanks') || (isset($_GET['medlaw_review_submitted']) && $_GET['medlaw_review_submitted'] === '1')) {
            $robots['noindex'] = true;
            $robots['nofollow'] = true;
        }

        return $robots;
    }
}

