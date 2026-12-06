<?php

declare(strict_types=1);

namespace Rumenx\PhpAssign\Tests;

use Rumenx\PhpAssign\Assign;
use Rumenx\PhpAssign\AssignException;
use Rumenx\PhpAssign\Solver;

describe('assignment', function () {
    it('balances drivers the same way as the rust crate', function () {
        $eta = [[8, 4, 7], [5, 9, 6], [6, 3, 5]];
        $optimal = Assign::minimize($eta);
        expect($optimal->total())->toBe(14);
        expect($optimal->pairs())->toBe([[0, 1], [1, 0], [2, 2]]);
        expect($optimal->solver())->toBe(Solver::Hungarian);

        $greedy = Assign::minimize($eta, Solver::Greedy);
        expect($greedy->total())->toBe(15);
        expect($greedy->pairs())->toBe([[0, 2], [1, 0], [2, 1]]);
        expect(Assign::minimize($eta, Solver::GreedyByRow)->total())->toBe(14);
        expect(exactTotal($eta))->toBe(14);
    });

    it('lets greedy miss the optimum', function () {
        $costs = [[1, 2], [2, 100]];
        expect(exactTotal($costs))->toBe(4);
        expect(Assign::minimize($costs, Solver::Greedy)->total())->toBe(101);
        expect(Assign::minimize($costs, Solver::GreedyByRow)->total())->toBe(101);
    });

    it('splits the two greedy rules on a short table', function () {
        $costs = [[4, 1], [3, 2], [5, 0]];
        expect(Assign::minimize($costs, Solver::Greedy)->total())->toBe(3);
        expect(Assign::minimize($costs, Solver::GreedyByRow)->total())->toBe(4);
        expect(exactTotal($costs))->toBe(3);
    });

    it('forbids a courier pair and leaves a taxi request waiting', function () {
        $orders = [[10, null, 12], [7, 9, 8], [15, 6, 11]];
        $dispatch = Assign::minimize($orders);
        expect($dispatch->total())->toBe(24);
        expect($dispatch->pairs())->toBe([[0, 0], [1, 2], [2, 1]]);

        $served = Assign::minimize([[4, 8, 6], [9, 3, 7]]);
        expect($served->total())->toBe(7);
        expect($served->unassignedCols())->toBe([2]);
        expect($served->columnFor(0))->toBe(0);
        expect($served->rowFor(2))->toBeNull();
    });

    it('maximizes a shift roster and assigns machines', function () {
        $preference = [[9, 2, 7], [4, 8, 3], [6, 5, 8]];
        $shift = Assign::maximize($preference);
        expect($shift->total())->toBe(25);
        expect($shift->pairs())->toBe([[0, 0], [1, 1], [2, 2]]);
        expect(exactTotal($preference, false))->toBe(25);

        $setup = [[82, 83, 69, 92], [77, 37, 49, 92], [11, 69, 5, 86], [8, 9, 98, 23]];
        $jobs = Assign::minimize($setup);
        expect($jobs->total())->toBe(140);
        expect($jobs->pairs())->toBe([[0, 2], [1, 1], [2, 0], [3, 3]]);
    });

    it('covers rooms, aisles, negatives, and limits', function () {
        $clinic = Assign::minimize([[12, 30], [18, 10], [25, 8]], Solver::JonkerVolgenant);
        expect($clinic->total())->toBe(20);
        expect($clinic->unassignedRows())->toBe([1]);

        $aisles = Assign::minimize([[4, 9, 2], [8, 3, 7], [6, 5, 1]], Solver::Auction);
        expect($aisles->total())->toBe(8);

        expect(Assign::minimize([[-5, 1], [0, -2]])->total())->toBe(-7);
        expect(Assign::maximize([[-5, 1], [0, -2]], Solver::Auction)->total())->toBe(1);
        expect(Assign::minimize([[null, null], [null, null]])->count())->toBe(0);
        expect(Assign::minimize([])->total())->toBe(0);
        expect(Assign::minimize([[7]], Solver::Enumerate)->pairs())->toBe([[0, 0]]);

        $wide = array_fill(0, 11, [5]);
        $wide[4] = [1];
        expect(fn () => Assign::minimize($wide, Solver::Enumerate))->toThrow(AssignException::class);
        expect(Assign::minimize($wide)->total())->toBe(1);
        expect(fn () => Assign::minimize([[1, 2], [3]]))->toThrow(AssignException::class);

        $fit = [[3, 5, 9], [8, 7, 6], [9, 2, 1]];
        expect(Assign::maximize($fit)->total())->toBe(25);
        expect(Assign::maximize($fit, Solver::GreedyByRow)->total())->toBe(19);
        expect(Assign::maximize([[5, 5], [1, 9]], Solver::Greedy)->pairs())->toBe([[0, 0], [1, 1]]);
    });
});

/**
 * @param list<list<int|null>> $costs
 */
function exactTotal(array $costs, bool $minimize = true): int
{
    $solvers = [Solver::Hungarian, Solver::JonkerVolgenant, Solver::Auction, Solver::Enumerate];
    $expected = null;
    foreach ($solvers as $solver) {
        $result = $minimize
            ? Assign::minimize($costs, $solver)
            : Assign::maximize($costs, $solver);
        if ($expected === null) {
            $expected = $result->total();
        } else {
            expect($result->total())->toBe($expected);
        }
    }

    return $expected ?? 0;
}
