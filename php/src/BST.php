<?php

declare(strict_types=1);

namespace Arborikit;

use Arborikit\Internal\Value;

/**
 * Arbre binaire de recherche NON équilibré (ABR / BST).
 *
 * Propriété : pour tout nœud, sous-arbre gauche < nœud < sous-arbre droit.
 * Complexités : O(log n) en moyenne, O(n) au pire (insertion triée).
 *
 * PHP n'a pas d'arbre binaire de recherche non équilibré dans sa bibliothèque
 * standard (`SplObjectStorage` n'est pas ordonné, `Ds\Set` est externe). Garder
 * l'ABR déséquilibré est volontaire : `height()` et `isDegenerate()` rendent la
 * dégénérescence observable.
 *
 * Les doublons sont ignorés. L'ordre est défini par le comparateur fourni au
 * constructeur, `$a <=> $b` par défaut.
 *
 * Implémente `Countable` (`count($tree)`) et `IteratorAggregate`
 * (`foreach ($tree as $key)` parcourt en ordre croissant), comme Python
 * implémente `__len__` et `__iter__`.
 */
final class BST implements \Countable, \IteratorAggregate
{
    private ?BSTNode $root = null;

    private int $size = 0;

    /** @var \Closure(mixed, mixed): int */
    private \Closure $compare;

    /**
     * @param iterable<mixed>             $items   clés initiales
     * @param (callable(mixed, mixed): int)|null $compare comparateur, `<=>` par défaut
     */
    public function __construct(iterable $items = [], ?callable $compare = null)
    {
        $this->compare = $compare === null
            ? static fn (mixed $a, mixed $b): int => $a <=> $b
            : \Closure::fromCallable($compare);

        foreach ($items as $item) {
            $this->insert($item);
        }
    }

    // --------------------------- état ---------------------------

    public function isEmpty(): bool
    {
        return $this->root === null;
    }

    public function size(): int
    {
        return $this->size;
    }

    public function count(): int
    {
        return $this->size;
    }

    public function contains(mixed $key): bool
    {
        return $this->find($key) !== null;
    }

    /** Racine exposée, ou `null` si l'arbre est vide. */
    public function getRoot(): ?BSTNode
    {
        return $this->root;
    }

    /** @return \Traversable<int, mixed> ordre croissant */
    public function getIterator(): \Traversable
    {
        return new \ArrayIterator($this->inorder());
    }

    // ------------------------ insertion -------------------------

    /**
     * Insère `$key`. Retourne `false` si la clé est déjà présente.
     *
     * @throws \InvalidArgumentException si `$key` vaut `null`
     */
    public function insert(mixed $key): bool
    {
        if ($key === null) {
            throw new \InvalidArgumentException('clé null interdite');
        }
        if ($this->root === null) {
            $this->root = new BSTNode($key);
            $this->size = 1;

            return true;
        }

        $current = $this->root;
        while (true) {
            $cmp = ($this->compare)($key, $current->key);
            if ($cmp === 0) {
                return false;
            }
            if ($cmp < 0) {
                if ($current->left === null) {
                    $current->left = new BSTNode($key);
                    ++$this->size;

                    return true;
                }
                $current = $current->left;
            } else {
                if ($current->right === null) {
                    $current->right = new BSTNode($key);
                    ++$this->size;

                    return true;
                }
                $current = $current->right;
            }
        }
    }

    // ------------------------ recherche -------------------------

    /** Nœud contenant la clé, ou `null`. */
    public function find(mixed $key): ?BSTNode
    {
        if ($key === null) {
            return null;
        }
        $current = $this->root;
        while ($current !== null) {
            $cmp = ($this->compare)($key, $current->key);
            if ($cmp === 0) {
                return $current;
            }
            $current = $cmp < 0 ? $current->left : $current->right;
        }

        return null;
    }

