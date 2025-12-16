<?php

namespace App\Http\Controllers;

/**
 * @OA\Info(
 *     version="1.0.0",
 *     title="Drug Tracker API",
 *     description="API for managing user medications and searching drugs using RxNorm database",
 *     @OA\Contact(
 *         email="support@drugtracker.com"
 *     ),
 *     @OA\License(
 *         name="MIT",
 *         url="https://opensource.org/licenses/MIT"
 *     )
 * )
 * @OA\Server(
 *     url="http://localhost:8000/api/v1",
 *     description="Local Development Server"
 * )
 * @OA\SecurityScheme(
 *     securityScheme="bearerAuth",
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="JWT",
 *     description="Enter your bearer token in the format: Bearer {token}"
 * )
 * @OA\Tag(
 *     name="Authentication",
 *     description="User authentication endpoints"
 * )
 * @OA\Tag(
 *     name="Drug Search",
 *     description="Public drug search endpoints"
 * )
 * @OA\Tag(
 *     name="User Medications",
 *     description="User medication management endpoints (requires authentication)"
 * )
 */
abstract class Controller
{
    //
}
