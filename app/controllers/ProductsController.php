<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Product;
use Phalcon\Http\Response;
use Phalcon\Mvc\Dispatcher;

class ProductsController extends ControllerBase
{
    public function beforeExecuteRoute(Dispatcher $dispatcher): bool
    {
        return $this->requireApiToken();
    }

    protected function requireApiToken(): bool
    {
        $header = $this->request->getHeader('Authorization');
        if (!$header || !preg_match('/Bearer\s+(.+)/i', $header, $matches)) {
            $this->sendError('Authentication token required', 401);
            return false;
        }

        if ($matches[1] !== $this->config->apiToken) {
            $this->sendError('Invalid authentication token', 401);
            return false;
        }

        return true;
    }

    public function listAction(): Response
    {
        $page = max(1, (int) $this->request->getQuery('page', 'int', 1));
        $limit = (int) $this->request->getQuery('limit', 'int', $this->config->pagination->default_limit);
        $limit = max(1, min($limit, (int) $this->config->pagination->max_limit));

        $categoryRaw = $this->request->getQuery('category');
        $category = $categoryRaw !== null ? trim((string) $categoryRaw) : null;
        $availableParam = $this->request->getQuery('available');
        $availableFilter = $this->normalizeAvailableFilter($availableParam);

        [$conditions, $bind] = $this->buildConditions($category, $availableFilter);

        $findArgs = [
            'order'  => 'id DESC',
            'limit'  => $limit,
            'offset' => ($page - 1) * $limit,
        ];
        $countArgs = [];

        if ($conditions !== null) {
            $findArgs['conditions'] = $conditions;
            $findArgs['bind'] = $bind;
            $countArgs['conditions'] = $conditions;
            $countArgs['bind'] = $bind;
        }

        $products = Product::find($findArgs);
        $total = Product::count($countArgs);

        $items = array_map([$this, 'formatProduct'], $products->toArray());

        $availableSum = (float) Product::sum([
            'column'     => 'price',
            'conditions' => 'available > 0',
        ]);

        return $this->sendJson([
            'items' => $items,
            'pagination' => [
                'page'  => $page,
                'limit' => $limit,
                'total' => (int) $total,
            ],
            'summary' => [
                'availableValue' => round($availableSum, 2),
            ],
        ]);
    }

    public function showAction(int $id): Response
    {
        $product = Product::findFirst([
            'conditions' => 'id = :id:',
            'bind'       => ['id' => $id],
        ]);

        if (!$product) {
            return $this->sendError('Product not found', 404);
        }

        return $this->sendJson($this->formatProduct($product->toArray()));
    }

    public function createAction(): Response
    {
        $payload = $this->getPayload();
        $errors = $this->validatePayload($payload);

        if ($errors !== []) {
            return $this->sendError('Validation failed', 422, $errors);
        }

        $product = new Product();
        $product->assign(
            [
                'name'      => $payload['name'],
                'price'     => (float) $payload['price'],
                'category'  => $payload['category'],
                'available' => (int) $payload['available'],
            ],
            ['name', 'price', 'category', 'available']
        );

        // Задаём даты до save(): валидация модели выполняется до beforeCreate(), иначе NOT NULL поля дают ошибку
        $now = date('Y-m-d H:i:s');
        $product->created_at = $now;
        $product->updated_at = $now;

        if (!$product->save()) {
            return $this->sendError('Unable to create product', 500, $this->extractModelErrors($product));
        }

        return $this->sendJson($this->formatProduct($product->toArray()), 201);
    }

    public function updateAction(int $id): Response
    {
        $product = Product::findFirst([
            'conditions' => 'id = :id:',
            'bind'       => ['id' => $id],
        ]);

        if (!$product) {
            return $this->sendError('Product not found', 404);
        }

        $payload = $this->getPayload();
        $errors = $this->validatePayload($payload);

        if ($errors !== []) {
            return $this->sendError('Validation failed', 422, $errors);
        }

        $product->assign(
            [
                'name'      => $payload['name'],
                'price'     => (float) $payload['price'],
                'category'  => $payload['category'],
                'available' => (int) $payload['available'],
            ],
            ['name', 'price', 'category', 'available']
        );

        if (!$product->update()) {
            return $this->sendError('Unable to update product', 500, $this->extractModelErrors($product));
        }

        return $this->sendJson($this->formatProduct($product->toArray()));
    }

