<?php

declare(strict_types=1);

namespace Gillesto66\FeriesUemoa;

use InvalidArgumentException;

/**
 * Jours fériés et jours ouvrés des huit pays de l'UEMOA.
 *
 * Mêmes résultats que les versions TypeScript et Python, contrôlés par des vecteurs communs.
 * Chaque férié est un tableau : date, id, nom, statut, aVerifier, et parfois calculee et source.
 * Options : methode, surcharges, exceptionnels, repos.
 */
final class Feries
{
    public const METHODES = ['mecque', 'croissant', 'tabulaire'];
    private const SEUIL_CROISSANT = -0.014;
    private const ECART_MAX = 10;

    /** @var array<string, mixed>|null */
    private static ?array $d = null;
    private static ?Astro $astro = null;
    /** @var array<string, int> */
    private static array $debuts = [];

    /** @return array<string, mixed> */
    private static function donnees(): array
    {
        return self::$d ??= json_decode(Donnees::JSON, true, 64, JSON_THROW_ON_ERROR);
    }

    /** @return array<string, mixed> */
    private static function fiche(string $pays): array
    {
        return self::donnees()['pays'][$pays] ?? throw new InvalidArgumentException("pays inconnu : $pays");
    }

    /**
     * Pays couverts, avec le niveau de sourçage de chacun.
     * @return list<array<string, mixed>>
     */
    public static function pays(): array
    {
        $r = [];
        foreach (self::donnees()['pays'] as $code => $p) {
            $r[] = ['code' => $code, 'nom' => $p['nom'], 'de' => $p['de'], 'sourcage' => $p['sourcage'], 'methode' => $p['methode'],
                'calibration' => $p['calibration'], 'note' => $p['note'], 'sources' => $p['sources']];
        }
        return $r;
    }

    private static function div(int $a, int $b): int
    {
        return (int) floor($a / $b);
    }

    private static function versJour(int $a, int $m, int $j): int
    {
        $x = self::div(14 - $m, 12);
        $y = $a + 4800 - $x;
        $z = $m + 12 * $x - 3;
        return $j + self::div(153 * $z + 2, 5) + 365 * $y + self::div($y, 4) - self::div($y, 100) + self::div($y, 400) - 32045;
    }

    /** @return array{int, int, int} */
    private static function depuisJour(int $n): array
    {
        $a = $n + 32044;
        $b = self::div(4 * $a + 3, 146097);
        $c = $a - self::div(146097 * $b, 4);
        $d = self::div(4 * $c + 3, 1461);
        $e = $c - self::div(1461 * $d, 4);
        $m = self::div(5 * $e + 2, 153);
        return [100 * $b + $d - 4800 + self::div($m, 10), $m + 3 - 12 * self::div($m, 10), $e - self::div(153 * $m + 2, 5) + 1];
    }

    private static function iso(int $n): string
    {
        return sprintf('%04d-%02d-%02d', ...self::depuisJour($n));
    }

