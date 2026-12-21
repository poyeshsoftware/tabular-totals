<?php
declare(strict_types=1);
namespace PoyeshSoftware\TabularTotals;

use InvalidArgumentException;
use OverflowException;
use UnexpectedValueException;

/** Convert a signed base-ten integer string without interpreting leading zeroes as octal. */
function parseAmount(mixed $input, int $row): int
{
    if (is_int($input)) return $input;
    if (!is_string($input) || !preg_match('/^[+-]?[0-9]+$/D', $input)) {
        throw new UnexpectedValueException("Row $row: expected a whole number");
    }
    $digits = ltrim(ltrim($input, '+-'), '0');
    if ($digits === '') return 0;
    $canonical = ($input[0] === '-' ? '-' : '') . $digits;
    $value = (int)$canonical;
    if ((string)$value !== $canonical) throw new OverflowException("Row $row: out of range");
    return $value;
}

/**
 * @return list<array{group:array,count:int,sum:int,min:int,max:int}>
 */
function totals(iterable $rows, array $by, string $amount): array
{
    if (!$by || count(array_unique($by)) !== count($by)) {
        throw new InvalidArgumentException('Provide distinct grouping columns');
    }
    $result = [];
    foreach (summarize($rows, $by, [$amount]) as $entry) {
        $result[] = [
            'group' => $entry['group'],
            'count' => $entry['count'],
            ...$entry['metrics'][$amount],
        ];
    }
    return $result;
}

/**
 * Summarize one or more integer measures in one pass.
 * With rollup enabled, include every prefix and the grand total.
 *
 * @param list<string> $by
 * @param list<string> $measures
 * @return list<array{group:array,count:int,metrics:array}>
 */
function summarize(iterable $rows, array $by, array $measures, bool $rollup = false): array
{
    foreach ([$by, $measures] as $fields) {
        if (!$fields || count(array_unique($fields)) !== count($fields)) {
            throw new InvalidArgumentException('Expected distinct, nonempty column lists');
        }
    }
    $groups = [];
    $number = 0;
    foreach ($rows as $row) {
        ++$number;
        if (!is_array($row)) throw new UnexpectedValueException("Row $number: expected an array");
        $group = [];
        foreach ($by as $column) {
            $value = $row[$column] ?? null;
            if ((!is_string($value) && !is_int($value)) || trim((string)$value) === '') {
                throw new UnexpectedValueException("Row $number: invalid group value for $column");
            }
            $group[$column] = (string)$value;
        }
        $numbers = [];
        foreach ($measures as $column) {
            $numbers[$column] = parseAmount($row[$column] ?? null, $number);
        }
        while (true) {
            $key = serialize($group);
            $entry = $groups[$key] ?? ['group'=>$group, 'count'=>0, 'metrics'=>[]];
            ++$entry['count'];
            foreach ($numbers as $column => $n) {
                $prev = $entry['metrics'][$column] ?? ['sum'=>0, 'min'=>$n, 'max'=>$n];
                $sum = $prev['sum'] + $n;
                if (!is_int($sum)) throw new OverflowException("Row $number: total out of range");
                $entry['metrics'][$column] = [
                    'sum' => $sum,
                    'min' => min($prev['min'], $n),
                    'max' => max($prev['max'], $n),
                ];
            }
            $groups[$key] = $entry;
            if (!$rollup || !$group) break;
            array_pop($group);
        }
    }
    return array_values($groups);
}
