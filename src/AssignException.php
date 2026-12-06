<?php

declare(strict_types=1);

namespace Rumenx\PhpAssign;

/**
 * A table or a total the solvers refuse.
 */
final class AssignException extends \RuntimeException
{
    public function __construct(
        string $message,
        private readonly string $reasonCode,
    ) {
        parent::__construct($message);
    }

    /**
     * Stable reason code shared with the Rust crate and the Go module.
     */
    public function reason(): string
    {
        return $this->reasonCode;
    }

    public static function ragged(int $row, int $expected, int $found): self
    {
        return new self(
            "row {$row} has {$found} columns; the matrix width is {$expected}",
            'ragged',
        );
    }

    public static function tooLarge(int $dimension): self
    {
        $limit = Assign::MAX_DIMENSION;

        return new self("a side has {$dimension} entries; the limit is {$limit}", 'too_large');
    }

    public static function enumerateLimit(int $size): self
    {
        $limit = Assign::ENUMERATE_LIMIT;

        return new self("enumerate solves at most {$limit} on a side; this matrix needs {$size}", 'enumerate_limit');
    }

    public static function costOutOfRange(): self
    {
        return new self('a cost or an intermediate value does not fit in the solver', 'cost_out_of_range');
    }

    public static function totalOverflow(): self
    {
        return new self('the total does not fit in the cost type', 'total_overflow');
    }

    public static function searchLimit(Solver $solver): self
    {
        return new self("the {$solver->name()} solver stopped before an assignment", 'search_limit');
    }

    public static function invalidMatrix(string $message): self
    {
        return new self($message, 'invalid_matrix');
    }
}
