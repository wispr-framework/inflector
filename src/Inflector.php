<?php

declare(strict_types=1);

namespace Wispr\Inflector;

/**
 * Heuristic word inflection.
 *
 * Correct on regular forms and declared exceptions. It cannot resolve a word with
 * two plurals — `ciel` gives `ciels` in painting and `cieux` in the sky — and it
 * refuses to choose: the caller knows the context, the inflector does not.
 *
 * Nothing calls this automatically. A formatter formats; this one guesses, and a
 * guess must always be visible at the call site.
 */
final class Inflector
{
    /** @var array<string, list<string>> words that never change */
    private const INVARIABLE = [
        'fr' => ['prix', 'nez', 'choix', 'bras', 'temps', 'corps', 'mois', 'pays', 'avis',
                 'croix', 'noix', 'voix', 'tapis', 'fils', 'colis', 'repas', 'progrès',
                 'accès', 'succès', 'cas', 'gaz', 'riz', 'sens', 'tas', 'os'],
        'en' => ['sheep', 'fish', 'deer', 'series', 'species', 'information', 'news', 'money'],
    ];

    /** @var array<string, array<string, string|list<string>>> */
    private const IRREGULAR = [
        'fr' => [
            'cheval' => 'chevaux', 'travail' => 'travaux', 'œil' => 'yeux', 'oeil' => 'yeux',
            'bijou' => 'bijoux', 'caillou' => 'cailloux', 'chou' => 'choux', 'genou' => 'genoux',
            'hibou' => 'hiboux', 'joujou' => 'joujoux', 'pou' => 'poux',
            // the exceptions to -al → -aux, and they must be listed: no rule derives them
            'festival' => 'festivals', 'bal' => 'bals', 'carnaval' => 'carnavals',
            'récital' => 'récitals', 'régal' => 'régals', 'chacal' => 'chacals', 'aval' => 'avals',
            // two plurals, two meanings
            'ciel' => ['ciels', 'cieux'], 'ail' => ['ails', 'aulx'], 'aïeul' => ['aïeuls', 'aïeux'],
        ],
        'en' => [
            'child' => 'children', 'man' => 'men', 'woman' => 'women', 'person' => 'people',
            'foot' => 'feet', 'tooth' => 'teeth', 'goose' => 'geese', 'mouse' => 'mice',
            'ox' => 'oxen', 'datum' => 'data', 'criterion' => 'criteria', 'analysis' => 'analyses',
        ],
    ];

    /** @var array<string, list<array{0:string,1:string}>> */
    private const RULES = [
        'fr' => [
            ['/(eau)$/u', '$1x'],       // cadeau → cadeaux
            ['/(au)$/u', '$1x'],        // tuyau → tuyaux, pas tuyeaux
            ['/(al)$/u', 'aux'],        // cheval → chevaux (les exceptions sont déclarées)
            ['/(s|x|z)$/u', ''],        // déjà marqué
            ['/$/u', 's'],
        ],
        'en' => [
            ['/(s|x|z|ch|sh)$/i', '$1es'],
            ['/([^aeiou])y$/i', '$1ies'],
            ['/(f|fe)$/i', 'ves'],
            ['/$/u', 's'],
        ],
    ];

    public static function plural(string $word, string $locale = 'fr'): string
    {
        return self::inflect($word, $locale, 'plural');
    }

    public static function singular(string $word, string $locale = 'fr'): string
    {
        return self::inflect($word, $locale, 'singular');
    }

    private static function inflect(string $word, string $locale, string $direction): string
    {
        $tag = isset(self::RULES[$locale]) ? $locale : 'en';
        $lower = mb_strtolower($word);

        if (in_array($lower, self::INVARIABLE[$tag], true)) {
            return $word;
        }

        $irregular = self::IRREGULAR[$tag][$lower] ?? null;

        if (is_array($irregular)) {
            throw new InflectorError(
                'E_INFLECT_AMBIGUOUS',
                sprintf('"%s" has %d plurals (%s): the context decides, not the inflector.', $word, count($irregular), implode(', ', $irregular)),
                'Pass the form you need from the caller, or use another word.',
            );
        }

        if (is_string($irregular)) {
            return self::matchCase($word, $irregular);
        }

        // singular: reverse the first rule that matches, best effort
        if ($direction === 'singular' && $tag === 'fr') {
            foreach ([['/eaux$/u', 'eau'], ['/aux$/u', 'al'], ['/s$/u', '']] as [$pattern, $replacement]) {
                if (preg_match($pattern, $lower) === 1) {
                    return self::matchCase($word, preg_replace($pattern, $replacement, $lower) ?? $lower);
                }
            }

            return $word;
        }

        foreach (self::RULES[$tag] as [$pattern, $replacement]) {
            if (preg_match($pattern, $lower) === 1) {
                $done = preg_replace($pattern, $replacement, $lower) ?? $lower;

                return self::matchCase($word, $done);
            }
        }

        return $word;
    }

    private static function matchCase(string $source, string $target): string
    {
        if (mb_strtoupper($source) === $source) {
            return mb_strtoupper($target);
        }

        if (mb_substr($source, 0, 1) === mb_strtoupper(mb_substr($source, 0, 1))) {
            return mb_strtoupper(mb_substr($target, 0, 1)) . mb_substr($target, 1);
        }

        return $target;
    }
}
