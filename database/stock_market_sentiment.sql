CREATE DATABASE IF NOT EXISTS stock_market_sentiment CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE stock_market_sentiment;

CREATE TABLE IF NOT EXISTS users (
  user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('user','admin') NOT NULL DEFAULT 'user',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS password_reset_tokens (
  reset_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_reset_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
  KEY idx_reset_expiry (expires_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS companies (
  company_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_name VARCHAR(160) NOT NULL,
  ticker_symbol VARCHAR(20) NOT NULL,
  exchange VARCHAR(60) NOT NULL,
  UNIQUE KEY uq_company_ticker_exchange (ticker_symbol, exchange),
  KEY idx_company_name (company_name)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS news_articles (
  news_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id INT UNSIGNED NOT NULL,
  title VARCHAR(500) NOT NULL,
  description TEXT NULL,
  topic VARCHAR(50) NOT NULL DEFAULT 'general',
  relevance_score DECIMAL(5,4) NOT NULL DEFAULT 0.5000,
  novelty_hash CHAR(64) NULL,
  duplicate_of_news_id BIGINT UNSIGNED NULL,
  source VARCHAR(160) NOT NULL DEFAULT 'Unknown',
  article_url VARCHAR(1000) NOT NULL,
  published_at DATETIME NOT NULL,
  retrieved_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_news_company FOREIGN KEY (company_id) REFERENCES companies(company_id) ON DELETE CASCADE,
  UNIQUE KEY uq_article_url (article_url(500)),
  KEY idx_news_company_published (company_id, published_at),
  KEY idx_news_topic (topic),
  KEY idx_news_novelty (novelty_hash)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS alert_preferences (
  preference_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  company_id INT UNSIGNED NOT NULL,
  negative_news TINYINT(1) NOT NULL DEFAULT 1,
  positive_news TINYINT(1) NOT NULL DEFAULT 0,
  keyword VARCHAR(100) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(user_id) REFERENCES users(user_id) ON DELETE CASCADE,
  FOREIGN KEY(company_id) REFERENCES companies(company_id) ON DELETE CASCADE,
  UNIQUE KEY uq_alert_user_company(user_id,company_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifications (
  notification_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  company_id INT UNSIGNED NOT NULL,
  news_id BIGINT UNSIGNED NULL,
  message VARCHAR(300) NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(user_id) REFERENCES users(user_id) ON DELETE CASCADE,
  FOREIGN KEY(company_id) REFERENCES companies(company_id) ON DELETE CASCADE,
  FOREIGN KEY(news_id) REFERENCES news_articles(news_id) ON DELETE CASCADE,
  UNIQUE KEY uq_notification_user_news(user_id,news_id),
  KEY idx_notification_user_read(user_id,is_read,created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS model_evaluation_items (
  evaluation_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  news_id BIGINT UNSIGNED NOT NULL,
  human_label ENUM('positive','neutral','negative') NOT NULL,
  model_label ENUM('positive','neutral','negative') NOT NULL,
  evaluator_notes TEXT NULL,
  evaluated_by INT UNSIGNED NOT NULL,
  evaluated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY(news_id) REFERENCES news_articles(news_id) ON DELETE CASCADE,
  FOREIGN KEY(evaluated_by) REFERENCES users(user_id) ON DELETE CASCADE,
  UNIQUE KEY uq_eval_news(news_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS user_favorite_companies (
  favorite_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  company_id INT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_favorite_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
  CONSTRAINT fk_favorite_company FOREIGN KEY (company_id) REFERENCES companies(company_id) ON DELETE CASCADE,
  UNIQUE KEY uq_user_favorite_company (user_id, company_id),
  KEY idx_favorite_company (company_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sentiment_results (
  sentiment_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  news_id BIGINT UNSIGNED NOT NULL,
  sentiment_label ENUM('positive','neutral','negative') NOT NULL,
  positive_score DECIMAL(7,6) NOT NULL,
  neutral_score DECIMAL(7,6) NOT NULL,
  negative_score DECIMAL(7,6) NOT NULL,
  model_name VARCHAR(120) NOT NULL DEFAULT 'ProsusAI/finbert',
  model_version VARCHAR(120) NULL,
  analysed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_sentiment_news FOREIGN KEY (news_id) REFERENCES news_articles(news_id) ON DELETE CASCADE,
  UNIQUE KEY uq_sentiment_news (news_id),
  KEY idx_sentiment_label (sentiment_label),
  CONSTRAINT chk_scores CHECK (positive_score BETWEEN 0 AND 1 AND neutral_score BETWEEN 0 AND 1 AND negative_score BETWEEN 0 AND 1)
) ENGINE=InnoDB;
