<?php

declare(strict_types=1);

namespace Rumenx\PhpAssign;

/**
 * Shared solver implementation. Callers use Assign.
 *
 * @internal
 */
final class Engine
{
    private const NONE = -1;

    /**
     * @param list<array<int, int|null>> $costs
     */
    public static function solve(array $costs, Objective $objective, Solver $solver): Assignment
    {
        $rows = count($costs);
        $cols = $rows === 0 ? 0 : count($costs[0]);
        $side = max($rows, $cols);
        if ($rows > Assign::MAX_DIMENSION || $cols > Assign::MAX_DIMENSION) {
            throw AssignException::tooLarge($side);
        }
        if ($rows === 0 || $cols === 0) {
            return self::emptyAssignment($rows, $cols, $solver);
        }
        if ($solver === Solver::Enumerate && $side > Assign::ENUMERATE_LIMIT) {
            throw AssignException::enumerateLimit($side);
        }
        $prepared = self::prepare($costs, $objective, $rows, $cols);
        $square = null;
        $partial = null;
        switch ($solver) {
            case Solver::Hungarian:
                $square = self::hungarian($prepared['matrix'], $prepared['n']);
                break;
            case Solver::JonkerVolgenant:
                $square = self::jonker($prepared['matrix'], $prepared['n']);
                break;
            case Solver::Auction:
                $square = self::auction($prepared['matrix'], $prepared['n']);
                break;
            case Solver::Enumerate:
                $square = self::enumerate($prepared['matrix'], $prepared['n']);
                break;
            case Solver::Greedy:
                $partial = self::greedyGlobal(
                    $prepared['rows'],
                    $prepared['cols'],
                    $prepared['original'],
                    $prepared['allowed'],
                    $objective,
                );
                break;
            case Solver::GreedyByRow:
                $partial = self::greedyByRow(
                    $prepared['rows'],
                    $prepared['cols'],
                    $prepared['original'],
                    $prepared['allowed'],
                    $objective,
                );
                break;
        }

        return self::finish($prepared, $square, $partial, $solver);
    }

    /**
     * @param list<array<int, int|null>> $costs
     * @return array{
     *   rows: int,
     *   cols: int,
     *   original: array<int, int>,
     *   allowed: array<int, bool>,
     *   matrix: array<int, int>,
     *   n: int
     * }
     */
    private static function prepare(array $costs, Objective $objective, int $rows, int $cols): array
    {
        $n = max($rows, $cols);
        $original = array_fill(0, $rows * $cols, 0);
        $allowed = array_fill(0, $rows * $cols, false);
        /** @var array<int, int|null> $working */
        $working = array_fill(0, $rows * $cols, null);
        $minCost = PHP_INT_MAX;
        $maxCost = PHP_INT_MIN;
        $any = false;
        for ($row = 0; $row < $rows; $row++) {
            for ($col = 0; $col < $cols; $col++) {
                $cell = $costs[$row][$col];
                if ($cell === null) {
                    continue;
                }
                $minimized = $objective === Objective::Maximize ? self::neg($cell) : $cell;
                $index = $row * $cols + $col;
                $original[$index] = $cell;
                $allowed[$index] = true;
                $working[$index] = $minimized;
                $minCost = min($minCost, $minimized);
                $maxCost = max($maxCost, $minimized);
                $any = true;
            }
        }
        $shift = $any && $minCost < 0 ? $minCost : 0;
        $maxStored = $any ? self::sub($maxCost, $shift) : 0;
        $sentinel = self::add(self::mul($maxStored, $n), 1);
        if ($sentinel >= intdiv(PHP_INT_MAX, 16)) {
            throw AssignException::costOutOfRange();
        }
        $matrix = array_fill(0, $n * $n, 0);
        for ($row = 0; $row < $n; $row++) {
            for ($col = 0; $col < $n; $col++) {
                if ($row < $rows && $col < $cols) {
                    $value = $working[$row * $cols + $col];
                    $matrix[$row * $n + $col] = $value === null ? $sentinel : self::sub($value, $shift);
                }
            }
        }

        return [
            'rows' => $rows,
            'cols' => $cols,
            'original' => $original,
            'allowed' => $allowed,
            'matrix' => $matrix,
            'n' => $n,
        ];
    }

