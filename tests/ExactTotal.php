<?php

declare(strict_types=1);

namespace Rumenx\PhpAssign\Tests;

use Rumenx\PhpAssign\Assign;
use Rumenx\PhpAssign\Solver;

final class ExactTotal
{
    /**
     * @param list<list<int|null>> $costs
     */
    public static function of(array $costs, bool $minimize = true): int
    {
        $solvers = [Solver::Hungarian, Solver::JonkerVolgenant, Solver::Auction, Solver::Enumerate];
        $expected = null;
        foreach ($solvers as $solver) {
            $result = $minimize
                ? Assign::minimize($costs, $solver)
                : Assign::maximize($costs, $solver);
            if ($expected === null) {
                $expected = $result->total();
            } elseif ($result->total() !== $expected) {
                throw new \RuntimeException($solver->name() . ' total ' . $result->total() . ' != ' . $expected);
            }
        }

        return $expected ?? 0;
    }
}
