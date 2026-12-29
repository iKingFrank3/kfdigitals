> **ACTIVE MAINTAINED VERSION** — updated at each owner gate per refinement R5. The byte-for-byte original is preserved at `docs/growth/contract/v1/SCHEMA.md` (md5 verified). Amendments approved after v1 are listed in the **Active Amendments** section appended at the end of this document; where amendments conflict with v1 text, the amendment governs.

# KF Digitals — Demand-Driven Website & Market Asset Platform
## Database specification | Devin SWE 2.1

Baseline: existing CI4 main at commit `460b27b67460435fc3c216c69b69755e38a8d814`. This is the exact **proposed additive database contract**, not an export of production. Convert the DDL into ordered CI4 migrations; do not replace historical migrations or the baseline schema. Verify actual deployed columns, indexes, engines and signedness before applying. New table names are canonical.

## 1. Existing schema retained

| Existing table | Link from new tables / use |
|---|---|
| users | Signed INT id; existing admin/va/user identity; customer and provider account are the same account. |
| industries, templates | Signed INT id; reuse industry taxonomy and template manifest. |
| user_templates | Signed INT id, user_id, template_id; existing owned site, draft_content/content, plan/cycle/domain. No fake market-asset users. |
| leads, site_drafts | Signed INT id; existing B2B prospect and preview workflow; not consumer leads. |
| production_tasks | Existing paid site production workflow, unique draft/user pair. |
| staff_capabilities, staff_audit | Existing capabilities and audit; capability VARCHAR(40). |
| legal_documents, legal_document_versions, user_legal_acceptances, consent_events, billing_authorizations | Existing versioned consent/authorization; signed INT primary IDs. |
| communication_suppressions, privacy_requests, compliance_notifications | Existing compliance and notification infrastructure. |
| stripe_events | Existing verified webhook deduplication; reuse, do not create second inbox. |
| booking_requests, contact_submissions | Existing customer inbound/marketing; unchanged and distinct from market consumer leads. |
| service_purchases | Existing add-ons; do not repurpose (unsigned IDs differ). |

No destructive alterations to these tables. The only specified existing-table change is additive growth processing state on stripe_events (Section 4); legacy dedupe rows retain their behavior. Add any necessary FK reference indexes only after inspecting the live schema. Seed capability keys from ARCHITECTURE.md via existing grant workflow; do not grant automatically to all VAs. Existing content JSON remains authoritative for customer sites. New public slugs use the same centralized host claim service; no direct writes to registered username paths outside that service.

## 2. Conventions

- New PKs BIGINT UNSIGNED AUTO_INCREMENT; old-table references INT SIGNED. All new tables InnoDB, DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci. Table declarations below assume that default (migration must set explicitly). Named indexes/constraints must fit database name limits. FK action default RESTRICT; historical commercial or evidence records are never cascade-deleted. Soft retirement plus privacy erasure of eligible fields.
- UTC DATETIME throughout; application writes UTC. Monetary fields store integer USD cents; external costs in USD micros (1,000,000 = $1), never floats. CHAR(64) digests lowercase hex SHA-256, keyed HMAC for contact fingerprints, normalized host and opaque tokens. JSON uses database JSON type (MariaDB validated LONGTEXT); structured payloads must pass service validation. NULL means unknown/not applicable; never insert zero measured demand for missing observations.
- All timestamps without DEFAULT are explicitly written by service. Positive IDs are internal, never access credentials. Public tokens generated from random 32-byte values, stored only as hashes. Exact status enums below enforce state set; services enforce legal transitions. Date ranges half-open [start,end); financial quantities checked transactionally.
- Encryption envelope: VARBINARY/BLOB stores authenticated encryption with random nonce and key identifier in the envelope, using secrets stored outside DB. Raw contact information not copied into evidence, outbox, CRM notes, or analytics.

## 3. Research, opportunity and provider intelligence

