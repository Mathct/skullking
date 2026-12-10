<?php


$this->_SUIT_CARDS = [
    "green" => ["name" => clienttranslate('Parrot')],
    "purple" => ["name" => clienttranslate('Pirate Map')],
    "yellow" => ["name" => clienttranslate('Treasure Chest')],
    "black" => ["name" => clienttranslate('Jolly Roger')]
];

$this->_SPECIAL_CARDS = [
    "tigress" => [
        "name" => clienttranslate('Tigress'),
        "name2" => clienttranslate('Tigress'),
        "desc_1" => clienttranslate('The cunning Tigress chooses her battles wisely. When you play the Tigress, you must declare whether she will count as a Pirate or an Escape; the choice is yours! She takes on all characteristics of either a pirate or an escape.'),
        "desc_2" => clienttranslate('')
    ],
    "skull_king" => [
        "name" => clienttranslate('Skull King'),
        "desc_1" => clienttranslate('The scourge of the seas is the trump of Pirates and beats all numbered cards and Pirates (including the Tigress, when played as a Pirate). The only ones who can defeat him are the Mermaids, luring him into the sea with their precious treasure.'),
        "desc_2" => clienttranslate('If a Pirate, the Skull King and a Mermaid are all played in the same trick, the Mermaid always wins the trick, regardless of order of play. Only the Mermaid capturing the Skull King bonus is earned. ')
    ],
    "mermaid" => [
        "name" => clienttranslate('Mermaid'),
        "desc_1" => clienttranslate('Mermaids beat all numbered units but lose to all of the Pirates, with the exception of the Skull King, who is lured by their treasure. If both Mermaids end up in the same trick, the first one played wins the trick.'),
        "desc_2" => clienttranslate('If a Pirate, the Skull King and a Mermaid are all played in the same trick, the Mermaid always wins the trick, regardless of order of play. Only the Mermaid capturing the Skull King bonus is earned. ')
    ],
    "escape" => [
        "name" => clienttranslate('Escape'),
        "desc_1" => clienttranslate('The escape cards have value in being able to be played to \'not win \'. They lose to all other cards. They are very handy to help assure you get your bid by not winning more tricks than were bid.'),
        "desc_2" => clienttranslate('In the rare event that each player plays an escape card, tigress as an escape, or a loot card, in the same trick; the first card played wins the trick.')
    ],
    "pirate" => [
        "name" => clienttranslate('Pirate'),
        "desc_1" => clienttranslate('Pirate cards beat all numbered cards and Mermaids. They are of equal rank with each other, so if more than one Pirate card is played in a trick, the person who played the first pirate wins the trick.'),
        "desc_2" => clienttranslate('If a Pirate, the Skull King and a Mermaid are all played in the same trick, the Mermaid always wins the trick, regardless of order of play. Only the Mermaid capturing the Skull King bonus is earned. ')
    ],
    "loot" => [
        "name" => clienttranslate('Loot'),
        "desc_1" => clienttranslate('When you play a loot card, you enter into an alliance with the player who captures it. If both of you bid correctly, you are each awarded 20 bonus points.'),
        "desc_2" => clienttranslate('If you lead a trick with a loot card and the cards that follow are all escapes then you would win the trick. No alliance was formed, so no bonus is awarded.')
    ],
    "kraken" => [
        "name" => clienttranslate('Kraken'),
        "desc_1" => clienttranslate('When played, the trick is destroyed entirely as the Kraken consumes all. No one wins the trick and the cards are set aside. The next trick is led by the player who would have won the trick. The Kraken and the White Whale are ancient rivals. When played in the same trick, the second one played wins the battle. That card then sets the action to be applied.'),
        "desc_2" => clienttranslate('When a Kraken leads a trick, there is no suit for others to follow.')
    ],
    "white_whale" => [
        "name" => clienttranslate('White Whale'),
        "desc_1" => clienttranslate('When played, special cards are destroyed and can’t win! Highest numbered card wins the trick, regardless of the suit. If there is a tie, the first one played is the winner. If only special cards are played, the trick is discarded, and the whale leads the next trick. The Kraken and the White Whale are ancient rivals. When played in the same trick, the second one played wins the battle. That card then sets the action to be applied.'),
        "desc_2" => clienttranslate('When a White Whale leads a trick, there is no suit for others to follow.')
    ],
     "exp_7" => [
        "name" => clienttranslate('Ext 7'),
        "desc_1" => clienttranslate('Plays as a normal suit card. The player who captures it gets -5 bonus points. If several 7s tie as the highest card, the first one played wins the trick.'),
        "desc_2" => clienttranslate('')
    ],
    "exp_8" => [
        "name" => clienttranslate('Ext 8'),
        "desc_1" => clienttranslate('Plays as a normal suit card. The player who captures it gets +5 bonus points. If several 8s tie as the highest card, the first one played wins the trick.'),
        "desc_2" => clienttranslate('')
    ],
    "zero_fourteen" => [
        "name" => clienttranslate('0/14'),
        "desc_1" => clienttranslate('When played, you must declare whether it is a 0 or a 14. It never awards the 14 bonus. If several 14s tie as the highest card, the first one played wins the trick.'),
        "desc_2" => clienttranslate('')
    ],
    "wild" => [
        "name" => clienttranslate('Wild 15'),
        "desc_1" => clienttranslate('Counts as a 15 of the lead suit (green, purple or yellow). If there is no lead suit yet, you choose its suit. It loses to trump (black).'),
        "desc_2" => clienttranslate('')
    ],
    "first_mate" => [
        "name" => clienttranslate('First Mate Con'),
        "desc_1" => clienttranslate('Defeats all numbered cards and all Pirates (including Mary Thorne and the Tigress played as a Pirate), but loses to the Mermaids and the Skull King. If First Mate Con, a Pirate and a Mermaid are played in the same trick, the Mermaid wins.'),
        "desc_2" => clienttranslate('He earns no bonus for capturing Pirates. The Skull King or a Mermaid capturing him earns 30 bonus points. With Pirate Powers, the winner may use the powers of the Pirates he captures, in any order.')
    ],
    "walk_plank" => [
        "name" => clienttranslate('Walk the Plank'),
        "desc_1" => clienttranslate('Does not win a trick. At the end of the trick, you must remove one Pirate from the trick (including Mary Thorne and the Tigress played as a Pirate), if any. If several Pirates are present, you choose which one.'),
        "desc_2" => clienttranslate('A removed Pirate earns no capture bonus. When it leads a trick, the next player sets the lead suit.')
    ],
    "stingray" => [
        "name" => clienttranslate('Spotted Stingray'),
        "desc_1" => clienttranslate('Like the White Whale, special cards are destroyed and can\'t win, but the lowest numbered card wins the trick, regardless of suit. If there is a tie, the first one played wins.'),
        "desc_2" => clienttranslate('When several Sea Monsters (Kraken, White Whale, Spotted Stingray) are played in the same trick, the last one played sets the action to be applied.')
    ],
    "last_volley" => [
        "name" => clienttranslate('The Last Volley'),
        "desc_1" => clienttranslate('Does not win a trick. After all other players have played, you play one additional card in the same trick. You will then skip the last trick of the round.'),
        "desc_2" => clienttranslate('If played as your last card of the round, it plays as an Escape. When it leads a trick, the next player sets the lead suit.')
    ],
    "davy_jones" => [
        "name" => clienttranslate('Davy Jones\' Locker'),
        "desc_1" => clienttranslate('Does not win a trick. Destroys all Sea Monsters (Kraken, White Whale, Spotted Stingray) in the trick, regardless of order of play. The highest remaining card wins the trick.'),
        "desc_2" => clienttranslate('You earn 20 bonus points for each Sea Monster destroyed, if you make your bid. When it leads a trick, the next player sets the lead suit.')
    ]
];


