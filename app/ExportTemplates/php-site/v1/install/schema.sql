-- Standalone website export — database schema (template v1)
-- MySQL 5.7+ / MariaDB 10.3+. Import before seed.sql:
--   mysql -u USER -p DATABASE < install/schema.sql
--   mysql -u USER -p DATABASE < install/seed.sql

CREATE TABLE IF NOT EXISTS site_pages (
    slug        VARCHAR(120)  NOT NULL,
    html        MEDIUMTEXT    NOT NULL,
    created_at  DATETIME      NOT NULL,
    PRIMARY KEY (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contact_messages (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name        VARCHAR(160)    NOT NULL,
    email       VARCHAR(190)    NOT NULL,
    phone       VARCHAR(60)     NOT NULL DEFAULT '',
    message     TEXT            NOT NULL,
    created_at  DATETIME        NOT NULL,
    PRIMARY KEY (id),
    INDEX (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
