<?php
require_once __DIR__ . '/../helpers/Response.php';
require_once __DIR__ . '/../helpers/Validator.php';
require_once __DIR__ . '/../models/MasterModel.php';

class MasterController {
    private MasterModel $masterModel;

    public function __construct() {
        $this->masterModel = new MasterModel();
    }

    // Handles sub-routes: raw-materials, finished-products, flavors, uom, locations, recipes
    public function handle(string $resource, string $method, ?string $id, array $params = [], array $body = []) {
        try {
            switch ($resource) {
                case 'raw-materials':
                case 'raw_materials':
                    return $this->handleRawMaterials($method, $id, $params, $body);

                case 'finished-products':
                case 'finished_products':
                case 'products':
                    return $this->handleFinishedProducts($method, $id, $params, $body);

                case 'flavor-ingredients':
                case 'flavor_ingredients':
                case 'flavors':
                    return $this->handleFlavors($method, $id, $params, $body);

                case 'units-of-measurement':
                case 'uoms':
                case 'uom':
                    return $this->handleUom($method, $id, $params, $body);

                case 'stock-locations':
                case 'locations':
                    return $this->handleLocations($method, $id, $params, $body);

                case 'recipes':
                case 'production-recipes':
                    return $this->handleRecipes($method, $id, $params, $body);

                case 'categories':
                case 'item-categories':
                case 'item_categories':
                    return $this->handleCategories($method, $id, $params, $body);

                case 'payment-terms':
                case 'payment_terms':
                    return $this->handlePaymentTerms($method, $id, $params, $body);

                default:
                    return Response::notFound("Master resource '{$resource}' not found.");
            }
        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }

    private function handleRawMaterials(string $method, ?string $id, array $params, array $body) {
        if ($method === 'GET') {
            if ($id) {
                $item = $this->masterModel->getRawMaterialById($id);
                return $item ? Response::success($item) : Response::notFound();
            }
            return Response::success($this->masterModel->getRawMaterials($params['status'] ?? null));
        }
        if ($method === 'POST' || $method === 'PUT' || $method === 'PATCH') {
            if ($id) $body['id'] = $id;
            return Response::success($this->masterModel->saveRawMaterial($body), "Raw material saved successfully.");
        }
        if ($method === 'DELETE' && $id) {
            $this->masterModel->deleteRawMaterial($id);
            return Response::success(['id' => $id], "Raw material deleted.");
        }
        return Response::error("Invalid request", 400);
    }

    private function handleFinishedProducts(string $method, ?string $id, array $params, array $body) {
        if ($method === 'GET') {
            if ($id) {
                $item = $this->masterModel->getFinishedProductById($id);
                return $item ? Response::success($item) : Response::notFound();
            }
            return Response::success($this->masterModel->getFinishedProducts($params['status'] ?? null));
        }
        if ($method === 'POST' || $method === 'PUT' || $method === 'PATCH') {
            if ($id) $body['id'] = $id;
            return Response::success($this->masterModel->saveFinishedProduct($body), "Finished product saved successfully.");
        }
        if ($method === 'DELETE' && $id) {
            $this->masterModel->deleteFinishedProduct($id);
            return Response::success(['id' => $id], "Finished product deleted.");
        }
        return Response::error("Invalid request", 400);
    }

    private function handleFlavors(string $method, ?string $id, array $params, array $body) {
        if ($method === 'GET') {
            return Response::success($this->masterModel->getFlavorIngredients($params['status'] ?? null));
        }
        if ($method === 'POST' || $method === 'PUT' || $method === 'PATCH') {
            if ($id) $body['id'] = $id;
            return Response::success($this->masterModel->saveFlavorIngredient($body), "Flavor ingredient saved successfully.");
        }
        if ($method === 'DELETE' && $id) {
            $this->masterModel->deleteFlavorIngredient($id);
            return Response::success(['id' => $id], "Flavor ingredient deleted.");
        }
        return Response::error("Invalid request", 400);
    }

    private function handleUom(string $method, ?string $id, array $params, array $body) {
        if ($method === 'GET') {
            return Response::success($this->masterModel->getUnitsOfMeasurement());
        }
        if ($method === 'POST' || $method === 'PUT' || $method === 'PATCH') {
            if ($id) $body['id'] = $id;
            return Response::success($this->masterModel->saveUnitOfMeasurement($body), "Unit saved successfully.");
        }
        if ($method === 'DELETE' && $id) {
            $this->masterModel->deleteUnitOfMeasurement($id);
            return Response::success(['id' => $id], "Unit deleted.");
        }
        return Response::error("Invalid request", 400);
    }

    private function handleLocations(string $method, ?string $id, array $params, array $body) {
        if ($method === 'GET') {
            return Response::success($this->masterModel->getStockLocations());
        }
        if ($method === 'POST' || $method === 'PUT' || $method === 'PATCH') {
            if ($id) $body['id'] = $id;
            return Response::success($this->masterModel->saveStockLocation($body), "Stock location saved successfully.");
        }
        if ($method === 'DELETE' && $id) {
            $this->masterModel->deleteStockLocation($id);
            return Response::success(['id' => $id], "Stock location deleted.");
        }
        return Response::error("Invalid request", 400);
    }

    private function handleRecipes(string $method, ?string $id, array $params, array $body) {
        if ($method === 'GET') {
            if ($id) {
                $recipe = $this->masterModel->getRecipeById($id);
                return $recipe ? Response::success($recipe) : Response::notFound();
            }
            return Response::success($this->masterModel->getRecipes($params['status'] ?? null));
        }
        if ($method === 'POST' || $method === 'PUT' || $method === 'PATCH') {
            if ($id) $body['id'] = $id;
            return Response::success($this->masterModel->saveRecipe($body));
        }
        if ($method === 'DELETE' && $id) {
            $this->masterModel->deleteRecipe($id);
            return Response::success(['id' => $id], "Recipe deleted.");
        }
        return Response::error("Invalid request", 400);
    }

    private function handleCategories(string $method, ?string $id, array $params, array $body) {
        if ($method === 'GET') {
            if ($id) {
                $item = $this->masterModel->getCategoryById($id);
                return $item ? Response::success($item) : Response::notFound("Category not found.");
            }
            $type = $params['type'] ?? null;
            return Response::success($this->masterModel->getCategories($type));
        }
        if ($method === 'POST') {
            return Response::success($this->masterModel->saveCategory($body), "Category created.", 201);
        }
        if ($method === 'PUT' || $method === 'PATCH') {
            if ($id) $body['id'] = $id;
            return Response::success($this->masterModel->saveCategory($body), "Category updated.");
        }
        if ($method === 'DELETE' && $id) {
            $this->masterModel->deleteCategory($id);
            return Response::success(['id' => $id], "Category deleted.");
        }
        return Response::error("Method not allowed", 405);
    }

    private function handlePaymentTerms(string $method, ?string $id, array $params, array $body) {
        if ($method === 'GET') {
            if ($id) {
                $item = $this->masterModel->getPaymentTermById($id);
                return $item ? Response::success($item) : Response::notFound("Payment term not found.");
            }
            return Response::success($this->masterModel->getPaymentTerms());
        }
        if ($method === 'POST') {
            return Response::success($this->masterModel->savePaymentTerm($body), "Payment term created.", 201);
        }
        if ($method === 'PUT' || $method === 'PATCH') {
            if ($id) $body['id'] = $id;
            return Response::success($this->masterModel->savePaymentTerm($body), "Payment term updated.");
        }
        if ($method === 'DELETE' && $id) {
            $this->masterModel->deletePaymentTerm($id);
            return Response::success(['id' => $id], "Payment term deleted.");
        }
        return Response::error("Method not allowed", 405);
    }
}
