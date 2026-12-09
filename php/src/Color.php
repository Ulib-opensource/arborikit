<?php

declare(strict_types=1);

namespace Arborikit;

/**
 * Couleur d'un nœud rouge-noir.
 *
 * Les valeurs `'R'` / `'N'` sont identiques à celles des autres ports
 * (Python `Color.RED/BLACK`, Java `Color.RED/BLACK`, C `RB_RED/RB_BLACK`,
 * C++ `Color::Red/Black`) : un nœud s'affiche donc de la même façon dans les
 * cinq langages.
 */
enum Color: string
{
    case Red = 'R';
    case Black = 'N';

    /** Étiquette courte utilisée par `__toString()` (`R` ou `N`). */
    public function label(): string
    {
        return $this->value;
    }
}
