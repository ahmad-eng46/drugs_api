<?php

use Illuminate\Support\Facades\Http;

// Note: These tests verify API contracts, validation, and authorization without database.

describe('Get User Medications', function () {
    test('get medications fails without authentication', function () {
        $response = $this->getJson('/api/v1/medications');
        $response->assertStatus(401);
    });
});

describe('Add Medication', function () {
    test('add medication fails without authentication', function () {
        $response = $this->postJson('/api/v1/medications', [
            'rxcui' => '243670',
        ]);
        $response->assertStatus(401);
    });
});

describe('Delete Medication', function () {
    test('delete medication fails without authentication', function () {
        $response = $this->deleteJson('/api/v1/medications/1');
        $response->assertStatus(401);
    });
});
