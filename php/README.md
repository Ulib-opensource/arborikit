# arborikit (PHP)

> Arbres généralistes, ABR non équilibrés et ARN — **zéro dépendance**. PHP 8.1+.

```php
use Arborikit\BST;
use Arborikit\GeneralTree;
use Arborikit\RBTree;

// Arbre généraliste (n-aire)
$tree = new GeneralTree('CEO');
$tree->add('CEO', 'VP1');
$tree->add('CEO', 'VP2');
$tree->add('VP1', 'GM1');

echo $tree;                     // affichage arborescent
print_r($tree->preorder());     // ['CEO', 'VP1', 'GM1', 'VP2']
print_r($tree->levelorder());   // ['CEO', 'VP1', 'VP2', 'GM1']
echo count($tree);              // 4

// ABR non équilibré
$bst = new BST([50, 30, 70, 20, 40]);
$bst->insert(60);
print_r($bst->inorder());       // [20, 30, 40, 50, 60, 70]
echo $bst->height();            // 2
var_dump($bst->isDegenerate()); // false

// ARN (rouge-noir), observable et vérifiable
$rb = new RBTree([50, 30, 70, 20, 40, 60, 80]);
$rb->validate();                // vérifie les 5 invariants
echo $rb;                       // 50(N), 30(R), ...
print_r($rb->inorder());
echo $rb->blackHeight();
```

## Installation

```bash
composer require jojo8356/arborikit
```

En attendant la publication Packagist, on peut déclarer le dépôt :

```json
{
  "repositories": [
    { "type": "vcs", "url": "https://github.com/jojo8356/arborikit" }
  ],
  "require": { "jojo8356/arborikit": "^0.1" }
}
```

## API

| Structure | Méthodes |
|---|---|
| `GeneralTree` | `add`, `prune`, `find`, `preorder`, `postorder`, `levelorder`, `leaves`, `size`, `height`, `count($tree)` |
| `BST` | `insert`, `delete`/`erase`, `find`, `contains`, `min`, `max`, `successor`, `predecessor`, `inorder`, `preorder`, `postorder`, `levelorder`, `height`, `isDegenerate`, `validate`, `clear` |
| `RBTree` | idem `BST` + `getRoot`, `nodes`, `blackHeight`, `countColor`, `colorCounts`, couleurs `Color::Red`/`Color::Black` |

Points communs avec les autres ports :

- mêmes noms de méthodes (`insert`, `delete`/`erase`, `find`, `successor`,
  `predecessor`, `inorder`, `levelorder`, `height`, `validate`) ;
- les nœuds sont exposés (`GeneralNode`, `BSTNode`, `RBNode`) avec leurs
  couleurs, leurs enfants et leur parent ;
- `__toString()` affiche l'arbre, `toTreeString()` est l'alias Java ;
- `Countable` et `IteratorAggregate` : `count($tree)` et `foreach ($tree as $clé)`
  parcourt en ordre croissant ;
- comparateur personnalisable en second argument du constructeur
  (`fn ($a, $b) => $b <=> $a` pour un ordre décroissant) ;
- aucune dépendance d'exécution, aucune extension requise.

## Tests

Aucun framework (comme les suites C et C++) :

```bash
php tests/test_arborikit.php
```

## Licence

MIT.
