<?php
require_once __DIR__ . '/../helpers/Response.php';
require_once __DIR__ . '/../helpers/Validator.php';
require_once __DIR__ . '/../models/InvoiceModel.php';

class InvoiceController {
    private InvoiceModel $invoiceModel;

    public function __construct() {
        $this->invoiceModel = new InvoiceModel();
    }

    public function handle(string $method, ?string $id, array $params = [], array $body = []) {
        try {
            switch ($method) {
                case 'GET':
                    if ($id) {
                        $invoice = $this->invoiceModel->getInvoiceById($id);
                        if (!$invoice) {
                            return Response::notFound("Invoice '{$id}' not found.");
                        }
                        return Response::success($invoice, "Invoice retrieved successfully.");
                    }
                    $status = $params['status'] ?? null;
                    $customerId = $params['customerId'] ?? $params['customer_id'] ?? null;
                    return Response::success($this->invoiceModel->getInvoices($status, $customerId));

                case 'POST':
                    $created = $this->invoiceModel->createInvoice($body);
                    return Response::success($created, "Invoice created successfully.", 201);

                case 'PUT':
                case 'PATCH':
                    if (!$id) {
                        return Response::error("Invoice ID is required for update.", 400);
                    }
                    // Edit current invoice without altering status
                    $updated = $this->invoiceModel->updateInvoice($id, $body);
                    return Response::success($updated, "Invoice updated successfully.");

                case 'DELETE':
                    if (!$id) {
                        return Response::error("Invoice ID is required for deletion.", 400);
                    }
                    $this->invoiceModel->deleteInvoice($id);
                    return Response::success(['id' => $id], "Invoice deleted successfully.");

                default:
                    return Response::error("Method not allowed", 405);
            }
        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }
}