    /**
     * @param array<int, int> $cost
     * @return array<int, int>
     */
    private static function hungarian(array $cost, int $n): array
    {
        $inf = intdiv(PHP_INT_MAX, 4);
        $u = array_fill(0, $n + 1, 0);
        $v = array_fill(0, $n + 1, 0);
        $p = array_fill(0, $n + 1, 0);
        $way = array_fill(0, $n + 1, 0);
        for ($row = 1; $row <= $n; $row++) {
            $p[0] = $row;
            $column = 0;
            $slack = array_fill(0, $n + 1, $inf);
            $used = array_fill(0, $n + 1, false);
            while (true) {
                $used[$column] = true;
                $current = $p[$column];
                $delta = $inf;
                $next = 0;
                for ($candidate = 1; $candidate <= $n; $candidate++) {
                    if ($used[$candidate]) {
                        continue;
                    }
                    $reduced = self::sub(self::sub($cost[($current - 1) * $n + ($candidate - 1)], $u[$current]), $v[$candidate]);
                    if ($reduced < $slack[$candidate]) {
                        $slack[$candidate] = $reduced;
                        $way[$candidate] = $column;
                    }
                    if ($slack[$candidate] < $delta) {
                        $delta = $slack[$candidate];
                        $next = $candidate;
                    }
                }
                for ($index = 0; $index <= $n; $index++) {
                    if ($used[$index]) {
                        $u[$p[$index]] = self::add($u[$p[$index]], $delta);
                        $v[$index] = self::sub($v[$index], $delta);
                    } else {
                        $slack[$index] = self::sub($slack[$index], $delta);
                    }
                }
                $column = $next;
                if ($p[$column] === 0) {
                    break;
                }
            }
            while (true) {
                $previous = $way[$column];
                $p[$column] = $p[$previous];
                $column = $previous;
                if ($column === 0) {
                    break;
                }
            }
        }
        $rowToColumn = array_fill(0, $n, 0);
        for ($column = 1; $column <= $n; $column++) {
            $row = $p[$column];
            if ($row === 0 || $row > $n) {
                throw AssignException::searchLimit(Solver::Hungarian);
            }
            $rowToColumn[$row - 1] = $column - 1;
        }

        return $rowToColumn;
    }

    /**
     * @param array<int, int> $cost
     * @return array<int, int>
     */
    private static function jonker(array $cost, int $n): array
    {
        $price = array_fill(0, $n, 0);
        $rowColumn = array_fill(0, $n, self::NONE);
        $columnRow = array_fill(0, $n, self::NONE);
        $minimumCount = array_fill(0, $n, 0);
        for ($column = $n - 1; $column >= 0; $column--) {
            $bestRow = 0;
            $best = $cost[$column];
            for ($row = 1; $row < $n; $row++) {
                $value = $cost[$row * $n + $column];
                if ($value < $best || ($value === $best && $row < $bestRow)) {
                    $best = $value;
                    $bestRow = $row;
                }
            }
            $price[$column] = $best;
            $minimumCount[$bestRow]++;
            if ($rowColumn[$bestRow] === self::NONE) {
                $rowColumn[$bestRow] = $column;
                $columnRow[$column] = $bestRow;
            }
        }
        if ($n >= 2) {
            for ($row = 0; $row < $n; $row++) {
                if ($minimumCount[$row] !== 1 || $rowColumn[$row] === self::NONE) {
                    continue;
                }
                $column = $rowColumn[$row];
                $delta = PHP_INT_MAX;
                for ($other = 0; $other < $n; $other++) {
                    if ($other === $column) {
                        continue;
                    }
                    $reduced = self::sub($cost[$row * $n + $other], $price[$other]);
                    if ($reduced < $delta) {
                        $delta = $reduced;
                    }
                }
                $price[$column] = self::sub($price[$column], $delta);
            }
            self::rowReduction($cost, $n, $price, $rowColumn, $columnRow);
        }
        for ($row = 0; $row < $n; $row++) {
            if ($rowColumn[$row] === self::NONE) {
                self::augment($cost, $n, $price, $rowColumn, $columnRow, $row);
            }
        }
        foreach ($rowColumn as $column) {
            if ($column === self::NONE) {
                throw AssignException::searchLimit(Solver::JonkerVolgenant);
            }
        }

        return $rowColumn;
    }

