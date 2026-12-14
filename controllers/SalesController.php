<?php
require_once __DIR__ . '/../helpers/Response.php';
require_once __DIR__ . '/../helpers/Validator.php';
require_once __DIR__ . '/../models/SalesModel.php';

class SalesController {
    private SalesModel $salesModel;

    public function __construct() {
        $this->salesModel = new SalesModel();
    }

    public function handle(string $subResource, string $method, ?string $id, array $params = [], array $body = []) {
        try {
            switch ($subResource) {
                case 'orders':
                case 'sales-orders':
                case 'sales_orders':
                    return $this->handleOrders($method, $id, $params, $body);

                case 'challans':
                case 'delivery-challans':
                case 'delivery_challans':
                    return $this->handleChallans($method, $id, $body);

                default:
                    return Response::notFound("Sales subresource '{$subResource}' not found.");
            }
        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }

    private function handleOrders(string $method, ?string $id, array $params, array $body) {
        if ($method === 'GET') {
            if ($id) {
                $order = $this->salesModel->getOrderById($id);
                return $order ? Response::success($order) : Response::notFound("Order not found.");
            }
            return Response::success($this->salesModel->getSalesOrders($params['status'] ?? null));
        }
        if ($method === 'POST') {
            return Response::success($this->salesModel->createOrder($body), "Sales order created.", 201);
        }
        if (($method === 'PUT' || $method === 'PATCH') && $id) {
            $status = $body['status'] ?? null;
            if ($status) {
                return Response::success($this->salesModel->updateOrderStatus($id, $status), "Order status updated.");
            }
            return Response::error("Status field required", 400);
        }
        if ($method === 'DELETE' && $id) {
            $this->salesModel->deleteOrder($id);
            return Response::success(['id' => $id], "Sales order deleted.");
        }
        return Response::error("Method not allowed", 405);
    }

    private function handleChallans(string $method, ?string $id, array $body) {
        if ($method === 'GET') {
            if ($id) {
                $challan = $this->salesModel->getChallanById($id);
                return $challan ? Response::success($challan) : Response::notFound("Challan not found.");
            }
            return Response::success($this->salesModel->getDeliveryChallans());
        }
        if ($method === 'POST') {
            return Response::success($this->salesModel->createDeliveryChallan($body), "Delivery challan created.", 201);
        }
        if ($method === 'DELETE' && $id) {
            $this->salesModel->deleteDeliveryChallan($id);
            return Response::success(['id' => $id], "Delivery challan deleted.");
        }
        return Response::error("Method not allowed", 405);
    }
}
