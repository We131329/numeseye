/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * NumensEye implementation : © Erickbond <perickpor@hotmail.com>
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 * 
 * In this file, you are describing the logic of your user interface, in Javascript language.
 *
 */

class ChooseNumenEye {
    constructor(game, bga) {
        this.game = game;
        this.bga = bga;
    }

    onEnteringState(args, isCurrentPlayerActive) {
        if (isCurrentPlayerActive) {
            this.bga.statusBar.setTitle(_('${you} must choose a number for the Numen\'s Eye'));
            // Display selection buttons 1-6
            for (let i = 1; i <= 6; i++) {
                this.bga.statusBar.addActionButton(i.toString(), () => {
                    this.bga.actions.performAction("actChooseNumenEye", { value: i });
                }, { id: `btn_choose_${i}` });
            }
        } else {
            this.bga.statusBar.setTitle(_('${actplayer} must choose a number for the Numen\'s Eye'));
        }
    }

    onLeavingState(args, isCurrentPlayerActive) {}
    onPlayerActivationChange(args, isCurrentPlayerActive) {}
}

class FillBoard {
    constructor(game, bga) {
        this.game = game;
        this.bga = bga;
    }

    onEnteringState(args, isCurrentPlayerActive) {
        this.bga.statusBar.removeActionButtons();
        if (isCurrentPlayerActive) {
            this.bga.statusBar.setTitle(_('${you}: Click on your slots to select numbers (1-6)'));
            this.bga.statusBar.addActionButton(_('Random board'), async () => {
                await this.bga.actions.performAction("actRandomizeBoard");
            }, { id: 'btn_randomize' });
            this.bga.statusBar.addActionButton(_('Confirm'), async () => {
                await this.bga.actions.performAction("actConfirmBoard");
            }, { id: 'btn_confirm' });

            this.game.updateClickableSlots(true);
            this.game.updateBoardOutline(true);
            this.game.updateTooltips(true);
        } else {
            this.bga.statusBar.setTitle(_('Waiting for other players to fill their board'));
            this.game.updateClickableSlots(false);
            this.game.updateBoardOutline(false);
            this.game.updateTooltips(false);
        }
    }

    onLeavingState(args, isCurrentPlayerActive) {
        this.game.updateClickableSlots(false);
        this.game.updateBoardOutline(false);
        this.game.updateTooltips(false);
    }
    
    onPlayerActivationChange(args, isCurrentPlayerActive) {
        this.onEnteringState(args, isCurrentPlayerActive);
    }
}

class PlayerTurn {
    constructor(game, bga) {
        this.game = game;
        this.bga = bga;
    }

    onEnteringState(args, isCurrentPlayerActive) {
        this.bga.statusBar.removeActionButtons();
        if (isCurrentPlayerActive) {
            this.bga.statusBar.setTitle(_('${you} must roll the die'));
            this.bga.statusBar.addActionButton(_('Roll dice'), () => {
                this.bga.actions.performAction("actRollDice");
            }, { id: 'btn_roll' });
        } else {
            this.bga.statusBar.setTitle(_('${actplayer} must roll the die'));
        }
    }

    onLeavingState(args, isCurrentPlayerActive) {}
    onPlayerActivationChange(args, isCurrentPlayerActive) {}
}

class ChooseSlotToCross {
    constructor(game, bga) {
        this.game = game;
        this.bga = bga;
    }

    onEnteringState(args, isCurrentPlayerActive) {
        // BGA Modern framework passes arguments in args (top level or via args.args depending on internal routing)
        const dieValue = args.dieValue || (args.args ? args.args.dieValue : undefined);
        const slotsRaw = args.selectableSlots || (args.args ? args.args.selectableSlots : []);
        const selectableSlots = Array.isArray(slotsRaw) ? slotsRaw : Object.values(slotsRaw || {});

        if (isCurrentPlayerActive) {
            this.bga.statusBar.setTitle(_('${you} must choose which ${value} to cross out').replace('${value}', dieValue));
            this.game.highlightSelectableSlots(selectableSlots, true);
        } else {
            this.bga.statusBar.setTitle(_('${actplayer} must choose which ${value} to cross out').replace('${value}', dieValue));
        }
    }

    onLeavingState(args, isCurrentPlayerActive) {
        this.game.highlightSelectableSlots([], false);
    }
    
    onPlayerActivationChange(args, isCurrentPlayerActive) {
        this.onEnteringState(args, isCurrentPlayerActive);
    }
}

export class Game {
    constructor(bga) {
        console.log('numenseye constructor');
        this.bga = bga;

        // Declare the State classes - MUST match PHP class names exactly
        this.bga.states.register('ChooseNumenEye', new ChooseNumenEye(this, bga));
        this.bga.states.register('FillBoard', new FillBoard(this, bga));
        this.bga.states.register('PlayerTurn', new PlayerTurn(this, bga));
        this.bga.states.register('ChooseSlotToCross', new ChooseSlotToCross(this, bga));
    }
    
