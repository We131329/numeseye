# Numen's Eye - Board Game Arena Implementation

## Project Overview
**Numen's Eye** is a 2-player competitive game played on a 7x5 grid. Players must strategically fill their side of the board with numbers and then "cross them out" by rolling dice. The ultimate goal is to roll the specific number assigned to the central "Numen's Eye" after clearing all personal slots.

### Game Objectives
1. **Setup:** Choose a number (1-6) for the central Numen's Eye.
2. **Fill Board:** Both players fill their 15 slots (Rows 1-3 for P1, Rows 5-7 for P2) with numbers 1-6.
3. **Main Phase:** Roll 1d6 and cross out matching numbers on your side.
4. **Final Phase:** Once all 15 slots are crossed, roll the Numen's Eye value to win.

---

## Folder Structure & Organization

### Root Directory
- `dbmodel.sql`: Database schema defining `board_config` (shared state) and `player_slots`.
- `gameinfos.json`: Project metadata, colors, and BGA configuration.
- `stats.json`: Definition of game statistics (e.g., number of rolls, slots crossed).
- `numenseye.css`: Main stylesheet using the `ne-` prefix for namespacing.
- `package.json` & `rollup.config.mjs`: Build configuration for compiling JS/TS.
- `_ide_helper.php` & `bga-framework.d.ts`: Development helpers for IDE autocompletion.

### `modules/`
- `modules/php/`:
    - `Game.php`: The main controller class containing game logic and notification triggers.
    - `States/`: Individual PHP classes for each game state (e.g., `FillBoard.php`, `PlayerTurn.php`).
- `modules/js/`:
    - `Game.js`: The client-side logic handling UI updates, animations, and server notifications.
- `modules/css/`: (Currently empty, styles are in root).

### `img/`
- Contains game assets like `board.jpg` and other UI elements.

### `src-disabled/`
- Contains original source files that may have been replaced or are kept for reference but are not part of the active BGA build.

---

## Technical Standards & Architecture

### State Machine (Modern Class-Based)
- **Naming:** PHP State class names MUST match JS registration names exactly.
- **Multi-Player States:** Use `onPlayerActivationChange` in JS for `MULTIPLE_ACTIVE_PLAYER` states to ensure UI/button refreshes.
- **Identity:** Always use `$this->game->getCurrentPlayerId()` in PHP action handlers for security.

### Database & Data Handling
- **Naming Convention:** Use uppercase `DB` for framework methods (e.g., `getObjectListFromDB`).
- **Notification Robustness:** JS handlers must account for PHP results being returned as either Arrays or Objects.
- **DOM IDs:** All player-specific elements must be prefixed with `player_id` (e.g., `slot_${playerId}_${r}_${c}`) to prevent collisions.

### Statistics & Configuration
- Configuration files must be standard `.json` (not `.jsonc`) without comments for BGA build compatibility.

---

## Development History & Fixed Issues
- **Randomization Bug:** Fixed by enforcing unique DOM IDs and session-based identity verification.
- **Grid Layout:** Restored to 7x5 loops with explicit grid positioning.
- **Responsive UI:** Increased slot font size to 1.5em for mobile devices.
- **End-Game Stats:** Fixed visibility by ensuring correct JSON formatting in configuration.

---

## Pre-release & Zombie Mode
- **Checklist:** Before Alpha, ensure `giveExtraTime()` is called, `zombie()` methods are tested, and all `console.log` statements are removed.
- **Zombie Mode:** Implemented at Level 1 (Random), allowing the game to continue if a player leaves.

---

## Credits
- **Implementation:** Erickbond <perickpor@hotmail.com>
- **Platform:** Board Game Arena Studio
