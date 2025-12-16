<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

// Note: These tests verify API contracts and validation rules.
// They do not test database interactions as we're using mocks.

describe('User Registration', function () {
    test('registration fails with missing name', function () {
        $response = $this->postJson('/api/v1/register', [
            'email' => 'john@example.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    });

    test('registration fails with missing email', function () {
        $response = $this->postJson('/api/v1/register', [
            'name' => 'John Doe',
            'password' => 'password123',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    });

    test('registration fails with missing password', function () {
        $response = $this->postJson('/api/v1/register', [
            'name' => 'John Doe',
            'email' => 'john@example.com',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    });

    test('registration fails with invalid email format', function () {
        $response = $this->postJson('/api/v1/register', [
            'name' => 'John Doe',
            'email' => 'invalid-email',
            'password' => 'password123',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    });

    test('registration fails with short password', function () {
        $response = $this->postJson('/api/v1/register', [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'short',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    });
});

describe('User Login', function () {
    test('login fails with missing email', function () {
        $response = $this->postJson('/api/v1/login', [
            'password' => 'password123',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    });

    test('login fails with missing password', function () {
        $response = $this->postJson('/api/v1/login', [
            'email' => 'john@example.com',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    });
});

describe('User Logout', function () {
    test('logout fails without authentication', function () {
        $response = $this->postJson('/api/v1/logout');

        $response->assertStatus(401);
    });

    test('logout fails with invalid token', function () {
        $response = $this->postJson('/api/v1/logout', [], [
            'Authorization' => 'Bearer invalid-token',
        ]);

        $response->assertStatus(401);
    });
});

describe('Get Current User', function () {
    test('get user fails without authentication', function () {
        $response = $this->getJson('/api/v1/user');

        $response->assertStatus(401);
    });

    test('get user fails with invalid token', function () {
        $response = $this->getJson('/api/v1/user', [
            'Authorization' => 'Bearer invalid-token',
        ]);

        $response->assertStatus(401);
    });
});
