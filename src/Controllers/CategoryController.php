<?php
// src/Controllers/CategoryController.php
// Simple CRUD for the categories table.

namespace App\Controllers;

use PDO;
use PDOException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class CategoryController
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // GET /categories
    public function index(Request $request, Response $response): Response
    {
        try {
            $stmt = $this->db->query("SELECT * FROM categories ORDER BY category_id");
            $response->getBody()->write(json_encode(['data' => $stmt->fetchAll()]));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (PDOException $e) {
            return $this->serverError($response, $e);
        }
    }

    // GET /categories/{id}
    public function show(Request $request, Response $response, array $args): Response
    {
        try {
            $stmt = $this->db->prepare("SELECT * FROM categories WHERE category_id = :id");
            $stmt->execute(['id' => (int)$args['id']]);
            $row = $stmt->fetch();

            if (!$row) {
                return $this->notFound($response, 'Category not found');
            }

            $response->getBody()->write(json_encode(['data' => $row]));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (PDOException $e) {
            return $this->serverError($response, $e);
        }
    }

    // POST /categories
    // Body: { category_id, category_name }
    public function create(Request $request, Response $response): Response
    {
        try {
            $data = json_decode((string)$request->getBody(), true) ?? [];

            if (empty($data['category_id']) || empty($data['category_name'])) {
                return $this->badRequest($response, 'category_id and category_name are required');
            }

            $stmt = $this->db->prepare("INSERT INTO categories (category_id, category_name) VALUES (:id, :name)");
            $stmt->execute(['id' => $data['category_id'], 'name' => $data['category_name']]);

            $response->getBody()->write(json_encode(['message' => 'Category created successfully']));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(201);
        } catch (PDOException $e) {
            return $this->serverError($response, $e);
        }
    }

    // PUT /categories/{id}
    // Body: { category_name }
    public function update(Request $request, Response $response, array $args): Response
    {
        try {
            $id   = (int)$args['id'];
            $data = json_decode((string)$request->getBody(), true) ?? [];

            $check = $this->db->prepare("SELECT category_id FROM categories WHERE category_id = :id");
            $check->execute(['id' => $id]);
            if (!$check->fetch()) {
                return $this->notFound($response, 'Category not found');
            }

            if (empty($data['category_name'])) {
                return $this->badRequest($response, 'category_name is required');
            }

            $stmt = $this->db->prepare("UPDATE categories SET category_name = :name WHERE category_id = :id");
            $stmt->execute(['name' => $data['category_name'], 'id' => $id]);

            $response->getBody()->write(json_encode(['message' => 'Category updated successfully']));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (PDOException $e) {
            return $this->serverError($response, $e);
        }
    }

    // DELETE /categories/{id}
    public function delete(Request $request, Response $response, array $args): Response
    {
        try {
            $id = (int)$args['id'];

            $check = $this->db->prepare("SELECT category_id FROM categories WHERE category_id = :id");
            $check->execute(['id' => $id]);
            if (!$check->fetch()) {
                return $this->notFound($response, 'Category not found');
            }

            $stmt = $this->db->prepare("DELETE FROM categories WHERE category_id = :id");
            $stmt->execute(['id' => $id]);

            $response->getBody()->write(json_encode(['message' => 'Category deleted successfully']));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (PDOException $e) {
            // Will trigger if foods still reference this category (ON DELETE RESTRICT)
            return $this->serverError($response, $e);
        }
    }

    private function notFound(Response $response, string $message): Response
    {
        $response->getBody()->write(json_encode(['status' => 404, 'error' => $message]));
        return $response->withHeader('Content-Type', 'application/json')->withStatus(404);
    }

    private function badRequest(Response $response, string $message): Response
    {
        $response->getBody()->write(json_encode(['status' => 400, 'error' => $message]));
        return $response->withHeader('Content-Type', 'application/json')->withStatus(400);
    }

    private function serverError(Response $response, PDOException $e): Response
    {
        $response->getBody()->write(json_encode([
            'status'  => 500,
            'error'   => 'Server error',
            'details' => $e->getMessage()
        ]));
        return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
    }
}
