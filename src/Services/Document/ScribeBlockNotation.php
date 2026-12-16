<?php

declare(strict_types=1);

/*
 * This file is part of «Birchbark Literacy from Medieval Rus» database.
 *
 * Copyright (c) Department of Linguistic and Literary Studies of the University of Padova
 *
 * «Birchbark Literacy from Medieval Rus» database is free software:
 * you can redistribute it and/or modify it under the terms of the
 * GNU General Public License as published by the Free Software Foundation, version 3.
 *
 * «Birchbark Literacy from Medieval Rus» database is distributed
 * in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even
 * the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 * See the GNU General Public License for more details.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code. If you have not received
 * a copy of the GNU General Public License along with
 * «Birchbark Literacy from Medieval Rus» database,
 * see <http://www.gnu.org/licenses/>.
 */

namespace App\Services\Document;

final class ScribeBlockNotation
{
    private const MARKER = '~\{(?<braces>[^{}]*\bблок\s+[^{}]*)\}|\[(?<brackets>(?:грамота\s+\d+,\s*)?блок\s+[^\[\]]+)\]~u';

    /** @return array<string, ?string> */
    public static function memberships(string $date): array
    {
        preg_match_all(self::MARKER, $date, $matches, \PREG_SET_ORDER | \PREG_UNMATCHED_AS_NULL);
        $memberships = [];
        foreach ($matches as $match) {
            preg_match('/^грамота\s+(\d+),/u', '[' === $match[0][0] ? $match['brackets'] : '', $part);
            foreach (self::names($match[0]) as $name) {
                $memberships[$name] = isset($part[1]) ? 'Только грамота № '.$part[1] : null;
            }
        }

        return $memberships;
    }

    public static function withoutDisplayedBlocks(string $date, array $names): string
    {
        return trim(preg_replace_callback(self::MARKER, static function (array $match) use ($names): string {
            $marked = self::names($match[0]);
            if ([] === $marked || array_diff($marked, $names)) {
                return $match[0];
            }

            if (preg_match('/^\[(грамота\s+\d+),/u', $match[0], $part)) {
                return '['.$part[1].']';
            }

            return '';
        }, $date));
    }

    private static function names(string $marker): array
    {
        preg_match_all('/\bблок\s+([^}»\],+]+)/u', $marker, $names);

        return array_map(static fn (string $name): string => 'Блок '.trim($name), $names[1]);
    }
}
