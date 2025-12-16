# Drug Tracker API

A Laravel REST API for drug information search and medication tracking using RxNorm API.

## Setup

### Prerequisites
- PHP 8.2+
- Composer
- PostgreSQL
- Redis

### Installation

1. **Install dependencies:**
```bash
composer install
```

2. **Configure environment:**
Create `.env` file with your database credentials:
```env
DB_CONNECTION=pgsql
DB_HOST=your-host
DB_PORT=5432
DB_DATABASE=your-database
DB_USERNAME=your-username
DB_PASSWORD=your-password

CACHE_STORE=redis
REDIS_CLIENT=predis
```

3. **Setup database:**
Run the SQL script in `database/setup.sql`

4. **Start server:**
```bash
php artisan serve
```

API available at: `http://localhost:8000/api/v1`

## API Endpoints

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | `/api/v1/register` | No | Register user |
| POST | `/api/v1/login` | No | Login user |
| POST | `/api/v1/logout` | Yes | Logout user |
| GET | `/api/v1/user` | Yes | Get current user |
| GET | `/api/v1/drugs/search` | No | Search drugs |
| GET | `/api/v1/medications` | Yes | Get user medications |
| POST | `/api/v1/medications` | Yes | Add medication |
| DELETE | `/api/v1/medications/{id}` | Yes | Remove medication |

## Quick Test

## Testing with Postman

1. Import `drug-tracker.postman_collection.json`
2. Import `drug-tracker.postman_environment.json`
3. Select environment from dropdown
4. Run requests (tokens auto-saved)

## Swagger Documentation

Start server and visit:
```
http://localhost:8000/api/documentation
```

## Running Tests

```bash
php artisan test
```
