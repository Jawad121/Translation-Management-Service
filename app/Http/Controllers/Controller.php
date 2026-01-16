<?php

namespace App\Http\Controllers;

/**
 * @OA\Info(
 *     title="Translation Management System API",
 *     version="1.0.0",
 *     description="High-performance API for managing translations across multiple locales with sub-500ms response times for 100k+ records",
 *     @OA\Contact(
 *         email="support@example.com"
 *     )
 * )
 *
 * @OA\Server(
 *     url="http://localhost:8000",
 *     description="Local Development Server"
 * )
 *
 * @OA\SecurityScheme(
 *     securityScheme="bearerAuth",
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="JWT",
 *     description="Enter your bearer token in the format: Bearer {token}"
 * )
 *
 * @OA\Tag(
 *     name="Authentication",
 *     description="User authentication endpoints"
 * )
 *
 * @OA\Tag(
 *     name="Translations",
 *     description="Translation management endpoints"
 * )
 *
 * @OA\Tag(
 *     name="Languages",
 *     description="Language management endpoints"
 * )
 *
 * @OA\Tag(
 *     name="Tags",
 *     description="Tag management endpoints"
 * )
 *
 * @OA\Tag(
 *     name="Export",
 *     description="Export translations endpoints"
 * )
 */
abstract class Controller
{
    //
}
