<?php

namespace Bga\Games\skullking;   // ATTENTION NOM DU JEU

use Bga\GameFramework\Table;

require_once 'Pirates.php'; // Inclure le fichier contenant les fonctions

class Pending
{
    use PiratesTrait; // ATTENTION

    public mixed $player_no;
    public mixed $player_id;
    public mixed $player_name;
    public mixed $player_score;
    public mixed $player_color;
    public mixed $color;
    public mixed $special;
    public mixed $player_pref_confirm;

    public function __construct($player_id)
    {
        $this->player_id = $player_id;
        $p = Table::getObjectFromDB("SELECT * FROM `player` WHERE `player_id` = {$player_id}");
        $this->player_no = $p['player_no'];
        $this->player_id = $p['player_id'];
        $this->player_name = $p['player_name'];
        $this->player_score = $p['player_score'];
        $this->player_color = $p['player_color'];


        $this->color = ['green', 'purple', 'yellow', 'black'];
        $this->special = ['escape', 'mermaid', 'pirate', 'tigress', 'skull_king'];

        /// PREFERENCE DE CONFIRMATION

        $this->player_pref_confirm = game::$instance->userPreferences->get($this->player_id, 100) ?? 1;
    }

    function argPlayCard($parg1, $parg2)
    {
        $ret = array();
        $ret["selectable"] = array();
        $ret["selected"] = array();
        $ret['buttons'] = array();
        $ret['title'] = clienttranslate('${actplayer} must play a card');
        $ret['titleyou'] = clienttranslate('${you} must play a card');

        $color_request = 0;

        $player_turn = Table::getUniqueValueFromDB("SELECT `player_turn` FROM `player` WHERE `player_id`={$this->player_id}");
        $all_cards = Table::getObjectListFromDB("SELECT `card_id` FROM `card` WHERE `card_location` = 'hand' AND `card_location_arg` = '{$this->player_id}'", true);

        if (($player_turn != 1) && ($all_cards != null)) // si le joueur n'a pas joué son tour ET qu'il a encore des cartes en main
        {

            if (game::$instance->getGameStateValue("requested_color") != 0) // si couleur requise on recupere celle-ci
            {
                $color_request = $this->color[game::$instance->getGameStateValue("requested_color") - 1];
            }

            

            $green_cards = Table::getObjectListFromDB("SELECT `card_id` FROM `card` WHERE `card_location` = 'hand' AND `card_location_arg` = '{$this->player_id}' AND card_type = 'green'", true);
            $purple_cards = Table::getObjectListFromDB("SELECT `card_id` FROM `card` WHERE `card_location` = 'hand' AND `card_location_arg` = '{$this->player_id}' AND card_type = 'purple'", true);
            $yellow_cards = Table::getObjectListFromDB("SELECT `card_id` FROM `card` WHERE `card_location` = 'hand' AND `card_location_arg` = '{$this->player_id}' AND card_type = 'yellow'", true);
            $black_cards = Table::getObjectListFromDB("SELECT `card_id` FROM `card` WHERE `card_location` = 'hand' AND `card_location_arg` = '{$this->player_id}' AND card_type = 'black'", true);
            $special_cards = Table::getObjectListFromDB("SELECT `card_id` FROM `card` WHERE `card_location` = 'hand' AND `card_location_arg` = '{$this->player_id}' AND card_type != 'green' AND card_type != 'purple'AND card_type != 'yellow' AND card_type != 'black'", true);


            if (($color_request == 0)||(game::$instance->getGameStateValue("kraken_first_card") == 1))    // si la couleur demandée n'a pas été encore définie dans le tour le joueur peut jouer ce qu'il veut
            {
                
                foreach ($all_cards as $card) {
                    $ret["selectable"][] = 'my_cards_item_' . $card;
                }
            } else    // si la couleur demandée a été définie dans le tour 
            {
                $cards = [];
                $player_color_request = 0; // variable pour savoir si le joueur à la couleur demandée

                foreach ($this->color as $color) {
                    if (($color == $color_request) && (${$color . '_cards'} != null)) // si le joueur à au moins une carte de la couleur demandée
                    {
                        $cards = array_merge(${$color . '_cards'}, $special_cards); // le joueur ne peut jouer que la couleur demandée ou les cartes spéciales
                        foreach ($cards as $card) {
                            $ret["selectable"][] = 'my_cards_item_' . $card;
                        }

                        $player_color_request = 1; //le joueur a la couleur demandée
                    }
                }

                if ($player_color_request == 0) //le joueur n'a pas la couleur demandée, il peut jouer ce qu'il veut dans ses all_cards

                    foreach ($all_cards as $card) {
                        $ret["selectable"][] = 'my_cards_item_' . $card;
                    }
            }

            // Extension : Mary Thorne -> seule la carte tirée est jouable
            // (on ignore la couleur demandée, le Kraken et la Baleine)
            if (game::$instance->isExpansion()) {
                $mary_card = game::$instance->getGameStateValue("mary_card");
                if (($mary_card != 0) && in_array($mary_card, $all_cards)) {
                    $ret["selectable"] = array('my_cards_item_' . $mary_card);
                    $ret['title'] = clienttranslate('${actplayer} must play the card drawn by Mary Thorne');
                    $ret['titleyou'] = clienttranslate('Mary Thorne: ${you} must play the drawn card');
                }
            }
        }

        return $ret;
    }

