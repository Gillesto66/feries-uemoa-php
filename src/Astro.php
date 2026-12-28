<?php

declare(strict_types=1);

namespace Gillesto66\FeriesUemoa;

/** Position du Soleil et de la Lune (Meeus, Astronomical Algorithms, chapitres 12, 25 et 47, séries abrégées). */
final class Astro
{
    /** @var array{lr: list<list<int>>, b: list<list<int>>} */
    private array $series;

    /** @param array{lr: list<list<int>>, b: list<list<int>>} $series */
    public function __construct(array $series)
    {
        $this->series = $series;
    }

    private static function sin(float $d): float
    {
        return sin($d * (M_PI / 180));
    }

    private static function cos(float $d): float
    {
        return cos($d * (M_PI / 180));
    }

    private static function deg(float $r): float
    {
        return $r / (M_PI / 180);
    }

    private static function mod(float $x, float $m): float
    {
        return $x - $m * floor($x / $m);
    }

    private static function borne(float $x): float
    {
        return max(-1.0, min(1.0, $x));
    }

    private static function deltaT(float $jd): float
    {
        $t = ($jd - 2451545) / 365.25;
        return (62.92 + 0.32217 * $t + 0.005589 * $t * $t) / 86400;
    }

    /** @return array{float, float, float} longitude, latitude, distance */
    private static function soleil(float $jde): array
    {
        $T = ($jde - 2451545) / 36525;
        $L = 280.46646 + 36000.76983 * $T + 0.0003032 * $T * $T;
        $M = 357.52911 + 35999.05029 * $T - 0.0001537 * $T * $T;
        $C = (1.914602 - 0.004817 * $T) * self::sin($M) + (0.019993 - 0.000101 * $T) * self::sin(2 * $M) + 0.000289 * self::sin(3 * $M);
        return [self::mod($L + $C - 0.00569 - 0.00478 * self::sin(125.04 - 1934.136 * $T), 360), 0.0, 149598000.0];
    }

    /** @return array{float, float, float} longitude, latitude, distance en km */
    private function lune(float $jde): array
    {
        $T = ($jde - 2451545) / 36525;
        $Lp = 218.3164477 + 481267.88123421 * $T - 0.0015786 * $T * $T;
        $D = 297.8501921 + 445267.1114034 * $T - 0.0018819 * $T * $T;
        $M = 357.5291092 + 35999.0502909 * $T - 0.0001536 * $T * $T;
        $Mp = 134.9633964 + 477198.8675055 * $T + 0.0087414 * $T * $T;
        $F = 93.272095 + 483202.0175233 * $T - 0.0036539 * $T * $T;
        $E = 1 - 0.002516 * $T - 0.0000074 * $T * $T;
        $A1 = 119.75 + 131.849 * $T;
        $A2 = 53.09 + 479264.29 * $T;
        $A3 = 313.45 + 481266.484 * $T;
        $e = [1.0, $E, $E * $E];
        $l = 3958 * self::sin($A1) + 1962 * self::sin($Lp - $F) + 318 * self::sin($A2);
        $r = 0.0;
        foreach ($this->series['lr'] as [$d, $m, $p, $f, $cl, $cr]) {
            $a = $d * $D + $m * $M + $p * $Mp + $f * $F;
            $l += $cl * $e[abs($m)] * self::sin($a);
            $r += $cr * $e[abs($m)] * self::cos($a);
        }
        $b = -2235 * self::sin($Lp) + 382 * self::sin($A3) + 175 * self::sin($A1 - $F) + 175 * self::sin($A1 + $F)
            + 127 * self::sin($Lp - $Mp) - 115 * self::sin($Lp + $Mp);
        foreach ($this->series['b'] as [$d, $m, $p, $f, $cb]) {
            $b += $cb * $e[abs($m)] * self::sin($d * $D + $m * $M + $p * $Mp + $f * $F);
        }
        $nut = -0.00478 * self::sin(125.04 - 1934.136 * $T);
        return [self::mod($Lp + $l / 1e6 + $nut, 360), $b / 1e6, 385000.56 + $r / 1000];
    }

