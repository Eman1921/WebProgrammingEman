<?php

Flight::route('GET /orders', function () {
    Flight::json(Flight::order_service()->get_for_user(Flight::get('user')));
});

Flight::route('GET /orders/@id:[0-9]+', function ($id) {
    Flight::json(Flight::order_service()->get_one_for_user((int) $id, Flight::get('user')));
});

Flight::route('POST /checkout', function () {
    Flight::json(Flight::order_service()->checkout(Flight::request()->data->getData(), Flight::get('user')), 201);
});

Flight::route('POST /orders', function () {
    $data = Flight::request()->data->getData();
    Flight::json(Flight::order_service()->add($data), 201);
})->addMiddleware(new RoleMiddleware(['admin']));

Flight::route('PUT /orders/@id:[0-9]+', function ($id) {
    $data = Flight::request()->data->getData();
    Flight::json(Flight::order_service()->update($data, (int) $id));
})->addMiddleware(new RoleMiddleware(['admin']));

Flight::route('DELETE /orders/@id:[0-9]+', function ($id) {
    Flight::order_service()->delete((int) $id);
    Flight::json(['message' => 'Order deleted.']);
})->addMiddleware(new RoleMiddleware(['admin']));
