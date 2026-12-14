<?php
/** Generator QR Code murni PHP (tanpa pustaka). Mode byte, koreksi error level M, versi 1-6. */
class QrCode
{
    private static $EC = [1 => [10, [[1, 16]]], 2 => [16, [[1, 28]]], 3 => [26, [[1, 44]]],
                          4 => [18, [[2, 32]]], 5 => [24, [[2, 43]]], 6 => [16, [[4, 27]]]];
    private static $ALIGN = [1 => [], 2 => [6, 18], 3 => [6, 22], 4 => [6, 26], 5 => [6, 30], 6 => [6, 34]];
    private static $exp = null, $log = null;

    private static function init(): void {
        if (self::$exp !== null) return;
        $exp = array_fill(0, 512, 0); $log = array_fill(0, 256, 0); $x = 1;
        for ($i = 0; $i < 255; $i++) { $exp[$i] = $x; $log[$x] = $i; $x <<= 1; if ($x & 0x100) $x ^= 0x11D; }
        for ($i = 255; $i < 512; $i++) $exp[$i] = $exp[$i - 255];
        self::$exp = $exp; self::$log = $log;
    }
    private static function gmul($a, $b) { return ($a == 0 || $b == 0) ? 0 : self::$exp[self::$log[$a] + self::$log[$b]]; }
    private static function rsGen($n) {
        $g = [1];
        for ($i = 0; $i < $n; $i++) {
            $ng = array_fill(0, count($g) + 1, 0);
            foreach ($g as $j => $c) { $ng[$j] ^= $c; $ng[$j + 1] ^= self::gmul($c, self::$exp[$i]); }
            $g = $ng;
        }
        return $g;
    }
    private static function rsRem($data, $n) {
        $g = self::rsGen($n); $rem = array_fill(0, $n, 0);
        foreach ($data as $b) {
            $f = $b ^ $rem[0]; array_shift($rem); $rem[] = 0;
            if ($f) for ($i = 0; $i < $n; $i++) $rem[$i] ^= self::gmul($g[$i + 1], $f);
        }
        return $rem;
    }
    private static function capacity($v) { $s = 0; foreach (self::$EC[$v][1] as $gb) $s += $gb[0] * $gb[1]; return $s; }

    private static function codewords(string $data): array {
        $v = null;
        for ($i = 1; $i <= 6; $i++) if (strlen($data) + 2 <= self::capacity($i)) { $v = $i; break; }
        if ($v === null) throw new Exception('Data terlalu panjang untuk QR');
        $cap = self::capacity($v);
        $bits = '0100' . str_pad(decbin(strlen($data)), 8, '0', STR_PAD_LEFT);
        for ($i = 0; $i < strlen($data); $i++) $bits .= str_pad(decbin(ord($data[$i])), 8, '0', STR_PAD_LEFT);
        $bits .= str_repeat('0', min(4, $cap * 8 - strlen($bits)));
        $bits .= str_repeat('0', (8 - strlen($bits) % 8) % 8);
        $cw = [];
        for ($i = 0; $i < strlen($bits); $i += 8) $cw[] = bindec(substr($bits, $i, 8));
        $pad = [0xEC, 0x11]; $k = 0;
        while (count($cw) < $cap) { $cw[] = $pad[$k % 2]; $k++; }
        [$ecLen, $groups] = self::$EC[$v];
        $blocks = []; $pos = 0;
        foreach ($groups as [$count, $size]) for ($i = 0; $i < $count; $i++) { $blocks[] = array_slice($cw, $pos, $size); $pos += $size; }
        $ecs = array_map(fn($b) => self::rsRem($b, $ecLen), $blocks);
        $out = []; $max = max(array_map('count', $blocks));
        for ($i = 0; $i < $max; $i++) foreach ($blocks as $b) if ($i < count($b)) $out[] = $b[$i];
        for ($i = 0; $i < $ecLen; $i++) foreach ($ecs as $e) $out[] = $e[$i];
        return [$v, $out];
    }