    /**
     * @param array<int, int> $cost
     * @param array<int, int> $price
     * @param array<int, int> $rowColumn
     * @param array<int, int> $columnRow
     */
    private static function rowReduction(array $cost, int $n, array &$price, array &$rowColumn, array &$columnRow): void
    {
        $free = [];
        for ($row = 0; $row < $n; $row++) {
            if ($rowColumn[$row] === self::NONE) {
                $free[] = $row;
            }
        }
        for ($pass = 0; $pass < 2; $pass++) {
            $bids = 0;
            while ($free !== [] && $bids < 2 * $n) {
                $bids++;
                $row = $free[0];
                [$first, $firstCost, $second, $secondCost] = self::twoBest($cost, $price, $n, $row);
                $tight = $firstCost < $secondCost;
                $take = $first;
                if (!$tight && $columnRow[$first] !== self::NONE) {
                    $take = $second;
                }
                if ($tight) {
                    $price[$first] = self::sub($price[$first], self::sub($secondCost, $firstCost));
                    $take = $first;
                }
                $previous = $columnRow[$take];
                if ($previous !== self::NONE) {
                    $rowColumn[$previous] = self::NONE;
                }
                $rowColumn[$row] = $take;
                $columnRow[$take] = $row;
                if ($previous === self::NONE) {
                    array_shift($free);
                } elseif ($tight) {
                    $free[0] = $previous;
                } else {
                    array_shift($free);
                    $free[] = $previous;
                }
            }
        }
    }

    /**
     * @param array<int, int> $cost
     * @param array<int, int> $price
     * @return array{int, int, int, int}
     */
    private static function twoBest(array $cost, array $price, int $n, int $row): array
    {
        $first = 0;
        $firstCost = self::sub($cost[$row * $n], $price[0]);
        $second = 1;
        $secondCost = self::sub($cost[$row * $n + 1], $price[1]);
        if ($secondCost < $firstCost) {
            [$first, $second] = [$second, $first];
            [$firstCost, $secondCost] = [$secondCost, $firstCost];
        }
        for ($column = 2; $column < $n; $column++) {
            $reduced = self::sub($cost[$row * $n + $column], $price[$column]);
            if ($reduced < $firstCost || ($reduced === $firstCost && $column < $first)) {
                $second = $first;
                $secondCost = $firstCost;
                $first = $column;
                $firstCost = $reduced;
            } elseif ($reduced < $secondCost || ($reduced === $secondCost && $column < $second)) {
                $second = $column;
                $secondCost = $reduced;
            }
        }

        return [$first, $firstCost, $second, $secondCost];
    }

