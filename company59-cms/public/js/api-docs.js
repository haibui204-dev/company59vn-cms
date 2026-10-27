/**
 * Company 59 - Swagger UI bootstrap for the gated /api/docs page.
 *
 * Externalised from an inline <script> block so the CSP can drop script
 * 'unsafe-inline'. SwaggerUIBundle / SwaggerUIStandalonePreset are loaded by
 * the preceding <script src> tags on the same page.
 */
(function () {
    'use strict';

    window.addEventListener('load', function () {
        if (typeof window.SwaggerUIBundle !== 'function') {
            return;
        }

        window.ui = window.SwaggerUIBundle({
            url: '/api/openapi.yaml',
            dom_id: '#swagger-ui',
            deepLinking: true,
            presets: [
                window.SwaggerUIBundle.presets.apis,
                window.SwaggerUIStandalonePreset
            ],
            plugins: [
                window.SwaggerUIBundle.plugins.DownloadUrl
            ],
            layout: 'StandaloneLayout'
        });
    });
})();
