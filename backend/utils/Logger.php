<?php

class Logger
{
    public static function info(string $message): void
    {
        self::write('info', $message);
    }

    public static function error(string $message): void
    {
        self::write('error', $message);
    }

    private static function write(string $level, string $message): void
    {
        $line = '[' . date('Y-m-d H:i:s') . '] ' . strtoupper($level) . ' ' . str_replace(["\r", "\n"], ' ', $message);
        @file_put_contents(__DIR__ . '/../logs/' . $level . '.log', $line . PHP_EOL, FILE_APPEND | LOCK_EX);
    }

    public static function request(int $status): string
    {
        $request = Flight::request();
        $user = Flight::get('user');
        return sprintf('%s %s %d user=%s role=%s', $request->method, parse_url($request->url, PHP_URL_PATH),
            $status, $user['id'] ?? '-', $user['role'] ?? '-');
    }
}
