-- Growth platform schema: active amendment tables S1.1-S1.9 plus the
-- operational feature-flag glue table (documented deviation D-glue-1).
-- Sources: docs/growth/SCHEMA.md Active Amendments; conventions from v1 section 2.
CREATE TABLE market_composite_scores (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  market_id BIGINT UNSIGNED NOT NULL,
  market_opportunity_score DECIMAL(5,2) NULL,
  market_opportunity_confidence DECIMAL(5,4) NULL,
  seo_opportunity_score DECIMAL(5,2) NULL,
  seo_opportunity_confidence DECIMAL(5,4) NULL,
  monetization_opportunity_score DECIMAL(5,2) NULL,
  monetization_opportunity_confidence DECIMAL(5,4) NULL,
  weight_market DECIMAL(4,3) NOT NULL DEFAULT 0.400,
  weight_seo DECIMAL(4,3) NOT NULL DEFAULT 0.300,
  weight_monetization DECIMAL(4,3) NOT NULL DEFAULT 0.300,
  composite_score DECIMAL(5,2) NULL,
  inputs_json JSON NOT NULL,
  computed_at DATETIME NOT NULL,
  computed_by VARCHAR(30) NOT NULL,
  FOREIGN KEY (market_id) REFERENCES markets(id),
  INDEX (market_id,computed_at),
  CHECK (market_opportunity_score IS NULL OR market_opportunity_score BETWEEN 0 AND 100),
  CHECK (seo_opportunity_score IS NULL OR seo_opportunity_score BETWEEN 0 AND 100),
  CHECK (monetization_opportunity_score IS NULL OR monetization_opportunity_score BETWEEN 0 AND 100),
  CHECK (composite_score IS NULL OR composite_score BETWEEN 0 AND 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE asset_performance_daily (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  asset_type ENUM('market_asset','customer_site','builder_site') NOT NULL,
  asset_id BIGINT UNSIGNED NOT NULL,
  date DATE NOT NULL,
  revenue_cents BIGINT NOT NULL DEFAULT 0,
  expense_micros BIGINT UNSIGNED NOT NULL DEFAULT 0,
  qualified_leads INT UNSIGNED NOT NULL DEFAULT 0,
  leads_sold INT UNSIGNED NOT NULL DEFAULT 0,
  conversions INT UNSIGNED NOT NULL DEFAULT 0,
  visits BIGINT UNSIGNED NOT NULL DEFAULT 0,
  margin_cents BIGINT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  UNIQUE (asset_type,asset_id,date),
  INDEX (asset_type,date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE asset_lifecycle_events (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  asset_type ENUM('market_asset','customer_site','builder_site') NOT NULL,
  asset_id BIGINT UNSIGNED NOT NULL,
  event ENUM('created','published','approved','listed','leased','lease_expired','renewed','copy_sold','suspended','retired','milestone') NOT NULL,
  actor_type ENUM('system','user','staff','provider') NOT NULL,
  actor_id BIGINT UNSIGNED NULL,
  details_json JSON NULL,
  occurred_at DATETIME NOT NULL,
  INDEX (asset_type,asset_id,occurred_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE monetization_recommendations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  scope_type ENUM('market','asset','catalog') NOT NULL,
  scope_id BIGINT UNSIGNED NOT NULL,
  recommendation_type ENUM('pricing','packaging','lead_price','rental_terms','managed_seo') NOT NULL,
  current_value_json JSON NULL,
  recommended_value_json JSON NOT NULL,
  evidence_json JSON NOT NULL,
  confidence DECIMAL(5,4) NULL,
  status ENUM('proposed','accepted','rejected','superseded','expired') NOT NULL DEFAULT 'proposed',
  reviewed_by INT NULL,
  reviewed_at DATETIME NULL,
  applied_by INT NULL,
  applied_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  FOREIGN KEY (reviewed_by) REFERENCES users(id),
  FOREIGN KEY (applied_by) REFERENCES users(id),
  INDEX (scope_type,scope_id,status),
  CHECK (confidence IS NULL OR confidence BETWEEN 0 AND 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE business_milestones (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  milestone_key VARCHAR(80) NOT NULL UNIQUE,
  definition_json JSON NOT NULL,
  evidence_refs_json JSON NULL,
  achieved_at DATETIME NULL,
  verified_by INT NULL,
  notes TEXT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  FOREIGN KEY (verified_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE growth_operating_budgets (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  scope_type ENUM('company','market','asset') NOT NULL,
  scope_id BIGINT UNSIGNED NULL,
  category ENUM('research','ai_generation','seo_monitoring','ads','labor','fulfillment','hosting','other') NOT NULL,
  period_month CHAR(7) NOT NULL,
  limit_micros BIGINT UNSIGNED NOT NULL,
  warn_threshold_pct TINYINT UNSIGNED NOT NULL DEFAULT 80,
  pause_threshold_pct TINYINT UNSIGNED NOT NULL DEFAULT 100,
  hard_cap TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('active','paused','override') NOT NULL DEFAULT 'active',
  override_by INT NULL,
  override_at DATETIME NULL,
  override_reason VARCHAR(255) NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  UNIQUE (scope_type,scope_id,category,period_month),
  FOREIGN KEY (override_by) REFERENCES users(id),
  CHECK (warn_threshold_pct <= pause_threshold_pct)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE growth_budget_events (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  budget_id BIGINT UNSIGNED NOT NULL,
  event ENUM('threshold_crossed','paused','resumed','override_granted','limit_changed') NOT NULL,
  actor VARCHAR(30) NOT NULL,
  details_json JSON NULL,
  created_at DATETIME NOT NULL,
  FOREIGN KEY (budget_id) REFERENCES growth_operating_budgets(id),
  INDEX (budget_id,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE growth_work_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  type ENUM('market_validation','evidence_verification','sourcing_followup','provider_recruitment','lead_matching','highticket_sales','rental_management','renewal','seo_recommendation','cro_recommendation','copy_sale','site_build') NOT NULL,
  entity_type VARCHAR(60) NOT NULL,
  entity_id BIGINT UNSIGNED NOT NULL,
  market_id BIGINT UNSIGNED NULL,
  priority_score INT NOT NULL DEFAULT 0,
  sla_due_at DATETIME NULL,
  status ENUM('open','claimed','in_progress','blocked','done','cancelled') NOT NULL DEFAULT 'open',
  assigned_to INT NULL,
  assigned_by INT NULL,
  payload_json JSON NOT NULL,
  resolution_json JSON NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  FOREIGN KEY (market_id) REFERENCES markets(id),
  FOREIGN KEY (assigned_to) REFERENCES users(id),
  FOREIGN KEY (assigned_by) REFERENCES users(id),
  INDEX (status,priority_score),
  INDEX (assigned_to,status),
  INDEX (entity_type,entity_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE growth_funnel_events (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  target_id BIGINT UNSIGNED NOT NULL,
  event_key CHAR(32) NOT NULL UNIQUE,
  session_key CHAR(64) NOT NULL,
  stage ENUM('impression','visit','cta_interaction','form_start','form_submit','qualified_lead','purchased_lead','confirmed_outcome') NOT NULL,
  page_path VARCHAR(255) NOT NULL,
  serving_mode ENUM('neutral','overlay','redirect','copy','customer') NOT NULL,
  lease_id BIGINT UNSIGNED NULL,
  occurred_at DATETIME NOT NULL,
  FOREIGN KEY (target_id) REFERENCES seo_targets(id),
  FOREIGN KEY (lease_id) REFERENCES asset_leases(id),
  INDEX (target_id,stage,occurred_at),
  INDEX (occurred_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE market_expansion_suggestions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  source_market_id BIGINT UNSIGNED NOT NULL,
  suggested_geo VARCHAR(190) NOT NULL,
  industry_id INT NULL,
  similarity_inputs_json JSON NOT NULL,
  confidence DECIMAL(5,4) NULL,
  status ENUM('pending','accepted','rejected','expired') NOT NULL DEFAULT 'pending',
  created_market_id BIGINT UNSIGNED NULL,
  reviewed_by INT NULL,
  reviewed_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  FOREIGN KEY (source_market_id) REFERENCES markets(id),
  FOREIGN KEY (industry_id) REFERENCES industries(id),
  FOREIGN KEY (created_market_id) REFERENCES markets(id),
  FOREIGN KEY (reviewed_by) REFERENCES users(id),
  INDEX (status,created_at),
  CHECK (confidence IS NULL OR confidence BETWEEN 0 AND 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE growth_feature_flags (
  flag_key VARCHAR(80) PRIMARY KEY,
  enabled TINYINT(1) NOT NULL DEFAULT 0,
  updated_by INT NULL,
  updated_at DATETIME NULL,
  FOREIGN KEY (updated_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
