<?php
require_once __DIR__ . '/../helpers/Response.php';
require_once __DIR__ . '/../helpers/Validator.php';
require_once __DIR__ . '/../models/PaymentModel.php';

class PaymentController {
    private PaymentModel $paymentModel;

    public function __construct() {
        $this->paymentModel = new PaymentModel();
    }

    public function handle(string $method, ?string $id, array $params = [], array $body = []) {
        try {
            $action = $params['action'] ?? null;

            switch ($method) {
                case 'GET':
                    if ($action === 'ledger') {
                        $customerId = $params['customerId'] ?? $params['customer_id'] ?? $id;
                        if (!$customerId) return Response::error("Customer ID required for ledger", 400);
                        return Response::success($this->paymentModel->getCustomerLedger($customerId));
                    }
                    if ($id) {
                        $payment = $this->paymentModel->getPaymentById($id);
                        return $payment ? Response::success($payment) : Response::notFound("Payment not found.");
                    }
                    $customerId = $params['customerId'] ?? $params['customer_id'] ?? null;
                    return Response::success($this->paymentModel->getPayments($customerId));

                case 'POST':
                    $created = $this->paymentModel->createPayment($body);
                    return Response::success($created, "Payment recorded successfully.", 201);

                case 'DELETE':
                    if (!$id) return Response::error("Payment ID required for deletion", 400);
                    $this->paymentModel->deletePayment($id);
                    return Response::success(['id' => $id], "Payment deleted and invoice balances restored.");

                default:
                    return Response::error("Method not allowed", 405);
            }
        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }
}
