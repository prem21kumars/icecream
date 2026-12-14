<?php
require_once __DIR__ . '/../helpers/Response.php';
require_once __DIR__ . '/../helpers/Validator.php';
require_once __DIR__ . '/../models/JobWorkModel.php';

class JobWorkController {
    private JobWorkModel $jobWorkModel;

    public function __construct() {
        $this->jobWorkModel = new JobWorkModel();
    }

    public function handle(string $method, ?string $id, array $params = [], array $body = []) {
        try {
            $action = $params['action'] ?? null;

            switch ($method) {
                case 'GET':
                    if ($id) {
                        $jw = $this->jobWorkModel->getJobWorkById($id);
                        return $jw ? Response::success($jw) : Response::notFound("Job work not found.");
                    }
                    $status = $params['status'] ?? null;
                    return Response::success($this->jobWorkModel->getJobWorks($status));

                case 'POST':
                    if ($id && $action === 'record-processing') {
                        return Response::success($this->jobWorkModel->recordProcessing($id, $body), "Processing recorded.");
                    }
                    if ($id && $action === 'generate-invoice') {
                        return Response::success($this->jobWorkModel->generateInvoice($id, $body), "Job-work invoice generated.");
                    }
                    if ($id && $action === 'record-return') {
                        return Response::success($this->jobWorkModel->recordReturn($id, $body), "Return delivery challan recorded.");
                    }
                    $created = $this->jobWorkModel->createJobWork($body);
                    return Response::success($created, "Job work created.", 201);

                case 'PUT':
                case 'PATCH':
                    if (!$id) return Response::error("Job work ID required.", 400);
                    $status = $body['status'] ?? null;
                    if (!$status) return Response::error("Status field required.", 400);
                    return Response::success($this->jobWorkModel->updateStatus($id, $status), "Job work status updated.");

                case 'DELETE':
                    if (!$id) return Response::error("Job work ID required.", 400);
                    $this->jobWorkModel->deleteJobWork($id);
                    return Response::success(['id' => $id], "Job work record deleted.");

                default:
                    return Response::error("Method not allowed", 405);
            }
        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }
}
