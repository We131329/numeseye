<?php

declare(strict_types=1);

namespace Bga\Games\NumensEye\States;

use Bga\GameFramework\StateType;
use Bga\Games\NumensEye\Game;

class EndScore extends \Bga\GameFramework\States\GameState
{
    function __construct(
        protected Game $game,
    ) {
        parent::__construct($game,
            id: 98,
            type: StateType::GAME,
        );
    }

    function onEnteringState(int $activePlayerId) {
        $this->bga->notify->all("gameEnd", clienttranslate('The game has ended!'), []);
        return 99; // 99 is the BGA terminal state ID
    }
}
