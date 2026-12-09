<?php

declare(strict_types=1);

/*
 * Tests de la bibliothèque PHP arborikit. Aucun framework, aucune dépendance.
 *
 *   php tests/test_arborikit.php
 *
 * Mêmes cas que les suites Python, Java, C et C++ : les structures et l'API
 * doivent se comporter à l'identique dans les cinq langages.
 */

require __DIR__ . '/bootstrap.php';

use Arborikit\BST;
use Arborikit\BSTNode;
use Arborikit\Color;
use Arborikit\GeneralNode;
use Arborikit\GeneralTree;
use Arborikit\RBNode;
use Arborikit\RBTree;

$tests = 0;
$failures = 0;

function check(bool $condition, string $message): void
{
    global $tests, $failures;
    ++$tests;
    if ($condition) {
        return;
    }
    ++$failures;
    fwrite(STDERR, "ECHEC : {$message}\n");
}

function dump(mixed $value): string
{
    if (is_object($value)) {
        return get_debug_type($value) . '#' . spl_object_id($value);
    }
    if (is_array($value)) {
        return '[' . implode(', ', array_map('dump', $value)) . ']';
    }

    return var_export($value, true);
}

function same(mixed $expected, mixed $actual, string $message): void
{
    global $tests, $failures;
    ++$tests;
    if ($expected === $actual) {
        return;
    }
    ++$failures;
    fwrite(
        STDERR,
        "ECHEC : {$message}\n  attendu : " . dump($expected)
        . "\n  obtenu  : " . dump($actual) . "\n"
    );
}

function throws(string $exception, callable $fn, string $message, string $needle = ''): void
{
    global $tests, $failures;
    ++$tests;
    try {
        $fn();
    } catch (\Throwable $e) {
        if (!$e instanceof $exception) {
            ++$failures;
            fwrite(STDERR, "ECHEC : {$message} — " . $e::class . " au lieu de {$exception}\n");

            return;
        }
        if ($needle !== '' && !str_contains($e->getMessage(), $needle)) {
            ++$failures;
            fwrite(STDERR, "ECHEC : {$message} — message « {$e->getMessage()} »\n");
        }

        return;
    }
    ++$failures;
    fwrite(STDERR, "ECHEC : {$message} — aucune exception levée\n");
}

// ============================ GeneralTree ============================

$tree = new GeneralTree('CEO');
$tree->add('CEO', 'VP1');
$tree->add('CEO', 'VP2');
$tree->add('VP1', 'GM1');
$tree->add('VP1', 'GM2');

same(5, $tree->size(), 'GeneralTree::size');
same(5, count($tree), 'GeneralTree Countable');
same(2, $tree->height(), 'GeneralTree::height');
same(['CEO', 'VP1', 'GM1', 'GM2', 'VP2'], $tree->preorder(), 'GeneralTree::preorder');
same(['GM1', 'GM2', 'VP1', 'VP2', 'CEO'], $tree->postorder(), 'GeneralTree::postorder');
same(['CEO', 'VP1', 'VP2', 'GM1', 'GM2'], $tree->levelorder(), 'GeneralTree::levelorder');
same(['GM1', 'GM2', 'VP2'], $tree->leaves(), 'GeneralTree::leaves');
same($tree->root, $tree->getRoot(), 'GeneralTree::getRoot');

$paths = new GeneralTree(1);
$two = $paths->root->addChild(2);
$three = $two->addChild(3);
same(2, $three->depth(), 'GeneralNode::depth');
same([1, 2, 3], $three->pathFromRoot(), 'GeneralNode::pathFromRoot');
same(3, $paths->size(), 'GeneralNode::subtreeSize');
same($three, $paths->find(3), 'GeneralTree::find renvoie le nœud');
same(null, $paths->find(99), 'GeneralTree::find absent');
check($three->isLeaf(), 'GeneralNode::isLeaf');
check(!$paths->root->isLeaf(), 'racine non feuille');
check($paths->root->isRoot(), 'GeneralNode::isRoot');
check(!$three->isRoot(), 'nœud interne non racine');
same(1, $paths->root->childCount(), 'GeneralNode::childCount');

$moved = new GeneralTree('r');
$a = $moved->root->addChild('a');
$b = $moved->root->addChild('b');
$c = $a->addChild('c');
same($c, $b->addNode($c), 'GeneralNode::addNode renvoie le nœud');
same(['r', 'a', 'b', 'c'], $moved->preorder(), 'addNode détache puis rattache');
same(0, $a->childCount(), 'addNode retire l’ancien lien');
same($b, $c->parent, 'addNode met à jour le parent');
check(!$a->removeChild(new GeneralNode('fantôme')), 'removeChild inconnu');

