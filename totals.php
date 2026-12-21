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
        $key = serialize($group);
        $n = parseAmount($row[$amount] ?? null, $number);
        $previous = $groups[$key] ?? ['count'=>0,'sum'=>0,'min'=>$n,'max'=>$n];
        $sum = $previous['sum'] + $n;
        if (!is_int($sum)) throw new OverflowException("Row $number: total out of range");
        $groups[$key] = [
            'group' => $group, 'count' => $previous['count'] + 1, 'sum' => $sum,
            'min' => min($previous['min'], $n), 'max' => max($previous['max'], $n),
        ];
    }
    return array_values($groups);
}
