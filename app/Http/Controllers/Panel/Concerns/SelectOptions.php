<?php

namespace App\Http\Controllers\Panel\Concerns;

use App\Models\Client;

trait SelectOptions
{
    /**
     * @param  array<string, string>  $map
     * @return list<array{value: string, label: string}>
     */
    protected function options(array $map, ?string $empty = null): array
    {
        $options = collect($map)->map(fn ($label, $value) => ['value' => (string) $value, 'label' => $label])->values()->all();

        return $empty !== null ? [['value' => '', 'label' => $empty], ...$options] : $options;
    }

    /** @return list<array{value: string, label: string}> */
    protected function clientOptions(): array
    {
        return $this->options(Client::orderBy('name')->pluck('name', 'id')->all(), 'Sin cliente');
    }
}
