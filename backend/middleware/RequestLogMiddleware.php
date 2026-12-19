<?php

class RequestLogMiddleware
{
    public function before(): void
    {
        $start = microtime(true);
        register_shutdown_function(function () use ($start) {
            $duration = round((microtime(true) - $start) * 1000);
            Logger::info(Logger::request(http_response_code()) . " {$duration}ms");
        });
    }
}
