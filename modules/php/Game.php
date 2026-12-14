<?php

/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * skullking implementation : © <Mathieu Chatrain> <mathieu.chatrain@gmail.com> && <Yannick Priol> <camertwo@hotmail.com>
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

namespace Bga\Games\skullking;

use \Bga\GameFramework\Actions\CheckAction;
use Bga\GameFramework\Components\Deck;
use Bga\GameFramework\SystemException;
use Bga\GameFramework\Table;
use Bga\GameFramework\VisibleSystemException;

include('Pending.php'); // ATTENTION

class Game extends Table
{
    public array $_SUIT_CARDS; // ATTENTION
    public array $_SPECIAL_CARDS;
    public array $_PIRATE_CARDS;
    public array $_ROUNDS;

    public Deck $db_card;


    public static $instance = null; //ATTENTION

    /**
     * Your global variables labels:
     *
     * Here, you can assign labels to global variables you are using for this game. You can use any number of global
     * variables with IDs between 10 and 99. If your game has options (variants), you also have to associate here a
     * label to the corresponding ID in `gameoptions.inc.php`.
     *
     * NOTE: afterward, you can get/set the global variables with `getGameStateValue`, `setGameStateInitialValue` or
     * `setGameStateValue` functions.
     */
    public function __construct()
    {
        parent::__construct();

        require 'material.inc.php';

        // EXPERIMENTAL to avoid deadlocks.  This locks the global table early in the game constructor.
        $this->bSelectGlobalsForUpdate = true;

        $this->initGameStateLabels([
            "kraken_mode" => 100,
            "white_whale_mode" => 101,
            "loot_mode" => 102,
            "pirate_powers_mode" => 103,
            "expansion_mode" => 104,
            "first_mate_mode" => 105,       // extension : First Mate Con
            "walk_plank_mode" => 106,       // extension : Walk the Plank
            "stingray_mode" => 107,         // extension : Spotted Stingray
            "last_volley_mode" => 108,      // extension : The Last Volley
            "davy_jones_mode" => 109,       // extension : Davy Jones' Locker (+ tous les monstres marins)

            "first_player_round" => 10,
            "first_player_trick" => 11,
            "round_max_bid" => 12,
            "requested_color" => 13,
            "requested_color_cannot_change" => 14,
            "tigress_role" => 15,
            "end_of_round" => 16,
            "round_nb" => 17,
            "kraken" => 18,
            "white_whale" => 19,
            "loot_1_id_play" => 20,
            "loot_1_id_win" => 21,
            "loot_2_id_play" => 22,
            "loot_2_id_win" => 23,
            "loot_nb_in_turn" => 24,
            "rosie_container" => 25,
            "rascal_container" => 26,
            "juanita_container" => 27,
            "harry_container" => 28,
            "end_of_game" => 29,
            "kraken_first_card" => 30,
            "mary_card" => 31,              // extension : id de la carte imposée par Mary Thorne
            "stingray" => 32,               // extension : 1 = le Spotted Stingray décide du pli (plus petite carte)
            "walk_plank_done" => 33,        // extension : 1 = Walk the Plank déjà traité pour ce pli
            "con_powers" => 34,             // extension : pouvoirs restants pour First Mate Con (bit n = pirate n)
            "con_player" => 35,             // extension : joueur de First Mate Con qui choisit les pouvoirs
            "volley_player" => 36,          // extension : joueur qui a joué une carte en plus avec The Last Volley dans ce pli


        ]);

        self::$instance = $this; // ATTENTION

        $this->db_card = $this->bga->deckFactory->createDeck("card");
    }


    /////////////////////////////////////////////////////////////////////////////////  
    //       _____                        _____       _ _   _       _ _          _   _             
    //      / ____|                      |_   _|     (_) | (_)     | (_)        | | (_)            
    //     | |  __  __ _ _ __ ___   ___    | |  _ __  _| |_ _  __ _| |_ ______ _| |_ _  ___  _ __  
    //     | | |_ |/ _` | '_ ` _ \ / _ \   | | | '_ \| | __| |/ _` | | |_  / _` | __| |/ _ \| '_ \ 
    //     | |__| | (_| | | | | | |  __/  _| |_| | | | | |_| | (_| | | |/ / (_| | |_| | (_) | | | |
    //      \_____|\__,_|_| |_| |_|\___| |_____|_| |_|_|\__|_|\__,_|_|_/___\__,_|\__|_|\___/|_| |_|
    //                                                                                               
    /////////////////////////////////////////////////////////////////////////////////    


    protected function setupNewGame($players, $options = [])
    {
        // Set the colors of the players with HTML color code. The default below is red/green/blue/orange/brown. The
        // number of colors defined here must correspond to the maximum number of players allowed for the gams.
        $gameinfos = $this->getGameinfos();
        $default_colors = $gameinfos['player_colors'];

        foreach ($players as $player_id => $player) {
            // Now you can access both $player_id and $player array
            $query_values[] = vsprintf("('%s', '%s', '%s', '%s', '%s')", [
                $player_id,
                array_shift($default_colors),
                $player["player_canal"],
                addslashes($player["player_name"]),
                addslashes($player["player_avatar"]),
            ]);
        }

        // Create players based on generic information.
        //
        // NOTE: You can add extra field on player table in the database (see dbmodel.sql) and initialize
        // additional fields directly here.
        static::DbQuery(
            sprintf(
                "INSERT INTO `player` (`player_id`, `player_color`, `player_canal`, `player_name`, `player_avatar`) VALUES %s",
                implode(",", $query_values)
            )
        );

        $this->reattributeColorsBasedOnPreferences($players, $gameinfos["player_colors"]);
        $this->reloadPlayersBasicInfos();

        // Init global values with their initial values.

        $this->setGameStateInitialValue("round_max_bid", 0);
        $this->setGameStateInitialValue("round_nb", 0);
        $this->setGameStateInitialValue("requested_color", 0);
        $this->setGameStateInitialValue("requested_color_cannot_change", 0);
        $this->setGameStateInitialValue("tigress_role", 0);
        $this->setGameStateInitialValue("end_of_round", 0);
        $this->setGameStateInitialValue("kraken", 0);
        $this->setGameStateInitialValue("white_whale", 0);
        $this->setGameStateInitialValue("loot_1_id_play", 0);
        $this->setGameStateInitialValue("loot_1_id_win", 0);
        $this->setGameStateInitialValue("loot_2_id_play", 0);
        $this->setGameStateInitialValue("loot_2_id_win", 0);
        $this->setGameStateInitialValue("loot_nb_in_turn", 0);
        $this->setGameStateInitialValue("rosie_container", 0);
        $this->setGameStateInitialValue("rascal_container", 0);
        $this->setGameStateInitialValue("juanita_container", 0);
        $this->setGameStateInitialValue("harry_container", 0);
        $this->setGameStateInitialValue("end_of_game", 0);
        $this->setGameStateInitialValue("kraken_first_card", 0);
        $this->setGameStateInitialValue("mary_card", 0);
        $this->setGameStateInitialValue("stingray", 0);
        $this->setGameStateInitialValue("walk_plank_done", 0);
        $this->setGameStateInitialValue("con_powers", 0);
        $this->setGameStateInitialValue("con_player", 0);
        $this->setGameStateInitialValue("volley_player", 0);

        

        // STATS

        self::initStat('table', 'sk_captured', 0);
        self::initStat('table', 'pirate_captured', 0);
        self::initStat('table', 'mermaid_captured', 0);

        self::initStat('player', 'total_round_1', 0);
        self::initStat('player', 'total_round_2', 0);
        self::initStat('player', 'total_round_3', 0);
        self::initStat('player', 'total_round_4', 0);
        self::initStat('player', 'total_round_5', 0);
        self::initStat('player', 'total_round_6', 0);
        self::initStat('player', 'total_round_7', 0);
        self::initStat('player', 'total_round_8', 0);
        self::initStat('player', 'total_round_9', 0);
        self::initStat('player', 'total_round_10', 0);


        // First Player
        $first_player_id = $this->getUniqueValueFromDb("SELECT `player_id` FROM `player` WHERE `player_no`=1");
        $this->setGameStateInitialValue("first_player_round", $first_player_id);
        $this->setGameStateInitialValue("first_player_trick", $first_player_id);

        // TODO: Setup the initial game situation here.

        $cards = [];
        foreach (array_keys($this->_SUIT_CARDS) as $color) {
            for ($value = 1; $value <= 14; $value++) {
                $cards[] = array("type" => $color, "type_arg" => $value, "nbr" => 1);
            }
        }

        for ($value = 1; $value <= 5; $value++) {
            $cards[] = array("type" => 'pirate', "type_arg" => $value, "nbr" => 1);
        }

        $cards[] = array("type" => 'escape', "type_arg" => 0, "nbr" => 5);
        $cards[] = array("type" => 'tigress', "type_arg" => 0, "nbr" => 1);
        $cards[] = array("type" => 'skull_king', "type_arg" => 0, "nbr" => 1);
        $cards[] = array("type" => 'mermaid', "type_arg" => 1, "nbr" => 1);
        $cards[] = array("type" => 'mermaid', "type_arg" => 2, "nbr" => 1);

        // Extension : Davy Jones ajoute tous les monstres marins (Kraken, Baleine, Stingray)
        $davy_jones = $this->isExpansionCard("davy_jones_mode");

        if (($this->getGameStateValue("kraken_mode") == 2) || $davy_jones) {
            $cards[] = array("type" => 'kraken', "type_arg" => 0, "nbr" => 1);
        }

        if (($this->getGameStateValue("white_whale_mode") == 2) || $davy_jones) {
            $cards[] = array("type" => 'white_whale', "type_arg" => 0, "nbr" => 1);
        }

        if ($this->getGameStateValue("loot_mode") == 2) {
            $cards[] = array("type" => 'loot', "type_arg" => 0, "nbr" => 2);
        }

        if ($this->isExpansion()) {
            foreach (array_keys($this->_SUIT_CARDS) as $color) {
                $cards[] = array("type" => $color, "type_arg" => 107, "nbr" => 1); // 7 extension (-5)
                $cards[] = array("type" => $color, "type_arg" => 108, "nbr" => 1); // 8 extension (+5)
                $cards[] = array("type" => $color, "type_arg" => 100, "nbr" => 1); // 0/14
            }
            $cards[] = array("type" => 'wild', "type_arg" => 15, "nbr" => 1);     // Wild 15
            $cards[] = array("type" => 'pirate', "type_arg" => 6, "nbr" => 1);    // Mary Thorne

            // Cartes additionnelles (une option par carte)
            if ($this->isExpansionCard("first_mate_mode")) {
                $cards[] = array("type" => 'first_mate', "type_arg" => 0, "nbr" => 1);    // First Mate Con
            }
            if ($this->isExpansionCard("walk_plank_mode")) {
                $cards[] = array("type" => 'walk_plank', "type_arg" => 0, "nbr" => 1);    // Walk the Plank
            }
            if ($this->isExpansionCard("stingray_mode") || $davy_jones) {
                $cards[] = array("type" => 'stingray', "type_arg" => 0, "nbr" => 1);      // Spotted Stingray
            }
            if ($this->isExpansionCard("last_volley_mode")) {
                $cards[] = array("type" => 'last_volley', "type_arg" => 0, "nbr" => 1);   // The Last Volley
            }
            if ($davy_jones) {
                $cards[] = array("type" => 'davy_jones', "type_arg" => 0, "nbr" => 1);    // Davy Jones' Locker
            }
        }

        $this->db_card->createCards($cards, 'deck');
        $this->db_card->shuffle('deck');





        // Activate first player once everything has been initialized and ready.
        ///$this->activeNextPlayer();




        /************ Init Pending *****/


        foreach (array_keys($players) as $player_id) {
            $this->addPendingFirst($player_id, "PlayCard");
        }

        return 4;
    }

    /////////////////////////////////////////////////////////////////////////////////  
    //               _            _ _ _____        _            
    //              | |     /\   | | |  __ \      | |           
    //     __ _  ___| |_   /  \  | | | |  | | __ _| |_ __ _ ___ 
    //    / _` |/ _ \ __| / /\ \ | | | |  | |/ _` | __/ _` / __|
    //   | (_| |  __/ |_ / ____ \| | | |__| | (_| | || (_| \__ \
    //    \__, |\___|\__/_/    \_\_|_|_____/ \__,_|\__\__,_|___/
    //     __/ |                                                
    //    |___/                                                 
    /////////////////////////////////////////////////////////////////////////////////  

