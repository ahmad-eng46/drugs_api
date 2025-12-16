<?php

namespace App\Services;

use App\Models\DrugCache;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RxNormService
{
    /**
     * Base URL for RxNorm API
     */
    private const BASE_URL = 'https://rxnav.nlm.nih.gov/REST';

    /**
     * Cache TTL in seconds (24 hours)
     */
    private const CACHE_TTL = 86400;

    /**
     * Search for drugs by name
     *
     * @param string $drugName
     * @param int $limit
     * @return array
     */
    public function searchDrugs(string $drugName, int $limit = 5): array
    {
        $cacheKey = "drug_search:" . md5($drugName);

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($drugName, $limit) {
            try {
                $response = Http::timeout(10)
                    ->get(self::BASE_URL . '/drugs.json', [
                        'name' => $drugName,
                    ]);

                if (!$response->successful()) {
                    Log::error('RxNorm API error', [
                        'status' => $response->status(),
                        'body' => $response->body(),
                    ]);
                    return [];
                }

                $data = $response->json();
                $drugGroup = $data['drugGroup'] ?? [];
                $conceptGroup = $drugGroup['conceptGroup'] ?? [];

                $sbdGroup = collect($conceptGroup)->first(function ($group) {
                    return ($group['tty'] ?? '') === 'SBD';
                });

                if (!$sbdGroup || empty($sbdGroup['conceptProperties'])) {
                    return [];
                }

                $drugs = collect($sbdGroup['conceptProperties'])
                    ->take($limit)
                    ->map(function ($drug) {
                        return [
                            'rxcui' => $drug['rxcui'],
                            'name' => $drug['name'],
                        ];
                    })
                    ->toArray();

                $enrichedDrugs = [];
                foreach ($drugs as $drug) {
                    $enrichedData = $this->getDrugDetails($drug['rxcui']);
                    $enrichedDrugs[] = array_merge($drug, $enrichedData);
                }

                return $enrichedDrugs;

            } catch (\Exception $e) {
                Log::error('RxNorm API exception', [
                    'message' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
                return [];
            }
        });
    }

    /**
     * Get detailed drug information by RXCUI
     *
     * @param string $rxcui
     * @return array
     */
    public function getDrugDetails(string $rxcui): array
    {
        $cached = DrugCache::where('rxcui', $rxcui)->first();
        if ($cached) {
            return [
                'base_names' => $cached->base_names ?? [],
                'dose_forms' => $cached->dose_forms ?? [],
            ];
        }

        $cacheKey = "drug_details:{$rxcui}";
        
        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($rxcui) {
            try {
                $response = Http::timeout(10)
                    ->get(self::BASE_URL . "/rxcui/{$rxcui}/historystatus.json");

                if (!$response->successful()) {
                    Log::warning('RxNorm history status API error', [
                        'rxcui' => $rxcui,
                        'status' => $response->status(),
                    ]);
                    return [
                        'base_names' => [],
                        'dose_forms' => [],
                    ];
                }

                $data = $response->json();
                $rxcuiStatus = $data['rxcuiStatusHistory'] ?? [];
                $attributes = $rxcuiStatus['attributes'] ?? [];

                $baseNames = [];
                if (isset($attributes['ingredientAndStrength'])) {
                    $ingredients = is_array($attributes['ingredientAndStrength']) 
                        ? $attributes['ingredientAndStrength'] 
                        : [$attributes['ingredientAndStrength']];
                    
                    foreach ($ingredients as $ingredient) {
                        if (isset($ingredient['baseName'])) {
                            $baseNames[] = $ingredient['baseName'];
                        }
                    }
                }

                $doseForms = [];
                if (isset($attributes['doseFormGroupConcept'])) {
                    $doseFormGroups = is_array($attributes['doseFormGroupConcept']) 
                        ? $attributes['doseFormGroupConcept'] 
                        : [$attributes['doseFormGroupConcept']];
                    
                    foreach ($doseFormGroups as $doseFormGroup) {
                        if (isset($doseFormGroup['doseFormGroupName'])) {
                            $doseForms[] = $doseFormGroup['doseFormGroupName'];
                        }
                    }
                }

                $baseNames = array_unique($baseNames);
                $doseForms = array_unique($doseForms);

                $result = [
                    'base_names' => array_values($baseNames),
                    'dose_forms' => array_values($doseForms),
                ];

                $this->cacheDrugDetails($rxcui, $result, $data);

                return $result;

            } catch (\Exception $e) {
                Log::error('RxNorm history status exception', [
                    'rxcui' => $rxcui,
                    'message' => $e->getMessage(),
                ]);
                return [
                    'base_names' => [],
                    'dose_forms' => [],
                ];
            }
        });
    }

    /**
     * Validate if an RXCUI exists
     *
     * @param string $rxcui
     * @return bool
     */
    public function validateRxcui(string $rxcui): bool
    {
        $cacheKey = "rxcui_valid:{$rxcui}";

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($rxcui) {
            try {
                $response = Http::timeout(10)
                    ->get(self::BASE_URL . "/rxcui/{$rxcui}/status.json");

                if (!$response->successful()) {
                    return false;
                }

                $data = $response->json();
                $status = $data['rxcuiStatus']['status'] ?? 'Unknown';

                return in_array($status, ['Active', 'Remapped', 'Alien']);

            } catch (\Exception $e) {
                Log::error('RxNorm validation exception', [
                    'rxcui' => $rxcui,
                    'message' => $e->getMessage(),
                ]);
                return false;
            }
        });
    }

    /**
     * Get drug name by RXCUI
     *
     * @param string $rxcui
     * @return string|null
     */
    public function getDrugName(string $rxcui): ?string
    {
        $cacheKey = "drug_name:{$rxcui}";

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($rxcui) {
            try {
                $response = Http::timeout(10)
                    ->get(self::BASE_URL . "/rxcui/{$rxcui}/property.json", [
                        'propName' => 'RxNorm Name',
                    ]);

                if (!$response->successful()) {
                    return null;
                }

                $data = $response->json();
                $properties = $data['propConceptGroup']['propConcept'] ?? [];

                if (empty($properties)) {
                    return null;
                }

                return $properties[0]['propValue'] ?? null;

            } catch (\Exception $e) {
                Log::error('RxNorm drug name exception', [
                    'rxcui' => $rxcui,
                    'message' => $e->getMessage(),
                ]);
                return null;
            }
        });
    }

    /**
     * Cache drug details in database
     *
     * @param string $rxcui
     * @param array $details
     * @param array $rawData
     * @return void
     */
    private function cacheDrugDetails(string $rxcui, array $details, array $rawData): void
    {
        try {
            $drugName = $this->getDrugName($rxcui) ?? 'Unknown';

            DrugCache::updateOrCreate(
                ['rxcui' => $rxcui],
                [
                    'drug_name' => $drugName,
                    'base_names' => $details['base_names'],
                    'dose_forms' => $details['dose_forms'],
                    'raw_data' => $rawData,
                ]
            );
        } catch (\Exception $e) {
            Log::warning('Failed to cache drug details in database', [
                'rxcui' => $rxcui,
                'message' => $e->getMessage(),
            ]);
        }
    }
}
