# Tabular Totals for PHP

Group iterable records without loading the entire input into memory. Useful for stock changes, attendance, time sheets or amounts recorded in cents. PHP 8.1+, no runtime dependencies.

Install with `composer require poyeshsoftware/tabular-totals:^0.1`. In a checkout you can require totals.php directly.

```php
require 'vendor/autoload.php';
use function PoyeshSoftware\TabularTotals\totals;

$rows = [
    ['sku'=>'001', 'site'=>'A', 'units'=>'12'],
    ['sku'=>'001', 'site'=>'A', 'units'=>'-5'],
    ['sku'=>'001', 'site'=>'B', 'units'=>'8'],
];
print_r(totals($rows, ['sku', 'site'], 'units'));
```

Site A has two changes, a net gain of 7, a minimum of −5 and a maximum of 12. Site B has one change of 8. Each result contains group, count, sum, min and max. Results follow first appearance. Memory grows with distinct groups.

Use integers or signed decimal integer strings. Group values become strings and keep leading zeros. Missing or empty group labels, floats and malformed amounts raise UnexpectedValueException. Values or sums outside PHP's integer range raise OverflowException. Run `php test.php`.

## Example · a weekly practice report

After each [backgammon](https://boardgammon.com/) session, record the date, practice topic and minutes. To decide how much time you spent on each topic, group by week and topic.

```php
$practice = [
    ['week'=>'2026-W50', 'topic'=>'Bearing off', 'minutes'=>15],
    ['week'=>'2026-W50', 'topic'=>'Bearing off', 'minutes'=>25],
    ['week'=>'2026-W50', 'topic'=>'Opening rolls', 'minutes'=>10],
];
print_r(totals($practice, ['week', 'topic'], 'minutes'));
```

The first group totals 40 minutes across two sessions. For CSV inputs, pass the generator from [Tabular Import](https://packagist.org/packages/poyeshsoftware/tabular-import) directly to totals.