    protected function getAllDatas(int $currentPlayerId): array
    {
        $result = [];

        $sql = "SELECT `player_no` no FROM `player` WHERE `player_id` = $currentPlayerId";
        $current_player_no = $this->getUniqueValueFromDb($sql);
        if (is_null($current_player_no)) {
            $current_player_no = 0;
        }


        // Get information about players.
        // NOTE: you can retrieve some extra field you added for "player" table in `dbmodel.sql` if you need it.
        $result["players"] = $this->getCollectionFromDb(
            "SELECT `player_id` `id`, `player_score` `score`, `player_bid` `bid`, `player_bid_validated` `bid_validated`, `player_tricks` `tricks`, `player_turn` `turn`, `player_bonus_trick` `bonus_trick`, `player_bonus_rascal` `bonus_rascal` 
            FROM `player`"
        );

        $sql = "SELECT `player_no` no, `player_id` `id`, `player_score` score, `player_name` name, `player_color` color, `player_bid` `bid`, `player_bid_validated` bid_validated, `player_tricks` `tricks`, `player_turn` turn, `player_bonus_trick` `bonus_trick`, `player_bonus_rascal` `bonus_rascal` 
            FROM `player` ";
        $sql .= " ORDER BY (`player_no` >= $current_player_no) DESC, `player_no` ASC";
        $result['players_ordered'] = $this->getObjectListFromDB($sql);

        $tricks_taken = $this->db_card->countCardsByLocationArgs('discard');
        foreach ($result["players"] as $player_id => $player) {
            $result["players"][$player_id]["tricks_taken"] = isset($tricks_taken[$player_id]) ? $tricks_taken[$player_id] / count($result["players"]) : 0;
        }

        $result['state_id'] = $this->gamestate->getCurrentMainStateId();


        $result['my_hand'] = $this->db_card->getPlayerHand($currentPlayerId);
        $result['deck'] = $this->getGameStateValue('juanita_container') == $currentPlayerId ? $this->db_card->getCardsInLocation('deck') : [];
        //$result['deck'] =  $this->db_card->getCardsInLocation('deck');

        $result['table'] = $this->getCardsOnTableOrdered();

        $result['first_player_round'] = $this->getGameStateValue('first_player_round');
        $result['first_player_trick'] = $this->getGameStateValue('first_player_trick');

        $result['round_max_bid'] = $this->getGameStateValue('round_max_bid');
        $result['round_nb'] = $this->getGameStateValue('round_nb');

        $result['suit_cards'] = $this->_SUIT_CARDS;
        $result['special_cards'] = $this->_SPECIAL_CARDS;
        $result['pirate_cards'] = $this->_PIRATE_CARDS;

        $sql = "SELECT `id`, `round`, `cards`, `player_id`, `bid`, `tricks`, `tricks_vp`, `bonus_vp`, `total_round`, `type_bid`
            FROM `scoring` ";
        $result['scoring'] = $this->getObjectListFromDB($sql);

        $result['tigress_role'] = $this->getGameStateValue('tigress_role');
        if ($this->getGameStateValue('tigress_role') != 0) {
            $result['tigress_cardid'] = self::getUniqueValueFromDB("SELECT `card_id` FROM `card` WHERE `card_type`='tigress'");
        }

        // Extension : repères 0/14 (et Wild) des cartes posées
        $result['card_choices'] = array();
        if ($this->isExpansion()) {
            $ids = self::getObjectListFromDB("SELECT `card_id` FROM `card` WHERE `card_location` = 'table' AND `card_choice` > 0", true);
            foreach ($ids as $id) {
                $result['card_choices'][$id] = $this->getLogsType($id);
            }
        }

        $result['rosie_container'] = $this->getGameStateValue('rosie_container');
        $result['rascal_container'] = $this->getGameStateValue('rascal_container');
        $result['juanita_container'] = $this->getGameStateValue('juanita_container');
        $result['harry_container'] = $this->getGameStateValue('harry_container');

        if ($this->getGameStateValue('harry_container') != 0) {
            $player_harry = $this->getGameStateValue('harry_container');
            $player_bid = $result["players"][$player_harry]['bid'];
            $max_bid = $result['round_max_bid'];
            $harry_bids = array();

            if ($player_bid >= 1) {
                $harry_bids[] = $player_bid - 1;
            }

            $harry_bids[] = $player_bid;

            if ($player_bid < $max_bid) {
                $harry_bids[] = $player_bid + 1;
            }


            $result['harry_bids'] = $harry_bids;
        }

        $result['pirate_powers_mode'] = $this->getGameStateValue('pirate_powers_mode');

        $result['end_of_game'] = game::$instance->getGameStateValue("end_of_game");

        $result['expansion_mode'] = $this->getGameStateValue('expansion_mode');


        // TODO: Gather all information about current game situation (visible by player $current_player_id).

        return $result;
    }


    /////////////////////////////////////////////////////////////////////////////////  
    //     _____                      _____                                   _             
    //    / ____|                    |  __ \                                 (_)            
    //   | |  __  __ _ _ __ ___   ___| |__) | __ ___   __ _ _ __ ___  ___ ___ _  ___  _ __  
    //   | | |_ |/ _` | '_ ` _ \ / _ \  ___/ '__/ _ \ / _` | '__/ _ \/ __/ __| |/ _ \| '_ \ 
    //   | |__| | (_| | | | | | |  __/ |   | | | (_) | (_| | | |  __/\__ \__ \ | (_) | | | |
    //    \_____|\__,_|_| |_| |_|\___|_|   |_|  \___/ \__, |_|  \___||___/___/_|\___/|_| |_|
    //                                                 __/ |                                
    //                                                |___/                                 
    /////////////////////////////////////////////////////////////////////////////////  

    public function getGameProgression()
    {
        $round = $this->getGameStateValue("round_nb");

        if(game::$instance->getGameStateValue("end_of_game") == 0)
        {
        return ($round-1) * 10;
        }

        if(game::$instance->getGameStateValue("end_of_game") == 1)
        {
        return 100;
        }
    }


    /////////////////////////////////////////////////////////////////////////////////  
    //     _    _ _   _ _ _ _            __                  _   _                 
    //    | |  | | | (_) (_) |          / _|                | | (_)                
    //    | |  | | |_ _| |_| |_ _   _  | |_ _   _ _ __   ___| |_ _  ___  _ __  ___ 
    //    | |  | | __| | | | __| | | | |  _| | | | '_ \ / __| __| |/ _ \| '_ \/ __|
    //    | |__| | |_| | | | |_| |_| | | | | |_| | | | | (__| |_| | (_) | | | \__ \
    //     \____/ \__|_|_|_|\__|\__, | |_|  \__,_|_| |_|\___|\__|_|\___/|_| |_|___/
    //                           __/ |                                             
    //                          |___/                                              
    /////////////////////////////////////////////////////////////////////////////////  

    function isExpansion(): bool
    {
        return $this->getGameStateValue("expansion_mode") == 2;
    }

    // Extension : carte additionnelle active = extension ET option de la carte sur On
    function isExpansionCard(string $option_label): bool
    {
        return $this->isExpansion() && $this->getGameStateValue($option_label) == 2;
    }

    // Valeur réelle d'une carte de couleur (extension)
    function getCardValue(array $card): int
    {
        $value = intval($card['type_arg']);
        if ($value == 107) return 7;   // 7 additionnel
        if ($value == 108) return 8;   // 8 additionnel
        if ($value == 100) return (isset($card['choice']) && $card['choice'] == 2) ? 14 : 0;   // 0/14 : valeur annoncée
        return $value;
    }

    // Extension : bonus des 7 (-5) et 8 (+5) additionnels pour le gagnant du pli.
    // Codes pour logBonus : 81 à 84 = +5, 91 à 94 = -5 (vert, violet, jaune, noir)
    function addExpansionBonus($type_card, $type_arg_card, $winner, array &$bonus)
    {
        $colors = ['green' => 1, 'purple' => 2, 'yellow' => 3, 'black' => 4];
        if (!isset($colors[$type_card])) {
            return;
        }
        if ($type_arg_card == 108) {
            self::DbQuery("UPDATE `player` set `player_bonus_trick` = `player_bonus_trick` + 5 WHERE `player_id` = '{$winner}' ");
            $bonus[] = 80 + $colors[$type_card];
        }
        if ($type_arg_card == 107) {
            self::DbQuery("UPDATE `player` set `player_bonus_trick` = `player_bonus_trick` - 5 WHERE `player_id` = '{$winner}' ");
            $bonus[] = 90 + $colors[$type_card];
        }
    }

    // Extension : First Mate Con capturé par le Skull King ou une sirène -> +30
    function addFirstMateBonus($type_card, $type_card_winner, $winner, array &$bonus)
    {
        if (!$this->isExpansion() || ($type_card != 'first_mate')) {
            return;
        }
        if ($type_card_winner == 'skull_king') {
            self::DbQuery("UPDATE `player` set `player_bonus_trick` = `player_bonus_trick` + 30 WHERE `player_id` = '{$winner}' ");
            $bonus[] = 8;
        }
        if ($type_card_winner == 'mermaid') {
            self::DbQuery("UPDATE `player` set `player_bonus_trick` = `player_bonus_trick` + 30 WHERE `player_id` = '{$winner}' ");
            $bonus[] = 9;
        }
    }

    // Extension : repère du choix (0/14, et plus tard Wild) sur une carte posée
    function notifyCardChoice($card_id)
    {
        if (!$this->isExpansion()) {
            return;
        }
        $choice = intval(self::getUniqueValueFromDB("SELECT `card_choice` FROM `card` WHERE `card_id`='{$card_id}'"));
        if ($choice > 0) {
            $this->notifyAllPlayers('cardChoice', '', array(
                'card_id' => $card_id,
                'icon' => $this->getLogsType($card_id),
            ));
        }
    }

    function addPending($player_id, $function, $arg = NULL, $arg2 = NULL, $arg3 = NULL, $arg4 = NULL)
    {
        $sql = "INSERT INTO `pending` (`player_id`, `function`, `arg`, `arg2`, `arg3`, `arg4`) VALUES (" . $player_id . ", '" . $function . "', '" . $arg . "', '" . $arg2 . "', '" . $arg3 . "', '" . $arg4 . "')";
        self::DbQuery($sql);
    }


    function addPendingFirst($player_id, $function, $arg = NULL, $arg2 = NULL, $arg3 = NULL, $arg4 = NULL)
    {
        $minid = self::getUniqueValueFromDB("select min(`id`) from `pending`") - 1;
        $sql = "INSERT INTO `pending` (`id`, `player_id`, `function`, `arg`, `arg2`) VALUES (" . $minid . "," . $player_id . ", '" . $function . "', '" . $arg . "', '" . $arg2 . "')";
        self::DbQuery($sql);
    }

    function checkArgs($arg1)
    {
        $ret = self::argPlayerTurn();

        if (!in_array($arg1, $ret['selectable']) && !in_array($arg1, $ret['buttons'])) {
            throw new SystemException("Not a valid selection");
        }
    }

    public function getCardsOnTableOrdered()
    {
        $current = $this->getGameStateValue('first_player_trick');
        $current_no = self::getUniqueValueFromDB("SELECT `player_no` FROM `player` WHERE `player_id` = $current");

        self::dump('current', $current);

        self::dump('current_no', $current_no);

        $sql = "SELECT `player_id` FROM `player` ORDER BY (`player_no` >= $current_no) DESC, player_no ASC";
        $ordered_ids = $this->getObjectListFromDB($sql, true);
        // ⬅️ Retourne un array simple [2037568, 2037569, ...]

        self::dump('ordered_ids', $ordered_ids);


        $tableCards = $this->db_card->getCardsInLocation('table');


        // Indexe les cartes par player_id
        $cards_by_player = array_column($tableCards, null, 'location_arg');

        self::dump('cards_by_player', $cards_by_player);


        // Trie les cartes selon l’ordre
        $ordered_cards = [];
        foreach ($ordered_ids as $player_id) {
            $player_id = (int) $player_id;
            if (isset($cards_by_player[$player_id])) {
                $ordered_cards[] = $cards_by_player[$player_id];
                //$card_id = $cards_by_player[$player_id]['id'];
                //self::dump('card_id', $card_id);
                //$ordered_cards[$card_id] = $cards_by_player[$player_id];
                //self::dump('cards_by_player', $cards_by_player[$player_id]);
            }
        }
        self::dump('ordered_cards', $ordered_cards);
        return $ordered_cards;
    }