    private static function lire(string $date): int
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $date, $m)) {
            $n = self::versJour((int) $m[1], (int) $m[2], (int) $m[3]);
            if (self::iso($n) === $date) {
                return $n;
            }
        }
        throw new InvalidArgumentException("date invalide (AAAA-MM-JJ attendu) : $date");
    }

    private static function semaine(int $n): int
    {
        return ($n + 1) % 7;
    }

    private static function verifierAnnee(int $a, int $de, int $jusque): int
    {
        if ($a < $de || $a > $jusque) {
            throw new InvalidArgumentException("année hors de la couverture ($de à $jusque) : $a");
        }
        return $a;
    }

    /** Dimanche de Pâques (calendrier grégorien). */
    public static function paques(int $annee): string
    {
        return self::iso(self::paquesJour(self::verifierAnnee($annee, 1583, 9999)));
    }

    private static function paquesJour(int $y): int
    {
        $a = $y % 19;
        $b = intdiv($y, 100);
        $c = $y % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $n = $h + $l - 7 * $m + 114;
        return self::versJour($y, intdiv($n, 31), $n % 31 + 1);
    }

    /** @param array{float|int, float|int} $lieu */
    private static function debutMois(int $h, int $m, string $methode, array $lieu): int
    {
        if ($methode === 'tabulaire') {
            return self::div(11 * $h + 3, 30) + 354 * $h + 30 * $m - self::div($m - 1, 2) + 1948440 - 385 + 1;
        }
        [$lat, $lon] = array_map('floatval', $methode === 'mecque' ? self::donnees()['mecque'] : $lieu);
        $cle = "$methode/$lat/$lon/" . ($h * 12 + $m);
        if (!isset(self::$debuts[$cle])) {
            $astro = self::$astro ??= new Astro(self::donnees()['lune']);
            // La lunaison 0 de Meeus (6 janvier 2000) ouvre le mois de chawwal 1420.
            $conj = $astro->conjonction(($h - 1420) * 12 + $m - 10);
            $jour = (int) floor($conj + 0.5 + $lon / 360);
            for ($i = 0; $i < 4; $i++, $jour++) {
                if ($methode === 'mecque' ? $astro->luneApresSoleil($jour, $conj, $lat, $lon)
                    : $astro->yallop($jour, $conj, $lat, $lon) > self::SEUIL_CROISSANT) {
                    break;
                }
            }
            self::$debuts[$cle] = $jour + 1;
        }
        return self::$debuts[$cle];
    }

    private static function verifierMethode(string $m): string
    {
        return in_array($m, self::METHODES, true) ? $m : throw new InvalidArgumentException("méthode inconnue : $m");
    }

    /** Premier jour calculé d'un mois hégirien (1 mouharram, 9 ramadan, 12 dhou al-hijja). */
    public static function debutMoisHegirien(int $annee, int $mois, string $methode = 'mecque', string $pays = 'BJ'): string
    {
        self::verifierAnnee($annee, 1390, 1530);
        if ($mois < 1 || $mois > 12) {
            throw new InvalidArgumentException("mois hégirien invalide : $mois");
        }
        return self::iso(self::debutMois($annee, $mois, self::verifierMethode($methode), self::fiche($pays)['lieu']));
    }

    /**
     * Jours fériés d'une année civile, dans l'ordre.
     * @param array<string, mixed> $options
     * @return list<array<string, mixed>>
     */
    public static function feries(int $annee, string $pays = 'BJ', array $options = []): array
    {
        $p = self::fiche($pays);
        self::verifierAnnee($annee, $p['de'], self::donnees()['anneeMax']);
        $methode = self::verifierMethode($options['methode'] ?? $p['methode']);
        $regles = array_column($p['fetes'], null, 'id');
        $dans = static fn (array $r, int $jour): bool => self::depuisJour($jour)[0] >= ($r['de'] ?? 0) && self::depuisJour($jour)[0] <= ($r['a'] ?? 9999);
        $annonces = [];
        foreach ($options['surcharges'] ?? [] as $s) {
            if (($regles[$s['fete']]['r'] ?? null) !== 'hegire') {
                throw new InvalidArgumentException("surcharge : fête musulmane inconnue pour $pays : {$s['fete']}");
            }
            $annonces[] = [$s['fete'], self::lire($s['date']), 'officielle', $s['source'] ?? null];
        }
        foreach (self::donnees()['surcharges'][$pays] ?? [] as [$fete, $date, $statut, $source]) {
            $annonces[] = [$fete, self::lire($date), $statut, $source];
        }
        $L = [];
        foreach ($p['fetes'] as $f) {
            $base = ['id' => $f['id'], 'nom' => $f['nom'], 'aVerifier' => $f['aVerifier'] ?? false];
            $plus = $f['plus'] ?? 0;
            if ($f['r'] !== 'hegire') {
                if ($f['r'] === 'fixe') {
                    $jour = self::versJour($annee, $f['mois'], $f['jour']);
                } elseif ($f['r'] === 'paques') {
                    $jour = self::paquesJour($annee) + $plus;
                } else {
                    $un = self::versJour($annee, $f['mois'], 1);
                    $jour = $un + ($f['semaine'] - self::semaine($un) + 7) % 7 + 7 * ($f['n'] - 1) + $plus;
                }
                $L[] = $base + ['jour' => $jour, 'statut' => 'certaine'];
                continue;
            }
            $h0 = self::div(($annee - 622) * 33, 32);
            for ($h = $h0 - 1; $h <= $h0 + 2; $h++) {
                $c = self::debutMois($h, $f['mois'], $methode, $p['lieu']) + $f['jour'] - 1 + $plus;
                $x = $base + ['jour' => $c, 'statut' => 'previsionnelle'];
                // Les annonces de l'utilisateur passent avant celles du paquet.
                foreach ($annonces as [$fete, $jour, $statut, $source]) {
                    if ($fete === $f['id'] && abs($jour - $c) <= self::ECART_MAX) {
                        $x = $base + ['jour' => $jour, 'statut' => $statut, 'calculee' => $c, 'source' => $source];
                        break;
                    }
                }
                $L[] = $x;
            }
        }
        $L = array_values(array_filter($L, static fn (array $x): bool => $dans($regles[$x['id']], $x['jour'])));
        foreach ($p['reports'] as $r) {
            foreach ($L as $x) {
                if (self::semaine($x['jour']) === 0 && ($r['fetes'] === '*' || in_array($x['id'], $r['fetes'], true)) && $x['id'] !== 'paques' && $dans($r, $x['jour'])) {
                    $L[] = ['id' => $x['id'] . '-lendemain', 'nom' => 'Lendemain férié : ' . $x['nom'], 'aVerifier' => $x['aVerifier'], 'jour' => $x['jour'] + 1, 'statut' => $x['statut']];
                }
            }
        }
        foreach ($options['exceptionnels'] ?? [] as $e) {
            $L[] = ['id' => 'exceptionnel', 'nom' => $e['nom'], 'aVerifier' => false, 'jour' => self::lire($e['date']), 'statut' => 'officielle', 'source' => $e['source'] ?? null];
        }
        $L = array_filter($L, static fn (array $x): bool => self::depuisJour($x['jour'])[0] === $annee);
        usort($L, static fn (array $a, array $b): int => $a['jour'] <=> $b['jour'] ?: strcmp($a['id'], $b['id']));
        return array_map(static function (array $x): array {
            $f = ['date' => self::iso($x['jour']), 'id' => $x['id'], 'nom' => $x['nom'], 'statut' => $x['statut'], 'aVerifier' => $x['aVerifier']];
            if (isset($x['calculee'])) {
                $f['calculee'] = self::iso($x['calculee']);
            }
            if (isset($x['source'])) {
                $f['source'] = $x['source'];
            }
            return $f;
        }, $L);
    }

    /**
     * Lecture jour par jour : les années déjà calculées pendant l'appel sont gardées.
     * @param array<string, mixed> $options
     * @return callable(int): list<array<string, mixed>>
     */
    private static function lecteur(string $pays, array $options): callable
    {
        $vues = [];
        return static function (int $n) use (&$vues, $pays, $options): array {
            $a = self::depuisJour($n)[0];
            if (!isset($vues[$a])) {
                $vues[$a] = [];
                foreach (self::feries($a, $pays, $options) as $f) {
                    $vues[$a][$f['date']][] = $f;
                }
            }
            return $vues[$a][self::iso($n)] ?? [];
        };
    }

    /**
     * @param array<string, mixed> $options
     * @return callable(int): bool
     */
    private static function ouvre(string $pays, array $options): callable
    {
        $repos = array_unique($options['repos'] ?? [6, 0]);
        if (count($repos) > 6 || array_filter($repos, static fn ($x): bool => !is_int($x) || $x < 0 || $x > 6)) {
            throw new InvalidArgumentException('repos : des entiers de 0 (dimanche) à 6, six au plus');
        }
        $l = self::lecteur($pays, $options);
        return static fn (int $n): bool => !in_array(self::semaine($n), $repos, true) && $l($n) === [];
    }

    /**
     * Fêtes qui tombent ce jour-là. Une même date peut en porter deux.
     * @param array<string, mixed> $options
     * @return list<array<string, mixed>>
     */
    public static function feriesDu(string $date, string $pays = 'BJ', array $options = []): array
    {
        return self::lecteur($pays, $options)(self::lire($date));
    }

    /** @param array<string, mixed> $options */
    public static function estFerie(string $date, string $pays = 'BJ', array $options = []): bool
    {
        return self::feriesDu($date, $pays, $options) !== [];
    }

    /**
     * Vrai si le jour n'est ni férié ni un jour de repos de la semaine (0 pour dimanche).
     * @param array<string, mixed> $options
     */
    public static function estOuvre(string $date, string $pays = 'BJ', array $options = []): bool
    {
        return self::ouvre($pays, $options)(self::lire($date));
    }

    /**
     * Nombre de jours ouvrés du premier au dernier jour, bornes comprises.
     * @param array<string, mixed> $options
     */
    public static function joursOuvres(string $debut, string $fin, string $pays = 'BJ', array $options = []): int
    {
        $a = self::lire($debut);
        $b = self::lire($fin);
        if ($b < $a) {
            throw new InvalidArgumentException('la fin précède le début');
        }
        $ouvre = self::ouvre($pays, $options);
        $n = 0;
        for ($j = $a; $j <= $b; $j++) {
            $n += $ouvre($j) ? 1 : 0;
        }
        return $n;
    }

    /**
     * Date du n-ième jour ouvré après la date donnée (avant, si n est négatif).
     * @param array<string, mixed> $options
     */
    public static function ajouterJoursOuvres(string $date, int $n, string $pays = 'BJ', array $options = []): string
    {
        $j = self::lire($date);
        $ouvre = self::ouvre($pays, $options);
        for ($k = abs($n); $k > 0;) {
            $j += $n < 0 ? -1 : 1;
            $k -= $ouvre($j) ? 1 : 0;
        }
        return self::iso($j);
    }

    /**
     * Premier jour férié strictement après la date.
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    public static function prochainFerie(string $date, string $pays = 'BJ', array $options = []): array
    {
        self::lire($date);
        for ($a = (int) substr($date, 0, 4);; $a++) {
            foreach (self::feries($a, $pays, $options) as $f) {
                if ($f['date'] > $date) {
                    return $f;
                }
            }
        }
    }
}
