<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// Ibrahim, on Alan's ApprovalService (US-03 AC2): an admin cannot reject an event without a reason
final class ApprovalRejectTest extends TestCase {
    public static function blankReasons(): array {
        return [
            'no comment field' => [[]],
            'empty comment' => [['comment' => '']],
            'only spaces' => [['comment' => '    ']],
            'only a new line' => [['comment' => "\n"]],
        ];
    }

    #[DataProvider('blankReasons')]
    public function testRejectWithoutAReasonIsRefused(array $body): void {
        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Please give a reason for rejecting');
        // The reason is checked before the database is used, so any event ID works here
        (new ApprovalService())->reject(1, $body);
    }
}