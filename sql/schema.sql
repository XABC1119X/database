-- ============================================================
CREATE DATABASE IF NOT EXISTS `phptest_social`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `phptest_social`;

-- ------------------------------------------------------------
-- 1. users
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `username`   VARCHAR(50)  NOT NULL,
  `password`   VARCHAR(255) NOT NULL COMMENT 'bcrypt 雜湊',
  `avatar`     VARCHAR(500) NOT NULL DEFAULT 'img/avatar.png',
  `bio`        TEXT         NOT NULL,
  `gender`     VARCHAR(10)  NOT NULL DEFAULT '男性',
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 2. posts 
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `posts` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username`   VARCHAR(50)  NOT NULL COMMENT '發文者，原欄位 user',
  `parent_id`  INT UNSIGNED NULL DEFAULT NULL COMMENT '回覆哪一則貼文；NULL 表示主貼文',
  `message`    TEXT         NOT NULL,
  `image`      VARCHAR(500) NOT NULL DEFAULT '',
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '原欄位 time',
  PRIMARY KEY (`id`),
  KEY `idx_posts_username` (`username`),
  KEY `idx_posts_parent_id` (`parent_id`),
  KEY `idx_posts_created_at` (`created_at`),
  CONSTRAINT `fk_posts_username`
    FOREIGN KEY (`username`) REFERENCES `users` (`username`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_posts_parent`
    FOREIGN KEY (`parent_id`) REFERENCES `posts` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 3. post_likes 
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `post_likes` (
  `post_id`    INT UNSIGNED NOT NULL,
  `username`   VARCHAR(50)  NOT NULL COMMENT '按讚者',
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`post_id`, `username`),
  KEY `idx_post_likes_username` (`username`),
  CONSTRAINT `fk_post_likes_post`
    FOREIGN KEY (`post_id`) REFERENCES `posts` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_post_likes_user`
    FOREIGN KEY (`username`) REFERENCES `users` (`username`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 4. post_comments
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `post_comments` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `post_id`    INT UNSIGNED NOT NULL,
  `username`   VARCHAR(50)  NOT NULL COMMENT '留言者',
  `content`    TEXT         NOT NULL,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_post_comments_post_id` (`post_id`),
  KEY `idx_post_comments_username` (`username`),
  CONSTRAINT `fk_post_comments_post`
    FOREIGN KEY (`post_id`) REFERENCES `posts` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_post_comments_user`
    FOREIGN KEY (`username`) REFERENCES `users` (`username`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 5. follows — 
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `follows` (
  `follower`   VARCHAR(50) NOT NULL COMMENT '追蹤者',
  `followee`   VARCHAR(50) NOT NULL COMMENT '被追蹤者',
  `created_at` DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`follower`, `followee`),
  KEY `idx_follows_followee` (`followee`),
  CONSTRAINT `fk_follows_follower`
    FOREIGN KEY (`follower`) REFERENCES `users` (`username`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_follows_followee`
    FOREIGN KEY (`followee`) REFERENCES `users` (`username`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 6. notifications — 
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `notifications` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `recipient`    VARCHAR(50)  NOT NULL COMMENT '接收者 username',
  `type`         ENUM('follow','like','comment','follow_post') NOT NULL,
  `from_user`    VARCHAR(50)  NOT NULL COMMENT '原欄位 from',
  `message`      TEXT         NOT NULL COMMENT '原欄位 msg',
  `is_read`      TINYINT(1)   NOT NULL DEFAULT 0 COMMENT '原欄位 read',
  `created_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '原欄位 time',
  PRIMARY KEY (`id`),
  KEY `idx_notifications_recipient` (`recipient`),
  KEY `idx_notifications_is_read` (`is_read`),
  CONSTRAINT `fk_notifications_recipient`
    FOREIGN KEY (`recipient`) REFERENCES `users` (`username`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_notifications_from_user`
    FOREIGN KEY (`from_user`) REFERENCES `users` (`username`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 7. chat_messages 
-- ------------------------------------------------------------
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

CREATE TABLE IF NOT EXISTS `chat_messages` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `sender`      VARCHAR(50)  NOT NULL COMMENT '原欄位 from',
  `receiver`    VARCHAR(50) NULL,
  group_id INT UNSIGNED NULL,
  image VARCHAR(500) NULL,
  request_id CHAR(32) NULL,
  UNIQUE KEY uq_chat_request (sender, request_id),
  KEY idx_group_messages (group_id, id),
  FOREIGN KEY (group_id) REFERENCES chat_groups(id) ON DELETE CASCADE,
  `text`        TEXT         NOT NULL,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '原欄位 time',
  PRIMARY KEY (`id`),
  KEY `idx_chat_sender_receiver` (`sender`, `receiver`),
  KEY `idx_chat_receiver_sender` (`receiver`, `sender`),
  CONSTRAINT `fk_chat_sender`
    FOREIGN KEY (`sender`) REFERENCES `users` (`username`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_chat_receiver`
    FOREIGN KEY (`receiver`) REFERENCES `users` (`username`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- ER圖
-- ============================================================
-- users 1──N posts          
-- users 1──N post_likes    
-- users 1──N post_comments  
-- users N──N users (follows) 
-- users 1──N notifications  
-- users N──N chat_messages  
-- posts 1──N post_likes
-- posts 1──N posts 
-- posts 1──N post_comments
-- ============================================================

CREATE TABLE IF NOT EXISTS report_state (
  username VARCHAR(50) NOT NULL PRIMARY KEY,
  report_round INT UNSIGNED NOT NULL DEFAULT 1,
  flagged TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (username) REFERENCES users(username) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_reports (
  target_user VARCHAR(50) NOT NULL,
  request_id CHAR(32) NOT NULL,
  reporter VARCHAR(50) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (target_user, request_id),
  FOREIGN KEY (target_user) REFERENCES report_state(username) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
