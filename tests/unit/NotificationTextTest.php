<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// Alan, on Ahmed's NotificationService (US-05): the date, time and venue line in every notification
final class NotificationTextTest extends TestCase {
    public static function events(): array {
        return [
            'normal event' => [
                '2026-12-21',
                '12:00',
                '16:00',
                'Main Hall',
                'Mon 21 Dec 2026, 12:00-16:00, Main Hall',
            ],
            'single-digit day' => [
                '2027-01-05',
                '09:00',
                '10:30',
                'Lecture Hall A',
                'Tue 5 Jan 2027, 09:00-10:30, Lecture Hall A',
            ],
            'leap day' => [
                '2028-02-29',
                '18:00',
                '21:00',
                'Student Cafe',
                'Tue 29 Feb 2028, 18:00-21:00, Student Cafe',
            ],
        ];
    }

    #[DataProvider('events')]
    public function testWhenLineShowsDayTimesAndVenue(
        string $date,
        string $start,
        string $end,
        string $venue,
        string $expected,
    ): void {
        $event = ['date' => $date, 'startTime' => $start, 'endTime' => $end, 'venueName' => $venue];
        $line = (new ReflectionMethod(NotificationService::class, 'when'))->invoke(null, $event);
        $this->assertSame($expected, $line);
    }
}