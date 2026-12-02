<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

class LibrarySettings
{
    public const DEFAULTS = ['sort' => 'name', 'density' => 'comfortable'];

    public static function get(): array
    {
        $settings = Storage::disk('local')->json('settings.json');

        return (is_array($settings) ? $settings : []) + self::DEFAULTS;
    }

    public static function save(array $settings): bool
    {
        return Storage::disk('local')->put('settings.json', json_encode($settings, JSON_THROW_ON_ERROR));
    }
}
