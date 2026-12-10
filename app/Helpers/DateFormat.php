<?php
declare(strict_types=1);

namespace App\Helpers;

/** Affichage des dates à la française (la base stocke AAAA-MM-JJ). */
final class DateFormat
{
    /** 2026-09-07  ->  07/09/2026   (— si vide) */
    public static function fr(?string $date): string
    {
        if ($date === null || $date === '') {
            return '—';
        }
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', substr($date, 0, 10));
        return $d ? $d->format('d/m/Y') : '—';
    }

    /** 2026-09-07 14:30:00  ->  07/09/2026 à 14:30 */
    public static function frDateTime(?string $dateTime): string
    {
        if ($dateTime === null || $dateTime === '') {
            return '—';
        }
        $d = \DateTimeImmutable::createFromFormat('Y-m-d H:i:s', substr($dateTime, 0, 19));
        return $d ? $d->format('d/m/Y \à H:i') : '—';
    }
}