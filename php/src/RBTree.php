<?php

declare(strict_types=1);

namespace Arborikit;

use Arborikit\Internal\Value;

/**
 * Arbre rouge-noir (ARN) — implémentation CLRS complète, observable.
 *
 * PHP n'expose aucun ARN : ni `SplPriorityQueue` (tas), ni `Ds\Map` (externe)
 * ne permettent de lire une couleur, de voir une rotation ou de vérifier les
 * invariants. Cette classe expose tout, couleurs et nœuds compris.
 *
 * Cinq invariants vérifiables par `validate()` :
 * 1. chaque nœud est rouge ou noir ;
 * 2. la racine est noire ;
 * 3. toute feuille (NIL) est noire ;
 * 4. un nœud rouge a deux enfants noirs (pas de rouge-rouge) ;
 * 5. tout chemin racine → feuille a le même nombre de nœuds noirs.
 *
 * Les doublons sont ignorés. L'ordre est défini par le comparateur fourni au
 * constructeur, `$a <=> $b` par défaut.
 *
 * Implémente `Countable` (`count($tree)`) et `IteratorAggregate`
 * (`foreach ($tree as $key)` parcourt en ordre croissant).
 */
final class RBTree implements \Countable, \IteratorAggregate
{
    /** Sentinelle NIL, noire, partagée par tous les nœuds. */
    private RBNode $nil;

    private RBNode $root;

    private int $size = 0;

    /** @var \Closure(mixed, mixed): int */
    private \Closure $compare;

    /**
     * @param iterable<mixed>                    $items   clés initiales
     * @param (callable(mixed, mixed): int)|null $compare comparateur, `<=>` par défaut
     */
    public function __construct(iterable $items = [], ?callable $compare = null)
    {
        $this->compare = $compare === null
            ? static fn (mixed $a, mixed $b): int => $a <=> $b
            : \Closure::fromCallable($compare);

        $this->nil = new RBNode(null, Color::Black, true);
        $this->root = $this->nil;

        foreach ($items as $item) {
            $this->insert($item);
        }
    }

    // --------------------------- état ---------------------------

