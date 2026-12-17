# wispr/inflector

Heuristic word inflection, English and French.

```php
Inflector::plural('cadeau', 'fr');    // cadeaux
Inflector::plural('festival', 'fr');  // festivals  (the exception, declared)
Inflector::plural('prix', 'fr');      // prix      (invariable)
Inflector::plural('child', 'en');     // children
Inflector::singular('cadeaux', 'fr'); // cadeau
```

## What "heuristic" means here

It answers correctly on regular forms and on the exceptions listed in the source.
It is not an algorithm that can be proven right: the word does not always contain
the answer.

A wrong guess does not raise anything — it prints "des chevals" in an interface and
nobody notices until a customer does. That is why this package exists separately
from `wispr/format`, whose name would refuse it: a formatter formats, this one
guesses.

## It refuses rather than choosing

Some words have two plurals and the meaning decides:

```
un ciel → des ciels (les ciels de Provence)  ·  des cieux (le ciel, la voûte)
un ail  → des ails (botanique)               ·  des aulx (cuisine, ancien)
```

`plural('ciel')` throws `E_INFLECT_AMBIGUOUS` and lists both forms. The caller
knows the context; the inflector never will.

## Nothing calls it automatically

No formatter, no admin panel, no template helper delegates to it implicitly. A
guess must be visible at the call site, or it becomes a silent lie.

## Order of resolution

1. invariables — `prix`, `nez`, `temps`, `sheep`
2. irregulars — `cheval`, `festival`, `child`, and the ambiguous ones
3. rules, most specific first
4. default

Case is preserved: `Livre → Livres`, `CHEVAL → CHEVAUX`.

## Tests

```sh
php8.6 tests/inflector.php   # 27 checks
```
