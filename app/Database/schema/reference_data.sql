-- Reference data for fresh installs (extracted from live kfdigita_hankhome, 2026-01).
-- For staging/production the full live DB is copied instead; this seeds new installs only.
-- templates.base_content is seeded as '{}' — populated content ships with the DB copy
-- or is re-saved via the admin template editor.

INSERT INTO `industries` (`id`, `slug`, `name`) VALUES
(1, 'lawyers', 'Legal Services'),
(2, 'beauty', 'Beauty & Wellness'),
(3, 'hvac', 'HVAC & Home Services'),
(4, 'healthcare', 'Healthcare'),
(5, 'real-estate', 'Real Estate'),
(6, 'restaurants', 'Restaurants'),
(7, 'autoshop', 'Auto Shop'),
(8, 'starter', 'Starter Business'),
(9, 'ecommerce', 'E-Commerce & Retail'),
(10, 'photography', 'Photography')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

INSERT INTO `services` (`slug`, `name`) VALUES
('website-design', 'Website Design'),
('website-development', 'Website Development'),
('seo', 'SEO Optimization'),
('hosting', 'Hosting & Maintenance'),
('ai-integration', 'AI Integration')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- ⚠ PRE-MIGRATION LEGACY SEED (2026-01): these care-plan/add-on rows are the OLD
-- pricing model ($47/$147/$297 tiers + monthly feature add-ons). On a fresh
-- install the TemplateEnginePricing migration rewrites them: hosting_plans →
-- starter/business/pro ($0/$29/$59), addons → one-time DFY services, feature
-- add-ons deactivated. Do NOT copy these values into any copy/docs — the live
-- catalog lives in hosting_plans + addons AFTER migrations run.

INSERT INTO `pricing_plans` (`id`, `slug`, `name`, `price`, `billing_cycle`, `is_featured`, `features`) VALUES
(1, 'consulting', 'Consulting', 75.00, 'one-time', 0, '["30-minute consultation call", "Website needs assessment", "Free website setup included", "Template recommendations", "Custom solution planning"]'),
(2, 'essential', 'Essential', 47.00, 'monthly', 0, '["Professional hosting", "SSL certificate", "Monthly backups", "Basic support"]'),
(3, 'growth', 'Growth', 147.00, 'monthly', 1, '["Everything in Essential", "AI Chatbot/Assistant", "Priority Support (24hr)", "Analytics Dashboard"]'),
(4, 'pro', 'Pro', 297.00, 'monthly', 0, '["Everything in Growth", "Unlimited Template Access", "Change Layout Anytime", "24/7 Priority Support"]'),
(5, 'one-time-setup', 'One-Time Setup', 40.00, 'one-time', 0, '["Template of your choice", "Professional setup", "Content population", "Basic customization", "Launch-ready website"]')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `price` = VALUES(`price`);

INSERT INTO `addons` (`id`, `slug`, `name`, `price`, `billing_cycle`, `description`) VALUES
(1, 'admin-booking', 'Admin & Booking Portal', 25.00, 'monthly', 'Full admin dashboard with appointment booking system'),
(2, 'chatbot', 'Website Chatbot', 47.00, 'monthly', 'AI-powered customer engagement'),
(3, 'ecommerce', 'E-Commerce Section', 27.00, 'monthly', 'Online store + payment processing'),
(4, 'web-consultation', 'Web Consultation', 97.00, 'one-time', 'Template selection, free web setup, get started with ease'),
(5, 'web-setup-fee', 'Web Setup Fee', 37.00, 'one-time', 'Send us your data any way you like, we''ll upload it onto your website'),
(6, 'blog', 'Blog', 0.00, 'monthly', 'Professional blog for your website')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `price` = VALUES(`price`);

INSERT INTO `templates` (`id`, `slug`, `name`, `template_type`, `industry_id`, `base_content`) VALUES
(5,  'autoshop',               'Auto Shop',        'landing-page', 7, '{}'),
(6,  'autoshop-full',          'Auto Shop',        'full-site',    7, '{}'),
(15, 'hairstylist',            'Hairstylist',      'landing-page', 2, '{}'),
(16, 'hairstylist-full',       'Hairstylist',      'full-site',    2, '{}'),
(9,  'ecommerce',              'Retail Store',     'landing-page', 9, '{}'),
(10, 'ecommerce-full',         'Retail Store',     'full-site',    9, '{}'),
(3,  'hvac',                   'HVAC Pro',         'landing-page', 3, '{}'),
(4,  'hvac-full',              'HVAC Pro',         'full-site',    3, '{}'),
(13, 'hvac-luxury',            'HVAC Luxury',      'landing-page', 3, '{}'),
(14, 'hvac-luxury-full',       'HVAC Luxury',      'full-site',    3, '{}'),
(1,  'lawyers',                'Legal Excellence', 'landing-page', 1, '{}'),
(2,  'lawyers-full',           'Legal Excellence', 'full-site',    1, '{}'),
(11, 'lawyers-prestige',       'Lawyers Prestige', 'landing-page', 1, '{}'),
(12, 'lawyers-prestige-full',  'Lawyers Prestige', 'full-site',    1, '{}'),
(7,  'starter',                'Starter',          'landing-page', 8, '{}'),
(8,  'starter-full',           'Starter',          'full-site',    8, '{}'),
(17, 'atelier',                'Atelier',          'landing-page', 10, '{}'),
(18, 'atelier-full',           'Atelier',          'full-site',    10, '{}'),
(19, 'lumen',                  'Lumen',            'landing-page', 10, '{}'),
(20, 'lumen-full',             'Lumen',            'full-site',    10, '{}')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- Promos: the Promos migration seeds two random unguessable codes on real
-- environments. For fresh dev installs this fixed code exists so checkout
-- promo entry can be exercised locally; mint real codes via
-- `php spark promo:make --kind=percent_onetime --value=10`.
INSERT INTO `promos` (`code`, `kind`, `value`, `label`, `is_active`, `max_uses`, `uses_count`, `created_at`, `updated_at`) VALUES
('KF-DEVTEST10', 'percent_onetime', 10, '10% off your website', 1, NULL, 0, NOW(), NOW())
ON DUPLICATE KEY UPDATE `label` = VALUES(`label`);
