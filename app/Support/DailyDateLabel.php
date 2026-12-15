<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Carbon;

/** Human label of a daily puzzle date ("mardi 9 décembre 2026"): presentation only, so it lives in the UI layer. */
final class DailyDateLabel
{
    public static function for(string $date): string
    {
        return Carbon::parse($date)->locale('fr')->translatedFormat('l j F Y');
    }
}
