<?php

return [
    'max_send_attempts' => (int) env('BULKMAIL_MAX_SEND_ATTEMPTS', 3),
    'browser_batch_size' => (int) env('BULKMAIL_BROWSER_BATCH_SIZE', 10),
    'background_cooldown_seconds' => (int) env('BULKMAIL_BACKGROUND_COOLDOWN_SECONDS', 60),
];
