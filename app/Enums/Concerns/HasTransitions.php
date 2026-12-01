<?php

namespace App\Enums\Concerns;

trait HasTransitions
{
    /**
     * @return array<int, self>
     */
    abstract public function allowedTransitions(): array;

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }
}
