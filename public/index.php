<?php

/*
|--------------------------------------------------------------------------
| SecureCart Front Controller
|--------------------------------------------------------------------------
| All website requests enter through this file.
*/

// 1. Initialize application security and configuration.
require_once dirname(__DIR__) . '/config/bootstrap.php';

// 2. Load application services.
require_once dirname(__DIR__) . '/app/Services/Database.php';
require_once dirname(__DIR__) . '/app/Services/Security.php';
require_once dirname(__DIR__) . '/app/Services/Password.php';
require_once dirname(__DIR__) . '/app/Services/Csrf.php';
require_once dirname(__DIR__) . '/app/Services/RateLimiter.php';
require_once dirname(__DIR__) . '/app/Services/ActivityLogger.php';
require_once dirname(__DIR__) . '/app/Services/ProductImage.php';
require_once dirname(__DIR__) . '/app/Services/Auth.php';

// 3. Load models.
require_once dirname(__DIR__) . '/app/Models/Product.php';
require_once dirname(__DIR__) . '/app/Models/Cart.php';
require_once dirname(__DIR__) . '/app/Models/Order.php';

// 4. Load controllers and middleware.
require_once dirname(__DIR__) . '/app/Controllers/AuthController.php';
require_once dirname(__DIR__) . '/app/Middleware/AuthMiddleware.php';
require_once dirname(__DIR__) . '/app/Controllers/ProductController.php';
require_once dirname(__DIR__) . '/app/Controllers/CartController.php';
require_once dirname(__DIR__) . '/app/Controllers/CheckoutController.php';
require_once dirname(__DIR__) . '/app/Controllers/OrderController.php';
require_once dirname(__DIR__) . '/app/Controllers/AdminOrderController.php';

// 5. Load application configuration.
$appConfig = require dirname(__DIR__) . '/config/app.php';

// 6. Determine the requested URL.
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$requestPath = parse_url($requestUri, PHP_URL_PATH);

if (!is_string($requestPath)) {
    http_response_code(400);
    exit('Invalid request.');
}

// 7. Determine the application base path.
$basePath = parse_url($appConfig['base_url'], PHP_URL_PATH);

if (!is_string($basePath)) {
    http_response_code(500);
    exit('Application configuration error.');
}

$basePath = rtrim($basePath, '/');

// 8. Ensure requests belong to SecureCart.
if (
    $requestPath !== $basePath &&
    strpos($requestPath, $basePath . '/') !== 0
) {
    http_response_code(404);
    exit('Page not found.');
}

// 9. Remove the application base path.
$route = substr($requestPath, strlen($basePath));

if ($route === '') {
    $route = '/';
}

// 10. Normalize trailing slashes.
if ($route !== '/') {
    $route = rtrim($route, '/');
}

// 11. Determine the HTTP method.
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

// 12. Define permitted routes.
$routes = [
    'GET' => [
        '/' => 'home',
        '/checkout' => 'checkout_index',
        '/order-success' => 'order_success',
        '/orders' => 'customer_orders',
        '/register' => 'register_page',
        '/login' => 'login_page',
        '/dashboard' => 'customer_dashboard',
        '/shop' => 'shop',
        '/cart' => 'cart_index',
        '/admin/dashboard' => 'admin_dashboard',
        '/admin/orders' => 'admin_orders',
        '/admin/products' => 'admin_products',
        '/admin/products/edit' => 'admin_products_edit',
        '/product-image' => 'product_image',
    ],

    'POST' => [
        '/checkout' => 'checkout_store',
        '/register' => 'register_action',
        '/login' => 'login_action',
        '/logout' => 'logout_action',
        '/cart/add' => 'cart_add',
        '/cart/update' => 'cart_update',
        '/cart/remove' => 'cart_remove',
        '/admin/products' => 'admin_products_store',
        '/admin/orders/update' => 'admin_orders_update',
        '/admin/orders/payment-update' => 'admin_orders_payment_update',
        '/admin/products/update' => 'admin_products_update',
        '/admin/products/status' => 'admin_products_status',
        '/admin/products/image-delete' => 'admin_products_image_delete',
    ],
];

// 13. Reject undefined routes.
if (!isset($routes[$method][$route])) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Page not found.');
}

// 14. Dispatch the selected route.
$handler = $routes[$method][$route];

switch ($handler) {

    case 'home':
        header(
            'Location: ' . rtrim($appConfig['base_url'], '/') . '/login',
            true,
            302
        );
        exit;

    case 'register_page':
        AuthMiddleware::requireGuest();

        require dirname(__DIR__) . '/app/Views/auth/register.php';
        break;

    case 'login_page':
        AuthMiddleware::requireGuest();

        require dirname(__DIR__) . '/app/Views/auth/login.php';
        break;

    case 'register_action':
        AuthMiddleware::requireGuest();

        AuthController::register();
        break;

    case 'login_action':
        AuthMiddleware::requireGuest();

        AuthController::login();
        break;

    case 'customer_dashboard':
        $currentUser = AuthMiddleware::requireRole('customer');

        require dirname(__DIR__) . '/app/Views/customer/dashboard.php';
        break;

    case 'shop':
        ProductController::shop();
        break;

    case 'cart_index':
        CartController::index();
        break;

    case 'cart_add':
        CartController::add();
        break;

    case 'cart_update':
        CartController::update();
        break;

    case 'cart_remove':
        CartController::remove();
        break;

    case 'checkout_index':
        CheckoutController::index();
        break;

    case 'order_success':
        CheckoutController::success();
        break;

    case 'customer_orders':
        OrderController::index();
        break;

    case 'checkout_store':
        CheckoutController::store();
        break;

    case 'admin_dashboard':
        $currentUser = AuthMiddleware::requireRole('admin');

        require dirname(__DIR__) . '/app/Views/admin/dashboard.php';
        break;

    case 'admin_orders':
        AdminOrderController::index();
        break;

    case 'admin_orders_update':
        AdminOrderController::update();
        break;

    case 'admin_orders_payment_update':
        AdminOrderController::updatePayment();
        break;
    case 'admin_products':
        ProductController::index();
        break;

    case 'admin_products_edit':
        ProductController::edit();
        break;

    case 'product_image':
        ProductController::image();
        break;

    case 'admin_products_store':
        ProductController::store();
        break;

    case 'admin_products_update':
        ProductController::update();
        break;

    case 'admin_products_status':
        ProductController::setStatus();
        break;

    case 'admin_products_image_delete':
        ProductController::deleteImage();
        break;

    case 'logout_action':
        AuthMiddleware::requireLogin();

        AuthController::logout();
        break;

    default:
        http_response_code(404);
        exit('Page not found.');
}
