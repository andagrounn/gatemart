<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Category;
use App\Models\Product;

class CatalogController extends Controller
{
    private const PER_PAGE = 9;

    /** Read and sanitize catalog filters from a query-string array. */
    private function filters(array $query): array
    {
        $filters = [];

        $q = trim((string) ($query['q'] ?? ''));
        if ($q !== '' && mb_strlen($q) <= 100) {
            $filters['q'] = $q;
        }

        $categoryId = filter_var($query['category_id'] ?? null, FILTER_VALIDATE_INT);
        if ($categoryId !== false && $categoryId !== null && $categoryId > 0) {
            $filters['category_id'] = $categoryId;
        }

        foreach (['min_price', 'max_price'] as $key) {
            $value = filter_var($query[$key] ?? null, FILTER_VALIDATE_FLOAT);
            if ($value !== false && $value !== null && $value >= 0) {
                $filters[$key] = $value;
            }
        }

        return $filters;
    }

    public function index(): void
    {
        $filters = $this->filters($_GET);
        $page = max(1, (int) filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT));

        $result = Product::paginate($filters, $page, self::PER_PAGE);

        $this->render('catalog/index', [
            'title'      => 'Shop',
            'products'   => $result['items'],
            'total'      => $result['total'],
            'page'       => $page,
            'pages'      => (int) ceil($result['total'] / self::PER_PAGE),
            'filters'    => $filters,
            'categories' => Category::all(),
        ]);
    }

    public function show(string $id): void
    {
        $product = Product::find((int) $id);

        if ($product === null || (int) $product['is_active'] !== 1) {
            http_response_code(404);
            $this->render('errors/404', ['title' => 'Product not found']);

            return;
        }

        $this->render('catalog/show', [
            'title'   => $product['name'],
            'product' => $product,
        ]);
    }

    /**
     * Enhancement: live search endpoint used by the Fetch API frontend.
     * Returns the filtered catalog as JSON.
     */
    public function searchApi(): void
    {
        $filters = $this->filters($_GET);
        $page = max(1, (int) filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT));

        $result = Product::paginate($filters, $page, self::PER_PAGE);

        $this->json([
            'items' => array_map(static fn (array $p): array => [
                'id'            => (int) $p['id'],
                'name'          => $p['name'],
                'price'         => (float) $p['price'],
                'stock_qty'     => (int) $p['stock_qty'],
                'category_name' => $p['category_name'] ?? '',
                'image'         => $p['image_filename'] ? url('uploads/' . $p['image_filename']) : null,
                'url'           => url('/products/' . (int) $p['id']),
            ], $result['items']),
            'total' => $result['total'],
            'page'  => $page,
            'pages' => (int) ceil($result['total'] / self::PER_PAGE),
        ]);
    }
}