    setup( gamedatas ) {
        console.log( "Starting game setup", gamedatas );
        this.gamedatas = gamedatas;

        // Render main board structure
        this.bga.gameArea.getElement().insertAdjacentHTML('beforeend', `
            <div id="ne-dice-container" class="${gamedatas.totalDiceRolls > 0 ? '' : 'ne-hidden'}">
                <div id="ne-die" class="ne-die">?</div>
            </div>
            <div id="ne-board-container">
                <div id="ne-board"></div>
            </div>
        `);

        this.renderSlots();
        this.updateNumenEye(gamedatas.numenEye);

        // Add tooltip for the die - Using explicit framework method
        this.bga.gameui.addTooltip('ne-die', _('Dice'), '');

        this.setupNotifications();
    }

    renderSlots() {
        const board = document.getElementById('ne-board');
        board.innerHTML = '';

        // We create all 35 grid positions (7 rows x 5 columns) to maintain grid layout
        for (let r = 1; r <= 7; r++) {
            for (let c = 1; c <= 5; c++) {
                const isNumenEye = (r === 4 && c === 3);
                const isInactive = (r === 4 && !isNumenEye);
                
                // Find if any player owns a slot at this grid position
                const slotData = this.gamedatas.slots.find(s => s.row_id == r && s.col_id == c);
                const slotPlayerId = slotData ? slotData.player_id : null;

                // UNIQUE ID: Includes player_id for ownership, or 'empty' for inactive/unassigned slots
                const slotId = isNumenEye ? 'slot_ne' : (slotPlayerId ? `slot_${slotPlayerId}_${r}_${c}` : `slot_empty_${r}_${c}`);
                let extraClass = isNumenEye ? 'numen-eye' : (isInactive ? 'inactive' : '');
                
                let value = slotData ? (slotData.slot_value || '') : '';
                if (slotData && slotData.is_crossed == 1) extraClass += ' crossed';
                
                const viewerId = this.bga.players.getCurrentPlayerId();
                if (slotPlayerId && slotPlayerId != viewerId && !isNumenEye) extraClass += ' not-yours';

                board.insertAdjacentHTML('beforeend', `
                    <div id="${slotId}" class="ne-slot ${extraClass}" 
                         data-player="${slotPlayerId || ''}" data-row="${r}" data-col="${c}"
                         style="grid-row: ${r}; grid-column: ${c};">
                        ${value}
                    </div>
                `);

                // Only add click listeners to player-owned slots (not Numen's Eye or inactive)
                if (slotPlayerId && !isNumenEye && !isInactive) {
                    document.getElementById(slotId).addEventListener('click', (e) => this.onSlotClick(slotPlayerId, r, c, e));
                }
            }
        }
    }

    updateNumenEye(value) {
        const neSlot = document.getElementById('slot_ne');
        if (neSlot) {
            neSlot.innerHTML = value || '?';
        }
    }

    updateClickableSlots(enable) {
        const viewerId = this.bga.players.getCurrentPlayerId();
        this.gamedatas.slots.forEach(slot => {
            if (slot.player_id == viewerId) {
                const el = document.getElementById(`slot_${slot.player_id}_${slot.row_id}_${slot.col_id}`);
                if (el) {
                    if (enable) el.classList.add('ne-slot-clickable');
                    else el.classList.remove('ne-slot-clickable');
                }
            }
        });
    }

    updateTooltips(enable) {
        const viewerId = this.bga.players.getCurrentPlayerId();
        this.gamedatas.slots.forEach(slot => {
            if (slot.player_id == viewerId) {
                const slotId = `slot_${slot.player_id}_${slot.row_id}_${slot.col_id}`;
                if (enable) {
                    this.bga.gameui.addTooltip(slotId, _('Click to select a number between 1-6'), '');
                } else {
                    this.bga.gameui.removeTooltip(slotId);
                }
            }
        });
    }

    updateBoardOutline(enable) {
        const viewerId = this.bga.players.getCurrentPlayerId();
        const playerSlots = this.gamedatas.slots.filter(s => s.player_id == viewerId);
        
        if (playerSlots.length === 0) return;

        const rows = playerSlots.map(s => parseInt(s.row_id));
        const cols = playerSlots.map(s => parseInt(s.col_id));
        const minRow = Math.min(...rows);
        const maxRow = Math.max(...rows);
        const minCol = Math.min(...cols);
        const maxCol = Math.max(...cols);

        playerSlots.forEach(slot => {
            const el = document.getElementById(`slot_${slot.player_id}_${slot.row_id}_${slot.col_id}`);
            if (el) {
                if (enable) {
                    if (slot.row_id == minRow) el.classList.add('border-top');
                    if (slot.row_id == maxRow) el.classList.add('border-bottom');
                    if (slot.col_id == minCol) el.classList.add('border-left');
                    if (slot.col_id == maxCol) el.classList.add('border-right');
                } else {
                    el.classList.remove('border-top', 'border-bottom', 'border-left', 'border-right');
                }
            }
        });
    }