    function PlayCard($parg1, $parg2, $varg1, $varg2)
    {
        if ($varg1 == null) {
            $player_turn = Table::getUniqueValueFromDB("SELECT `player_turn` FROM `player` WHERE `player_id`='{$this->player_id}'");
            $all_cards = Table::getObjectListFromDB("SELECT `card_id` FROM `card` WHERE `card_location` = 'hand' AND `card_location_arg` = '{$this->player_id}'", true);

            if (game::$instance->isExpansion()) {
                // The Last Volley : le joueur n'a plus de carte (carte en plus déjà jouée) -> il saute le dernier pli
                if (($player_turn == 0) && ($all_cards == null)) {
                    game::$instance->DbQuery("UPDATE `player` set `player_turn` = 1 WHERE `player_id` = '{$this->player_id}'");
                    game::$instance->addPendingFirst($this->player_id, "PlayCard");
                    game::$instance->notifyAllPlayers('message', clienttranslate('${player_name} skips the last trick because of ${log}'), array(
                        'player_name' => $this->player_name,
                        'log' => game::$instance->getLogsType(Table::getUniqueValueFromDB("SELECT `card_id` FROM `card` WHERE `card_type` = 'last_volley'")),
                    ));
                    return;
                }

                // The Last Volley : tous ont joué -> son joueur joue une carte en plus dans le même pli
                if ($player_turn == 1) {
                    $volley = Table::getObjectFromDB("SELECT `card_id` `id`, `card_location_arg` `player` FROM `card` WHERE `card_location` = 'table' AND `card_type` = 'last_volley' AND `card_location_arg` != 0");
                    if ($volley != null) {
                        $volley_hand = Table::getUniqueValueFromDB("SELECT COUNT(*) FROM `card` WHERE `card_location` = 'hand' AND `card_location_arg` = '{$volley['player']}'");
                        if ($volley_hand > 0) {   // sinon c'était sa dernière carte : excuse, pas de carte en plus
                            game::$instance->DbQuery("UPDATE `card` SET `card_location_arg` = 0 WHERE `card_id` = '{$volley['id']}'");
                            game::$instance->DbQuery("UPDATE `player` set `player_turn` = 0 WHERE `player_id` = '{$volley['player']}'");
                            game::$instance->setGameStateValue("volley_player", $volley['player']);
                            $volley_name = Table::getUniqueValueFromDB("SELECT `player_name` FROM `player` WHERE `player_id` = '{$volley['player']}'");
                            game::$instance->notifyAllPlayers('message', clienttranslate('${player_name} plays an additional card thanks to ${log}'), array(
                                'player_name' => $volley_name,
                                'log' => game::$instance->getLogsType($volley['id']),
                            ));
                            game::$instance->addPending($this->player_id, "PlayCard");     // retour au premier joueur -> fin de pli ensuite
                            game::$instance->addPending($volley['player'], "PlayCard");    // la carte en plus d'abord
                            return;
                        }
                    }
                }

                // The Last Volley : le premier joueur a vidé sa main avec la carte en plus, mais les autres ont encore des cartes
                // -> simple fin de pli (pas de fin de manche)
                if (($player_turn == 1) && ($all_cards == null)) {
                    $cards_left = Table::getUniqueValueFromDB("SELECT COUNT(*) FROM `card` WHERE `card_location` = 'hand'");
                    if ($cards_left > 0) {
                        game::$instance->addPending($this->player_id, "EndOfTurn");
                        return;
                    }
                }
            }

            if (($player_turn == 1) && ($all_cards != null))  // fin de tour
            {
                game::$instance->addPending($this->player_id, "EndOfTurn");
            }

            if ($all_cards == null)  // fin de tour ET fin de round
            {
                game::$instance->addPending($this->player_id, "EndOfRound");
            }
        } else {
            // placement de card sur la table
            $explode = explode('_', $varg1);
            $card_id = end($explode);
            $type = Table::getUniqueValueFromDB("SELECT `card_type` FROM `card` WHERE `card_id`='{$card_id}'");

             // Extension : 0/14 -> on demande d'abord la valeur (sauf si elle vient d'être choisie)
            if ($varg2 != 'declared' && game::$instance->isExpansion()) {
                $type_arg = intval(Table::getUniqueValueFromDB("SELECT `card_type_arg` FROM `card` WHERE `card_id`='{$card_id}'"));
                if ($type_arg == 100) {
                    game::$instance->addPending($this->player_id, "PlayZeroFourteen", $varg1);
                    return;
                }

                if ($type == 'wild') {
                    $requested = game::$instance->getGameStateValue("requested_color");
                    if ($requested >= 1 && $requested <= 3) {
                        // couleur demandée vert / violet / jaune : le Wild la prend automatiquement
                        game::$instance->DbQuery("UPDATE `card` SET `card_choice` = {$requested} WHERE `card_id` = '{$card_id}'");
                    } elseif ($requested == 4) {
                        // noir demandé : pas de couleur, le Wild perd
                        game::$instance->DbQuery("UPDATE `card` SET `card_choice` = 0 WHERE `card_id` = '{$card_id}'");
                    } else {
                        // pas de couleur demandée : le joueur choisit
                        game::$instance->addPending($this->player_id, "PlayWild", $varg1);
                        return;
                    }
                }
            }

            if ($this->player_pref_confirm == 1) {

                if ($type != 'tigress') {

                    if ($type == 'loot') {
                        if (game::$instance->getGameStateValue("loot_1_id_play") == 0) {
                            game::$instance->setGameStateValue("loot_1_id_play", $this->player_id);
                            $inc = game::$instance->getGameStateValue("loot_nb_in_turn") + 1;
                            game::$instance->setGameStateValue("loot_nb_in_turn", $inc);
                        } else {
                            game::$instance->setGameStateValue("loot_2_id_play", $this->player_id);
                            $inc = game::$instance->getGameStateValue("loot_nb_in_turn") + 1;
                            game::$instance->setGameStateValue("loot_nb_in_turn", $inc);
                        }
                        
                    }

                    $card_before = Table::getObjectFromDB("SELECT `card_id` `id`, `card_type` type, `card_type_arg` type_arg, `card_location` location, `card_location_arg` location_arg FROM `card` WHERE `card_id` = {$card_id}");
                    game::$instance->db_card->moveCard($card_id, 'table', $this->player_id);
                    $card_after = Table::getObjectFromDB("SELECT `card_id` `id`, `card_type` type, `card_type_arg` type_arg, `card_location` location, `card_location_arg` location_arg FROM `card` WHERE `card_id` = {$card_id}");



                    ///////////PLAY + LOG ////////////
                    $card_type = Table::getUniqueValueFromDB("SELECT `card_type` FROM `card` WHERE `card_id`='{$card_id}'");
                    $card_type_arg = intval(Table::getUniqueValueFromDB("SELECT `card_type_arg` FROM `card` WHERE `card_id`='{$card_id}'"));
                    $log = game::$instance->getLogsType($card_id);
                    
                    if($card_type != 'pirate')
                    {
                    game::$instance->notifyAllPlayers(
                        'playCard',
                        clienttranslate('${player_name} plays ${card}'),
                        array(
                            'player_name' => $this->player_name,
                            'card_before' => $card_before,
                            'card_after' => $card_after,
                            'card'=> $log,


                        )
                    );
                    }

                    else
                    {

                        game::$instance->notifyAllPlayers(
                        'playCard',
                        clienttranslate('${player_name} plays ${card} ${name}'),
                        array(
                            'player_name' => $this->player_name,
                            'card_before' => $card_before,
                            'card_after' => $card_after,
                            'card'=> $log,
                            'name' =>    [
                            'log' => '<b style="color: #FF0000;">${pirate_name}</b>',
                            'args' => ['pirate_name' => game::$instance->_PIRATE_CARDS[$card_type_arg]['name'], 'i18n' => ['pirate_name']]
                        ],


                        )
                    );


                    }

                    // pour le choix 0/14
                    game::$instance->notifyCardChoice($card_id);
                  
                    // calcul si requested_color doit être modifiée


                    if (game::$instance->getGameStateValue("requested_color_cannot_change") == 0) {
                        if (($type == 'green') || ($type == 'purple') || ($type == 'yellow') || ($type == 'black')) {
                            game::$instance->setGameStateValue("requested_color_cannot_change", 1);
                            $index = array_search($type, $this->color);
                            game::$instance->setGameStateValue("requested_color", $index + 1);
                        }

                        if ($type == 'wild') {
                            $wild_choice = intval(Table::getUniqueValueFromDB("SELECT `card_choice` FROM `card` WHERE `card_id`='{$card_id}'"));
                            if ($wild_choice >= 1 && $wild_choice <= 3) {
                                game::$instance->setGameStateValue("requested_color_cannot_change", 1);
                                game::$instance->setGameStateValue("requested_color", $wild_choice);
                            }
                        }

                        if (($type == 'pirate') || ($type == 'mermaid') || ($type == 'skull_king') || ($type == 'white_whale') || ($type == 'stingray') || ($type == 'first_mate')) {
                            game::$instance->setGameStateValue("requested_color_cannot_change", 1);
                        }

                        if(game::$instance->getGameStateValue("requested_color_cannot_change") == 0)
                        {
                            if($type == 'kraken')
                            {
                                game::$instance->setGameStateValue("kraken_first_card", 1);
                            }
                        }

                        
                    }

                    if (game::$instance->getGameStateValue("requested_color_cannot_change") == 1) {
                        if (($type == 'kraken') || ($type == 'white_whale') || ($type == 'stingray')) {
                            game::$instance->setGameStateValue("requested_color", 0);
                        }
                    }




                    // end function
                    game::$instance->DbQuery("UPDATE `player` set `player_turn` = `player_turn` + 1 WHERE `player_id` = '{$this->player_id}'");
                    game::$instance->giveExtraTime($this->player_id);
                    game::$instance->addPendingFirst($this->player_id, "PlayCard");
                } else {
                    game::$instance->addPending($this->player_id, "PlayTigress", $varg1);
                }
            }

            if ($this->player_pref_confirm == 2) {

                if ($type == 'tigress') {
                    game::$instance->addPending($this->player_id, "PlayTigress", $varg1);
                }

                if ($type != 'tigress') {
                    game::$instance->addPending($this->player_id, "PlayCardConfirm", $varg1);
                }
            }
        }
    }

