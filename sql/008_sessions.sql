-- Run once in the application's database before switching either web node.
CREATE TABLE IF NOT EXISTS sessions (
    id_hash BINARY(32) NOT NULL PRIMARY KEY,
    payload MEDIUMBLOB NOT NULL,
    expires_at BIGINT UNSIGNED NOT NULL,
    INDEX idx_sessions_expiry (expires_at)
) ENGINE=InnoDB;
