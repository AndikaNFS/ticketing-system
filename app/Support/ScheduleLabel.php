<?php

namespace App\Support;

final class ScheduleLabel
{
    public const SHIFTS = ['P' => 'Pagi', 'M' => 'Middle', 'S' => 'Sore'];

    public static function status(?object $row): string
    {
        $status = $row->status ?? '-';
        $code = $row->shift_code ?? '';
        return $status === 'Work' && isset(self::SHIFTS[$code]) ? "Work-$code" : $status;
    }

    private static function clock(string $time): string
    {
        [$hour, $minute] = explode(':', $time);
        return ((int) $hour % 12 ?: 12)
            . ($minute === '00' ? '' : ":$minute")
            . ((int) $hour < 12 ? 'AM' : 'PM');
    }

    public static function duty(?object $row): ?string
    {
        if (empty($row->duty_start) || empty($row->duty_end)) {
            return null;
        }
        return ($row->duty_note ?: 'Piket ')
            . ' (' . self::clock($row->duty_start) . '-' . self::clock($row->duty_end) . ')';
    }

    public static function text(?object $row): string
    {
        $duty = self::duty($row);
        return self::status($row) . ($duty ? " | $duty" : '');
    }
}