    function argPlayCardConfirm($parg1, $parg2)
    {
        $ret = array();
        $ret["selectable"] = array();
        $ret["selected"] = array();
        $ret['buttons'] = array();
        $ret['title'] = clienttranslate('${actplayer} must play a card');
        $ret['titleyou'] = clienttranslate('${you} must confirm');

        $ret["selected"][] = $parg1;

        $ret['buttons'][] = 'yes';
        $ret['buttons'][] = 'no';

        return $ret;
    }

    function PlayCardConfirm($parg1, $parg2, $varg1, $varg2)
    {
        if ($varg1 == 'no') {
            game::$instance->addPending($this->player_id, "PlayCard");
        }

        if ($varg1 == 'yes') {
            $explode = explode('_', $parg1);
            $card_id = end($explode);
            $type = Table::getUniqueValueFromDB("SELECT `card_type` FROM `card` WHERE `card_id`='{$card_id}'");

            if ($type == 'loot') {
                if (game::$instance->getGameStateValue("loot_1_id_play") == 0) {
                    game::$instance->setGameStateValue("loot_1_id_play", $this->player_id);
                    $inc = game::$instance->getGameStateValue("loot_nb_in_turn") + 1;
                    game::$instance->setGameStateValue("loot_nb_in_turn", $inc);
                } else {
                    game::$instance->setGameStateValue("loot_2_id_play", $this->player_id);
                    $inc = game::$instance->getGameStateValue("loot_nb_in_turn") + 1;
                    game::$instance->setGameStateValue("loot_nb_in_turn", $inc);
                }
                
            }

            $card_before = Table::getObjectFromDB("SELECT `card_id` `id`, `card_type` type, `card_type_arg` type_arg, `card_location` location, `card_location_arg` location_arg FROM `card` WHERE `card_id` = {$card_id}");
            game::$instance->db_card->moveCard($card_id, 'table', $this->player_id);
            $card_after = Table::getObjectFromDB("SELECT `card_id` `id`, `card_type` type, `card_type_arg` type_arg, `card_location` location, `card_location_arg` location_arg FROM `card` WHERE `card_id` = {$card_id}");


            ///////////PLAY + LOG ////////////
            $card_type = Table::getUniqueValueFromDB("SELECT `card_type` FROM `card` WHERE `card_id`='{$card_id}'");
            $card_type_arg = intval(Table::getUniqueValueFromDB("SELECT `card_type_arg` FROM `card` WHERE `card_id`='{$card_id}'"));
            $log = game::$instance->getLogsType($card_id);
            
            if($card_type != 'pirate')
            {
            game::$instance->notifyAllPlayers(
                'playCard',
                clienttranslate('${player_name} plays ${card}'),
                array(
                    'player_name' => $this->player_name,
                    'card_before' => $card_before,
                    'card_after' => $card_after,
                    'card'=> $log,


                )
            );
            }

            else
            {

                game::$instance->notifyAllPlayers(
                'playCard',
                clienttranslate('${player_name} plays ${card} ${name}'),
                array(
                    'player_name' => $this->player_name,
                    'card_before' => $card_before,
                    'card_after' => $card_after,
                    'card'=> $log,
                    'name' =>    [
                    'log' => '<b style="color: #FF0000;">${pirate_name}</b>',
                    'args' => ['pirate_name' => game::$instance->_PIRATE_CARDS[$card_type_arg]['name'], 'i18n' => ['pirate_name']]
                ],


                )
            );


            }

            // pour le choix 0/14
            game::$instance->notifyCardChoice($card_id);

            
            // calcul si requested_color doit être modifiée


            if (game::$instance->getGameStateValue("requested_color_cannot_change") == 0) {
                if (($type == 'green') || ($type == 'purple') || ($type == 'yellow') || ($type == 'black')) {
                    game::$instance->setGameStateValue("requested_color_cannot_change", 1);
                    $index = array_search($type, $this->color);
                    game::$instance->setGameStateValue("requested_color", $index + 1);
                }

                if ($type == 'wild') {
                    $wild_choice = intval(Table::getUniqueValueFromDB("SELECT `card_choice` FROM `card` WHERE `card_id`='{$card_id}'"));
                    if ($wild_choice >= 1 && $wild_choice <= 3) {
                        game::$instance->setGameStateValue("requested_color_cannot_change", 1);
                        game::$instance->setGameStateValue("requested_color", $wild_choice);
                    }
                }

                if (($type == 'pirate') || ($type == 'mermaid') || ($type == 'skull_king') || ($type == 'white_whale') || ($type == 'stingray') || ($type == 'first_mate')) {
                    game::$instance->setGameStateValue("requested_color_cannot_change", 1);
                }

                if(game::$instance->getGameStateValue("requested_color_cannot_change") == 0)
                {
                    if($type == 'kraken')
                    {
                        game::$instance->setGameStateValue("kraken_first_card", 1);
                    }
                }
            }

            if (game::$instance->getGameStateValue("requested_color_cannot_change") == 1) {
                if (($type == 'kraken') || ($type == 'white_whale') || ($type == 'stingray')) {
                    game::$instance->setGameStateValue("requested_color", 0);
                }
            }

            // end function
            game::$instance->DbQuery("UPDATE `player` set `player_turn` = `player_turn` + 1 WHERE `player_id` = '{$this->player_id}'");
            game::$instance->giveExtraTime($this->player_id);
            game::$instance->addPendingFirst($this->player_id, "PlayCard");
        }
    }

    function argPlayTigress($parg1, $parg2)
    {
        $ret = array();
        $ret["selectable"] = array();
        $ret["selected"] = array();
        $ret['buttons'] = array();
        $ret['title'] = clienttranslate('${actplayer} must play a card');
        $ret['titleyou'] = clienttranslate('${you} must choose the role of Tigress:');


        $ret['buttons'][] = 'tigress_pirate';
        $ret['buttons'][] = 'tigress_escape';
        $ret['buttons'][] = 'cancel';




        return $ret;
    }

    function PlayTigress($parg1, $parg2, $varg1, $varg2)
    {
        if ($varg1 == 'cancel') {
            game::$instance->addPending($this->player_id, "PlayCard");
        } else {

            if ($this->player_pref_confirm == 1) {

                if ($varg1 == 'tigress_pirate') {
                    if (game::$instance->getGameStateValue("requested_color_cannot_change") == 0) {
                        game::$instance->setGameStateValue("requested_color_cannot_change", 1);
                        
                    }
                    game::$instance->setGameStateValue("tigress_role", 1);
                }

                if ($varg1 == 'tigress_escape') {
                    game::$instance->setGameStateValue("tigress_role", 2);
                }

                $explode = explode('_', $parg1);
                $card_id = end($explode);
                $card_before = Table::getObjectFromDB("SELECT `card_id` `id`, `card_type` type, `card_type_arg` type_arg, `card_location` location, `card_location_arg` location_arg FROM `card` WHERE `card_id` = {$card_id}");
                game::$instance->db_card->moveCard($card_id, 'table', $this->player_id);
                $card_after = Table::getObjectFromDB("SELECT `card_id` `id`, `card_type` type, `card_type_arg` type_arg, `card_location` location, `card_location_arg` location_arg FROM `card` WHERE `card_id` = {$card_id}");

                $log = game::$instance->getLogsType($card_id);
                
                
                

                game::$instance->notifyAllPlayers(
                    'playCard',
                    clienttranslate('${player_name} plays ${card} ${name}'),
                    array(
                        'player_name' => $this->player_name,
                        'card_before' => $card_before,
                        'card_after' => $card_after,
                        'card'=> $log,
                        'name' =>    [
                        'log' => '<b style="color: #FF0000;">${pirate_name}</b>',
                        'args' => ['pirate_name' => game::$instance->_SPECIAL_CARDS["tigress"]['name2'], 'i18n' => ['pirate_name']]
                    ],


                    )
                );

                game::$instance->notifyAllPlayers(
                    'tigressRole',
                    '',
                    array(
                        'card_id' => $card_id,
                        'role' => game::$instance->getGameStateValue("tigress_role"),
                    
                    )
                );

                game::$instance->DbQuery("UPDATE `player` set `player_turn` = `player_turn` + 1 WHERE `player_id` = '{$this->player_id}'");
                game::$instance->giveExtraTime($this->player_id);
                game::$instance->addPendingFirst($this->player_id, "PlayCard");
            }

            if ($this->player_pref_confirm == 2) {
                game::$instance->addPending($this->player_id, "PlayTigressConfirm", $parg1, $varg1);
            }
        }
    }

