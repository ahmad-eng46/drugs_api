<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\RxNormService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DrugSearchController extends Controller
{
    /**
     * RxNorm service instance
     *
     * @var RxNormService
     */
    private RxNormService $rxNormService;

    /**
     * Constructor
     *
     * @param RxNormService $rxNormService
     */
    public function __construct(RxNormService $rxNormService)
    {
        $this->rxNormService = $rxNormService;
    }

    /**
     * Search for drugs (public endpoint)
     *
     * @OA\Get(
     *     path="/drugs/search",
     *     tags={"Drug Search"},
     *     summary="Search for drugs",
     *     description="Search for drugs in the RxNorm database by name. Returns up to 5 results. This is a public endpoint.",
     *     @OA\Parameter(
     *         name="drug_name",
     *         in="query",
     *         description="Drug name to search for (minimum 2 characters)",
     *         required=true,
     *         @OA\Schema(type="string", example="aspirin", minLength=2)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Drugs retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Drugs retrieved successfully"),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="rxcui", type="string", example="243670"),
     *                     @OA\Property(property="name", type="string", example="Aspirin 81 MG Oral Tablet"),
     *                     @OA\Property(
     *                         property="base_names",
     *                         type="array",
     *                         @OA\Items(type="string", example="Aspirin")
     *                     ),
     *                     @OA\Property(
     *                         property="dose_forms",
     *                         type="array",
     *                         @OA\Items(type="string", example="Oral Tablet")
     *                     )
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation error",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Validation failed"),
     *             @OA\Property(
     *                 property="errors",
     *                 type="object",
     *                 @OA\Property(
     *                     property="drug_name",
     *                     type="array",
     *                     @OA\Items(type="string", example="The drug name field is required.")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=429,
     *         description="Too many requests - Rate limit exceeded",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Too Many Attempts.")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function search(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'drug_name' => ['required', 'string', 'min:2', 'max:255'],
            ]);

            $drugs = $this->rxNormService->searchDrugs($validated['drug_name'], 5);

            if (empty($drugs)) {
                return response()->json([
                    'success' => true,
                    'message' => 'No drugs found matching your search',
                    'data' => [],
                ]);
            }

            // Format response according to requirements
            $formattedDrugs = array_map(function ($drug) {
                return [
                    'rxcui' => $drug['rxcui'],
                    'name' => $drug['name'],
                    'base_names' => $drug['base_names'] ?? [],
                    'dose_forms' => $drug['dose_forms'] ?? [],
                ];
            }, $drugs);

            return response()->json([
                'success' => true,
                'message' => 'Drugs retrieved successfully',
                'data' => $formattedDrugs,
            ]);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Drug search failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
