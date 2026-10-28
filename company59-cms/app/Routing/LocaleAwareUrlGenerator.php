<?php

namespace App\Routing;

use Illuminate\Routing\UrlGenerator;

/**
 * B-13 follow-up: Laravel's URL::defaults(['locale' => '']) leaks the empty
 * locale default into generated URLs as `?locale=`, because the default is
 * substituted into the path but not removed from the query parameters.
 *
 * The locale parameter is architectural (every public route carries
 * `{locale}`), so the fix belongs at the single generation choke point rather
 * than in every view/controller. This generator strips only an *empty*
 * `locale` query value; `?locale=en` and explicit /en paths are untouched.
 */
class LocaleAwareUrlGenerator extends UrlGenerator
{
    public function toRoute($route, $parameters, $absolute)
    {
        return $this->stripEmptyLocale(parent::toRoute($route, $parameters, $absolute));
    }

    private function stripEmptyLocale(string $url): string
    {
        if (! str_contains($url, 'locale=')) {
            return $url;
        }

        // Remove only an empty locale value, keeping any other query params.
        $url = preg_replace('/([?&])locale=(?=&|#|$)/', '$1', $url) ?? $url;
        $url = preg_replace('/\?&+/', '?', $url) ?? $url;
        $url = preg_replace('/&{2,}/', '&', $url) ?? $url;
        $url = preg_replace('/[?&]+(?=#|$)/', '', $url) ?? $url;

        return $url;
    }
}
