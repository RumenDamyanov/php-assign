<?php

declare(strict_types=1);

namespace Rumenx\PhpAssign;

/**
 * Which rule produces the assignment.
 */
enum Solver: string
{
    case Hungarian = 'hungarian';
    case JonkerVolgenant = 'jonker_volgenant';
    case Auction = 'auction';
    case Greedy = 'greedy';
    case GreedyByRow = 'greedy_by_row';
    case Enumerate = 'enumerate';

    /**
     * True when the solver returns a best total.
     */
    public function isExact(): bool
    {
        return match ($this) {
            self::Hungarian, self::JonkerVolgenant, self::Auction, self::Enumerate => true,
            self::Greedy, self::GreedyByRow => false,
        };
    }

    /**
     * Whether the total is optimal or only the result of a greedy rule.
     */
    public function guarantee(): Guarantee
    {
        return $this->isExact() ? Guarantee::Optimal : Guarantee::Heuristic;
    }

    /**
     * Short name used in errors and logs.
     */
    public function name(): string
    {
        return match ($this) {
            self::Hungarian => 'Hungarian',
            self::JonkerVolgenant => 'Jonker-Volgenant',
            self::Auction => 'auction',
            self::Greedy => 'greedy',
            self::GreedyByRow => 'greedy by row',
            self::Enumerate => 'enumerate',
        };
    }
}