    /**
     * @param array<int, int> $cost
     * @param array<int, int> $price
     * @param array<int, int> $rowColumn
     * @param array<int, int> $columnRow
     */
    private static function augment(
        array $cost,
        int $n,
        array &$price,
        array &$rowColumn,
        array &$columnRow,
        int $freeRow,
    ): void {
        $distance = [];
        for ($column = 0; $column < $n; $column++) {
            $distance[$column] = self::sub($cost[$freeRow * $n + $column], $price[$column]);
        }
        $predecessor = array_fill(0, $n, $freeRow);
        $inTree = array_fill(0, $n, false);
        $ready = array_fill(0, $n, false);
        $readyColumns = [];
        $end = self::NONE;
        $guard = 0;
        while (true) {
            $guard++;
            if ($guard > $n * $n + 5) {
                throw AssignException::searchLimit(Solver::JonkerVolgenant);
            }
            if ($readyColumns === []) {
                $found = false;
                $level = 0;
                foreach ($distance as $column => $value) {
                    if ($inTree[$column]) {
                        continue;
                    }
                    if (!$found || $value < $level) {
                        $level = $value;
                        $found = true;
                    }
                }
                if (!$found) {
                    throw AssignException::searchLimit(Solver::JonkerVolgenant);
                }
                foreach ($distance as $column => $value) {
                    if (!$inTree[$column] && $value === $level) {
                        $ready[$column] = true;
                        $readyColumns[] = $column;
                    }
                }
            } else {
                $level = $distance[$readyColumns[0]];
            }
            $freeColumn = self::NONE;
            foreach ($readyColumns as $column) {
                if ($columnRow[$column] === self::NONE && ($freeColumn === self::NONE || $column < $freeColumn)) {
                    $freeColumn = $column;
                }
            }
            if ($freeColumn !== self::NONE) {
                $end = $freeColumn;
                break;
            }
            sort($readyColumns);
            $column = array_shift($readyColumns);
            if (!is_int($column)) {
                throw AssignException::searchLimit(Solver::JonkerVolgenant);
            }
            $ready[$column] = false;
            $inTree[$column] = true;
            $row = $columnRow[$column];
            $reducedHere = self::sub($cost[$row * $n + $column], $price[$column]);
            $stop = false;
            for ($other = 0; $other < $n; $other++) {
                if ($inTree[$other] || $ready[$other]) {
                    continue;
                }
                $candidate = self::sub(
                    self::add($distance[$column], self::sub($cost[$row * $n + $other], $price[$other])),
                    $reducedHere,
                );
                if ($candidate < $distance[$other]) {
                    $distance[$other] = $candidate;
                    $predecessor[$other] = $row;
                    if ($candidate === $level) {
                        if ($columnRow[$other] === self::NONE) {
                            $end = $other;
                            $stop = true;
                            break;
                        }
                        $ready[$other] = true;
                        $readyColumns[] = $other;
                    }
                }
            }
            if ($stop) {
                break;
            }
        }
        if ($end === self::NONE) {
            throw AssignException::searchLimit(Solver::JonkerVolgenant);
        }
        $finalLevel = $distance[$end];
        for ($column = 0; $column < $n; $column++) {
            if ($inTree[$column]) {
                $price[$column] = self::add($price[$column], self::sub($distance[$column], $finalLevel));
            }
        }
        $column = $end;
        while (true) {
            $row = $predecessor[$column];
            $columnRow[$column] = $row;
            $previous = $rowColumn[$row];
            $rowColumn[$row] = $column;
            if ($row === $freeRow) {
                break;
            }
            if ($previous === self::NONE) {
                throw AssignException::searchLimit(Solver::JonkerVolgenant);
            }
            $column = $previous;
        }
    }

    /**
     * @param array<int, int> $cost
     * @return array<int, int>
     */
    private static function auction(array $cost, int $n): array
    {
        if ($n === 1) {
            return [0];
        }
        $scale = $n + 1;
        $benefit = [];
        foreach ($cost as $value) {
            $benefit[] = self::mul($value, -$scale);
        }
        $count = count($benefit);
        if ($count === 0) {
            throw AssignException::searchLimit(Solver::Auction);
        }
        $maxBenefit = $benefit[0];
        $minBenefit = $benefit[0];
        for ($index = 1; $index < $count; $index++) {
            $maxBenefit = max($maxBenefit, $benefit[$index]);
            $minBenefit = min($minBenefit, $benefit[$index]);
        }
        $epsilon = max(1, self::sub($maxBenefit, $minBenefit));
        $price = array_fill(0, $n, 0);
        $cap = $n * $n * $n * 200 + 10000;
        $steps = 0;
        while (true) {
            $owner = array_fill(0, $n, self::NONE);
            $columnOfRow = array_fill(0, $n, self::NONE);
            $unassigned = array_fill(0, $n, true);
            while (true) {
                $row = array_search(true, $unassigned, true);
                if ($row === false) {
                    break;
                }
                $steps++;
                if ($steps > $cap) {
                    throw AssignException::searchLimit(Solver::Auction);
                }
                $bestColumn = 0;
                $bestValue = self::sub($benefit[$row * $n], $price[0]);
                $secondValue = 0;
                $secondSet = false;
                for ($column = 1; $column < $n; $column++) {
                    $value = self::sub($benefit[$row * $n + $column], $price[$column]);
                    if ($value > $bestValue || ($value === $bestValue && $column < $bestColumn)) {
                        $secondValue = $bestValue;
                        $secondSet = true;
                        $bestValue = $value;
                        $bestColumn = $column;
                    } elseif (!$secondSet || $value > $secondValue) {
                        $secondValue = $value;
                        $secondSet = true;
                    }
                }
                if (!$secondSet) {
                    throw AssignException::searchLimit(Solver::Auction);
                }
                $price[$bestColumn] = self::add($price[$bestColumn], self::add(self::sub($bestValue, $secondValue), $epsilon));
                $previous = $owner[$bestColumn];
                if ($previous !== self::NONE) {
                    $unassigned[$previous] = true;
                    $columnOfRow[$previous] = self::NONE;
                }
                $owner[$bestColumn] = $row;
                $columnOfRow[$row] = $bestColumn;
                $unassigned[$row] = false;
            }
            foreach ($columnOfRow as $column) {
                if ($column === self::NONE) {
                    throw AssignException::searchLimit(Solver::Auction);
                }
            }
            if ($epsilon === 1) {
                return $columnOfRow;
            }
            $epsilon = intdiv($epsilon, 4);
            if ($epsilon < 1) {
                $epsilon = 1;
            }
        }
    }