    public function isEmpty(): bool
    {
        return $this->root === $this->nil;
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
    public function getRoot(): ?RBNode
    {
        return $this->root === $this->nil ? null : $this->root;
    }

    /** @return \Traversable<int, mixed> ordre croissant */
    public function getIterator(): \Traversable
    {
        return new \ArrayIterator($this->inorder());
    }

    // ------------------------- rotations ------------------------

    private function leftRotate(RBNode $x): void
    {
        $y = $x->right;
        $x->right = $y->left;
        if ($y->left !== $this->nil) {
            $y->left->parent = $x;
        }
        $y->parent = $x->parent;
        if ($x->parent === null) {
            $this->root = $y;
        } elseif ($x === $x->parent->left) {
            $x->parent->left = $y;
        } else {
            $x->parent->right = $y;
        }
        $y->left = $x;
        $x->parent = $y;
    }

    private function rightRotate(RBNode $x): void
    {
        $y = $x->left;
        $x->left = $y->right;
        if ($y->right !== $this->nil) {
            $y->right->parent = $x;
        }
        $y->parent = $x->parent;
        if ($x->parent === null) {
            $this->root = $y;
        } elseif ($x === $x->parent->right) {
            $x->parent->right = $y;
        } else {
            $x->parent->left = $y;
        }
        $y->right = $x;
        $x->parent = $y;
    }

    // ------------------------ insertion -------------------------

    /**
     * Insère `$key` (nœud rouge + rééquilibrage). Retourne `false` si la clé
     * est déjà présente.
     *
     * @throws \InvalidArgumentException si `$key` vaut `null`
     */
    public function insert(mixed $key): bool
    {
        if ($key === null) {
            throw new \InvalidArgumentException('clé null interdite');
        }

        $y = null;
        $x = $this->root;
        while ($x !== $this->nil) {
            $y = $x;
            $cmp = ($this->compare)($key, $x->key);
            if ($cmp === 0) {
                return false;
            }
            $x = $cmp < 0 ? $x->left : $x->right;
        }

        $z = new RBNode($key, Color::Red);
        $z->left = $this->nil;
        $z->right = $this->nil;
        $z->parent = $y;

        if ($y === null) {
            $this->root = $z;
        } elseif (($this->compare)($key, $y->key) < 0) {
            $y->left = $z;
        } else {
            $y->right = $z;
        }
        ++$this->size;
        $this->insertFixup($z);

        return true;
    }

    private function insertFixup(RBNode $z): void
    {
        while ($z->parent !== null && $z->parent->color === Color::Red) {
            $grandParent = $z->parent->parent;
            if ($z->parent === $grandParent->left) {
                $uncle = $grandParent->right;
                if ($uncle->color === Color::Red) {                 // cas 1
                    $z->parent->color = Color::Black;
                    $uncle->color = Color::Black;
                    $grandParent->color = Color::Red;
                    $z = $grandParent;
                } else {
                    if ($z === $z->parent->right) {                 // cas 2
                        $z = $z->parent;
                        $this->leftRotate($z);
                    }
                    $z->parent->color = Color::Black;               // cas 3
                    $z->parent->parent->color = Color::Red;
                    $this->rightRotate($z->parent->parent);
                }
            } else {
                $uncle = $grandParent->left;
                if ($uncle->color === Color::Red) {
                    $z->parent->color = Color::Black;
                    $uncle->color = Color::Black;
                    $grandParent->color = Color::Red;
                    $z = $grandParent;
                } else {
                    if ($z === $z->parent->left) {
                        $z = $z->parent;
                        $this->rightRotate($z);
                    }
                    $z->parent->color = Color::Black;
                    $z->parent->parent->color = Color::Red;
                    $this->leftRotate($z->parent->parent);
                }
            }
        }
        $this->root->color = Color::Black;
    }

    // ------------------------ recherche -------------------------

    /** Nœud contenant la clé, ou `null`. */
    public function find(mixed $key): ?RBNode
    {
        if ($key === null) {
            return null;
        }
        $x = $this->root;
        while ($x !== $this->nil) {
            $cmp = ($this->compare)($key, $x->key);
            if ($cmp === 0) {
                return $x;
            }
            $x = $cmp < 0 ? $x->left : $x->right;
        }

        return null;
    }

    /** @throws \UnderflowException si l'arbre est vide */
    public function min(): mixed
    {
        if ($this->isEmpty()) {
            throw new \UnderflowException('arbre vide');
        }

        return $this->minimum($this->root)->key;
    }

    /** @throws \UnderflowException si l'arbre est vide */
    public function max(): mixed
    {
        if ($this->isEmpty()) {
            throw new \UnderflowException('arbre vide');
        }

        return $this->maximum($this->root)->key;
    }

    private function minimum(RBNode $x): RBNode
    {
        while ($x->left !== $this->nil) {
            $x = $x->left;
        }

        return $x;
    }

    private function maximum(RBNode $x): RBNode
    {
        while ($x->right !== $this->nil) {
            $x = $x->right;
        }

        return $x;
    }

    /** Plus petit élément strictement supérieur à `$key`, ou `null`. */
    public function successor(mixed $key): mixed
    {
        $x = $this->find($key);
        if ($x === null) {
            return null;
        }
        if ($x->right !== $this->nil) {
            return $this->minimum($x->right)->key;
        }
        $y = $x->parent;
        while ($y !== null && $x === $y->right) {
            $x = $y;
            $y = $y->parent;
        }

        return $y === null ? null : $y->key;
    }

    /** Plus grand élément strictement inférieur à `$key`, ou `null`. */
    public function predecessor(mixed $key): mixed
    {
        $x = $this->find($key);
        if ($x === null) {
            return null;
        }
        if ($x->left !== $this->nil) {
            return $this->maximum($x->left)->key;
        }
        $y = $x->parent;
        while ($y !== null && $x === $y->left) {
            $x = $y;
            $y = $y->parent;
        }

        return $y === null ? null : $y->key;
    }

    // ----------------------- suppression ------------------------

    /** Supprime `$key`. Retourne `false` si absent. */
    public function delete(mixed $key): bool
    {
        $z = $this->find($key);
        if ($z === null) {
            return false;
        }
        $this->deleteNode($z);
        --$this->size;

        return true;
    }

    /** Alias de `delete()` — même nom que côté C++ (`erase`). */
    public function erase(mixed $key): bool
    {
        return $this->delete($key);
    }

    private function transplant(RBNode $u, RBNode $v): void
    {
        if ($u->parent === null) {
            $this->root = $v;
        } elseif ($u === $u->parent->left) {
            $u->parent->left = $v;
        } else {
            $u->parent->right = $v;
        }
        $v->parent = $u->parent;
    }

    private function deleteNode(RBNode $z): void
    {
        $y = $z;
        $yOriginalColor = $y->color;

        if ($z->left === $this->nil) {
            $x = $z->right;
            $this->transplant($z, $z->right);
        } elseif ($z->right === $this->nil) {
            $x = $z->left;
            $this->transplant($z, $z->left);
        } else {
            $y = $this->minimum($z->right);
            $yOriginalColor = $y->color;
            $x = $y->right;
            if ($y->parent === $z) {
                $x->parent = $y;
            } else {
                $this->transplant($y, $y->right);
                $y->right = $z->right;
                $y->right->parent = $y;
            }
            $this->transplant($z, $y);
            $y->left = $z->left;
            $y->left->parent = $y;
            $y->color = $z->color;
        }

        if ($yOriginalColor === Color::Black) {
            $this->deleteFixup($x);
        }
    }

    private function deleteFixup(RBNode $x): void
    {
        while ($x !== $this->root && $x->color === Color::Black) {
            if ($x === $x->parent->left) {
                $w = $x->parent->right;
                if ($w->color === Color::Red) {                     // cas 1
                    $w->color = Color::Black;
                    $x->parent->color = Color::Red;
                    $this->leftRotate($x->parent);
                    $w = $x->parent->right;
                }
                if ($w->left->color === Color::Black && $w->right->color === Color::Black) { // cas 2
                    $w->color = Color::Red;
                    $x = $x->parent;
                } else {
                    if ($w->right->color === Color::Black) {        // cas 3
                        $w->left->color = Color::Black;
                        $w->color = Color::Red;
                        $this->rightRotate($w);
                        $w = $x->parent->right;
                    }
                    $w->color = $x->parent->color;                  // cas 4
                    $x->parent->color = Color::Black;
                    $w->right->color = Color::Black;
                    $this->leftRotate($x->parent);
                    $x = $this->root;
                }
            } else {
                $w = $x->parent->left;
                if ($w->color === Color::Red) {
                    $w->color = Color::Black;
                    $x->parent->color = Color::Red;
                    $this->rightRotate($x->parent);
                    $w = $x->parent->left;
                }
                if ($w->right->color === Color::Black && $w->left->color === Color::Black) {
                    $w->color = Color::Red;
                    $x = $x->parent;
                } else {
                    if ($w->left->color === Color::Black) {
                        $w->right->color = Color::Black;
                        $w->color = Color::Red;
                        $this->leftRotate($w);
                        $w = $x->parent->left;
                    }
                    $w->color = $x->parent->color;
                    $x->parent->color = Color::Black;
                    $w->left->color = Color::Black;
                    $this->rightRotate($x->parent);
                    $x = $this->root;
                }
            }
        }
        $x->color = Color::Black;
    }

    public function clear(): void
    {
        $this->root = $this->nil;
        $this->size = 0;
    }

    // ------------------------ parcours --------------------------

    /** Ordre croissant. @return list<mixed> */
    public function inorder(): array
    {
        $out = [];
        $this->inorderInto($this->root, $out);

        return $out;
    }

    /** @param list<mixed> $out */
    private function inorderInto(RBNode $node, array &$out): void
    {
        if ($node === $this->nil) {
            return;
        }
        $this->inorderInto($node->left, $out);
        $out[] = $node->key;
        $this->inorderInto($node->right, $out);
    }

    /** @return list<mixed> */
    public function preorder(): array
    {
        $out = [];
        $this->preorderInto($this->root, $out);

        return $out;
    }

    /** @param list<mixed> $out */
    private function preorderInto(RBNode $node, array &$out): void
    {
        if ($node === $this->nil) {
            return;
        }
        $out[] = $node->key;
        $this->preorderInto($node->left, $out);
        $this->preorderInto($node->right, $out);
    }

    /** @return list<mixed> */
    public function postorder(): array
    {
        $out = [];
        $this->postorderInto($this->root, $out);

        return $out;
    }

    /** @param list<mixed> $out */
    private function postorderInto(RBNode $node, array &$out): void
    {
        if ($node === $this->nil) {
            return;
        }
        $this->postorderInto($node->left, $out);
        $this->postorderInto($node->right, $out);
        $out[] = $node->key;
    }

    /** @return list<mixed> */
    public function levelorder(): array
    {
        $out = [];
        if ($this->isEmpty()) {
            return $out;
        }
        $queue = [$this->root];
        for ($i = 0; $i < count($queue); ++$i) {
            $node = $queue[$i];
            $out[] = $node->key;
            if ($node->left !== $this->nil) {
                $queue[] = $node->left;
            }
            if ($node->right !== $this->nil) {
                $queue[] = $node->right;
            }
        }

        return $out;
    }

    /** Tous les nœuds réels, en préordre (sentinelle exclue). @return list<RBNode> */
    public function nodes(): array
    {
        $out = [];
        $this->collect($this->root, $out);

        return $out;
    }

    /** @param list<RBNode> $out */
    private function collect(RBNode $node, array &$out): void
    {
        if ($node === $this->nil) {
            return;
        }
        $out[] = $node;
        $this->collect($node->left, $out);
        $this->collect($node->right, $out);
    }

    // ------------------------- mesures --------------------------

    /** Hauteur : arbre vide = -1, un nœud = 0. */
    public function height(): int
    {
        if ($this->isEmpty()) {
            return -1;
        }
        $best = 0;
        $stack = [[$this->root, 0]];
        while ($stack !== []) {
            [$node, $depth] = array_pop($stack);
            $best = max($best, $depth);
            if ($node->left !== $this->nil) {
                $stack[] = [$node->left, $depth + 1];
            }
            if ($node->right !== $this->nil) {
                $stack[] = [$node->right, $depth + 1];
            }
        }

        return $best;
    }

    /**
     * Hauteur noire : nœuds noirs sur un chemin racine → feuille, NIL inclus.
     * Un arbre vide vaut donc 1, comme dans les autres ports.
     */
    public function blackHeight(): int
    {
        return $this->blackHeightOf($this->root);
    }

    private function blackHeightOf(RBNode $node): int
    {
        if ($node === $this->nil) {
            return 1;
        }

        return $this->blackHeightOf($node->left) + ($node->color === Color::Black ? 1 : 0);
    }

    /** Nombre de nœuds d'une couleur donnée. */
    public function countColor(Color $color): int
    {
        $count = 0;
        foreach ($this->nodes() as $node) {
            if ($node->color === $color) {
                ++$count;
            }
        }

        return $count;
    }

    /**
     * Répartition des couleurs.
     *
     * @return array{red: int, black: int}
     */
    public function colorCounts(): array
    {
        return [
            'red' => $this->countColor(Color::Red),
            'black' => $this->countColor(Color::Black),
        ];
    }

    // ---------------------- vérification ------------------------

    /**
     * Vérifie les cinq invariants et la propriété ABR.
     *
     * @throws \LogicException au premier invariant violé
     */
    public function validate(): void
    {
        if ($this->isEmpty()) {
            return;
        }
        if ($this->root->color === Color::Red) {
            throw new \LogicException('invariant 2 violé : racine rouge');
        }
        if ($this->root->parent !== null) {
            throw new \LogicException('la racine a un parent');
        }
        $this->check($this->root, null, null);
        if ($this->checkBlackHeight($this->root) < 0) {
            throw new \LogicException('invariant 5 violé : hauteurs noires différentes');
        }
    }

    private function check(RBNode $node, mixed $lo, mixed $hi): void
    {
        if ($node === $this->nil) {
            return;
        }
        if ($lo !== null && ($this->compare)($lo, $node->key) >= 0) {
            throw new \LogicException(
                'propriété ABR violée : ' . Value::text($node->key) . ' <= ' . Value::text($lo)
            );
        }
        if ($hi !== null && ($this->compare)($node->key, $hi) >= 0) {
            throw new \LogicException(
                'propriété ABR violée : ' . Value::text($node->key) . ' >= ' . Value::text($hi)
            );
        }
        if ($node->color === Color::Red) {
            if ($node->left->color === Color::Red) {
                throw new \LogicException(
                    'invariant 4 violé (rouge-rouge) : '
                    . Value::text($node->key) . '/' . Value::text($node->left->key)
                );
            }
            if ($node->right->color === Color::Red) {
                throw new \LogicException(
                    'invariant 4 violé (rouge-rouge) : '
                    . Value::text($node->key) . '/' . Value::text($node->right->key)
                );
            }
        }
        $this->check($node->left, $lo, $node->key);
        $this->check($node->right, $node->key, $hi);
    }

    private function checkBlackHeight(RBNode $node): int
    {
        if ($node === $this->nil) {
            return 1;
        }
        $left = $this->checkBlackHeight($node->left);
        $right = $this->checkBlackHeight($node->right);
        if ($left < 0 || $right < 0 || $left !== $right) {
            return -1;
        }

        return $left + ($node->color === Color::Black ? 1 : 0);
    }

    // ------------------------ affichage -------------------------

    /** Représentation arborescente avec couleurs, sans saut de ligne final. */
    public function toString(): string
    {
        $lines = [];
        $this->render($this->root, '', true, $lines);

        return implode("\n", $lines);
    }

    /** Alias de `toString()` — même nom que côté Java. */
    public function toTreeString(): string
    {
        return $this->toString();
    }

    /** @param list<string> $lines */
    private function render(RBNode $node, string $prefix, bool $isLast, array &$lines): void
    {
        if ($node === $this->nil) {
            return;
        }
        $lines[] = $prefix . ($isLast ? '└── ' : '├── ') . (string) $node;
        $childPrefix = $prefix . ($isLast ? '    ' : '│   ');
        $kids = [];
        if ($node->left !== $this->nil) {
            $kids[] = $node->left;
        }
        if ($node->right !== $this->nil) {
            $kids[] = $node->right;
        }
        foreach ($kids as $i => $child) {
            $this->render($child, $childPrefix, $i === count($kids) - 1, $lines);
        }
    }

    public function __toString(): string
    {
        return $this->toString();
    }
}
