<?php
require_once __DIR__ . '/../common.php';
require_once __DIR__ . '/database.php';

$pdo = db();
$errors = [];
$record = ['id' => '', 'name' => '', 'description' => ''];
$editing = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

    if ($action === 'delete') {
        if ($id === false || $id === null || $id < 1) {
            http_response_code(400);
            exit('Identifiant invalide.');
        }
        $statement = $pdo->prepare('DELETE FROM items WHERE id = :id');
        $statement->execute(['id' => $id]);
        $_SESSION['tp_flash'] = ['message' => 'Enregistrement supprimé.'];
        header('Location: /tp01_crud/');
        exit;
    }

    if ($action !== 'create' && $action !== 'update') {
        http_response_code(400);
        exit('Action invalide.');
    }

    $record = [
        'id' => trim((string) ($_POST['id'] ?? '')),
        'name' => trim((string) ($_POST['name'] ?? '')),
        'description' => trim((string) ($_POST['description'] ?? '')),
    ];
    $editing = $action === 'update';

    if ($record['name'] === '' || text_length($record['name']) > 150) {
        $errors['name'] = 'Le nom est obligatoire (150 caractères maximum).';
    }
    if ($record['description'] === '' || text_length($record['description']) > 5000) {
        $errors['description'] = 'La description est obligatoire (5 000 caractères maximum).';
    }
    if ($editing && ($id === false || $id === null || $id < 1)) {
        $errors['id'] = 'Identifiant invalide.';
    }

    if ($errors === []) {
        if ($editing) {
            $statement = $pdo->prepare('UPDATE items SET name = :name, description = :description WHERE id = :id');
            $statement->execute(['name' => $record['name'], 'description' => $record['description'], 'id' => $id]);
            $_SESSION['tp_flash'] = ['message' => 'Enregistrement modifié.'];
        } else {
            $statement = $pdo->prepare('INSERT INTO items (name, description) VALUES (:name, :description)');
            $statement->execute(['name' => $record['name'], 'description' => $record['description']]);
            $_SESSION['tp_flash'] = ['message' => 'Enregistrement créé.'];
        }
        header('Location: /tp01_crud/');
        exit;
    }
} elseif (isset($_GET['edit'])) {
    $id = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
    if ($id === false || $id === null || $id < 1) {
        http_response_code(400);
        exit('Identifiant invalide.');
    }
    $statement = $pdo->prepare('SELECT id, name, description FROM items WHERE id = :id');
    $statement->execute(['id' => $id]);
    $found = $statement->fetch();
    if ($found === false) {
        http_response_code(404);
        exit('Enregistrement introuvable.');
    }
    $record = $found;
    $editing = true;
}

$search = trim((string) ($_GET['q'] ?? ''));
$sortOptions = ['recent' => 'id DESC', 'name' => 'name ASC, id ASC'];
$sort = (string) ($_GET['sort'] ?? 'recent');
if (!isset($sortOptions[$sort])) {
    $sort = 'recent';
}
$statement = $pdo->prepare(
    'SELECT id, name, description, created_at FROM items
     WHERE name LIKE :name_search OR description LIKE :description_search
     ORDER BY ' . $sortOptions[$sort]
);
$statement->execute([
    'name_search' => '%' . $search . '%',
    'description_search' => '%' . $search . '%',
]);
$items = $statement->fetchAll();

page_header('TP CRUD — MySQL');
?>
<section class="panel">
    <h1>TP CRUD — MySQL</h1>
    <p>Create, Read, Update et Delete avec PDO et des requêtes préparées.</p>
    <?php if ($errors !== []): ?>
        <div class="error" role="alert">
            <ul><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <h2><?= $editing ? 'Modifier un enregistrement' : 'Créer un enregistrement' ?></h2>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="<?= $editing ? 'update' : 'create' ?>">
        <?php if ($editing): ?><input type="hidden" name="id" value="<?= h((string) $record['id']) ?>"><?php endif; ?>
        <label for="name">Nom</label>
        <input id="name" name="name" maxlength="150" value="<?= h((string) $record['name']) ?>" required>
        <?php if (isset($errors['name'])): ?><p class="error"><?= h($errors['name']) ?></p><?php endif; ?>
        <label for="description">Description</label>
        <textarea id="description" name="description" maxlength="5000" required><?= h((string) $record['description']) ?></textarea>
        <?php if (isset($errors['description'])): ?><p class="error"><?= h($errors['description']) ?></p><?php endif; ?>
        <div class="actions">
            <button type="submit"><?= $editing ? 'Enregistrer la modification' : 'Créer' ?></button>
            <?php if ($editing): ?><a class="button secondary" href="/tp01_crud/">Annuler</a><?php endif; ?>
        </div>
    </form>

    <h2>Enregistrements</h2>
    <form method="get">
        <label for="q">Recherche</label>
        <input id="q" name="q" type="search" value="<?= h($search) ?>" placeholder="Nom ou description">
        <label for="sort">Trier par</label>
        <select id="sort" name="sort">
            <option value="recent" <?= $sort === 'recent' ? 'selected' : '' ?>>Plus récents</option>
            <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Nom</option>
        </select>
        <button type="submit">Rechercher</button>
    </form>

    <div class="table-wrap">
        <table>
            <thead><tr><th>Nom</th><th>Description</th><th>Date</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if ($items === []): ?>
                <tr><td colspan="4">Aucun enregistrement.</td></tr>
            <?php else: ?>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= h($item['name']) ?></td>
                        <td><?= nl2br(h($item['description'])) ?></td>
                        <td><?= h($item['created_at']) ?></td>
                        <td class="actions">
                            <a href="?edit=<?= (int) $item['id'] ?>">Modifier</a>
                            <form method="post" onsubmit="return confirm('Confirmer la suppression ?');">
                                <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                <button class="secondary" type="submit">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php page_footer(); ?>
