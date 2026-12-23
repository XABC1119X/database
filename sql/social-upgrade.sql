CREATE TABLE IF NOT EXISTS chat_groups (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS chat_members (
  group_id INT UNSIGNED NOT NULL,
  username VARCHAR(50) NOT NULL,
  PRIMARY KEY (group_id, username),
  FOREIGN KEY (group_id) REFERENCES chat_groups(id) ON DELETE CASCADE,
  FOREIGN KEY (username) REFERENCES users(username) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE chat_messages
  MODIFY receiver VARCHAR(50) NULL,
  ADD group_id INT UNSIGNED NULL,
  ADD image VARCHAR(500) NULL,
  ADD request_id CHAR(32) NULL,
  ADD UNIQUE KEY uq_chat_request (sender, request_id),
  ADD KEY idx_group_messages (group_id, id),
  ADD FOREIGN KEY (group_id) REFERENCES chat_groups(id) ON DELETE CASCADE;
