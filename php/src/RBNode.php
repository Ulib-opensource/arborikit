<?php

declare(strict_types=1);

namespace Arborikit;

use Arborikit\Internal\Value;

/**
 * Nœud rouge-noir exposé (couleur lisible, parent accessible).
 *
 * La sentinelle NIL est un `RBNode` comme les autres (`isNil()` vaut `true`),
 * si bien que les rotations et le fixup n'ont aucune vérification `null` à
 * faire. Les accesseurs `getLeft()` / `getRight()` masquent cette sentinelle
 * et renvoient `null`, comme côté Java : l'API publique ne laisse jamais
 * fuiter NIL.
 *
 * Les propriétés sont publiques : les couleurs et les rotations doivent rester
 * observables (c'est tout l'intérêt par rapport à `Ds\Map`).
 */
final class RBNode
{
    public ?RBNode $parent;

    public RBNode $left;

    public RBNode $right;

    /** Vrai uniquement pour la sentinelle de l'arbre. */
    private bool $nil;

    public function __construct(
        public mixed $key = null,
        public Color $color = Color::Black,
        bool $nil = false,
    ) {
        $this->nil = $nil;
        $this->parent = null;
        $this->left = $this;
        $this->right = $this;
    }

    public function getKey(): mixed
    {
        return $this->key;
    }

    public function getColor(): Color
    {
        return $this->color;
    }

    public function isRed(): bool
    {
        return $this->color === Color::Red;
    }

    public function isBlack(): bool
    {
        return $this->color === Color::Black;
    }

    /** Vrai pour la sentinelle NIL (jamais exposée par l'API publique). */
    public function isNil(): bool
    {
        return $this->nil;
    }

    /** Enfant gauche, ou `null` pour une feuille. */
    public function getLeft(): ?RBNode
    {
        return $this->left->nil ? null : $this->left;
    }

    /** Enfant droit, ou `null` pour une feuille. */
    public function getRight(): ?RBNode
    {
        return $this->right->nil ? null : $this->right;
    }

    public function getParent(): ?RBNode
    {
        return $this->parent;
    }

    /** `50(N)`, `30(R)`, etc. — même format que les autres ports. */
    public function __toString(): string
    {
        return Value::text($this->key) . '(' . $this->color->value . ')';
    }
}
