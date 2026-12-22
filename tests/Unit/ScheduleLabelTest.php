<?php

namespace Tests\Unit;

use App\Support\ScheduleLabel;
use PHPUnit\Framework\TestCase;

class ScheduleLabelTest extends TestCase
{
    public function test_shift_labels_and_original_status(): void
    {
        self::assertSame('-', ScheduleLabel::text(null));
        $row = (object) ['status' => 'Work'];
        self::assertSame('Work', ScheduleLabel::text($row));
        foreach (['P', 'M', 'S'] as $code) {
            $row->shift_code = $code;
            self::assertSame("Work-$code", ScheduleLabel::text($row));
            self::assertSame('Work', $row->status);
        }
        $row->status = 'Off';
        self::assertSame('Off', ScheduleLabel::text($row));
    }

    public function test_holiday_duty(): void
    {
        $row = (object) [
            'status' => 'Libur Nasional', 'duty_note' => 'Liburan Nasional',
            'duty_start' => '08:00:00', 'duty_end' => '12:00:00',
        ];
        self::assertSame('Libur Nasional | Piket: Liburan Nasional (8AM-12PM)', ScheduleLabel::text($row));
        $row->duty_end = '15:30';
        self::assertSame('Liburan Nasional (8AM-3:30PM)', ScheduleLabel::duty($row));
    }
}
