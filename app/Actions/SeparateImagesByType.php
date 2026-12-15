<?php

namespace App\Actions;

class SeparateImagesByType
{
    /**
     * @param  list<string>  $order  Existing image IDs or new:0, new:1, ... (uploaded file indexes).
     * @return array{list<array{id: int, position: int}>, list<array{id: int, position: int}>}
     */
    public function exec(array $order): array
    {
        $new = [];
        $existing = [];

        foreach ($order as $position => $key) {
            if (str_starts_with($key, 'new:')) {
                $new[] = ['id' => (int) substr($key, 4), 'position' => $position];
            } else {
                $existing[] = ['id' => (int) $key, 'position' => $position];
            }
        }

        return [$new, $existing];
    }
}
