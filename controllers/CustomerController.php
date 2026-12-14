<?php
require_once __DIR__ . '/../helpers/Response.php';
require_once __DIR__ . '/../helpers/Validator.php';
require_once __DIR__ . '/../models/CustomerModel.php';

class CustomerController {
    private CustomerModel $customerModel;

    public function __construct() {
        $this->customerModel = new CustomerModel();
    }

    public function handle(string $method, ?string $id, array $params = [], array $body = []) {
        try {
            switch ($method) {
                case 'GET':
                    if ($id) {
                        $customer = $this->customerModel->getById($id);
                        if (!$customer) {
                            return Response::notFound("Customer with ID '{$id}' not found.");
                        }
                        return Response::success($customer, "Customer retrieved successfully.");
                    } else {
                        $status = $params['status'] ?? null;
                        $customers = $this->customerModel->getAll($status);
                        return Response::success($customers, "Customers retrieved successfully.");
                    }

                case 'POST':
                    $errors = Validator::validate($body, [
                        'name' => 'required',
                    ]);
                    if (!empty($errors)) {
                        return Response::error("Validation failed.", 422, $errors);
                    }
                    $created = $this->customerModel->create($body);
                    return Response::success($created, "Customer created successfully.", 201);

                case 'PUT':
                case 'PATCH':
                    if (!$id) {
                        return Response::error("Customer ID is required for update.", 400);
                    }
                    $updated = $this->customerModel->update($id, $body);
                    return Response::success($updated, "Customer updated successfully.");

                case 'DELETE':
                    if (!$id) {
                        return Response::error("Customer ID is required for deletion.", 400);
                    }
                    $this->customerModel->delete($id);
                    return Response::success(['id' => $id], "Customer deleted successfully.");

                default:
                    return Response::error("Method not allowed", 405);
            }
        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }
}