    /** @throws \UnderflowException si l'arbre est vide */
    public function min(): mixed
    {
        if ($this->root === null) {
            throw new \UnderflowException('arbre vide');
        }

        return $this->minNode($this->root)->key;
    }

    /** @throws \UnderflowException si l'arbre est vide */
    public function max(): mixed
    {
        if ($this->root === null) {
            throw new \UnderflowException('arbre vide');
        }

        return $this->maxNode($this->root)->key;
    }

    /** Plus petit élément strictement supérieur à `$key`, ou `null`. */
    public function successor(mixed $key): mixed
    {
        $current = $this->root;
        $best = null;
        while ($current !== null) {
            $cmp = ($this->compare)($key, $current->key);
            if ($cmp < 0) {
                $best = $current->key;
                $current = $current->left;
            } elseif ($cmp > 0) {
                $current = $current->right;
            } else {
                if ($current->right !== null) {
                    return $this->minNode($current->right)->key;
                }

                return $best;
            }
        }

        return $best;
    }

    /** Plus grand élément strictement inférieur à `$key`, ou `null`. */
    public function predecessor(mixed $key): mixed
    {
        $current = $this->root;
        $best = null;
        while ($current !== null) {
            $cmp = ($this->compare)($key, $current->key);
            if ($cmp > 0) {
                $best = $current->key;
                $current = $current->right;
            } elseif ($cmp < 0) {
                $current = $current->left;
            } else {
                if ($current->left !== null) {
                    return $this->maxNode($current->left)->key;
                }

                return $best;
            }
        }

        return $best;
    }

    private function minNode(BSTNode $node): BSTNode
    {
        while ($node->left !== null) {
            $node = $node->left;
        }

        return $node;
    }

    private function maxNode(BSTNode $node): BSTNode
    {
        while ($node->right !== null) {
            $node = $node->right;
        }

        return $node;
    }

    // ----------------------- suppression ------------------------

    /**
     * Supprime `$key`. Trois cas : feuille, un enfant, deux enfants
     * (remplacement par le successeur).
     */
    public function delete(mixed $key): bool
    {
        if ($key === null) {
            return false;
        }
        $before = $this->size;
        $this->root = $this->deleteRec($this->root, $key);

        return $this->size < $before;
    }

    /** Alias de `delete()` — même nom que côté C++ (`erase`). */
    public function erase(mixed $key): bool
    {
        return $this->delete($key);
    }

    private function deleteRec(?BSTNode $node, mixed $key): ?BSTNode
    {
        if ($node === null) {
            return null;
        }
        $cmp = ($this->compare)($key, $node->key);
        if ($cmp < 0) {
            $node->left = $this->deleteRec($node->left, $key);
        } elseif ($cmp > 0) {
            $node->right = $this->deleteRec($node->right, $key);
        } else {
            --$this->size;
            if ($node->left === null) {
                return $node->right;
            }
            if ($node->right === null) {
                return $node->left;
            }
            $next = $this->minNode($node->right);
            $node->key = $next->key;
            $node->right = $this->deleteRec($node->right, $next->key);
            ++$this->size; // compense le décrément du sous-appel
        }

        return $node;
    }

    public function clear(): void
    {
        $this->root = null;
        $this->size = 0;
    }

    // ------------------------ parcours --------------------------

    /** Ordre croissant. @return list<mixed> */
    public function inorder(): array
    {
        $out = [];
        $stack = [];
        $current = $this->root;
        while ($stack !== [] || $current !== null) {
            while ($current !== null) {
                $stack[] = $current;
                $current = $current->left;
            }
            $current = array_pop($stack);
            $out[] = $current->key;
            $current = $current->right;
        }

        return $out;
    }

    /** @return list<mixed> */
    public function preorder(): array
    {
        $out = [];
        if ($this->root === null) {
            return $out;
        }
        $stack = [$this->root];
        while ($stack !== []) {
            $node = array_pop($stack);
            $out[] = $node->key;
            if ($node->right !== null) {
                $stack[] = $node->right;
            }
            if ($node->left !== null) {
                $stack[] = $node->left;
            }
        }

        return $out;
    }

