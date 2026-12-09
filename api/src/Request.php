<?php
declare(strict_types=1);

/** Helpers for reading the incoming HTTP request. */
final class Request {
    /** Decoded JSON body, or an empty array when there is none. */
    public static function body(): array {
        $raw = file_get_contents('php://input');
        if ($raw === '' || $raw === false) {
            return [];
        }
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            throw new HttpException(400, 'Invalid JSON');
        }
        return $data;
    }

    /** The part of the URL after /api, without a trailing slash. */
    public static function path(): string {
        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $pos = strpos($path, '/api/');
        $path = $pos === false ? $path : substr($path, $pos + 4);
        return rtrim($path, '/') ?: '/';
    }

    /**
     * CSRF defence: state-changing calls need a custom header, which other websites cannot send.
     */
    public static function requireCustomHeader(): void {
        $isChange = $_SERVER['REQUEST_METHOD'] !== 'GET';
        if ($isChange && ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'jeffquant') {
            throw new HttpException(403, 'Missing request header');
        }
    }
}
