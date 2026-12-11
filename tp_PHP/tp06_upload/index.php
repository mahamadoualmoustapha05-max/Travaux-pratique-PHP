<?php
require_once __DIR__ . '/../common.php';

const UPLOAD_DIR = __DIR__ . '/uploads';
const MAX_FILE_SIZE = 5 * 1024 * 1024;
const FILE_TYPES = [
    'jpg' => ['image/jpeg', IMAGETYPE_JPEG],
    'jpeg' => ['image/jpeg', IMAGETYPE_JPEG],
    'png' => ['image/png', IMAGETYPE_PNG],
    'pdf' => ['application/pdf', null],
];

function list_uploads(): array
{
    $names = scandir(UPLOAD_DIR);
    if ($names === false) {
        throw new RuntimeException('Impossible de lire la galerie.');
    }

    $files = [];
    foreach ($names as $name) {
        if (preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png|pdf)$/', $name) !== 1) {
            continue;
        }
        $path = UPLOAD_DIR . DIRECTORY_SEPARATOR . $name;
        if (is_file($path)) {
            $files[] = ['name' => $name, 'size' => filesize($path)];
        }
    }
    usort($files, static fn(array $a, array $b): int => strcmp($b['name'], $a['name']));
    return $files;
}

function validate_file(array $file): string
{
    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($error !== UPLOAD_ERR_OK) {
        $errors = [
            UPLOAD_ERR_INI_SIZE => 'Le fichier dépasse la limite de PHP.',
            UPLOAD_ERR_FORM_SIZE => 'Le fichier dépasse la limite du formulaire.',
            UPLOAD_ERR_PARTIAL => 'Le fichier reçu est incomplet.',
            UPLOAD_ERR_NO_FILE => 'Choisissez un fichier à envoyer.',
            UPLOAD_ERR_NO_TMP_DIR => 'Le dossier temporaire du serveur est absent.',
            UPLOAD_ERR_CANT_WRITE => 'Le serveur n’a pas pu écrire le fichier.',
            UPLOAD_ERR_EXTENSION => 'Une extension PHP a interrompu le transfert.',
        ];
        throw new RuntimeException($errors[$error] ?? 'Le transfert a échoué.');
    }
    if (($file['size'] ?? 0) < 1 || $file['size'] > MAX_FILE_SIZE) {
        throw new RuntimeException('La taille doit être comprise entre 1 octet et 5 Mo.');
    }

    $extension = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
    if (!isset(FILE_TYPES[$extension])) {
        throw new RuntimeException('Formats acceptés : JPG, JPEG, PNG et PDF.');
    }
    if (!class_exists(finfo::class)) {
        throw new RuntimeException('Activez l’extension PHP fileinfo pour vérifier le type du fichier.');
    }

    $temporaryPath = (string) ($file['tmp_name'] ?? '');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);
    if ($mime !== FILE_TYPES[$extension][0]) {
        throw new RuntimeException('Le contenu ne correspond pas à l’extension du fichier.');
    }
    if ($extension !== 'pdf') {
        $image = getimagesize($temporaryPath);
        if ($image === false || $image[2] !== FILE_TYPES[$extension][1]) {
            throw new RuntimeException('Le fichier image est invalide.');
        }
    }

    return $extension;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'upload') {
            $extension = validate_file($_FILES['file'] ?? []);
            $filename = bin2hex(random_bytes(16)) . '.' . $extension;
            $destination = UPLOAD_DIR . DIRECTORY_SEPARATOR . $filename;
            if (!move_uploaded_file((string) $_FILES['file']['tmp_name'], $destination)) {
                throw new RuntimeException('Impossible d’enregistrer le fichier.');
            }
            $_SESSION['tp_flash'] = ['message' => 'Fichier téléversé.'];
            header('Location: /tp06_upload/');
            exit;
        }

        if ($action === 'delete') {
            $filename = (string) ($_POST['filename'] ?? '');
            if (preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png|pdf)$/', $filename) !== 1) {
                http_response_code(400);
                exit('Nom de fichier invalide.');
            }
            $path = UPLOAD_DIR . DIRECTORY_SEPARATOR . $filename;
            if (!is_file($path) || !unlink($path)) {
                throw new RuntimeException('Le fichier est introuvable ou ne peut pas être supprimé.');
            }
            $_SESSION['tp_flash'] = ['message' => 'Fichier supprimé.'];
            header('Location: /tp06_upload/');
            exit;
        }

        http_response_code(400);
        exit('Action invalide.');
    } catch (RuntimeException $exception) {
        $error = $exception->getMessage();
    }
}

$files = list_uploads();
page_header('TP Upload');
?>
<section class="panel">
    <h1>TP Upload — gestion de fichiers</h1>
    <p>Images et documents PDF, contrôlés par extension, type MIME et taille (5 Mo maximum).</p>
    <?php if ($error !== ''): ?><p class="error" role="alert"><?= h($error) ?></p><?php endif; ?>
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="upload">
        <input type="hidden" name="MAX_FILE_SIZE" value="<?= MAX_FILE_SIZE ?>">
        <label for="file">Fichier</label>
        <input id="file" name="file" type="file" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" required>
        <button type="submit">Téléverser</button>
    </form>

    <h2>Galerie (<?= count($files) ?>)</h2>
    <?php if ($files === []): ?>
        <p class="muted">Aucun fichier envoyé.</p>
    <?php else: ?>
        <div class="file-grid">
            <?php foreach ($files as $file): ?>
                <?php $image = in_array(pathinfo($file['name'], PATHINFO_EXTENSION), ['jpg', 'jpeg', 'png'], true); ?>
                <article class="file-card">
                    <?php if ($image): ?>
                        <img class="preview" src="uploads/<?= h($file['name']) ?>" alt="Aperçu de <?= h($file['name']) ?>">
                    <?php else: ?>
                        <span>Document PDF</span>
                    <?php endif; ?>
                    <a href="uploads/<?= h($file['name']) ?>" download><?= h($file['name']) ?></a>
                    <span class="muted"><?= number_format((int) $file['size'] / 1024, 1, ',', ' ') ?> Ko</span>
                    <form method="post" onsubmit="return confirm('Supprimer ce fichier ?');">
                        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="filename" value="<?= h($file['name']) ?>">
                        <button class="secondary" type="submit">Supprimer</button>
                    </form>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php page_footer(); ?>
