<?php

Flight::route('POST /auth/register', function () {
    $session = Flight::auth_service()->register(Flight::request()->data->getData());
    Flight::set('user', $session['user']);
    Flight::json($session, 201);
});

Flight::route('POST /auth/login', function () {
    $session = Flight::auth_service()->login(Flight::request()->data->getData());
    Flight::set('user', $session['user']);
    Flight::json($session);
});

Flight::route('GET /auth/me', function () {
    Flight::json(Flight::get('user'));
})->addMiddleware(new AuthMiddleware());
