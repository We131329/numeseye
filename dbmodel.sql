
-- ------
-- BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
-- NumensEye implementation : © Erickbond <perickpor@hotmail.com>
-- 
-- This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
-- See http://en.boardgamearena.com/#!doc/Studio for more information.
-- -----

-- Custom global table to store game-specific shared state
CREATE TABLE IF NOT EXISTS `board_config` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `numen_eye_value` TINYINT UNSIGNED DEFAULT NULL,
  `numen_eye_crossed` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
  `last_die_value` TINYINT UNSIGNED DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table to store each player's 15 slots
CREATE TABLE IF NOT EXISTS `player_slots` (
  `player_id` INT UNSIGNED NOT NULL,
  `row_id` TINYINT UNSIGNED NOT NULL,
  `col_id` TINYINT UNSIGNED NOT NULL,
  `slot_value` TINYINT UNSIGNED DEFAULT NULL,
  `is_crossed` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`player_id`, `row_id`, `col_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Add persistent setup state to player table
ALTER TABLE `player` ADD `player_setup_confirmed` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0;
ALTER TABLE `player` ADD `player_slots_filled` TINYINT UNSIGNED NOT NULL DEFAULT 0;