    function argPlayTigressConfirm($parg1, $parg2)
    {
        $ret = array();
        $ret["selectable"] = array();
        $ret["selected"] = array();
        $ret['buttons'] = array();
        $ret['title'] = clienttranslate('${actplayer} must play a card');
        $ret['titleyou'] = clienttranslate('${you} must confirm');

        $ret["selected"][] = $parg1;

        $ret['buttons'][] = 'yes';
        $ret['buttons'][] = 'no';




        return $ret;
    }

    function PlayTigressConfirm($parg1, $parg2, $varg1, $varg2)
    {
        if ($varg1 == 'no') {
            game::$instance->addPending($this->player_id, "PlayCard");
        }

        if ($varg1 == 'yes') {

            if ($parg2 == 'tigress_pirate') {
                if (game::$instance->getGameStateValue("requested_color_cannot_change") == 0) {
                    game::$instance->setGameStateValue("requested_color_cannot_change", 1);
                    
                }
                game::$instance->setGameStateValue("tigress_role", 1);
            }

            if ($parg2 == 'tigress_escape') {
                game::$instance->setGameStateValue("tigress_role", 2);
            }

            $explode = explode('_', $parg1);
            $card_id = end($explode);
            $card_before = Table::getObjectFromDB("SELECT `card_id` `id`, `card_type` type, `card_type_arg` type_arg, `card_location` location, `card_location_arg` location_arg FROM `card` WHERE `card_id` = {$card_id}");
            game::$instance->db_card->moveCard($card_id, 'table', $this->player_id);
            $card_after = Table::getObjectFromDB("SELECT `card_id` `id`, `card_type` type, `card_type_arg` type_arg, `card_location` location, `card_location_arg` location_arg FROM `card` WHERE `card_id` = {$card_id}");


            $log = game::$instance->getLogsType($card_id);

            game::$instance->notifyAllPlayers(
                'playCard',
                clienttranslate('${player_name} plays ${card} ${name}'),
                array(
                    'player_name' => $this->player_name,
                    'card_before' => $card_before,
                    'card_after' => $card_after,
                    'card'=> $log,
                    'name' =>    [
                    'log' => '<b style="color: #FF0000;">${pirate_name}</b>',
                    'args' => ['pirate_name' => game::$instance->_SPECIAL_CARDS["tigress"]['name2'], 'i18n' => ['pirate_name']]
                    ],


                )
            );

            game::$instance->notifyAllPlayers(
                    'tigressRole',
                    '',
                    array(
                        'card_id' => $card_id,
                        'role' => game::$instance->getGameStateValue("tigress_role"),
                    
                    )
                );

            game::$instance->DbQuery("UPDATE `player` set `player_turn` = `player_turn` + 1 WHERE `player_id` = '{$this->player_id}'");
            game::$instance->giveExtraTime($this->player_id);
            game::$instance->addPendingFirst($this->player_id, "PlayCard");
        }
    }

    function argPlayZeroFourteen($parg1, $parg2)
    {
        $ret = array();
        $ret["selectable"] = array();
        $ret["selected"] = array();
        $ret['buttons'] = array();
        $ret['title'] = clienttranslate('${actplayer} must play a card');
        $ret['titleyou'] = clienttranslate('${you} must choose the value of the card:');

        $ret["selected"][] = $parg1;

        // couleur de la carte 0/14 (pour l'icône des boutons)
        $explode = explode('_', $parg1);
        $card_id = intval(end($explode));
        $ret['zf_color'] = game::$instance->getUniqueValueFromDB("SELECT `card_type` FROM `card` WHERE `card_id` = {$card_id}");

        $ret['buttons'][] = 'zf_0';
        $ret['buttons'][] = 'zf_14';
        $ret['buttons'][] = 'cancel';

        return $ret;
    }

    function PlayZeroFourteen($parg1, $parg2, $varg1, $varg2)
    {
        if ($varg1 == 'cancel') {
            game::$instance->addPending($this->player_id, "PlayCard");
        } else {
            $explode = explode('_', $parg1);
            $card_id = end($explode);
            $choice = ($varg1 == 'zf_14') ? 2 : 1;   // 1 = 0, 2 = 14
            game::$instance->DbQuery("UPDATE `card` SET `card_choice` = {$choice} WHERE `card_id` = '{$card_id}'");

            // on rejoue le coup normal (confirmation comprise) sans redemander la valeur
            $this->PlayCard(null, null, $parg1, 'declared');
        }
    }

    function argPlayWild($parg1, $parg2)
    {
        $ret = array();
        $ret["selectable"] = array();
        $ret["selected"] = array();
        $ret['buttons'] = array();
        $ret['title'] = clienttranslate('${actplayer} must play a card');
        $ret['titleyou'] = clienttranslate('${you} must choose the suit of the Wild 15:');

        $ret["selected"][] = $parg1;

        $ret['buttons'][] = 'wild_green';
        $ret['buttons'][] = 'wild_purple';
        $ret['buttons'][] = 'wild_yellow';
        $ret['buttons'][] = 'cancel';

        return $ret;
    }

    function PlayWild($parg1, $parg2, $varg1, $varg2)
    {
        if ($varg1 == 'cancel') {
            game::$instance->addPending($this->player_id, "PlayCard");
        } else {
            $explode = explode('_', $parg1);
            $card_id = end($explode);
            $choices = ['wild_green' => 1, 'wild_purple' => 2, 'wild_yellow' => 3];
            $choice = $choices[$varg1];
            game::$instance->DbQuery("UPDATE `card` SET `card_choice` = {$choice} WHERE `card_id` = '{$card_id}'");

            // on rejoue le coup normal (confirmation comprise) sans redemander la couleur
            $this->PlayCard(null, null, $parg1, 'declared');
        }
    }

    // Extension : Walk the Plank -> en fin de pli, son joueur retire un pirate (pirate, Mary, Tigresse jouée en pirate)
    // Retourne true si un choix est demandé : la fin de pli ($end_function) sera relancée après le choix.
    function plankCheck($end_function)
    {
        if (!game::$instance->isExpansion() || (game::$instance->getGameStateValue("walk_plank_done") == 1)) {
            return false;
        }
        $plank_player = Table::getUniqueValueFromDB("SELECT `card_location_arg` FROM `card` WHERE `card_location` = 'table' AND `card_type` = 'walk_plank'");
        if ($plank_player == null) {
            return false;
        }
        game::$instance->setGameStateValue("walk_plank_done", 1);   // une seule fois par pli (aucune boucle possible)

        // Joueur zombie : pas de question, aucun pirate retiré
        $zombie = Table::getUniqueValueFromDB("SELECT `player_zombie` FROM `player` WHERE `player_id` = '{$plank_player}'");
        if ($zombie == 1) {
            return false;
        }

        $pirates = $this->plankPirates();
        if (count($pirates) == 0) {
            return false;
        }
        if (count($pirates) == 1) {
            $this->plankRemove($pirates[0], $plank_player);
            return false;
        }
        // Plusieurs pirates : le joueur de Walk the Plank choisit, puis la fin de pli reprend
        game::$instance->addPending($this->player_id, $end_function);
        game::$instance->addPending($plank_player, "PlankChoice");
        return true;
    }

    function plankPirates()
    {
        $sql = "SELECT `card_id` FROM `card` WHERE `card_location` = 'table' AND (`card_type` = 'pirate'";
        if (game::$instance->getGameStateValue("tigress_role") == 1) {
            $sql .= " OR `card_type` = 'tigress'";
        }
        $sql .= ")";
        return Table::getObjectListFromDB($sql, true);
    }