```sql
CREATE TABLE markets (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  market_key CHAR(64) NOT NULL UNIQUE,
  industry_id INT NULL,
  service_key VARCHAR(100) NOT NULL,
  service_name VARCHAR(150) NOT NULL,
  country CHAR(2) NOT NULL DEFAULT 'US',
  state_code CHAR(2) NOT NULL,
  geo_type ENUM('city','county','zip','metro','radius') NOT NULL,
  geo_key VARCHAR(150) NOT NULL,
  geo_name VARCHAR(190) NOT NULL,
  city VARCHAR(120) NULL,
  postal_code VARCHAR(12) NULL,
  latitude DECIMAL(9,6) NULL,
  longitude DECIMAL(9,6) NULL,
  radius_miles DECIMAL(7,2) NULL,
  timezone VARCHAR(64) NOT NULL,
  status ENUM('discovered','researching','review','approved','held','rejected','active','paused','retired') NOT NULL DEFAULT 'discovered',
  approved_score_id BIGINT UNSIGNED NULL,
  reviewed_by INT NULL,
  reviewed_at DATETIME NULL,
  review_reason TEXT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  FOREIGN KEY (industry_id) REFERENCES industries(id),
  FOREIGN KEY (reviewed_by) REFERENCES users(id),
  INDEX market_search (status,state_code,service_key),
  INDEX market_geo (country,geo_type,geo_key)
);
CREATE TABLE market_staff_assignments (
  market_id BIGINT UNSIGNED NOT NULL,
  user_id INT NOT NULL,
  assigned_by INT NOT NULL,
  assigned_at DATETIME NOT NULL,
  PRIMARY KEY (market_id,user_id),
  FOREIGN KEY (market_id) REFERENCES markets(id),
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (assigned_by) REFERENCES users(id),
  INDEX (user_id)
);
CREATE TABLE research_schedules (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  filters JSON NOT NULL,
  interval_minutes INT UNSIGNED NOT NULL,
  timezone VARCHAR(64) NOT NULL,
  enabled TINYINT(1) NOT NULL DEFAULT 0,
  next_run_at DATETIME NULL,
  last_run_at DATETIME NULL,
  created_by INT NOT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  FOREIGN KEY (created_by) REFERENCES users(id),
  INDEX (enabled,next_run_at),
  CHECK (interval_minutes >= 60)
);
CREATE TABLE research_runs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  schedule_id BIGINT UNSIGNED NULL,
  market_id BIGINT UNSIGNED NULL,
  requested_by INT NULL,
  trigger_type ENUM('manual','scheduled','refresh') NOT NULL,
  run_key CHAR(64) NOT NULL UNIQUE,
  filters JSON NOT NULL,
  status ENUM('queued','running','complete','partial','failed','cancelled') NOT NULL,
  source_summary JSON NULL,
  error_code VARCHAR(100) NULL,
  created_at DATETIME NOT NULL,
  started_at DATETIME NULL,
  completed_at DATETIME NULL,
  FOREIGN KEY (schedule_id) REFERENCES research_schedules(id),
  FOREIGN KEY (market_id) REFERENCES markets(id),
  FOREIGN KEY (requested_by) REFERENCES users(id),
  INDEX (status,created_at)
);
CREATE TABLE research_evidence (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  market_id BIGINT UNSIGNED NOT NULL,
  run_id BIGINT UNSIGNED NULL,
  evidence_key CHAR(64) NOT NULL UNIQUE,
  criterion ENUM('demand','supply','unmet_need','economics','partner_fit','growth','organic_competition','other') NOT NULL,
  source_type ENUM('keyword_api','places_api','serp_api','census','public_directory','manual','first_party','provider_interview','other') NOT NULL,
  source_name VARCHAR(120) NOT NULL,
  source_url VARCHAR(2048) NULL,
  source_ref VARCHAR(255) NULL,
  observed_at DATETIME NOT NULL,
  period_start DATE NULL,
  period_end DATE NULL,
  source_geo_key VARCHAR(190) NOT NULL,
  metric_key VARCHAR(100) NOT NULL,
  metric_value DECIMAL(20,6) NULL,
  unit VARCHAR(60) NULL,
  result_state ENUM('observed','not_found','unknown','error') NOT NULL,
  confidence DECIMAL(5,4) NULL,
  notes TEXT NULL,
  facts JSON NULL,
  valid_until DATETIME NULL,
  recorded_by INT NULL,
  created_at DATETIME NOT NULL,
  FOREIGN KEY (market_id) REFERENCES markets(id),
  FOREIGN KEY (run_id) REFERENCES research_runs(id),
  FOREIGN KEY (recorded_by) REFERENCES users(id),
  INDEX (market_id,criterion,observed_at),
  CHECK (confidence IS NULL OR confidence BETWEEN 0 AND 1)
);
CREATE TABLE market_scores (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  market_id BIGINT UNSIGNED NOT NULL,
  run_id BIGINT UNSIGNED NULL,
  algorithm_version VARCHAR(30) NOT NULL,
  demand_points DECIMAL(5,2) NULL,
  supply_points DECIMAL(5,2) NULL,
  unmet_need_points DECIMAL(5,2) NULL,
  economics_points DECIMAL(5,2) NULL,
  partner_fit_points DECIMAL(5,2) NULL,
  growth_points DECIMAL(5,2) NULL,
  lower_score DECIMAL(5,2) NOT NULL,
  upper_score DECIMAL(5,2) NOT NULL,
  evidence_coverage DECIMAL(5,4) NOT NULL,
  rationale JSON NOT NULL,
  created_at DATETIME NOT NULL,
  FOREIGN KEY (market_id) REFERENCES markets(id),
  FOREIGN KEY (run_id) REFERENCES research_runs(id),
  INDEX (market_id,created_at),
  CHECK (demand_points IS NULL OR demand_points BETWEEN 0 AND 25),
  CHECK (supply_points IS NULL OR supply_points BETWEEN 0 AND 25),
  CHECK (unmet_need_points IS NULL OR unmet_need_points BETWEEN 0 AND 20),
  CHECK (economics_points IS NULL OR economics_points BETWEEN 0 AND 15),
  CHECK (partner_fit_points IS NULL OR partner_fit_points BETWEEN 0 AND 10),
  CHECK (growth_points IS NULL OR growth_points BETWEEN 0 AND 5),
  CHECK (lower_score BETWEEN 0 AND 100 AND upper_score BETWEEN lower_score AND 100),
  CHECK (evidence_coverage BETWEEN 0 AND 1)
);
CREATE TABLE market_score_evidence (
  score_id BIGINT UNSIGNED NOT NULL,
  evidence_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (score_id,evidence_id),
  FOREIGN KEY (score_id) REFERENCES market_scores(id),
  FOREIGN KEY (evidence_id) REFERENCES research_evidence(id)
);
ALTER TABLE markets ADD CONSTRAINT fk_market_approved_score
  FOREIGN KEY (approved_score_id) REFERENCES market_scores(id);
CREATE TABLE market_keywords (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  market_id BIGINT UNSIGNED NOT NULL,
  keyword VARCHAR(255) NOT NULL,
  keyword_hash CHAR(64) NOT NULL,
  locale VARCHAR(16) NOT NULL DEFAULT 'en-US',
  intent ENUM('transactional','commercial','informational','navigational','unknown') NOT NULL,
  cluster_key VARCHAR(100) NULL,
  opportunity_score DECIMAL(5,2) NULL,
  priority ENUM('high','medium','low','excluded') NOT NULL DEFAULT 'medium',
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  UNIQUE (market_id,keyword_hash,locale),
  FOREIGN KEY (market_id) REFERENCES markets(id),
  CHECK (opportunity_score IS NULL OR opportunity_score BETWEEN 0 AND 100)
);
CREATE TABLE keyword_observations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  keyword_id BIGINT UNSIGNED NOT NULL,
  evidence_id BIGINT UNSIGNED NULL,
  observation_key CHAR(64) NOT NULL UNIQUE,
  source VARCHAR(60) NOT NULL,
  source_geo_key VARCHAR(190) NOT NULL,
  observed_at DATETIME NOT NULL,
  period_start DATE NULL,
  period_end DATE NULL,
  monthly_searches INT UNSIGNED NULL,
  cpc_low_cents INT UNSIGNED NULL,
  cpc_high_cents INT UNSIGNED NULL,
  organic_difficulty DECIMAL(5,2) NULL,
  paid_competition DECIMAL(5,4) NULL,
  trend JSON NULL,
  result_state ENUM('observed','not_found','unknown','error') NOT NULL,
  FOREIGN KEY (keyword_id) REFERENCES market_keywords(id),
  FOREIGN KEY (evidence_id) REFERENCES research_evidence(id),
  INDEX (keyword_id,observed_at),
  CHECK (organic_difficulty IS NULL OR organic_difficulty BETWEEN 0 AND 100),
  CHECK (paid_competition IS NULL OR paid_competition BETWEEN 0 AND 1)
);
CREATE TABLE provider_profiles (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL UNIQUE,
  business_name VARCHAR(190) NOT NULL,
  website_url VARCHAR(2048) NULL,
  public_phone VARCHAR(40) NULL,
  public_email VARCHAR(190) NULL,
  status ENUM('pending','approved','suspended','rejected','retired') NOT NULL DEFAULT 'pending',
  verified_by INT NULL,
  verified_at DATETIME NULL,
  review_notes TEXT NULL,
  last_capacity_check_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (verified_by) REFERENCES users(id),
  INDEX (status)
);
CREATE TABLE market_businesses (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  market_id BIGINT UNSIGNED NOT NULL,
  business_key CHAR(64) NOT NULL,
  name VARCHAR(190) NOT NULL,
  website_url VARCHAR(2048) NULL,
  source_place_id VARCHAR(255) NULL,
  prospect_lead_id INT NULL,
  provider_id BIGINT UNSIGNED NULL,
  role_type ENUM('supplier','organic_competitor','both','unknown') NOT NULL,
  service_fit ENUM('confirmed','possible','excluded','unknown') NOT NULL,
  active_state ENUM('active','inactive','unknown') NOT NULL DEFAULT 'unknown',
  review_count INT UNSIGNED NULL,
  rating DECIMAL(2,1) NULL,
  last_verified_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  UNIQUE (market_id,business_key),
  FOREIGN KEY (market_id) REFERENCES markets(id),
  FOREIGN KEY (prospect_lead_id) REFERENCES leads(id),
  FOREIGN KEY (provider_id) REFERENCES provider_profiles(id),
  INDEX (market_id,service_fit,active_state),
  CHECK (rating IS NULL OR rating BETWEEN 0 AND 5)
);
CREATE TABLE market_business_evidence (
  business_id BIGINT UNSIGNED NOT NULL,
  evidence_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (business_id,evidence_id),
  FOREIGN KEY (business_id) REFERENCES market_businesses(id),
  FOREIGN KEY (evidence_id) REFERENCES research_evidence(id)
);
CREATE TABLE provider_markets (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  provider_id BIGINT UNSIGNED NOT NULL,
  market_id BIGINT UNSIGNED NOT NULL,
  coverage JSON NOT NULL,
  status ENUM('pending','approved','paused','rejected') NOT NULL DEFAULT 'pending',
  capacity_state ENUM('available','unavailable','unknown') NOT NULL DEFAULT 'unknown',
  max_leads_daily INT UNSIGNED NULL,
  capacity_verified_at DATETIME NULL,
  capacity_valid_until DATETIME NULL,
  lead_price_cents INT UNSIGNED NULL,
  reviewed_by INT NULL,
  reviewed_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  UNIQUE (provider_id,market_id),
  FOREIGN KEY (provider_id) REFERENCES provider_profiles(id),
  FOREIGN KEY (market_id) REFERENCES markets(id),
  FOREIGN KEY (reviewed_by) REFERENCES users(id),
  INDEX (market_id,status,capacity_state,capacity_valid_until)
);
CREATE TABLE provider_credentials (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  provider_id BIGINT UNSIGNED NOT NULL,
  market_id BIGINT UNSIGNED NULL,
  credential_type ENUM('identity','business','license','insurance','other') NOT NULL,
  issuer VARCHAR(190) NULL,
  private_file_ref VARCHAR(255) NULL,
  proof_hash CHAR(64) NULL,
  status ENUM('pending','verified','rejected','expired') NOT NULL,
  expires_at DATETIME NULL,
  checked_by INT NULL,
  checked_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  FOREIGN KEY (provider_id) REFERENCES provider_profiles(id),
  FOREIGN KEY (market_id) REFERENCES markets(id),
  FOREIGN KEY (checked_by) REFERENCES users(id),
  INDEX (provider_id,status,expires_at)
);
```

