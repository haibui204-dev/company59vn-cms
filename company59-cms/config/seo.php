<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Sitemap base URL
    |--------------------------------------------------------------------------
    |
    | Leave null to use APP_URL (which must be https://company59.vn in
    | production). Set SEO_SITEMAP_BASE_URL only when the sitemap host differs
    | from the application host.
    |
    */
    'sitemap_base_url' => env('SEO_SITEMAP_BASE_URL'),

    /*
    |--------------------------------------------------------------------------
    | Metadata limits
    |--------------------------------------------------------------------------
    |
    | Measured limits used by the presenter and the admin preview. Titles are
    | truncated at 60 characters and descriptions at 160 so a title never
    | overflows a search result, even when an editor pastes a long name.
    |
    */
    'title_limit' => 60,
    'description_limit' => 160,

    /*
    |--------------------------------------------------------------------------
    | Social card
    |--------------------------------------------------------------------------
    |
    | A real 1200x630 JPEG committed under public/images/og. Entity-specific
    | images are only used when the file is local and exactly this size.
    |
    */
    'og_image' => 'images/og/company59-og-1200x630.jpg',
    'og_width' => 1200,
    'og_height' => 630,
];
