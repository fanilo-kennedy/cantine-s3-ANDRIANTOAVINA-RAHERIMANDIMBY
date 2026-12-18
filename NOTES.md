# NOTES du binôme

## Le binôme

| | Nom et prénom | Numéro d'étudiant | Identifiant GitHub ou GitLab |
|---|---|---|---|
| Etudiant A | ANDRIANTOAVINA Fanilo Kennedy| ETU4937 | fanilo-kennedy |
| Étudiant B | RAHERIMANDIMBY Jonathan | ETU4937 | jonathanRahery |

Adresse du dépôt public : https://github.com/fanilo-kennedy/cantine-s3-ANDRIANTOAVINA-RAHERIMANDIMBY

---

## Aide-mémoire

### Flight : lire un formulaire et réafficher la page

```php
Flight::route('POST /reserver', function () {
    $donnees = Flight::request()->data->getData();   // tableau : nom du champ => valeur
    $client = $donnees['client'] ?? '';              // '' si le champ est absent

    // ... contrôles, enregistrement ...

    Flight::render('accueil', [
        // mêmes clés que dans la route GET / : reservations, menus, message, type, saisie, dateJour
    ]);
});

Flight::route('POST /annuler/@id', function (string $id) {
    // $id vient de l'adresse : /annuler/6 donne '6'
});
```

### PDO : requête préparée

```php
$pdo = Database::connexion();

$stmt = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
$stmt->execute([':code' => $menu]);
$prix = $stmt->fetchColumn();        // false si aucune ligne

$stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
$stmt->execute([':id' => $id]);
$ligne = $stmt->fetch();             // tableau, ou false si aucune ligne
```

- `INSERT` et `UPDATE` : même principe, avec `execute([...])`. `$pdo->lastInsertId()` donne le numéro créé.
- `SUM(colonne)` additionne, `COALESCE(SUM(colonne), 0)` donne 0 quand il n'y a aucune ligne.
- Les dates `AAAA-MM-JJ` se comparent comme du texte : `'2026-03-10' <= '2026-03-12'` est vrai, en PHP comme en SQL.

### Dates en PHP

```php
// Écart en jours entre deux dates (négatif si la seconde est avant la première)
$a = new DateTime('2026-03-02');
$b = new DateTime('2026-03-10');
$ecart = (int) $a->diff($b)->format('%r%a');      // 8

// Vérifier qu'une date existe vraiment
$d = DateTime::createFromFormat('!Y-m-d', $texte);
$valide = $d !== false && $d->format('Y-m-d') === $texte;   // 2026-02-30 : faux

// Passer au jour suivant
$jour = new DateTime('2026-03-10');
$jour->modify('+1 day');                           // 2026-03-11
```

### Argent : entiers seulement

```php
$dixPourCent = intdiv($montant * 10, 100);   // division entière : pas de virgule
```

Pour l'arrondi à la centaine supérieure, les résultats à obtenir sont : 4 950 → 5 000, 5 000 → 5 000, 5 001 → 5 100.
Cherchez une méthode avec `intdiv` ou avec `%` (le reste de la division), puis vérifiez-la sur ces trois valeurs.

---

## Nos décisions

(Écrivez ici les choix du binôme : où se trouve chaque règle, pourquoi, les difficultés.)

---

## Réponses aux questions de réflexion

### Niveau 1

1. Les contrôles du navigateur servent surtout à faciliter la saisie pour l'utilisateur. Mais on ne peut pas totalement leur faire confiance, parce qu'ils peuvent être contournés. Il faut donc refaire les vérifications en PHP, côté serveur, pour être sûr que les données reçues sont correctes avant de les enregistrer
2. Dans notre code, c'est la condition WHERE statut = 'confirmee' dans la requête SQL qui s'en occupe. Elle permet de ne compter que les réservations confirmées. Si on oublie cette condition, même les réservations annulées vont prendre de la place dans le calcul. Du coup, Mme Hanta pourrait croire qu'il n'y a plus de places alors qu'en réalité, certaines sont déjà libérée

3. C'est surtout pour éviter d'avoir plusieurs messages d'erreur en même temps et pour savoir quelle erreur traiter en premier. Par exemple, si une personne choisit une date trop proche et demande aussi trop de couverts, le système vérifie d'abord R3. Il affiche donc l'erreur sur le délai avant même de vérifier la disponibilité avec R4

### Niveau 2

1. 
2. 
3. 