    function winnerOfTrick()
    {
        // DECLARATION DES VARIABLES
        $ordre_players = array();
        $ordre_card_type = array();
        $first_pirate = 0;
        $first_mermaid = 0;
        $first_mate = 0;
        $first_escape = 0;
        $skull_king = 0;
        $best_green = 0;
        $best_purple = 0;
        $best_yellow = 0;
        $best_black = 0;
        $color = ['green', 'purple', 'yellow', 'black'];
        $first_player_trick = game::$instance->getGameStateValue("first_player_trick");
        $requested_color_nb = 0;
        $requested_color_name = null;
        $winner = 0;

        $kraken = 0;
        $white_whale = 0;
        $player_white_whale = 0;
        $player_kraken = 0;
        $stingray = 0;
        $min_value = 999;
        $lows_nb = array();
        $color_kraken = null;
        $bests_nb = array();

        $loot1_play = game::$instance->getGameStateValue("loot_1_id_play");
        $loot2_play = game::$instance->getGameStateValue("loot_2_id_play");
        $loot_nb_in_turn = game::$instance->getGameStateValue("loot_nb_in_turn");
        $iconloot = "<div class='icon_log' title='' style='background-position-x: -600%; background-position-y: -400%;'></div>";



        // CHANGEMENT DES VARIABLES

        $requested_color_nb = game::$instance->getGameStateValue("requested_color");
        if ($requested_color_nb != 0) {
            $requested_color_name = $color[$requested_color_nb - 1];
        }

        $ordre_players[] = intval($first_player_trick);
        $next = game::$instance->getPlayerAfter($first_player_trick);
        $count_players = count(self::getObjectListFromDB("SELECT `player_id` `id` FROM `player`", true));
        for ($i = 1; $i <= $count_players - 1; $i++) {

            $ordre_players[] = $next;
            $next = game::$instance->getPlayerAfter($next);
        }

        // Extension : The Last Volley -> la carte en plus a été jouée en dernier
        $volley_player = $this->isExpansion() ? $this->getGameStateValue("volley_player") : 0;
        if ($volley_player != 0) {
            $ordre_players = array_values(array_diff($ordre_players, [$volley_player]));
            $ordre_players[] = intval($volley_player);
        }

        

        // Extension : Davy Jones' Locker sur la table -> tous les monstres marins sont détruits
        $davy_jones = $this->isExpansion() && (self::getUniqueValueFromDB("SELECT COUNT(*) FROM `card` WHERE `card_location` = 'table' AND `card_type` = 'davy_jones'") > 0);

        foreach ($ordre_players as $player) {
            $type = self::getUniqueValueFromDB("SELECT `card_type` FROM `card` WHERE `card_location` = 'table' AND `card_location_arg` = '{$player}'");

            // Extension : monstre détruit par Davy Jones -> aucun effet, ne gagne pas
            if ($davy_jones && in_array($type, ['kraken', 'white_whale', 'stingray'])) {
                $ordre_card_type[] = $type;
                continue;
            }

            if (($type == 'kraken') && ($white_whale == 0)) {
                $kraken = 1;
                $player_kraken = $player;
                game::$instance->setGameStateValue("kraken", 1);
            }

            if (($type == 'white_whale') && ($kraken == 0)) {
                $white_whale = 1;
                $player_white_whale = $player;
                game::$instance->setGameStateValue("white_whale", 1);
            }

            if (($type == 'kraken') && ($white_whale == 1)) {
                $kraken = 1;
                $white_whale = 0;
                $player_kraken = $player;
                game::$instance->setGameStateValue("kraken", 1);
                game::$instance->setGameStateValue("white_whale", 0);
            }

            if (($type == 'white_whale') && ($kraken == 1)) {
                $white_whale = 1;
                $kraken = 0;
                $player_white_whale = $player;
                game::$instance->setGameStateValue("white_whale", 1);
                game::$instance->setGameStateValue("kraken", 0);
            }

            // Extension : le dernier monstre joué décide (un Kraken ou une Baleine après le Stingray l'annule)
            if ((($type == 'kraken') || ($type == 'white_whale')) && ($stingray == 1)) {
                $stingray = 0;
                game::$instance->setGameStateValue("stingray", 0);
            }

            // Extension : Spotted Stingray = Baleine inversée (la plus petite carte gagne)
            if ($type == 'stingray') {
                $stingray = 1;
                $white_whale = 1;
                $kraken = 0;
                $player_white_whale = $player;
                game::$instance->setGameStateValue("stingray", 1);
                game::$instance->setGameStateValue("white_whale", 1);
                game::$instance->setGameStateValue("kraken", 0);
            }


            if ($type == 'tigress') {
                if (game::$instance->getGameStateValue("tigress_role") == 1) {
                    $ordre_card_type[] = 'pirate';
                }
                if (game::$instance->getGameStateValue("tigress_role") == 2) {
                    $ordre_card_type[] = 'escape';
                }
            }

            elseif ($type == 'loot') {
                $ordre_card_type[] = 'escape';
            }

            elseif ($type == 'last_volley') {
                $ordre_card_type[] = 'escape';   // Extension : The Last Volley encore attachée = jouée comme dernière carte de la manche
            }

            elseif ($type == 'wild') {
                // Extension : le Wild compte comme une carte de sa couleur (utile pour le Kraken)
                $wild_choice = intval(self::getUniqueValueFromDB("SELECT `card_choice` FROM `card` WHERE `card_location` = 'table' AND `card_location_arg` = '{$player}'"));
                $wild_colors = [1 => 'green', 2 => 'purple', 3 => 'yellow'];
                $ordre_card_type[] = $wild_colors[$wild_choice] ?? 'wild';
            }

            else {
                $ordre_card_type[] = $type;
            }
        }


        // Extension : Walk the Plank a retiré le pirate d'entame -> la couleur d'entame devient la 1re carte de couleur jouée
        $walk_plank = $this->isExpansion() && (self::getUniqueValueFromDB("SELECT COUNT(*) FROM `card` WHERE `card_location` = 'table' AND `card_type` = 'walk_plank'") > 0);
        if ($walk_plank && ($requested_color_nb == 0)) {
            foreach ($ordre_card_type as $t) {
                if (in_array($t, $color)) {
                    $requested_color_nb = array_search($t, $color) + 1;
                    $requested_color_name = $t;
                    break;
                }
            }
        }

        if ($davy_jones) {
            // Couleur d'entame : un monstre joué après une carte de couleur l'avait effacée -> on la retrouve
            if ($requested_color_nb == 0) {
                foreach ($ordre_card_type as $t) {
                    if (in_array($t, $color)) {
                        $requested_color_nb = array_search($t, $color) + 1;
                        $requested_color_name = $t;
                        break;
                    }
                }
            }

            // +20 par monstre marin détruit, pour le joueur de Davy Jones (compté seulement si son enchère est réussie)
            $nb_monsters = count(array_intersect($ordre_card_type, ['kraken', 'white_whale', 'stingray']));
            if ($nb_monsters > 0) {
                $davy_player = self::getUniqueValueFromDB("SELECT `card_location_arg` FROM `card` WHERE `card_location` = 'table' AND `card_type` = 'davy_jones'");
                $points = 20 * $nb_monsters;
                self::DbQuery("UPDATE `player` set `player_bonus_trick` = `player_bonus_trick` + {$points} WHERE `player_id` = '{$davy_player}'");
                $davy_name = self::getUniqueValueFromDB("SELECT `player_name` FROM `player` WHERE `player_id` = '{$davy_player}'");
                // Une ligne par monstre détruit, comme les autres bonus du jeu
                foreach ($ordre_card_type as $t) {
                    if (in_array($t, ['kraken', 'white_whale', 'stingray'])) {
                        game::$instance->notifyAllPlayers(
                            'message',
                            clienttranslate('${player_name} destroys ${log1} with ${log} <b>(+20 Bonus)</b>'),
                            array(
                                'player_name' => $davy_name,
                                'log1' => $this->getLogsSpecial($t),
                                'log' => $this->getLogsSpecial('davy_jones'),
                            )
                        );
                    }
                }
            }
        }

        $index = array_search('pirate', $ordre_card_type);
        if ($index !== false) {
            $first_pirate = $ordre_players[$index];
        }

        $index = array_search('mermaid', $ordre_card_type);
        if ($index !== false) {
            $first_mermaid = $ordre_players[$index];
        }

        $index = array_search('skull_king', $ordre_card_type);
        if ($index !== false) {
            $skull_king = $ordre_players[$index];
        }

        // Extension : First Mate Con
        $index = array_search('first_mate', $ordre_card_type);
        if ($index !== false) {
            $first_mate = $ordre_players[$index];
        }

        $index = array_search('escape', $ordre_card_type);
        if ($index !== false) {
            $first_escape = $ordre_players[$index];
        }

        if ($this->isExpansion()) {
            // Extension : valeur réelle des cartes, parcourues dans l'ordre de jeu.
            // Égalité : la première carte jouée gagne (comparaison stricte >).
            $best_value = ['green' => -1, 'purple' => -1, 'yellow' => -1, 'black' => -1];
            $best_player = ['green' => 0, 'purple' => 0, 'yellow' => 0, 'black' => 0];
            $max_value = -1;
            foreach ($ordre_players as $player) {
                $card = self::getObjectFromDB("SELECT `card_type` `type`, `card_type_arg` `type_arg`, `card_choice` `choice` FROM `card` WHERE `card_location` = 'table' AND `card_location_arg` = '{$player}'");
                if ($card == null) {
                    continue;
                }
                $suit = $card['type'];
                if ($suit == 'wild') {
                    // Wild 15 : couleur choisie (1 vert, 2 violet, 3 jaune) ; 0 = noir demandé -> il ne gagne pas sa couleur
                    $wild_colors = [1 => 'green', 2 => 'purple', 3 => 'yellow'];
                    $suit = $wild_colors[intval($card['choice'])] ?? null;
                    $value = 15;
                } elseif (isset($best_value[$suit])) {
                    $value = $this->getCardValue($card);
                } else {
                    continue; // carte spéciale : pas concernée
                }
                if ($suit !== null && $value > $best_value[$suit]) {
                    $best_value[$suit] = $value;
                    $best_player[$suit] = $player;
                }
                // Pour la Baleine : tous les joueurs ayant la plus forte valeur, toutes couleurs confondues
                if ($value > $max_value) {
                    $max_value = $value;
                    $bests_nb = [$player];
                } elseif ($value == $max_value) {
                    $bests_nb[] = $player;
                }
                // Pour le Stingray : tous les joueurs ayant la plus petite valeur, toutes couleurs confondues
                if ($value < $min_value) {
                    $min_value = $value;
                    $lows_nb = [$player];
                } elseif ($value == $min_value) {
                    $lows_nb[] = $player;
                }
            }
            if ($stingray == 1) {
                $bests_nb = $lows_nb;   // le Stingray réutilise le calcul de la Baleine avec la plus petite carte
            }
            $best_green = $best_player['green'];
            $best_purple = $best_player['purple'];
            $best_yellow = $best_player['yellow'];
            $best_black = $best_player['black'];
        } else {
            $green = self::getUniqueValueFromDB("SELECT `card_location_arg` FROM `card` WHERE `card_type` = 'green' AND `card_location` = 'table' ORDER BY `card_type_arg` DESC LIMIT 1");
            if ($green != null) {
                $best_green = $green;
            }
            $purple = self::getUniqueValueFromDB("SELECT `card_location_arg` FROM `card` WHERE `card_type` = 'purple' AND `card_location` = 'table' ORDER BY `card_type_arg` DESC LIMIT 1");
            if ($purple != null) {
                $best_purple = $purple;
            }
            $yellow = self::getUniqueValueFromDB("SELECT `card_location_arg` FROM `card` WHERE `card_type` = 'yellow' AND `card_location` = 'table' ORDER BY `card_type_arg` DESC LIMIT 1");
            if ($yellow != null) {
                $best_yellow = $yellow;
            }
            $black = self::getUniqueValueFromDB("SELECT `card_location_arg` FROM `card` WHERE `card_type` = 'black' AND `card_location` = 'table' ORDER BY `card_type_arg` DESC LIMIT 1");
            if ($black != null) {
                $best_black = $black;
            }

            if ($white_whale == 1) {
                $bests_nb = self::getObjectListFromDB("SELECT `card_location_arg` FROM `card` WHERE `card_type` IN ('green', 'purple', 'yellow', 'black') AND `card_location` = 'table' AND `card_type_arg` = (SELECT MAX(`card_type_arg`) FROM `card` WHERE `card_type` IN ('green', 'purple', 'yellow', 'black') AND `card_location` = 'table')", true);
            }
        }

        if($kraken == 1) {
            $allowed = ["green", "purple", "yellow"];

            foreach ($ordre_card_type as $color) {
                if (in_array($color, $allowed)) {
                    $color_kraken = $color;
                    break;
                }
            }

        }

        


        if ($white_whale == 0) {
            // WINNER

            if (($skull_king != 0) && ($first_mermaid == 0)) {
                $winner = $skull_king;
            } elseif (($skull_king != 0) && ($first_mermaid != 0)) {
                $winner = $first_mermaid;
            } elseif (($first_mate != 0) && ($first_mermaid != 0)) {
                $winner = $first_mermaid;      // Extension : la sirène bat Con (même avec des pirates)
            } elseif ($first_mate != 0) {
                $winner = $first_mate;         // Extension : Con bat les pirates et les couleurs
            } elseif ($first_pirate != 0) {
                $winner = $first_pirate;
            } elseif ($first_mermaid != 0) {
                $winner = $first_mermaid;
            } elseif ($best_black != 0) {
                $winner = $best_black;
            } else {
                if (($requested_color_name == 'green')||(($kraken == 1)&&($color_kraken == 'green')) ){
                    $winner = $best_green;
                }

                if (($requested_color_name == 'purple')||(($kraken == 1)&&($color_kraken == 'purple')) ){
                    $winner = $best_purple;
                }

                if (($requested_color_name == 'yellow')||(($kraken == 1)&&($color_kraken == 'yellow')) ){
                    $winner = $best_yellow;
                }

                if (($requested_color_nb == 0)&&($color_kraken == null)) // si y a que des escapes ou des loots
                {
                    $winner = $first_escape;
                    
                    if($kraken == 0)
                    {
                                    

                    $type_escape = self::getUniqueValueFromDB("SELECT `card_type` FROM `card` WHERE `card_location` = 'table' AND `card_location_arg` = '{$winner}'");

                        if ($type_escape == 'loot') {
                            if ($loot_nb_in_turn == 1) {
                                $loot_nb_in_turn = 0; // si y a qu'1 seul loot en premiere position... il n'est pas pris en compte

                            }

                            if ($loot_nb_in_turn == 2) {
                                $loot_nb_in_turn = 1; // si y a 2 loot et 1 en premiere position... le premier ne sera pas pris en compte... le second prendra la place du premier 
                                $loot1_play = $loot2_play;
                                $loot2_play = 0;
                                game::$instance->setGameStateValue("loot_1_id_play", $loot1_play);
                                game::$instance->setGameStateValue("loot_2_id_play", 0);
                            }
                        }
                    }
                }
            }

            // Extension : pli sans aucune carte gagnante (ex. Walk the Plank, Last Volley, Davy Jones seuls)
            // -> défaussé comme avec le Kraken ; celui qui a ouvert le pli ouvre le suivant
            if ($this->isExpansion() && ($winner == 0) && ($kraken == 0)) {
                $winner = intval($first_player_trick);
                $kraken = 1;
                game::$instance->setGameStateValue("kraken", 1);
            }

            if ($kraken == 0) {

                game::$instance->DbQuery("UPDATE `player` set `player_tricks` = `player_tricks` +1 WHERE `player_id` = '{$winner}' ");

                //LOOT
                if ($loot_nb_in_turn != 0) // si y a des loot pris en compte
                {
                    if ($loot_nb_in_turn == 1) // si y en qu'1 durant le même tour
                    {
                        if ($loot2_play == 0) // si c'est le 1er du round
                        {
                            game::$instance->setGameStateValue("loot_1_id_win", $winner);
                            game::$instance->DbQuery("UPDATE `player` set `player_bonus_loot` = `player_bonus_loot` +20 WHERE `player_id` = '{$winner}'");
                            game::$instance->DbQuery("UPDATE `player` set `player_bonus_loot` = `player_bonus_loot` +20 WHERE `player_id` = '{$loot1_play}'");

                            $winner_name = self::getUniqueValueFromDB("SELECT `player_name` FROM `player` WHERE `player_id` = '{$winner}'");
                            $play_name = self::getUniqueValueFromDB("SELECT `player_name` FROM `player` WHERE `player_id` = '{$loot1_play}'");
                            $play_color = self::getUniqueValueFromDB("SELECT `player_color` FROM `player` WHERE `player_id` = '{$loot1_play}'");

                            game::$instance->notifyAllPlayers(
                                'message',
                                clienttranslate('${player_name} and ${opponent} share ${icon}'),
                                array(
                                    'opponent' =>    [
                                        'log' => '<b style="color: #${color};">${opponent_name}</b>',
                                        'args' => ['opponent_name' => $play_name, 'color' => $play_color]
                                    ],

                                    'player_name' => $winner_name,
                                    'icon' => $iconloot,

                                )
                            );
                        } else // si c'est le 2eme du round
                        {
                            game::$instance->setGameStateValue("loot_2_id_win", $winner);
                            game::$instance->DbQuery("UPDATE `player` set `player_bonus_loot` = `player_bonus_loot` +20 WHERE `player_id` = '{$winner}'");
                            game::$instance->DbQuery("UPDATE `player` set `player_bonus_loot` = `player_bonus_loot` +20 WHERE `player_id` = '{$loot2_play}'");

                            $winner_name = self::getUniqueValueFromDB("SELECT `player_name` FROM `player` WHERE `player_id` = '{$winner}'");
                            $play_name = self::getUniqueValueFromDB("SELECT `player_name` FROM `player` WHERE `player_id` = '{$loot2_play}'");
                            $play_color = self::getUniqueValueFromDB("SELECT `player_color` FROM `player` WHERE `player_id` = '{$loot2_play}'");

                            game::$instance->notifyAllPlayers(
                                'message',
                                clienttranslate('${player_name} and ${opponent} share ${icon}'),
                                array(
                                    'opponent' =>    [
                                        'log' => '<b style="color: #${color};">${opponent_name}</b>',
                                        'args' => ['opponent_name' => $play_name, 'color' => $play_color]
                                    ],

                                    'player_name' => $winner_name,
                                    'icon' => $iconloot,

                                )
                            );
                        }
                    }

                    if ($loot_nb_in_turn == 2) // si y en 2 durant le même tour
                    {
                        game::$instance->setGameStateValue("loot_1_id_win", $winner);
                        game::$instance->setGameStateValue("loot_2_id_win", $winner);
                        game::$instance->DbQuery("UPDATE `player` set `player_bonus_loot` = `player_bonus_loot` +40 WHERE `player_id` = '{$winner}'");
                        game::$instance->DbQuery("UPDATE `player` set `player_bonus_loot` = `player_bonus_loot` +20 WHERE `player_id` = '{$loot1_play}'");
                        game::$instance->DbQuery("UPDATE `player` set `player_bonus_loot` = `player_bonus_loot` +20 WHERE `player_id` = '{$loot2_play}'");

                        $winner_name = self::getUniqueValueFromDB("SELECT `player_name` FROM `player` WHERE `player_id` = '{$winner}'");
                        $play_name1 = self::getUniqueValueFromDB("SELECT `player_name` FROM `player` WHERE `player_id` = '{$loot1_play}'");
                        $play_color1 = self::getUniqueValueFromDB("SELECT `player_color` FROM `player` WHERE `player_id` = '{$loot1_play}'");
                        $play_name2 = self::getUniqueValueFromDB("SELECT `player_name` FROM `player` WHERE `player_id` = '{$loot2_play}'");
                        $play_color2 = self::getUniqueValueFromDB("SELECT `player_color` FROM `player` WHERE `player_id` = '{$loot2_play}'");

                        game::$instance->notifyAllPlayers(
                            'message',
                            clienttranslate('${player_name} and ${opponent} share ${icon}'),
                            array(
                                'opponent' =>    [
                                    'log' => '<b style="color: #${color};">${opponent_name}</b>',
                                    'args' => ['opponent_name' => $play_name1, 'color' => $play_color1]
                                ],

                                'player_name' => $winner_name,
                                'icon' => $iconloot,

                            )
                        );

                        game::$instance->notifyAllPlayers(
                            'message',
                            clienttranslate('${player_name} and ${opponent} share ${icon}'),
                            array(
                                'opponent' =>    [
                                    'log' => '<b style="color: #${color};">${opponent_name}</b>',
                                    'args' => ['opponent_name' => $play_name2, 'color' => $play_color2]
                                ],

                                'player_name' => $winner_name,
                                'icon' => $iconloot,

                            )
                        );
                    }
                }
            }
        }

        if ($white_whale == 1) {

            $count = count($bests_nb);
            if ($count == 0) {
                $winner = $player_white_whale;
            } else {
                if ($count == 1) {
                    $winner = $bests_nb[0];
                    game::$instance->DbQuery("UPDATE `player` set `player_tricks` = `player_tricks` +1 WHERE `player_id` = '{$winner}' ");

                    //LOOT
                    if ($loot_nb_in_turn != 0) {
                        if ($loot_nb_in_turn == 1) {
                            if ($loot2_play == 0) {
                                game::$instance->setGameStateValue("loot_1_id_win", $winner);
                                game::$instance->DbQuery("UPDATE `player` set `player_bonus_loot` = `player_bonus_loot` +20 WHERE `player_id` = '{$winner}'");
                                game::$instance->DbQuery("UPDATE `player` set `player_bonus_loot` = `player_bonus_loot` +20 WHERE `player_id` = '{$loot1_play}'");

                                $winner_name = self::getUniqueValueFromDB("SELECT `player_name` FROM `player` WHERE `player_id` = '{$winner}'");
                                $play_name = self::getUniqueValueFromDB("SELECT `player_name` FROM `player` WHERE `player_id` = '{$loot1_play}'");
                                $play_color = self::getUniqueValueFromDB("SELECT `player_color` FROM `player` WHERE `player_id` = '{$loot1_play}'");

                                game::$instance->notifyAllPlayers(
                                    'message',
                                    clienttranslate('${player_name} and ${opponent} share ${icon}'),
                                    array(
                                        'opponent' =>    [
                                            'log' => '<b style="color: #${color};">${opponent_name}</b>',
                                            'args' => ['opponent_name' => $play_name, 'color' => $play_color]
                                        ],

                                        'player_name' => $winner_name,
                                        'icon' => $iconloot,

                                    )
                                );
                            } else {
                                game::$instance->setGameStateValue("loot_2_id_win", $winner);
                                game::$instance->DbQuery("UPDATE `player` set `player_bonus_loot` = `player_bonus_loot` +20 WHERE `player_id` = '{$winner}'");
                                game::$instance->DbQuery("UPDATE `player` set `player_bonus_loot` = `player_bonus_loot` +20 WHERE `player_id` = '{$loot2_play}'");

                                $winner_name = self::getUniqueValueFromDB("SELECT `player_name` FROM `player` WHERE `player_id` = '{$winner}'");
                                $play_name = self::getUniqueValueFromDB("SELECT `player_name` FROM `player` WHERE `player_id` = '{$loot2_play}'");
                                $play_color = self::getUniqueValueFromDB("SELECT `player_color` FROM `player` WHERE `player_id` = '{$loot2_play}'");

                                game::$instance->notifyAllPlayers(
                                    'message',
                                    clienttranslate('${player_name} and ${opponent} share ${icon}'),
                                    array(
                                        'opponent' =>    [
                                            'log' => '<b style="color: #${color};">${opponent_name}</b>',
                                            'args' => ['opponent_name' => $play_name, 'color' => $play_color]
                                        ],

                                        'player_name' => $winner_name,
                                        'icon' => $iconloot,

                                    )
                                );
                            }
                        }

                        if ($loot_nb_in_turn == 2) {
                            game::$instance->setGameStateValue("loot_1_id_win", $winner);
                            game::$instance->setGameStateValue("loot_2_id_win", $winner);
                            game::$instance->DbQuery("UPDATE `player` set `player_bonus_loot` = `player_bonus_loot` +40 WHERE `player_id` = '{$winner}'");
                            game::$instance->DbQuery("UPDATE `player` set `player_bonus_loot` = `player_bonus_loot` +20 WHERE `player_id` = '{$loot1_play}'");
                            game::$instance->DbQuery("UPDATE `player` set `player_bonus_loot` = `player_bonus_loot` +20 WHERE `player_id` = '{$loot2_play}'");

                            $winner_name = self::getUniqueValueFromDB("SELECT `player_name` FROM `player` WHERE `player_id` = '{$winner}'");
                            $play_name1 = self::getUniqueValueFromDB("SELECT `player_name` FROM `player` WHERE `player_id` = '{$loot1_play}'");
                            $play_color1 = self::getUniqueValueFromDB("SELECT `player_color` FROM `player` WHERE `player_id` = '{$loot1_play}'");
                            $play_name2 = self::getUniqueValueFromDB("SELECT `player_name` FROM `player` WHERE `player_id` = '{$loot2_play}'");
                            $play_color2 = self::getUniqueValueFromDB("SELECT `player_color` FROM `player` WHERE `player_id` = '{$loot2_play}'");

                            game::$instance->notifyAllPlayers(
                                'message',
                                clienttranslate('${player_name} and ${opponent} share ${icon}'),
                                array(
                                    'opponent' =>    [
                                        'log' => '<b style="color: #${color};">${opponent_name}</b>',
                                        'args' => ['opponent_name' => $play_name1, 'color' => $play_color1]
                                    ],

                                    'player_name' => $winner_name,
                                    'icon' => $iconloot,

                                )
                            );

                            game::$instance->notifyAllPlayers(
                                'message',
                                clienttranslate('${player_name} and ${opponent} share ${icon}'),
                                array(
                                    'opponent' =>    [
                                        'log' => '<b style="color: #${color};">${opponent_name}</b>',
                                        'args' => ['opponent_name' => $play_name2, 'color' => $play_color2]
                                    ],

                                    'player_name' => $winner_name,
                                    'icon' => $iconloot,

                                )
                            );
                        }
                    }
                } else {
                    foreach ($ordre_players as $player) {
                        if (in_array($player, $bests_nb)) {
                            $winner = $player;
                            break;
                        }
                    }
                    game::$instance->DbQuery("UPDATE `player` set `player_tricks` = `player_tricks` +1 WHERE `player_id` = '{$winner}' ");

                    //LOOT
                    if ($loot_nb_in_turn != 0) {
                        if ($loot_nb_in_turn == 1) {
                            if ($loot2_play == 0) {
                                game::$instance->setGameStateValue("loot_1_id_win", $winner);
                                game::$instance->DbQuery("UPDATE `player` set `player_bonus_loot` = `player_bonus_loot` +20 WHERE `player_id` = '{$winner}'");
                                game::$instance->DbQuery("UPDATE `player` set `player_bonus_loot` = `player_bonus_loot` +20 WHERE `player_id` = '{$loot1_play}'");

                                $winner_name = self::getUniqueValueFromDB("SELECT `player_name` FROM `player` WHERE `player_id` = '{$winner}'");
                                $play_name = self::getUniqueValueFromDB("SELECT `player_name` FROM `player` WHERE `player_id` = '{$loot1_play}'");
                                $play_color = self::getUniqueValueFromDB("SELECT `player_color` FROM `player` WHERE `player_id` = '{$loot1_play}'");

                                game::$instance->notifyAllPlayers(
                                    'message',
                                    clienttranslate('${player_name} and ${opponent} share ${icon}'),
                                    array(
                                        'opponent' =>    [
                                            'log' => '<b style="color: #${color};">${opponent_name}</b>',
                                            'args' => ['opponent_name' => $play_name, 'color' => $play_color]
                                        ],

                                        'player_name' => $winner_name,
                                        'icon' => $iconloot,

                                    )
                                );
                            } else {
                                game::$instance->setGameStateValue("loot_2_id_win", $winner);
                                game::$instance->DbQuery("UPDATE `player` set `player_bonus_loot` = `player_bonus_loot` +20 WHERE `player_id` = '{$winner}'");
                                game::$instance->DbQuery("UPDATE `player` set `player_bonus_loot` = `player_bonus_loot` +20 WHERE `player_id` = '{$loot2_play}'");

                                $winner_name = self::getUniqueValueFromDB("SELECT `player_name` FROM `player` WHERE `player_id` = '{$winner}'");
                                $play_name = self::getUniqueValueFromDB("SELECT `player_name` FROM `player` WHERE `player_id` = '{$loot2_play}'");
                                $play_color = self::getUniqueValueFromDB("SELECT `player_color` FROM `player` WHERE `player_id` = '{$loot2_play}'");

                                game::$instance->notifyAllPlayers(
                                    'message',
                                    clienttranslate('${player_name} and ${opponent} share ${icon}'),
                                    array(
                                        'opponent' =>    [
                                            'log' => '<b style="color: #${color};">${opponent_name}</b>',
                                            'args' => ['opponent_name' => $play_name, 'color' => $play_color]
                                        ],

                                        'player_name' => $winner_name,
                                        'icon' => $iconloot,

                                    )
                                );
                            }
                        }

                        if ($loot_nb_in_turn == 2) {
                            game::$instance->setGameStateValue("loot_1_id_win", $winner);
                            game::$instance->setGameStateValue("loot_2_id_win", $winner);
                            game::$instance->DbQuery("UPDATE `player` set `player_bonus_loot` = `player_bonus_loot` +40 WHERE `player_id` = '{$winner}'");
                            game::$instance->DbQuery("UPDATE `player` set `player_bonus_loot` = `player_bonus_loot` +20 WHERE `player_id` = '{$loot1_play}'");
                            game::$instance->DbQuery("UPDATE `player` set `player_bonus_loot` = `player_bonus_loot` +20 WHERE `player_id` = '{$loot2_play}'");

                            $winner_name = self::getUniqueValueFromDB("SELECT `player_name` FROM `player` WHERE `player_id` = '{$winner}'");
                            $play_name1 = self::getUniqueValueFromDB("SELECT `player_name` FROM `player` WHERE `player_id` = '{$loot1_play}'");
                            $play_color1 = self::getUniqueValueFromDB("SELECT `player_color` FROM `player` WHERE `player_id` = '{$loot1_play}'");
                            $play_name2 = self::getUniqueValueFromDB("SELECT `player_name` FROM `player` WHERE `player_id` = '{$loot2_play}'");
                            $play_color2 = self::getUniqueValueFromDB("SELECT `player_color` FROM `player` WHERE `player_id` = '{$loot2_play}'");

                            game::$instance->notifyAllPlayers(
                                'message',
                                clienttranslate('${player_name} and ${opponent} share ${icon}'),
                                array(
                                    'opponent' =>    [
                                        'log' => '<b style="color: #${color};">${opponent_name}</b>',
                                        'args' => ['opponent_name' => $play_name1, 'color' => $play_color1]
                                    ],

                                    'player_name' => $winner_name,
                                    'icon' => $iconloot,

                                )
                            );

                            game::$instance->notifyAllPlayers(
                                'message',
                                clienttranslate('${player_name} and ${opponent} share ${icon}'),
                                array(
                                    'opponent' =>    [
                                        'log' => '<b style="color: #${color};">${opponent_name}</b>',
                                        'args' => ['opponent_name' => $play_name2, 'color' => $play_color2]
                                    ],

                                    'player_name' => $winner_name,
                                    'icon' => $iconloot,

                                )
                            );
                        }
                    }
                }
            }
        }

        

        return $winner;
    }

