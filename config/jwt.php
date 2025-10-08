<?php

return [
    'secret' => env('JWT_SECRET', 'your-secret-key-change-in-production'),
    'expiry' => env('JWT_EXPIRY', 86400), // 24 hours
];
