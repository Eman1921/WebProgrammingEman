<?php

Flight::route('GET /reviews', function () {
    Flight::json(Flight::review_service()->get_all());
})->addMiddleware(new AuthMiddleware(true));

Flight::route('GET /reviews/@id:[0-9]+', function ($id) {
    Flight::json(Flight::review_service()->get_by_id((int) $id));
})->addMiddleware(new AuthMiddleware(true));

Flight::route('POST /reviews', function () {
    $data = Flight::request()->data->getData();
    Flight::json(Flight::review_service()->add($data, Flight::get('user')), 201);
})->addMiddleware(new AuthMiddleware());

Flight::route('PUT /reviews/@id:[0-9]+', function ($id) {
    $data = Flight::request()->data->getData();
    Flight::json(Flight::review_service()->update($data, (int) $id, Flight::get('user')));
})->addMiddleware(new AuthMiddleware());

Flight::route('DELETE /reviews/@id:[0-9]+', function ($id) {
    Flight::review_service()->remove((int) $id, Flight::get('user'));
    Flight::json(['message' => 'Review deleted.']);
})->addMiddleware(new AuthMiddleware());
