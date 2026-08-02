<?php
// src/Controllers/IngredientController.php
// CRUD for ingredients, plus "get all foods that use this ingredient".

namespace App\Controllers;

use PDO;
use PDOException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class IngredientController
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // GET /ingredients
    public function index(Request $request, Response $response): Response
    {
        try {
            $stmt = $this->db->query("SELECT * FROM ingredients ORDER BY ingredient_id");
            $response->getBody()->write(json_encode(['data' => $stmt->fetchAll()]));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (PDOException $e) {
            return $this->serverError($response, $e);
        }
    }

    // GET /ingredients/{id}
    public function show(Request $request, Response $response, array $args): Response
    {
        try {
            $stmt = $this->db->prepare("SELECT * FROM ingredients WHERE ingredient_id = :id");
            $stmt->execute(['id' => (int)$args['id']]);
            $row = $stmt->fetch();

            if (!$row) {
                return $this->notFound($response, 'Ingredient not found');
            }

            $response->getBody()->write(json_encode(['data' => $row]));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (PDOException $e) {
            return $this->serverError($response, $e);
        }
    }

    // POST /ingredients
    // Body: { ingredient_id, ingredient_name }
    public function create(Request $request, Response $response): Response
    {
        try {
            $data = json_decode((string)$request->getBody(), true) ?? [];

            if (empty($data['ingredient_id']) || empty($data['ingredient_name'])) {
                return $this->badRequest($response, 'ingredient_id and ingredient_name are required');
            }

            $stmt = $this->db->prepare("INSERT INTO ingredients (ingredient_id, ingredient_name) VALUES (:id, :name)");
            $stmt->execute(['id' => $data['ingredient_id'], 'name' => $data['ingredient_name']]);

            $response->getBody()->write(json_encode(['message' => 'Ingredient created successfully']));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(201);
        } catch (PDOException $e) {
            return $this->serverError($response, $e);
        }
    }

    // PUT /ingredients/{id}
    // Body: { ingredient_name }
    public function update(Request $request, Response $response, array $args): Response
    {
        try {
            $id   = (int)$args['id'];
            $data = json_decode((string)$request->getBody(), true) ?? [];

            $check = $this->db->prepare("SELECT ingredient_id FROM ingredients WHERE ingredient_id = :id");
            $check->execute(['id' => $id]);
            if (!$check->fetch()) {
                return $this->notFound($response, 'Ingredient not found');
            }

            if (empty($data['ingredient_name'])) {
                return $this->badRequest($response, 'ingredient_name is required');
            }

            $stmt = $this->db->prepare("UPDATE ingredients SET ingredient_name = :name WHERE ingredient_id = :id");
            $stmt->execute(['name' => $data['ingredient_name'], 'id' => $id]);

            $response->getBody()->write(json_encode(['message' => 'Ingredient updated successfully']));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (PDOException $e) {
            return $this->serverError($response, $e);
        }
    }

    // DELETE /ingredients/{id}
    public function delete(Request $request, Response $response, array $args): Response
    {
        try {
            $id = (int)$args['id'];

            $check = $this->db->prepare("SELECT ingredient_id FROM ingredients WHERE ingredient_id = :id");
            $check->execute(['id' => $id]);
            if (!$check->fetch()) {
                return $this->notFound($response, 'Ingredient not found');
            }

            $stmt = $this->db->prepare("DELETE FROM ingredients WHERE ingredient_id = :id");
            $stmt->execute(['id' => $id]);

            $response->getBody()->write(json_encode(['message' => 'Ingredient deleted successfully']));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (PDOException $e) {
            // Will trigger if a food still uses this ingredient (ON DELETE RESTRICT)
            return $this->serverError($response, $e);
        }
    }

    // GET /ingredients/{id}/foods - all foods that use this ingredient
    public function getFoodsByIngredient(Request $request, Response $response, array $args): Response
    {
        try {
            $id = (int)$args['id'];

            $check = $this->db->prepare("SELECT ingredient_id, ingredient_name FROM ingredients WHERE ingredient_id = :id");
            $check->execute(['id' => $id]);
            $ingredient = $check->fetch();
            if (!$ingredient) {
                return $this->notFound($response, 'Ingredient not found');
            }

            $stmt = $this->db->prepare("
                SELECT f.food_id, f.food_name, c.category_name, o.origin_name, f.instructions
                FROM food_ingredients fi
                JOIN foods f ON f.food_id = fi.food_id
                JOIN categories c ON c.category_id = f.category_id
                JOIN origins o ON o.origin_id = f.origin_id
                WHERE fi.ingredient_id = :id
                ORDER BY f.food_name
            ");
            $stmt->execute(['id' => $id]);
            $foods = $stmt->fetchAll();

            $response->getBody()->write(json_encode([
                'ingredient_id'   => $ingredient['ingredient_id'],
                'ingredient_name' => $ingredient['ingredient_name'],
                'foods'           => $foods
            ]));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (PDOException $e) {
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
