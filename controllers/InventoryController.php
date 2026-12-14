<?php
require_once __DIR__ . '/../helpers/Response.php';
require_once __DIR__ . '/../helpers/Validator.php';
require_once __DIR__ . '/../models/InventoryModel.php';

class InventoryController {
    private InventoryModel $inventoryModel;

    public function __construct() {
        $this->inventoryModel = new InventoryModel();
    }

    public function handle(string $subResource, string $method, ?string $id, array $params = [], array $body = []) {
        try {
            switch ($subResource) {
                case 'transactions':
                    if ($method === 'GET') {
                        $cat = $params['category'] ?? null;
                        $type = $params['type'] ?? null;
                        $itemId = $params['itemId'] ?? null;
                        return Response::success($this->inventoryModel->getStockTransactions($cat, $type, $itemId));
                    }
                    if ($method === 'POST') {
                        return Response::success($this->inventoryModel->recordTransaction($body), "Transaction recorded.", 201);
                    }
                    return Response::error("Method not allowed", 405);

                case 'adjustments':
                    if ($method === 'GET') {
                        return Response::success($this->inventoryModel->getStockAdjustments());
                    }
                    if ($method === 'POST') {
                        return Response::success($this->inventoryModel->createStockAdjustment($body), "Adjustment recorded.", 201);
                    }
                    return Response::error("Method not allowed", 405);

                case 'low-stock':
                case 'low_stock':
                    if ($method === 'GET') {
                        return Response::success($this->inventoryModel->getLowStockAlerts());
                    }
                    return Response::error("Method not allowed", 405);

                case 'valuation':
                    if ($method === 'GET') {
                        return Response::success($this->inventoryModel->getInventoryValuation());
                    }
                    return Response::error("Method not allowed", 405);

                default:
                    return Response::notFound("Inventory subresource '{$subResource}' not found.");
            }
        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }
}
