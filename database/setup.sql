-- Drug Tracker Application - Database Setup Script
-- Run this script in your Neon PostgreSQL SQL Editor

-- Create users table
CREATE TABLE IF NOT EXISTS users (
    id BIGSERIAL PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    email_verified_at TIMESTAMP NULL,
    password VARCHAR(255) NOT NULL,
    remember_token VARCHAR(100) NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL
);

-- Create password reset tokens table
CREATE TABLE IF NOT EXISTS password_reset_tokens (
    email VARCHAR(255) PRIMARY KEY,
    token VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NULL
);

-- Create sessions table
CREATE TABLE IF NOT EXISTS sessions (
    id VARCHAR(255) PRIMARY KEY,
    user_id BIGINT NULL,
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,
    payload TEXT NOT NULL,
    last_activity INTEGER NOT NULL
);

-- Add index on user_id in sessions table
CREATE INDEX IF NOT EXISTS sessions_user_id_index ON sessions(user_id);

-- Add index on last_activity in sessions table
CREATE INDEX IF NOT EXISTS sessions_last_activity_index ON sessions(last_activity);

-- Create migrations table (for Laravel tracking)
CREATE TABLE IF NOT EXISTS migrations (
    id SERIAL PRIMARY KEY,
    migration VARCHAR(255) NOT NULL,
    batch INTEGER NOT NULL
);

-- Insert migration record
INSERT INTO migrations (migration, batch) VALUES 
('0001_01_01_000000_create_users_table', 1),
('2019_12_14_000001_create_personal_access_tokens_table', 1)
ON CONFLICT DO NOTHING;

-- Create personal access tokens table (for Laravel Sanctum)
CREATE TABLE IF NOT EXISTS personal_access_tokens (
    id BIGSERIAL PRIMARY KEY,
    tokenable_type VARCHAR(255) NOT NULL,
    tokenable_id BIGINT NOT NULL,
    name VARCHAR(255) NOT NULL,
    token VARCHAR(64) NOT NULL UNIQUE,
    abilities TEXT NULL,
    last_used_at TIMESTAMP NULL,
    expires_at TIMESTAMP NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL
);

-- Add indexes for personal_access_tokens
CREATE INDEX IF NOT EXISTS personal_access_tokens_tokenable_type_tokenable_id_index 
    ON personal_access_tokens(tokenable_type, tokenable_id);

-- Create user_medications table (for drug tracking)
CREATE TABLE IF NOT EXISTS user_medications (
    id BIGSERIAL PRIMARY KEY,
    user_id BIGINT NOT NULL,
    rxcui VARCHAR(255) NOT NULL,
    drug_name VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    CONSTRAINT user_medications_user_id_foreign FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Add indexes for user_medications
CREATE INDEX IF NOT EXISTS user_medications_user_id_index ON user_medications(user_id);
CREATE INDEX IF NOT EXISTS user_medications_rxcui_index ON user_medications(rxcui);

-- Create drug_cache table (for caching RxNorm API responses)
CREATE TABLE IF NOT EXISTS drug_cache (
    id BIGSERIAL PRIMARY KEY,
    rxcui VARCHAR(255) NOT NULL UNIQUE,
    drug_name VARCHAR(255) NOT NULL,
    base_names JSONB NULL,
    dose_forms JSONB NULL,
    raw_data JSONB NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL
);

-- Add index for drug_cache
CREATE INDEX IF NOT EXISTS drug_cache_rxcui_index ON drug_cache(rxcui);
CREATE INDEX IF NOT EXISTS drug_cache_drug_name_index ON drug_cache(drug_name);

-- Create cache table (for Laravel cache)
CREATE TABLE IF NOT EXISTS cache (
    key VARCHAR(255) PRIMARY KEY,
    value TEXT NOT NULL,
    expiration INTEGER NOT NULL
);

-- Create cache_locks table (for Laravel cache locks)
CREATE TABLE IF NOT EXISTS cache_locks (
    key VARCHAR(255) PRIMARY KEY,
    owner VARCHAR(255) NOT NULL,
    expiration INTEGER NOT NULL
);

-- Create jobs table (for Laravel queue)
CREATE TABLE IF NOT EXISTS jobs (
    id BIGSERIAL PRIMARY KEY,
    queue VARCHAR(255) NOT NULL,
    payload TEXT NOT NULL,
    attempts SMALLINT NOT NULL,
    reserved_at INTEGER NULL,
    available_at INTEGER NOT NULL,
    created_at INTEGER NOT NULL
);

-- Add index for jobs
CREATE INDEX IF NOT EXISTS jobs_queue_index ON jobs(queue);

-- Create failed_jobs table (for Laravel failed queue jobs)
CREATE TABLE IF NOT EXISTS failed_jobs (
    id BIGSERIAL PRIMARY KEY,
    uuid VARCHAR(255) NOT NULL UNIQUE,
    connection TEXT NOT NULL,
    queue TEXT NOT NULL,
    payload TEXT NOT NULL,
    exception TEXT NOT NULL,
    failed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Add index for failed_jobs
CREATE INDEX IF NOT EXISTS failed_jobs_uuid_index ON failed_jobs(uuid);

-- Create job_batches table (for Laravel job batching)
CREATE TABLE IF NOT EXISTS job_batches (
    id VARCHAR(255) PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    total_jobs INTEGER NOT NULL,
    pending_jobs INTEGER NOT NULL,
    failed_jobs INTEGER NOT NULL,
    failed_job_ids TEXT NOT NULL,
    options TEXT NULL,
    cancelled_at INTEGER NULL,
    created_at INTEGER NOT NULL,
    finished_at INTEGER NULL
);

-- Verify tables were created
SELECT 
    table_name,
    (SELECT COUNT(*) FROM information_schema.columns WHERE table_name = t.table_name) as column_count
FROM information_schema.tables t
WHERE table_schema = 'public'
ORDER BY table_name;
