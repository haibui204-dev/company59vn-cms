<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;

/**
 * Outcome of resolving a public detail URL.
 *
 * Exactly one outcome is set: an entity to render, a redirect to issue, or
 * neither (the caller must return 404).
 */
final class SlugResolution
{
    private function __construct(
        public readonly ?Model $entity,
        public readonly ?RedirectResponse $redirect,
    ) {}

    public static function found(Model $entity, ?RedirectResponse $redirect = null): self
    {
        return new self($entity, $redirect);
    }

    public static function redirect(RedirectResponse $redirect): self
    {
        return new self(null, $redirect);
    }

    public static function missing(): self
    {
        return new self(null, null);
    }
}