    function scoreRound()
    {
        $players = self::getObjectListFromDB("SELECT `player_id` FROM `player`", true);
        $round = $this->getGameStateValue("round_nb");
        $cards = $this->getGameStateValue("round_max_bid");

        foreach ($players as $player) {


            $bid = self::getUniqueValueFromDB("SELECT `player_bid` FROM `player` WHERE `player_id` = '{$player}'");
            $tricks = self::getUniqueValueFromDB("SELECT `player_tricks` FROM `player` WHERE `player_id` = '{$player}'");

            // BONUS

            $bonus_vp = 0;
            $bonus_trick = 0;
            $bonus_rascal = 0;
            $tricks_vp = 0;

            if ($tricks == $bid) {
                $bonus_trick = self::getUniqueValueFromDB("SELECT `player_bonus_trick` FROM `player` WHERE `player_id` = '{$player}'");
                $bonus_rascal = self::getUniqueValueFromDB("SELECT `player_bonus_rascal` FROM `player` WHERE `player_id` = '{$player}'");
                $bonus_vp = $bonus_trick + $bonus_rascal;
            }

            if ($tricks != $bid) {

                $bonus_rascal = self::getUniqueValueFromDB("SELECT `player_bonus_rascal` FROM `player` WHERE `player_id` = '{$player}'");
                $bonus_vp = $bonus_trick - $bonus_rascal;
            }

            //VP TRICKS

            if ($bid == 0) {
                if ($tricks == 0) {
                    $tricks_vp = $cards * 10;
                } else {
                    $tricks_vp = $cards * (-10);
                }
            }

            if ($bid >= 1) {
                if ($tricks == $bid) {
                    $tricks_vp = $tricks * 20;
                } else {
                    $diff = $tricks - $bid;
                    if ($diff > 0) {
                        $tricks_vp = $diff * (-10);
                    }
                    if ($diff < 0) {
                        $tricks_vp = $diff * 10;
                    }
                }
            }


            $total_round = $tricks_vp + $bonus_vp;


            $rappel_bonus_trick = self::getUniqueValueFromDB("SELECT `player_bonus_trick` FROM `player` WHERE `player_id` = '{$player}'");
            $rappel_bonus_rascal = self::getUniqueValueFromDB("SELECT `player_bonus_rascal` FROM `player` WHERE `player_id` = '{$player}'");
            $rappel_bonus_loot = self::getUniqueValueFromDB("SELECT `player_bonus_loot` FROM `player` WHERE `player_id` = '{$player}'");

            // INSERT BD SCORING

            self::DbQuery("INSERT INTO `scoring` (`round`, `cards`, `player_id`, `bid`, `tricks`, `tricks_vp`, `bonus_vp`, `total_round`, `bonus_trick`, `bonus_rascal`, `bonus_loot`) VALUES ($round, $cards, $player, $bid, $tricks, $tricks_vp, $bonus_vp, $total_round, $rappel_bonus_trick, $rappel_bonus_rascal, $rappel_bonus_loot)");
        }

        // BONUS LOOT CARD

        $play1 = game::$instance->getGameStateValue("loot_1_id_play");
        $win1 = game::$instance->getGameStateValue("loot_1_id_win");
        $play2 = game::$instance->getGameStateValue("loot_2_id_play");
        $win2 = game::$instance->getGameStateValue("loot_2_id_win");

        $round = $this->getGameStateValue("round_nb");

        if (($play1 != 0) && ($win1 != 0)) {
            $bid1 = self::getUniqueValueFromDB("SELECT `player_bid` FROM `player` WHERE `player_id` = '{$play1}'");
            $tricks1 = self::getUniqueValueFromDB("SELECT `player_tricks` FROM `player` WHERE `player_id` = '{$play1}'");
            $bid2 = self::getUniqueValueFromDB("SELECT `player_bid` FROM `player` WHERE `player_id` = '{$win1}'");
            $tricks2 = self::getUniqueValueFromDB("SELECT `player_tricks` FROM `player` WHERE `player_id` = '{$win1}'");

            if (($bid1 == $tricks1) && ($bid2 == $tricks2)) {
                game::$instance->DbQuery("UPDATE `scoring` set `bonus_vp` = `bonus_vp` + 20 WHERE `player_id` = '{$play1}' AND round = '{$round}'");
                game::$instance->DbQuery("UPDATE `scoring` set `bonus_vp` = `bonus_vp` + 20 WHERE `player_id` = '{$win1}' AND round = '{$round}'");
                game::$instance->DbQuery("UPDATE `scoring` set `total_round` = `total_round` + 20 WHERE `player_id` = '{$play1}' AND round = '{$round}'");
                game::$instance->DbQuery("UPDATE `scoring` set `total_round` = `total_round` + 20 WHERE `player_id` = '{$win1}' AND round = '{$round}'");
            }
        }

        if (($play2 != 0) && ($win2 != 0)) {
            $bid1 = self::getUniqueValueFromDB("SELECT `player_bid` FROM `player` WHERE `player_id` = '{$play2}'");
            $tricks1 = self::getUniqueValueFromDB("SELECT `player_tricks` FROM `player` WHERE `player_id` = '{$play2}'");
            $bid2 = self::getUniqueValueFromDB("SELECT `player_bid` FROM `player` WHERE `player_id` = '{$win2}'");
            $tricks2 = self::getUniqueValueFromDB("SELECT `player_tricks` FROM `player` WHERE `player_id` = '{$win2}'");

            if (($bid1 == $tricks1) && ($bid2 == $tricks2)) {
                game::$instance->DbQuery("UPDATE `scoring` set `bonus_vp` = `bonus_vp` + 20 WHERE `player_id` = '{$play2}' AND round = '{$round}'");
                game::$instance->DbQuery("UPDATE `scoring` set `bonus_vp` = `bonus_vp` + 20 WHERE `player_id` = '{$win2}' AND round = '{$round}'");
                game::$instance->DbQuery("UPDATE `scoring` set `total_round` = `total_round` + 20 WHERE `player_id` = '{$play2}' AND round = '{$round}'");
                game::$instance->DbQuery("UPDATE `scoring` set `total_round` = `total_round` + 20 WHERE `player_id` = '{$win2}' AND round = '{$round}'");
            }
        }


        foreach ($players as $player) {
            $score_round = self::getUniqueValueFromDB("SELECT `total_round` FROM `scoring` WHERE `player_id` = '{$player}' AND round = '{$round}'");
            game::$instance->DbQuery("UPDATE `player` set `player_score` = `player_score` + $score_round WHERE `player_id` = '{$player}'");
            $new_score = self::getUniqueValueFromDB("SELECT `player_score` FROM `player` WHERE `player_id` = '{$player}'");

            game::$instance->notifyAllPlayers(
                'score',
                '',
                array(
                    'playerid' => $player,
                    'score' => $new_score,

                )
            );

            // STATS
            game::$instance->incStat($score_round, 'total_round_' . $round, $player);
        }


        // SCORING ROUND DIALOG

        $scoringdialog_playernames = [''];

        $scoringdialog_cards = [];
        $scoringdialog_cards[] = ["str" => clienttranslate("Cards Played"), "args" => []];

        $scoringdialog_bid = [];
        $scoringdialog_bid[] = ["str" => clienttranslate("Bid"), "args" => []];

        $scoringdialog_trick = [];
        $scoringdialog_trick[] = ["str" => clienttranslate("Tricks Won"), "args" => []];

        $scoringdialog_trick_vp = [];
        $scoringdialog_trick_vp[] = ["str" => clienttranslate("Tricks Score"), "args" => []];

        $scoringdialog_bonus = [];
        $scoringdialog_bonus[] = ["str" => clienttranslate("Bonus Validated"), "args" => []];

        $scoringdialog_total = [];
        $scoringdialog_total[] = ["str" => clienttranslate("Round Total"), "args" => []];

        $scoringdialog_detail = [];
        $scoringdialog_detail[] = ["str" => clienttranslate("Bonus Details:"), "args" => []];

        $scoringdialog_bonustrick = [];
        $scoringdialog_bonustrick[] = ["str" => clienttranslate("Tricks Bonus"), "args" => []];

        $scoringdialog_bonusrascal = [];
        $scoringdialog_bonusrascal[] = ["str" => clienttranslate("Rascal Bonus"), "args" => []];

        $scoringdialog_bonusloot = [];
        $scoringdialog_bonusloot[] = ["str" => clienttranslate("Loot Card Bonus"), "args" => []];
                
               
        

        $player_info = $this->loadPlayersBasicInfos();
        foreach ($player_info as $player) {

            $cards = self::getUniqueValueFromDB("SELECT `cards` FROM `scoring` WHERE `player_id` = '{$player["player_id"]}' AND round = '{$round}'");
            array_push($scoringdialog_cards, $cards);
            $bid = self::getUniqueValueFromDB("SELECT `bid` FROM `scoring` WHERE `player_id` = '{$player["player_id"]}' AND round = '{$round}'");
            array_push($scoringdialog_bid, $bid);
            $trick = self::getUniqueValueFromDB("SELECT `tricks` FROM `scoring` WHERE `player_id` = '{$player["player_id"]}' AND round = '{$round}'");
            array_push($scoringdialog_trick, $trick);
            $trick_vp = self::getUniqueValueFromDB("SELECT `tricks_vp` FROM `scoring` WHERE `player_id` = '{$player["player_id"]}' AND round = '{$round}'");
            array_push($scoringdialog_trick_vp, $trick_vp);
            $bonus = self::getUniqueValueFromDB("SELECT `bonus_vp` FROM `scoring` WHERE `player_id` = '{$player["player_id"]}' AND round = '{$round}'");
            array_push($scoringdialog_bonus, $bonus);
            $total = self::getUniqueValueFromDB("SELECT `total_round` FROM `scoring` WHERE `player_id` = '{$player["player_id"]}' AND round = '{$round}'");
            array_push($scoringdialog_total, $total);
            $bonustrick = self::getUniqueValueFromDB("SELECT `bonus_trick` FROM `scoring` WHERE `player_id` = '{$player["player_id"]}' AND round = '{$round}'");
            array_push($scoringdialog_bonustrick, $bonustrick);
            $bonusrascal = self::getUniqueValueFromDB("SELECT `bonus_rascal` FROM `scoring` WHERE `player_id` = '{$player["player_id"]}' AND round = '{$round}'");
            if ($bonusrascal != 0) {
                $bonusrascal = '+/- ' . $bonusrascal;
            }
            array_push($scoringdialog_bonusrascal, $bonusrascal);
            $bonusloot = self::getUniqueValueFromDB("SELECT `bonus_loot` FROM `scoring` WHERE `player_id` = '{$player["player_id"]}' AND round = '{$round}'");
            array_push($scoringdialog_bonusloot, $bonusloot);


            array_push($scoringdialog_playernames, [
                'str' => '${player_name}',
                'args' => ['player_name' => $player["player_name"]],
                'type' => 'header'
            ]);
        }

        $table = [
            $scoringdialog_playernames,
            $scoringdialog_bid,
            $scoringdialog_trick,
            $scoringdialog_trick_vp,
            $scoringdialog_detail,
            $scoringdialog_bonustrick,
            $scoringdialog_bonusrascal,
            $scoringdialog_bonusloot,
            $scoringdialog_bonus,
            $scoringdialog_total,
        ];


        $this->bga->notify->all("tableWindow", '', array(
            "id" => 'finalScoring',
            "title" => clienttranslate("Round") . ' ' . $round,
            "table" => $table,
            "closing" => clienttranslate("Close")
        ));


        $this->bga->notify->all('simplePause', '', ['time' => 3000]);
    }


