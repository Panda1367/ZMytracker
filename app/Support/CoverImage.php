<?php

namespace App\Support;

use App\Models\Entry;
use App\Models\Tracker;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class CoverImage
{
    public const RULES = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'];

    /**
     * @template T of Model
     *
     * @param  T  $record
     * @param  Closure(T): array  $attributes
     * @return T
     */
    public static function save(Model $record, Closure $attributes): Model
    {
        $uploaded = null;

        try {
            [$saved, $previous] = $record->getConnection()->transaction(function () use ($record, $attributes, &$uploaded) {
                $locked = $record->exists ? $record->newQuery()->lockForUpdate()->findOrFail($record->getKey()) : $record;
                $previous = $locked->cover_path;
                $data = $attributes($locked);
                $image = $data['cover'] ?? null;
                unset($data['cover']);

                if ($image !== null) {
                    $path = $image->store('covers', 'local');
                    if ($path === false) {
                        throw ValidationException::withMessages(['cover' => 'No se pudo guardar la portada.']);
                    }

                    $data['cover_path'] = $uploaded = $path;
                }

                $locked->fill($data)->save();

                return [$locked, $previous];
            });
        } catch (Throwable $error) {
            if ($uploaded !== null) {
                Storage::disk('local')->delete($uploaded);
            }

            throw $error;
        }

        if ($uploaded !== null && $previous !== $uploaded) {
            self::delete($previous);
        }

        return $saved;
    }

    public static function remove(Model $record, ?Closure $relatedCovers = null): void
    {
        $paths = $record->getConnection()->transaction(function () use ($record, $relatedCovers) {
            $locked = $record->newQuery()->lockForUpdate()->findOrFail($record->getKey());
            $paths = [$locked->cover_path, ...($relatedCovers ? $relatedCovers($locked) : [])];
            $locked->delete();

            return $paths;
        });

        foreach ($paths as $path) {
            self::delete($path);
        }
    }

    private static function delete(?string $path): void
    {
        // Trackers split from a mixed collection can still share their original image.
        if ($path !== null && ! Tracker::where('cover_path', $path)->exists() && ! Entry::where('cover_path', $path)->exists()) {
            Storage::disk('local')->delete($path);
        }
    }

    public static function response(string $filename): StreamedResponse
    {
        $disk = Storage::disk('local');
        $path = 'covers/'.$filename;
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, $filename, ['X-Content-Type-Options' => 'nosniff']);
    }
}
