<?php
/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * NumensEye implementation : © Erickbond <perickpor@hotmail.com>
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 *
 * Game.php
 *
 * This is the main file for your game logic.
 *
 * In this PHP file, you are going to defines the rules of the game.
 */
declare(strict_types=1);

namespace Bga\Games\NumensEye;

use Bga\Games\NumensEye\States\ChooseNumenEye;

class Game extends \Bga\GameFramework\Table
{
    public function __construct()
    {
        parent::__construct();
    }

    public function getGameProgression()
    {
        // Total slots to cross: 15 per player (30 total) + 1 Numen's Eye = 31 milestones
        $crossedCount = (int)$this->getUniqueValueFromDB("SELECT COUNT(*) FROM player_slots WHERE is_crossed = 1");
        $numenEyeCrossed = (int)$this->getUniqueValueFromDB("SELECT numen_eye_crossed FROM board_config");
        
        // Check if any player has 0 uncrossed slots (NE phase)
        $anyPlayerReadyForNE = (bool)$this->getUniqueValueFromDB("SELECT 1 FROM (SELECT player_id, COUNT(*) as uncrossed FROM player_slots WHERE is_crossed = 0 GROUP BY player_id) t WHERE uncrossed = 0 LIMIT 1");

        // Progress calculation:
        // 85% for the 30 base slots (approx 2.83% per slot)
        // 10% for being in Numen's Eye phase
        // 5% for winning
        $progression = ($crossedCount / 30) * 85;
        if ($anyPlayerReadyForNE) $progression += 10;
        if ($numenEyeCrossed) $progression += 5;

        return min(100, (int)$progression);
    }

    public function upgradeTableDb($from_version)
    {
    }

    protected function getAllDatas(int $currentPlayerId): array
    {
        $result = [];
        $result["players"] = $this->getCollectionFromDB(
            "SELECT `player_id` AS `id`, `player_score` AS `score`, `player_setup_confirmed` AS `confirmed` FROM `player`"
        );

        // Numen's Eye value
        $result['numenEye'] = $this->getUniqueValueFromDB("SELECT numen_eye_value FROM board_config");
        
        // Player slots
        $result['slots'] = $this->getObjectListFromDB("SELECT player_id, row_id, col_id, slot_value, is_crossed FROM player_slots");

        $result['totalDiceRolls'] = (int)$this->bga->tableStats->get("total_dice_rolls");

        return $result;
    }

    protected function setupNewGame($players, $options = [])
    {
        $gameinfos = $this->getGameinfos();
        $default_colors = $gameinfos['player_colors'];

        foreach ($players as $player_id => $player) {
            $query_values[] = vsprintf("(%s, '%s', '%s')", [
                $player_id,
                array_shift($default_colors),
                addslashes($player["player_name"]),
            ]);
        }

        static::DbQuery(
            sprintf(
                "INSERT INTO `player` (`player_id`, `player_color`, `player_name`) VALUES %s",
                implode(",", $query_values)
            )
        );

        $this->reattributeColorsBasedOnPreferences($players, $gameinfos["player_colors"]);
        $this->reloadPlayersBasicInfos();

        // Initialize board_config
        static::DbQuery("INSERT INTO board_config (id) VALUES (1)");

        // Initialize player_slots (15 for each player)
        // P1: Rows 1, 2, 3. P2: Rows 5, 6, 7. Columns 1-5.
        $playerIds = array_keys($players);
        // We'll assign P1 to the first player in the list for now.
        // In a real game, players might want to choose or it might be based on table position.
        
        $p1 = $playerIds[0];
        $p2 = $playerIds[1];

        $slotQueries = [];
        for ($r = 1; $r <= 3; $r++) {
            for ($c = 1; $c <= 5; $c++) {
                $slotQueries[] = "($p1, $r, $c)";
            }
        }
        for ($r = 5; $r <= 7; $r++) {
            for ($c = 1; $c <= 5; $c++) {
                $slotQueries[] = "($p2, $r, $c)";
            }
        }

        static::DbQuery("INSERT INTO player_slots (player_id, row_id, col_id) VALUES " . implode(",", $slotQueries));

        $this->activeNextPlayer();

        // Initialize Statistics
        $this->initStatistics();

        return ChooseNumenEye::class;
    }

    protected function initStatistics()
    {
        $this->bga->tableStats->init([
            "dice_rolled_1", "dice_rolled_2", "dice_rolled_3", 
            "dice_rolled_4", "dice_rolled_5", "dice_rolled_6", 
            "total_dice_rolls"
        ], 0);
        $this->bga->playerStats->init([
            "board_count_1", "board_count_2", "board_count_3", 
            "board_count_4", "board_count_5", "board_count_6",
            "total_rolls", "successful_rolls", "failed_rolls"
        ], 0);
    }

    /**
     * Example of debug function.
     * Here, jump to a state you want to test (by default, jump to next player state)
     * You can trigger it on Studio using the Debug button on the right of the top bar.
     */
    public function debug_goToState(int $state = 3) {
        $this->gamestate->jumpToState($state);
    }

    /**
     * Another example of debug function, to easily test the zombie code.
     */
    public function debug_playOneMove() {
        $this->bga->debug->playUntil(fn(int $count) => $count == 1);
    }

    /*
    Another example of debug function, to easily create situations you want to test.
    Here, put a card you want to test in your hand (assuming you use the Deck component).

    public function debug_setCardInHand(int $cardType, int $playerId) {
        $card = array_values($this->cards->getCardsOfType($cardType))[0];
        $this->cards->moveCard($card['id'], 'hand', $playerId);
    }
    */
}
