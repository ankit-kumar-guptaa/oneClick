-- OneClick Insurance — transaction core
-- New tables only. Nothing existing is altered; the marketing site and admin panel
-- keep using users, enquiries, visitors, settings exactly as they do today.
--
-- Run with:  mysql -h HOST -u USER -p DB < db/migrations/001_transaction_core.sql

-- A quote is the whole customer journey up to proposal creation.
-- `envelope` holds the insurer's own JSON, carried forward untouched between steps.
CREATE TABLE IF NOT EXISTS quotes (
    id                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    uuid               CHAR(36)        NOT NULL,
    user_id            INT UNSIGNED    NULL,
    insurer            VARCHAR(32)     NOT NULL DEFAULT 'indusind',
    product_code       VARCHAR(16)     NOT NULL,
    status             ENUM('draft','quoted','proposal_pending','proposal_created','completed','abandoned')
                                       NOT NULL DEFAULT 'draft',
    envelope           JSON            NULL,
    premium_final      DECIMAL(12,2)   NULL,
    customer_snapshot  JSON            NULL,
    source             VARCHAR(64)     NULL,
    ip_address         VARBINARY(16)   NULL,
    created_at         TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at         TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_quotes_uuid (uuid),
    KEY idx_quotes_user (user_id),
    KEY idx_quotes_status_created (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- A proposal exists at the insurer. It cannot be un-created, only paid or left to expire.
CREATE TABLE IF NOT EXISTS proposals (
    id                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    quote_id           BIGINT UNSIGNED NOT NULL,
    proposal_no        VARCHAR(40)     NULL,
    quote_no           VARCHAR(40)     NULL,
    final_premium      DECIMAL(12,2)   NOT NULL,
    -- UNIQUE is the whole point: a double-submitted form returns the existing proposal
    -- instead of creating a second one the customer would then be asked to pay for.
    idempotency_key    CHAR(64)        NOT NULL,
    envelope           JSON            NULL,
    status             ENUM('creating','created','referred','failed','unknown')
                                       NOT NULL DEFAULT 'creating',
    referral_message   TEXT            NULL,
    created_at         TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at         TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_proposals_idempotency (idempotency_key),
    KEY idx_proposals_quote (quote_id),
    KEY idx_proposals_no (proposal_no),
    CONSTRAINT fk_proposals_quote FOREIGN KEY (quote_id) REFERENCES quotes (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Payment. `raw_return` is the gateway's redirect string, kept for audit only.
-- It is never the basis for marking a payment successful: see verified_at.
CREATE TABLE IF NOT EXISTS payments (
    id                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    proposal_id        BIGINT UNSIGNED NOT NULL,
    amount             DECIMAL(12,2)   NOT NULL,
    gateway            VARCHAR(32)     NOT NULL DEFAULT 'billdesk',
    gateway_txn_no     VARCHAR(64)     NULL,
    policy_no          VARCHAR(40)     NULL,
    status             ENUM('initiated','paid','failed','unknown')
                                       NOT NULL DEFAULT 'initiated',
    raw_return         TEXT            NULL,
    -- NULL until a server-to-server status call confirmed it. A paid row with
    -- verified_at NULL is a bug.
    verified_at        TIMESTAMP       NULL DEFAULT NULL,
    reconcile_attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_at         TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at         TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_payments_proposal (proposal_id),
    -- The reconciler's query: everything stuck and unverified.
    KEY idx_payments_status_created (status, created_at),
    KEY idx_payments_txn (gateway_txn_no),
    CONSTRAINT fk_payments_proposal FOREIGN KEY (proposal_id) REFERENCES proposals (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- An issued policy. user_id is nullable: a policy may be bought logged-out and
-- attached to an account later by mobile or email.
CREATE TABLE IF NOT EXISTS policies (
    id                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id            INT UNSIGNED    NULL,
    proposal_id        BIGINT UNSIGNED NOT NULL,
    policy_no          VARCHAR(40)     NOT NULL,
    insurer            VARCHAR(32)     NOT NULL DEFAULT 'indusind',
    product_code       VARCHAR(16)     NOT NULL,
    product_name       VARCHAR(120)    NULL,
    insured_name       VARCHAR(160)    NULL,
    customer_email     VARCHAR(160)    NULL,
    customer_mobile    VARCHAR(20)     NULL,
    sum_insured        DECIMAL(14,2)   NULL,
    premium            DECIMAL(12,2)   NULL,
    start_date         DATE            NULL,
    end_date           DATE            NULL,
    created_at         TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_policies_no (policy_no),
    KEY idx_policies_user (user_id),
    KEY idx_policies_mobile (customer_mobile),
    KEY idx_policies_expiry (end_date),
    CONSTRAINT fk_policies_proposal FOREIGN KEY (proposal_id) REFERENCES proposals (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Every upstream call, masked. This is the answer to "what exactly did you send us?"
-- Payloads here are PII-masked by ApiLogger before they ever reach this table.
CREATE TABLE IF NOT EXISTS insurer_api_calls (
    id                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    quote_id           BIGINT UNSIGNED NULL,
    insurer            VARCHAR(32)     NOT NULL,
    endpoint           VARCHAR(160)    NOT NULL,
    http_status        SMALLINT UNSIGNED NULL,
    request_masked     JSON            NULL,
    response_masked    JSON            NULL,
    error_text         TEXT            NULL,
    duration_ms        INT UNSIGNED    NULL,
    trace_id           VARCHAR(80)     NULL,
    created_at         TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_api_calls_quote (quote_id),
    KEY idx_api_calls_created (created_at),
    KEY idx_api_calls_trace (trace_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
