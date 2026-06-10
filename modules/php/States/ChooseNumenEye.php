<?php

declare(strict_types=1);

namespace Bga\Games\NumensEye\States;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\Games\NumensEye\Game;

class ChooseNumenEye extends GameState
{
    function __construct(
        protected Game $game,
    ) {
        parent::__construct($game,
            id: 2,
            type: StateType::ACTIVE_PLAYER,
        );
    }

    #[PossibleAction]
    public function actChooseNumenEye(int $value, int $activePlayerId)
    {
        if ($value < 1 || $value > 6) {
            throw new \Bga\GameFramework\UserException('Invalid value');
        }

        $this->game->DbQuery("UPDATE board_config SET numen_eye_value = $value");

        $this->bga->notify->all("numenEyeChosen", clienttranslate('${player_name} chose ${value} for the Numen\'s Eye'), [
            "player_id" => $activePlayerId,
            "player_name" => $this->game->getPlayerNameById($activePlayerId),
            "value" => $value,
        ]);

        return FillBoard::class;
    }

    function zombie(int $playerId) {
        return $this->actChooseNumenEye(bga_rand(1, 6), $playerId);
    }
}