    public function deleteAction(int $id): Response
    {
        $product = Product::findFirst([
            'conditions' => 'id = :id:',
            'bind'       => ['id' => $id],
        ]);

        if (!$product) {
            return $this->sendError('Product not found', 404);
        }

        if (!$product->delete()) {
            return $this->sendError('Unable to delete product', 500, $this->extractModelErrors($product));
        }

        $this->response->setStatusCode(204, 'No Content');
        return $this->response;
    }

    private function getPayload(): array
    {
        $data = $this->request->getJsonRawBody(true);
        if (!is_array($data)) {
            $data = $this->request->getPost();
            if (!is_array($data)) {
                return [];
            }
        }

        return [
            'name'      => isset($data['name']) ? trim((string) $data['name']) : '',
            'price'     => $data['price'] ?? null,
            'category'  => isset($data['category']) ? trim((string) $data['category']) : '',
            'available' => array_key_exists('available', $data) ? (int) $data['available'] : 0,
        ];
    }

    private function validatePayload(array $payload): array
    {
        $errors = [];

        $name = trim((string) ($payload['name'] ?? ''));
        if ($name === '') {
            $errors['name'][] = 'Product name is required';
        }

        $category = trim((string) ($payload['category'] ?? ''));
        if ($category === '') {
            $errors['category'][] = 'Category slug is required';
        }
        if ($category !== '' && strlen($category) > 100) {
            $errors['category'][] = 'Category slug must be shorter than 100 characters';
        }

        $price = $payload['price'] ?? null;
        if ($price === null || $price === '') {
            $errors['price'][] = 'Price is required';
        } elseif (!is_numeric($price)) {
            $errors['price'][] = 'Price must be a valid number';
        } elseif ((float) $price < 0) {
            $errors['price'][] = 'Price must be zero or positive';
        }

        $available = $payload['available'] ?? 0;
        if (!is_numeric($available) || (int) $available < 0) {
            $errors['available'][] = 'Available quantity must be a non-negative number';
        }

        return $errors;
    }

    private function normalizeAvailableFilter(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_numeric($value)) {
            $n = (int) $value;
            if ($n === 0 || $n === 1) {
                return $n;
            }
        }
        if (is_string($value)) {
            $v = strtolower(trim($value));
            if ($v === '0') {
                return 0;
            }
            if ($v === '1') {
                return 1;
            }
        }
        return null;
    }

    private function buildConditions(?string $category, ?int $availableFilter): array
    {
        $conditions = [];
        $bind = [];

        if ($category !== null && $category !== '') {
            $conditions[] = 'category = :category:';
            $bind['category'] = $category;
        }

        if ($availableFilter !== null) {
            if ($availableFilter === 0) {
                $conditions[] = 'available = 0';
            } else {
                $conditions[] = 'available > 0';
            }
        }

        if ($conditions === []) {
            return [null, []];
        }

        return [implode(' AND ', $conditions), $bind];
    }

    private function formatProduct(array $record): array
    {
        return [
            'id'        => (int) ($record['id'] ?? 0),
            'name'      => $record['name'] ?? '',
            'price'     => isset($record['price']) ? (float) $record['price'] : 0.0,
            'category'  => $record['category'] ?? '',
            'available' => isset($record['available']) ? (int) $record['available'] : 0,
            'createdAt' => $record['created_at'] ?? null,
            'updatedAt' => $record['updated_at'] ?? null,
        ];
    }

    /**
     * @param Product $model
     * @return array<string,array<int,string>>
     */
    private function extractModelErrors(Product $model): array
    {
        $messages = $model->getMessages();
        $errors = [];

        foreach ($messages as $message) {
            $field = $message->getField();
            $errors[$field][] = $message->getMessage();
        }

        return $errors;
    }
}
