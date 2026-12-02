<?php

namespace App\Support;

use App\Models\Tracker;

class TrackerSchema
{
    public const TYPES = ['text' => 'Texto', 'number' => 'Número', 'date' => 'Fecha', 'select' => 'Selección', 'checkbox' => 'Casilla'];

    public const TEMPLATES = [
        'anime' => 'Anime', 'manga' => 'Manga', 'books' => 'Libros',
        'movies' => 'Películas', 'series' => 'Series', 'games' => 'Videojuegos', 'custom' => 'Personalizado',
    ];

    public static function key(?string $key): string
    {
        return array_key_exists($key ?? '', self::TEMPLATES) ? $key : 'custom';
    }

    public static function data(mixed $stored): array
    {
        return is_array($stored) ? $stored : ($stored === null ? [] : ['_legacy' => $stored]);
    }

    public static function settings(Tracker $tracker): array
    {
        return self::data(self::data($tracker->fields_config)['_zmytrack'] ?? null);
    }

    public static function customFields(Tracker $tracker): array
    {
        return self::settings($tracker)['fields'] ?? [];
    }

    public static function progressEnabled(Tracker $tracker): bool
    {
        return self::settings($tracker)['progress_enabled'] ?? true;
    }

    public static function unit(Tracker $tracker): ?string
    {
        return self::settings($tracker)['progress_unit'] ?? match (self::key($tracker->template_key)) {
            'anime', 'series' => 'episodios', 'manga' => 'capítulos', 'books' => 'páginas', 'games' => 'horas',
            'movies' => 'minutos', default => null,
        };
    }

    public static function progressLabels(string $key): array
    {
        return match ($key) {
            'anime', 'series' => ['Episodio actual', 'Episodios totales'],
            'manga' => ['Capítulo actual', 'Capítulos totales'],
            'books' => ['Páginas leídas', 'Páginas totales'],
            'games' => ['Horas jugadas', 'Horas objetivo'],
            'movies' => ['Minutos vistos', 'Meta en minutos'],
            default => ['Avance actual', 'Meta'],
        };
    }

    public static function fields(string $key, bool $progress): array
    {
        $text = fn (string $label) => ['label' => $label, 'type' => 'text'];
        $number = fn (string $label, int $min = 1, int $max = 9999999999) => ['label' => $label, 'type' => 'integer', 'min' => $min, 'max' => $max];
        $genre = ['genre' => $text('Género')];

        $fields = match ($key) {
            'anime' => ['studio' => $text('Estudio'), 'seasons' => $number('Temporadas totales', 1, 65535)] + $genre,
            'manga' => ['author' => $text('Autor'), 'illustrator' => $text('Ilustrador'), 'volumes' => $number('Volúmenes')] + $genre,
            'books' => ['author' => $text('Autor'), 'publisher' => $text('Editorial')] + $genre,
            'games' => ['platform' => $text('Plataforma'), 'developer' => $text('Desarrollador')] + $genre,
            'movies' => ['director' => $text('Director'), 'duration' => $number('Duración (minutos)'), 'year' => $number('Año', 1, 9999)] + $genre,
            'series' => ['creator' => $text('Creador'), 'seasons' => $number('Temporadas totales', 1, 65535)] + $genre,
            default => [],
        };

        if (! $progress) {
            $fields += match ($key) {
                'anime', 'games', 'series' => ['progress_current' => $number(self::progressLabels($key)[0], 0)],
                'manga', 'books' => ['progress_target' => $number(self::progressLabels($key)[1])],
                default => [],
            };
        }

        return $fields;
    }
}