Research identity: market_key = SHA-256 of canonical country, service_key, geo_type/geo_key and normalized radius if applicable. score bounds = sum known points and sum known + all missing maximums; coverage = weight of reliably scored criteria / 100 (not a guess at demand). Approved score must belong to same market, evidence must be same market and sufficiently current; immutable observations and scored revisions. Candidates deduped within market by verified business identity with aliases checked in service. Provider capacity requires fresh explicit evidence, not review count. No raw restricted Places data retained beyond applicable terms; store permitted refs/aggregates and expiry semantics, purge cache as required.

## 4. KF-owned assets, host registry and commerce

```sql
CREATE TABLE market_assets (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  market_id BIGINT UNSIGNED NOT NULL UNIQUE,
  template_id INT NOT NULL,
  name VARCHAR(190) NOT NULL,
  status ENUM('draft','published','paused','retired') NOT NULL DEFAULT 'draft',
  neutral_draft JSON NOT NULL,
  neutral_content JSON NULL,
  content_hash CHAR(64) NULL,
  lock_version INT UNSIGNED NOT NULL DEFAULT 0,
  auto_seo_enabled TINYINT(1) NOT NULL DEFAULT 0,
  approved_by INT NULL,
  published_at DATETIME NULL,
  created_by INT NOT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  FOREIGN KEY (market_id) REFERENCES markets(id),
  FOREIGN KEY (template_id) REFERENCES templates(id),
  FOREIGN KEY (approved_by) REFERENCES users(id),
  FOREIGN KEY (created_by) REFERENCES users(id),
  INDEX (status)
);
CREATE TABLE host_claims (
  host_label VARCHAR(63) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
  claim_type ENUM('reserved','customer','market_asset') NOT NULL,
  user_id INT NULL,
  market_asset_id BIGINT UNSIGNED NULL UNIQUE,
  created_at DATETIME NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (market_asset_id) REFERENCES market_assets(id),
  CHECK (
    (claim_type='reserved' AND user_id IS NULL AND market_asset_id IS NULL) OR
    (claim_type='customer' AND user_id IS NOT NULL AND market_asset_id IS NULL) OR
    (claim_type='market_asset' AND user_id IS NULL AND market_asset_id IS NOT NULL)
  ),
  INDEX (user_id)
);
CREATE TABLE growth_catalog (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sku VARCHAR(80) NOT NULL UNIQUE,
  product_type ENUM('website_package','site_copy','asset_lease','exclusive_lead','managed_seo') NOT NULL,
  name VARCHAR(190) NOT NULL,
  description TEXT NOT NULL,
  amount_cents INT UNSIGNED NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'USD',
  term_months TINYINT UNSIGNED NULL,
  billing_cycle ENUM('one_time','monthly') NOT NULL,
  stripe_price_id VARCHAR(255) NULL,
  scope_json JSON NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 0,
  updated_by INT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  FOREIGN KEY (updated_by) REFERENCES users(id),
  CHECK (term_months IS NULL OR term_months IN (3,6,12)),
  CHECK ((product_type='asset_lease' AND term_months IS NOT NULL) OR
         (product_type<>'asset_lease' AND term_months IS NULL)),
  CHECK ((product_type='managed_seo' AND billing_cycle='monthly') OR
         (product_type<>'managed_seo' AND billing_cycle='one_time'))
);
CREATE TABLE growth_offers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  token_hash CHAR(64) NOT NULL UNIQUE,
  catalog_id BIGINT UNSIGNED NULL,
  purpose ENUM('website_package','site_copy','asset_lease','exclusive_lead','managed_seo') NOT NULL,
  buyer_user_id INT NULL,
  prospect_lead_id INT NULL,
  provider_id BIGINT UNSIGNED NULL,
  asset_id BIGINT UNSIGNED NULL,
  target_site_id INT NULL,
  draft_id INT NULL,
  consumer_lead_id BIGINT UNSIGNED NULL,
  source_revision_id BIGINT UNSIGNED NULL,
  amount_cents INT UNSIGNED NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'USD',
  snapshot JSON NOT NULL,
  snapshot_hash CHAR(64) NOT NULL,
  legal_version_id INT NOT NULL,
  status ENUM('draft','issued','accepted','expired','revoked') NOT NULL,
  expires_at DATETIME NOT NULL,
  approved_by INT NOT NULL,
  created_at DATETIME NOT NULL,
  FOREIGN KEY (catalog_id) REFERENCES growth_catalog(id),
  FOREIGN KEY (buyer_user_id) REFERENCES users(id),
  FOREIGN KEY (prospect_lead_id) REFERENCES leads(id),
  FOREIGN KEY (provider_id) REFERENCES provider_profiles(id),
  FOREIGN KEY (asset_id) REFERENCES market_assets(id),
  FOREIGN KEY (target_site_id) REFERENCES user_templates(id),
  FOREIGN KEY (draft_id) REFERENCES site_drafts(id),
  FOREIGN KEY (legal_version_id) REFERENCES legal_document_versions(id),
  INDEX (buyer_user_id,status),
  INDEX (asset_id,status,expires_at)
);
CREATE TABLE growth_orders (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id CHAR(32) NOT NULL UNIQUE,
  offer_id BIGINT UNSIGNED NOT NULL UNIQUE,
  buyer_user_id INT NULL,
  acceptance_id INT NOT NULL,
  billing_authorization_id INT NULL,
  status ENUM('pending','processing','paid','fulfilled','cancelled','failed','refund_pending','refunded','partially_refunded','disputed','review') NOT NULL,
  expected_amount_cents INT UNSIGNED NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'USD',
  stripe_checkout_session_id VARCHAR(255) NULL UNIQUE,
  stripe_payment_intent_id VARCHAR(255) NULL UNIQUE,
  stripe_customer_id VARCHAR(255) NULL,
  fulfilled_site_id INT NULL UNIQUE,
  paid_at DATETIME NULL,
  fulfilled_at DATETIME NULL,
  review_reason VARCHAR(255) NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  FOREIGN KEY (offer_id) REFERENCES growth_offers(id),
  FOREIGN KEY (buyer_user_id) REFERENCES users(id),
  FOREIGN KEY (acceptance_id) REFERENCES user_legal_acceptances(id),
  FOREIGN KEY (billing_authorization_id) REFERENCES billing_authorizations(id),
  FOREIGN KEY (fulfilled_site_id) REFERENCES user_templates(id),
  INDEX (buyer_user_id,status,created_at),
  INDEX (status,updated_at)
);
-- Additive columns on the existing verified webhook inbox; old app inserts
-- continue to default to legacy state after code rollback.
ALTER TABLE stripe_events
  ADD COLUMN growth_order_id BIGINT UNSIGNED NULL,
  ADD COLUMN growth_object_id VARCHAR(255) NULL,
  ADD COLUMN growth_processing_state ENUM('legacy','received','processing','done','retry','dead') NOT NULL DEFAULT 'legacy',
  ADD COLUMN growth_attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  ADD COLUMN growth_lock_token CHAR(64) NULL,
  ADD COLUMN growth_locked_until DATETIME NULL,
  ADD COLUMN growth_next_attempt_at DATETIME NULL,
  ADD COLUMN growth_processed_at DATETIME NULL,
  ADD COLUMN growth_error_code VARCHAR(100) NULL,
  ADD INDEX idx_growth_event_replay (growth_processing_state,growth_next_attempt_at),
  ADD CONSTRAINT fk_stripe_growth_order FOREIGN KEY (growth_order_id) REFERENCES growth_orders(id);
CREATE TABLE asset_leases (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  asset_id BIGINT UNSIGNED NOT NULL,
  provider_id BIGINT UNSIGNED NOT NULL,
  offer_id BIGINT UNSIGNED NOT NULL UNIQUE,
  order_id BIGINT UNSIGNED NULL UNIQUE,
  mode ENUM('branded','redirect') NOT NULL,
  term_months TINYINT UNSIGNED NOT NULL,
  timezone VARCHAR(64) NOT NULL,
  starts_at DATETIME NOT NULL,
  ends_at DATETIME NOT NULL,
  status ENUM('reserved','pending_activation','active','expired','ended','suspended','cancelled') NOT NULL,
  reserved_until DATETIME NULL,
  overlay_draft JSON NULL,
  overlay_content JSON NULL,
  overlay_hash CHAR(64) NULL,
  lock_version INT UNSIGNED NOT NULL DEFAULT 0,
  redirect_url VARCHAR(2048) NULL,
  redirect_verified_at DATETIME NULL,
  redirect_valid_until DATETIME NULL,
  redirect_verified_by INT NULL,
  lead_inclusion ENUM('included','none') NOT NULL DEFAULT 'included',
  approved_by INT NULL,
  activated_at DATETIME NULL,
  ended_at DATETIME NULL,
  end_reason VARCHAR(255) NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  FOREIGN KEY (asset_id) REFERENCES market_assets(id),
  FOREIGN KEY (provider_id) REFERENCES provider_profiles(id),
  FOREIGN KEY (offer_id) REFERENCES growth_offers(id),
  FOREIGN KEY (order_id) REFERENCES growth_orders(id),
  FOREIGN KEY (redirect_verified_by) REFERENCES users(id),
  FOREIGN KEY (approved_by) REFERENCES users(id),
  INDEX (asset_id,status,starts_at,ends_at),
  INDEX (provider_id,status),
  INDEX (status,ends_at),
  CHECK (term_months IN (3,6,12)),
  CHECK (starts_at < ends_at),
  CHECK (mode<>'redirect' OR lead_inclusion='none')
);
CREATE TABLE growth_payments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id BIGINT UNSIGNED NOT NULL,
  event_id VARCHAR(255) NOT NULL,
  event_item_key CHAR(64) NOT NULL UNIQUE,
  stripe_object_id VARCHAR(255) NOT NULL,
  action ENUM('payment','invoice_payment','refund','dispute_debit','dispute_reversal') NOT NULL,
  amount_cents BIGINT NOT NULL,
  currency CHAR(3) NOT NULL,
  occurred_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL,
  UNIQUE (stripe_object_id,action),
  FOREIGN KEY (order_id) REFERENCES growth_orders(id),
  INDEX (order_id,occurred_at),
  CHECK (amount_cents <> 0)
);
CREATE TABLE growth_subscriptions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id BIGINT UNSIGNED NOT NULL UNIQUE,
  site_id INT NOT NULL,
  stripe_subscription_id VARCHAR(255) NOT NULL UNIQUE,
  stripe_price_id VARCHAR(255) NOT NULL,
  status ENUM('incomplete','trialing','active','past_due','unpaid','cancelled','paused','review') NOT NULL,
  period_start DATETIME NULL,
  period_end DATETIME NULL,
  cancel_at_period_end TINYINT(1) NOT NULL DEFAULT 0,
  last_reconciled_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  FOREIGN KEY (order_id) REFERENCES growth_orders(id),
  FOREIGN KEY (site_id) REFERENCES user_templates(id),
  INDEX (site_id,status,period_end)
);
```