$pruned = new GeneralTree('r');
$pa = $pruned->root->addChild('a');
$pa->addChild('a1');
$pruned->root->addChild('b');
check($pruned->prune('a'), 'prune supprime le sous-arbre');
same(['r', 'b'], $pruned->preorder(), 'prune laisse la racine intacte');
check(!$pruned->prune('r'), 'la racine ne se supprime pas');
check(!$pruned->prune('inconnu'), 'prune inconnu');

throws(
    \InvalidArgumentException::class,
    static fn () => (new GeneralTree('r'))->add('absent', 'x'),
    'add sur parent inconnu',
    'introuvable'
);

$solo = new GeneralTree('solo');
same(1, $solo->size(), 'arbre à un nœud : taille');
same(0, $solo->height(), 'arbre à un nœud : hauteur');
same(['solo'], $solo->leaves(), 'arbre à un nœud : feuilles');
same(['solo'], $solo->postorder(), 'arbre à un nœud : postordre');

$rendered = (string) $tree;
check(str_contains($rendered, '└── CEO'), 'affichage : racine');
check(str_contains($rendered, '│   '), 'affichage : branches');
check(str_contains((string) new GeneralTree(true), 'true'), 'affichage : booléen');
check(str_contains((string) new GeneralTree(['a' => 1, 'b' => 2]), 'a: 1'), 'affichage : tableau');

// ================================ BST ================================

$bst = new BST([50, 30, 70, 20, 40, 60, 80]);
same([20, 30, 40, 50, 60, 70, 80], $bst->inorder(), 'BST::inorder');
same(7, $bst->size(), 'BST::size');
same(7, count($bst), 'BST Countable');
same(2, $bst->height(), 'BST::height');
same(20, $bst->min(), 'BST::min');
same(80, $bst->max(), 'BST::max');
check($bst->contains(40), 'BST::contains présent');
check(!$bst->contains(99), 'BST::contains absent');
check($bst->find(40) instanceof BSTNode, 'BST::find renvoie un BSTNode');
same(40, $bst->find(40)?->getKey(), 'BSTNode::getKey');
same([20, 30, 40, 50, 60, 70, 80], iterator_to_array($bst, false), 'BST IteratorAggregate');

$dupes = new BST();
check($dupes->insert(5), 'insert nouveau');
check(!$dupes->insert(5), 'insert doublon');
same(1, $dupes->size(), 'doublon ignoré');

$deletions = new BST([50, 30, 70, 20, 40, 60, 80]);
check($deletions->delete(20), 'delete feuille');
same([30, 40, 50, 60, 70, 80], $deletions->inorder(), 'après delete feuille');
check($deletions->delete(30), 'delete un enfant');
same([40, 50, 60, 70, 80], $deletions->inorder(), 'après delete un enfant');
check($deletions->delete(50), 'delete deux enfants');
same([40, 60, 70, 80], $deletions->inorder(), 'après delete deux enfants');
same(4, $deletions->size(), 'taille après suppressions');
check(!$deletions->delete(999), 'delete absent');
check($deletions->erase(40), 'erase alias');
same([60, 70, 80], $deletions->inorder(), 'après erase');

$order = new BST([50, 30, 70, 20, 40]);
same([50, 30, 20, 40, 70], $order->preorder(), 'BST::preorder');
same([20, 40, 30, 70, 50], $order->postorder(), 'BST::postorder');
same([50, 30, 70, 20, 40], $order->levelorder(), 'BST::levelorder');

$succ = new BST([20, 30, 40, 50, 60, 70]);
same(60, $succ->successor(50), 'BST::successor');
same(40, $succ->predecessor(50), 'BST::predecessor');
same(null, $succ->successor(70), 'successor du maximum');
same(null, $succ->predecessor(20), 'predecessor du minimum');
same(null, $succ->successor(999), 'successor d’une clé absente');

$degenerate = new BST(range(0, 9));
same(9, $degenerate->height(), 'hauteur d’un ABR dégénéré');
check($degenerate->isDegenerate(), 'BST::isDegenerate');
same(range(0, 9), $degenerate->inorder(), 'dégénéré reste trié');
check(!$bst->isDegenerate(), 'arbre équilibré non dégénéré');

