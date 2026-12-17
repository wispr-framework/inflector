<?php

declare(strict_types=1);

require __DIR__ . '/../src/InflectorError.php';
require __DIR__ . '/../src/Inflector.php';

use Wispr\Inflector\Inflector;
use Wispr\Inflector\InflectorError;

$passed = 0;
$failed = 0;

function check(string $label, string $actual, string $expected): void
{
    global $passed, $failed;

    if ($actual === $expected) {
        $passed++;
        printf("  ok   %s → %s\n", $label, $actual);

        return;
    }

    $failed++;
    printf("  FAIL %s — attendu %s, obtenu %s\n", $label, $expected, $actual);
}

function refuses(string $label, callable $call): void
{
    global $passed, $failed;

    try {
        $value = $call();
        $failed++;
        printf("  FAIL %s — a rendu %s au lieu de refuser\n", $label, var_export($value, true));
    } catch (InflectorError $error) {
        $passed++;
        printf("  ok   %s → %s\n", $label, $error->errorCode);
    }
}

echo "\nwispr/inflector\n\n";

// les régularités
check('cadeau', Inflector::plural('cadeau', 'fr'), 'cadeaux');
check('tuyau', Inflector::plural('tuyau', 'fr'), 'tuyaux');
check('livre', Inflector::plural('livre', 'fr'), 'livres');
check('cheval', Inflector::plural('cheval', 'fr'), 'chevaux');
check('travail', Inflector::plural('travail', 'fr'), 'travaux');
check('œil', Inflector::plural('œil', 'fr'), 'yeux');

// les exceptions déclarées, celles qu'aucune règle ne produit
check('festival', Inflector::plural('festival', 'fr'), 'festivals');
check('bal', Inflector::plural('bal', 'fr'), 'bals');
check('carnaval', Inflector::plural('carnaval', 'fr'), 'carnavals');
check('bijou', Inflector::plural('bijou', 'fr'), 'bijoux');

// les invariables
check('prix', Inflector::plural('prix', 'fr'), 'prix');
check('nez', Inflector::plural('nez', 'fr'), 'nez');
check('temps', Inflector::plural('temps', 'fr'), 'temps');

// la casse est préservée
check('Livre', Inflector::plural('Livre', 'fr'), 'Livres');
check('CHEVAL', Inflector::plural('CHEVAL', 'fr'), 'CHEVAUX');

// les deux pluriels refusent de choisir
refuses('ciel', fn () => Inflector::plural('ciel', 'fr'));
refuses('ail', fn () => Inflector::plural('ail', 'fr'));
refuses('aïeul', fn () => Inflector::plural('aïeul', 'fr'));

// anglais
check('gift', Inflector::plural('gift', 'en'), 'gifts');
check('box', Inflector::plural('box', 'en'), 'boxes');
check('city', Inflector::plural('city', 'en'), 'cities');
check('child', Inflector::plural('child', 'en'), 'children');
check('sheep', Inflector::plural('sheep', 'en'), 'sheep');
check('Gift', Inflector::plural('Gift', 'en'), 'Gifts');

// singulier, au mieux
check('cadeaux', Inflector::singular('cadeaux', 'fr'), 'cadeau');
check('livres', Inflector::singular('livres', 'fr'), 'livre');
check('prix', Inflector::singular('prix', 'fr'), 'prix');

printf("\n%d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
