<?php

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\ExpiredException;

class AuthMiddleware
{
    public function __construct(private bool $optional = false)
    {
    }

    public function before($params): void
    {
        $header = Flight::request()->getHeader('Authorization') ?: ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
        if ($header === '' && $this->optional) {
            return;
        }
        if (!preg_match('/^Bearer\s+(\S+)$/i', $header, $matches)) {
            throw new UnauthorizedException('Missing authentication token.');
        }
        $key = new Key(Config::JWT_SECRET(), 'HS256');
        try {
            $decoded = JWT::decode($matches[1], $key);
        } catch (ExpiredException $error) {
            throw new UnauthorizedException('Your session has expired. Please log in again.');
        } catch (Exception $error) {
            throw new UnauthorizedException('Invalid authentication token.');
        }

        if (!isset($decoded->user->id, $decoded->user->role, $decoded->exp)) {
            throw new UnauthorizedException('Invalid authentication token.');
        }
        try {
            $user = Flight::user_service()->get_by_id((int) $decoded->user->id);
        } catch (NotFoundException $error) {
            throw new UnauthorizedException('This account is no longer available.');
        }
        if ($user['role'] !== $decoded->user->role) {
            throw new UnauthorizedException('Your role has changed. Please log in again.');
        }
        Flight::set('user', $user);
    }
}