$emptyBst = new BST();
check($emptyBst->isEmpty(), 'BST vide : isEmpty');
same(-1, $emptyBst->height(), 'BST vide : height');
same([], $emptyBst->inorder(), 'BST vide : inorder');
check(!$emptyBst->delete(1), 'BST vide : delete');
same(null, $emptyBst->find(1), 'BST vide : find');
throws(\UnderflowException::class, static fn () => $emptyBst->min(), 'BST vide : min');
throws(\UnderflowException::class, static fn () => $emptyBst->max(), 'BST vide : max');

$validated = new BST([50, 30, 70]);
$validated->validate();
$validated->getRoot()->left->key = 999;
throws(
    \LogicException::class,
    static fn () => $validated->validate(),
    'validate détecte une corruption',
    'ABR violé'
);

$descending = new BST([1, 5, 3, 9, 7], static fn (int $x, int $y): int => $y <=> $x);
same([9, 7, 5, 3, 1], $descending->inorder(), 'comparateur personnalisé');
same(9, $descending->min(), 'comparateur : min = plus grande valeur');
same(1, $descending->max(), 'comparateur : max = plus petite valeur');

$strings = new BST(['m', 'a', 'z', 'c']);
same(['a', 'c', 'm', 'z'], $strings->inorder(), 'clés chaînes');

throws(\InvalidArgumentException::class, static fn () => (new BST())->insert(null), 'insert null');
same(null, (new BST([1]))->find(null), 'find null');
check(!(new BST([1]))->delete(null), 'delete null');

$cleared = new BST([1, 2, 3]);
$cleared->clear();
check($cleared->isEmpty(), 'BST::clear');
same(0, $cleared->size(), 'clear remet la taille à zéro');

same("└── 42\n", (new BST([42]))->toTreeString() . "\n", 'BST::toTreeString');
check(str_contains((string) $bst, '└──'), 'BST::__toString');

// =============================== RBTree ==============================

$rb = new RBTree([50, 30, 70, 20, 40, 60, 80]);
same([20, 30, 40, 50, 60, 70, 80], $rb->inorder(), 'RBTree::inorder');
same(7, $rb->size(), 'RBTree::size');
same(7, count($rb), 'RBTree Countable');
same(50, $rb->getRoot()?->getKey(), 'racine = 50');
same(Color::Black, $rb->getRoot()?->getColor(), 'racine noire');
check($rb->getRoot()?->isBlack(), 'RBNode::isBlack');
check((new RBTree([50, 30, 70]))->getRoot()?->getLeft()?->isRed(), 'enfant gauche rouge');

$valid = new RBTree();
foreach ([10, 20, 30, 15, 25, 5, 1, 100, 55, 60] as $value) {
    $valid->insert($value);
    $valid->validate();
}
same(10, $valid->size(), 'invariants après 10 insertions');

$deleted = new RBTree([50, 30, 70, 20, 40, 60, 80, 10, 25, 35, 45]);
$deleted->validate();
foreach ([10, 70, 50] as $value) {
    check($deleted->delete($value), "delete {$value}");
    $deleted->validate();
}
same([20, 25, 30, 35, 40, 45, 60, 80], $deleted->inorder(), 'inorder après suppressions');

$sorted = new RBTree(range(1, 20));
$sorted->validate();
check($sorted->height() <= 8, 'insertions triées : hauteur <= 8, obtenu ' . $sorted->height());
check($sorted->blackHeight() >= 2, 'insertions triées : hauteur noire >= 2');
same(range(1, 20), $sorted->inorder(), 'insertions triées : ordre');

$rbDupes = new RBTree([5, 5, 5]);
same(1, $rbDupes->size(), 'RBTree : doublons');
check($rbDupes->contains(5), 'RBTree : contains');
check(!$rbDupes->contains(6), 'RBTree : contains absent');
check(!$rbDupes->insert(5), 'RBTree : insert doublon');

$rbMinMax = new RBTree([50, 30, 70, 20, 60]);
same(20, $rbMinMax->min(), 'RBTree::min');
same(70, $rbMinMax->max(), 'RBTree::max');
same(60, $rbMinMax->successor(50), 'RBTree::successor');
same(30, $rbMinMax->predecessor(50), 'RBTree::predecessor');
same(null, $rbMinMax->successor(70), 'RBTree::successor du maximum');
same(null, $rbMinMax->predecessor(20), 'RBTree::predecessor du minimum');