    /** @return list<mixed> */
    public function postorder(): array
    {
        $out = [];
        self::postorderInto($this->root, $out);

        return $out;
    }

    /** @param list<mixed> $out */
    private static function postorderInto(?BSTNode $node, array &$out): void
    {
        if ($node === null) {
            return;
        }
        self::postorderInto($node->left, $out);
        self::postorderInto($node->right, $out);
        $out[] = $node->key;
    }

    /** @return list<mixed> */
    public function levelorder(): array
    {
        $out = [];
        if ($this->root === null) {
            return $out;
        }
        $queue = [$this->root];
        for ($i = 0; $i < count($queue); ++$i) {
            $node = $queue[$i];
            $out[] = $node->key;
            if ($node->left !== null) {
                $queue[] = $node->left;
            }
            if ($node->right !== null) {
                $queue[] = $node->right;
            }
        }

        return $out;
    }

    // ------------------------- mesures --------------------------

    /** Hauteur : arbre vide = -1, un nœud = 0. */
    public function height(): int
    {
        if ($this->root === null) {
            return -1;
        }
        $best = 0;
        $stack = [[$this->root, 0]];
        while ($stack !== []) {
            [$node, $depth] = array_pop($stack);
            $best = max($best, $depth);
            if ($node->left !== null) {
                $stack[] = [$node->left, $depth + 1];
            }
            if ($node->right !== null) {
                $stack[] = [$node->right, $depth + 1];
            }
        }

        return $best;
    }

    /** Vrai si l'arbre est dégénéré en liste (hauteur == taille - 1). */
    public function isDegenerate(): bool
    {
        return $this->size > 0 && $this->height() === $this->size - 1;
    }

    // ---------------------- vérification ------------------------

    /**
     * Vérifie la propriété ABR.
     *
     * @throws \LogicException si un nœud viole la borne basse ou haute
     */
    public function validate(): void
    {
        $stack = [[$this->root, null, null]];
        while ($stack !== []) {
            [$node, $lo, $hi] = array_pop($stack);
            if ($node === null) {
                continue;
            }
            if ($lo !== null && ($this->compare)($lo, $node->key) >= 0) {
                throw new \LogicException(
                    'ABR violé : ' . Value::text($node->key) . ' <= ' . Value::text($lo)
                );
            }
            if ($hi !== null && ($this->compare)($node->key, $hi) >= 0) {
                throw new \LogicException(
                    'ABR violé : ' . Value::text($node->key) . ' >= ' . Value::text($hi)
                );
            }
            $stack[] = [$node->left, $lo, $node->key];
            $stack[] = [$node->right, $node->key, $hi];
        }
    }

    // ------------------------ affichage -------------------------

    /** Représentation arborescente indentée, sans saut de ligne final. */
    public function toString(): string
    {
        $lines = [];
        self::render($this->root, '', true, $lines);

        return implode("\n", $lines);
    }

    /** Alias de `toString()` — même nom que côté Java. */
    public function toTreeString(): string
    {
        return $this->toString();
    }

    /** @param list<string> $lines */
    private static function render(?BSTNode $node, string $prefix, bool $isLast, array &$lines): void
    {
        if ($node === null) {
            return;
        }
        $lines[] = $prefix . ($isLast ? '└── ' : '├── ') . Value::text($node->key);
        $childPrefix = $prefix . ($isLast ? '    ' : '│   ');
        $kids = array_values(array_filter([$node->left, $node->right], static fn (?BSTNode $n): bool => $n !== null));
        foreach ($kids as $i => $child) {
            self::render($child, $childPrefix, $i === count($kids) - 1, $lines);
        }
    }

    public function __toString(): string
    {
        return $this->toString();
    }
}
