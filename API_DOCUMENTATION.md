# Drug Search and Tracker API Documentation

## Base URL
```
http://localhost:8000/api/v1
```

## Table of Contents
1. [Authentication Endpoints](#authentication-endpoints)
2. [Public Drug Search](#public-drug-search)
3. [User Medication Management](#user-medication-management)
4. [Rate Limiting](#rate-limiting)
5. [Error Responses](#error-responses)

---

## Authentication Endpoints

### 1. Register User

Create a new user account.

**Endpoint:** `POST /register`

**Authentication:** Not required

**Request Body:**
```json
{
  "name": "John Doe",
  "email": "john@example.com",
  "password": "password123"
}
```

**Success Response (201 Created):**
```json
{
  "success": true,
  "message": "User registered successfully",
  "data": {
    "user": {
      "id": 1,
      "name": "John Doe",
      "email": "john@example.com"
    },
    "token": "1|abc123xyz..."
  }
}
```

**Error Response (422 Validation Error):**
```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "email": ["The email has already been taken."],
    "password": ["The password must be at least 8 characters."]
  }
}
```

---

### 2. Login User

Authenticate user and receive API token.

**Endpoint:** `POST /login`

**Authentication:** Not required

**Request Body:**
```json
{
  "email": "john@example.com",
  "password": "password123"
}
```

**Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Login successful",
  "data": {
    "user": {
      "id": 1,
      "name": "John Doe",
      "email": "john@example.com"
    },
    "token": "2|xyz789abc..."
  }
}
```

**Error Response (401 Unauthorized):**
```json
{
  "success": false,
  "message": "Invalid credentials"
}
```

---

### 3. Logout User

Revoke current authentication token.

**Endpoint:** `POST /logout`

**Authentication:** Required (Bearer Token)

**Headers:**
```
Authorization: Bearer {your-token-here}
```

**Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Logout successful"
}
```

---

### 4. Get Current User

Retrieve authenticated user information.

**Endpoint:** `GET /user`

**Authentication:** Required (Bearer Token)

**Headers:**
```
Authorization: Bearer {your-token-here}
```

**Success Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "user": {
      "id": 1,
      "name": "John Doe",
      "email": "john@example.com"
    }
  }
}
```

---

## Public Drug Search

### Search Drugs

Search for drugs using the RxNorm API. Returns top 5 results with detailed information.

**Endpoint:** `GET /drugs/search`

**Authentication:** Not required

**Rate Limit:** 10 requests per minute (unauthenticated)

**Query Parameters:**
- `drug_name` (required): Name of the drug to search for

**Example Request:**
```
GET /drugs/search?drug_name=aspirin
```

**Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Drugs retrieved successfully",
  "data": [
    {
      "rxcui": "243670",
      "name": "Aspirin 81 MG Oral Tablet",
      "base_names": ["Aspirin"],
      "dose_forms": ["Oral Tablet"]
    },
    {
      "rxcui": "212033",
      "name": "Aspirin 325 MG Oral Tablet",
      "base_names": ["Aspirin"],
      "dose_forms": ["Oral Tablet"]
    }
  ]
}
```

**No Results Response (200 OK):**
```json
{
  "success": true,
  "message": "No drugs found matching your search",
  "data": []
}
```

**Error Response (422 Validation Error):**
```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "drug_name": ["The drug name field is required."]
  }
}
```

---

## User Medication Management

All medication endpoints require authentication.

### 1. Get User Medications

Retrieve all medications from the user's medication list.

**Endpoint:** `GET /medications`

**Authentication:** Required (Bearer Token)

**Rate Limit:** 60 requests per minute (authenticated)

**Headers:**
```
Authorization: Bearer {your-token-here}
```

**Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Medications retrieved successfully",
  "data": [
    {
      "id": 1,
      "rxcui": "243670",
      "drug_name": "Aspirin 81 MG Oral Tablet",
      "base_names": ["Aspirin"],
      "dose_forms": ["Oral Tablet"],
      "added_at": "2025-12-14T10:30:00Z"
    },
    {
      "id": 2,
      "rxcui": "308136",
      "drug_name": "Lisinopril 10 MG Oral Tablet",
      "base_names": ["Lisinopril"],
      "dose_forms": ["Oral Tablet"],
      "added_at": "2025-12-14T11:15:00Z"
    }
  ]
}
```

---

### 2. Add Drug to Medication List

Add a new drug to the user's medication list.

**Endpoint:** `POST /medications`

**Authentication:** Required (Bearer Token)

**Rate Limit:** 60 requests per minute (authenticated)

**Headers:**
```
Authorization: Bearer {your-token-here}
Content-Type: application/json
```

**Request Body:**
```json
{
  "rxcui": "243670"
}
```

**Success Response (201 Created):**
```json
{
  "success": true,
  "message": "Medication added successfully",
  "data": {
    "id": 1,
    "rxcui": "243670",
    "drug_name": "Aspirin 81 MG Oral Tablet",
    "base_names": ["Aspirin"],
    "dose_forms": ["Oral Tablet"],
    "added_at": "2025-12-14T10:30:00Z"
  }
}
```

**Error Response - Invalid RXCUI (422 Validation Error):**
```json
{
  "success": false,
  "message": "Invalid RXCUI. The drug ID does not exist."
}
```

**Error Response - Duplicate (409 Conflict):**
```json
{
  "success": false,
  "message": "This medication is already in your list"
}
```

---

### 3. Delete Drug from Medication List

Remove a drug from the user's medication list.

**Endpoint:** `DELETE /medications/{id}`

**Authentication:** Required (Bearer Token)

**Rate Limit:** 60 requests per minute (authenticated)

**Headers:**
```
Authorization: Bearer {your-token-here}
```

**Path Parameters:**
- `id` (required): The medication record ID (not RXCUI)

**Example Request:**
```
DELETE /medications/1
```

**Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Medication deleted successfully"
}
```

**Error Response - Not Found (404):**
```json
{
  "success": false,
  "message": "Medication not found in your list"
}
```

---

## Rate Limiting

### Public Endpoints
- **Drug Search:** 10 requests per minute
- Returns `429 Too Many Requests` when limit exceeded

### Authenticated Endpoints
- **User Medications:** 60 requests per minute
- Returns `429 Too Many Requests` when limit exceeded

**Rate Limit Response (429):**
```json
{
  "message": "Too Many Requests"
}
```

**Rate Limit Headers:**
```
X-RateLimit-Limit: 10
X-RateLimit-Remaining: 5
Retry-After: 60
```

---

## Error Responses

### Common HTTP Status Codes

| Code | Description |
|------|-------------|
| 200 | Success |
| 201 | Created |
| 400 | Bad Request |
| 401 | Unauthorized - Invalid or missing token |
| 404 | Not Found |
| 409 | Conflict - Resource already exists |
| 422 | Validation Error |
| 429 | Too Many Requests - Rate limit exceeded |
| 500 | Internal Server Error |

### Standard Error Format

```json
{
  "success": false,
  "message": "Error description",
  "errors": {
    "field": ["Error details"]
  }
}
```

---

## Caching

The API implements caching for:
- Drug search results (24 hours)
- Drug details from RxNorm API (24 hours)
- RXCUI validation results (24 hours)

This improves performance and reduces load on the RxNorm API.

---

## Testing with cURL

### Register
```bash
curl -X POST http://localhost:8000/api/v1/register \
  -H "Content-Type: application/json" \
  -d '{"name":"John Doe","email":"john@example.com","password":"password123"}'
```

### Login
```bash
curl -X POST http://localhost:8000/api/v1/login \
  -H "Content-Type: application/json" \
  -d '{"email":"john@example.com","password":"password123"}'
```

### Search Drugs (Public)
```bash
curl -X GET "http://localhost:8000/api/v1/drugs/search?drug_name=aspirin"
```

### Add Medication (Authenticated)
```bash
curl -X POST http://localhost:8000/api/v1/medications \
  -H "Authorization: Bearer {your-token}" \
  -H "Content-Type: application/json" \
  -d '{"rxcui":"243670"}'
```

### Get Medications (Authenticated)
```bash
curl -X GET http://localhost:8000/api/v1/medications \
  -H "Authorization: Bearer {your-token}"
```

### Delete Medication (Authenticated)
```bash
curl -X DELETE http://localhost:8000/api/v1/medications/1 \
  -H "Authorization: Bearer {your-token}"
```

---

## Testing with Postman

1. Import the following as environment variables:
   - `base_url`: `http://localhost:8000/api/v1`
   - `token`: (set after login)

2. Use `{{base_url}}` and `{{token}}` in your requests

3. Set Authorization header as: `Bearer {{token}}`

---

## Development Server

Start the development server:
```bash
cd /home/tags/Documents/php/drug-tracker
php artisan serve
```

The API will be available at: `http://localhost:8000/api/v1`

---

## Support

For issues or questions, refer to:
- Laravel Documentation: https://laravel.com/docs
- RxNorm API Documentation: https://lhncbc.nlm.nih.gov/RxNav/APIs/RxNormAPIs.html
