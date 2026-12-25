<?php

namespace App\Models\Concerns;

use App\Enums\Icon;
use Illuminate\Database\Eloquent\Casts\Attribute;

trait WithIcon
{
    abstract protected function defaultIcon(): Icon;

    /**
     * @return Attribute<Icon, Icon|string|null>
     */
    final protected function icon(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): Icon => Icon::tryFrom((string) $value) ?? $this->defaultIcon(),
            set: static fn (Icon|string|null $value): ?string => $value instanceof Icon ? $value->value : $value,
        )->withoutObjectCaching();
    }
}
