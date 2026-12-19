<?php

class ErrorMiddleware
{
    public function handle(Throwable $error): void
    {
        if ($error instanceof HttpException) {
            $status = $error->get_status();
            $message = $error->getMessage();
            if (in_array($status, [401, 403, 503], true)) {
                Logger::error(Logger::request($status) . ' ' . $message);
            }
        } else {
            $status = 500;
            $message = 'Something went wrong on the server. Please try again later.';
            Logger::error(Logger::request(500) . ' ' . get_class($error) . ' ' . $error->getCode()
                . ' in ' . basename($error->getFile()) . ':' . $error->getLine());
        }

        Flight::response()->clearBody()->status($status)->header('Content-Type', 'application/json')
            ->write(json_encode(['status' => $status, 'error' => $message]))->send();
    }

    public function not_found(): void
    {
        $this->handle(new NotFoundException('Endpoint not found.'));
    }
}
