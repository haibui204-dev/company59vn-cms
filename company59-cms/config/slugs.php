<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Dynamic detail rate limit (B-08)
    |--------------------------------------------------------------------------
    |
    | Requests per minute per IP for the public detail routes
    | (/cong-trinh/{slug}, /tin-tuc/{slug}, /du-an-dau-tu/{slug},
    | /cong-ty-thanh-vien/{slug}). The slug lookup itself is one indexed query;
    | this limiter is the application-level DoS guard for slug scanning. Edge
    | WAF/CDN rules remain B-17.
    |
    */
    'detail_rate_limit' => (int) env('PUBLIC_DETAIL_RATE_LIMIT', 120),

];