    function plankRemove($card_id, $plank_player)
    {
        $log_pirate = game::$instance->getLogsType($card_id);
        $plank_id = Table::getUniqueValueFromDB("SELECT `card_id` FROM `card` WHERE `card_location` = 'table' AND `card_type` = 'walk_plank'");
        $log_plank = game::$instance->getLogsType($plank_id);
        $plank_name = Table::getUniqueValueFromDB("SELECT `player_name` FROM `player` WHERE `player_id` = '{$plank_player}'");

        // Nom du pirate retiré, en rouge comme quand il est joué (pirate classique ou Tigresse)
        $pirate = Table::getObjectFromDB("SELECT `card_type` `type`, `card_type_arg` `type_arg` FROM `card` WHERE `card_id` = '{$card_id}'");
        $pirate_name = ($pirate['type'] == 'tigress')
            ? game::$instance->_SPECIAL_CARDS["tigress"]['name2']
            : game::$instance->_PIRATE_CARDS[$pirate['type_arg']]['name'];

        game::$instance->db_card->moveCard($card_id, 'discard', 0);

        game::$instance->notifyAllPlayers(
            'plankRemove',
            clienttranslate('${player_name} makes ${log1} ${name} walk the plank with ${log}'),
            array(
                'player_name' => $plank_name,
                'card_id' => $card_id,
                'log1' => $log_pirate,
                'name' => [
                    'log' => '<b style="color: #FF0000;">${pirate_name}</b>',
                    'args' => ['pirate_name' => $pirate_name, 'i18n' => ['pirate_name']]
                ],
                'log' => $log_plank,
            )
        );
    }

    function argPlankChoice($parg1, $parg2)
    {
        $ret = array();
        $ret["selectable"] = array();
        $ret["selected"] = array();
        $ret['buttons'] = array();
        $ret['title'] = clienttranslate('${actplayer} must choose a Pirate to walk the plank');
        $ret['titleyou'] = clienttranslate('Walk the Plank: ${you} must choose a Pirate to remove from the trick');

        foreach ($this->plankPirates() as $id) {
            $ret["selectable"][] = 'table_cards_item_' . $id;
        }
        return $ret;
    }

    function PlankChoice($parg1, $parg2, $varg1, $varg2)
    {
        if ($this->player_pref_confirm == 2) {
            game::$instance->addPending($this->player_id, "PlankChoice_Confirm", $varg1);
            return;
        }
        $explode = explode('_', $varg1);
        $this->plankRemove(end($explode), $this->player_id);
    }

    function argPlankChoice_Confirm($parg1, $parg2)
    {
        $ret = $this->argPlankChoice($parg1, $parg2);
        $ret["selectable"] = array();
        $ret["selected"][] = $parg1;
        $ret['titleyou'] = clienttranslate('${you} must confirm');
        $ret['buttons'][] = 'yes';
        $ret['buttons'][] = 'no';
        return $ret;
    }

    function PlankChoice_Confirm($parg1, $parg2, $varg1, $varg2)
    {
        if ($varg1 == 'no') {
            game::$instance->addPending($this->player_id, "PlankChoice");
        }
        if ($varg1 == 'yes') {
            $explode = explode('_', $parg1);
            $this->plankRemove(end($explode), $this->player_id);
        }
    }

    function argEndOfTurn($parg1, $parg2)
    {
        $ret = array();
        $ret["selectable"] = array();
        $ret["selected"] = array();
        $ret['buttons'] = array();
        $ret['title'] = clienttranslate('End of Turn');
        $ret['titleyou'] = clienttranslate('End of Turn');

        return $ret;
    }

