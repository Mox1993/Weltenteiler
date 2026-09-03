<?php

declare(strict_types=1);

namespace Risiko\Tests;

use Risiko\Domain\CardSymbol;
use Risiko\Domain\Continent;
use Risiko\Domain\Territory;
use Risiko\Domain\WorldMap;

/**
 * Die echte Weltkarte als Testfixture.
 * Erzeugt von tools/gen_schema.py - nicht von Hand nachpflegen.
 */
final class MapFixture
{
    public static function world(): WorldMap
    {
        $territories = [];
        $territories[1] = new Territory(1, 'Alaska', 1, CardSymbol::from('infanterie'));
        $territories[2] = new Territory(2, 'Nordwest-Territorium', 1, CardSymbol::from('kavallerie'));
        $territories[3] = new Territory(3, 'Grönland', 1, CardSymbol::from('artillerie'));
        $territories[4] = new Territory(4, 'Alberta', 1, CardSymbol::from('infanterie'));
        $territories[5] = new Territory(5, 'Ontario', 1, CardSymbol::from('kavallerie'));
        $territories[6] = new Territory(6, 'Quebec', 1, CardSymbol::from('artillerie'));
        $territories[7] = new Territory(7, 'Weststaaten', 1, CardSymbol::from('infanterie'));
        $territories[8] = new Territory(8, 'Oststaaten', 1, CardSymbol::from('kavallerie'));
        $territories[9] = new Territory(9, 'Mittelamerika', 1, CardSymbol::from('artillerie'));
        $territories[10] = new Territory(10, 'Venezuela', 2, CardSymbol::from('infanterie'));
        $territories[11] = new Territory(11, 'Peru', 2, CardSymbol::from('kavallerie'));
        $territories[12] = new Territory(12, 'Brasilien', 2, CardSymbol::from('artillerie'));
        $territories[13] = new Territory(13, 'Argentinien', 2, CardSymbol::from('infanterie'));
        $territories[14] = new Territory(14, 'Island', 3, CardSymbol::from('kavallerie'));
        $territories[15] = new Territory(15, 'Skandinavien', 3, CardSymbol::from('artillerie'));
        $territories[16] = new Territory(16, 'Großbritannien', 3, CardSymbol::from('infanterie'));
        $territories[17] = new Territory(17, 'Nordeuropa', 3, CardSymbol::from('kavallerie'));
        $territories[18] = new Territory(18, 'Ukraine', 3, CardSymbol::from('artillerie'));
        $territories[19] = new Territory(19, 'Westeuropa', 3, CardSymbol::from('infanterie'));
        $territories[20] = new Territory(20, 'Südeuropa', 3, CardSymbol::from('kavallerie'));
        $territories[21] = new Territory(21, 'Nordafrika', 4, CardSymbol::from('artillerie'));
        $territories[22] = new Territory(22, 'Ägypten', 4, CardSymbol::from('infanterie'));
        $territories[23] = new Territory(23, 'Ostafrika', 4, CardSymbol::from('kavallerie'));
        $territories[24] = new Territory(24, 'Kongo', 4, CardSymbol::from('artillerie'));
        $territories[25] = new Territory(25, 'Südafrika', 4, CardSymbol::from('infanterie'));
        $territories[26] = new Territory(26, 'Madagaskar', 4, CardSymbol::from('kavallerie'));
        $territories[27] = new Territory(27, 'Ural', 5, CardSymbol::from('artillerie'));
        $territories[28] = new Territory(28, 'Sibirien', 5, CardSymbol::from('infanterie'));
        $territories[29] = new Territory(29, 'Jakutien', 5, CardSymbol::from('kavallerie'));
        $territories[30] = new Territory(30, 'Kamtschatka', 5, CardSymbol::from('artillerie'));
        $territories[31] = new Territory(31, 'Irkutsk', 5, CardSymbol::from('infanterie'));
        $territories[32] = new Territory(32, 'Mongolei', 5, CardSymbol::from('kavallerie'));
        $territories[33] = new Territory(33, 'Japan', 5, CardSymbol::from('artillerie'));
        $territories[34] = new Territory(34, 'Afghanistan', 5, CardSymbol::from('infanterie'));
        $territories[35] = new Territory(35, 'China', 5, CardSymbol::from('kavallerie'));
        $territories[36] = new Territory(36, 'Mittlerer Osten', 5, CardSymbol::from('artillerie'));
        $territories[37] = new Territory(37, 'Indien', 5, CardSymbol::from('infanterie'));
        $territories[38] = new Territory(38, 'Siam', 5, CardSymbol::from('kavallerie'));
        $territories[39] = new Territory(39, 'Indonesien', 6, CardSymbol::from('artillerie'));
        $territories[40] = new Territory(40, 'Neuguinea', 6, CardSymbol::from('infanterie'));
        $territories[41] = new Territory(41, 'Westaustralien', 6, CardSymbol::from('kavallerie'));
        $territories[42] = new Territory(42, 'Ostaustralien', 6, CardSymbol::from('artillerie'));

        $continents = [];
        $continents[1] = new Continent(1, 'Nordamerika', 5, [1, 2, 3, 4, 5, 6, 7, 8, 9]);
        $continents[2] = new Continent(2, 'Südamerika', 2, [10, 11, 12, 13]);
        $continents[3] = new Continent(3, 'Europa', 5, [14, 15, 16, 17, 18, 19, 20]);
        $continents[4] = new Continent(4, 'Afrika', 3, [21, 22, 23, 24, 25, 26]);
        $continents[5] = new Continent(5, 'Asien', 7, [27, 28, 29, 30, 31, 32, 33, 34, 35, 36, 37, 38]);
        $continents[6] = new Continent(6, 'Australien', 2, [39, 40, 41, 42]);

        $adjacency = [
            1 => [2, 4, 30],
            2 => [1, 3, 4, 5],
            3 => [2, 5, 6, 14],
            4 => [1, 2, 5, 7],
            5 => [2, 3, 4, 6, 7, 8],
            6 => [3, 5, 8],
            7 => [4, 5, 8, 9],
            8 => [5, 6, 7, 9],
            9 => [7, 8, 10],
            10 => [9, 11, 12],
            11 => [10, 12, 13],
            12 => [10, 11, 13, 21],
            13 => [11, 12],
            14 => [3, 15, 16],
            15 => [14, 16, 17, 18],
            16 => [14, 15, 17, 19],
            17 => [15, 16, 18, 19, 20],
            18 => [15, 17, 20, 27, 34, 36],
            19 => [16, 17, 20, 21],
            20 => [17, 18, 19, 21, 22, 36],
            21 => [12, 19, 20, 22, 23, 24],
            22 => [20, 21, 23, 36],
            23 => [21, 22, 24, 25, 26, 36],
            24 => [21, 23, 25],
            25 => [23, 24, 26],
            26 => [23, 25],
            27 => [18, 28, 34, 35],
            28 => [27, 29, 31, 32, 35],
            29 => [28, 30, 31],
            30 => [1, 29, 31, 32, 33],
            31 => [28, 29, 30, 32],
            32 => [28, 30, 31, 33, 35],
            33 => [30, 32],
            34 => [18, 27, 35, 36, 37],
            35 => [27, 28, 32, 34, 37, 38],
            36 => [18, 20, 22, 23, 34, 37],
            37 => [34, 35, 36, 38],
            38 => [35, 37, 39],
            39 => [38, 40, 41],
            40 => [39, 41, 42],
            41 => [39, 40, 42],
            42 => [40, 41],
        ];

        return new WorldMap($territories, $continents, $adjacency);
    }
}
