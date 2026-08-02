# Filipino Cookbook API

A secured RESTful API developed using the **Slim Framework** that provides information about traditional Filipino dishes, their categories, origins, and ingredients. The API supports CRUD (Create, Read, Update, Delete) operations and protects all API endpoints using Bearer Token Authentication.

> **Security Notice**
>
> This repository does **not** include real database passwords, authentication tokens, API keys, personal access tokens, or server credentials. Sensitive configuration values have been replaced with placeholders to follow secure development practices.

---

1. Overview
The Filipino Cookbook API is a secured RESTful web service developed with the Slim Framework (PHP) that exposes traditional Filipino dishes, their categories, regional origins, and ingredients as structured JSON. It supports full CRUD (Create, Read, Update, Delete) operations and protects every /api route with Bearer Token authentication.
This document describes the API's purpose, data model, endpoints, authentication scheme, and response conventions, and pairs with an interactive front-end (Filipino Cookbook Explorer) that consumes it.

1.1 Purpose
●	Provide a centralized, structured database of Filipino dishes.
●	Demonstrate REST API development in PHP using the Slim Framework.
●	Practice secured CRUD operations across related resources.

1.2 Intended Users
●	Students learning REST API development.
●	Developers integrating Filipino food information into other applications.
●	Instructors and evaluators reviewing the laboratory activity.

1.3 Technology Stack
Category	Technology
Programming Language	PHP 8
Framework	Slim Framework 4
Database	MySQL
Dependency Manager	Composer
Data Format	JSON
Local Server	Apache / PHP built-in server
Local Server Package	XAMPP
API Testing	Thunder Client / Postman
Version Control	Git + GitHub

2. Data Model
The database — filipino_cookbook_api — is organized around five tables. A dish (food) belongs to one category and one origin, and is linked to any number of ingredients through a many-to-many junction table.
Table	Description
categories	Dish categories, e.g. Main Dish, Soup, Dessert.
origins	Regional origin of a dish, e.g. Ilocos Region, Bicol Region.
foods	The dish itself — name, category, origin, and cooking instructions.
ingredients	Master list of ingredient names.
food_ingredients	Junction table resolving the many-to-many relationship between foods and ingredients.

2.1 Relationship Diagram
categories                origins
     \                      /
      \                    /
          foods (category_id, origin_id)
                |
        food_ingredients
                |
          ingredients
3. Authentication
All /api endpoints require a valid Bearer Token, obtained via the login route. The public Welcome route (GET /) is the only endpoint that does not require authentication.

3.1 Required Headers
Authorization: Bearer YOUR_API_TOKEN
Accept: application/json
Content-Type: application/json
3.2 Failed Authentication Response
{
    "status": "error",
    "message": "Unauthorized access."
}
The actual Bearer Token used during development is intentionally excluded from the repository. Configure a local token via environment variables rather than committing it to source control.

4. Base URL
http://localhost:8000/api

5. Endpoint Reference
Every route below (aside from the Welcome route and login) sits under the /api group and is protected by the Bearer Token middleware.
5.1 Welcome Route (public)
Method	Endpoint	Description
GET	/	Public health-check / welcome message.

5.2 Authentication
Method	Endpoint	Description
POST	/api/login	Exchanges credentials for a Bearer token.

5.3 Foods
Method	Endpoint	Description
GET	/api/foods	Retrieve all Filipino foods.
GET	/api/foods/{id}	Retrieve a specific food by ID.
GET	/api/foods/search/{name}	Search foods by (partial) name.
POST	/api/foods	Add a new food.
PUT	/api/foods/{id}	Update an existing food.
DELETE	/api/foods/{id}	Delete a food.
GET	/api/foods/{id}/ingredients	List all ingredients for a food.
POST	/api/foods/{id}/ingredients	Assign an ingredient to a food.
DELETE	/api/foods/{id}/ingredients/{ingredient_id}	Remove an ingredient from a food.

