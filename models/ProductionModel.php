<?php
require_once __DIR__ . '/BaseModel.php';

class ProductionModel extends BaseModel {
    public function getBatches(?string $stage = null): array {
        $sql = "SELECT * FROM `production_batches`";
        $params = [];
        if ($stage) {
            $sql .= " WHERE `current_stage` = :stage";
            $params[':stage'] = $stage;
        }
        $sql .= " ORDER BY `production_date` DESC, `created_at` DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        return array_map(function($r) {
            $d = self::toCamelCase($r);
            $d['plannedQuantity'] = (float)$d['plannedQuantity'];
            $d['actualMixQuantity'] = (float)$d['actualMixQuantity'];
            $d['totalFinishedProduced'] = (float)$d['totalFinishedProduced'];
            $d['currentAvailableQuantity'] = (float)$d['currentAvailableQuantity'];
            $d['agingDurationHours'] = (int)$d['agingDurationHours'];
            $d['ingredientsConsumed'] = $this->getBatchIngredients($r['id']);
            $d['flavorAllocations'] = $this->getBatchFlavorAllocations($r['id']);
            return $d;
        }, $rows);
    }

    public function getBatchById(string $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM `production_batches` WHERE `id` = :id OR `batch_code` = :bc LIMIT 1");
        $stmt->execute([':id' => $id, ':bc' => $id]);
        $r = $stmt->fetch();
        if (!$r) return null;

        $d = self::toCamelCase($r);
        $d['plannedQuantity'] = (float)$d['plannedQuantity'];
        $d['actualMixQuantity'] = (float)$d['actualMixQuantity'];
        $d['totalFinishedProduced'] = (float)$d['totalFinishedProduced'];
        $d['currentAvailableQuantity'] = (float)$d['currentAvailableQuantity'];
        $d['agingDurationHours'] = (int)$d['agingDurationHours'];
        $d['ingredientsConsumed'] = $this->getBatchIngredients($r['id']);
        $d['flavorAllocations'] = $this->getBatchFlavorAllocations($r['id']);
        return $d;
    }

    public function getBatchIngredients(string $batchId): array {
        $stmt = $this->db->prepare("SELECT * FROM `batch_ingredients_consumed` WHERE `batch_id` = :batch_id");
        $stmt->execute([':batch_id' => $batchId]);
        $rows = $stmt->fetchAll();
        return array_map(function($r) {
            $d = self::toCamelCase($r);
            $d['plannedQty'] = (float)$d['plannedQty'];
            $d['actualQty'] = (float)$d['actualQty'];
            return $d;
        }, $rows);
    }

    public function getBatchFlavorAllocations(string $batchId): array {
        $stmt = $this->db->prepare("SELECT * FROM `flavor_allocations` WHERE `batch_id` = :batch_id");
        $stmt->execute([':batch_id' => $batchId]);
        $rows = $stmt->fetchAll();
        return array_map(function($r) {
            $d = self::toCamelCase($r);
            $d['allocatedBaseQty'] = (float)$d['allocatedBaseQty'];
            $d['essenceQuantity'] = (float)$d['essenceQuantity'];
            $d['finishedQuantity'] = (float)$d['finishedQuantity'];
            return $d;
        }, $rows);
    }

    public function createBatch(array $data): array {
        $this->beginTransaction();
        try {
            $id = $data['id'] ?? ('batch-' . time() . rand(100, 999));
            $batchCode = trim($data['batchCode'] ?? $data['batch_code'] ?? ('B-' . date('ymd') . '-' . rand(10, 99)));

            // Duplicate Entry validation
            $stmtCheck = $this->db->prepare("SELECT `id`, `batch_code` FROM `production_batches` WHERE `batch_code` = :bc LIMIT 1");
            $stmtCheck->execute([':bc' => $batchCode]);
            if ($stmtCheck->fetch()) {
                throw new Exception("Duplicate Entry: A production batch with batch code '{$batchCode}' already exists.");
            }

            $prodNum = $data['productionNumber'] ?? $data['production_number'] ?? ('PRD-' . date('Ymd') . '-' . rand(100, 999));
            $planQty = (float)($data['plannedQuantity'] ?? $data['planned_quantity'] ?? 0);
            $actQty = (float)($data['actualMixQuantity'] ?? $data['actual_mix_quantity'] ?? $planQty);
            $unit = $data['unit'] ?? 'LTR';
            $agingHours = (int)($data['agingDurationHours'] ?? $data['aging_duration_hours'] ?? 12);
            $stage = $data['currentStage'] ?? $data['current_stage'] ?? 'AGING';
            $agingStart = $data['agingStartTime'] ?? $data['aging_start_time'] ?? date('Y-m-d H:i:s');
            $expectedEnd = date('Y-m-d H:i:s', strtotime($agingStart . " +{$agingHours} hours"));

            $stmt = $this->db->prepare("
                INSERT INTO `production_batches` (
                    `id`, `batch_code`, `production_number`, `recipe_id`, `recipe_name`,
                    `base_product`, `production_date`, `planned_quantity`, `actual_mix_quantity`,
                    `unit`, `operator_name`, `current_stage`, `aging_start_time`,
                    `aging_duration_hours`, `expected_aging_end`, `aging_notes`,
                    `total_finished_produced`, `current_available_quantity`, `notes`
                ) VALUES (
                    :id, :batch_code, :production_number, :recipe_id, :recipe_name,
                    :base_product, :production_date, :planned_quantity, :actual_mix_quantity,
                    :unit, :operator_name, :current_stage, :aging_start_time,
                    :aging_duration_hours, :expected_aging_end, :aging_notes,
                    0.00, :current_available_quantity, :notes
                )
            ");
            $stmt->execute([
                ':id' => $id,
                ':batch_code' => $batchCode,
                ':production_number' => $prodNum,
                ':recipe_id' => $data['recipeId'] ?? $data['recipe_id'],
                ':recipe_name' => $data['recipeName'] ?? $data['recipe_name'],
                ':base_product' => $data['baseProduct'] ?? $data['base_product'] ?? 'Ice Cream Base',
                ':production_date' => $data['productionDate'] ?? $data['production_date'] ?? date('Y-m-d'),
                ':planned_quantity' => $planQty,
                ':actual_mix_quantity' => $actQty,
                ':unit' => $unit,
                ':operator_name' => $data['operatorName'] ?? $data['operator_name'] ?? 'Production Supervisor',
                ':current_stage' => $stage,
                ':aging_start_time' => $agingStart,
                ':aging_duration_hours' => $agingHours,
                ':expected_aging_end' => $expectedEnd,
                ':aging_notes' => $data['agingNotes'] ?? $data['aging_notes'] ?? '',
                ':current_available_quantity' => $actQty,
                ':notes' => $data['notes'] ?? '',
            ]);

            // Insert ingredients consumed & deduct raw material stock
            $ingredients = $data['ingredientsConsumed'] ?? $data['ingredients_consumed'] ?? [];
            $stmtIng = $this->db->prepare("
                INSERT INTO `batch_ingredients_consumed` (
                    `batch_id`, `material_id`, `material_name`, `planned_qty`, `actual_qty`, `unit`
                ) VALUES (
                    :batch_id, :material_id, :material_name, :planned_qty, :actual_qty, :unit
                )
            ");
            $deductRm = $this->db->prepare("
                UPDATE `raw_materials` 
                SET `current_stock` = GREATEST(0, `current_stock` - :qty) 
                WHERE `id` = :id
            ");

            foreach ($ingredients as $ing) {
                $matId = $ing['materialId'] ?? $ing['material_id'];
                $matName = $ing['materialName'] ?? $ing['material_name'];
                $pQty = (float)($ing['plannedQty'] ?? $ing['planned_qty'] ?? 0);
                $aQty = (float)($ing['actualQty'] ?? $ing['actual_qty'] ?? $pQty);
                $iUnit = $ing['unit'] ?? 'KG';

                $stmtIng->execute([
                    ':batch_id' => $id,
                    ':material_id' => $matId,
                    ':material_name' => $matName,
                    ':planned_qty' => $pQty,
                    ':actual_qty' => $aQty,
                    ':unit' => $iUnit,
                ]);

                $deductRm->execute([':qty' => $aQty, ':id' => $matId]);

                $stmtBal = $this->db->prepare("SELECT `current_stock` FROM `raw_materials` WHERE `id` = :id");
                $stmtBal->execute([':id' => $matId]);
                $balAfter = (float)$stmtBal->fetchColumn();

                // Stock transaction
                $txId = 'tx-' . uniqid();
                $this->db->prepare("
                    INSERT INTO `stock_transactions` (
                        `id`, `transaction_number`, `date`, `item_id`, `item_name`,
                        `item_category`, `transaction_type`, `reference_document`,
                        `stock_in`, `stock_out`, `balance_after`, `unit`, `batch_code`, `notes`
                    ) VALUES (
                        :id, :tx_number, :date, :item_id, :item_name,
                        'RAW_MATERIAL', 'PRODUCTION_CONSUMPTION', :batch_code,
                        0, :qty, :bal_after,
                        :unit, :batch_code_ref, 'Consumed in production batch'
                    )
                ")->execute([
                    ':id' => $txId,
                    ':tx_number' => 'TX-' . date('Ymd') . '-' . rand(1000, 9999),
                    ':date' => $data['productionDate'] ?? $data['production_date'] ?? date('Y-m-d'),
                    ':item_id' => $matId,
                    ':item_name' => $matName,
                    ':batch_code' => $batchCode,
                    ':qty' => $aQty,
                    ':bal_after' => $balAfter,
                    ':unit' => $iUnit,
                    ':batch_code_ref' => $batchCode,
                ]);
            }

            $this->commit();
            return $this->getBatchById($id);
        } catch (Exception $e) {
            $this->rollBack();
            throw $e;
        }
    }

    public function updateBatchStage(string $id, string $stage, ?array $additionalData = null): ?array {
        $fields = ["`current_stage` = :stage"];
        $params = [':id' => $id, ':stage' => $stage];

        if ($stage === 'AGED') {
            $fields[] = "`actual_aging_end` = :actual_end";
            $params[':actual_end'] = date('Y-m-d H:i:s');
        }

        if ($additionalData) {
            if (!empty($additionalData['productionDate']) || !empty($additionalData['production_date'])) {
                $fields[] = "`production_date` = :production_date";
                $params[':production_date'] = $additionalData['productionDate'] ?? $additionalData['production_date'];
            }
            if (!empty($additionalData['operatorName']) || !empty($additionalData['operator_name'])) {
                $fields[] = "`operator_name` = :operator_name";
                $params[':operator_name'] = $additionalData['operatorName'] ?? $additionalData['operator_name'];
            }
            if (isset($additionalData['actualMixQuantity']) || isset($additionalData['actual_mix_quantity'])) {
                $fields[] = "`actual_mix_quantity` = :actual_mix_quantity";
                $params[':actual_mix_quantity'] = (float)($additionalData['actualMixQuantity'] ?? $additionalData['actual_mix_quantity']);
            }
            if (isset($additionalData['agingNotes'])) {
                $fields[] = "`aging_notes` = :aging_notes";
                $params[':aging_notes'] = $additionalData['agingNotes'];
            }
            if (isset($additionalData['notes'])) {
                $fields[] = "`notes` = :notes";
                $params[':notes'] = $additionalData['notes'];
            }
        }

        $sql = "UPDATE `production_batches` SET " . implode(', ', $fields) . " WHERE `id` = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $this->getBatchById($id);
    }

    private function recalculateBatchTotals(string $batchId, array $batch): void {
        $sumStmt = $this->db->prepare("SELECT COALESCE(SUM(`finished_quantity`), 0) FROM `flavor_allocations` WHERE `batch_id` = :bid");
        $sumStmt->execute([':bid' => $batchId]);
        $totalFinished = (float)$sumStmt->fetchColumn();

        $targetQty = (float)(($batch['actualMixQuantity'] ?? 0) > 0 ? $batch['actualMixQuantity'] : ($batch['plannedQuantity'] ?? 0));
        $newStage = ($totalFinished + 0.001 >= $targetQty && $targetQty > 0) ? 'COMPLETED' : 'INCOMPLETE';

        $this->db->prepare("
            UPDATE `production_batches`
            SET `total_finished_produced` = :tot_produced,
                `current_available_quantity` = :tot_available,
                `current_stage` = :stage
            WHERE `id` = :id
        ")->execute([
            ':tot_produced' => $totalFinished,
            ':tot_available' => $totalFinished,
            ':stage' => $newStage,
            ':id' => $batchId,
        ]);
    }

    public function allocateFlavors(string $batchId, array $allocations): ?array {
        $this->beginTransaction();
        try {
            $batch = $this->getBatchById($batchId);
            if (!$batch) throw new Exception("Batch not found.");

            $stmtAlloc = $this->db->prepare("
                INSERT INTO `flavor_allocations` (
                    `id`, `batch_id`, `flavor_name`, `allocated_base_qty`,
                    `essence_quantity`, `topping_details`, `packaging_unit`,
                    `finished_quantity`, `notes`
                ) VALUES (
                    :id, :batch_id, :flavor_name, :allocated_base_qty,
                    :essence_quantity, :topping_details, :packaging_unit,
                    :finished_quantity, :notes
                )
            ");

            foreach ($allocations as $idx => $alloc) {
                $allocId = 'fa-' . uniqid() . '-' . $idx;
                $fQty = (float)($alloc['finishedQuantity'] ?? $alloc['finished_quantity'] ?? 0);
                $bQty = (float)($alloc['allocatedBaseQty'] ?? $alloc['allocated_base_qty'] ?? 0);
                $eQty = (float)($alloc['essenceQuantity'] ?? $alloc['essence_quantity'] ?? 0);

                $stmtAlloc->execute([
                    ':id' => $allocId,
                    ':batch_id' => $batchId,
                    ':flavor_name' => $alloc['flavorName'] ?? $alloc['flavor_name'],
                    ':allocated_base_qty' => $bQty,
                    ':essence_quantity' => $eQty,
                    ':topping_details' => $alloc['toppingDetails'] ?? $alloc['topping_details'] ?? null,
                    ':packaging_unit' => $alloc['packagingUnit'] ?? $alloc['packaging_unit'] ?? 'TUB',
                    ':finished_quantity' => $fQty,
                    ':notes' => $alloc['notes'] ?? '',
                ]);
            }

            $this->recalculateBatchTotals($batchId, $batch);

            $this->commit();
            return $this->getBatchById($batchId);
        } catch (Exception $e) {
            $this->rollBack();
            throw $e;
        }
    }

    public function updateFlavorAllocation(string $batchId, string $allocId, array $data): ?array {
        $this->beginTransaction();
        try {
            $batch = $this->getBatchById($batchId);
            if (!$batch) throw new Exception("Batch not found.");

            $stmt = $this->db->prepare("
                UPDATE `flavor_allocations`
                SET `flavor_name` = :flavor_name,
                    `allocated_base_qty` = :allocated_base_qty,
                    `essence_quantity` = :essence_quantity,
                    `topping_details` = :topping_details,
                    `packaging_unit` = :packaging_unit,
                    `finished_quantity` = :finished_quantity,
                    `notes` = :notes
                WHERE `id` = :id AND `batch_id` = :batch_id
            ");
            $stmt->execute([
                ':id' => $allocId,
                ':batch_id' => $batchId,
                ':flavor_name' => $data['flavorName'] ?? $data['flavor_name'] ?? '',
                ':allocated_base_qty' => (float)($data['allocatedBaseQty'] ?? $data['allocated_base_qty'] ?? 0),
                ':essence_quantity' => (float)($data['essenceQuantity'] ?? $data['essence_quantity'] ?? 0),
                ':topping_details' => $data['toppingDetails'] ?? $data['topping_details'] ?? null,
                ':packaging_unit' => $data['packagingUnit'] ?? $data['packaging_unit'] ?? 'TUB',
                ':finished_quantity' => (float)($data['finishedQuantity'] ?? $data['finished_quantity'] ?? 0),
                ':notes' => $data['notes'] ?? '',
            ]);

            $this->recalculateBatchTotals($batchId, $batch);

            $this->commit();
            return $this->getBatchById($batchId);
        } catch (Exception $e) {
            $this->rollBack();
            throw $e;
        }
    }

    public function deleteBatch(string $id): bool {
        $this->beginTransaction();
        try {
            $batch = $this->getBatchById($id);
            if (!$batch) return false;
            $batchCode = $batch['batchCode'] ?? '';

            // Restore raw materials stock from batch_ingredients_consumed
            $stmtIng = $this->db->prepare("SELECT `material_id`, `actual_qty` FROM `batch_ingredients_consumed` WHERE `batch_id` = :id");
            $stmtIng->execute([':id' => $id]);
            $ingredients = $stmtIng->fetchAll();

            $restoreRm = $this->db->prepare("UPDATE `raw_materials` SET `current_stock` = `current_stock` + :qty WHERE `id` = :id");
            foreach ($ingredients as $ing) {
                if (!empty($ing['material_id']) && (float)$ing['actual_qty'] > 0) {
                    $restoreRm->execute([':qty' => (float)$ing['actual_qty'], ':id' => $ing['material_id']]);
                }
            }

            // Delete flavor allocations, ingredients, stock transactions, and batch
            $this->db->prepare("DELETE FROM `flavor_allocations` WHERE `batch_id` = :id")->execute([':id' => $id]);
            $this->db->prepare("DELETE FROM `batch_ingredients_consumed` WHERE `batch_id` = :id")->execute([':id' => $id]);
            if (!empty($batchCode)) {
                $this->db->prepare("DELETE FROM `stock_transactions` WHERE `reference_document` = :id OR `reference_document` = :bc")->execute([':id' => $id, ':bc' => $batchCode]);
            } else {
                $this->db->prepare("DELETE FROM `stock_transactions` WHERE `reference_document` = :id")->execute([':id' => $id]);
            }
            $this->db->prepare("DELETE FROM `production_batches` WHERE `id` = :id")->execute([':id' => $id]);

            $this->commit();
            return true;
        } catch (Exception $e) {
            $this->rollBack();
            throw $e;
        }
    }
}
