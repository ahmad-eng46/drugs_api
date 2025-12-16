<?php

use Illuminate\Support\Facades\Http;

// Note: These tests verify API contracts and validation without database.

describe('Drug Search Endpoint', function () {
    test('can search for drugs without authentication', function () {
        Http::fake([
            'rxnav.nlm.nih.gov/REST/drugs.json*' => Http::response([
                'drugGroup' => [
                    'conceptGroup' => [
                        [
                            'tty' => 'SBD',
                            'conceptProperties' => [
                                [
                                    'rxcui' => '243670',
                                    'name' => 'Aspirin 81 MG Oral Tablet',
                                ],
                                [
                                    'rxcui' => '212033',
                                    'name' => 'Aspirin 325 MG Oral Tablet',
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
            'rxnav.nlm.nih.gov/REST/rxcui/*/historystatus.json' => Http::response([
                'rxcuiStatusHistory' => [
                    'attributes' => [
                        'ingredientAndStrength' => [
                            ['baseName' => 'Aspirin'],
                        ],
                        'doseFormGroupConcept' => [
                            ['doseFormGroupName' => 'Oral Tablet'],
                        ],
                    ],
                ],
            ], 200),
            'rxnav.nlm.nih.gov/REST/rxcui/*/property.json*' => Http::response([
                'propConceptGroup' => [
                    'propConcept' => [
                        ['propValue' => 'Aspirin 81 MG Oral Tablet'],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->getJson('/api/v1/drugs/search?drug_name=aspirin');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    '*' => ['rxcui', 'name', 'base_names', 'dose_forms'],
                ],
            ])
            ->assertJson([
                'success' => true,
                'message' => 'Drugs retrieved successfully',
            ]);

        expect($response->json('data'))->toHaveCount(2);
    });

    test('search fails without drug_name parameter', function () {
        $response = $this->getJson('/api/v1/drugs/search');

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['drug_name']);
    });

    test('search fails with empty drug_name', function () {
        $response = $this->getJson('/api/v1/drugs/search?drug_name=');

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['drug_name']);
    });

    test('search fails with very short drug_name', function () {
        $response = $this->getJson('/api/v1/drugs/search?drug_name=a');

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['drug_name']);
    });

    test('search returns empty array when no results found', function () {
        Http::fake([
            'rxnav.nlm.nih.gov/REST/drugs.json*' => Http::response([
                'drugGroup' => [
                    'conceptGroup' => [],
                ],
            ], 200),
        ]);

        $response = $this->getJson('/api/v1/drugs/search?drug_name=nonexistentdrug12345');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'No drugs found matching your search',
                'data' => [],
            ]);
    });
});
