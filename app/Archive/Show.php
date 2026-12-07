<?php

namespace App\Archive;

/** Values as people read them: dates dd/mm/yyyy, times dd/mm/yyyy hh:mm, sizes in KB / MB / GB (the data keeps ISO 8601) */
final class Show
{
    private const DATES = ['date', 'in_date', 'due_date', 'out_date', 'done_date'];

    private const TIMES = ['registered_at', 'changed_at', 'added_at', 'deleted_at', 'at', 'created_at'];

    public static function value(string $column, mixed $value): string
    {
        $value = (string) $value;
        if (in_array($column, self::DATES, true)) {
            return self::date($value);
        }
        if (in_array($column, self::TIMES, true)) {
            return self::time($value);
        }

        return $value;
    }

    public static function date(?string $value): string
    {
        return $value && preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $value, $m) ? "$m[3]/$m[2]/$m[1]" : (string) $value;
    }

    /** A time in the office's time zone, whatever offset it was written with (ΘΗΣΕΑΣ writes +02:00 / +03:00) */
    public static function time(?string $value): string
    {
        if (! $value || ! preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}/', $value)) {
            return (string) $value;
        }
        try {
            return \Carbon\CarbonImmutable::parse($value)->setTimezone(config('app.timezone'))->format('d/m/Y H:i');
        } catch (\Throwable) {
            return (string) $value;
        }
    }

    public static function month(string $month): string
    {
        return $month === 'undated' ? 'χωρίς ημερομηνία' : substr($month, 5, 2).'/'.substr($month, 0, 4);
    }

    public static function size(int $bytes): string
    {
        return match (true) {
            $bytes >= 1073741824 => number_format($bytes / 1073741824, 1, ',', '.').' GB',
            $bytes >= 1048576 => number_format($bytes / 1048576, 1, ',', '.').' MB',
            default => number_format(max(1, (int) round($bytes / 1024)), 0, ',', '.').' KB',
        };
    }

    public static function count(int $n): string
    {
        return number_format($n, 0, ',', '.');
    }
}