    /// LOGS

    function getLogsType($card_id)
    {
        $type = 0;
        $card_type = self::getUniqueValueFromDB("SELECT `card_type` FROM `card` WHERE `card_id`='{$card_id}'");
        $card_type_arg = intval(self::getUniqueValueFromDB("SELECT `card_type_arg` FROM `card` WHERE `card_id`='{$card_id}'"));

        // Extension : 7 et 8 additionnels -> icônes dédiées (7e ligne de SK_log.png)
        $exp_colors = ['green' => 0, 'purple' => 1, 'yellow' => 2, 'black' => 3];
        if (isset($exp_colors[$card_type]) && ($card_type_arg == 107 || $card_type_arg == 108)) {
            $x = ($exp_colors[$card_type] + ($card_type_arg == 108 ? 4 : 0)) * -100;
            return "<div class='icon_log' title='' style='background-position-x: {$x}%; background-position-y: -600%;'></div>";
        }

        // Extension : 0/14 -> icône 0 ou 14 sans bonus (6e ligne de SK_log.png)
        //             pas encore annoncé (ex. log privé de Mary) -> icône 0/14 (7e ligne, colonnes 9 à 12)
        if (isset($exp_colors[$card_type]) && $card_type_arg == 100) {
            $choice = intval(self::getUniqueValueFromDB("SELECT `card_choice` FROM `card` WHERE `card_id`='{$card_id}'"));
            if ($choice == 0) {
                $x = ($exp_colors[$card_type] + 8) * -100;
                return "<div class='icon_log' title='' style='background-position-x: {$x}%; background-position-y: -600%;'></div>";
            }
            $x = ($exp_colors[$card_type] + ($choice == 2 ? 4 : 0)) * -100;
            return "<div class='icon_log' title='' style='background-position-x: {$x}%; background-position-y: -500%;'></div>";
        }

        // Extension : Wild 15 -> 15 de la couleur choisie (6e ligne, colonnes 9 à 11) ; noir demandé -> Wild neutre (colonne 12)
        if ($card_type == 'wild') {
            $choice = intval(self::getUniqueValueFromDB("SELECT `card_choice` FROM `card` WHERE `card_id`='{$card_id}'"));
            $x = ($choice >= 1 && $choice <= 3) ? (7 + $choice) * -100 : -1100;
            return "<div class='icon_log' title='' style='background-position-x: {$x}%; background-position-y: -500%;'></div>";
        }

        if ($card_type == 'green') {
            $type = 100;
            $type = $type + $card_type_arg;
        } elseif ($card_type == 'purple') {
            $type = 200;
            $type = $type + $card_type_arg;
        } elseif ($card_type == 'yellow') {
            $type = 300;
            $type = $type + $card_type_arg;
        } elseif ($card_type == 'black') {
            $type = 400;
            $type = $type + $card_type_arg;
        } else {
            $type = 500;
        }

        ///////////////////////////

        if (($type > 100) && ($type < 200)) {
            $dizaine_et_unite = $type % 100;
            $variable = ($dizaine_et_unite - 1) * -100;

            return "<div class='icon_log' title='' style='background-position-x: {$variable}%; background-position-y: 0%;'></div>";
        } elseif (($type > 200) && ($type < 300)) {
            $dizaine_et_unite = $type % 100;
            $variable = ($dizaine_et_unite - 1) * -100;

            return "<div class='icon_log' title='' style='background-position-x: {$variable}%; background-position-y: -100%;'></div>";
        } elseif (($type > 300) && ($type < 400)) {
            $dizaine_et_unite = $type % 100;
            $variable = ($dizaine_et_unite - 1) * -100;

            return "<div class='icon_log' title='' style='background-position-x: {$variable}%; background-position-y: -200%;'></div>";
        } elseif (($type > 400) && ($type < 500)) {
            $dizaine_et_unite = $type % 100;
            $variable = ($dizaine_et_unite - 1) * -100;

            return "<div class='icon_log' title='' style='background-position-x: {$variable}%; background-position-y: -300%;'></div>";
        } else {
            if ($card_type == 'pirate') {
                return "<div class='icon_log' title='' style='background-position-x: 0%; background-position-y: -400%;'></div>";
            }

            if ($card_type == 'mermaid') {
                return "<div class='icon_log' title='' style='background-position-x: -200%; background-position-y: -400%;'></div>";
            }

            if ($card_type == 'escape') {
                return "<div class='icon_log' title='' style='background-position-x: -100%; background-position-y: -400%;'></div>";
            }

            if ($card_type == 'skull_king') {
                return "<div class='icon_log' title='' style='background-position-x: -300%; background-position-y: -400%;'></div>";
            }

            if ($card_type == 'tigress') {
                if (game::$instance->getGameStateValue("tigress_role") == 1) {
                    return "<div class='icon_log' title='' style='background-position-x: 0%; background-position-y: -400%;'></div>";
                }
                if (game::$instance->getGameStateValue("tigress_role") == 2) {
                    return "<div class='icon_log' title='' style='background-position-x: -100%; background-position-y: -400%;'></div>";
                }
            }

            if ($card_type == 'kraken') {
                return "<div class='icon_log' title='' style='background-position-x: -400%; background-position-y: -400%;'></div>";
            }

            if ($card_type == 'white_whale') {
                return "<div class='icon_log' title='' style='background-position-x: -500%; background-position-y: -400%;'></div>";
            }

            if ($card_type == 'loot') {
                return "<div class='icon_log' title='' style='background-position-x: -600%; background-position-y: -400%;'></div>";
            }

            // Extension : cartes additionnelles (5e ligne, colonnes 8 à 12)
            $extra_cards = ['first_mate' => 7, 'walk_plank' => 8, 'stingray' => 9, 'last_volley' => 10, 'davy_jones' => 11];
            if (isset($extra_cards[$card_type])) {
                $x = $extra_cards[$card_type] * -100;
                return "<div class='icon_log' title='' style='background-position-x: {$x}%; background-position-y: -400%;'></div>";
            }
        }

        return ''; // carte sans icône (ex : Wild avant l'étape 5) : évite de casser le message du journal
    }