    /**
     * @param array{float, float, float} $astre
     * @return array{float, float} hauteur géocentrique et azimut
     */
    private static function horizon(array $astre, float $jd, float $lat, float $lon): array
    {
        [$al, $ab] = $astre;
        $T = ($jd - 2451545) / 36525;
        $eps = 23.439291 - 0.0130042 * $T;
        $ra = self::deg(atan2(self::sin($al) * self::cos($eps) - (self::sin($ab) / self::cos($ab)) * self::sin($eps), self::cos($al)));
        $dec = self::deg(asin(self::borne(self::sin($ab) * self::cos($eps) + self::cos($ab) * self::sin($eps) * self::sin($al))));
        $H = self::mod(280.46061837 + 360.98564736629 * ($jd - 2451545) + $lon - $ra, 360);
        return [
            self::deg(asin(self::borne(self::sin($lat) * self::sin($dec) + self::cos($lat) * self::cos($dec) * self::cos($H)))),
            self::deg(atan2(self::sin($H), self::cos($H) * self::sin($lat) - (self::sin($dec) / self::cos($dec)) * self::cos($lat))),
        ];
    }

    /** Instant (JD en temps universel) de la conjonction de la lunaison k (k = 0 : 6 janvier 2000). */
    public function conjonction(int $k): float
    {
        $jde = 2451550.09766 + 29.530588861 * $k;
        for ($i = 0; $i < 6; $i++) {
            $jde -= (self::mod($this->lune($jde)[0] - self::soleil($jde)[0] + 180, 360) - 180) / 12.190749;
        }
        return $jde - self::deltaT($jde);
    }

    private static function coucher(int $midi, float $lat, float $lon): float
    {
        $t = $midi - $lon / 360 + 0.25;
        for ($i = 0; $i < 6; $i++) {
            $s = self::soleil($t + self::deltaT($t));
            $h = self::horizon($s, $t, $lat, $lon)[0];
            $t += (-0.8333 - $h) / ((self::horizon($s, $t + 0.001, $lat, $lon)[0] - $h) / 0.001);
        }
        return $t;
    }

    /** @param array{float, float, float} $astre */
    private static function seuil(array $astre): float
    {
        return 0.7275 * self::deg(asin(6378.14 / $astre[2])) - 0.5667;
    }

    private function ecart(float $t, float $lat, float $lon): float
    {
        $l = $this->lune($t + self::deltaT($t));
        return self::horizon($l, $t, $lat, $lon)[0] - self::seuil($l);
    }

    /** Règle dite d'Umm al-Qura. */
    public function luneApresSoleil(int $midi, float $conj, float $lat, float $lon): bool
    {
        $s = self::coucher($midi, $lat, $lon);
        return $conj < $s && $this->ecart($s, $lat, $lon) > 0;
    }

    /** Paramètre q de Yallop (1997). -99 si la Lune est déjà couchée. */
    public function yallop(int $midi, float $conj, float $lat, float $lon): float
    {
        $s = self::coucher($midi, $lat, $lon);
        if ($conj >= $s || $this->ecart($s, $lat, $lon) <= 0) {
            return -99.0;
        }
        $m = $s;
        for ($i = 0; $i < 8; $i++) {
            $f = $this->ecart($m, $lat, $lon);
            $m += $f / (($f - $this->ecart($m + 0.001, $lat, $lon)) / 0.001);
        }
        $t = $s + (4 / 9) * ($m - $s);
        $l = $this->lune($t + self::deltaT($t));
        [$hl, $al] = self::horizon($l, $t, $lat, $lon);
        [$ho, $ao] = self::horizon(self::soleil($t + self::deltaT($t)), $t, $lat, $lon);
        $arcl = self::deg(acos(self::borne(self::sin($hl) * self::sin($ho) + self::cos($hl) * self::cos($ho) * self::cos($al - $ao))));
        $par = self::deg(asin(6378.14 / $l[2]));
        $w = 60 * 0.27245 * $par * (1 + self::sin($hl) * self::sin($par)) * (1 - self::cos($arcl));
        return ($hl - $ho - (11.8371 - 6.3226 * $w + 0.7319 * $w * $w - 0.1018 * $w * $w * $w)) / 10;
    }
}
