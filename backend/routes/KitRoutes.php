<?php

Flight::route('GET /kits', function () {
    Flight::json(Flight::kit_service()->get_all());
})->addMiddleware(new AuthMiddleware(true));

Flight::route('GET /kits/@id:[0-9]+', function ($id) {
    Flight::json(Flight::kit_service()->get_by_id((int) $id));
})->addMiddleware(new AuthMiddleware(true));

Flight::route('POST /kits', function () {
    $data = Flight::request()->data->getData();
    Flight::json(Flight::kit_service()->add($data), 201);
})->addMiddleware(new AuthMiddleware())->addMiddleware(new RoleMiddleware(['admin']));

Flight::route('PUT /kits/@id:[0-9]+', function ($id) {
    $data = Flight::request()->data->getData();
    Flight::json(Flight::kit_service()->update($data, (int) $id));
})->addMiddleware(new AuthMiddleware())->addMiddleware(new RoleMiddleware(['admin']));

Flight::route('DELETE /kits/@id:[0-9]+', function ($id) {
    Flight::kit_service()->delete((int) $id);
    Flight::json(['message' => 'Kit deleted.']);
})->addMiddleware(new AuthMiddleware())->addMiddleware(new RoleMiddleware(['admin']));
