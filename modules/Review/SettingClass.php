<?php

namespace  Modules\Review;

use Modules\Core\Abstracts\BaseSettingsClass;
use Modules\Core\Models\Settings;

class SettingClass extends BaseSettingsClass
{
    public static function getSettingPages()
    {
        return [
            [
                'id'   => 'review',
                'title' => __("Review Advanced Settings"),
                'position'=>140,
                'view'=>"Review::admin.settings.review",
                "keys"=>[
                    'review_upload_picture',
                    'review_enable_recaptcha',
                    'enable_edit_review',
                    'review_request_enabled',
                    'review_request_delay_days',
                    'review_reminder_delay_days',
                ],
            ]
        ];
    }
}