Host claims must be exact normalized ASCII DNS labels, collision-safe with active/dormant usernames and reserved path names. Claim has at most one KF asset. Asset labels never reassigned to a customer or deleted on lease expiry. Lease locks: acquire asset row FOR UPDATE, reject overlapping nonterminal reservations/leases (allow expired reservations to be marked cancelled under lock), ensure same provider/asset/order/offer facts, effective paid state and date bounds. SQL CHECK alone cannot enforce interval exclusion. Pending reservation cannot switch provider or terms after issuance. At most one active managed SEO subscription per site enforced under user_templates row lock; historical subscriptions preserved. Offer immutable after issue; snapshot includes product/SKU, line items, price in cents, scope, dates, term, mode, rights, verified destination when applicable, lead inclusion, version/hash and legal acceptance requirements. Buyer must match order acceptance and account; if buyer initially unknown, safely bind only using verified onboarding flow. Order status derived via verified Stripe data; payment ledger uses unique actual Stripe charge/invoice/refund/dispute balance transaction references, not a new row for every duplicate event; debit/refund negative, payments/reversals positive. Gross payment/invoice actions cannot count the same charge twice. Use existing stripe_events for event processing, persist event IDs for traceability. Verified growth event claims store stable Stripe object and order IDs, processing state, attempts and lock expiry; retry fetch authoritative Stripe objects and reconcile from immutable order, ledger and outbox. Existing event_id uniqueness stays intact; no verified raw webhook body stored. Never mark done until durable paid-state/fulfillment job commit. Legacy handler continues using its existing claim rollback; do not route a growth event to legacy handling during rollback. No raw webhook payload or card data.

## 5. Consumer leads, eligibility, exclusive claims and disputes

