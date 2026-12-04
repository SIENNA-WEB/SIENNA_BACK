<?php

return [
    'enabled' => env('OTP_RECOVERY_ENABLED', false),
    'expiration' => 300,
    'max_attempts' => 5,
    'max_sends' => 3,
    'send_decay' => 900,
];