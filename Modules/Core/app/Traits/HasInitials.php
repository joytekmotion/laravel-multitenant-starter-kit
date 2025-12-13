<?php

namespace Modules\Core\Traits;

use Illuminate\Support\Str;

trait HasInitials
{
    /**
     * Get the user's initials from their name.
     */
    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->take(2)
            ->map(fn ($word) => Str::substr($word, 0, 1))
            ->implode('');
    }
}