```sql
CREATE TABLE consumer_leads (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id CHAR(32) NOT NULL UNIQUE,
  market_id BIGINT UNSIGNED NOT NULL,
  asset_id BIGINT UNSIGNED NOT NULL,
  source_lease_id BIGINT UNSIGNED NULL,
  intake_mode ENUM('neutral','branded') NOT NULL,
  landing_path VARCHAR(500) NOT NULL,
  campaign JSON NULL,
  service_key VARCHAR(100) NOT NULL,
  city VARCHAR(120) NOT NULL,
  state_code CHAR(2) NOT NULL,
  postal_code VARCHAR(12) NOT NULL,
  urgency ENUM('asap','week','month','flexible','unknown') NOT NULL,
  public_scope VARCHAR(255) NULL,
  contact_ciphertext MEDIUMBLOB NULL,
  contact_fingerprint CHAR(64) NULL,
  dedupe_window_key CHAR(64) NULL UNIQUE,
  consent_event_id INT NOT NULL,
  consent_legal_version_id INT NOT NULL,
  consent_scope ENUM('matching_provider','named_provider') NOT NULL,
  consented_at DATETIME NOT NULL,
  withdrawn_at DATETIME NULL,
  contact_verified_at DATETIME NULL,
  qualified_by INT NULL,
  qualified_at DATETIME NULL,
  qualification_code VARCHAR(80) NULL,
  status ENUM('new','pending_provider','qualified','available','reserved','sold','assigned','invalid','expired','withdrawn') NOT NULL,
  assigned_provider_id BIGINT UNSIGNED NULL,
  reserved_provider_id BIGINT UNSIGNED NULL,
  reserved_order_id BIGINT UNSIGNED NULL UNIQUE,
  reserved_until DATETIME NULL,
  sold_order_id BIGINT UNSIGNED NULL UNIQUE,
  disclosed_at DATETIME NULL,
  expires_at DATETIME NOT NULL,
  pii_purge_at DATETIME NOT NULL,
  purged_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  FOREIGN KEY (market_id) REFERENCES markets(id),
  FOREIGN KEY (asset_id) REFERENCES market_assets(id),
  FOREIGN KEY (source_lease_id) REFERENCES asset_leases(id),
  FOREIGN KEY (consent_event_id) REFERENCES consent_events(id),
  FOREIGN KEY (consent_legal_version_id) REFERENCES legal_document_versions(id),
  FOREIGN KEY (assigned_provider_id) REFERENCES provider_profiles(id),
  FOREIGN KEY (reserved_provider_id) REFERENCES provider_profiles(id),
  FOREIGN KEY (reserved_order_id) REFERENCES growth_orders(id),
  FOREIGN KEY (sold_order_id) REFERENCES growth_orders(id),
  FOREIGN KEY (qualified_by) REFERENCES users(id),
  INDEX (market_id,status,expires_at),
  INDEX (asset_id,created_at),
  INDEX (assigned_provider_id,status),
  INDEX (reserved_provider_id,reserved_until),
  INDEX (contact_fingerprint,created_at),
  INDEX (pii_purge_at,purged_at),
  CHECK (intake_mode <> 'branded' OR (source_lease_id IS NOT NULL AND assigned_provider_id IS NOT NULL)),
  CHECK (disclosed_at IS NULL OR assigned_provider_id IS NOT NULL)
);
ALTER TABLE growth_offers ADD CONSTRAINT fk_offer_consumer_lead
  FOREIGN KEY (consumer_lead_id) REFERENCES consumer_leads(id);
CREATE TABLE consumer_lead_events (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  lead_id BIGINT UNSIGNED NOT NULL,
  actor_user_id INT NULL,
  provider_id BIGINT UNSIGNED NULL,
  order_id BIGINT UNSIGNED NULL,
  event_type ENUM('intake','verify','qualify','capacity_match','reserve','release','sell','assign','disclose','view','invalidate','expire','withdraw','purge','dispute','reconcile') NOT NULL,
  event_key CHAR(64) NOT NULL UNIQUE,
  reason_code VARCHAR(100) NULL,
  created_at DATETIME NOT NULL,
  FOREIGN KEY (lead_id) REFERENCES consumer_leads(id),
  FOREIGN KEY (actor_user_id) REFERENCES users(id),
  FOREIGN KEY (provider_id) REFERENCES provider_profiles(id),
  FOREIGN KEY (order_id) REFERENCES growth_orders(id),
  INDEX (lead_id,created_at)
);
CREATE TABLE lead_disputes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  lead_id BIGINT UNSIGNED NOT NULL,
  order_id BIGINT UNSIGNED NOT NULL UNIQUE,
  provider_id BIGINT UNSIGNED NOT NULL,
  reason_code ENUM('duplicate','invalid_contact','outside_scope','withdrawn','other') NOT NULL,
  detail_ciphertext BLOB NULL,
  status ENUM('open','review','approved','rejected','refunded','closed') NOT NULL,
  refund_amount_cents INT UNSIGNED NULL,
  resolution_code VARCHAR(100) NULL,
  reviewed_by INT NULL,
  resolved_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  FOREIGN KEY (lead_id) REFERENCES consumer_leads(id),
  FOREIGN KEY (order_id) REFERENCES growth_orders(id),
  FOREIGN KEY (provider_id) REFERENCES provider_profiles(id),
  FOREIGN KEY (reviewed_by) REFERENCES users(id),
  INDEX (status,created_at)
);
```

Contact envelope holds verified name/email/phone, optional service address and private scope. Public scope is a controlled nonidentifying summary; don't show exact address or raw consumer-entered detail. Campaign allowlist contains source/medium/campaign (no arbitrary query strings). Dedupe window key keyed HMAC of normalized verified contact + market/service + time bucket; query contact fingerprint across adjacent buckets and lock dedupe key during submission. If privacy purge required, null both fingerprints and contact envelope when permitted, not financial history. Explicit consent ties existing consent event to selected destination scope and legal version; issue grant/withdrawal event per request and associate using consent_events.source = 'market:' + public_id (39 chars, fits current VARCHAR(40)); consent_events.subject_email may be NULL for anonymous intake where purpose/source and lead grant link suffice; no plaintext consumer fields unnecessarily replicated into consent logs. Existing suppression/withdrawal remains authoritative; status alone insufficient. New event keys are immutable except privacy-restricted redaction. 
Atomic marketplace invariant: lock provider/coverage capacity and lead in deterministic order; only current qualified neutral lead can be offered; price from provider_markets/canonical quote; one hold/reserved order; expiry and fresh scope checked at payment; assigned_provider_id immutable once disclosed; a refunded disclosed lead never reenters marketplace. Lead inclusion for branded mode is assigned to named lessee only if eligible; if unavailable, pause form or waitlist with new consent and no reassignment of existing named-consent data. Record release/rejection/review and outbox atomically. Audit every reveal; no unrestricted provider export.

## 6. Shared SEO system and immutable versions

