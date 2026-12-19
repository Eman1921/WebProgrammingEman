<?php

use Firebase\JWT\JWT;

class AuthService
{
    public function register(array $data): array
    {
        $data['role'] = 'customer';
        $user = (new UserService())->add($data);
        return $this->session($user, 'REGISTER');
    }

    public function login(array $data): array
    {
        try {
            Validator::required($data, ['email', 'password']);
            Validator::string($data, 'email', 1, 150);
            Validator::string($data, 'password', 1, 72);
            $user = (new UserDao())->get_by_email(strtolower(trim($data['email'])));
            if (!$user || !password_verify($data['password'], $user['password_hash'])) {
                throw new UnauthorizedException('Invalid email or password.');
            }
        } catch (HttpException $error) {
            Logger::error('LOGIN FAILED');
            throw $error;
        }
        unset($user['password_hash']);
        return $this->session($user, 'LOGIN');
    }

    private function session(array $user, string $event): array
    {
        $token = JWT::encode([
            'user' => ['id' => $user['id'], 'role' => $user['role'], 'email' => $user['email']],
            'iat' => time(),
            'exp' => time() + Config::JWT_EXPIRATION()
        ], Config::JWT_SECRET(), 'HS256');
        Logger::info("{$event} user={$user['id']} role={$user['role']}");
        return ['user' => $user, 'token' => $token];
    }
}
