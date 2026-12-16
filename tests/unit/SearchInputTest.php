<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

// Ahmed: US-02 AC1, the search filters are checked before any query runs
final class SearchInputTest extends TestCase {
    private EventService $events;

    protected function setUp(): void {
        $this->events = new EventService();
    }

    public function testEmptyDateMeansNoFilter(): void {
        $this->assertNull(callPrivate($this->events, 'dateOrNull', ['from' => '  '], 'from'));
        $this->assertNull(callPrivate($this->events, 'dateOrNull', [], 'to'));
    }

    public function testRealDateIsKept(): void {
        $query = ['from' => '2026-12-20'];
        $this->assertSame('2026-12-20', callPrivate($this->events, 'dateOrNull', $query, 'from'));
    }

    public function testImpossibleDateGets422(): void {
        foreach (['2026-02-30', '20-12-2026', 'tomorrow'] as $bad) {
            $call = fn() => callPrivate($this->events, 'dateOrNull', ['to' => $bad], 'to');
            $this->assertSame(422, statusOf($call), "for $bad");
        }
    }

    public function testCategoryMustBeOneOfTheList(): void {
        $this->assertSame(
            'Sports',
            callPrivate($this->events, 'category', ['category' => 'Sports']),
        );
        $this->assertNull(callPrivate($this->events, 'category', ['category' => '']));
        foreach (['Parties', 'sports'] as $bad) {
            $call = fn() => callPrivate($this->events, 'category', ['category' => $bad]);
            $this->assertSame(422, statusOf($call), "for $bad");
        }
    }

    public function testKeywordIsTrimmedAndCutTo100(): void {
        $this->assertSame('robot', callPrivate($this->events, 'keyword', ['q' => '  robot  ']));
        $this->assertNull(callPrivate($this->events, 'keyword', ['q' => '   ']));
        $long = callPrivate($this->events, 'keyword', ['q' => str_repeat('é', 150)]);
        $this->assertSame(100, mb_strlen($long)); // counts letters, so Kurdish and Arabic are safe
    }
}