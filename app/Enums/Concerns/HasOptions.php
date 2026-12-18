<?php

namespace App\Enums\Concerns;

/**
 * For string-backed enums with a label() method: turns the cases into
 * [{value, label}, ...] for <select> fields and labels in Vue.
 */
trait HasOptions
{
    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $case) => ['value' => $case->value, 'label' => $case->label()],
            self::cases(),
        );
    }
}
