<?php

declare(strict_types=1);

namespace Rumenx\PhpAssign;

/**
 * Entry point for the assignment solvers.
 *
 * A cost table is a list of rows. Each cell is an int, or null when that pair
 * is forbidden. One call is one batch.
 */
final class Assign
{
    public const MAX_DIMENSION = 2048;

    public const ENUMERATE_LIMIT = 10;

    /**
     * @param list<list<int|null>> $costs
     */
    public static function solve(array $costs, Objective $objective, Solver $solver): Assignment
    {
        return Engine::solve(self::normalize($costs), $objective, $solver);
    }

    /**
     * @param list<list<int|null>> $costs
     */
    public static function minimize(array $costs, Solver $solver = Solver::Hungarian): Assignment
    {
        return self::solve($costs, Objective::Minimize, $solver);
    }

    /**
     * @param list<list<int|null>> $costs
     */
    public static function maximize(array $costs, Solver $solver = Solver::Hungarian): Assignment
    {
        return self::solve($costs, Objective::Maximize, $solver);
    }

    /**
     * @param array<mixed> $costs
     * @return list<list<int|null>>
     */
    private static function normalize(array $costs): array
    {
        if ($costs === []) {
            return [];
        }
        if (!array_is_list($costs)) {
            throw AssignException::invalidMatrix('the matrix must be a list of rows');
        }
        $width = null;
        $rows = [];
        foreach ($costs as $index => $row) {
            if (!is_array($row) || !array_is_list($row)) {
                throw AssignException::invalidMatrix("row {$index} must be a list");
            }
            if ($width === null) {
                $width = count($row);
            } elseif (count($row) !== $width) {
                throw AssignException::ragged($index, $width, count($row));
            }
            $cells = [];
            foreach ($row as $column => $value) {
                if ($value !== null && !is_int($value)) {
                    throw AssignException::invalidMatrix("the value at [{$index}][{$column}] must be an int or null");
                }
                $cells[] = $value;
            }
            $rows[] = $cells;
        }

        return $rows;
    }
}