$small = new RBTree([50, 30, 70]);
same([50, 30, 70], $small->preorder(), 'RBTree::preorder');
same([30, 70, 50], $small->postorder(), 'RBTree::postorder');
same([50, 30, 70], $small->levelorder(), 'RBTree::levelorder');
$counts = $small->colorCounts();
same(3, $counts['red'] + $counts['black'], 'colorCounts : total');
same($counts['red'], $small->countColor(Color::Red), 'countColor rouge');
same($counts['black'], $small->countColor(Color::Black), 'countColor noir');
$nodes = $small->nodes();
same(3, count($nodes), 'nodes : nombre');
check($nodes[0] instanceof RBNode, 'nodes : instances RBNode');
check(!$nodes[0]->isNil(), 'nodes exclut la sentinelle');
check(str_contains($small->toTreeString(), '(N)'), 'affichage : couleur N');
check(str_contains($small->toTreeString(), '(R)'), 'affichage : couleur R');
check(str_contains((string) $small, '└── 50(N)'), 'RBTree::__toString');

check($small->getRoot()?->getRight() !== null, 'RBNode::getRight');
check($small->find(30)?->getLeft() === null, 'RBNode::getLeft d’une feuille');
check($small->find(30)?->getRight() === null, 'RBNode::getRight d’une feuille');
check(!$small->find(30)?->isNil(), 'nœud réel non NIL');
same(50, $small->find(30)?->getParent()?->getKey(), 'RBNode::getParent');

$rbEmpty = new RBTree();
check($rbEmpty->isEmpty(), 'RBTree vide : isEmpty');
same(null, $rbEmpty->getRoot(), 'RBTree vide : getRoot');
same(-1, $rbEmpty->height(), 'RBTree vide : height');
same(1, $rbEmpty->blackHeight(), 'RBTree vide : hauteur noire = 1');
same([], $rbEmpty->inorder(), 'RBTree vide : inorder');
same([], $rbEmpty->nodes(), 'RBTree vide : nodes');
same(0, $rbEmpty->size(), 'RBTree vide : size');
check(!$rbEmpty->delete(1), 'RBTree vide : delete');
$rbEmpty->validate();
throws(\UnderflowException::class, static fn () => $rbEmpty->min(), 'RBTree vide : min');

$corrupted = new RBTree([50, 30, 70]);
$corrupted->getRoot()->color = Color::Red;
throws(
    \LogicException::class,
    static fn () => $corrupted->validate(),
    'validate détecte une racine rouge',
    'racine rouge'
);

$rbCleared = new RBTree([3, 1, 2]);
$rbCleared->clear();
check($rbCleared->isEmpty(), 'RBTree::clear');
$rbCleared->validate();

$rbStrings = new RBTree(['m', 'a', 'z', 'c']);
same(['a', 'c', 'm', 'z'], $rbStrings->inorder(), 'RBTree : clés chaînes');
$rbStrings->validate();

$rbDescending = new RBTree([1, 5, 3, 9, 7], static fn (int $x, int $y): int => $y <=> $x);
same([9, 7, 5, 3, 1], $rbDescending->inorder(), 'RBTree : comparateur personnalisé');
$rbDescending->validate();
check($rbDescending->erase(5), 'RBTree::erase alias');
same([9, 7, 3, 1], $rbDescending->inorder(), 'RBTree : ordre après erase');

// --------------------- stress : ARN vs tableau trié ---------------------
mt_srand(7);
$stress = new RBTree();
$reference = [];
for ($i = 0; $i < 3000; ++$i) {
    $key = mt_rand(0, 499);
    if (mt_rand(0, 9) < 6) {
        $stress->insert($key);
        $reference[$key] = true;
    } else {
        $stress->delete($key);
        unset($reference[$key]);
    }
    if ($i % 200 === 0) {
        $stress->validate();
    }
}
$stress->validate();
$expectedKeys = array_keys($reference);
sort($expectedKeys);
same($expectedKeys, $stress->inorder(), 'stress : ordre identique au tableau trié');
same(count($reference), $stress->size(), 'stress : taille identique');

// --------------------------------- bilan ---------------------------------
if ($failures > 0) {
    fwrite(STDERR, "\n{$failures} échec(s) sur {$tests} assertions.\n");
    exit(1);
}

echo "OK — {$tests} assertions, 0 échec.\n";
