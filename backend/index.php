<?php

ini_set('display_errors', '0');
require __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/services/HttpException.php';
require_once __DIR__ . '/services/Validator.php';
require_once __DIR__ . '/services/BaseService.php';
require_once __DIR__ . '/services/UserService.php';
require_once __DIR__ . '/services/CategoryService.php';
require_once __DIR__ . '/services/KitService.php';
require_once __DIR__ . '/services/OrderService.php';
require_once __DIR__ . '/services/OrderItemService.php';
require_once __DIR__ . '/services/ReviewService.php';
require_once __DIR__ . '/services/WeatherService.php';

Flight::register('user_service', 'UserService');
Flight::register('category_service', 'CategoryService');
Flight::register('kit_service', 'KitService');
Flight::register('order_service', 'OrderService');
Flight::register('order_item_service', 'OrderItemService');
Flight::register('review_service', 'ReviewService');
Flight::register('weather_service', 'WeatherService');


require_once __DIR__ . '/utils/Logger.php';
require_once __DIR__ . '/middleware/RequestLogMiddleware.php';
require_once __DIR__ . '/middleware/ErrorMiddleware.php';
require_once __DIR__ . '/middleware/AuthMiddleware.php';
require_once __DIR__ . '/middleware/RoleMiddleware.php';
require_once __DIR__ . '/services/AuthService.php';

Flight::register('auth_service', 'AuthService');
Flight::before('start', function () {
    (new RequestLogMiddleware())->before();
});
$errorHandler = new ErrorMiddleware();
Flight::map('error', [$errorHandler, 'handle']);
Flight::map('notFound', [$errorHandler, 'not_found']);

Flight::route('GET /', function () {
    Flight::json(['app' => 'GrbZem API', 'message' => 'The backend is running.']);
})->addMiddleware(new AuthMiddleware(true));

require_once __DIR__ . '/routes/AuthRoutes.php';
require_once __DIR__ . '/routes/CategoryRoutes.php';
require_once __DIR__ . '/routes/KitRoutes.php';
require_once __DIR__ . '/routes/WeatherRoutes.php';
require_once __DIR__ . '/routes/ReviewRoutes.php';

Flight::group('', function () {
    require_once __DIR__ . '/routes/UserRoutes.php';
    require_once __DIR__ . '/routes/OrderRoutes.php';
    require_once __DIR__ . '/routes/OrderItemRoutes.php';
}, [new AuthMiddleware()]);

Flight::start();
