<?php

namespace App\Support;

class EntryStatus
{
    public const LABELS = [
        'pending' => 'Pendiente', 'in_progress' => 'En progreso', 'paused' => 'Pausado',
        'completed' => 'Completado', 'abandoned' => 'Abandonado',
    ];

    public static function normalize(?string $status): string
    {
        return match (mb_strtolower(trim($status ?? ''))) {
            'in_progress', 'en progreso' => 'in_progress',
            'paused', 'pausado', 'pausada' => 'paused',
            'completed', 'finalizado', 'finalizada', 'completado', 'completada' => 'completed',
            'abandoned', 'abandonado', 'abandonada' => 'abandoned',
            default => 'pending',
        };
    }
}
