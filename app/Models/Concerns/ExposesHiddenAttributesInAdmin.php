<?php

namespace App\Models\Concerns;

use Filament\Facades\Filament;

trait ExposesHiddenAttributesInAdmin
{
    /**
     * Reveal hidden localization/media columns while Filament admin is serving
     * so Edit forms and Repeater relationships populate all fields, while keeping
     * `$hidden` intact for public API JSON responses.
     *
     * @return array<int, string>
     */
    public function getHidden(): array
    {
        if (class_exists(Filament::class) && Filament::isServing()) {
            return [];
        }

        return parent::getHidden();
    }
}
