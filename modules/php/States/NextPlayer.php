<?php

declare(strict_types=1);

namespace Bga\Games\NumensEye\States;

use Bga\GameFramework\StateType;
use Bga\Games\NumensEye\Game;

class NextPlayer extends \Bga\GameFramework\States\GameState
{
    function __construct(
        protected Game $game,
    ) {
        parent::__construct($game,
            id: 90,
            type: StateType::GAME,
            updateGameProgression: true,
            transitions: [
                'endGame' => EndScore::class,
            ]
        );
    }

    function onEnteringState(int $activePlayerId) {
        $this->game->giveExtraTime($activePlayerId);
        
        // Check if someone won (numen_eye_crossed = 1)
        $isGameOver = (bool)$this->game->getUniqueValueFromDb("SELECT numen_eye_crossed FROM board_config");
        
        if ($isGameOver) {
            return "endGame";
        }

        $this->game->activeNextPlayer();
        return PlayerTurn::class;
    }
}
