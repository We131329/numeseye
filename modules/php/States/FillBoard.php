<?php

declare(strict_types=1);

namespace Bga\Games\NumensEye\States;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\Games\NumensEye\Game;

class FillBoard extends GameState
{
    function __construct(
        protected Game $game,
    ) {
        parent::__construct($game,
            id: 3,
            type: StateType::MULTIPLE_ACTIVE_PLAYER,
            transitions: [
                'next' => PlayerTurn::class,
            ]
        );
    }

    public function onEnteringState(int $activePlayerId)
    {
        $this->gamestate->setAllPlayersMultiactive();
    }

    #[PossibleAction]
    public function actSetSlot(int $row, int $col, int $value, int $activePlayerId)
    {
        // Use the REAL session player ID for security and multi-tab testing
        $realPlayerId = (int)$this->game->getCurrentPlayerId();

        if ($value < 1 || $value > 6) {
            throw new \Bga\GameFramework\UserException('Invalid value');
        }

        // Verify it's the player's slot
        $exists = $this->game->getUniqueValueFromDB("SELECT COUNT(*) FROM player_slots WHERE player_id = $realPlayerId AND row_id = $row AND col_id = $col");
        if (!$exists) {
            throw new \Bga\GameFramework\UserException('Invalid slot');
        }

        $this->game->DbQuery("UPDATE player_slots SET slot_value = $value WHERE player_id = $realPlayerId AND row_id = $row AND col_id = $col");
        
        // Count filled slots for this player
        $filledCount = $this->game->getUniqueValueFromDB("SELECT COUNT(*) FROM player_slots WHERE player_id = $realPlayerId AND slot_value IS NOT NULL");
        $this->game->DbQuery("UPDATE player SET player_slots_filled = $filledCount WHERE player_id = $realPlayerId");

        $this->bga->notify->all("slotSet", "", [
            "player_id" => $realPlayerId,
            "row" => $row,
            "col" => $col,
            "value" => $value,
        ]);

        return null;
    }

    #[PossibleAction]
    public function actRandomizeBoard(int $activePlayerId)
    {
        // Use the REAL session player ID for security and multi-tab testing
        $realPlayerId = (int)$this->game->getCurrentPlayerId();

        // Fetch only the slots belonging to the REAL active player
        $slots = $this->game->getObjectListFromDB("SELECT row_id, col_id FROM player_slots WHERE player_id = $realPlayerId");
        
        foreach ($slots as $slot) {
            $value = bga_rand(1, 6);
            $this->game->DbQuery("UPDATE player_slots SET slot_value = $value WHERE player_id = $realPlayerId AND row_id = {$slot['row_id']} AND col_id = {$slot['col_id']}");
        }
        
        $this->game->DbQuery("UPDATE player SET player_slots_filled = 15 WHERE player_id = $realPlayerId");

        $newSlots = $this->game->getObjectListFromDB("SELECT player_id, row_id, col_id, slot_value FROM player_slots WHERE player_id = $realPlayerId");
        
        // Use notify->all so everyone sees the board, but with an empty log to minimize UI resets
        $this->bga->notify->all("boardRandomized", "", [
            "player_id" => $realPlayerId,
            "slots" => $newSlots,
        ]);

        return null;
    }

    #[PossibleAction]
    public function actConfirmBoard(int $activePlayerId)
    {
        $realPlayerId = (int)$this->game->getCurrentPlayerId();

        $filledCount = $this->game->getUniqueValueFromDB("SELECT COUNT(*) FROM player_slots WHERE player_id = $realPlayerId AND slot_value IS NOT NULL");
        if ($filledCount < 15) {
            throw new \Bga\GameFramework\UserException('Board is not complete');
        }

        // Set initial board statistics
        for ($v = 1; $v <= 6; $v++) {
            $count = (int)$this->game->getUniqueValueFromDB("SELECT COUNT(*) FROM player_slots WHERE player_id = $realPlayerId AND slot_value = $v");
            $this->bga->playerStats->set("board_count_$v", $count, $realPlayerId);
        }

        $this->game->DbQuery("UPDATE player SET player_setup_confirmed = 1 WHERE player_id = $realPlayerId");
        $this->gamestate->setPlayerNonMultiactive($realPlayerId, "next");

        return null; // Transition is handled by BGA when all players are non-multiactive
    }

    public function zombie(int $playerId, int $zombieState): void
    {
        // For zombie, we randomize the board and confirm it
        $this->actRandomizeBoard($playerId);
        $this->actConfirmBoard($playerId);
    }
}
