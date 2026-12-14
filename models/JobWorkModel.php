<?php
require_once __DIR__ . '/BaseModel.php';

class JobWorkModel extends BaseModel {
    public function getJobWorks(?string $status = null): array {
        $sql = "SELECT * FROM `customer_job_works`";
        $params = [];
        if ($status) {
            $sql .= " WHERE `status` = :status";
            $params[':status'] = $status;
        }
        $sql .= " ORDER BY `date_received` DESC, `created_at` DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        return array_map(function($r) {
            $d = self::toCamelCase($r);
            $d['quantityReceived'] = (float)$d['quantityReceived'];
            $d['returnedQuantity'] = (float)$d['returnedQuantity'];
            $d['serviceChargeRate'] = (float)$d['serviceChargeRate'];
            $d['serviceTaxPercent'] = (float)$d['serviceTaxPercent'];
            $d['invoiceAmount'] = (float)$d['invoiceAmount'];
            $d['processingHistory'] = $this->getProcessingHistory($r['id']);
            return $d;
        }, $rows);
    }

    public function getJobWorkById(string $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM `customer_job_works` WHERE `id` = :id OR `job_work_reference` = :ref LIMIT 1");
        $stmt->execute([':id' => $id, ':ref' => $id]);
        $r = $stmt->fetch();
        if (!$r) return null;

        $d = self::toCamelCase($r);
        $d['quantityReceived'] = (float)$d['quantityReceived'];
        $d['returnedQuantity'] = (float)$d['returnedQuantity'];
        $d['serviceChargeRate'] = (float)$d['serviceChargeRate'];
        $d['serviceTaxPercent'] = (float)$d['serviceTaxPercent'];
        $d['invoiceAmount'] = (float)$d['invoiceAmount'];
        $d['processingHistory'] = $this->getProcessingHistory($r['id']);
        return $d;
    }

    public function getProcessingHistory(string $jobWorkId): array {
        $stmt = $this->db->prepare("SELECT * FROM `job_work_processing_history` WHERE `job_work_id` = :job_work_id");
        $stmt->execute([':job_work_id' => $jobWorkId]);
        $rows = $stmt->fetchAll();
        return array_map(function($r) {
            $d = self::toCamelCase($r);
            $d['inputQuantity'] = (float)$d['inputQuantity'];
            $d['outputQuantity'] = (float)$d['outputQuantity'];
            $d['wastageQuantity'] = (float)$d['wastageQuantity'];
            return $d;
        }, $rows);
    }

    public function createJobWork(array $data): array {
        $id = $data['id'] ?? ('jw-' . time() . rand(100, 999));
        $ref = $data['jobWorkReference'] ?? $data['job_work_reference'] ?? ('JW-' . date('Ymd') . '-' . rand(100, 999));
        $rate = (float)($data['serviceChargeRate'] ?? $data['service_charge_rate'] ?? 0);
        $tax = (float)($data['serviceTaxPercent'] ?? $data['service_tax_percent'] ?? 18);
        $qty = (float)($data['quantityReceived'] ?? $data['quantity_received'] ?? 0);
        $invAmt = ($qty * $rate) + (($qty * $rate * $tax) / 100);

        $stmt = $this->db->prepare("
            INSERT INTO `customer_job_works` (
                `id`, `job_work_reference`, `customer_id`, `customer_name`,
                `date_received`, `customer_material_name`, `quantity_received`,
                `unit`, `material_condition`, `reference_document`, `status`,
                `returned_quantity`, `service_charge_rate`, `service_tax_percent`,
                `invoice_amount`, `payment_status`, `notes`
            ) VALUES (
                :id, :job_work_reference, :customer_id, :customer_name,
                :date_received, :customer_material_name, :quantity_received,
                :unit, :material_condition, :reference_document, :status,
                0.00, :service_charge_rate, :service_tax_percent,
                :invoice_amount, :payment_status, :notes
            )
        ");
        $stmt->execute([
            ':id' => $id,
            ':job_work_reference' => $ref,
            ':customer_id' => $data['customerId'] ?? $data['customer_id'],
            ':customer_name' => $data['customerName'] ?? $data['customer_name'],
            ':date_received' => $data['dateReceived'] ?? $data['date_received'] ?? date('Y-m-d'),
            ':customer_material_name' => $data['customerMaterialName'] ?? $data['customer_material_name'] ?? 'Dairy Cream',
            ':quantity_received' => $qty,
            ':unit' => $data['unit'] ?? 'KG',
            ':material_condition' => $data['materialCondition'] ?? $data['material_condition'] ?? 'Good',
            ':reference_document' => $data['referenceDocument'] ?? $data['reference_document'] ?? 'Customer Delivery Challan',
            ':status' => $data['status'] ?? 'RECEIVED',
            ':service_charge_rate' => $rate,
            ':service_tax_percent' => $tax,
            ':invoice_amount' => $invAmt,
            ':payment_status' => $data['paymentStatus'] ?? 'PENDING',
            ':notes' => $data['notes'] ?? '',
        ]);

        return $this->getJobWorkById($id);
    }

    public function recordProcessing(string $id, array $data): array {
        $stmt = $this->db->prepare("
            INSERT INTO `job_work_processing_history` (
                `job_work_id`, `work_performed`, `processing_date`,
                `input_quantity`, `output_quantity`, `unit`,
                `material_consumed_details`, `wastage_quantity`, `operator_notes`
            ) VALUES (
                :job_work_id, :work_performed, :processing_date,
                :input_quantity, :output_quantity, :unit,
                :material_consumed_details, :wastage_quantity, :operator_notes
            )
        ");
        $stmt->execute([
            ':job_work_id' => $id,
            ':work_performed' => $data['workPerformed'] ?? $data['work_performed'],
            ':processing_date' => $data['processingDate'] ?? $data['processing_date'] ?? date('Y-m-d'),
            ':input_quantity' => (float)($data['inputQuantity'] ?? $data['input_quantity'] ?? 0),
            ':output_quantity' => (float)($data['outputQuantity'] ?? $data['output_quantity'] ?? 0),
            ':unit' => $data['unit'] ?? 'KG',
            ':material_consumed_details' => $data['materialConsumedDetails'] ?? $data['material_consumed_details'] ?? null,
            ':wastage_quantity' => (float)($data['wastageQuantity'] ?? $data['wastage_quantity'] ?? 0),
            ':operator_notes' => $data['operatorNotes'] ?? $data['operator_notes'] ?? null,
        ]);

        $this->db->prepare("UPDATE `customer_job_works` SET `status` = 'IN_PROCESSING' WHERE `id` = :id")->execute([':id' => $id]);

        return $this->getJobWorkById($id);
    }

    public function generateInvoice(string $id, array $options): array {
        $jw = $this->getJobWorkById($id);
        if (!$jw) throw new Exception("Job work record not found.");

        $processedQty = 0;
        if (!empty($jw['processingHistory'])) {
            foreach ($jw['processingHistory'] as $p) {
                $processedQty += (float)($p['outputQuantity'] ?? 0);
            }
        }
        if ($processedQty <= 0) {
            $processedQty = (float)$jw['quantityReceived'];
        }

        $rate = (float)($options['ratePerUnit'] ?? $options['serviceChargeRate'] ?? $jw['serviceChargeRate'] ?? 0);
        $taxPct = (float)($options['taxPercent'] ?? $options['serviceTaxPercent'] ?? $jw['serviceTaxPercent'] ?? 18);
        $taxable = $processedQty * $rate;
        $taxAmt = ($taxable * $taxPct) / 100;
        $total = $taxable + $taxAmt;
        $invNum = $options['jobWorkInvoiceNumber'] ?? ('JW-INV-' . date('Y') . '-' . rand(100, 999));

        $stmt = $this->db->prepare("
            UPDATE `customer_job_works` SET
                `service_charge_rate` = :rate,
                `service_tax_percent` = :tax,
                `invoice_amount` = :amt,
                `job_work_invoice_number` = :inv_num,
                `status` = 'INVOICED'
            WHERE `id` = :id
        ");
        $stmt->execute([
            ':rate' => $rate,
            ':tax' => $taxPct,
            ':amt' => $total,
            ':inv_num' => $invNum,
            ':id' => $id,
        ]);

        return $this->getJobWorkById($id);
    }

    public function recordReturn(string $id, array $options): array {
        $jw = $this->getJobWorkById($id);
        if (!$jw) throw new Exception("Job work record not found.");

        $retQty = (float)($options['returnQuantity'] ?? $options['returnedQuantity'] ?? 0);
        $newReturned = (float)$jw['returnedQuantity'] + $retQty;
        $returnDate = $options['returnDate'] ?? date('Y-m-d');
        $challanNum = $options['returnChallanNumber'] ?? ('JW-DC-' . date('Y') . '-' . rand(100, 999));

        $processedQty = 0;
        if (!empty($jw['processingHistory'])) {
            foreach ($jw['processingHistory'] as $p) {
                $processedQty += (float)($p['outputQuantity'] ?? 0);
            }
        }
        if ($processedQty <= 0) {
            $processedQty = (float)$jw['quantityReceived'];
        }

        $newStatus = ($newReturned >= $processedQty) ? 'RETURNED' : 'PARTIALLY_RETURNED';

        $stmt = $this->db->prepare("
            UPDATE `customer_job_works` SET
                `returned_quantity` = :ret_qty,
                `return_date` = :ret_date,
                `return_challan_number` = :dc_num,
                `status` = :status,
                `notes` = COALESCE(:notes, `notes`)
            WHERE `id` = :id
        ");
        $stmt->execute([
            ':ret_qty' => $newReturned,
            ':ret_date' => $returnDate,
            ':dc_num' => $challanNum,
            ':status' => $newStatus,
            ':notes' => $options['notes'] ?? null,
            ':id' => $id,
        ]);

        return $this->getJobWorkById($id);
    }

    public function updateStatus(string $id, string $status): ?array {
        $stmt = $this->db->prepare("UPDATE `customer_job_works` SET `status` = :status WHERE `id` = :id");
        $stmt->execute([':status' => $status, ':id' => $id]);
        return $this->getJobWorkById($id);
    }

    public function deleteJobWork(string $id): bool {
        $this->beginTransaction();
        try {
            $this->db->prepare("DELETE FROM `job_work_processing_history` WHERE `job_work_id` = :id")->execute([':id' => $id]);
            $this->db->prepare("DELETE FROM `customer_job_works` WHERE `id` = :id")->execute([':id' => $id]);
            $this->commit();
            return true;
        } catch (Exception $e) {
            $this->rollBack();
            throw $e;
        }
    }
}
