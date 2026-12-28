<?php

declare(strict_types=1);

use Gillesto66\FeriesUemoa\Feries as F;

foreach (['Donnees', 'Astro', 'Feries'] as $c) {
    require_once __DIR__ . "/../src/$c.php";
}
$lire = static fn (string $f): array => json_decode(file_get_contents(__DIR__ . "/vecteurs/$f"), true, 64, JSON_THROW_ON_ERROR);
$n = $faux = 0;
$egal = static function (mixed $a, mixed $b, string $quoi) use (&$n, &$faux): void {
    $n++;
    if ($a !== $b) {
        $faux++;
        if ($faux < 10) {
            echo "ÉCHEC $quoi\n  reçu    ", substr(json_encode($a), 0, 300), "\n  attendu ", substr(json_encode($b), 0, 300), "\n";
        }
    }
};
$refuse = static function (callable $f): bool {
    try {
        $f();
    } catch (InvalidArgumentException) {
        return true;
    }
    return false;
};
$o = $lire('officiels.json');
foreach ($o['annees'] as [$p, $a, $d]) {
    $egal(array_column(F::feries($a, $p), 'date'), $d, "$p $a");
}
foreach ($o['presents'] as [$p, $id, $d]) {
    $egal(in_array($id, array_column(F::feriesDu($d, $p), 'id'), true), true, "$p $id $d");
}
foreach ($o['absents'] as [$p, $d]) {
    $egal(F::estFerie($d, $p), false, "$p $d");
}
foreach ($o['paques'] as [$a, $d]) {
    $egal(F::paques((int) $a), $d, "Pâques $a");
}
foreach ($o['ouvres'] as [$a, $b, $p, $x]) {
    $egal(F::joursOuvres($a, $b, $p), $x, "$a $b");
}
foreach ($o['refus'] as [$p, $a]) {
    $egal($refuse(static fn () => F::feries($a, $p)), true, "refus $p $a");
}
$egal($refuse(static fn () => F::estFerie('2025-02-29')), true, 'refus de date');
$v = $lire('croises.json');
foreach ($v['mois'] as $k => $l) {
    [$m, $p] = explode('/', $k);
    foreach ($l as $i => $d) {
        $egal(F::debutMoisHegirien(1390 + intdiv($i, 12), $i % 12 + 1, $m, $p), $d, "mois $k $i");
    }
}
foreach ($v['annees'] as [$p, $a, $l]) {
    $r = array_map(static fn (array $x): array => [$x['date'], $x['id'], $x['nom'], $x['statut'], $x['aVerifier'], $x['calculee'] ?? null, $x['source'] ?? null], F::feries($a, $p));
    $egal($r, $l, "$p $a");
}
foreach ($v['calculs'] as $c) {
    $r = [F::joursOuvres($c['a'], $c['b'], $c['p'], $c['o']), F::ajouterJoursOuvres($c['a'], $c['n'], $c['p'], $c['o']),
        F::prochainFerie($c['a'], $c['p'], $c['o'])['date'], F::estFerie($c['a'], $c['p'], $c['o']), F::estOuvre($c['a'], $c['p'], $c['o'])];
    $egal($r, [$c['ouvres'], $c['ajout'], $c['prochain'], $c['ferie'], $c['ouvre']], json_encode($c));
}
$s = $v['surcharge'];
$egal(array_values(array_filter(F::feries(2027, 'BJ', $s['o']), static fn (array $x): bool => $x['id'] === 'tabaski')), $s['r'], 'surcharge');
echo "$n contrôles, $faux échec(s)\n";
exit($faux ? 1 : 0);
