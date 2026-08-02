<?php
// src/Controllers/OriginController.php
// Simple CRUD for the origins table.

namespace App\Controllers;

use PDO;
use PDOException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class OriginController
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // GET /origins
    public function index(Request $request, Response $response): Response
    {
        try {
            $stmt = $this->db->query("SELECT * FROM origins ORDER BY origin_id");
            $response->getBody()->write(json_encode(['data' => $stmt->fetchAll()]));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (PDOException $e) {
            return $this->serverError($response, $e);
        }
    }

    // GET /origins/{id}
    public function show(Request $request, Response $response, array $args): Response
    {
        try {
            $stmt = $this->db->prepare("SELECT * FROM origins WHERE origin_id = :id");
            $stmt->execute(['id' => (int)$args['id']]);
            $row = $stmt->fetch();

            if (!$row) {
                return $this->notFound($response, 'Origin not found');
            }

            $response->getBody()->write(json_encode(['data' => $row]));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (PDOException $e) {
            return $this->serverError($response, $e);
        }
    }

    // POST /origins
    // Body: { origin_id, origin_name }
    public function create(Request $request, Response $response): Response
    {
        try {
            $data = json_decode((string)$request->getBody(), true) ?? [];

            if (empty($data['origin_id']) || empty($data['origin_name'])) {
                return $this->badRequest($response, 'origin_id and origin_name are required');
            }

            $stmt = $this->db->prepare("INSERT INTO origins (origin_id, origin_name) VALUES (:id, :name)");
            $stmt->execute(['id' => $data['origin_id'], 'name' => $data['origin_name']]);

            $response->getBody()->write(json_encode(['message' => 'Origin created successfully']));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(201);
        } catch (PDOException $e) {
            return $this->serverError($response, $e);
        }
    }

    // PUT /origins/{id}
    // Body: { origin_name }
    public function update(Request $request, Response $response, array $args): Response
    {
        try {
            $id   = (int)$args['id'];
            $data = json_decode((string)$request->getBody(), true) ?? [];

            $check = $this->db->prepare("SELECT origin_id FROM origins WHERE origin_id = :id");
            $check->execute(['id' => $id]);
            if (!$check->fetch()) {
                return $this->notFound($response, 'Origin not found');
            }

            if (empty($data['origin_name'])) {
                return $this->badRequest($response, 'origin_name is required');
            }

            $stmt = $this->db->prepare("UPDATE origins SET origin_name = :name WHERE origin_id = :id");
            $stmt->execute(['name' => $data['origin_name'], 'id' => $id]);

            $response->getBody()->write(json_encode(['message' => 'Origin updated successfully']));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (PDOException $e) {
            return $this->serverError($response, $e);
        }
    }

    // DELETE /origins/{id}
    public function delete(Request $request, Response $response, array $args): Response
    {
        try {
            $id = (int)$args['id'];

            $check = $this->db->prepare("SELECT origin_id FROM origins WHERE origin_id = :id");
            $check->execute(['id' => $id]);
            if (!$check->fetch()) {
                return $this->notFound($response, 'Origin not found');
            }

            $stmt = $this->db->prepare("DELETE FROM origins WHERE origin_id = :id");
            $stmt->execute(['id' => $id]);

            $response->getBody()->write(json_encode(['message' => 'Origin deleted successfully']));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (PDOException $e) {
            // Will trigger if foods still reference this origin (ON DELETE RESTRICT)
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
