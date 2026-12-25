<?php

namespace App\Support;

/**
 * Pure-PHP ISO/IEC 18004 QR Code SVG generator (Byte mode, EC Level L, Versions 1-4).
 * Generates scannable QR SVGs offline with zero external dependencies.
 */
class QrSvg
{
    private const VERSION_SPECS = [
        1 => ['size' => 21, 'dataBytes' => 19, 'ecBytes' => 7, 'align' => []],
        2 => ['size' => 25, 'dataBytes' => 34, 'ecBytes' => 10, 'align' => [6, 18]],
        3 => ['size' => 29, 'dataBytes' => 55, 'ecBytes' => 15, 'align' => [6, 22]],
        4 => ['size' => 33, 'dataBytes' => 80, 'ecBytes' => 20, 'align' => [6, 26]],
    ];

    public static function render(string $text, int $px = 96): string
    {
        $matrix = self::encode($text);
        if ($matrix === null) {
            return '';
        }

        $n = count($matrix);
        $quiet = 2;
        $total = $n + $quiet * 2;
        $rects = '';
        for ($r = 0; $r < $n; $r++) {
            for ($c = 0; $c < $n; $c++) {
                if ($matrix[$r][$c] === 1) {
                    $x = $c + $quiet;
                    $y = $r + $quiet;
                    $rects .= "<rect x=\"{$x}\" y=\"{$y}\" width=\"1\" height=\"1\"/>";
                }
            }
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $total . ' ' . $total . '" width="' . $px . '" height="' . $px . '" shape-rendering="crispEdges" role="img" aria-label="QR Code">'
            . '<rect width="' . $total . '" height="' . $total . '" fill="#ffffff"/>'
            . '<g fill="#0f172a">' . $rects . '</g></svg>';
    }

    private static function encode(string $text): ?array
    {
        $bytes = array_values(unpack('C*', $text) ?: []);
        $len = count($bytes);
        $version = null;
        foreach (self::VERSION_SPECS as $v => $spec) {
            if ($len + 2 <= $spec['dataBytes']) {
                $version = $v;
                break;
            }
        }
        if ($version === null) {
            return null;
        }

        $spec = self::VERSION_SPECS[$version];
        $bits = [];
        // Byte mode indicator: 0100
        self::pushBits($bits, 0b0100, 4);
        // Character count (8 bits for versions 1-9)
        self::pushBits($bits, $len, 8);
        foreach ($bytes as $b) {
            self::pushBits($bits, $b, 8);
        }
        $maxBits = $spec['dataBytes'] * 8;
        $term = min(4, $maxBits - count($bits));
        self::pushBits($bits, 0, $term);
        while (count($bits) % 8 !== 0) {
            $bits[] = 0;
        }
        $pad = [0xEC, 0x11];
        $pi = 0;
        while (count($bits) < $maxBits) {
            self::pushBits($bits, $pad[$pi % 2], 8);
            $pi++;
        }

        $data = [];
        for ($i = 0; $i < count($bits); $i += 8) {
            $val = 0;
            for ($j = 0; $j < 8; $j++) {
                $val = ($val << 1) | $bits[$i + $j];
            }
            $data[] = $val;
        }

        $ec = self::rsEncode($data, $spec['ecBytes']);
        $codewords = array_merge($data, $ec);

        $n = $spec['size'];
        $matrix = array_fill(0, $n, array_fill(0, $n, -1));
        $reserved = array_fill(0, $n, array_fill(0, $n, false));

        self::placeFinder($matrix, $reserved, 0, 0);
        self::placeFinder($matrix, $reserved, 0, $n - 7);
        self::placeFinder($matrix, $reserved, $n - 7, 0);

        for ($i = 8; $i < $n - 8; $i++) {
            $bit = ($i % 2 === 0) ? 1 : 0;
            $matrix[6][$i] = $bit;
            $reserved[6][$i] = true;
            $matrix[$i][6] = $bit;
            $reserved[$i][6] = true;
        }

        if (!empty($spec['align'])) {
            $coords = $spec['align'];
            foreach ($coords as $ar) {
                foreach ($coords as $ac) {
                    if ($reserved[$ar][$ac]) {
                        continue;
                    }
                    self::placeAlignment($matrix, $reserved, $ar, $ac);
                }
            }
        }

        // Dark module
        $matrix[4 * $version + 9][8] = 1;
        $reserved[4 * $version + 9][8] = true;

        // Reserve format info cells
        for ($i = 0; $i < 9; $i++) {
            if ($i !== 6) {
                $reserved[8][$i] = true;
                $reserved[$i][8] = true;
            }
        }
        for ($i = 0; $i < 8; $i++) {
            $reserved[8][$n - 1 - $i] = true;
            $reserved[$n - 1 - $i][8] = true;
        }

        // Place data bits in zig-zag
        $bitStream = [];
        foreach ($codewords as $cw) {
            self::pushBits($bitStream, $cw, 8);
        }
        $bi = 0;
        $up = true;
        for ($col = $n - 1; $col > 0; $col -= 2) {
            if ($col === 6) {
                $col--;
            }
            for ($step = 0; $step < $n; $step++) {
                $r = $up ? ($n - 1 - $step) : $step;
                for ($dx = 0; $dx < 2; $dx++) {
                    $c = $col - $dx;
                    if (!$reserved[$r][$c]) {
                        $matrix[$r][$c] = $bitStream[$bi] ?? 0;
                        $bi++;
                    }
                }
            }
            $up = !$up;
        }

        // Choose best mask (0..7)
        $bestMask = 0;
        $bestScore = PHP_INT_MAX;
        $bestMatrix = $matrix;
        for ($mask = 0; $mask < 8; $mask++) {
            $cand = $matrix;
            for ($r = 0; $r < $n; $r++) {
                for ($c = 0; $c < $n; $c++) {
                    if (!$reserved[$r][$c] && self::maskBit($mask, $r, $c)) {
                        $cand[$r][$c] ^= 1;
                    }
                }
            }
            self::placeFormat($cand, $mask);
            $score = self::penalty($cand);
            if ($score < $bestScore) {
                $bestScore = $score;
                $bestMask = $mask;
                $bestMatrix = $cand;
            }
        }

        return $bestMatrix;
    }

    private static function pushBits(array &$bits, int $val, int $len): void
    {
        for ($i = $len - 1; $i >= 0; $i--) {
            $bits[] = ($val >> $i) & 1;
        }
    }

    private static function placeFinder(array &$m, array &$res, int $r0, int $c0): void
    {
        $n = count($m);
        for ($r = -1; $r <= 7; $r++) {
            for ($c = -1; $c <= 7; $c++) {
                $rr = $r0 + $r;
                $cc = $c0 + $c;
                if ($rr < 0 || $rr >= $n || $cc < 0 || $cc >= $n) {
                    continue;
                }
                $inOuter = $r >= 0 && $r <= 6 && $c >= 0 && $c <= 6;
                $onBorder = $r === 0 || $r === 6 || $c === 0 || $c === 6;
                $inCenter = $r >= 2 && $r <= 4 && $c >= 2 && $c <= 4;
                $m[$rr][$cc] = ($inOuter && ($onBorder || $inCenter)) ? 1 : 0;
                $res[$rr][$cc] = true;
            }
        }
    }

    private static function placeAlignment(array &$m, array &$res, int $cr, int $cc): void
    {
        for ($r = -2; $r <= 2; $r++) {
            for ($c = -2; $c <= 2; $c++) {
                $dark = (abs($r) === 2 || abs($c) === 2 || ($r === 0 && $c === 0)) ? 1 : 0;
                $m[$cr + $r][$cc + $c] = $dark;
                $res[$cr + $r][$cc + $c] = true;
            }
        }
    }

    private static function maskBit(int $mask, int $r, int $c): bool
    {
        return match ($mask) {
            0 => (($r + $c) % 2) === 0,
            1 => ($r % 2) === 0,
            2 => ($c % 3) === 0,
            3 => (($r + $c) % 3) === 0,
            4 => (((intdiv($r, 2) + intdiv($c, 3)) % 2) === 0),
            5 => ((($r * $c) % 2 + ($r * $c) % 3) === 0),
            6 => (((($r * $c) % 2 + ($r * $c) % 3) % 2) === 0),
            default => (((($r + $c) % 2 + ($r * $c) % 3) % 2) === 0),
        };
    }

    private static function placeFormat(array &$m, int $mask): void
    {
        $n = count($m);
        // EC Level L = 01
        $data = (0b01 << 3) | $mask;
        $rem = $data << 10;
        $gen = 0b10100110111;
        for ($i = 14; $i >= 10; $i--) {
            if (($rem >> $i) & 1) {
                $rem ^= $gen << ($i - 10);
            }
        }
        $fmt = (($data << 10) | $rem) ^ 0b101010000010010;

        for ($i = 0; $i <= 5; $i++) {
            $bit = ($fmt >> (14 - $i)) & 1;
            $m[8][$i] = $bit;
            $m[$n - 1 - $i][8] = $bit;
        }
        $m[8][7] = ($fmt >> 8) & 1;
        $m[$n - 7][8] = ($fmt >> 8) & 1;
        $m[8][8] = ($fmt >> 7) & 1;
        $m[8][$n - 8] = ($fmt >> 7) & 1;
        $m[7][8] = ($fmt >> 6) & 1;
        $m[8][$n - 7] = ($fmt >> 6) & 1;

        for ($i = 0; $i < 6; $i++) {
            $bit = ($fmt >> (5 - $i)) & 1;
            $m[5 - $i][8] = $bit;
            $m[8][$n - 6 + $i] = $bit;
        }
    }

    private static function rsEncode(array $data, int $ecCount): array
    {
        static $exp = null;
        static $log = null;
        if ($exp === null) {
            $exp = array_fill(0, 512, 0);
            $log = array_fill(0, 256, 0);
            $x = 1;
            for ($i = 0; $i < 255; $i++) {
                $exp[$i] = $x;
                $log[$x] = $i;
                $x <<= 1;
                if ($x & 0x100) {
                    $x ^= 0x11D;
                }
            }
            for ($i = 255; $i < 512; $i++) {
                $exp[$i] = $exp[$i - 255];
            }
        }

        $gen = [1];
        for ($i = 0; $i < $ecCount; $i++) {
            $next = array_fill(0, count($gen) + 1, 0);
            $factor = $exp[$i];
            foreach ($gen as $j => $g) {
                $next[$j] ^= $g;
                if ($g !== 0) {
                    $next[$j + 1] ^= $exp[$log[$g] + $log[$factor]];
                }
            }
            $gen = $next;
        }

        $buf = array_merge($data, array_fill(0, $ecCount, 0));
        $dataLen = count($data);
        for ($i = 0; $i < $dataLen; $i++) {
            $coef = $buf[$i];
            if ($coef !== 0) {
                $logCoef = $log[$coef];
                for ($j = 0; $j <= $ecCount; $j++) {
                    if ($gen[$j] !== 0) {
                        $buf[$i + $j] ^= $exp[$logCoef + $log[$gen[$j]]];
                    }
                }
            }
        }

        return array_slice($buf, $dataLen);
    }

    private static function penalty(array $m): int
    {
        $n = count($m);
        $score = 0;
        for ($r = 0; $r < $n; $r++) {
            $run = 1;
            for ($c = 1; $c < $n; $c++) {
                if ($m[$r][$c] === $m[$r][$c - 1]) {
                    $run++;
                } else {
                    if ($run >= 5) {
                        $score += 3 + ($run - 5);
                    }
                    $run = 1;
                }
            }
            if ($run >= 5) {
                $score += 3 + ($run - 5);
            }
        }
        for ($c = 0; $c < $n; $c++) {
            $run = 1;
            for ($r = 1; $r < $n; $r++) {
                if ($m[$r][$c] === $m[$r - 1][$c]) {
                    $run++;
                } else {
                    if ($run >= 5) {
                        $score += 3 + ($run - 5);
                    }
                    $run = 1;
                }
            }
            if ($run >= 5) {
                $score += 3 + ($run - 5);
            }
        }
        return $score;
    }
}