    /**
     * @param array<int, int> $original
     * @param array<int, bool> $allowed
     * @return array<int, int>
     */
    private static function greedyGlobal(int $rows, int $cols, array $original, array $allowed, Objective $objective): array
    {
        $cells = [];
        for ($row = 0; $row < $rows; $row++) {
            for ($col = 0; $col < $cols; $col++) {
                if ($allowed[$row * $cols + $col]) {
                    $cells[] = [$original[$row * $cols + $col], $row, $col];
                }
            }
        }
        usort($cells, static function (array $left, array $right) use ($objective): int {
            if ($left[0] !== $right[0]) {
                $cmp = $left[0] <=> $right[0];

                return $objective === Objective::Minimize ? $cmp : -$cmp;
            }
            if ($left[1] !== $right[1]) {
                return $left[1] <=> $right[1];
            }

            return $left[2] <=> $right[2];
        });
        $rowUsed = array_fill(0, $rows, false);
        $colUsed = array_fill(0, $cols, false);
        $chosen = array_fill(0, $rows, self::NONE);
        foreach ($cells as [$ignored, $row, $col]) {
            if (!$rowUsed[$row] && !$colUsed[$col]) {
                $rowUsed[$row] = true;
                $colUsed[$col] = true;
                $chosen[$row] = $col;
            }
        }

        return $chosen;
    }

    /**
     * @param array<int, int> $original
     * @param array<int, bool> $allowed
     * @return array<int, int>
     */
    private static function greedyByRow(int $rows, int $cols, array $original, array $allowed, Objective $objective): array
    {
        $colUsed = array_fill(0, $cols, false);
        $chosen = array_fill(0, $rows, self::NONE);
        for ($row = 0; $row < $rows; $row++) {
            $bestCol = self::NONE;
            $bestCost = 0;
            $found = false;
            for ($col = 0; $col < $cols; $col++) {
                if ($colUsed[$col] || !$allowed[$row * $cols + $col]) {
                    continue;
                }
                $cost = $original[$row * $cols + $col];
                $replace = !$found;
                if ($found && $objective === Objective::Minimize) {
                    $replace = $cost < $bestCost || ($cost === $bestCost && $col < $bestCol);
                }
                if ($found && $objective === Objective::Maximize) {
                    $replace = $cost > $bestCost || ($cost === $bestCost && $col < $bestCol);
                }
                if ($replace) {
                    $found = true;
                    $bestCost = $cost;
                    $bestCol = $col;
                }
            }
            if ($found) {
                $colUsed[$bestCol] = true;
                $chosen[$row] = $bestCol;
            }
        }

        return $chosen;
    }

    /**
     * @param array<int, int> $cost
     * @return array<int, int>
     */
    private static function enumerate(array $cost, int $n): array
    {
        if ($n > Assign::ENUMERATE_LIMIT) {
            throw AssignException::enumerateLimit($n);
        }
        $remaining = range(0, $n - 1);
        $assign = array_fill(0, $n, 0);
        $best = array_fill(0, $n, 0);
        $bestCost = PHP_INT_MAX;
        $found = false;
        self::walk(0, $n, $cost, $remaining, $assign, $best, $bestCost, $found);
        if (!$found) {
            throw AssignException::searchLimit(Solver::Enumerate);
        }

        return $best;
    }

