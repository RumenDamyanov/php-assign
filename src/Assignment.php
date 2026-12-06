<?php

declare(strict_types=1);

namespace Rumenx\PhpAssign;

/**
 * Pairs chosen for one cost table.
 */
final readonly class Assignment
{
    /**
     * @param list<array{int, int}> $pairs
     * @param list<int> $byRow
     * @param list<int> $byCol
     * @param list<int> $unassignedRows
     * @param list<int> $unassignedCols
     */
    public function __construct(
        private array $pairs,
        private array $byRow,
        private array $byCol,
        private int $total,
        private array $unassignedRows,
        private array $unassignedCols,
        private Guarantee $guarantee,
        private Solver $solver,
    ) {
    }

    /**
     * Chosen pairs as [row, column], sorted by row.
     *
     * @return list<array{int, int}>
     */
    public function pairs(): array
    {
        return $this->pairs;
    }

    /**
     * Sum of the original costs of the chosen pairs.
     */
    public function total(): int
    {
        return $this->total;
    }

    /**
     * Column assigned to a row, or null when that row was unused.
     */
    public function columnFor(int $row): ?int
    {
        if (!isset($this->byRow[$row]) || $this->byRow[$row] < 0) {
            return null;
        }

        return $this->byRow[$row];
    }

    /**
     * Row assigned to a column, or null when that column was unused.
     */
    public function rowFor(int $column): ?int
    {
        if (!isset($this->byCol[$column]) || $this->byCol[$column] < 0) {
            return null;
        }

        return $this->byCol[$column];
    }

    /**
     * @return list<int>
     */
    public function unassignedRows(): array
    {
        return $this->unassignedRows;
    }

    /**
     * @return list<int>
     */
    public function unassignedCols(): array
    {
        return $this->unassignedCols;
    }

    public function guarantee(): Guarantee
    {
        return $this->guarantee;
    }

    public function solver(): Solver
    {
        return $this->solver;
    }

    public function count(): int
    {
        return count($this->pairs);
    }
}
