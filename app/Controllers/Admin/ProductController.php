<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Upload;
use App\Core\Validator;
use App\Models\Category;
use App\Models\Product;

/**
 * Admin-only product management. Every action re-checks the admin role
 * server-side; every state change is a CSRF-protected POST.
 */
class ProductController extends Controller
{
    private const RULES = [
        'name'        => ['required', 'max:150'],
        'category_id' => ['required', 'int'],
        'price'       => ['required', 'numeric'],
        'stock_qty'   => ['required', 'int'],
        'description' => ['max:2000'],
    ];

    public function index(): void
    {
        Auth::requireAdmin();

        $this->render('admin/products/index', [
            'title'    => 'Manage products',
            'products' => Product::allForAdmin(),
        ]);
    }

    public function create(): void
    {
        Auth::requireAdmin();

        $this->render('admin/products/create', [
            'title'      => 'Add product',
            'categories' => Category::all(),
            'errors'     => [],
        ]);
    }

    public function store(): void
    {
        Auth::requireAdmin();
        Csrf::requireValid();

        [$errors, $image] = $this->validateWithImage();

        if ($errors !== []) {
            flash_old($_POST);
            $this->render('admin/products/create', [
                'title'      => 'Add product',
                'categories' => Category::all(),
                'errors'     => $errors,
            ]);

            return;
        }

        Product::create($this->payload($image));

        flash('success', 'Product added to the catalog.');
        redirect('/admin/products');
    }

    public function edit(string $id): void
    {
        Auth::requireAdmin();

        $product = Product::find((int) $id);
        if ($product === null) {
            http_response_code(404);
            $this->render('errors/404', ['title' => 'Product not found']);

            return;
        }

        $this->render('admin/products/edit', [
            'title'      => 'Edit product',
            'product'    => $product,
            'categories' => Category::all(),
            'errors'     => [],
        ]);
    }

    public function update(string $id): void
    {
        Auth::requireAdmin();
        Csrf::requireValid();

        $product = Product::find((int) $id);
        if ($product === null) {
            http_response_code(404);
            $this->render('errors/404', ['title' => 'Product not found']);

            return;
        }

        [$errors, $image] = $this->validateWithImage();

        if ($errors !== []) {
            flash_old($_POST);
            $this->render('admin/products/edit', [
                'title'      => 'Edit product',
                'product'    => $product,
                'categories' => Category::all(),
                'errors'     => $errors,
            ]);

            return;
        }

        Product::update((int) $id, $this->payload($image));

        flash('success', 'Product updated.');
        redirect('/admin/products');
    }

    public function destroy(string $id): void
    {
        Auth::requireAdmin();
        Csrf::requireValid();

        Product::softDelete((int) $id);

        flash('success', 'Product removed from the catalog. Existing orders keep their history.');
        redirect('/admin/products');
    }

    public function restore(string $id): void
    {
        Auth::requireAdmin();
        Csrf::requireValid();

        Product::restore((int) $id);

        flash('success', 'Product restored to the catalog.');
        redirect('/admin/products');
    }

    /** @return array{0: array, 1: ?string} [$errors, $imageFilename] */
    private function validateWithImage(): array
    {
        $errors = Validator::check($_POST, self::RULES);

        if (!isset($errors['price']) && (float) ($_POST['price'] ?? 0) <= 0) {
            $errors['price'] = 'Price must be greater than zero.';
        }
        if (!isset($errors['stock_qty']) && (int) ($_POST['stock_qty'] ?? -1) < 0) {
            $errors['stock_qty'] = 'Stock cannot be negative.';
        }
        if (!isset($errors['category_id']) && Category::find((int) ($_POST['category_id'] ?? 0)) === null) {
            $errors['category_id'] = 'Please choose a valid category.';
        }

        $image = null;
        if (!empty($_FILES['image']['name'])) {
            try {
                $image = Upload::image($_FILES['image']);
            } catch (\InvalidArgumentException $e) {
                $errors['image'] = $e->getMessage();
            }
        }

        return [$errors, $image];
    }

    private function payload(?string $image): array
    {
        return [
            'category_id'    => (int) $_POST['category_id'],
            'name'           => trim((string) $_POST['name']),
            'description'    => trim((string) ($_POST['description'] ?? '')),
            'price'          => (float) $_POST['price'],
            'stock_qty'      => (int) $_POST['stock_qty'],
            'image_filename' => $image,
        ];
    }
}
