<?php
declare(strict_types=1);
final class HttpException extends Exception {
    public function __construct(public int $status, string $message, public array $extra = []) {
        parent::__construct($message);
    }
}
