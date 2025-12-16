<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\UserMedication;
use App\Services\RxNormService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class UserMedicationController extends Controller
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
     * Get all medications for authenticated user
     *
     * @OA\Get(
     *     path="/medications",
     *     tags={"User Medications"},
     *     summary="Get user's medications",
     *     description="Retrieve all medications for the authenticated user",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Medications retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Medications retrieved successfully"),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="rxcui", type="string", example="243670"),
     *                     @OA\Property(property="drug_name", type="string", example="Aspirin 81 MG Oral Tablet"),
     *                     @OA\Property(
     *                         property="base_names",
     *                         type="array",
     *                         @OA\Items(type="string", example="Aspirin")
     *                     ),
     *                     @OA\Property(
     *                         property="dose_forms",
     *                         type="array",
     *                         @OA\Items(type="string", example="Oral Tablet")
     *                     ),
     *                     @OA\Property(property="added_at", type="string", format="date-time", example="2025-12-14T10:30:00Z")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Unauthenticated.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=429,
     *         description="Too many requests",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Too Many Attempts.")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $medications = $request->user()
                ->medications()
                ->orderBy('created_at', 'desc')
                ->get();

            // Enrich with additional data
            $enrichedMedications = $medications->map(function ($medication) {
                $details = $this->rxNormService->getDrugDetails($medication->rxcui);
                
                return [
                    'id' => $medication->id,
                    'rxcui' => $medication->rxcui,
                    'drug_name' => $medication->drug_name,
                    'base_names' => $details['base_names'] ?? [],
                    'dose_forms' => $details['dose_forms'] ?? [],
                    'added_at' => $medication->created_at->toIso8601String(),
                ];
            });

            return response()->json([
                'success' => true,
                'message' => 'Medications retrieved successfully',
                'data' => $enrichedMedications,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve medications',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Add a new medication to user's list
     *
     * @OA\Post(
     *     path="/medications",
     *     tags={"User Medications"},
     *     summary="Add medication",
     *     description="Add a new medication to the user's list using RxNorm RXCUI",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"rxcui"},
     *             @OA\Property(property="rxcui", type="string", example="243670", description="RxNorm RXCUI identifier")
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Medication added successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Medication added successfully"),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="rxcui", type="string", example="243670"),
     *                 @OA\Property(property="drug_name", type="string", example="Aspirin 81 MG Oral Tablet"),
     *                 @OA\Property(
     *                     property="base_names",
     *                     type="array",
     *                     @OA\Items(type="string", example="Aspirin")
     *                 ),
     *                 @OA\Property(
     *                     property="dose_forms",
     *                     type="array",
     *                     @OA\Items(type="string", example="Oral Tablet")
     *                 ),
     *                 @OA\Property(property="added_at", type="string", format="date-time", example="2025-12-14T10:30:00Z")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Unauthenticated.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=409,
     *         description="Medication already exists",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="This medication is already in your list")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Invalid RXCUI or validation error",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Invalid RXCUI. The drug ID does not exist.")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'rxcui' => ['required', 'string', 'max:255'],
            ]);

            // Validate RXCUI with RxNorm API
            if (!$this->rxNormService->validateRxcui($validated['rxcui'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid RXCUI. The drug ID does not exist.',
                ], 422);
            }

            // Check if medication already exists for this user
            $existing = $request->user()
                ->medications()
                ->where('rxcui', $validated['rxcui'])
                ->first();

            if ($existing) {
                return response()->json([
                    'success' => false,
                    'message' => 'This medication is already in your list',
                ], 409);
            }

            // Get drug name from RxNorm API
            $drugName = $this->rxNormService->getDrugName($validated['rxcui']);

            if (!$drugName) {
                return response()->json([
                    'success' => false,
                    'message' => 'Could not retrieve drug information',
                ], 422);
            }

            // Create medication record
            $medication = $request->user()->medications()->create([
                'rxcui' => $validated['rxcui'],
                'drug_name' => $drugName,
            ]);

            // Get enriched details
            $details = $this->rxNormService->getDrugDetails($medication->rxcui);

            return response()->json([
                'success' => true,
                'message' => 'Medication added successfully',
                'data' => [
                    'id' => $medication->id,
                    'rxcui' => $medication->rxcui,
                    'drug_name' => $medication->drug_name,
                    'base_names' => $details['base_names'] ?? [],
                    'dose_forms' => $details['dose_forms'] ?? [],
                    'added_at' => $medication->created_at->toIso8601String(),
                ],
            ], 201);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to add medication',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete a medication from user's list
     *
     * @OA\Delete(
     *     path="/medications/{id}",
     *     tags={"User Medications"},
     *     summary="Delete medication",
     *     description="Remove a medication from the user's list",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="Medication ID",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Medication deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Medication deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Unauthenticated.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Medication not found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Medication not found in your list")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        try {
            $medication = $request->user()
                ->medications()
                ->find($id);

            if (!$medication) {
                return response()->json([
                    'success' => false,
                    'message' => 'Medication not found in your list',
                ], 404);
            }

            $medication->delete();

            return response()->json([
                'success' => true,
                'message' => 'Medication deleted successfully',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete medication',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