    function getLogsSpecial($type)
    {
        if ($type ==  'kraken') {
            return "<div class='icon_log' title='' style='background-position-x: -400%; background-position-y: -400%;'></div>";
        }

        if ($type == 'white_whale') {
            return "<div class='icon_log' title='' style='background-position-x: -500%; background-position-y: -400%;'></div>";
        }

        if ($type == 'stingray') {
            return "<div class='icon_log' title='' style='background-position-x: -900%; background-position-y: -400%;'></div>";
        }

        if ($type == 'davy_jones') {
            return "<div class='icon_log' title='' style='background-position-x: -1100%; background-position-y: -400%;'></div>";
        }
    }

    function logBonus($bonus)
    {
        $count = count($bonus);

        if ($count >= 2) {
            $player_id = $bonus[0];
            $player_name = self::getUniqueValueFromDB("SELECT `player_name` FROM `player` WHERE `player_id` = '{$player_id}'");

            array_shift($bonus);
            foreach ($bonus as $info) {
                if ($info == 1) {
                    $log = "<div class='icon_log' title='' style='background-position-x: -1300%; background-position-y: 0%;'></div>";
                    game::$instance->notifyAllPlayers(
                        'message',
                        clienttranslate('${player_name} wins the ${log} <b>(+10 Bonus)</b>'),
                        array(
                            'player_name' => $player_name,
                            'log' => $log,

                        )
                    );
                }

                if ($info == 2) {
                    $log = "<div class='icon_log' title='' style='background-position-x: -1300%; background-position-y: -100%;'></div>";
                    game::$instance->notifyAllPlayers(
                        'message',
                        clienttranslate('${player_name} wins the ${log} <b>(+10 Bonus)</b>'),
                        array(
                            'player_name' => $player_name,
                            'log' => $log,

                        )
                    );
                }

                if ($info == 3) {
                    $log = "<div class='icon_log' title='' style='background-position-x: -1300%; background-position-y: -200%;'></div>";
                    game::$instance->notifyAllPlayers(
                        'message',
                        clienttranslate('${player_name} wins the ${log} <b>(+10 Bonus)</b>'),
                        array(
                            'player_name' => $player_name,
                            'log' => $log,

                        )
                    );
                }

                if ($info == 4) {
                    $log = "<div class='icon_log' title='' style='background-position-x: -1300%; background-position-y: -300%;'></div>";
                    game::$instance->notifyAllPlayers(
                        'message',
                        clienttranslate('${player_name} wins the ${log} <b>(+20 Bonus)</b>'),
                        array(
                            'player_name' => $player_name,
                            'log' => $log,

                        )
                    );
                }

                if ($info == 5) {
                    $log = "<div class='icon_log' title='' style='background-position-x: 0%; background-position-y: -400%;'></div>";  //pirate
                    $log1 = "<div class='icon_log' title='' style='background-position-x: -200%; background-position-y: -400%;'></div>"; //sirene
                    game::$instance->notifyAllPlayers(
                        'message',
                        clienttranslate('${player_name} captures ${log1} with ${log} <b>(+20 Bonus)</b>'),
                        array(
                            'player_name' => $player_name,
                            'log1' => $log1,
                            'log' => $log,

                        )
                    );
                }

                if ($info == 6) {
                    $log = "<div class='icon_log' title='' style='background-position-x: 0%; background-position-y: -400%;'></div>";  //pirate
                    $log1 = "<div class='icon_log' title='' style='background-position-x: -300%; background-position-y: -400%;'></div>"; //skull
                    game::$instance->notifyAllPlayers(
                        'message',
                        clienttranslate('${player_name} captures ${log} with ${log1} <b>(+30 Bonus)</b>'),
                        array(
                            'player_name' => $player_name,
                            'log1' => $log1,
                            'log' => $log,

                        )
                    );
                }

                if ($info == 7) {
                    $log = "<div class='icon_log' title='' style='background-position-x: -200%; background-position-y: -400%;'></div>"; //sirene
                    $log1 = "<div class='icon_log' title='' style='background-position-x: -300%; background-position-y: -400%;'></div>"; //skull
                    game::$instance->notifyAllPlayers(
                        'message',
                        clienttranslate('${player_name} captures ${log1} with ${log} <b>(+40 Bonus)</b>'),
                        array(
                            'player_name' => $player_name,
                            'log1' => $log1,
                            'log' => $log,

                        )
                    );
                }

                if (($info == 8) || ($info == 9)) { // Extension : First Mate Con capturé
                    $log = ($info == 8)
                        ? "<div class='icon_log' title='' style='background-position-x: -300%; background-position-y: -400%;'></div>"   //skull
                        : "<div class='icon_log' title='' style='background-position-x: -200%; background-position-y: -400%;'></div>";  //sirene
                    $log1 = "<div class='icon_log' title='' style='background-position-x: -700%; background-position-y: -400%;'></div>"; //Con
                    game::$instance->notifyAllPlayers(
                        'message',
                        clienttranslate('${player_name} captures ${log1} with ${log} <b>(+30 Bonus)</b>'),
                        array(
                            'player_name' => $player_name,
                            'log1' => $log1,
                            'log' => $log,
                        )
                    );
                }

                if ($info >= 81 && $info <= 84) { // 8 additionnel
                    $x = ($info - 81 + 4) * -100;
                    $log = "<div class='icon_log' title='' style='background-position-x: {$x}%; background-position-y: -600%;'></div>";
                    game::$instance->notifyAllPlayers(
                        'message',
                        clienttranslate('${player_name} wins the ${log} <b>(+5 Bonus)</b>'),
                        array(
                            'player_name' => $player_name,
                            'log' => $log,
                        )
                    );
                }

                if ($info >= 91 && $info <= 94) { // 7 additionnel
                    $x = ($info - 91) * -100;
                    $log = "<div class='icon_log' title='' style='background-position-x: {$x}%; background-position-y: -600%;'></div>";
                    game::$instance->notifyAllPlayers(
                        'message',
                        clienttranslate('${player_name} wins the ${log} <b>(-5 Bonus)</b>'),
                        array(
                            'player_name' => $player_name,
                            'log' => $log,
                        )
                    );
                }
            }
        }
    }



