<?php
namespace App\Controllers\Admin;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class CategoryAdminController extends AdminBaseController
{
    public function index(): Response
    {
        $rows = $this->db->query("SELECT * FROM categories ORDER BY id DESC")->fetchAll();

        $html = $this->views->render('admin/categories/index', [
            'categories' => $rows
        ]);

        return new Response($html);
    }

    public function create(): Response
    {
        $html = $this->views->render('admin/categories/create');
        return new Response($html);
    }

    public function store(Request $req): Response
    {
        $name = trim($req->request->get('name'));
        $slug = strtolower(str_replace(' ', '-', $name));

        $stmt = $this->db->prepare("INSERT INTO categories (name, slug) VALUES (?, ?)");
        $stmt->execute([$name, $slug]);

        return new Response('', 302, ['Location' => '/admin/categories']);
    }

    public function delete(Request $req): Response
    {
        $id = (int)$req->request->get('id');

        $stmt = $this->db->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->execute([$id]);

        return new Response('', 302, ['Location' => '/admin/categories']);
    }
}