```sql
CREATE TABLE seo_targets (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  asset_id BIGINT UNSIGNED NULL UNIQUE,
  site_id INT NULL UNIQUE,
  status ENUM('pending','active','paused','retired') NOT NULL DEFAULT 'pending',
  canonical_origin VARCHAR(255) NULL,
  automation_enabled TINYINT(1) NOT NULL DEFAULT 0,
  automation_accepted_at DATETIME NULL,
  automation_accepted_by INT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  FOREIGN KEY (asset_id) REFERENCES market_assets(id),
  FOREIGN KEY (site_id) REFERENCES user_templates(id),
  FOREIGN KEY (automation_accepted_by) REFERENCES users(id),
  CHECK ((asset_id IS NULL AND site_id IS NOT NULL) OR
         (asset_id IS NOT NULL AND site_id IS NULL))
);
CREATE TABLE seo_connections (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  target_id BIGINT UNSIGNED NOT NULL,
  integration ENUM('gsc','ga4','rank','pagespeed') NOT NULL,
  property_ref VARCHAR(512) NULL,
  encrypted_secret_ref VARBINARY(1024) NULL,
  authorized_by INT NULL,
  status ENUM('pending','verified','revoked','error') NOT NULL,
  verified_at DATETIME NULL,
  last_sync_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  UNIQUE (target_id,integration),
  FOREIGN KEY (target_id) REFERENCES seo_targets(id),
  FOREIGN KEY (authorized_by) REFERENCES users(id)
);
CREATE TABLE seo_page_versions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  target_id BIGINT UNSIGNED NOT NULL,
  lease_id BIGINT UNSIGNED NULL,
  scope ENUM('neutral','lease_overlay','customer') NOT NULL,
  revision INT UNSIGNED NOT NULL,
  template_id INT NOT NULL,
  content JSON NOT NULL,
  content_hash CHAR(64) NOT NULL,
  based_on_id BIGINT UNSIGNED NULL,
  reason ENUM('initial','manual','seo','rollback','copy') NOT NULL,
  created_by INT NULL,
  created_at DATETIME NOT NULL,
  UNIQUE (target_id,revision),
  FOREIGN KEY (target_id) REFERENCES seo_targets(id),
  FOREIGN KEY (lease_id) REFERENCES asset_leases(id),
  FOREIGN KEY (template_id) REFERENCES templates(id),
  FOREIGN KEY (based_on_id) REFERENCES seo_page_versions(id),
  FOREIGN KEY (created_by) REFERENCES users(id),
  INDEX (target_id,scope,created_at),
  CHECK ((scope='lease_overlay' AND lease_id IS NOT NULL) OR (scope<>'lease_overlay' AND lease_id IS NULL))
);
ALTER TABLE growth_offers ADD CONSTRAINT fk_offer_source_revision
  FOREIGN KEY (source_revision_id) REFERENCES seo_page_versions(id);
CREATE TABLE seo_keyword_targets (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  target_id BIGINT UNSIGNED NOT NULL,
  keyword_id BIGINT UNSIGNED NOT NULL,
  page_path VARCHAR(500) NOT NULL,
  page_path_hash CHAR(64) NOT NULL,
  geo_key VARCHAR(190) NOT NULL,
  geo_hash CHAR(64) NOT NULL,
  device ENUM('mobile','desktop') NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  UNIQUE (target_id,keyword_id,page_path_hash,geo_hash,device),
  FOREIGN KEY (target_id) REFERENCES seo_targets(id),
  FOREIGN KEY (keyword_id) REFERENCES market_keywords(id)
);
CREATE TABLE seo_rank_observations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  keyword_target_id BIGINT UNSIGNED NOT NULL,
  source VARCHAR(40) NOT NULL,
  observed_on DATE NOT NULL,
  observed_at DATETIME NOT NULL,
  result_type ENUM('organic','map_pack') NOT NULL,
  result_state ENUM('found','not_found','unknown','error') NOT NULL,
  position INT UNSIGNED NULL,
  checked_depth INT UNSIGNED NULL,
  ranking_url VARCHAR(2048) NULL,
  lease_id BIGINT UNSIGNED NULL,
  serving_mode ENUM('neutral','branded','redirect','customer','paused') NOT NULL,
  UNIQUE (keyword_target_id,source,observed_on,result_type),
  FOREIGN KEY (keyword_target_id) REFERENCES seo_keyword_targets(id),
  FOREIGN KEY (lease_id) REFERENCES asset_leases(id),
  CHECK ((result_state='found' AND position > 0) OR (result_state<>'found' AND position IS NULL))
);
CREATE TABLE seo_daily_metrics (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  target_id BIGINT UNSIGNED NOT NULL,
  source ENUM('gsc','ga4','first_party') NOT NULL,
  metric_date DATE NOT NULL,
  grain ENUM('site','page','page_query') NOT NULL,
  dimension_hash CHAR(64) NOT NULL,
  page_path VARCHAR(500) NULL,
  query_text VARCHAR(255) NULL,
  lease_id BIGINT UNSIGNED NULL,
  serving_mode ENUM('neutral','branded','redirect','customer','paused','mixed','unknown') NOT NULL,
  clicks BIGINT UNSIGNED NULL,
  impressions BIGINT UNSIGNED NULL,
  avg_position DECIMAL(9,4) NULL,
  sessions BIGINT UNSIGNED NULL,
  qualified_leads INT UNSIGNED NULL,
  sold_leads INT UNSIGNED NULL,
  redirect_visits BIGINT UNSIGNED NULL,
  finalized TINYINT(1) NOT NULL DEFAULT 0,
  imported_at DATETIME NOT NULL,
  UNIQUE (target_id,source,metric_date,grain,dimension_hash),
  FOREIGN KEY (target_id) REFERENCES seo_targets(id),
  FOREIGN KEY (lease_id) REFERENCES asset_leases(id),
  INDEX (target_id,metric_date)
);
CREATE TABLE seo_audits (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  target_id BIGINT UNSIGNED NOT NULL,
  revision_id BIGINT UNSIGNED NULL,
  source VARCHAR(60) NOT NULL,
  status ENUM('complete','partial','error') NOT NULL,
  findings JSON NOT NULL,
  created_at DATETIME NOT NULL,
  FOREIGN KEY (target_id) REFERENCES seo_targets(id),
  FOREIGN KEY (revision_id) REFERENCES seo_page_versions(id),
  INDEX (target_id,created_at)
);
CREATE TABLE seo_recommendations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  target_id BIGINT UNSIGNED NOT NULL,
  base_revision_id BIGINT UNSIGNED NOT NULL,
  applied_revision_id BIGINT UNSIGNED NULL UNIQUE,
  audit_id BIGINT UNSIGNED NULL,
  risk ENUM('low','review','prohibited') NOT NULL,
  status ENUM('proposed','approved','rejected','stale','published','reverted','failed') NOT NULL,
  patch JSON NOT NULL,
  rationale TEXT NOT NULL,
  evidence_refs JSON NOT NULL,
  keyword_target_refs JSON NOT NULL,
  proposed_by INT NULL,
  approved_by INT NULL,
  customer_approved_by INT NULL,
  approved_at DATETIME NULL,
  customer_approved_at DATETIME NULL,
  applied_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  FOREIGN KEY (target_id) REFERENCES seo_targets(id),
  FOREIGN KEY (base_revision_id) REFERENCES seo_page_versions(id),
  FOREIGN KEY (applied_revision_id) REFERENCES seo_page_versions(id),
  FOREIGN KEY (audit_id) REFERENCES seo_audits(id),
  FOREIGN KEY (proposed_by) REFERENCES users(id),
  FOREIGN KEY (approved_by) REFERENCES users(id),
  FOREIGN KEY (customer_approved_by) REFERENCES users(id),
  INDEX (target_id,status,created_at)
);
CREATE TABLE seo_experiments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  target_id BIGINT UNSIGNED NOT NULL,
  recommendation_id BIGINT UNSIGNED NOT NULL UNIQUE,
  baseline_revision_id BIGINT UNSIGNED NOT NULL,
  change_revision_id BIGINT UNSIGNED NULL,
  scope_key CHAR(64) NOT NULL,
  status ENUM('planned','running','inconclusive','retain','revise','revert','cancelled') NOT NULL,
  baseline_start DATE NOT NULL,
  baseline_end DATE NOT NULL,
  evaluation_start DATE NOT NULL,
  evaluation_end DATE NULL,
  minimum_days SMALLINT UNSIGNED NOT NULL DEFAULT 28,
  min_impressions INT UNSIGNED NOT NULL,
  metric_definition JSON NOT NULL,
  baseline_metrics JSON NOT NULL,
  final_metrics JSON NULL,
  decision_reason TEXT NULL,
  decided_by INT NULL,
  created_at DATETIME NOT NULL,
  decided_at DATETIME NULL,
  FOREIGN KEY (target_id) REFERENCES seo_targets(id),
  FOREIGN KEY (recommendation_id) REFERENCES seo_recommendations(id),
  FOREIGN KEY (baseline_revision_id) REFERENCES seo_page_versions(id),
  FOREIGN KEY (change_revision_id) REFERENCES seo_page_versions(id),
  FOREIGN KEY (decided_by) REFERENCES users(id),
  INDEX (target_id,scope_key,status),
  CHECK (minimum_days >= 28),
  CHECK (baseline_start <= baseline_end AND baseline_end < evaluation_start)
);
```

SEO target XOR; one target per asset or site. Current writable content remains market_assets.neutral_content/asset_leases.overlay_content/user_templates.content; snapshots immutable and consistent with actual published content, snapshot creation transactionally under target/content locks including manual publication. Every new or existing eligible site gets initial snapshot before growth SEO changes; unique revision increment under target lock. Copy source_revision_id must reference source asset's target and permitted scope. Never allow cross-target revision, recommendation, audit, keyword-target or experiment linkage. Validate JSON patches against manifest and evidence. Metric dimension_hash includes normalized page/query plus mode/lease where source supports it; GSC/GA4 aggregates use mixed or unknown if impossible to separate by lease/time; do not infer availability. Do not sum site/page/page_query grains or GSC and GA4 duplicate events. Privacy-filter raw search queries and avoid retention of sensitive PII. GSC average position distinct from local organic rank. First-party conversion and revenue authoritative from consumer_leads/growth_payments; SEO aggregate cache is recomputable with source attribution. Map-pack rank only as permitted for actual authorized provider profile. Concurrent experiment lock on target and affected page scope; reject intersecting substantial changes.