    public static function matrix(string $text): array {
        self::init();
        [$v, $codewords] = self::codewords($text);
        $size = 17 + 4 * $v;
        $mod = array_fill(0, $size, array_fill(0, $size, false));
        $fn  = array_fill(0, $size, array_fill(0, $size, false));
        $setf = function ($x, $y, $dark) use (&$mod, &$fn) { $mod[$y][$x] = $dark; $fn[$y][$x] = true; };
        $finder = function ($cx, $cy) use ($size, $setf) {
            for ($dy = -4; $dy <= 4; $dy++) for ($dx = -4; $dx <= 4; $dx++) {
                $x = $cx + $dx; $y = $cy + $dy;
                if ($x >= 0 && $x < $size && $y >= 0 && $y < $size) { $d = max(abs($dx), abs($dy)); $setf($x, $y, $d != 2 && $d != 4); }
            }
        };
        $finder(3, 3); $finder($size - 4, 3); $finder(3, $size - 4);
        for ($i = 8; $i < $size - 8; $i++) { $setf(6, $i, $i % 2 == 0); $setf($i, 6, $i % 2 == 0); }
        $ap = self::$ALIGN[$v]; $n = count($ap);
        foreach ($ap as $i => $cy) foreach ($ap as $j => $cx) {
            if (($i == 0 && $j == 0) || ($i == 0 && $j == $n - 1) || ($i == $n - 1 && $j == 0)) continue;
            for ($dy = -2; $dy <= 2; $dy++) for ($dx = -2; $dx <= 2; $dx++) $setf($cx + $dx, $cy + $dy, max(abs($dx), abs($dy)) != 1);
        }
        $drawFormat = function ($mask) use ($size, $setf) {
            $data = $mask; $rem = $data;               // level M = 00
            for ($i = 0; $i < 10; $i++) $rem = ($rem << 1) ^ (($rem >> 9) * 0x537);
            $bits = (($data << 10) | $rem) ^ 0x5412;
            $bit = fn($i) => (($bits >> $i) & 1) == 1;
            for ($i = 0; $i < 6; $i++) $setf(8, $i, $bit($i));
            $setf(8, 7, $bit(6)); $setf(8, 8, $bit(7)); $setf(7, 8, $bit(8));
            for ($i = 9; $i < 15; $i++) $setf(14 - $i, 8, $bit($i));
            for ($i = 0; $i < 8; $i++) $setf($size - 1 - $i, 8, $bit($i));
            for ($i = 8; $i < 15; $i++) $setf(8, $size - 15 + $i, $bit($i));
            $setf(8, $size - 8, true);
        };
        $drawFormat(0);

        $all = [];
        foreach ($codewords as $c) for ($k = 7; $k >= 0; $k--) $all[] = ($c >> $k) & 1;
        $i = 0; $right = $size - 1;
        while ($right >= 1) {
            if ($right == 6) $right = 5;
            for ($vert = 0; $vert < $size; $vert++) for ($j = 0; $j < 2; $j++) {
                $x = $right - $j; $upward = (($right + 1) & 2) == 0;
                $y = $upward ? $size - 1 - $vert : $vert;
                if (!$fn[$y][$x] && $i < count($all)) { $mod[$y][$x] = $all[$i] == 1; $i++; }
            }
            $right -= 2;
        }
        $masks = [
            fn($x, $y) => ($x + $y) % 2 == 0, fn($x, $y) => $y % 2 == 0, fn($x, $y) => $x % 3 == 0,
            fn($x, $y) => ($x + $y) % 3 == 0, fn($x, $y) => (intdiv($x, 3) + intdiv($y, 2)) % 2 == 0,
            fn($x, $y) => $x * $y % 2 + $x * $y % 3 == 0, fn($x, $y) => ($x * $y % 2 + $x * $y % 3) % 2 == 0,
            fn($x, $y) => (($x + $y) % 2 + $x * $y % 3) % 2 == 0,
        ];
        $penalty = function ($m) use ($size) {
            $score = 0; $t = [];
            for ($y = 0; $y < $size; $y++) for ($x = 0; $x < $size; $x++) $t[$x][$y] = $m[$y][$x];
            foreach ([$m, $t] as $grid) foreach ($grid as $row) {
                $run = 1;
                for ($k = 1; $k < $size; $k++) {
                    if ($row[$k] === $row[$k - 1]) $run++;
                    else { if ($run >= 5) $score += $run - 2; $run = 1; }
                }
                if ($run >= 5) $score += $run - 2;
                $s = implode('', array_map(fn($c) => $c ? '1' : '0', $row));
                $score += 40 * (substr_count($s, '10111010000') + substr_count($s, '00001011101'));
            }
            for ($y = 0; $y < $size - 1; $y++) for ($x = 0; $x < $size - 1; $x++)
                if ($m[$y][$x] === $m[$y][$x + 1] && $m[$y][$x] === $m[$y + 1][$x] && $m[$y][$x] === $m[$y + 1][$x + 1]) $score += 3;
            $dark = 0; foreach ($m as $r) foreach ($r as $c) if ($c) $dark++;
            return $score + 10 * intdiv(abs($dark * 20 - $size * $size * 10), $size * $size);
        };
        $best = null; $bestMask = 0;
        foreach ($masks as $mk => $f) {
            $m = $mod;
            for ($y = 0; $y < $size; $y++) for ($x = 0; $x < $size; $x++) if (!$fn[$y][$x] && $f($x, $y)) $m[$y][$x] = !$m[$y][$x];
            $p = $penalty($m);
            if ($best === null || $p < $best[0]) { $best = [$p, $m]; $bestMask = $mk; }
        }
        $mod = $best[1];
        $drawFormat($bestMask);
        return $mod;
    }

    public static function svg(string $text, int $scale = 8, int $border = 4): string {
        $m = self::matrix($text); $n = count($m); $d = '';
        foreach ($m as $y => $row) {
            $x = 0;
            while ($x < $n) {
                if ($row[$x]) { $s = $x; while ($x < $n && $row[$x]) $x++; $d .= 'M' . ($s + $border) . ',' . ($y + $border) . 'h' . ($x - $s) . 'v1h-' . ($x - $s) . 'z'; }
                else $x++;
            }
        }
        $t = $n + 2 * $border;
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $t . ' ' . $t . '" width="' . ($t * $scale) . '" height="' . ($t * $scale)
             . '" shape-rendering="crispEdges"><rect width="100%" height="100%" fill="#fff"/><path d="' . $d . '" fill="#0b2a6f"/></svg>';
    }
}
