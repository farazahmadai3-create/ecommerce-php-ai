<?php

namespace App\Controllers\Admin;

use Gumlet\ImageResize;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class ProductAdminController extends AdminBaseController
{
    public function index(): Response
    {
        $rows = $this->db->query("
            SELECT p.*, c.name AS category_name
            FROM products p
            LEFT JOIN categories c ON c.id = p.category_id
            ORDER BY p.id DESC
        ")->fetchAll();

        return new Response(
            $this->views->render('admin/products/index', ['products' => $rows])
        );
    }

    public function create(): Response
    {
        $categories = $this->db->query("SELECT id, name FROM categories ORDER BY name")->fetchAll();
        return new Response(
            $this->views->render('admin/products/create', ['categories' => $categories])
        );
    }

    public function store(Request $req): Response
{
    $name        = trim($req->request->get('name'));
    $slug        = strtolower(str_replace(' ', '-', $name));
    $price       = (float)$req->request->get('price');
    $stock       = (int)$req->request->get('stock', 0);
    $category_id = (int)$req->request->get('category_id');
    $description = trim($req->request->get('description'));

    // ✅ SKU FIX (auto generate if empty)
    $sku = trim((string)$req->request->get('sku'));
    if ($sku === '') {
        $sku = 'SKU-' . strtoupper(bin2hex(random_bytes(4)));
    }

    // ✅ Thumbnail upload
    $file = $req->files->get('thumbnail');
    $filename = null;

    if ($file && $file->isValid()) {
        $ext      = pathinfo($file->getClientOriginalName(), PATHINFO_EXTENSION);
        $filename = uniqid('img_') . '.' . $ext;
        $file->move(PUBLIC_PATH . '/uploads/', $filename);

        $img = new ImageResize(PUBLIC_PATH . '/uploads/' . $filename);
        $img->resizeToHeight(400);
        $img->save(PUBLIC_PATH . '/uploads/' . $filename);
    }

    // ✅ INSERT SKU ALSO
    $stmt = $this->db->prepare("
        INSERT INTO products 
            (name, slug, price, stock, category_id, description, thumbnail, sku, created_at, updated_at)
        VALUES 
            (:name, :slug, :price, :stock, :category_id, :description, :thumbnail, :sku, NOW(), NOW())
    ");

    $stmt->execute([
        'name'        => $name,
        'slug'        => $slug,
        'price'       => $price,
        'stock'       => $stock,
        'category_id' => $category_id,
        'description' => $description,
        'thumbnail'   => $filename,
        'sku'         => $sku,   // ✅ THIS FIXES THE ERROR
    ]);

    return new Response('', 302, ['Location' => '/admin/products']);
}


    public function edit(Request $req, array $vars): Response
    {
        $id = (int)$vars['id'];

        $stmt = $this->db->prepare("SELECT * FROM products WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $product = $stmt->fetch();

        if (!$product) return new Response('Not found', 404);

        $categories = $this->db->query("SELECT id, name FROM categories ORDER BY name")->fetchAll();

        return new Response(
            $this->views->render('admin/products/edit', [
                'product'    => $product,
                'categories' => $categories
            ])
        );
    }

    public function update(Request $req, array $vars): Response
    {
        $id = (int)$vars['id'];

        $stmt = $this->db->prepare("SELECT * FROM products WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $product = $stmt->fetch();
        if (!$product) return new Response('Not found', 404);

        $name        = trim($req->request->get('name'));
        $slug        = strtolower(str_replace(' ', '-', $name));
        $price       = (float)$req->request->get('price');
        $stock       = (int)$req->request->get('stock', 0);
        $category_id = (int)$req->request->get('category_id');
        $description = trim($req->request->get('description'));

        $filename = $product['thumbnail'];

        $file = $req->files->get('thumbnail');
        if ($file && $file->isValid()) {

            if (!empty($filename) && file_exists(PUBLIC_PATH . '/uploads/' . $filename)) {
                @unlink(PUBLIC_PATH . '/uploads/' . $filename);
            }

            $ext      = pathinfo($file->getClientOriginalName(), PATHINFO_EXTENSION);
            $filename = uniqid('img_') . '.' . $ext;
            $file->move(PUBLIC_PATH . '/uploads/', $filename);

            $img = new ImageResize(PUBLIC_PATH . '/uploads/' . $filename);
            $img->resizeToHeight(400);
            $img->save(PUBLIC_PATH . '/uploads/' . $filename);
        }

        $upd = $this->db->prepare("
            UPDATE products
            SET name=:name, slug=:slug, price=:price, stock=:stock, category_id=:category_id,
                description=:description, thumbnail=:thumbnail, updated_at=NOW()
            WHERE id=:id
        ");
        $upd->execute([
            'name'        => $name,
            'slug'        => $slug,
            'price'       => $price,
            'stock'       => $stock,
            'category_id' => $category_id,
            'description' => $description,
            'thumbnail'   => $filename,
            'id'          => $id
        ]);

        return new Response('', 302, ['Location' => '/admin/products']);
    }

    public function destroy(Request $req, array $vars): Response
    {
        $id = (int)$vars['id'];

        $stmt = $this->db->prepare("SELECT thumbnail FROM products WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        $del = $this->db->prepare("DELETE FROM products WHERE id = :id");
        $del->execute(['id' => $id]);

        if ($row && !empty($row['thumbnail'])) {
            $path = PUBLIC_PATH . '/uploads/' . $row['thumbnail'];
            if (is_file($path)) @unlink($path);
        }

        return new Response('', 302, ['Location' => '/admin/products']);
    }

    public function importForm(): Response
    {
        return new Response(
            $this->views->render('admin/products/import')
        );
    }

    public function import(Request $req): Response
    {
        $file = $req->files->get('csv');
        if (!$file || !$file->isValid()) {
            return new Response('Invalid file', 400);
        }

        $path = $file->getRealPath();

        $this->db->beginTransaction();
        try {
            $fh = fopen($path, 'r');
            if (!$fh) throw new \RuntimeException('Cannot open CSV');

            $header = fgetcsv($fh);
            if (!$header) throw new \RuntimeException('Empty CSV');

            $map = [];
            foreach ($header as $i => $col) {
                $map[strtolower(trim($col))] = $i;
            }

            $required = ['name', 'price', 'stock', 'category_id'];
            foreach ($required as $col) {
                if (!isset($map[$col])) {
                    throw new \RuntimeException("Missing column: $col");
                }
            }

            $ins = $this->db->prepare("
              INSERT INTO products (name, slug, price, stock, category_id, description, created_at, updated_at)
              VALUES (:name, :slug, :price, :stock, :category_id, :description, NOW(), NOW())
            ");

            while (($row = fgetcsv($fh)) !== false) {
                if (!count(array_filter($row))) continue;

                $name  = trim($row[$map['name']]);
                $slug  = isset($map['slug']) ? trim($row[$map['slug']]) : strtolower(str_replace(' ', '-', $name));
                $price = (float)$row[$map['price']];
                $stock = (int)$row[$map['stock']];
                $catId = (int)$row[$map['category_id']];
                $desc  = $map['description'] ?? '';

                if ($name === '' || $price < 0 || $stock < 0) continue;

                $ins->execute([
                    'name'        => $name,
                    'slug'        => $slug,
                    'price'       => $price,
                    'stock'       => $stock,
                    'category_id' => $catId,
                    'description' => $desc
                ]);
            }

            fclose($fh);
            $this->db->commit();

            return new Response('', 302, ['Location' => '/admin/products']);
        } catch (\Throwable $e) {
            $this->db->rollBack();
            return new Response('Import failed', 500);
        }
    }
}
