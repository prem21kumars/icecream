<?php
require_once __DIR__ . '/../helpers/Response.php';
require_once __DIR__ . '/../models/DashboardModel.php';

class DashboardController {
    private DashboardModel $dashboardModel;

    public function __construct() {
        $this->dashboardModel = new DashboardModel();
    }

    public function handle(string $method) {
        try {
            if ($method === 'GET') {
                return Response::success($this->dashboardModel->getSummary(), "Dashboard summary retrieved.");
            }
            return Response::error("Method not allowed", 405);
        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }
}
