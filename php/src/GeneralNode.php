<?php

declare(strict_types=1);

namespace Arborikit;

use Arborikit\Internal\Value;

/**
 * Nœud d'arbre généraliste (n-aire).
 *
 * Chaque nœud a un parent (sauf la racine) et une liste ordonnée d'enfants.
 * Les propriétés sont publiques, comme les nœuds C++ (`GeneralTree<T>::Node`) :
 * l'objectif est l'observation et l'enseignement, pas l'encapsulation totale.
 */
final class GeneralNode
{
    /** @var list<GeneralNode> Enfants, dans l'ordre d'insertion. */
    public array $children = [];

    public function __construct(
        public mixed $data,
        public ?GeneralNode $parent = null,
    ) {
    }

    /** Ajoute un enfant et retourne le nœud créé. */
    public function addChild(mixed $data): GeneralNode
    {
        $child = new self($data, $this);
        $this->children[] = $child;

        return $child;
    }

    /** Rattache un nœud existant (il est d'abord détaché de son parent). */
    public function addNode(GeneralNode $node): GeneralNode
    {
        if ($node->parent !== null) {
            $node->parent->removeChild($node);
        }
        $node->parent = $this;
        $this->children[] = $node;

        return $node;
    }

    /** Supprime un enfant direct. */
    public function removeChild(GeneralNode $node): bool
    {
        $index = array_search($node, $this->children, true);
        if ($index === false) {
            return false;
        }
        array_splice($this->children, $index, 1);
        $node->parent = null;

        return true;
    }

    public function getData(): mixed
    {
        return $this->data;
    }

    public function setData(mixed $data): void
    {
        $this->data = $data;
    }

    public function getParent(): ?GeneralNode
    {
        return $this->parent;
    }

    /** @return list<GeneralNode> */
    public function getChildren(): array
    {
        return $this->children;
    }

    public function childCount(): int
    {
        return count($this->children);
    }

    public function isLeaf(): bool
    {
        return $this->children === [];
    }

    public function isRoot(): bool
    {
        return $this->parent === null;
    }

    /** Profondeur : la racine vaut 0. */
    public function depth(): int
    {
        $depth = 0;
        $current = $this;

        while ($current->parent !== null) {
            ++$depth;
            $current = $current->parent;
        }

        return $depth;
    }

    /** Hauteur du sous-arbre : une feuille vaut 0. */
    public function height(): int
    {
        $height = 0;
        foreach ($this->children as $child) {
            $height = max($height, 1 + $child->height());
        }

        return $height;
    }

    /** Nombre de nœuds du sous-arbre, soi inclus. */
    public function subtreeSize(): int
    {
        $size = 1;
        foreach ($this->children as $child) {
            $size += $child->subtreeSize();
        }

        return $size;
    }

    /** Chemin racine → ce nœud. @return list<mixed> */
    public function pathFromRoot(): array
    {
        $path = [];
        $current = $this;
        while ($current !== null) {
            $path[] = $current->data;
            $current = $current->parent;
        }

        return array_reverse($path);
    }

    public function __toString(): string
    {
        return Value::text($this->data);
    }
}
