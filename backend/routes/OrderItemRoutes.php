<?php

Flight::route('GET /order-items', function () {
    Flight::json(Flight::order_item_service()->get_for_user(Flight::get('user')));
});

Flight::route('GET /order-items/@id:[0-9]+', function ($id) {
    Flight::json(Flight::order_item_service()->get_one_for_user((int) $id, Flight::get('user')));
});

Flight::route('POST /order-items', function () {
    $data = Flight::request()->data->getData();
    Flight::json(Flight::order_item_service()->add($data), 201);
})->addMiddleware(new RoleMiddleware(['admin']));

Flight::route('PUT /order-items/@id:[0-9]+', function ($id) {
    $data = Flight::request()->data->getData();
    Flight::json(Flight::order_item_service()->update($data, (int) $id));
})->addMiddleware(new RoleMiddleware(['admin']));

Flight::route('DELETE /order-items/@id:[0-9]+', function ($id) {
    Flight::order_item_service()->delete((int) $id);
    Flight::json(['message' => 'Order item deleted.']);
})->addMiddleware(new RoleMiddleware(['admin']));
