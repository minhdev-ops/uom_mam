<?php

return [
    'similarity_threshold' => (float) env('UOM_SIMILARITY_THRESHOLD', 0.35),
    'fork_similarity_max' => (float) env('UOM_FORK_SIMILARITY_MAX', 0.9),
    'max_fork_depth' => (int) env('UOM_MAX_FORK_DEPTH', 10),
    'max_drafts' => 20,
    'feed_per_page' => 20,
    'hot_window_hours' => 72,
    'pay_tab_days' => 30,
    'max_tree_nodes' => 200,
    'require_phone_otp' => (bool) env('REQUIRE_PHONE_OTP', false),
    'phone_otp_log_code' => (bool) env('PHONE_OTP_LOG_CODE', false),
    'notify_on_comment' => (bool) env('UOM_NOTIFY_ON_COMMENT', true),
    'admin_path' => env('ADMIN_PATH', 'admin'),
];
