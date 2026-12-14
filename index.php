<?php
/**
 * Master REST API Router
 * Ice Cream BMS - Mountain Enterprises
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/helpers/Response.php';

// Handle CORS & Preflight OPTIONS requests
handleCors();

// Return JSON instead of blank 500 HTML on uncaught exceptions
set_exception_handler(function (Throwable $e) {
    error_log("Unhandled exception: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
    Response::error($e->getMessage(), 500);
});

// Controllers
require_once __DIR__ . '/controllers/CustomerController.php';
require_once __DIR__ . '/controllers/VendorController.php';
require_once __DIR__ . '/controllers/MasterController.php';
require_once __DIR__ . '/controllers/PurchasingController.php';
require_once __DIR__ . '/controllers/InventoryController.php';
require_once __DIR__ . '/controllers/ProductionController.php';
require_once __DIR__ . '/controllers/SalesController.php';
require_once __DIR__ . '/controllers/InvoiceController.php';
require_once __DIR__ . '/controllers/PaymentController.php';
require_once __DIR__ . '/controllers/JobWorkController.php';
require_once __DIR__ . '/controllers/SettingsController.php';
require_once __DIR__ . '/controllers/NotificationController.php';
require_once __DIR__ . '/controllers/DashboardController.php';
require_once __DIR__ . '/controllers/AuthController.php';

$method = getRequestMethod();
$body = getJsonInput();
$params = $_GET;

// Parse Path
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
// Normalize uri: remove script path or subdirectories (e.g. /icecream/backend)
$uri = preg_replace('#^.*?/api(?:/|$)#', '', $uri);
$uri = trim($uri, '/');
$segments = $uri ? explode('/', $uri) : [];

if (empty($segments) || $segments[0] === '' || $segments[0] === 'index.php') {
    Response::success([
        'system' => 'Mountain Enterprises (Chillmount) Ice Cream BMS API',
        'version' => '1.0.0',
        'status' => 'ONLINE',
        'timestamp' => date('c'),
    ], "API is running smoothly.");
    exit;
}

$resource = strtolower($segments[0]);
$subResourceOrId = $segments[1] ?? null;
$actionOrSubId = $segments[2] ?? null;

switch ($resource) {
    case 'auth':
        $action = $subResourceOrId ?? 'me';
        $controller = new AuthController();
        $controller->handle($action, $method, $body);
        break;

    case 'customers':
        $controller = new CustomerController();
        $controller->handle($method, $subResourceOrId, $params, $body);
        break;

    case 'vendors':
    case 'suppliers':
        $controller = new VendorController();
        $controller->handle($method, $subResourceOrId, $params, $body);
        break;

    case 'products':
    case 'finished-products':
    case 'raw-materials':
    case 'flavors':
    case 'flavor-ingredients':
    case 'uom':
    case 'units-of-measurement':
    case 'locations':
    case 'stock-locations':
    case 'recipes':
    case 'categories':
    case 'payment-terms':
        $controller = new MasterController();
        $controller->handle($resource, $method, $subResourceOrId, $params, $body);
        break;

    case 'purchases':
    case 'purchasing':
        $sub = $subResourceOrId ?? 'orders';
        $controller = new PurchasingController();
        $controller->handle($sub, $method, $actionOrSubId, $params, $body);
        break;

    case 'inventory':
    case 'stock':
        $sub = $subResourceOrId ?? 'transactions';
        $controller = new InventoryController();
        $controller->handle($sub, $method, $actionOrSubId, $params, $body);
        break;

    case 'production':
    case 'batches':
        $controller = new ProductionController();
        $controller->handle($method, $subResourceOrId, $params, $body);
        break;

    case 'sales':
        $sub = $subResourceOrId ?? 'orders';
        $controller = new SalesController();
        $controller->handle($sub, $method, $actionOrSubId, $params, $body);
        break;

    case 'invoices':
        $controller = new InvoiceController();
        $controller->handle($method, $subResourceOrId, $params, $body);
        break;

    case 'payments':
        $controller = new PaymentController();
        $controller->handle($method, $subResourceOrId, $params, $body);
        break;

    case 'job-works':
    case 'job_works':
        $controller = new JobWorkController();
        $controller->handle($method, $subResourceOrId, $params, $body);
        break;

    case 'settings':
        $sub = $subResourceOrId ?? 'company';
        $controller = new SettingsController();
        $controller->handle($sub, $method, $actionOrSubId, $params, $body);
        break;

    case 'notifications':
        $controller = new NotificationController();
        $controller->handle($method, $subResourceOrId, $params, $body);
        break;

    case 'dashboard':
        $controller = new DashboardController();
        $controller->handle($method);
        break;

    case 'reports':
        // Comprehensive Report Aggregator
        $reportType = $subResourceOrId ?? 'overview';
        if ($reportType === 'invoices') {
            $controller = new InvoiceController();
            $controller->handle('GET', null, $params, []);
        } elseif ($reportType === 'customers') {
            $controller = new CustomerController();
            $controller->handle('GET', null, $params, []);
        } elseif ($reportType === 'inventory' || $reportType === 'stock') {
            $inv = new InventoryModel();
            Response::success([
                'lowStock' => $inv->getLowStockAlerts(),
                'valuation' => $inv->getInventoryValuation(),
            ]);
        } elseif ($reportType === 'production') {
            $prod = new ProductionModel();
            Response::success($prod->getBatches());
        } elseif ($reportType === 'payments') {
            $pay = new PaymentModel();
            Response::success($pay->getPayments());
        } else {
            $dash = new DashboardModel();
            Response::success($dash->getSummary());
        }
        break;

    default:
        Response::notFound("Resource '/{$resource}' not found.");
        break;
}
