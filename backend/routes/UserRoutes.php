<?php

Flight::route('GET /users', function () {
    Flight::json(Flight::user_service()->get_all());
})->addMiddleware(new RoleMiddleware(['admin']));

Flight::route('GET /users/@id:[0-9]+', function ($id) {
    Flight::json(Flight::user_service()->get_by_id((int) $id));
})->addMiddleware(new RoleMiddleware(['admin']));

Flight::route('POST /users', function () {
    $data = Flight::request()->data->getData();
    Flight::json(Flight::user_service()->add($data), 201);
})->addMiddleware(new RoleMiddleware(['admin']));

Flight::route('PUT /users/@id:[0-9]+', function ($id) {
    $data = Flight::request()->data->getData();
    Flight::user_service()->check_admin_access((int) $id, Flight::get('user'), $data);
    Flight::json(Flight::user_service()->update($data, (int) $id));
})->addMiddleware(new RoleMiddleware(['admin']));

Flight::route('DELETE /users/@id:[0-9]+', function ($id) {
    Flight::user_service()->check_admin_access((int) $id, Flight::get('user'));
    Flight::user_service()->delete((int) $id);
    Flight::json(['message' => 'User deleted.']);
})->addMiddleware(new RoleMiddleware(['admin']));