    /**
     * @param array<int, int> $cost
     * @param array<int, int> $remaining
     * @param array<int, int> $assign
     * @param array<int, int> $best
     */
    private static function walk(
        int $row,
        int $n,
        array $cost,
        array &$remaining,
        array &$assign,
        array &$best,
        int &$bestCost,
        bool &$found,
    ): void {
        if ($row === $n) {
            $sum = 0;
            for ($index = 0; $index < $n; $index++) {
                $sum = self::add($sum, $cost[$index * $n + $assign[$index]]);
            }
            if (!$found || $sum < $bestCost) {
                $bestCost = $sum;
                $best = $assign;
                $found = true;
            }

            return;
        }
        $count = count($remaining);
        for ($index = 0; $index < $count; $index++) {
            $column = $remaining[$index];
            array_splice($remaining, $index, 1);
            $assign[$row] = $column;
            self::walk($row + 1, $n, $cost, $remaining, $assign, $best, $bestCost, $found);
            array_splice($remaining, $index, 0, [$column]);
        }
    }

    /**
     * @param array{rows: int, cols: int, original: array<int, int>, allowed: array<int, bool>, matrix: array<int, int>, n: int} $prepared
     * @param array<int, int>|null $square
     * @param array<int, int>|null $partial
     */
    private static function finish(array $prepared, ?array $square, ?array $partial, Solver $solver): Assignment
    {
        $rows = $prepared['rows'];
        $cols = $prepared['cols'];
        $byRow = array_fill(0, $rows, self::NONE);
        $byCol = array_fill(0, $cols, self::NONE);
        $accept = static function (int $row, int $col) use ($prepared, $rows, $cols, &$byRow, &$byCol, $solver): void {
            if ($row >= $rows || $col >= $cols || !$prepared['allowed'][$row * $cols + $col]) {
                return;
            }
            if ($byRow[$row] >= 0 || $byCol[$col] >= 0) {
                throw AssignException::searchLimit($solver);
            }
            $byRow[$row] = $col;
            $byCol[$col] = $row;
        };
        if ($square !== null) {
            foreach ($square as $row => $col) {
                $accept($row, $col);
            }
        } else {
            foreach ($partial ?? [] as $row => $col) {
                if ($col >= 0) {
                    $accept($row, $col);
                }
            }
        }
        $pairs = [];
        $total = 0;
        foreach ($byRow as $row => $col) {
            if ($col < 0) {
                continue;
            }
            $pairs[] = [$row, $col];
            try {
                $total = self::add($total, $prepared['original'][$row * $cols + $col]);
            } catch (AssignException) {
                throw AssignException::totalOverflow();
            }
        }
        $unassignedRows = [];
        $unassignedCols = [];
        foreach ($byRow as $row => $col) {
            if ($col < 0) {
                $unassignedRows[] = $row;
            }
        }
        foreach ($byCol as $col => $row) {
            if ($row < 0) {
                $unassignedCols[] = $col;
            }
        }

        return new Assignment(
            $pairs,
            $byRow,
            $byCol,
            $total,
            $unassignedRows,
            $unassignedCols,
            $solver->guarantee(),
            $solver,
        );
    }

    private static function emptyAssignment(int $rows, int $cols, Solver $solver): Assignment
    {
        return new Assignment(
            [],
            array_fill(0, $rows, self::NONE),
            array_fill(0, $cols, self::NONE),
            0,
            $rows === 0 ? [] : range(0, $rows - 1),
            $cols === 0 ? [] : range(0, $cols - 1),
            $solver->guarantee(),
            $solver,
        );
    }

    private static function add(int $left, int $right): int
    {
        $sum = $left + $right;
        if (is_float($sum)) {
            throw AssignException::costOutOfRange();
        }

        return $sum;
    }

    private static function sub(int $left, int $right): int
    {
        $difference = $left - $right;
        if (is_float($difference)) {
            throw AssignException::costOutOfRange();
        }

        return $difference;
    }

    private static function mul(int $left, int $right): int
    {
        $product = $left * $right;
        if (is_float($product)) {
            throw AssignException::costOutOfRange();
        }

        return $product;
    }

    private static function neg(int $value): int
    {
        if ($value === PHP_INT_MIN) {
            throw AssignException::costOutOfRange();
        }

        return -$value;
    }
}
