<?php
require_once __DIR__ . '/../models/InvoiceModel.php';

class InvoiceService {
    private InvoiceModel $invoiceModel;

    public function __construct() {
        $this->invoiceModel = new InvoiceModel();
    }

    public function generateInvoice(array $data): array {
        return $this->invoiceModel->createInvoice($data);
    }
}
