<?php
/**
 * Plugin Name: MedLaw Core (MU)
 * Description: Content model, relations, API, and secure case review services for MedLaw.
 * Version: 0.2.0
 * Author: MedLaw
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

define('MEDLAW_CORE_VERSION', '0.2.0');
define('MEDLAW_CORE_PATH', __DIR__);
define('MEDLAW_CORE_URL', content_url('mu-plugins/medlaw-core'));

require_once MEDLAW_CORE_PATH . '/src/Bootstrap.php';
require_once MEDLAW_CORE_PATH . '/src/PostTypes.php';
require_once MEDLAW_CORE_PATH . '/src/Taxonomies.php';
require_once MEDLAW_CORE_PATH . '/src/Relationships.php';
require_once MEDLAW_CORE_PATH . '/src/AdminMeta.php';
require_once MEDLAW_CORE_PATH . '/src/Query.php';
require_once MEDLAW_CORE_PATH . '/src/Cache.php';
require_once MEDLAW_CORE_PATH . '/src/I18nWorkflow.php';
require_once MEDLAW_CORE_PATH . '/src/SeoBaseline.php';
require_once MEDLAW_CORE_PATH . '/src/ContentMap.php';
require_once MEDLAW_CORE_PATH . '/src/PolylangBridge.php';
require_once MEDLAW_CORE_PATH . '/src/Routes.php';
require_once MEDLAW_CORE_PATH . '/src/CaseReview/Migration.php';
require_once MEDLAW_CORE_PATH . '/src/CaseReview/Encryption.php';
require_once MEDLAW_CORE_PATH . '/src/CaseReview/KeyRotation.php';
require_once MEDLAW_CORE_PATH . '/src/CaseReview/Validation.php';
require_once MEDLAW_CORE_PATH . '/src/CaseReview/Payments.php';
require_once MEDLAW_CORE_PATH . '/src/CaseReview/AuditLog.php';
require_once MEDLAW_CORE_PATH . '/src/CaseReview/Repository.php';
require_once MEDLAW_CORE_PATH . '/src/CaseReview/S3Adapter.php';
require_once MEDLAW_CORE_PATH . '/src/CaseReview/Uploads.php';
require_once MEDLAW_CORE_PATH . '/src/CaseReview/Notifications.php';
require_once MEDLAW_CORE_PATH . '/src/CaseReview/Permissions.php';
require_once MEDLAW_CORE_PATH . '/src/CaseReview/AdminScreen.php';
require_once MEDLAW_CORE_PATH . '/src/CaseReview/NoIndex.php';
require_once MEDLAW_CORE_PATH . '/src/CaseReview/FormBlock.php';

\MedLaw\Core\Bootstrap::init();
