<?php


/*
|--------------------------------------------------------------------------
| SecureCart HTTP Security Headers
|--------------------------------------------------------------------------
| These headers instruct browsers to apply additional security rules.
| Call this configuration before sending any page output.
*/

return [
    'X-Content-Type-Options' => 'nosniff',

    'X-Frame-Options' => 'DENY',

    'Referrer-Policy' => 'strict-origin-when-cross-origin',

    'Permissions-Policy' =>
        'camera=(), microphone=(), geolocation=()',

    'Cross-Origin-Resource-Policy' => 'same-origin',

    'Content-Security-Policy' => implode('; ', [
        "default-src 'self'",
        "base-uri 'self'",
        "form-action 'self'",
        "frame-ancestors 'none'",
        "object-src 'none'",
        "script-src 'self'",
        "style-src 'self'",
        "img-src 'self' data:",
        "font-src 'self'",
        "connect-src 'self'",
    ]),
];
