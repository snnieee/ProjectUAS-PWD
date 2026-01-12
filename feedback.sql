CREATE DATABASE IF NOT EXISTS micro_feedback
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE micro_feedback;

CREATE TABLE IF NOT EXISTS feedbacks (
  id INT NOT NULL AUTO_INCREMENT,
  rating INT NOT NULL,
  emoji VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  comment TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  INDEX idx_created_at (created_at),
  INDEX idx_rating (rating),
  INDEX idx_emoji (emoji)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

