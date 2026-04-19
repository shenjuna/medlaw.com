<?php

declare(strict_types=1);

namespace MedLaw\Core\CaseReview;

final class Permissions
{
    public const CAPABILITY = 'review_case_submissions';

    public static function ensure_caps(): void
    {
        $role = get_role('administrator');
        if ($role && !$role->has_cap(self::CAPABILITY)) {
            $role->add_cap(self::CAPABILITY);
        }
    }

    public static function can_review(): bool
    {
        return current_user_can(self::CAPABILITY);
    }
}