$this->_PIRATE_CARDS = [
    1 => [
        "name" => clienttranslate('Rosie D\'Laney'),
        "ability" => clienttranslate('Choose any player, including yourself, to lead the next trick.')
    ],
    2 => [
        "name" => clienttranslate('Bendt the Bandit'),
        "ability" => clienttranslate('Add 2 cards to your hand from the deck and then discard 2 cards.')
    ],
    3 => [
        "name" => clienttranslate('Rascal of Roatan'),
        "ability" => clienttranslate('Bet 0, 10 or 20 points. Earn the points if you bid correctly, lose them if you fail!')
    ],
    4 => [
        "name" => clienttranslate('Juanita Jade'),
        "ability" => clienttranslate('Privately look through any cards not dealt that round to see which are not in play.')
    ],
    5 => [
        "name" => clienttranslate('Harry the Giant'),
        "ability" => clienttranslate('You may choose to change your bid by plus or minus 1, or to leave it the same.')
    ],
    6 => [
        "name" => clienttranslate('Mary Thorne'),
        "ability" => clienttranslate('The winner draws a random card from any player\'s hand (including their own). That player must play this card in the next trick, ignoring suit rules and any other card effects.')
    ]
];

$this->ROUNDS = [
    1 => [1, 2, 3, 4, 5, 6, 7, 8, 9, 10],
    2 => [2, 2, 4, 4, 6, 6, 8, 8, 10, 10],
    3 => [6, 7, 8, 9, 10],
    4 => [5, 5, 5, 5, 5],
    5 => [10, 10, 10, 10, 10, 10, 10, 10, 10, 10],
    6 => [9, 9, 7, 7, 5, 5, 3, 3, 1, 1],
    7 => [1]
];