5.4 Categories
Method	Endpoint	Description
GET	/api/categories	Retrieve all categories.
GET	/api/categories/{id}	Retrieve a specific category.
POST	/api/categories	Add a new category.
PUT	/api/categories/{id}	Update a category.
DELETE	/api/categories/{id}	Delete a category.
5.5 Origins
Method	Endpoint	Description
GET	/api/origins	Retrieve all origins.
GET	/api/origins/{id}	Retrieve a specific origin.
POST	/api/origins	Add a new origin.
PUT	/api/origins/{id}	Update an origin.
DELETE	/api/origins/{id}	Delete an origin.

5.6 Ingredients
Method	Endpoint	Description
GET	/api/ingredients	Retrieve all ingredients.
GET	/api/ingredients/{id}	Retrieve a specific ingredient.
POST	/api/ingredients	Add a new ingredient.
PUT	/api/ingredients/{id}	Update an ingredient.
DELETE	/api/ingredients/{id}	Delete an ingredient.
GET	/api/ingredients/{id}/foods	List all foods that use a given ingredient.

6. Sample Requests

6.1 Get Food by ID
GET http://localhost:8000/api/foods/2

6.2 Search Food (no match)
GET http://localhost:8000/api/foods/search/curry

404 Response:
{
    "status": "error",
    "message": "No food found matching 'curry'."
}
6.3 Add New Food
POST http://localhost:8000/api/foods

{
    "food_name": "Dinengdeng",
    "category_id": 3,
    "origin_id": 4,
    "instructions": "Boil vegetables with bagoong-based broth and add grilled fish before serving.",
    "ingredient_ids": [10, 15, 22]
}

Success Response:
{
    "status": "success",
    "message": "Food added successfully."
}
6.4 Update Existing Food
PUT http://localhost:8000/api/foods/16

{
    "food_name": "Dinengdeng Ilocano",
    "category_id": 3,
    "origin_id": 4,
    "instructions": "Cook the vegetables in bagoong broth and serve with grilled fish.",
    "ingredient_ids": [10, 15, 22]
}
6.5 Delete Food
DELETE http://localhost:8000/api/foods/16

Success Response:
{
    "status": "success",
    "message": "Food deleted successfully."
}

7. HTTP Status Codes
Code	Meaning
200	Request completed successfully.
201	Resource created successfully.
400	Invalid request or parameter.
401	Missing or invalid authentication.
404	Resource not found.
405	Method not allowed.
409	Duplicate resource.
500	Internal server error.

8. Security Practices
This project follows secure development practices. The repository does not include database passwords, private API keys, Bearer authentication tokens, personal access tokens, server credentials, or environment configuration files.
Recommended .gitignore entries:
.env
.env.local
config.php
settings.php

9. Companion Front End
A companion single-page interface — the Filipino Cookbook Explorer — was built to browse this API's data visually. It presents each dish as a card (mirroring GET /api/foods), supports search and filtering by category and origin (mirroring GET /api/foods/search/{name}), and opens a detail view listing ingredients and instructions (mirroring GET /api/foods/{id}, GET /api/foods/{id}/ingredients, PUT, and DELETE). An “Add a dish” form mirrors POST /api/foods.
The interface currently runs against seeded, in-memory data for demonstration; pointing it at the live API only requires replacing the local arrays with fetch() calls against http://localhost:8000/api/… and attaching the Authorization: Bearer header described in Section 3.

10. Installation Summary
Step	Command / Action
1. Clone repository	git clone https://github.com/yveshufano71-tech/filipino-cookbook-api-hufano.git
2. Enter project	cd filipino-cookbook-api-hufano
3. Install dependencies	composer install
4. Import database	Import filipino_cookbook_api.sql into MySQL
5. Configure credentials	Set DB_HOST, DB_NAME, DB_USER, DB_PASS via local .env
6. Start server	php -S localhost:8000 -t public

11. Developer Information
Field	Value
Student Name	Yves Tyron L. Hufano
Course and Section	Bachelor of Science in Information Technology 4C
GitHub Username	yveshufano71-tech
Repository	github.com/yveshufano71-tech/filipino-cookbook-api-labayog
Date Completed	August 2, 2026

This project was developed for educational purposes as part of the REST API Development Laboratory Activity using the Slim Framework.

