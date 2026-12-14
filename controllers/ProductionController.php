<?php
require_once __DIR__ . '/../helpers/Response.php';
require_once __DIR__ . '/../helpers/Validator.php';
require_once __DIR__ . '/../models/ProductionModel.php';

class ProductionController {
    private ProductionModel $productionModel;

    public function __construct() {
        $this->productionModel = new ProductionModel();
    }

    public function handle(string $method, ?string $id, array $params = [], array $body = []) {
        try {
            // Check sub-actions (e.g., stage update, flavor allocation)
            $action = $params['action'] ?? null;

            switch ($method) {
                case 'GET':
                    if ($id) {
                        $batch = $this->productionModel->getBatchById($id);
                        return $batch ? Response::success($batch) : Response::notFound("Batch not found.");
                    }
                    $stage = $params['stage'] ?? null;
                    return Response::success($this->productionModel->getBatches($stage));

                case 'POST':
                    if ($id && $action === 'allocate-flavors') {
                        $allocations = $body['allocations'] ?? $body;
                        return Response::success($this->productionModel->allocateFlavors($id, $allocations), "Flavors allocated successfully.");
                    }
                    if ($id && $action === 'update-allocation') {
                        $allocId = $body['id'] ?? $body['allocationId'] ?? $params['allocationId'] ?? null;
                        if (!$allocId) return Response::error("Allocation ID is required", 400);
                        return Response::success($this->productionModel->updateFlavorAllocation($id, $allocId, $body), "Allocation updated successfully.");
                    }
                    if ($id && $action === 'update-stage') {
                        $stage = $body['stage'] ?? 'COMPLETED';
                        return Response::success($this->productionModel->updateBatchStage($id, $stage, $body), "Batch stage updated.");
                    }
                    $created = $this->productionModel->createBatch($body);
                    return Response::success($created, "Production batch created.", 201);

                case 'PUT':
                case 'PATCH':
                    if (!$id) return Response::error("Batch ID is required", 400);
                    if ($action === 'update-allocation') {
                        $allocId = $body['id'] ?? $body['allocationId'] ?? $params['allocationId'] ?? null;
                        if (!$allocId) return Response::error("Allocation ID is required", 400);
                        return Response::success($this->productionModel->updateFlavorAllocation($id, $allocId, $body), "Allocation updated successfully.");
                    }
                    if (isset($body['currentStage']) || isset($body['current_stage'])) {
                        $stage = $body['currentStage'] ?? $body['current_stage'];
                        return Response::success($this->productionModel->updateBatchStage($id, $stage, $body), "Batch updated.");
                    }
                    return Response::error("No supported update action provided", 400);

                case 'DELETE':
                    if (!$id) return Response::error("Batch ID is required", 400);
                    $this->productionModel->deleteBatch($id);
                    return Response::success(['id' => $id], "Production batch deleted successfully.");

                default:
                    return Response::error("Method not allowed", 405);
            }
        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }
}
