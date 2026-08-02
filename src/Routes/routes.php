<?php
// src/Routes/routes.php
// Every route in the API lives here. Returns a closure that registers
// routes on the given Slim $app instance, sharing one PDO $db connection.

use Slim\App;
use App\Middleware\AuthMiddleware;
use App\Controllers\AuthController;
use App\Controllers\FoodController;
use App\Controllers\CategoryController;
use App\Controllers\OriginController;
use App\Controllers\IngredientController;

return function (App $app, PDO $db) {

    // ---------------------------------------------------------------
    // PUBLIC ROUTES - no token required
    // ---------------------------------------------------------------

    // Welcome route - simple health check / landing message
    $app->get('/', function ($request, $response) {
        $payload = [
            'message' => 'Welcome to the Secured Filipino Cookbook API',
            'note'    => 'Use a valid Bearer token to access /api endpoints.'
        ];
        $response->getBody()->write(json_encode($payload));
        return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
    });

    $app->post('/api/login', function ($request, $response) {
        return (new AuthController())->login($request, $response);
    });

    // ---------------------------------------------------------------
    // PROTECTED ROUTES - require "Authorization: Bearer <token>"
    // All routes below are prefixed with /api
    // ---------------------------------------------------------------
    $app->group('/api', function ($group) use ($db) {

        // ---------- Categories ----------
        $group->get('/categories', function ($req, $res) use ($db) {
            return (new CategoryController($db))->index($req, $res);
        });
        $group->get('/categories/{id}', function ($req, $res, $args) use ($db) {
            return (new CategoryController($db))->show($req, $res, $args);
        });
        $group->post('/categories', function ($req, $res) use ($db) {
            return (new CategoryController($db))->create($req, $res);
        });
        $group->put('/categories/{id}', function ($req, $res, $args) use ($db) {
            return (new CategoryController($db))->update($req, $res, $args);
        });
        $group->delete('/categories/{id}', function ($req, $res, $args) use ($db) {
            return (new CategoryController($db))->delete($req, $res, $args);
        });

        // ---------- Origins ----------
        $group->get('/origins', function ($req, $res) use ($db) {
            return (new OriginController($db))->index($req, $res);
        });
        $group->get('/origins/{id}', function ($req, $res, $args) use ($db) {
            return (new OriginController($db))->show($req, $res, $args);
        });
        $group->post('/origins', function ($req, $res) use ($db) {
            return (new OriginController($db))->create($req, $res);
        });
        $group->put('/origins/{id}', function ($req, $res, $args) use ($db) {
            return (new OriginController($db))->update($req, $res, $args);
        });
        $group->delete('/origins/{id}', function ($req, $res, $args) use ($db) {
            return (new OriginController($db))->delete($req, $res, $args);
        });

        // ---------- Ingredients ----------
        $group->get('/ingredients', function ($req, $res) use ($db) {
            return (new IngredientController($db))->index($req, $res);
        });
        $group->get('/ingredients/{id}', function ($req, $res, $args) use ($db) {
            return (new IngredientController($db))->show($req, $res, $args);
        });
        $group->post('/ingredients', function ($req, $res) use ($db) {
            return (new IngredientController($db))->create($req, $res);
        });
        $group->put('/ingredients/{id}', function ($req, $res, $args) use ($db) {
            return (new IngredientController($db))->update($req, $res, $args);
        });
        $group->delete('/ingredients/{id}', function ($req, $res, $args) use ($db) {
            return (new IngredientController($db))->delete($req, $res, $args);
        });
        // All foods that use a specific ingredient
        $group->get('/ingredients/{id}/foods', function ($req, $res, $args) use ($db) {
            return (new IngredientController($db))->getFoodsByIngredient($req, $res, $args);
        });

        // ---------- Foods ----------
        $group->get('/foods', function ($req, $res) use ($db) {
            return (new FoodController($db))->index($req, $res);
        });
        $group->get('/foods/{id}', function ($req, $res, $args) use ($db) {
            return (new FoodController($db))->show($req, $res, $args);
        });
        $group->post('/foods', function ($req, $res) use ($db) {
            return (new FoodController($db))->create($req, $res);
        });
        $group->put('/foods/{id}', function ($req, $res, $args) use ($db) {
            return (new FoodController($db))->update($req, $res, $args);
        });
        $group->delete('/foods/{id}', function ($req, $res, $args) use ($db) {
            return (new FoodController($db))->delete($req, $res, $args);
        });
        // Search foods by (partial) name, e.g. /api/foods/search/dinengdeng
        $group->get('/foods/search/{name}', function ($req, $res, $args) use ($db) {
            return (new FoodController($db))->searchByName($req, $res, $args);
        });

        // ---------- Food <-> Ingredient relationship ----------
        // All ingredients of a food
        $group->get('/foods/{id}/ingredients', function ($req, $res, $args) use ($db) {
            return (new FoodController($db))->getIngredients($req, $res, $args);
        });
        // Assign an ingredient to a food
        $group->post('/foods/{id}/ingredients', function ($req, $res, $args) use ($db) {
            return (new FoodController($db))->addIngredient($req, $res, $args);
        });
        // Remove an ingredient from a food
        $group->delete('/foods/{id}/ingredients/{ingredient_id}', function ($req, $res, $args) use ($db) {
            return (new FoodController($db))->removeIngredient($req, $res, $args);
        });

    })->add(new AuthMiddleware());
};