<?php
require_once __DIR__ . '/common.php';

page_header('TP PHP');
?>
<section class="panel">
    <h1>Travaux pratiques PHP</h1>
    <p>Choisissez l’un des deux ateliers à réaliser.</p>
    <div class="cards">
        <a class="card" href="/tp01_crud/">
            <strong>TP CRUD — MySQL</strong>
            <span>Create, Read, Update et Delete avec PDO.</span>
        </a>
        <a class="card" href="/tp06_upload/">
            <strong>TP Upload — fichiers</strong>
            <span>Envoyer, prévisualiser et supprimer des images ou des PDF.</span>
        </a>
    </div>
</section>
<?php page_footer(); ?>
