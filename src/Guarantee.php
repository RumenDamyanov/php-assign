<?php

declare(strict_types=1);

namespace Rumenx\PhpAssign;

/**
 * What an assignment total promises.
 */
enum Guarantee: string
{
    case Optimal = 'optimal';
    case Heuristic = 'heuristic';
}
