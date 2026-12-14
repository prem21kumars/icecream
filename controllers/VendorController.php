<?php
require_once __DIR__ . '/../helpers/Response.php';
require_once __DIR__ . '/../helpers/Validator.php';
require_once __DIR__ . '/../models/VendorModel.php';

class VendorController {
    private VendorModel $vendorModel;

    public function __construct() {
        $this->vendorModel = new VendorModel();
    }

    public function handle(string $method, ?string $id, array $params = [], array $body = []) {
        try {
            switch ($method) {
                case 'GET':
                    if ($id) {
                        $vendor = $this->vendorModel->getById($id);
                        if (!$vendor) {
                            return Response::notFound("Vendor with ID '{$id}' not found.");
                        }
                        return Response::success($vendor, "Vendor retrieved successfully.");
                    } else {
                        $status = $params['status'] ?? null;
                        $vendors = $this->vendorModel->getAll($status);
                        return Response::success($vendors, "Vendors retrieved successfully.");
                    }

                case 'POST':
                    $errors = Validator::validate($body, [
                        'name' => 'required',
                    ]);
                    if (!empty($errors)) {
                        return Response::error("Validation failed.", 422, $errors);
                    }
                    $created = $this->vendorModel->create($body);
                    return Response::success($created, "Vendor created successfully.", 201);

                case 'PUT':
                case 'PATCH':
                    if (!$id) {
                        return Response::error("Vendor ID is required for update.", 400);
                    }
                    $updated = $this->vendorModel->update($id, $body);
                    return Response::success($updated, "Vendor updated successfully.");

                case 'DELETE':
                    if (!$id) {
                        return Response::error("Vendor ID is required for deletion.", 400);
                    }
                    $this->vendorModel->delete($id);
                    return Response::success(['id' => $id], "Vendor deleted successfully.");

                default:
                    return Response::error("Method not allowed", 405);
            }
        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }
}
