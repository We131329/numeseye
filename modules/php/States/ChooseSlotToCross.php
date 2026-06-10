<?php

declare(strict_types=1);

namespace Bga\Games\NumensEye\States;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\Games\NumensEye\Game;

class ChooseSlotToCross extends GameState
{
    function __construct(
        protected Game $game,
    ) {
        parent::__construct($game,
            id: 11,
            type: StateType::ACTIVE_PLAYER,
        );
    }

    public function getArgs(): array
    {
        $activePlayerId = (int)$this->game->getActivePlayerId();
        $dieValue = (int)$this->game->getUniqueValueFromDB("SELECT last_die_value FROM board_config");
        
        $selectableSlots = $this->game->getObjectListFromDB("SELECT player_id, row_id, col_id FROM player_slots WHERE player_id = $activePlayerId AND slot_value = $dieValue AND is_crossed = 0");
        
        return [
            'dieValue' => $dieValue,
            'selectableSlots' => $selectableSlots,
        ];
    }

    #[PossibleAction]
    public function actSelectSlotToCross(int $row, int $col, int $activePlayerId)
    {
        $dieValue = (int)$this->game->getUniqueValueFromDB("SELECT last_die_value FROM board_config");

        // Verify it's the player's slot and has the correct value and is not crossed
        $slot = $this->game->getObjectFromDB("SELECT slot_value, is_crossed FROM player_slots WHERE player_id = $activePlayerId AND row_id = $row AND col_id = $col");
        
        if (!$slot) {
            throw new \Bga\GameFramework\UserException('Invalid slot');
        }
        if ($slot['slot_value'] != $dieValue) {
            throw new \Bga\GameFramework\UserException('Slot value does not match die roll');
        }
        if ($slot['is_crossed'] == 1) {
            throw new \Bga\GameFramework\UserException('Slot is already crossed');
        }

        $this->game->DbQuery("UPDATE player_slots SET is_crossed = 1 WHERE player_id = $activePlayerId AND row_id = $row AND col_id = $col");
        
        $this->bga->playerStats->inc("successful_rolls", 1, $activePlayerId);

        $this->bga->notify->all("slotCrossed", clienttranslate('${player_name} chose to cross out a ${value} at R${row}C${col}'), [
            "player_id" => $activePlayerId,
            "player_name" => $this->game->getPlayerNameById($activePlayerId),
            "value" => $dieValue,
            "row" => $row,
            "col" => $col,
        ]);

        // Check if this was the last slot
        $newUncrossedCount = (int)$this->game->getUniqueValueFromDB("SELECT COUNT(*) FROM player_slots WHERE player_id = $activePlayerId AND is_crossed = 0");
        if ($newUncrossedCount === 0) {
            $this->bga->notify->all("playerReady", clienttranslate('${player_name} is ready to seal Numen\'s Eye'), [
                "player_id" => $activePlayerId,
                "player_name" => $this->game->getPlayerNameById($activePlayerId),
            ]);
        }

        return NextPlayer::class;
    }

    function zombie(int $playerId) {
        // Auto-select the first available slot
        $args = $this->getArgs();
        if (!empty($args['selectableSlots'])) {
            $slot = $args['selectableSlots'][0];
            return $this->actSelectSlotToCross($slot['row_id'], $slot['col_id'], $playerId);
        }
        return NextPlayer::class;
    }
}
