# feries-uemoa (PHP)

Jours fériés et jours ouvrés du **Bénin** et des sept autres pays de l'UEMOA. Sans dépendance et sans réseau. Mêmes résultats que les versions [npm](https://www.npmjs.com/package/feries-uemoa) et Python.

> **À savoir.** Les fêtes musulmanes dépendent d'une annonce officielle, souvent la veille. Le paquet les calcule et les marque `previsionnelle`. Dès que la date est annoncée, passez-la en surcharge. Pour une paie ou un délai légal, vérifiez toujours le communiqué.
>
> **Togo, Niger et Burkina Faso** : aucun texte officiel complet n'a pu être lu. Leurs règles viennent de listes ou de la presse et portent `aVerifier`. Vous avez le texte ? Ouvrez un ticket.

## Installer

```sh
composer require gillesto66/feries-uemoa
```

PHP 8.1 et plus.

## Utiliser

```php
use Gillesto66\FeriesUemoa\Feries;

Feries::estFerie('2026-01-09');                      // true : deuxième vendredi de janvier
Feries::joursOuvres('2026-05-01', '2026-05-31');     // 17, bornes comprises
```

Les pays : `BJ BF CI GW ML NE SN TG`. La liste des fonctions, les quatre statuts, les surcharges et les sources sont dans la [documentation en ligne](https://gillesportefolio.vercel.app/bibliotheques/ressource/feries-uemoa/documentation).

## Est-ce juste ?

Pour le Bénin, 56 dates de fêtes musulmanes ont été retrouvées entre 2006 et 2026, sur 65. Le calcul par défaut donne la bonne date 52 fois sur 56 ; les quatre écarts sont d'un jour. Ces dates sont incluses et remplacent le calcul pour le passé. Au Sénégal, le calcul n'est juste que 5 fois sur 8. Les autres pays n'ont pas été comparés.

`php tests/executer.php` rejoue les contrôles communs aux trois langages.

## Limites

- Les jours exceptionnels décidés par décret et les fêtes locales ne sont pas inclus.
- Le samedi et le dimanche sont comptés comme repos par défaut.
- Jusqu'en 2100 seulement.

Licence MIT, Gilles MEDENOU, 2026. Sources : `NOTICE.md`.
