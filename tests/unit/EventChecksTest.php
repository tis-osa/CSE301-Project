<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

// Ibrahim: US-06 AC2 (the event form's checks) and T7 (places and the waitlist)
final class EventChecksTest extends TestCase {
    private EventService $events;

    protected function setUp(): void {
        $this->events = new EventService();
    }

    private static function nextYear(): string {
        return date('Y-m-d', strtotime('+1 year')); // always in the future, whenever this runs
    }

    private function timesStatus(string $date, string $start, string $end): ?int {
        $event = ['date' => $date, 'startTime' => $start, 'endTime' => $end];
        return statusOf(fn() => callPrivate($this->events, 'checkDateAndTimes', $event));
    }

    public function testMissingFieldsAreNamedTogether(): void {
        $form = [
            'title' => '   ',
            'date' => self::nextYear(),
            'startTime' => '10:00',
            'endTime' => '12:00',
            'description' => 'Talks and food',
        ];
        try {
            callPrivate($this->events, 'requiredFields', $form);
            $this->fail('A form without a title and venue was accepted');
        } catch (HttpException $e) {
            $this->assertSame(422, $e->status);
            $this->assertSame('Please fill in: title, venue', $e->getMessage());
            $this->assertSame(['missing' => ['title', 'venueId']], $e->extra);
        }
    }

    public function testPastDateGets422(): void {
        $this->assertSame(422, $this->timesStatus('2000-01-01', '10:00', '12:00'));
        $this->assertNull($this->timesStatus(self::nextYear(), '10:00', '12:00'));
    }

    public function testEndMustBeAfterStartAndTimesMustBeReal(): void {
        $this->assertSame(422, $this->timesStatus(self::nextYear(), '10:00', '09:00'));
        $this->assertSame(422, $this->timesStatus(self::nextYear(), '10:00', '10:00'));
        $this->assertSame(422, $this->timesStatus(self::nextYear(), '25:00', '26:00'));
        $this->assertSame(422, $this->timesStatus(self::nextYear(), '9am', '11:00'));
    }

    public function testPlacesAreAWholeNumberOrEmpty(): void {
        $this->assertNull(callPrivate($this->events, 'capacity', ['capacity' => '']));
        $this->assertNull(callPrivate($this->events, 'capacity', []));
        $this->assertSame(50, callPrivate($this->events, 'capacity', ['capacity' => '50']));
        foreach (['0', 'abc', '-3', '2.5'] as $bad) {
            $call = fn() => callPrivate($this->events, 'capacity', ['capacity' => $bad]);
            $this->assertSame(422, statusOf($call), "for $bad");
        }
    }

    public function testIsFullOnlyWhenEveryPlaceIsTaken(): void {
        $this->assertFalse(WaitlistService::isFull(['capacity' => null, 'confirmed' => 500]));
        $this->assertTrue(WaitlistService::isFull(['capacity' => '50', 'confirmed' => '50']));
        $this->assertFalse(WaitlistService::isFull(['capacity' => '50', 'confirmed' => '49']));
    }
}