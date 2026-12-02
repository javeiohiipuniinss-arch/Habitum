-- Gamified Habit Tracker — Solo Leveling Inspired RPG Progression System
-- Database: gamified_habit_tracker
-- Engine: InnoDB | Charset: utf8mb4

CREATE DATABASE IF NOT EXISTS `gamified_habit_tracker`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `gamified_habit_tracker`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `daily_quests`;
DROP TABLE IF EXISTS `xp_transactions`;
DROP TABLE IF EXISTS `user_titles`;
DROP TABLE IF EXISTS `titles`;
DROP TABLE IF EXISTS `user_badges`;
DROP TABLE IF EXISTS `badges`;
DROP TABLE IF EXISTS `user_streaks`;
DROP TABLE IF EXISTS `habit_logs`;
DROP TABLE IF EXISTS `habits`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `classes`;

SET FOREIGN_KEY_CHECKS = 1;

-- -----------------------------------------------------
-- Table 1: classes
-- -----------------------------------------------------
CREATE TABLE `classes` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `class_name` VARCHAR(50) NOT NULL,
  `description` TEXT NOT NULL,
  `image` VARCHAR(255) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_class_name` (`class_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table 2: users
-- -----------------------------------------------------
CREATE TABLE `users` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `avatar` VARCHAR(255) NOT NULL DEFAULT 'assets/images/avatars/avatar-1.svg',
  `class_id` INT NOT NULL DEFAULT 1,
  `level` INT NOT NULL DEFAULT 1,
  `total_xp` INT NOT NULL DEFAULT 0,
  `rank` VARCHAR(10) NOT NULL DEFAULT 'E',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_username` (`username`),
  UNIQUE KEY `uniq_email` (`email`),
  KEY `idx_users_class_id` (`class_id`),
  KEY `idx_users_leaderboard` (`total_xp`, `level`),
  CONSTRAINT `fk_users_class`
    FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table 3: habits
-- -----------------------------------------------------
CREATE TABLE `habits` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `habit_name` VARCHAR(100) NOT NULL,
  `description` TEXT NULL,
  `xp_reward` INT NOT NULL DEFAULT 10,
  `frequency` VARCHAR(20) NOT NULL DEFAULT 'daily',
  `is_active` BOOLEAN NOT NULL DEFAULT TRUE,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_habits_user_active` (`user_id`, `is_active`),
  CONSTRAINT `fk_habits_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table 4: habit_logs
-- -----------------------------------------------------
CREATE TABLE `habit_logs` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `habit_id` INT NOT NULL,
  `completion_date` DATE NOT NULL,
  `xp_earned` INT NOT NULL,
  `completed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_habit_completion_date` (`habit_id`, `completion_date`),
  KEY `idx_habit_logs_user_date` (`user_id`, `completion_date`),
  CONSTRAINT `fk_habit_logs_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_habit_logs_habit`
    FOREIGN KEY (`habit_id`) REFERENCES `habits` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table 5: user_streaks
-- -----------------------------------------------------
CREATE TABLE `user_streaks` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `current_streak` INT NOT NULL DEFAULT 0,
  `longest_streak` INT NOT NULL DEFAULT 0,
  `last_completion_date` DATE NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_streak_user` (`user_id`),
  CONSTRAINT `fk_user_streaks_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table 6: badges
-- -----------------------------------------------------
CREATE TABLE `badges` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `badge_name` VARCHAR(100) NOT NULL,
  `description` TEXT NOT NULL,
  `icon` VARCHAR(255) NOT NULL,
  `requirement_type` VARCHAR(50) NOT NULL,
  `requirement_value` INT NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_badge_name` (`badge_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table 7: user_badges
-- -----------------------------------------------------
CREATE TABLE `user_badges` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `badge_id` INT NOT NULL,
  `unlocked_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_user_badge` (`user_id`, `badge_id`),
  KEY `idx_user_badges_badge` (`badge_id`),
  CONSTRAINT `fk_user_badges_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_user_badges_badge`
    FOREIGN KEY (`badge_id`) REFERENCES `badges` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table 8: titles
-- -----------------------------------------------------
CREATE TABLE `titles` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `title_name` VARCHAR(100) NOT NULL,
  `description` TEXT NOT NULL,
  `requirement_type` VARCHAR(50) NOT NULL,
  `requirement_value` INT NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_title_name` (`title_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table 9: user_titles
-- -----------------------------------------------------
CREATE TABLE `user_titles` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `title_id` INT NOT NULL,
  `earned_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_user_title` (`user_id`, `title_id`),
  KEY `idx_user_titles_title` (`title_id`),
  CONSTRAINT `fk_user_titles_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_user_titles_title`
    FOREIGN KEY (`title_id`) REFERENCES `titles` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table 10: xp_transactions
-- -----------------------------------------------------
CREATE TABLE `xp_transactions` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `habit_id` INT NULL,
  `xp_amount` INT NOT NULL,
  `reason` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_xp_tx_user_created` (`user_id`, `created_at`),
  KEY `idx_xp_tx_habit` (`habit_id`),
  CONSTRAINT `fk_xp_tx_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_xp_tx_habit`
    FOREIGN KEY (`habit_id`) REFERENCES `habits` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table 11: daily_quests
-- -----------------------------------------------------
CREATE TABLE `daily_quests` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `habit_id` INT NOT NULL,
  `quest_date` DATE NOT NULL,
  `status` ENUM('pending', 'completed') NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_user_habit_quest_date` (`user_id`, `habit_id`, `quest_date`),
  KEY `idx_daily_quests_user_date` (`user_id`, `quest_date`),
  CONSTRAINT `fk_daily_quests_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_daily_quests_habit`
    FOREIGN KEY (`habit_id`) REFERENCES `habits` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Seed Data: RPG Classes
-- -----------------------------------------------------
INSERT INTO `classes` (`id`, `class_name`, `description`, `image`) VALUES
(1, 'Warrior', 'Strength and discipline. Frontline fighters who forge power through relentless physical training and daily iron will.', 'assets/images/classes/warrior.svg'),
(2, 'Tank', 'Consistency and endurance. Unbreakable guardians who hold the line day after day without missing a single quest.', 'assets/images/classes/tank.svg'),
(3, 'Mage', 'Knowledge and learning. Arcane tacticians who sharpen their mind through study, reading, and focused mastery.', 'assets/images/classes/mage.svg'),
(4, 'Assassin', 'Speed and efficiency. Shadow operatives who eliminate daily tasks with lethal precision and swift momentum.', 'assets/images/classes/assassin.svg'),
(5, 'Healer', 'Health and wellness. Restorative sages dedicated to sleep, hydration, nutrition, and peak vitality.', 'assets/images/classes/healer.svg');

-- -----------------------------------------------------
-- Seed Data: Badges / Achievements
-- -----------------------------------------------------
INSERT INTO `badges` (`badge_name`, `description`, `icon`, `requirement_type`, `requirement_value`) VALUES
('First Step', 'Complete your very first habit quest and enter the System.', 'sword', 'total_completions', 1),
('Getting Stronger', 'Reach Level 5 and ascend from E-Rank to D-Rank.', 'bolt', 'level', 5),
('Dedicated Hunter', 'Maintain an unbroken 7-day habit completion streak.', 'flame', 'streak', 7),
('Relentless', 'Maintain an extraordinary 30-day streak without missing a day.', 'phoenix', 'streak', 30),
('Quest Master', 'Complete 100 total habit quests across your journey.', 'crown', 'total_completions', 100),
('S-Rank Hunter', 'Reach Level 50 and achieve the legendary S-Rank.', 'star', 'level', 50),
('C-Rank Awakening', 'Reach Level 10 and unlock C-Rank Hunter status.', 'shield', 'level', 10),
('Mana Surge', 'Accumulate 1,000 total XP through consistent quest clears.', 'gem', 'total_xp', 1000);

-- -----------------------------------------------------
-- Seed Data: RPG Titles
-- -----------------------------------------------------
INSERT INTO `titles` (`title_name`, `description`, `requirement_type`, `requirement_value`) VALUES
('Awakened Recruit', 'Bestowed upon entering the System for the first time.', 'level', 1),
('Habit Initiate', 'Complete 5 daily habit quests.', 'total_completions', 5),
('D-Rank Challenger', 'Reach Level 5 and prove your initial resolve.', 'level', 5),
('Iron Discipline', 'Hold a 7-day completion streak.', 'streak', 7),
('C-Rank Vanguard', 'Reach Level 10 through sustained discipline.', 'level', 10),
('B-Rank Phantom', 'Reach Level 20 and surpass ordinary hunters.', 'level', 20),
('A-Rank Conqueror', 'Reach Level 30 and stand among the elite.', 'level', 30),
('Shadow Monarch', 'Reach Level 50 (S-Rank) and rule the realm rankings.', 'level', 50);
