<?php

declare(strict_types=1);

namespace Arborikit;

use Arborikit\Internal\Value;

/**
 * Nœud d'arbre binaire de recherche.
 *
 * Les enfants valent `null` (pas de sentinelle), comme côté C et C++.
 * Les propriétés sont publiques : `validate()` peut ainsi être pris en défaut
 * volontairement dans les tests, exactement comme `setKeyForTest()` en Java.
 */
final class BSTNode
{
    public function __construct(
        public mixed $key,
        public ?BSTNode $left = null,
        public ?BSTNode $right = null,
    ) {
    }

    public function getKey(): mixed
    {
        return $this->key;
    }

    /** Sous-arbre gauche, ou `null`. */
    public function getLeft(): ?BSTNode
    {
        return $this->left;
    }

    /** Sous-arbre droit, ou `null`. */
    public function getRight(): ?BSTNode
    {
        return $this->right;
    }

    public function __toString(): string
    {
        return Value::text($this->key);
    }
}