## 7. Durable execution, budgets and attributed expenses

```sql
CREATE TABLE growth_jobs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  idempotency_key CHAR(64) NOT NULL UNIQUE,
  job_type VARCHAR(80) NOT NULL,
  payload JSON NOT NULL,
  status ENUM('queued','running','retry','done','dead','cancelled') NOT NULL,
  priority SMALLINT NOT NULL DEFAULT 0,
  attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  max_attempts SMALLINT UNSIGNED NOT NULL DEFAULT 5,
  available_at DATETIME NOT NULL,
  locked_by VARCHAR(100) NULL,
  lock_token CHAR(64) NULL,
  locked_until DATETIME NULL,
  last_error_code VARCHAR(100) NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  completed_at DATETIME NULL,
  INDEX (status,available_at,priority),
  INDEX (status,locked_until)
);
CREATE TABLE growth_api_budgets (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  integration VARCHAR(60) NOT NULL,
  period_type ENUM('day','month') NOT NULL,
  period_start DATE NOT NULL,
  limit_micros BIGINT UNSIGNED NOT NULL,
  reserved_micros BIGINT UNSIGNED NOT NULL DEFAULT 0,
  spent_micros BIGINT UNSIGNED NOT NULL DEFAULT 0,
  request_limit INT UNSIGNED NULL,
  reserved_requests INT UNSIGNED NOT NULL DEFAULT 0,
  used_requests INT UNSIGNED NOT NULL DEFAULT 0,
  updated_at DATETIME NOT NULL,
  UNIQUE (integration,period_type,period_start)
);
CREATE TABLE growth_api_usage (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  job_id BIGINT UNSIGNED NULL,
  market_id BIGINT UNSIGNED NULL,
  seo_target_id BIGINT UNSIGNED NULL,
  integration VARCHAR(60) NOT NULL,
  request_key CHAR(64) NOT NULL UNIQUE,
  day_budget_id BIGINT UNSIGNED NOT NULL,
  month_budget_id BIGINT UNSIGNED NOT NULL,
  reserved_micros BIGINT UNSIGNED NOT NULL,
  actual_micros BIGINT UNSIGNED NULL,
  status ENUM('reserved','success','failed','unknown','released') NOT NULL,
  http_code SMALLINT UNSIGNED NULL,
  requested_at DATETIME NOT NULL,
  settled_at DATETIME NULL,
  FOREIGN KEY (job_id) REFERENCES growth_jobs(id),
  FOREIGN KEY (market_id) REFERENCES markets(id),
  FOREIGN KEY (seo_target_id) REFERENCES seo_targets(id),
  FOREIGN KEY (day_budget_id) REFERENCES growth_api_budgets(id),
  FOREIGN KEY (month_budget_id) REFERENCES growth_api_budgets(id),
  INDEX (integration,requested_at),
  INDEX (status,requested_at)
);
CREATE TABLE growth_cost_entries (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  market_id BIGINT UNSIGNED NULL,
  asset_id BIGINT UNSIGNED NULL,
  site_id INT NULL,
  order_id BIGINT UNSIGNED NULL,
  cost_type ENUM('ads','labor','fulfillment','hosting','other') NOT NULL,
  cost_micros BIGINT UNSIGNED NOT NULL,
  incurred_on DATE NOT NULL,
  reference_key CHAR(64) NOT NULL UNIQUE,
  note VARCHAR(255) NULL,
  recorded_by INT NOT NULL,
  created_at DATETIME NOT NULL,
  FOREIGN KEY (market_id) REFERENCES markets(id),
  FOREIGN KEY (asset_id) REFERENCES market_assets(id),
  FOREIGN KEY (site_id) REFERENCES user_templates(id),
  FOREIGN KEY (order_id) REFERENCES growth_orders(id),
  FOREIGN KEY (recorded_by) REFERENCES users(id),
  INDEX (market_id,incurred_on)
);
CREATE TABLE growth_outbox (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_key CHAR(64) NOT NULL UNIQUE,
  event_type VARCHAR(80) NOT NULL,
  aggregate_type VARCHAR(60) NOT NULL,
  aggregate_id BIGINT UNSIGNED NOT NULL,
  payload JSON NOT NULL,
  status ENUM('pending','sending','sent','retry','dead') NOT NULL DEFAULT 'pending',
  attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  next_attempt_at DATETIME NOT NULL,
  locked_until DATETIME NULL,
  lock_token CHAR(64) NULL,
  sent_at DATETIME NULL,
  last_error_code VARCHAR(100) NULL,
  created_at DATETIME NOT NULL,
  INDEX (status,next_attempt_at),
  INDEX (aggregate_type,aggregate_id)
);
```

Jobs and outbox payloads contain versioned typed references, never auth tokens, consumer contact or provider private credential data. Reserve worst-case known cost against BOTH day and month rows under locks before network I/O; unknown settled calls retain reservation until reconcile; release only verified unused amount. Request counts and spend updated once per request_key. Reject if unavailable budget or projected over cap, handle real overrun by freezing next calls and alerting. Outbox for notifications/provisioning after commit, idempotent consumer keyed event_key; no external calls inside DB transaction. Manual costs exclude API spend already in usage ledger. Revenue joins offers to orders, growth_payments and asset/provider/lead/site; no double counting invoice charge, no revenue on unpaid order. Gross/net reporting labels costs not yet recorded as incomplete. 

## 8. Relationship and lifecycle invariants (constraints enforced by services)

- markets 1:N research_evidence, market_scores, market_keywords, market_businesses, provider_markets; markets 1:0..1 market_assets; scores N:M evidence; businesses N:M evidence. A run may discover several markets through its evidence rows. No FK shortcut from research to billing authority.
- users 1:0..1 provider_profiles; users 1:N user_templates (existing). provider_profiles N:M markets via provider_markets. A verified business candidate can link existing CRM prospect and provider. market_assets 1:1 host_claims; market_assets 1:N asset_leases/history and consumer_leads. Market/scoped staff grants plus capability both required.
- growth_catalog 1:N offers; offer 1:0..1 order; lease 1:1 offered contract, optional order until payment. Orders 1:N payment ledger rows; website-copy/package order 1:0..1 new fulfilled customer site, not source asset. Managed SEO order 1:0..1 subscription. Neutral lead has at most one paid disclosed order, branded lead assigned to named provider. 
- Consumer lead row linkage to offer/order/lease must match same asset, provider, market and valid consent; once disclosed immutable assignment. Keep legal acceptance/version and source lease history. Purge contact envelope and corresponding consent/contact details per documented retention, retain only minimum lawful finance/audit facts.
- Each SEO target belongs to one owned customer site or market asset; target 1:N versions/maps/metrics/audits/recommendations/experiments; lease overlay version cannot be restored to neutral/customer or another lessee. No mutable duplicate of current content outside authoritative tables; locks/hash verify snapshot and writer.
- No payments before approved catalog, valid offer, signed consent and verified Stripe amount/event; quote/reserve/publish transactions enforce state, ownership and uniqueness. Never trust JSON payload foreign IDs without server validation. 
- On deletion, use explicit retirement/anonymization; alert on unresolved references and do not disable FK checks as workaround. Existing user deletion workflow must respect new finance/consent obligations and never delete a provider's sold lead across tenants. Legacy data remains readable; backfill hosts and initial versions in bounded, resumable batches. No new automatic renewals except opted-in monthly SEO.

---

# Active Amendments (post-v1, owner-approved)