    ///////////////////////////////////////////////////////////////////////////////// 
    //     _____  _                                    _   _                 
    //    |  __ \| |                                  | | (_)                
    //    | |__) | | __ _ _   _  ___ _ __    __ _  ___| |_ _  ___  _ __  ___ 
    //    |  ___/| |/ _` | | | |/ _ \ '__|  / _` |/ __| __| |/ _ \| '_ \/ __|
    //    | |    | | (_| | |_| |  __/ |    | (_| | (__| |_| | (_) | | | \__ \
    //    |_|    |_|\__,_|\__, |\___|_|     \__,_|\___|\__|_|\___/|_| |_|___/
    //                     __/ |                                             
    //                    |___/                                              
    /////////////////////////////////////////////////////////////////////////////////


    public function actSelect(string $arg1)
    {
        if ($this->gamestate->getCurrentMainState()->name === "playerTurnMulti") {
            $this->selectBid((int) $this->getCurrentPlayerId(), (int) explode('_', $arg1)[1]);
        } else {
            $this->checkArgs($arg1);
            $this->playPendingMove($arg1);
        }
    }

    public function actButton(string $arg1)
    {
        $this->checkArgs($arg1);
        $this->playPendingMove($arg1);
    }

    public function actConfirmBid(string $arg1)
    {
        if ($arg1 === 'no') {
            $playerId = (int) $this->getCurrentPlayerId();
            $this->DbQuery("UPDATE `player` SET `player_bid` = -1 WHERE `player_id` = {$playerId}");
            $this->gamestate->nextPrivateState($playerId, "backtochoosebid");
        } elseif ($arg1 === 'yes') {
            $this->confirmBid((int) $this->getCurrentPlayerId());
        }
    }

    public function actValidate_Multi_Bendt(string $arg1)
    {
        $this->playPendingMove($arg1);
    }

    private function playPendingMove(string $move): void
    {
        $pending = $this->getObjectFromDB("SELECT * FROM `pending` ORDER BY `id` DESC LIMIT 1");
        $this->callPending($pending, true, $move);
        $this->DbQuery("DELETE FROM `pending` WHERE `id` = " . $pending['id']);
        $this->gamestate->nextState('next');
    }

    private function selectBid(int $playerId, int $bid): void
    {
        $this->DbQuery("UPDATE `player` SET `player_bid` = {$bid} WHERE `player_id` = {$playerId}");
        $this->gamestate->nextPrivateState($playerId, $bid === -1 ? 'same' : 'confirmbid');
    }

    private function confirmBid(int $playerId): void
    {
        $this->DbQuery("UPDATE `player` SET `player_bid_validated` = 1 WHERE `player_id` = {$playerId}");
        $this->giveExtraTime($playerId);
        $this->gamestate->setPlayerNonMultiactive($playerId, 'next');
    }


    #[CheckAction(false)]
    public function actShowLastScore(int $arg1)
    {

        $currentplayer_id = $this->getCurrentPlayerId();
        if ($arg1 == 0) {
            $round = $this->getGameStateValue("round_nb");
        } else {
            $round = $arg1;
        }



        $scoringdialog_playernames = [''];

        $scoringdialog_cards = [];
        $scoringdialog_cards[] = ["str" => clienttranslate("Cards Played"), "args" => []];

        $scoringdialog_bid = [];
        $scoringdialog_bid[] = ["str" => clienttranslate("Bid"), "args" => []];

        $scoringdialog_trick = [];
        $scoringdialog_trick[] = ["str" => clienttranslate("Tricks Won"), "args" => []];

        $scoringdialog_trick_vp = [];
        $scoringdialog_trick_vp[] = ["str" => clienttranslate("Tricks Score"), "args" => []];

        $scoringdialog_bonus = [];
        $scoringdialog_bonus[] = ["str" => clienttranslate("Bonus Validated"), "args" => []];

        $scoringdialog_total = [];
        $scoringdialog_total[] = ["str" => clienttranslate("Round Total"), "args" => []];

        $scoringdialog_detail = [];
        $scoringdialog_detail[] = ["str" => clienttranslate("Bonus Details:"), "args" => []];

        $scoringdialog_bonustrick = [];
        $scoringdialog_bonustrick[] = ["str" => clienttranslate("Tricks Bonus"), "args" => []];

        $scoringdialog_bonusrascal = [];
        $scoringdialog_bonusrascal[] = ["str" => clienttranslate("Rascal Bonus"), "args" => []];

        $scoringdialog_bonusloot = [];
        $scoringdialog_bonusloot[] = ["str" => clienttranslate("Loot Card Bonus"), "args" => []];

        $player_info = $this->loadPlayersBasicInfos();

        $bid_not_validated = self::getObjectListFromDB("SELECT `player_id` `id` FROM `player` WHERE `player_bid_validated` = 0", true);

        if ($round < $this->getGameStateValue("round_nb")) {

            foreach ($player_info as $player) {

                $cards = self::getUniqueValueFromDB("SELECT `cards` FROM `scoring` WHERE `player_id` = '{$player["player_id"]}' AND round = '{$round}'");
                array_push($scoringdialog_cards, $cards);
                $bid = self::getUniqueValueFromDB("SELECT `bid` FROM `scoring` WHERE `player_id` = '{$player["player_id"]}' AND round = '{$round}'");
                array_push($scoringdialog_bid, $bid);
                $trick = self::getUniqueValueFromDB("SELECT `tricks` FROM `scoring` WHERE `player_id` = '{$player["player_id"]}' AND round = '{$round}'");
                array_push($scoringdialog_trick, $trick);
                $trick_vp = self::getUniqueValueFromDB("SELECT `tricks_vp` FROM `scoring` WHERE `player_id` = '{$player["player_id"]}' AND round = '{$round}'");
                array_push($scoringdialog_trick_vp, $trick_vp);
                $bonus = self::getUniqueValueFromDB("SELECT `bonus_vp` FROM `scoring` WHERE `player_id` = '{$player["player_id"]}' AND round = '{$round}'");
                array_push($scoringdialog_bonus, $bonus);
                $total = self::getUniqueValueFromDB("SELECT `total_round` FROM `scoring` WHERE `player_id` = '{$player["player_id"]}' AND round = '{$round}'");
                array_push($scoringdialog_total, $total);

                $bonustrick = self::getUniqueValueFromDB("SELECT `bonus_trick` FROM `scoring` WHERE `player_id` = '{$player["player_id"]}' AND round = '{$round}'");
                array_push($scoringdialog_bonustrick, $bonustrick);
                $bonusrascal = self::getUniqueValueFromDB("SELECT `bonus_rascal` FROM `scoring` WHERE `player_id` = '{$player["player_id"]}' AND round = '{$round}'");
                if ($bonusrascal != 0) {
                    $bonusrascal = '+/- ' . $bonusrascal;
                }
                array_push($scoringdialog_bonusrascal, $bonusrascal);
                $bonusloot = self::getUniqueValueFromDB("SELECT `bonus_loot` FROM `scoring` WHERE `player_id` = '{$player["player_id"]}' AND round = '{$round}'");
                array_push($scoringdialog_bonusloot, $bonusloot);

                array_push($scoringdialog_playernames, [
                    'str' => '${player_name}',
                    'args' => ['player_name' => $player["player_name"]],
                    'type' => 'header'
                ]);
            }
        }

        if ($round == $this->getGameStateValue("round_nb")) {



            foreach ($player_info as $player) {

                $cards = "-";
                array_push($scoringdialog_cards, $cards);

                if ($bid_not_validated != null) {
                    $bid = "-";
                } else {
                    $bid = self::getUniqueValueFromDB("SELECT `player_bid` FROM `player` WHERE `player_id` = '{$player["player_id"]}'");
                }
                array_push($scoringdialog_bid, $bid);

                if ($bid_not_validated != null) {
                    $trick = "-";
                } else {
                    $trick = self::getUniqueValueFromDB("SELECT `player_tricks` FROM `player` WHERE `player_id` = '{$player["player_id"]}'");
                }
                array_push($scoringdialog_trick, $trick);

                $trick_vp = "-";
                array_push($scoringdialog_trick_vp, $trick_vp);
                $bonus = "-";
                array_push($scoringdialog_bonus, $bonus);
                $total = "-";
                array_push($scoringdialog_total, $total);

                if ($bid_not_validated != null) {
                    $bonustrick = "-";
                } else {
                    $bonustrick = self::getUniqueValueFromDB("SELECT `player_bonus_trick` FROM `player` WHERE `player_id` = '{$player["player_id"]}'");
                }
                array_push($scoringdialog_bonustrick, $bonustrick);

                if ($bid_not_validated != null) {
                    $bonusrascal = "-";
                } else {
                    $bonusrascal = self::getUniqueValueFromDB("SELECT `player_bonus_rascal` FROM `player` WHERE `player_id` = '{$player["player_id"]}'");
                    if ($bonusrascal != 0) {
                        $bonusrascal = '+/- ' . $bonusrascal;
                    }
                }
                array_push($scoringdialog_bonusrascal, $bonusrascal);

                if ($bid_not_validated != null) {
                    $bonusloot = "-";
                } else {
                    $bonusloot = self::getUniqueValueFromDB("SELECT `player_bonus_loot` FROM `player` WHERE `player_id` = '{$player["player_id"]}'");
                }
                array_push($scoringdialog_bonusloot, $bonusloot);

                array_push($scoringdialog_playernames, [
                    'str' => '${player_name}',
                    'args' => ['player_name' => $player["player_name"]],
                    'type' => 'header'
                ]);
            }
        }





        $table = [
            $scoringdialog_playernames,
            $scoringdialog_bid,
            $scoringdialog_trick,
            $scoringdialog_trick_vp,
            $scoringdialog_detail,
            $scoringdialog_bonustrick,
            $scoringdialog_bonusrascal,
            $scoringdialog_bonusloot,
            $scoringdialog_bonus,
            $scoringdialog_total,
        ];

        $this->bga->notify->player((int)$currentplayer_id, "tableWindow", '', array(

            "id" => 'finalScoring',
            "title" => clienttranslate("Round") . ' ' . $round,
            "table" => $table,
            "closing" => clienttranslate("Close")
        ));

        $this->bga->notify->player((int)$currentplayer_id, "scoreButton", '', array(
            "round" => $this->getGameStateValue("round_nb"),
            "viewround" => $round,

        ));
    }



