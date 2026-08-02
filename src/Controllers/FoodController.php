<?php
// src/Controllers/FoodController.php
// CRUD for foods, plus food <-> ingredient relationship endpoints.
// Every "get food" response resolves category_id/origin_id into
// readable names and attaches the full ingredient list.

namespace App\Controllers;

use PDO;
use PDOException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class FoodController
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // Base SELECT that resolves category_name and origin_name via JOINs
    private function baseSelect(): string
    {
        return "
            SELECT f.food_id, f.food_name, c.category_name, o.origin_name, f.instructions
            FROM foods f
            JOIN categories c ON c.category_id = f.category_id
            JOIN origins o ON o.origin_id = f.origin_id
        ";
    }

    // Attaches the list of ingredients (id + name) to a single food row
    private function attachIngredients(array $food): array
    {
        $stmt = $this->db->prepare("
            SELECT i.ingredient_id, i.ingredient_name
            FROM food_ingredients fi
            JOIN ingredients i ON i.ingredient_id = fi.ingredient_id
            WHERE fi.food_id = :food_id
            ORDER BY i.ingredient_name
        ");
        $stmt->execute(['food_id' => $food['food_id']]);
        $food['ingredients'] = $stmt->fetchAll();
        return $food;
    }

    // GET /foods
    public function index(Request $request, Response $response): Response
    {
        try {
            $stmt  = $this->db->query($this->baseSelect() . " ORDER BY f.food_id");
            $foods = $stmt->fetchAll();
            $foods = array_map([$this, 'attachIngredients'], $foods);

            $response->getBody()->write(json_encode(['data' => $foods]));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (PDOException $e) {
            return $this->serverError($response, $e);
        }
    }

    // GET /foods/{id}
    public function show(Request $request, Response $response, array $args): Response
    {
        try {
            $id = (int)$args['id'];

            $stmt = $this->db->prepare($this->baseSelect() . " WHERE f.food_id = :id");
            $stmt->execute(['id' => $id]);
            $food = $stmt->fetch();

            if (!$food) {
                return $this->notFound($response, 'Food not found');
            }

            $food = $this->attachIngredients($food);

            $response->getBody()->write(json_encode(['data' => $food]));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (PDOException $e) {
            return $this->serverError($response, $e);
        }
    }

    // GET /foods/search/{name} - partial, case-insensitive match on food_name
    // e.g. /api/foods/search/dinengdeng also matches "Dinengdeng"
    public function searchByName(Request $request, Response $response, array $args): Response
    {
        try {
            $term = trim($args['name']);

            if ($term === '') {
                return $this->badRequest($response, 'Search term cannot be empty');
            }

            $stmt = $this->db->prepare($this->baseSelect() . " WHERE f.food_name LIKE :term ORDER BY f.food_name");
            $stmt->execute(['term' => '%' . $term . '%']);
            $foods = $stmt->fetchAll();
            $foods = array_map([$this, 'attachIngredients'], $foods);

            $response->getBody()->write(json_encode([
                'query' => $term,
                'count' => count($foods),
                'data'  => $foods
            ]));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (PDOException $e) {
            return $this->serverError($response, $e);
        }
    }

    // POST /foods
    // Body: { food_id, food_name, category_id, origin_id, instructions, ingredient_ids?: [] }
    public function create(Request $request, Response $response): Response
    {
        try {
            $data = json_decode((string)$request->getBody(), true) ?? [];

            $required = ['food_id', 'food_name', 'category_id', 'origin_id', 'instructions'];
            foreach ($required as $field) {
                if (!isset($data[$field]) || $data[$field] === '') {
                    return $this->badRequest($response, "Missing required field: {$field}");
                }
            }

            $stmt = $this->db->prepare("
                INSERT INTO foods (food_id, food_name, category_id, origin_id, instructions)
                VALUES (:food_id, :food_name, :category_id, :origin_id, :instructions)
            ");
            $stmt->execute([
                'food_id'      => $data['food_id'],
                'food_name'    => $data['food_name'],
                'category_id'  => $data['category_id'],
                'origin_id'    => $data['origin_id'],
                'instructions' => $data['instructions'],
            ]);

            // Optional: link ingredients immediately on creation
            if (!empty($data['ingredient_ids']) && is_array($data['ingredient_ids'])) {
                $linkStmt = $this->db->prepare("
                    INSERT INTO food_ingredients (food_id, ingredient_id) VALUES (:food_id, :ingredient_id)
                ");
                foreach ($data['ingredient_ids'] as $ingredientId) {
                    $linkStmt->execute([
                        'food_id'       => $data['food_id'],
                        'ingredient_id' => $ingredientId,
                    ]);
                }
            }

            $response->getBody()->write(json_encode([
                'message' => 'Food created successfully',
                'food_id' => $data['food_id']
            ]));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(201);
        } catch (PDOException $e) {
            return $this->serverError($response, $e);
        }
    }

    // PUT /foods/{id}
    // Body: { food_name, category_id, origin_id, instructions }
    public function update(Request $request, Response $response, array $args): Response
    {
        try {
            $id   = (int)$args['id'];
            $data = json_decode((string)$request->getBody(), true) ?? [];

            $check = $this->db->prepare("SELECT food_id FROM foods WHERE food_id = :id");
            $check->execute(['id' => $id]);
            if (!$check->fetch()) {
                return $this->notFound($response, 'Food not found');
            }

            $stmt = $this->db->prepare("
                UPDATE foods
                SET food_name = :food_name,
                    category_id = :category_id,
                    origin_id = :origin_id,
                    instructions = :instructions
                WHERE food_id = :id
            ");
            $stmt->execute([
                'food_name'    => $data['food_name'],
                'category_id'  => $data['category_id'],
                'origin_id'    => $data['origin_id'],
                'instructions' => $data['instructions'],
                'id'           => $id,
            ]);

            $response->getBody()->write(json_encode(['message' => 'Food updated successfully']));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (PDOException $e) {
            return $this->serverError($response, $e);
        }
    }

    // DELETE /foods/{id}
    public function delete(Request $request, Response $response, array $args): Response
    {
        try {
            $id = (int)$args['id'];

            $check = $this->db->prepare("SELECT food_id FROM foods WHERE food_id = :id");
            $check->execute(['id' => $id]);
            if (!$check->fetch()) {
                return $this->notFound($response, 'Food not found');
            }

            // food_ingredients rows are removed automatically via ON DELETE CASCADE
            $stmt = $this->db->prepare("DELETE FROM foods WHERE food_id = :id");
            $stmt->execute(['id' => $id]);

            $response->getBody()->write(json_encode(['message' => 'Food deleted successfully']));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (PDOException $e) {
            return $this->serverError($response, $e);
        }
    }

    // GET /foods/{id}/ingredients - all ingredients used by a food
    public function getIngredients(Request $request, Response $response, array $args): Response
    {
        try {
            $id = (int)$args['id'];

            $check = $this->db->prepare("SELECT food_id, food_name FROM foods WHERE food_id = :id");
            $check->execute(['id' => $id]);
            $food = $check->fetch();
            if (!$food) {
                return $this->notFound($response, 'Food not found');
            }

            $stmt = $this->db->prepare("
                SELECT i.ingredient_id, i.ingredient_name
                FROM food_ingredients fi
                JOIN ingredients i ON i.ingredient_id = fi.ingredient_id
                WHERE fi.food_id = :id
                ORDER BY i.ingredient_name
            ");
            $stmt->execute(['id' => $id]);
            $ingredients = $stmt->fetchAll();

            $response->getBody()->write(json_encode([
                'food_id'     => $food['food_id'],
                'food_name'   => $food['food_name'],
                'ingredients' => $ingredients
            ]));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (PDOException $e) {
            return $this->serverError($response, $e);
        }
    }

    // POST /foods/{id}/ingredients - assign an ingredient to a food
    // Body: { "ingredient_id": 5 }
    public function addIngredient(Request $request, Response $response, array $args): Response
    {
        try {
            $foodId = (int)$args['id'];
            $data   = json_decode((string)$request->getBody(), true) ?? [];

            if (empty($data['ingredient_id'])) {
                return $this->badRequest($response, 'ingredient_id is required');
            }
            $ingredientId = (int)$data['ingredient_id'];

            $foodCheck = $this->db->prepare("SELECT food_id FROM foods WHERE food_id = :id");
            $foodCheck->execute(['id' => $foodId]);
            if (!$foodCheck->fetch()) {
                return $this->notFound($response, 'Food not found');
            }

            $ingCheck = $this->db->prepare("SELECT ingredient_id FROM ingredients WHERE ingredient_id = :id");
            $ingCheck->execute(['id' => $ingredientId]);
            if (!$ingCheck->fetch()) {
                return $this->notFound($response, 'Ingredient not found');
            }

            $dupCheck = $this->db->prepare("
                SELECT 1 FROM food_ingredients WHERE food_id = :food_id AND ingredient_id = :ingredient_id
            ");
            $dupCheck->execute(['food_id' => $foodId, 'ingredient_id' => $ingredientId]);
            if ($dupCheck->fetch()) {
                return $this->badRequest($response, 'This ingredient is already assigned to this food');
            }

            $stmt = $this->db->prepare("
                INSERT INTO food_ingredients (food_id, ingredient_id) VALUES (:food_id, :ingredient_id)
            ");
            $stmt->execute(['food_id' => $foodId, 'ingredient_id' => $ingredientId]);

            $response->getBody()->write(json_encode(['message' => 'Ingredient assigned to food successfully']));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(201);
        } catch (PDOException $e) {
            return $this->serverError($response, $e);
        }
    }

    // DELETE /foods/{id}/ingredients/{ingredient_id} - unassign an ingredient
    public function removeIngredient(Request $request, Response $response, array $args): Response
    {
        try {
            $foodId       = (int)$args['id'];
            $ingredientId = (int)$args['ingredient_id'];

            $stmt = $this->db->prepare("
                DELETE FROM food_ingredients WHERE food_id = :food_id AND ingredient_id = :ingredient_id
            ");
            $stmt->execute(['food_id' => $foodId, 'ingredient_id' => $ingredientId]);

            if ($stmt->rowCount() === 0) {
                return $this->notFound($response, 'That ingredient is not assigned to this food');
            }

            $response->getBody()->write(json_encode(['message' => 'Ingredient removed from food successfully']));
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