    function EndOfTurn($parg1, $parg2, $varg1, $varg2)
    {
        // Extension : Walk the Plank (retrait d'un pirate avant le calcul du gagnant)
        if ($this->plankCheck("EndOfTurn")) {
            return;
        }

        // WINNER
        $winner = game::$instance->winnerOfTrick();

        $pirate_power = 0;

        $cards_played = Table::getObjectListFromDB("SELECT `card_id` FROM `card` WHERE `card_location` = 'table'", true);
        $id_card_winner = Table::getUniqueValueFromDB("SELECT `card_id` FROM `card` WHERE `card_location` = 'table' AND `card_location_arg` = '{$winner}'");
        $type_card_winner = Table::getUniqueValueFromDB("SELECT `card_type` FROM `card` WHERE `card_location` = 'table' AND `card_location_arg` = '{$winner}'");
        $type_arg_card_winner = Table::getUniqueValueFromDB("SELECT `card_type_arg` FROM `card` WHERE `card_location` = 'table' AND `card_location_arg` = '{$winner}'");

        $bonus = array();
        $bonus[] = $winner;

        foreach ($cards_played as $card_played) {
            if ((game::$instance->getGameStateValue("kraken") == 0) && (game::$instance->getGameStateValue("white_whale") == 0)) {
                // BONUS
                $type_card = Table::getUniqueValueFromDB("SELECT `card_type` FROM `card` WHERE `card_location` = 'table' AND `card_id` = '{$card_played}'");
                $type_arg_card = Table::getUniqueValueFromDB("SELECT `card_type_arg` FROM `card` WHERE `card_location` = 'table' AND `card_id` = '{$card_played}'");
                if ((($type_card == 'green') || ($type_card == 'purple') || ($type_card == 'yellow')) && ($type_arg_card == 14)) {
                    game::$instance->DbQuery("UPDATE `player` set `player_bonus_trick` = `player_bonus_trick` + 10 WHERE `player_id` = '{$winner}' ");
                    if($type_card == 'green')
                    {
                        $bonus[] = 1;
                    }

                    if($type_card == 'purple')
                    {
                        $bonus[] = 2;
                    }

                    if($type_card == 'yellow')
                    {
                        $bonus[] = 3;
                    }
                }
                if (($type_card == 'black') && ($type_arg_card == 14)) {
                    game::$instance->DbQuery("UPDATE `player` set `player_bonus_trick` = `player_bonus_trick` + 20 WHERE `player_id` = '{$winner}' ");
                    $bonus[] = 4;
                }
                game::$instance->addExpansionBonus($type_card, $type_arg_card, $winner, $bonus);
                game::$instance->addFirstMateBonus($type_card, $type_card_winner, $winner, $bonus);
                if (($type_card_winner == 'pirate') && ($type_card == 'mermaid')) {
                    game::$instance->DbQuery("UPDATE `player` set `player_bonus_trick` = `player_bonus_trick` + 20 WHERE `player_id` = '{$winner}' ");
                    $bonus[] = 5;
                    //stat
                    game::$instance->incStat(1, 'mermaid_captured');
                }
                if (($type_card_winner == 'tigress') && (game::$instance->getGameStateValue("tigress_role") == 1) && ($type_card == 'mermaid')) {
                    game::$instance->DbQuery("UPDATE `player` set `player_bonus_trick` = `player_bonus_trick` + 20 WHERE `player_id` = '{$winner}' ");
                    $bonus[] = 5;
                    //stat
                    game::$instance->incStat(1, 'mermaid_captured');
                }
                if ((($type_card_winner == 'skull_king') && ($type_card == 'pirate')) || (($type_card_winner == 'skull_king') && ($type_card == 'tigress') && (game::$instance->getGameStateValue("tigress_role") == 1))) {
                    game::$instance->DbQuery("UPDATE `player` set `player_bonus_trick` = `player_bonus_trick` + 30 WHERE `player_id` = '{$winner}' ");
                    $bonus[] = 6;
                    //stat
                    game::$instance->incStat(1, 'pirate_captured');
                }
                if (($type_card_winner == 'mermaid') && ($type_card == 'skull_king')) {
                    game::$instance->DbQuery("UPDATE `player` set `player_bonus_trick` = `player_bonus_trick` + 40 WHERE `player_id` = '{$winner}' ");
                    $bonus[] = 7;
                    //stat
                    game::$instance->incStat(1, 'sk_captured');
                }

                game::$instance->db_card->moveCard($card_played, 'discard', $winner);
            }
        }

        $winner_name = Table::getUniqueValueFromDB("SELECT `player_name` FROM `player` WHERE `player_id` = '{$winner}'");

        $sql = "SELECT `player_no` no, `player_id` `id`, `player_score` score, `player_name` name, `player_color` color, `player_bid` `bid`, `player_bid_validated` bid_validated, `player_tricks` `tricks`, `player_turn` turn, `player_bonus_trick` `bonus_trick`, `player_bonus_rascal` `bonus_rascal` 
            FROM `player` ";
        $sql .= "WHERE `player_id` = '{$winner}'";
        $winner_infos = Table::getObjectFromDB($sql);

        if ((game::$instance->getGameStateValue("kraken") == 0) && (game::$instance->getGameStateValue("white_whale") == 0)) {
            game::$instance->notifyAllPlayers(
                'endTrick',
                clienttranslate('${player_name} wins the trick and begins the next trick'),
                array(
                    'winner_id' => $winner,
                    'winner_infos' => $winner_infos,
                    'player_name' => $winner_name,

                )
            );

            if (game::$instance->getGameStateValue("pirate_powers_mode") == 2) {
                if ($type_card_winner == 'pirate') {
                    $pirate_power = 1;
                    // Mary Thorne (pirate 6) -> Power7 : Power6 est déjà le pouvoir de fin de manche de Harry
                    $power = ($type_arg_card_winner == 6) ? "Power7" : "Power" . $type_arg_card_winner;
                    game::$instance->addPending($winner, $power, $winner);
                }
                // Extension : First Mate Con gagne -> il pourra utiliser les pouvoirs des pirates capturés
                if (game::$instance->isExpansion() && ($type_card_winner == 'first_mate')) {
                    $ids = implode(',', array_map('intval', $cards_played));
                    $captured = Table::getObjectListFromDB("SELECT `card_type_arg` FROM `card` WHERE `card_id` IN ({$ids}) AND `card_type` = 'pirate'", true);
                    $mask = 0;
                    foreach ($captured as $n) {
                        $mask |= (1 << intval($n));
                    }
                    game::$instance->setGameStateValue("con_powers", $mask);
                    game::$instance->setGameStateValue("con_player", $winner);
                }
            }
        }

        if (game::$instance->getGameStateValue("kraken") == 1) {

            $cards = Table::getObjectListFromDB("SELECT `card_id` `id`, `card_type` type, `card_type_arg` type_arg, `card_location` location, `card_location_arg` location_arg FROM `card` WHERE `card_location` = 'table'");

            // Extension : pas de Kraken actif (absent, ou détruit par Davy Jones) = pli sans carte gagnante, défaussé
            $no_kraken = (Table::getUniqueValueFromDB("SELECT COUNT(*) FROM `card` WHERE `card_location` = 'table' AND `card_type` = 'kraken'") == 0)
                || (Table::getUniqueValueFromDB("SELECT COUNT(*) FROM `card` WHERE `card_location` = 'table' AND `card_type` = 'davy_jones'") > 0);

            foreach ($cards_played as $card_played) {
                game::$instance->db_card->moveCard($card_played, 'discard', 0);
            }

            game::$instance->notifyAllPlayers(
                'krakenEffect',
                $no_kraken
                    ? clienttranslate('No card can win the trick: it is discarded and ${player_name} begins the next trick')
                    : clienttranslate('${log} destroys the trick and ${player_name} begins the next trick'),
                array(
                    'player_name' => $winner_name,
                    'cards' => $cards,
                    'log' => game::$instance->getLogsSpecial('kraken'),


                )
            );
        }

        if (game::$instance->getGameStateValue("white_whale") == 1) {
            // Extension : le Spotted Stingray utilise la mécanique de la Baleine
            $sea_log = (game::$instance->isExpansion() && (game::$instance->getGameStateValue("stingray") == 1)) ? 'stingray' : 'white_whale';
            if (($type_card_winner == 'white_whale') || ($type_card_winner == 'stingray')) {

                $cards = Table::getObjectListFromDB("SELECT `card_id` `id`, `card_type` type, `card_type_arg` type_arg, `card_location` location, `card_location_arg` location_arg FROM `card` WHERE `card_location` = 'table'");

                foreach ($cards_played as $card_played) {
                    game::$instance->db_card->moveCard($card_played, 'discard', 0);
                }


                game::$instance->notifyAllPlayers(
                    'krakenEffect',
                    clienttranslate('${log} destroys the trick because ${player_name} won the trick. ${player_name} begins the next trick'),
                    array(
                        'player_name' => $winner_name,
                        'cards' => $cards,
                        'log' => game::$instance->getLogsSpecial($sea_log),


                    )
                );
            } else {
                foreach ($cards_played as $card_played) {
                    // BONUS
                    $type_card = Table::getUniqueValueFromDB("SELECT `card_type` FROM `card` WHERE `card_location` = 'table' AND `card_id` = '{$card_played}'");
                    $type_arg_card = Table::getUniqueValueFromDB("SELECT `card_type_arg` FROM `card` WHERE `card_location` = 'table' AND `card_id` = '{$card_played}'");
                    if ((($type_card == 'green') || ($type_card == 'purple') || ($type_card == 'yellow')) && ($type_arg_card == 14)) {
                        game::$instance->DbQuery("UPDATE `player` set `player_bonus_trick` = `player_bonus_trick` + 10 WHERE `player_id` = '{$winner}' ");
                        if($type_card == 'green')
                        {
                            $bonus[] = 1;
                        }

                        if($type_card == 'purple')
                        {
                            $bonus[] = 2;
                        }

                        if($type_card == 'yellow')
                        {
                            $bonus[] = 3;
                        }
                    }
                    if (($type_card == 'black') && ($type_arg_card == 14)) {
                        game::$instance->DbQuery("UPDATE `player` set `player_bonus_trick` = `player_bonus_trick` + 20 WHERE `player_id` = '{$winner}' ");
                        $bonus[] = 4;
                    }
                    game::$instance->addExpansionBonus($type_card, $type_arg_card, $winner, $bonus);

                    game::$instance->db_card->moveCard($card_played, 'discard', $winner);
                }

                game::$instance->notifyAllPlayers(
                    'endTrick',
                    clienttranslate('${player_name} wins the trick thanks to ${log}. ${player_name} begins the next trick'),
                    array(
                        'winner_id' => $winner,
                        'winner_infos' => $winner_infos,
                        'player_name' => $winner_name,
                        'log' => game::$instance->getLogsSpecial($sea_log),

                    )
                );
            }
        }

        game::$instance->logBonus($bonus);


        //INIT TURN
        game::$instance->setGameStateValue("requested_color", 0);
        game::$instance->setGameStateValue("requested_color_cannot_change", 0);
        game::$instance->setGameStateValue("tigress_role", 0);
        game::$instance->DbQuery("UPDATE `player` set `player_turn` = 0 ");
        game::$instance->setGameStateValue("kraken", 0);
        game::$instance->setGameStateValue("white_whale", 0);
        game::$instance->setGameStateValue("loot_nb_in_turn", 0);
        game::$instance->setGameStateValue("kraken_first_card", 0);
        if (game::$instance->isExpansion()) {
            game::$instance->setGameStateValue("mary_card", 0);
            game::$instance->setGameStateValue("stingray", 0);
            game::$instance->setGameStateValue("walk_plank_done", 0);
            game::$instance->setGameStateValue("volley_player", 0);
        }

        // CHANGE FIRST PLAYER TRICK
        game::$instance->setGameStateValue("first_player_trick", $winner);

        if ($pirate_power == 0) {
            $nextplayer = $winner;

            Table::DbQuery("DELETE FROM `pending`;");

            // NOUVEL ORDRE PENDING
            $count_players = count(Table::getObjectListFromDB("SELECT `player_id` `id` FROM `player`", true));
            for ($i = 1; $i <= $count_players; $i++) {

                game::$instance->addPendingFirst($nextplayer, "PlayCard");
                $nextplayer = game::$instance->getPlayerAfter($nextplayer);
            }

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
            
        }

        
    }