    ///////////////////////////////////////////////////////////////////////////////// 
    //     _____                             _        _                                                    _       
    //    / ____|                           | |      | |                                                  | |      
    //    | |  __  __ _ _ __ ___   ___   ___| |_ __ _| |_ ___    __ _ _ __ __ _ _   _ _ __ ___   ___ _ __ | |_ ___ 
    //    | | |_ |/ _` | '_ ` _ \ / _ \ / __| __/ _` | __/ _ \  / _` | '__/ _` | | | | '_ ` _ \ / _ \ '_ \| __/ __|
    //    | |__| | (_| | | | | | |  __/ \__ \ || (_| | ||  __/ | (_| | | | (_| | |_| | | | | | |  __/ | | | |_\__ \
    //     \_____|\__,_|_| |_| |_|\___| |___/\__\__,_|\__\___|  \__,_|_|  \__, |\__,_|_| |_| |_|\___|_| |_|\__|___/
    //                                                                    __/ |                                   
    //                                                                   |___/                                    
    ///////////////////////////////////////////////////////////////////////////////// 


    public function argBid($player)
    {
        $args = array();

        $args["selectable"][$player] = array();

        $round = $this->getGameStateValue("round_max_bid");

        for ($i = 0; $i <= $round; $i++) {
            $args["selectable"][$player][] = 'bid_' . $i;
        }



        return $args;
    }

    public function argConfirm($player)
    {
        $args = array();

        $args["selectable"][$player] = array();
        $args["selected"][$player] = array();
        $args["buttons"][$player] = array();

        $bet = self::getUniqueValueFromDB("SELECT `player_bid` FROM `player` WHERE `player_id`={$player}");

        $args["selected"][$player][] = 'bid_' . $bet;

        $args["buttons"][$player][] = 'yes';
        $args["buttons"][$player][] = 'no';

        return $args;
    }


    public function argPlayerTurn()
    {
        $pending =  self::getObjectFromDB("SELECT* FROM `pending` ORDER BY `id` DESC LIMIT 1");
        $arg = $this->callPending($pending, false);

        return $arg;
    }


    ///////////////////////////////////////////////////////////////////////////////// 
    //      _____                            _        _                    _   _                 
    //     / ____|                          | |      | |                  | | (_)                
    //    | |  __  __ _ _ __ ___   ___   ___| |_ __ _| |_ ___    __ _  ___| |_ _  ___  _ __  ___ 
    //    | | |_ |/ _` | '_ ` _ \ / _ \ / __| __/ _` | __/ _ \  / _` |/ __| __| |/ _ \| '_ \/ __|
    //    | |__| | (_| | | | | | |  __/ \__ \ || (_| | ||  __/ | (_| | (__| |_| | (_) | | | \__ \
    //     \_____|\__,_|_| |_| |_|\___| |___/\__\__,_|\__\___|  \__,_|\___|\__|_|\___/|_| |_|___/
    //                                                                                       
    /////////////////////////////////////////////////////////////////////////////////     


    public function callPending($pending, $execute, $arg1 = null, $arg2 = null)
    {

        $obj = $this;
        if ($pending['player_id'] != null) {
            $obj = new Pending($pending['player_id']);
        }

        $fname = "";
        if (!$execute) {
            $fname .= "arg";
        }
        $fname .= $pending['function'];

        $ret = null;
        if (method_exists($obj, $fname)) {
            $ret = $obj->$fname($pending['arg'], $pending['arg2'], $arg1, $arg2);
        }

        return $ret;
    }


    // Log « New Trick » ; reporté tant que First Mate Con a des pouvoirs à choisir (affiché après ses pouvoirs)
    public function notifyNewTrick()
    {
        if ($this->isExpansion() && ($this->getGameStateValue("con_powers") != 0)) {
            return;
        }
        $this->notifyAllPlayers('message', clienttranslate('${message}'), [
            'message' => [
                'log' => '<div class="notif_newTurn">${turn}</div>',
                'args' => [
                    'turn' => clienttranslate('New Trick'),
                    'i18n' => ['turn']
                ],
                'type' => 'newRound'
            ]
        ]);
    }


    public function stPending()
    {
        if (game::$instance->getGameStateValue("end_of_round") != 1) {
            $pending =  self::getObjectFromDB("SELECT * FROM `pending` ORDER BY `id` DESC LIMIT 1");
            if ($pending == null) {
                $this->gamestate->nextState('end');
            } else {
                // Extension : First Mate Con -> avant le pli suivant, son joueur choisit un pouvoir capturé
                if ($this->isExpansion() && ($this->getGameStateValue("con_powers") != 0) && ($pending['function'] == 'PlayCard')) {
                    $con_player = $this->getGameStateValue("con_player");
                    $zombie = self::getUniqueValueFromDB("SELECT `player_zombie` FROM `player` WHERE `player_id` = '{$con_player}'");
                    if ($zombie == 1) {
                        $this->setGameStateValue("con_powers", 0);     // joueur zombie : pas de pouvoir
                        $this->notifyNewTrick();
                    } else {
                        $this->addPending($con_player, "ConPowers");
                        $pending = self::getObjectFromDB("SELECT * FROM `pending` ORDER BY `id` DESC LIMIT 1");
                    }
                }

                $args = $this->callPending($pending, false);

                ////////////// attention changement car si on donne la main a un autre joueur sans arg l'id de l active player ne change pas 
                if ($pending['player_id'] != self::getActivePlayerId()) {


                    //change active player      
                    $this->gamestate->changeActivePlayer($pending['player_id']);
                    $this->gamestate->nextState('same');
                } else if ($args == null || (count($args['selectable']) == 0 && count($args['buttons']) == 0)) {
                    //no args required, execute
                    $this->callPending($pending, true);
                    self::DbQuery("DELETE FROM `pending` WHERE `id`=" . $pending['id']);
                    $this->gamestate->nextState('same');
                } else {


                    $this->gamestate->nextState('player');
                }
            }
        } else {
            game::$instance->setGameStateValue("end_of_round", 0);
            $this->gamestate->nextState('multi');
        }
    }


    public function st_MultiPlayerActivation()
    {
        $new_round_nb = $this->getGameStateValue("round_nb") + 1;
        $this->setGameStateValue("round_nb", $new_round_nb);

        $players = self::getObjectListFromDB("SELECT `player_id` `id` FROM `player`", true);
        $nbre_players = count($players);


        // Extension : paquet de 84 cartes min. -> 10 cartes possibles même à 8 joueurs, pas de limite
        if ($this->isExpansion()) {
            $nb_cards = $new_round_nb;
        } elseif ((($new_round_nb == 10) && ($nbre_players == 8)) || (($new_round_nb == 9) && ($nbre_players == 8))) {
            $nb_cards = 8;
        } elseif (($new_round_nb == 10) && ($nbre_players == 7)) {
            $nb_cards = 9;
        } else {
            $nb_cards = $new_round_nb;
        }

        $this->setGameStateValue("round_max_bid", $nb_cards);

        // Extension : remise à zéro des choix (0/14, Wild) avant la distribution
        if ($this->isExpansion()) {
            self::DbQuery("UPDATE `card` SET `card_choice` = 0");
            $this->setGameStateValue("mary_card", 0);
            $this->setGameStateValue("stingray", 0);
            $this->setGameStateValue("walk_plank_done", 0);
            $this->setGameStateValue("con_powers", 0);
            $this->setGameStateValue("volley_player", 0);
        }

        foreach ($players as $player) {

            $this->db_card->pickCards($nb_cards, 'deck', $player);

            $cards = $this->db_card->getPlayerHand($player);

            game::$instance->notifyPlayer(
                $player,
                'drawCards',
                '',
                array(

                    'cards' => $cards,

                )
            );
        }


        game::$instance->notifyAllPlayers('message', clienttranslate('${message}'), [
            'message' => [
                'log' => '<div class="notif_newRound">${round} ${nb}/10</div>',
                'args' => [
                    'round' => clienttranslate('Round'),
                    'nb' => $new_round_nb,
                    'i18n' => ['round']
                ],
                'type' => 'newRound'
            ]
        ]);

        
        game::$instance->gamestate->setAllPlayersMultiactive();
        game::$instance->gamestate->initializePrivateStateForAllActivePlayers();
    }

    public function stDisplayBid()
    {
        game::$instance->notifyAllPlayers(
            'yohoho',
            '',
            array()
        );



        $bids = self::getObjectListFromDB("SELECT `player_id` `id`, `player_bid` `bid`, `player_tricks` `tricks` FROM `player`");

        game::$instance->notifyAllPlayers(
            'showBids',
            '',
            array(
                'bids' => $bids,
            )
        );


        $this->bga->notify->all('simplePause', '', ['time' => 1500]);

        game::$instance->notifyAllPlayers('message', clienttranslate('${message}'), [
            'message' => [
                'log' => '<div class="notif_newTurn">${turn}</div>',
                'args' => [
                    'turn' => clienttranslate('New Trick'),
                    'i18n' => ['turn']
                ],
                'type' => 'newRound'
            ]
        ]);


        $this->gamestate->nextState('next');
    }

    ///////////////////////////////////////////////////////////////////////////////// 
    //     _____  ____                                    _      
    //    |  __ \|  _ \                                  | |     
    //    | |  | | |_) |  _   _ _ __   __ _ _ __ __ _  __| | ___ 
    //    | |  | |  _ <  | | | | '_ \ / _` | '__/ _` |/ _` |/ _ \
    //    | |__| | |_) | | |_| | |_) | (_| | | | (_| | (_| |  __/
    //    |_____/|____/   \__,_| .__/ \__, |_|  \__,_|\__,_|\___|
    //                         | |     __/ |                     
    //                         |_|    |___/                      
    /////////////////////////////////////////////////////////////////////////////////  


    public function upgradeTableDb($from_version) {}




    /////////////////////////////////////////////////////////////////////////////////
    //    ______               _     _      
    //   |___  /              | |   (_)     
    //      / / ___  _ __ ___ | |__  _  ___ 
    //     / / / _ \| '_ ` _ \| '_ \| |/ _ \
    //    / /_| (_) | | | | | | |_) | |  __/
    //   /_____\___/|_| |_| |_|_.__/|_|\___|
    //                                   
    /////////////////////////////////////////////////////////////////////////////////     

    protected function zombieTurn(array $state, int $active_player): void
    {
        $stateName = $state['name'];
        if ($stateName === 'playerTurnMulti') {
            $stateName = $this->gamestate->getCurrentState($active_player)->name;
        }

        switch ($stateName) {
            case 'playerTurn':
                $this->zombie_playerTurn();
                return;
            case 'playerTurnMultiBid':
                $this->zombie_playerTurnMultiBid($active_player);
                return;
            case 'playerTurnMultiConfirmBid':
                $this->zombie_playerTurnMultiConfirmBid($active_player);
                return;
        }

        throw new VisibleSystemException("Zombie mode not supported at this game state: \"{$stateName}\".");
    }

    private function zombie_playerTurn(): void
    {
        $args = $this->argPlayerTurn();
        // Confirm choices and skip buttons that reopen the previous choice.
        $buttons = array_diff($args['buttons'], ['no', 'cancel']);
        $moves = array_merge($args['selectable'], $buttons);
        $move = $moves[\bga_rand(0, count($moves) - 1)];

        if ($move === 'validatemulti') {
            // Bendt requires two distinct hand cards, encoded as underscore-separated IDs.
            $cards = $args['selectablemulti'];
            [$firstCard] = array_splice($cards, \bga_rand(0, count($cards) - 1), 1);
            $secondCard = $cards[\bga_rand(0, count($cards) - 1)];
            $prefixLength = strlen('my_cards_item_');
            $move = substr($firstCard, $prefixLength) . '_' . substr($secondCard, $prefixLength);
        }

        $this->playPendingMove($move);
    }

    private function zombie_playerTurnMultiBid(int $playerId): void
    {
        $bid = \bga_rand(0, $this->getGameStateValue('round_max_bid'));
        $this->selectBid($playerId, $bid);
        // The framework calls legacy private-state zombie handlers only once per turn.
        $this->zombie_playerTurnMultiConfirmBid($playerId);
    }

    private function zombie_playerTurnMultiConfirmBid(int $playerId): void
    {
        $this->confirmBid($playerId);
    }
}
