# Tabular Totals for PHP

Group iterable records without loading the entire input into memory. Useful for stock changes, attendance, time sheets or amounts recorded in cents. PHP 8.1+, no runtime dependencies.

Install with `composer require poyeshsoftware/tabular-totals:^0.2`. In a checkout you can require totals.php directly.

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

## Build a site report in one pass

Suppose each warehouse logs shipments and returns as signed quantities and integer cents. You need a breakdown by site and product, subtotals per site, and one company total. The input might be a database cursor or a CSV generator that you can only iterate once.

```php
use function PoyeshSoftware\TabularTotals\summarize;

$shipments = [
    ['site'=>'A', 'sku'=>'x', 'units'=>2,  'cents'=>500],
    ['site'=>'A', 'sku'=>'y', 'units'=>3,  'cents'=>700],
    ['site'=>'B', 'sku'=>'x', 'units'=>-1, 'cents'=>-250],
];
$report = summarize($shipments, ['site','sku'], ['units','cents'], rollup: true);
foreach ($report as $entry) {
    if ($entry['group'] === []) {
        echo $entry['metrics']['cents']['sum']; // 950
    }
}
```

The group keys tell you which level each entry represents. No special subtotal label can collide with a real product code.

| Site | Product | Records | Net units | Net cents |
|---|---|---:|---:|---:|
| A | x | 1 | 2 | 500 |
| A | y | 1 | 3 | 700 |
| A | All | 2 | 5 | 1200 |
| B | x | 1 | −1 | −250 |
| B | All | 1 | −1 | −250 |
| All | All | 3 | 4 | 950 |

The table is arranged for reading. The function emits groups in the order each key first appears. Match on group keys instead of array positions. Summing the entire result would double-count rows across levels.

### Choose an output shape

- Use `totals($rows, ['site'], 'units')` for a flat result with count, sum, min and max. Existing 0.1 callers can keep this shape.
- Use `summarize($rows, ['site','sku'], ['units','cents'])` to share one count across several measures. Each measure has its own sum, min and max under metrics.
- Enable `rollup: true` for every grouping prefix, including the empty grand-total key. Reversing site and sku gives product subtotals instead. Empty input returns an empty list.

Rollups use extra memory for each distinct prefix. Keep the grouping list short for high-cardinality data. Every intermediate sum must fit the platform integer range, including subtotals. If you need an average, divide a group's sum by its count at presentation time so you can choose how to round.
