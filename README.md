<<<<<<< HEAD
# Filipino Foods REST API

A REST API built with **PHP 8**, **Slim Framework 4**, **PDO**, and **MySQL**, sitting on top of your existing `filipino_cookbook_api` database (`filipino_foods_relationship.sql`). The database structure is untouched — this project only adds a PHP/Slim layer on top of it.

---

## 1. Folder Structure

```
filipino-foods-api/
├── composer.json
├── .env.example
├── filipino_foods_relationship.sql      # your original schema (for reference / re-import)
├── public/
│   └── index.php                        # front controller / entry point
├── src/
│   ├── Config/
│   │   └── Database.php                 # PDO connection
│   ├── Middleware/
│   │   └── AuthMiddleware.php           # Bearer token check
│   ├── Controllers/
│   │   ├── AuthController.php           # POST /login
│   │   ├── FoodController.php           # foods CRUD + ingredient links
│   │   ├── CategoryController.php       # categories CRUD
│   │   ├── OriginController.php         # origins CRUD
│   │   └── IngredientController.php     # ingredients CRUD + reverse lookup
│   └── Routes/
│       └── routes.php                   # every route in the app
└── vendor/                              # created by `composer install`
```

---

## 2. Installation Guide (step-by-step)

### Step 1 — Prerequisites
- XAMPP (or any PHP 8.0+ + MySQL stack) — you already use this with SQLyog
- [Composer](https://getcomposer.org/download/) installed globally
- VS Code + Thunder Client extension

### Step 2 — Import the database
1. Start MySQL in XAMPP.
2. Open SQLyog (or phpMyAdmin) and run `filipino_foods_relationship.sql`. This recreates the `filipino_cookbook_api` database exactly as you already have it — nothing in this project alters that schema.

### Step 3 — Place the project
Copy the `filipino-foods-api` folder anywhere convenient (it does **not** need to be inside `htdocs` if you use Composer's built-in server — see Step 5).

### Step 4 — Install dependencies
Open a terminal in the project root and run:
```bash
composer install
```
This downloads Slim 4, the PSR-7 implementation, and generates `vendor/autoload.php`.

### Step 5 — Configure the database connection
Open `src/Config/Database.php` and confirm these match your XAMPP MySQL setup (defaults shown are standard XAMPP):
```php
private string $host     = 'localhost';
private string $db_name  = 'filipino_cookbook_api';
private string $username = 'root';
private string $password = '';
```

### Step 6 — Run the API
From the project root:
```bash
php -S localhost:8000 -t public
```
Your API is now live at `http://localhost:8000`.

*(Alternative: put the folder in `htdocs` and point Apache's document root at the `public/` folder, then browse to `http://localhost/filipino-foods-api/public`.)*

### Step 7 — Test with Thunder Client
Open VS Code → Thunder Client → New Request, and follow the endpoint list below. Start with `/login` to get your token, then attach it as a Bearer token on every other request.

---

## 3. Authentication

### `POST /api/login`
No token required. This is the only public endpoint.

**Request body:**
```json
{
  "username": "admin",
  "password": "admin123"
}
```

**Success response — `200 OK`:**
```json
{
  "token": "dmmmsu-cookbook-token-2026"
}
```

**Failure response — `401 Unauthorized`:**
```json
{
  "status": 401,
  "error": "Invalid username or password"
}
```

### Using the token
Every other endpoint is now under the `/api` prefix and requires this header:
```
Authorization: Bearer dmmmsu-cookbook-token-2026
```

**Missing/invalid token response — `401 Unauthorized`:**
```json
{
  "status": 401,
  "error": "Unauthorized",
  "message": "Authorization header is missing"
}
```

In Thunder Client: go to the **Auth** tab of each request → select **Bearer** → paste `dmmmsu-cookbook-token-2026`. Or add it manually under **Headers**.

---

## 4. Endpoint Reference

All base URLs below assume `http://localhost:8000`. All request/response bodies are JSON.

### 4.1 Categories

| Method | Endpoint | Description |
|---|---|---|
| GET | `/api/categories` | List all categories |
| GET | `/api/categories/{id}` | Get one category |
| POST | `/api/categories` | Create a category |
| PUT | `/api/categories/{id}` | Update a category |
| DELETE | `/api/categories/{id}` | Delete a category |

**POST /api/categories** body:
```json
{ "category_id": 8, "category_name": "Beverage" }
```
`201 Created`:
```json
{ "message": "Category created successfully" }
```

**GET /api/categories** → `200 OK`:
```json
{
  "data": [
    { "category_id": 1, "category_name": "Appetizer" },
    { "category_id": 2, "category_name": "Dessert" }
  ]
}
```

**GET /api/categories/99** (does not exist) → `404 Not Found`:
```json
{ "status": 404, "error": "Category not found" }
```

### 4.2 Origins

| Method | Endpoint | Description |
|---|---|---|
| GET | `/api/origins` | List all origins |
| GET | `/api/origins/{id}` | Get one origin |
| POST | `/api/origins` | Create an origin |
| PUT | `/api/origins/{id}` | Update an origin |
| DELETE | `/api/origins/{id}` | Delete an origin |

**POST /api/origins** body:
```json
{ "origin_id": 5, "origin_name": "Pampanga" }
```

### 4.3 Ingredients

| Method | Endpoint | Description |
|---|---|---|
| GET | `/api/ingredients` | List all ingredients |
| GET | `/api/ingredients/{id}` | Get one ingredient |
| POST | `/api/ingredients` | Create an ingredient |
| PUT | `/api/ingredients/{id}` | Update an ingredient |
| DELETE | `/api/ingredients/{id}` | Delete an ingredient |
| GET | `/api/ingredients/{id}/foods` | **All foods that use this ingredient** |

**GET /api/ingredients/26/foods** (Garlic, ingredient_id 26) → `200 OK`:
```json
{
  "ingredient_id": 26,
  "ingredient_name": "Garlic",
  "foods": [
    {
      "food_id": 1,
      "food_name": "Adobo",
      "category_name": "Main Dish",
      "origin_name": "Philippines",
      "instructions": "Marinate the meat with soy sauce, vinegar, garlic, bay leaves, and peppercorn..."
    }
  ]
}
```

### 4.4 Foods

| Method | Endpoint | Description |
|---|---|---|
| GET | `/api/foods` | List all foods (with category, origin, ingredients) |
| GET | `/api/foods/{id}` | Get one food (with category, origin, ingredients) |
| POST | `/api/foods` | Create a food |
| PUT | `/api/foods/{id}` | Update a food |
| DELETE | `/api/foods/{id}` | Delete a food |
| GET | `/api/foods/search/{name}` | **Search foods by (partial) name** |
| GET | `/api/foods/{id}/ingredients` | **All ingredients of this food** |
| POST | `/api/foods/{id}/ingredients` | **Assign an ingredient to this food** |
| DELETE | `/api/foods/{id}/ingredients/{ingredient_id}` | **Remove an ingredient from this food** |

**GET /api/foods/1** → `200 OK`:
```json
{
  "data": {
    "food_id": 1,
    "food_name": "Adobo",
    "category_name": "Main Dish",
    "origin_name": "Philippines",
    "instructions": "Marinate the meat with soy sauce, vinegar, garlic, bay leaves, and peppercorn. Simmer until the meat becomes tender and the sauce is reduced.",
    "ingredients": [
      { "ingredient_id": 4, "ingredient_name": "Bay leaves" },
      { "ingredient_id": 26, "ingredient_name": "Garlic" },
      { "ingredient_id": 18, "ingredient_name": "Cooking oil" },
      { "ingredient_id": 44, "ingredient_name": "Peppercorn" },
      { "ingredient_id": 54, "ingredient_name": "Soy sauce" },
      { "ingredient_id": 64, "ingredient_name": "Vinegar" }
    ]
  }
}
```

**GET /api/foods/search/dinengdeng** → `200 OK` (matches "Dinengdeng" case-insensitively, wherever the term appears in the name):
```json
{
  "query": "dinengdeng",
  "count": 0,
  "data": []
}
```
*(Note: your current data set doesn't include Dinengdeng — try `search/adobo` or `search/pan` for real matches, e.g. `search/pan` returns "Pancit Canton".)*

**POST /api/foods** body (creating a new food, optionally linking ingredients right away):
```json
{
  "food_id": 16,
  "food_name": "Sisig",
  "category_id": 4,
  "origin_id": 1,
  "instructions": "Grill pork face and ears until charred. Chop finely, saute with onions, chili, and calamansi, then serve on a sizzling plate.",
  "ingredient_ids": [45, 40, 15, 10]
}
```
`201 Created`:
```json
{ "message": "Food created successfully", "food_id": 16 }
```

**PUT /api/foods/16** body:
```json
{
  "food_name": "Sisig",
  "category_id": 4,
  "origin_id": 1,
  "instructions": "Updated instructions..."
}
```

**DELETE /api/foods/16** → `200 OK`:
```json
{ "message": "Food deleted successfully" }
```

**GET /api/foods/1/ingredients** → `200 OK`:
```json
{
  "food_id": 1,
  "food_name": "Adobo",
  "ingredients": [
    { "ingredient_id": 4, "ingredient_name": "Bay leaves" },
    { "ingredient_id": 26, "ingredient_name": "Garlic" }
  ]
}
```

**POST /api/foods/1/ingredients** body (assign ingredient 52 "Shrimp" to Adobo):
```json
{ "ingredient_id": 52 }
```
`201 Created`:
```json
{ "message": "Ingredient assigned to food successfully" }
```
If already linked → `400 Bad Request`:
```json
{ "status": 400, "error": "This ingredient is already assigned to this food" }
```

**DELETE /api/foods/1/ingredients/52** → `200 OK`:
```json
{ "message": "Ingredient removed from food successfully" }
```
If not linked → `404 Not Found`:
```json
{ "status": 404, "error": "That ingredient is not assigned to this food" }
```

---

## 5. HTTP Status Codes Used

| Code | Meaning | When |
|---|---|---|
| 200 | OK | Successful GET / PUT / DELETE |
| 201 | Created | Successful POST (new resource created) |
| 400 | Bad Request | Missing required field, duplicate link |
| 401 | Unauthorized | Missing/invalid login or Bearer token |
| 404 | Not Found | Resource ID doesn't exist |
| 500 | Server Error | Database or unexpected error |

---

## 6. Thunder Client Quick-Test Checklist

Run these in order to smoke-test the whole API:

1. `POST /login` → copy the returned `token`
2. `GET /api/categories` (with Bearer token) → should list 7 categories
3. `GET /api/origins` → should list 4 origins
4. `GET /api/ingredients` → should list 64 ingredients
5. `GET /api/foods` → should list 15 foods, each with resolved category/origin names and an `ingredients` array
6. `GET /api/foods/1` → Adobo, with 6 ingredients
7. `GET /api/ingredients/26/foods` → Garlic, should list every food containing garlic
8. `POST /api/foods/1/ingredients` with `{"ingredient_id": 52}` → assigns Shrimp to Adobo
9. `GET /api/foods/1/ingredients` again → Shrimp now appears
10. `DELETE /api/foods/1/ingredients/52` → removes it again
11. `GET /api/foods` with **no** Authorization header → should return `401`

---

## 7. Notes

- This project reads your **existing** database as-is; it never runs `CREATE DATABASE` or `CREATE TABLE`. `filipino_foods_relationship.sql` is included only for reference/re-import.
- The auth token is a fixed string (`dmmmsu-cookbook-token-2026`) per your spec, not a real JWT — good for a school assignment, but in production you'd want expiring, signed tokens and hashed passwords.
- Deleting a category, origin, or ingredient that's still referenced by a food will hit the schema's `ON DELETE RESTRICT` constraint and return a `500` with the MySQL error message — that's expected behavior of your existing schema, not a bug.
=======
# filipino-cookbook-api-hufano
>>>>>>> 8be33182e3c6ca56756a37a0e20c1da0847c04a4