    function argEndOfRound($parg1, $parg2)
    {
        $ret = array();
        $ret["selectable"] = array();
        $ret["selected"] = array();
        $ret['buttons'] = array();
        $ret['title'] = clienttranslate('End of Round');
        $ret['titleyou'] = clienttranslate('End of Round');



        return $ret;
    }

    function EndOfRound($parg1, $parg2, $varg1, $varg2)
    {
        // Extension : Walk the Plank (retrait d'un pirate avant le calcul du gagnant)
        if ($this->plankCheck("EndOfRound")) {
            return;
        }

        $winner = game::$instance->winnerOfTrick();

        $pirate_power = 0;

        $cards_played = Table::getObjectListFromDB("SELECT `card_id` FROM `card` WHERE `card_location` = 'table'", true);
        $id_card_winner = Table::getUniqueValueFromDB("SELECT `card_id` FROM `card` WHERE `card_location` = 'table' AND `card_location_arg` = '{$winner}'");
        $type_card_winner = Table::getUniqueValueFromDB("SELECT `card_type` FROM `card` WHERE `card_location` = 'table' AND `card_location_arg` = '{$winner}'");
        $type_arg_card_winner = Table::getUniqueValueFromDB("SELECT `card_type_arg` FROM `card` WHERE `card_location` = 'table' AND `card_location_arg` = '{$winner}'");

        $bonus = array();
        $bonus[] = $winner;

        foreach ($cards_played as $card_played) {
            if ((game::$instance->getGameStateValue("kraken") == 0) && (game::$instance->getGameStateValue("white_whale") == 0)) {
                // BONUS
                $type_card = Table::getUniqueValueFromDB("SELECT `card_type` FROM `card` WHERE `card_location` = 'table' AND `card_id` = '{$card_played}'");
                $type_arg_card = Table::getUniqueValueFromDB("SELECT `card_type_arg` FROM `card` WHERE `card_location` = 'table' AND `card_id` = '{$card_played}'");
                if ((($type_card == 'green') || ($type_card == 'purple') || ($type_card == 'yellow')) && ($type_arg_card == 14)) {
                    game::$instance->DbQuery("UPDATE `player` set `player_bonus_trick` = `player_bonus_trick` + 10 WHERE `player_id` = '{$winner}' ");
                    if($type_card == 'green')
                    {
                        $bonus[] = 1;
                    }

                    if($type_card == 'purple')
                    {
                        $bonus[] = 2;
                    }

                    if($type_card == 'yellow')
                    {
                        $bonus[] = 3;
                    }
                }
                if (($type_card == 'black') && ($type_arg_card == 14)) {
                    game::$instance->DbQuery("UPDATE `player` set `player_bonus_trick` = `player_bonus_trick` + 20 WHERE `player_id` = '{$winner}' ");
                    $bonus[] = 4;
                }
                game::$instance->addExpansionBonus($type_card, $type_arg_card, $winner, $bonus);
                game::$instance->addFirstMateBonus($type_card, $type_card_winner, $winner, $bonus);
                if (($type_card_winner == 'pirate') && ($type_card == 'mermaid')) {
                    game::$instance->DbQuery("UPDATE `player` set `player_bonus_trick` = `player_bonus_trick` + 20 WHERE `player_id` = '{$winner}' ");
                    $bonus[] = 5;
                    //stat
                    game::$instance->incStat(1, 'mermaid_captured');
                }
                if (($type_card_winner == 'tigress') && (game::$instance->getGameStateValue("tigress_role") == 1) && ($type_card == 'mermaid')) {
                    game::$instance->DbQuery("UPDATE `player` set `player_bonus_trick` = `player_bonus_trick` + 20 WHERE `player_id` = '{$winner}' ");
                    $bonus[] = 5;
                    //stat
                    game::$instance->incStat(1, 'mermaid_captured');
                }
                if ((($type_card_winner == 'skull_king') && ($type_card == 'pirate')) || (($type_card_winner == 'skull_king') && ($type_card == 'tigress') && (game::$instance->getGameStateValue("tigress_role") == 1))) {
                    game::$instance->DbQuery("UPDATE `player` set `player_bonus_trick` = `player_bonus_trick` + 30 WHERE `player_id` = '{$winner}' ");
                    $bonus[] = 6;
                     //stat
                    game::$instance->incStat(1, 'pirate_captured');
                }
                if (($type_card_winner == 'mermaid') && ($type_card == 'skull_king')) {
                    game::$instance->DbQuery("UPDATE `player` set `player_bonus_trick` = `player_bonus_trick` + 40 WHERE `player_id` = '{$winner}' ");
                    $bonus[] = 7;
                    //stat
                    game::$instance->incStat(1, 'sk_captured');
                }

                game::$instance->db_card->moveCard($card_played, 'discard', $winner);
            }
        }

        $winner_name = Table::getUniqueValueFromDB("SELECT `player_name` FROM `player` WHERE `player_id` = '{$winner}'");

        $sql = "SELECT `player_no` no, `player_id` `id`, `player_score` score, `player_name` name, `player_color` color, `player_bid` `bid`, `player_bid_validated` bid_validated, `player_tricks` `tricks`, `player_turn` turn, `player_bonus_trick` `bonus_trick`, `player_bonus_rascal` `bonus_rascal` 
            FROM `player` ";
        $sql .= "WHERE `player_id` = '{$winner}'";
        $winner_infos = Table::getObjectFromDB($sql);

        if ((game::$instance->getGameStateValue("kraken") == 0) && (game::$instance->getGameStateValue("white_whale") == 0)) {
            game::$instance->notifyAllPlayers(
                'endTrick',
                clienttranslate('${player_name} wins the trick'),
                array(
                    'winner_id' => $winner,
                    'winner_infos' => $winner_infos,
                    'player_name' => $winner_name,

                )
            );

            if (game::$instance->getGameStateValue("pirate_powers_mode") == 2) {
                if (($type_card_winner == 'pirate') && ($type_arg_card_winner == 5)) {
                    $pirate_power = 1;
                    game::$instance->addPending($winner, "Power6", $winner);
                }
                // Extension : First Mate Con a capturé Harry au dernier pli -> seul pouvoir utilisable
                if (game::$instance->isExpansion() && ($type_card_winner == 'first_mate')) {
                    $ids = implode(',', array_map('intval', $cards_played));
                    $harry = Table::getUniqueValueFromDB("SELECT COUNT(*) FROM `card` WHERE `card_id` IN ({$ids}) AND `card_type` = 'pirate' AND `card_type_arg` = 5");
                    if ($harry > 0) {
                        $pirate_power = 1;
                        game::$instance->addPending($winner, "Power6", $winner);
                    }
                }
            }
        }

        if (game::$instance->getGameStateValue("kraken") == 1) {

            $cards = Table::getObjectListFromDB("SELECT `card_id` `id`, `card_type` type, `card_type_arg` type_arg, `card_location` location, `card_location_arg` location_arg FROM `card` WHERE `card_location` = 'table'");

            // Extension : pas de Kraken actif (absent, ou détruit par Davy Jones) = pli sans carte gagnante, défaussé
            $no_kraken = (Table::getUniqueValueFromDB("SELECT COUNT(*) FROM `card` WHERE `card_location` = 'table' AND `card_type` = 'kraken'") == 0)
                || (Table::getUniqueValueFromDB("SELECT COUNT(*) FROM `card` WHERE `card_location` = 'table' AND `card_type` = 'davy_jones'") > 0);

            foreach ($cards_played as $card_played) {
                game::$instance->db_card->moveCard($card_played, 'discard', 0);
            }

            game::$instance->notifyAllPlayers(
                'krakenEffect',
                $no_kraken
                    ? clienttranslate('No card can win the trick: it is discarded')
                    : clienttranslate('${log} destroys the trick'),
                array(
                    'player_name' => $winner_name,
                    'cards' => $cards,
                    'log' => game::$instance->getLogsSpecial('kraken'),


                )
            );
        }

        if (game::$instance->getGameStateValue("white_whale") == 1) {
            // Extension : le Spotted Stingray utilise la mécanique de la Baleine
            $sea_log = (game::$instance->isExpansion() && (game::$instance->getGameStateValue("stingray") == 1)) ? 'stingray' : 'white_whale';
            if (($type_card_winner == 'white_whale') || ($type_card_winner == 'stingray')) {

                $cards = Table::getObjectListFromDB("SELECT `card_id` `id`, `card_type` type, `card_type_arg` type_arg, `card_location` location, `card_location_arg` location_arg FROM `card` WHERE `card_location` = 'table'");

                foreach ($cards_played as $card_played) {
                    game::$instance->db_card->moveCard($card_played, 'discard', 0);
                }


                game::$instance->notifyAllPlayers(
                    'krakenEffect',
                    clienttranslate('${log} destroys the trick because ${player_name} won the trick'),
                    array(
                        'player_name' => $winner_name,
                        'cards' => $cards,
                        'log' => game::$instance->getLogsSpecial($sea_log),


                    )
                );
            } else {
                foreach ($cards_played as $card_played) {
                    // BONUS
                    $type_card = Table::getUniqueValueFromDB("SELECT `card_type` FROM `card` WHERE `card_location` = 'table' AND `card_id` = '{$card_played}'");
                    $type_arg_card = Table::getUniqueValueFromDB("SELECT `card_type_arg` FROM `card` WHERE `card_location` = 'table' AND `card_id` = '{$card_played}'");
                    if ((($type_card == 'green') || ($type_card == 'purple') || ($type_card == 'yellow')) && ($type_arg_card == 14)) {
                        game::$instance->DbQuery("UPDATE `player` set `player_bonus_trick` = `player_bonus_trick` + 10 WHERE `player_id` = '{$winner}' ");
                        if($type_card == 'green')
                        {
                            $bonus[] = 1;
                        }

                        if($type_card == 'purple')
                        {
                            $bonus[] = 2;
                        }

                        if($type_card == 'yellow')
                        {
                            $bonus[] = 3;
                        }
                    }
                    if (($type_card == 'black') && ($type_arg_card == 14)) {
                        game::$instance->DbQuery("UPDATE `player` set `player_bonus_trick` = `player_bonus_trick` + 20 WHERE `player_id` = '{$winner}' ");
                        $bonus[] = 4;
                    }
                    game::$instance->addExpansionBonus($type_card, $type_arg_card, $winner, $bonus);

                    game::$instance->db_card->moveCard($card_played, 'discard', $winner);
                }

                game::$instance->notifyAllPlayers(
                    'endTrick',
                    clienttranslate('${player_name} wins the trick thanks to ${log}'),
                    array(
                        'winner_id' => $winner,
                        'winner_infos' => $winner_infos,
                        'player_name' => $winner_name,
                        'log' => game::$instance->getLogsSpecial($sea_log),

                    )
                );
            }
        }


        game::$instance->logBonus($bonus);




        //INIT TURN
        game::$instance->setGameStateValue("requested_color", 0);
        game::$instance->setGameStateValue("requested_color_cannot_change", 0);
        game::$instance->setGameStateValue("tigress_role", 0);
        game::$instance->DbQuery("UPDATE `player` set `player_turn` = 0 ");
        game::$instance->setGameStateValue("kraken", 0);
        game::$instance->setGameStateValue("white_whale", 0);
        game::$instance->setGameStateValue("loot_nb_in_turn", 0);
        game::$instance->setGameStateValue("kraken_first_card", 0);
        if (game::$instance->isExpansion()) {
            game::$instance->setGameStateValue("stingray", 0);
            game::$instance->setGameStateValue("walk_plank_done", 0);
            game::$instance->setGameStateValue("volley_player", 0);
        }

        if ($pirate_power == 0) {

            //SCORE ROUND

            game::$instance->scoreRound();

            //INIT END OF ROUND

            game::$instance->DbQuery("UPDATE `player` set `player_bid` = -1 ");
            game::$instance->DbQuery("UPDATE `player` set `player_bid_validated` = 0 ");
            game::$instance->DbQuery("UPDATE `player` set `player_tricks` = 0 ");
            game::$instance->DbQuery("UPDATE `player` set `player_bonus_trick` = 0 ");
            game::$instance->DbQuery("UPDATE `player` set `player_bonus_rascal` = 0 ");
            game::$instance->DbQuery("UPDATE `player` set `player_bonus_loot` = 0 ");
            game::$instance->setGameStateValue("loot_1_id_play", 0);
            game::$instance->setGameStateValue("loot_2_id_play", 0);
            game::$instance->setGameStateValue("loot_1_id_win", 0);
            game::$instance->setGameStateValue("loot_2_id_win", 0);

            if (game::$instance->getGameStateValue("round_nb") < 10) {

                game::$instance->setGameStateValue("end_of_round", 1);
                $cards_discard = Table::getObjectListFromDB("SELECT `card_id` FROM `card` WHERE `card_location` = 'discard'", true);
                foreach ($cards_discard as $card_discard) {
                    game::$instance->db_card->moveCard($card_discard, 'deck');
                }
                game::$instance->db_card->shuffle('deck');


                // CHANGE FIRST PLAYER OF ROUND AND FIRST PLAYER TRICK
                $first = game::$instance->getGameStateValue("first_player_round");
                $nextplayer = game::$instance->getPlayerAfter($first);
                game::$instance->setGameStateValue("first_player_round", $nextplayer);
                game::$instance->setGameStateValue("first_player_trick", $nextplayer);

                // CALCUL DU PROCHAIN new_round_nb
                $new_round_nb = game::$instance->getGameStateValue("round_nb") + 1;
                $count_players = count(Table::getObjectListFromDB("SELECT `player_id` `id` FROM `player`", true));

                if ((($new_round_nb == 10) && ($count_players == 8)) || (($new_round_nb == 9) && ($count_players == 8))) {
                    $new_round_max_bid = 8;
                } elseif (($new_round_nb == 10) && ($count_players == 7)) {
                    $new_round_max_bid = 9;
                } else {
                    $new_round_max_bid = $new_round_nb;
                }


                game::$instance->notifyAllPlayers(
                    'endRound',
                    '',
                    array(
                        'next_player_round' => $nextplayer,
                        'round_max_bid' => $new_round_max_bid,

                    )
                );

                Table::DbQuery("DELETE FROM `pending`;");

                // NOUVEL ORDRE PENDING

                for ($i = 1; $i <= $count_players; $i++) {

                    game::$instance->addPendingFirst($nextplayer, "PlayCard");
                    $nextplayer = game::$instance->getPlayerAfter($nextplayer);
                }
            }

            if (game::$instance->getGameStateValue("round_nb") == 10) {
                game::$instance->addPending($this->player_id, "EndOfGame");
                game::$instance->setGameStateValue("end_of_game", 1);

                game::$instance->notifyAllPlayers(
                    'removeIconScore',
                    '',
                    array(
                        

                    )
                );
            }
        }
    }

    function argEndOfGame($parg1, $parg2)
    {
        $ret = array();
        $ret["selectable"] = array();
        $ret["selected"] = array();
        $ret['buttons'] = array();
        $ret['title'] = clienttranslate('End of Game');
        $ret['titleyou'] = clienttranslate('End of Game');



        return $ret;
    }

    function EndOfGame($parg1, $parg2, $varg1, $varg2)
    {
          

        game::$instance->gamestate->nextState('end');
    }
}
