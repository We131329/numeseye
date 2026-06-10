<?php

declare(strict_types=1);

namespace Bga\Games\NumensEye\States;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\Games\NumensEye\Game;

class PlayerTurn extends GameState
{
    function __construct(
        protected Game $game,
    ) {
        parent::__construct($game,
            id: 10,
            type: StateType::ACTIVE_PLAYER,
        );
    }

    #[PossibleAction]
    public function actRollDice(int $activePlayerId)
    {
        $dieValue = bga_rand(1, 6);
        $this->game->DbQuery("UPDATE board_config SET last_die_value = $dieValue");

        // Update statistics: total rolls and specific die value
        $this->bga->tableStats->inc("total_dice_rolls", 1);
        $this->bga->tableStats->inc("dice_rolled_$dieValue", 1);
        $this->bga->playerStats->inc("total_rolls", 1, $activePlayerId);

        // Notify about the roll
        $this->bga->notify->all("diceRolled", clienttranslate('${player_name} rolled a ${value}'), [
            "player_id" => $activePlayerId,
            "player_name" => $this->game->getPlayerNameById($activePlayerId),
            "value" => $dieValue,
        ]);

        // Check if all 15 slots are crossed out (Numen's Eye phase)
        $uncrossedCountTotal = (int)$this->game->getUniqueValueFromDB("SELECT COUNT(*) FROM player_slots WHERE player_id = $activePlayerId AND is_crossed = 0");
        
        if ($uncrossedCountTotal === 0) {
            // Final phase: Numen's Eye
            $numenEyeValue = (int)$this->game->getUniqueValueFromDB("SELECT numen_eye_value FROM board_config");
            if ($dieValue === $numenEyeValue) {
                $this->bga->playerStats->inc("successful_rolls", 1, $activePlayerId);
                $this->game->DbQuery("UPDATE board_config SET numen_eye_crossed = 1");
                
                $this->bga->notify->all("numenEyeCrossed", clienttranslate('${player_name} ROLLED THE NUMEN\'S EYE (${value}) AND WINS!'), [
                    "player_id" => $activePlayerId,
                    "player_name" => $this->game->getPlayerNameById($activePlayerId),
                    "value" => $dieValue,
                ]);
                
                $this->bga->playerScore->set($activePlayerId, 1);
                return NextPlayer::class;
            } else {
                $this->bga->playerStats->inc("failed_rolls", 1, $activePlayerId);
                $this->bga->notify->all("playerReady", clienttranslate('${player_name} is ready to seal Numen\'s Eye'), [
                    "player_id" => $activePlayerId,
                    "player_name" => $this->game->getPlayerNameById($activePlayerId),
                ]);
                return NextPlayer::class;
            }
        }

        // Normal phase: matching slots
        $matchingSlots = $this->game->getObjectListFromDB("SELECT row_id, col_id FROM player_slots WHERE player_id = $activePlayerId AND slot_value = $dieValue AND is_crossed = 0");
        $matchCount = count($matchingSlots);

        if ($matchCount === 0) {
            $this->bga->playerStats->inc("failed_rolls", 1, $activePlayerId);
            return NextPlayer::class;
        } elseif ($matchCount === 1) {
            $this->bga->playerStats->inc("successful_rolls", 1, $activePlayerId);
            $slot = $matchingSlots[0];
            $this->game->DbQuery("UPDATE player_slots SET is_crossed = 1 WHERE player_id = $activePlayerId AND row_id = {$slot['row_id']} AND col_id = {$slot['col_id']}");
            
            $this->bga->notify->all("slotCrossed", clienttranslate('${player_name} crossed out a ${value} at R${row}C${col}'), [
                "player_id" => $activePlayerId,
                "player_name" => $this->game->getPlayerNameById($activePlayerId),
                "value" => $dieValue,
                "row" => $slot['row_id'],
                "col" => $slot['col_id'],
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
        } else {
            // More than one match, user must choose
            return ChooseSlotToCross::class;
        }
    }

    function zombie(int $playerId) {
        return $this->actRollDice($playerId);
    }
}
