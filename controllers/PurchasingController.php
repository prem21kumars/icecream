<?php
require_once __DIR__ . '/../helpers/Response.php';
require_once __DIR__ . '/../helpers/Validator.php';
require_once __DIR__ . '/../models/PurchasingModel.php';

class PurchasingController {
    private PurchasingModel $purchasingModel;

    public function __construct() {
        $this->purchasingModel = new PurchasingModel();
    }

    public function handle(string $subResource, string $method, ?string $id, array $params = [], array $body = []) {
        try {
            switch ($subResource) {
                case 'quotations':
                    return $this->handleQuotations($method, $id, $body);

                case 'rate-histories':
                case 'rate_histories':
                    return $this->handleRateHistories($method, $id, $body);

                case 'orders':
                case 'purchase-orders':
                case 'purchase_orders':
                    return $this->handleOrders($method, $id, $params, $body);

                case 'goods-receipts':
                case 'goods_receipts':
                case 'grn':
                    return $this->handleGoodsReceipts($method, $id, $body);

                default:
                    return Response::notFound("Purchasing subresource '{$subResource}' not found.");
            }
        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }

    private function handleQuotations(string $method, ?string $id, array $body) {
        if ($method === 'GET') {
            if ($id) {
                $q = $this->purchasingModel->getQuotationById($id);
                return $q ? Response::success($q) : Response::notFound();
            }
            return Response::success($this->purchasingModel->getQuotations());
        }
        if ($method === 'POST') {
            return Response::success($this->purchasingModel->createQuotation($body), "Quotation created.", 201);
        }
        if ($method === 'PUT' || $method === 'PATCH') {
            return Response::success($this->purchasingModel->updateQuotation($id, $body), "Quotation updated.");
        }
        if ($method === 'DELETE' && $id) {
            $this->purchasingModel->deleteQuotation($id);
            return Response::success(['id' => $id], "Quotation deleted.");
        }
        return Response::error("Method not allowed", 405);
    }

    private function handleRateHistories(string $method, ?string $id, array $body) {
        if ($method === 'GET') {
            return Response::success($this->purchasingModel->getRateHistories());
        }
        if ($method === 'POST') {
            return Response::success($this->purchasingModel->recordRateChange($body), "Rate change recorded.", 201);
        }
        if ($method === 'DELETE' && $id) {
            $this->purchasingModel->deleteRateHistory($id);
            return Response::success(['id' => $id], "Rate history deleted.");
        }
        return Response::error("Method not allowed", 405);
    }

    private function handleOrders(string $method, ?string $id, array $params, array $body) {
        if ($method === 'GET') {
            if ($id) {
                $po = $this->purchasingModel->getPoById($id);
                return $po ? Response::success($po) : Response::notFound();
            }
            return Response::success($this->purchasingModel->getPurchaseOrders($params['status'] ?? null));
        }
        if ($method === 'POST') {
            return Response::success($this->purchasingModel->createPurchaseOrder($body), "Purchase order created.", 201);
        }
        if (($method === 'PUT' || $method === 'PATCH') && $id) {
            $status = $body['status'] ?? null;
            if ($status) {
                return Response::success($this->purchasingModel->updatePoStatus($id, $status), "Status updated.");
            }
            return Response::error("Status field required", 400);
        }
        if ($method === 'DELETE' && $id) {
            $this->purchasingModel->deletePo($id);
            return Response::success(['id' => $id], "PO deleted.");
        }
        return Response::error("Method not allowed", 405);
    }

    private function handleGoodsReceipts(string $method, ?string $id, array $body) {
        if ($method === 'GET') {
            if ($id) {
                $grn = $this->purchasingModel->getGrnById($id);
                return $grn ? Response::success($grn) : Response::notFound();
            }
            return Response::success($this->purchasingModel->getGoodsReceipts());
        }
        if ($method === 'POST') {
            return Response::success($this->purchasingModel->createGoodsReceipt($body), "Goods receipt created.", 201);
        }
        if ($method === 'DELETE' && $id) {
            $this->purchasingModel->deleteGoodsReceipt($id);
            return Response::success(['id' => $id], "Goods receipt deleted.");
        }
        return Response::error("Method not allowed", 405);
    }
}