*Amendment set S1 — 2026-12-25. All additive; nothing destructive; all new tables UTC; money in integer cents/micros; FK signedness matches referenced existing tables (signed INT) and BIGINT UNSIGNED for new aggregate IDs.*

## S1.1 `market_composite_scores`
Composite scoring per market: `id`, `market_id` FK, `market_opportunity_score`, `seo_opportunity_score`, `monetization_opportunity_score` (each 0–100 + confidence), `weight_market`/`weight_seo`/`weight_monetization` (defaults 0.40/0.30/0.30, snapshot per row), `composite_score`, `inputs_json` (evidence refs), `computed_at`, `computed_by` (system/user). Immutable append-only history — never updated in place.

## S1.2 `asset_performance_daily`
Per-asset daily grain: `asset_type` ENUM(market_asset, customer_site, builder_site), `asset_id`, `date`, `revenue_cents`, `expense_micros`, `qualified_leads`, `leads_sold`, `conversions`, `visits`, `margin_cents`, computed profitability columns; unique(asset_type, asset_id, date). Feeds lifecycle profitability without conflating lanes.

## S1.3 `asset_lifecycle_events`
Append-only lifecycle: `asset_type`, `asset_id`, `event` (created/published/approved/listed/leased/lease_expired/renewed/copy_sold/suspended/retired/milestone), `actor_type/id`, `details_json`, `occurred_at`. Index (asset_type, asset_id, occurred_at).

## S1.4 `monetization_recommendations`
`id`, `scope_type` (market/asset/catalog), `scope_id`, `recommendation_type` (pricing/packaging/lead_price/rental_terms/managed_seo), `current_value_json`, `recommended_value_json`, `evidence_json` (refs to performance/lifecycle rows), `confidence`, `status` ENUM(proposed, accepted, rejected, superseded, expired), `reviewed_by/at`, `applied_by/at` NULL-able (manual application only — system never auto-applies), `created_at`.

## S1.5 `business_milestones`
`milestone_key` unique, `definition_json` (target/threshold), `evidence_refs_json`, `achieved_at` NULL, `verified_by` NULL, `notes`. Milestones gate commercial expansion, never technical development.

## S1.6 `growth_operating_budgets` + `growth_budget_events`
Budgets: `id`, `scope_type` ENUM(company, market, asset), `scope_id` NULL (company), `category` ENUM(research, ai_generation, seo_monitoring, ads, labor, fulfillment, hosting, other), `period_month` CHAR(7), `limit_micros` BIGINT UNSIGNED, `warn_threshold_pct`, `pause_threshold_pct`, `hard_cap` TINYINT, `status` ENUM(active, paused, override), `override_by/at/reason` NULL, unique(scope_type, scope_id, category, period_month). Events: append-only `budget_id` FK, `event` ENUM(threshold_crossed, paused, resumed, override_granted, limit_changed), `actor`, `details_json`, `created_at`. System never inserts ads-category spend autonomously and never raises limits.

## S1.7 `growth_work_items`
`id`, `type` (market_validation, evidence_verification, sourcing_followup, provider_recruitment, lead_matching, highticket_sales, rental_management, renewal, seo_recommendation, cro_recommendation, copy_sale), `entity_type`+`entity_id` polymorphic, `market_id` NULL FK, `priority_score` INT, `sla_due_at` NULL, `status` ENUM(open, claimed, in_progress, blocked, done, cancelled), `assigned_to/assigned_by` NULL FK users, `payload_json` (opaque IDs only, no PII payloads), `resolution_json` NULL, audit via existing staff_audit patterns + timestamps. Indexes: (status, priority_score), (assigned_to, status), (entity_type, entity_id).

## S1.8 `growth_funnel_events`
`id` BIGINT, `target_id` FK seo_targets, `event_key` CHAR(32) idempotency unique, `session_key` CHAR(64) — HMAC'd rotating anonymous identifier, never raw IP/user-agent storage, `stage` ENUM(impression, visit, cta_interaction, form_start, form_submit, qualified_lead, purchased_lead, confirmed_outcome), `page_path` VARCHAR(255), `serving_mode` ENUM(neutral, overlay, redirect, copy, customer), `lease_id` NULL FK, `occurred_at` UTC. Bounded retention with rollup into daily grain; no PII columns by design.

## S1.9 `market_expansion_suggestions`
`id`, `source_market_id` FK, `suggested_geo` (normalized city/state), `industry_id`, `similarity_inputs_json` (industry, demand, seasonality, competition, provider availability, demographics, observed performance), `confidence`, `status` ENUM(pending, accepted, rejected, expired), `created_market_id` NULL FK (the research candidate created on acceptance), `created_at`, `reviewed_by/at`. Never triggers publication, spending, or commercial activation.

## S1.10 SEO/CRO discriminator
`seo_recommendations` and `seo_experiments` gain additive `kind` ENUM('seo','cro') NOT NULL DEFAULT 'seo'. All CRO artifacts reuse the same versioning/approval/experiment/rollback invariants as SEO.

## S1.11 Work-queue justification note
`production_tasks` remains customer-site-build-specific (unique(user_id, draft_id), fixed build statuses) and is not reused for growth work; `growth_work_items` is the dedicated queue reusing capabilities/assignment/audit patterns.

## S2.1 `growth_domains`
`id` BIGINT UNSIGNED, `host` VARCHAR(253) unique, `owner_type` ENUM(customer, kf_transferable, kf_retained), `user_id` NULL FK users, `registrant` ENUM(customer, kf) DEFAULT customer, `delegated_mgmt` TINYINT(1) DEFAULT 0, `registrar_ref` VARCHAR(120) NULL, `status` ENUM(pending, active, transfer_pending, transferred, expired, released), `renewal_due_at` DATE NULL, `order_id` NULL FK growth_orders, `notes` VARCHAR(500) NULL, `created_at`, `updated_at`. owner_type can never be kf_transferable for any host matching a market-asset claim or kfdigitals.com suffix — service-level guard + CHECK against NULL order requirement for retained.

## S2.2 `domain_fulfillment_tasks`
`id` BIGINT UNSIGNED, `domain_id` FK growth_domains, `kind` ENUM(register, transfer, connect, assist, renew, release), `status` ENUM(open, in_progress, done, blocked, cancelled), `assigned_to` NULL FK users, `payload_json` NULL, `resolution_json` NULL, `created_at`, `updated_at`. Manual staff fulfillment; registrar APIs automate these rows later.

## S2.3 `website_exports`
`id` BIGINT UNSIGNED, `user_id` FK users, `source_type` ENUM(user_template, site_copy), `source_id` BIGINT UNSIGNED, `kind` ENUM(static, php), `order_id` NULL FK growth_orders, `compat_report_json` LONGTEXT NULL, `status` ENUM(queued, building, ready, failed, expired), `storage_path` VARCHAR(500) NULL, `sha256` CHAR(64) NULL, `size_bytes` BIGINT UNSIGNED NULL, `version` INT DEFAULT 1, `expires_at` DATETIME NULL, `downloaded_at` NULL, `created_at`, `updated_at`.

## S2.4 `hosting_entitlements`
`id` BIGINT UNSIGNED, `user_id` FK users, `site_id` BIGINT UNSIGNED NULL, `package` VARCHAR(60), `order_id` NULL FK growth_orders, `comp_until` DATETIME NULL (promo comp end; domain-purchase bundle sets +3 months), `status` ENUM(active, cancelled, expired), `cancelled_at` NULL, `created_at`, `updated_at`. Cancellation never revokes website ownership or export eligibility.

## S2.5 Enum additions
`growth_jobs.job_type` gains `export.generate`. New offer purposes (staff-issued): `domain_registration`, `domain_transfer`, `domain_connect`, `hosting_package`. `domain_requests` unchanged — DNS attach queue, not commercial registry.
