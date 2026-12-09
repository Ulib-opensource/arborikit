<?php

declare(strict_types=1);

namespace Arborikit;

use Arborikit\Internal\Value;

/**
 * Arbre généraliste (n-aire), sans dépendance.
 *
 * Enveloppe un nœud racine. Chaque nœud a un parent (sauf la racine) et une
 * liste ordonnée d'enfants — contrairement à `SplDoublyLinkedList` ou à un
 * tableau, la structure parent/enfant est explicite et parcourable.
 *
 * Même API que les autres ports : `add`, `prune`, `find`, `preorder`,
 * `postorder`, `levelorder`, `leaves`, `size`, `height`.
 *
 * L'égalité des données suit `==` (sémantique PHP), cohérente avec `<=>`
 * utilisé pour l'ordre des clés dans `BST` et `RBTree`.
 *
 * Implémente `Countable` (`count($tree)`) comme Python implémente `__len__`.
 */
final class GeneralTree implements \Countable
{
    public readonly GeneralNode $root;

    public function __construct(mixed $rootData)
    {
        $this->root = new GeneralNode($rootData);
    }

    public function getRoot(): GeneralNode
    {
        return $this->root;
    }

    /** Taille totale (nombre de nœuds). */
    public function size(): int
    {
        return $this->root->subtreeSize();
    }

    public function count(): int
    {
        return $this->size();
    }

    /** Hauteur : racine seule = 0. */
    public function height(): int
    {
        return $this->root->height();
    }

    // ------------------------- parcours -------------------------

    /** DFS préordre : nœud puis enfants. @return list<mixed> */
    public function preorder(): array
    {
        $out = [];
        $stack = [$this->root];
        while ($stack !== []) {
            $node = array_pop($stack);
            $out[] = $node->data;
            for ($i = count($node->children) - 1; $i >= 0; --$i) {
                $stack[] = $node->children[$i];
            }
        }

        return $out;
    }

    /** DFS postordre : enfants puis nœud. @return list<mixed> */
    public function postorder(): array
    {
        $out = [];
        self::postorderInto($this->root, $out);

        return $out;
    }

    /** @param list<mixed> $out */
    private static function postorderInto(GeneralNode $node, array &$out): void
    {
        foreach ($node->children as $child) {
            self::postorderInto($child, $out);
        }
        $out[] = $node->data;
    }

    /** BFS, niveau par niveau. @return list<mixed> */
    public function levelorder(): array
    {
        $out = [];
        $queue = [$this->root];
        for ($i = 0; $i < count($queue); ++$i) {
            $node = $queue[$i];
            $out[] = $node->data;
            foreach ($node->children as $child) {
                $queue[] = $child;
            }
        }

        return $out;
    }

    /** Toutes les feuilles, de gauche à droite. @return list<mixed> */
    public function leaves(): array
    {
        $out = [];
        $stack = [$this->root];
        while ($stack !== []) {
            $node = array_pop($stack);
            if ($node->isLeaf()) {
                $out[] = $node->data;
                continue;
            }
            for ($i = count($node->children) - 1; $i >= 0; --$i) {
                $stack[] = $node->children[$i];
            }
        }

        return $out;
    }

    // ------------------------ recherche -------------------------

    /** Premier nœud contenant `$data`, ou `null`. */
    public function find(mixed $data): ?GeneralNode
    {
        $stack = [$this->root];
        while ($stack !== []) {
            $node = array_pop($stack);
            if ($node->data == $data) {
                return $node;
            }
            for ($i = count($node->children) - 1; $i >= 0; --$i) {
                $stack[] = $node->children[$i];
            }
        }

        return null;
    }

    // -------------------------- édition -------------------------

    /**
     * Ajoute `$childData` sous le nœud contenant `$parentData`.
     *
     * @throws \InvalidArgumentException si le parent est introuvable
     */
    public function add(mixed $parentData, mixed $childData): GeneralNode
    {
        $parent = $this->find($parentData);
        if ($parent === null) {
            throw new \InvalidArgumentException(
                'Nœud parent introuvable : ' . Value::text($parentData)
            );
        }

        return $parent->addChild($childData);
    }

    /** Supprime le nœud et tout son sous-arbre. La racine n'est pas supprimable. */
    public function prune(mixed $data): bool
    {
        $node = $this->find($data);
        if ($node === null || $node->parent === null) {
            return false;
        }

        return $node->parent->removeChild($node);
    }

    // ------------------------ affichage -------------------------

    /** Affichage arborescent indenté (sans saut de ligne final). */
    public function toString(): string
    {
        $lines = [];
        self::render($this->root, '', true, $lines);

        return implode("\n", $lines);
    }

    /** @param list<string> $lines */
    private static function render(GeneralNode $node, string $prefix, bool $isLast, array &$lines): void
    {
        $lines[] = $prefix . ($isLast ? '└── ' : '├── ') . Value::text($node->data);
        $childPrefix = $prefix . ($isLast ? '    ' : '│   ');
        $count = count($node->children);
        foreach ($node->children as $i => $child) {
            self::render($child, $childPrefix, $i === $count - 1, $lines);
        }
    }

    public function __toString(): string
    {
        return $this->toString();
    }
}