    highlightSelectableSlots(selectableSlots, enable) {
        // Remove 'selectable' from all first
        const slots = document.querySelectorAll('.ne-slot');
        slots.forEach(s => s.classList.remove('selectable'));

        if (enable && selectableSlots) {
            selectableSlots.forEach(s => {
                const el = document.getElementById(`slot_${s.player_id}_${s.row_id}_${s.col_id}`);
                if (el) el.classList.add('selectable');
            });
        }
    }

    onSlotClick(playerId, r, c, event) {
        const state = this.bga.states.getCurrentMainStateName();
        const viewerId = this.bga.players.getCurrentPlayerId();

        if (playerId != viewerId) {
            this.bga.dialogs.showMessage(_("This is not your side of the board"), "error");
            return;
        }

        if (state === 'FillBoard') {
            this.showNumberMenu(r, c, event.pageX, event.pageY);
        } else if (state === 'ChooseSlotToCross') {
            const slot = document.getElementById(`slot_${playerId}_${r}_${c}`);
            if (slot && slot.classList.contains('selectable')) {
                this.bga.actions.performAction("actSelectSlotToCross", { row: r, col: c });
            }
        }
    }

    showNumberMenu(r, c, x, y) {
        // Remove existing menu if any
        const existing = document.getElementById('ne-number-menu');
        if (existing) existing.remove();

        const menu = document.createElement('div');
        menu.id = 'ne-number-menu';
        menu.style.left = `${x}px`;
        menu.style.top = `${y}px`;

        for (let i = 1; i <= 6; i++) {
            const item = document.createElement('div');
            item.className = 'ne-menu-item';
            item.innerHTML = i;
            item.onclick = () => {
                this.bga.actions.performAction("actSetSlot", { row: r, col: c, value: i });
                menu.remove();
            };
            menu.appendChild(item);
        }

        document.body.appendChild(menu);

        // Close menu on click outside
        const closeMenu = (e) => {
            if (!menu.contains(e.target)) {
                menu.remove();
                document.removeEventListener('mousedown', closeMenu);
            }
        };
        setTimeout(() => document.addEventListener('mousedown', closeMenu), 10);
    }

    setupNotifications() {
        this.bga.notifications.setupPromiseNotifications();
    }

    async notif_numenEyeChosen(args) {
        this.updateNumenEye(args.value);
        this.gamedatas.numenEye = args.value;
    }

    async notif_slotSet(args) {
        // Update DOM using unique ID with player_id
        const slot = document.getElementById(`slot_${args.player_id}_${args.row}_${args.col}`);
        if (slot) slot.innerHTML = args.value;

        // Update local gamedatas with strict player_id check
        const localSlot = this.gamedatas.slots.find(ls => ls.row_id == args.row && ls.col_id == args.col && ls.player_id == args.player_id);
        if (localSlot) localSlot.slot_value = args.value;
    }

    async notif_boardRandomized(args) {
        const viewerId = this.bga.players.getCurrentPlayerId();
        console.log(`NOTIF: boardRandomized for ${args.player_id}, I am ${viewerId}`, args);
        
        // Convert to array if BGA converted it to an object
        const slots = Array.isArray(args.slots) ? args.slots : Object.values(args.slots);

        slots.forEach(s => {
            // Update DOM using unique ID with player_id
            const slotId = `slot_${args.player_id}_${s.row_id}_${s.col_id}`;
            const slot = document.getElementById(slotId);
            if (slot) {
                slot.innerHTML = s.slot_value;
            }

            // Update local gamedatas so subsequent refreshes or logic see the values
            let localSlot = this.gamedatas.slots.find(ls => ls.row_id == s.row_id && ls.col_id == s.col_id && ls.player_id == args.player_id);
            if (localSlot) {
                localSlot.slot_value = s.slot_value;
            } else {
                // If for some reason it's not there, add it
                this.gamedatas.slots.push({
                    player_id: args.player_id,
                    row_id: s.row_id,
                    col_id: s.col_id,
                    slot_value: s.slot_value,
                    is_crossed: 0
                });
            }
        });
    }

    async notif_diceRolled(args) {
        const diceContainer = document.getElementById('ne-dice-container');
        if (diceContainer) {
            diceContainer.classList.remove('ne-hidden');
        }
        const die = document.getElementById('ne-die');
        die.classList.add('rolling');
        await new Promise(resolve => setTimeout(resolve, 1000));
        die.classList.remove('rolling');
        die.innerHTML = args.value;
    }

    async notif_slotCrossed(args) {
        // Update DOM using unique ID with player_id
        const slot = document.getElementById(`slot_${args.player_id}_${args.row}_${args.col}`);
        if (slot) slot.classList.add('crossed');

        const localSlot = this.gamedatas.slots.find(ls => ls.row_id == args.row && ls.col_id == args.col && ls.player_id == args.player_id);
        if (localSlot) localSlot.is_crossed = 1;
    }

    async notif_numenEyeCrossed(args) {
        const slot = document.getElementById('slot_ne');
        if (slot) slot.classList.add('crossed');
    }
}
