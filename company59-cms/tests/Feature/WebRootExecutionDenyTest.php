<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * B-12: static web-server rules.
 *
 * These tests do not execute Apache; they assert the rules exist and that the
 * existing front-controller/caching behaviour was not removed. A staging probe
 * is still required to prove the host honours .htaccess.
 */
class WebRootExecutionDenyTest extends TestCase
{
    public function test_public_htaccess_denies_every_script_except_index_php(): void
    {
        $htaccess = (string) file_get_contents(public_path('.htaccess'));

        $this->assertStringContainsString('RewriteRule \.(?:php[0-9]?|phtml|phar|cgi|pl|py|pyc|sh|bash|asp|aspx|jsp|jspx|shtml)$ - [F,L,NC]', $htaccess);
        $this->assertStringContainsString('RewriteCond %{REQUEST_URI} !/(?:public/)?index\.php$ [NC]', $htaccess);

        $this->assertStringContainsString('<FilesMatch "(?i)^(?!(?:index\\.php)$)', $htaccess);
        $this->assertStringContainsString('Require all denied', $htaccess);
        $this->assertStringContainsString('Order allow,deny', $htaccess);
        $this->assertStringContainsString('Deny from all', $htaccess);
        $this->assertStringContainsString('Options -ExecCGI', $htaccess);

        foreach (['php[0-9]?', 'phtml', 'phar', 'cgi', 'pl', 'py'] as $extension) {
            $this->assertStringContainsString($extension, $htaccess, "Missing deny for .{$extension}");
        }
    }

    public function test_front_controller_and_trailing_slash_rewrites_are_preserved(): void
    {
        $htaccess = (string) file_get_contents(public_path('.htaccess'));

        $this->assertStringContainsString('RewriteRule ^ index.php [L]', $htaccess);
        $this->assertStringContainsString('RewriteRule ^ %1 [L,R=301]', $htaccess);
        $this->assertStringContainsString('RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]', $htaccess);
    }

    public function test_media_directories_carry_their_own_execution_deny(): void
    {
        foreach (['uploads', 'images', 'pictures', 'storage'] as $directory) {
            $path = public_path($directory . '/.htaccess');
            $this->assertFileExists($path, "Missing public/{$directory}/.htaccess");

            $contents = (string) file_get_contents($path);
            $this->assertStringContainsString('Require all denied', $contents, $directory);
            $this->assertStringContainsString('RemoveHandler', $contents, $directory);
            $this->assertStringContainsString('Options -ExecCGI', $contents, $directory);

            foreach (['php', 'phtml', 'phar', 'cgi', 'pl', 'py'] as $extension) {
                $this->assertStringContainsString($extension, $contents, "{$directory} must deny .{$extension}");
            }
        }
    }

    public function test_pdf_headers_and_immutable_asset_caching_are_preserved(): void
    {
        $htaccess = (string) file_get_contents(public_path('.htaccess'));

        $this->assertStringContainsString('Header set Content-Disposition "attachment"', $htaccess);
        $this->assertStringContainsString('Header set X-Content-Type-Options "nosniff"', $htaccess);
        $this->assertStringContainsString('Header set Cache-Control "max-age=31536000, public, immutable"', $htaccess);
        $this->assertStringContainsString('ExpiresDefault "access plus 0 seconds"', $htaccess);
        $this->assertStringContainsString('ExpiresByType text/css "access plus 1 year"', $htaccess);
        $this->assertStringContainsString('ExpiresByType application/javascript "access plus 1 year"', $htaccess);
    }

    public function test_repository_root_still_routes_requests_through_public(): void
    {
        $htaccess = (string) file_get_contents(base_path('.htaccess'));

        $this->assertStringContainsString('RewriteRule ^(.*)$ public/$1 [L]', $htaccess);
        $this->assertStringContainsString('RedirectMatch 404 ^/(storage/app/private', $htaccess);
    }
}
