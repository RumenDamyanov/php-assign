<?php

declare(strict_types=1);

namespace Rumenx\PhpAssign;

/**
 * Whether the total should be as small or as large as possible.
 */
enum Objective: string
{
    case Minimize = 'minimize';
    case Maximize = 'maximize';
}
