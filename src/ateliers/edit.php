<?php
session_start();

if (!isset($_SESSION['utilisateur_id'])) {
    header('Location: /login.php');
    exit;
}

if ($_SESSION['role'] !== 'membre') {
    http_response_code(403);
    exit('Accès refusé.');
}

require_once __DIR__ . '/../config/db.php';
date_default_timezone_set('Africa/Casablanca');

// 1. Chercher l'atelier du membre connecté.
$atelierId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$animateurId = $_SESSION['utilisateur_id'];

$stmt = $pdo->prepare("SELECT * FROM ateliers WHERE id = ? AND animateur_id = ?");
$stmt->execute([$atelierId, $animateurId]);
$atelier = $stmt->fetch();

if (!$atelier) {
    http_response_code(404);
    exit('Atelier introuvable.');
}

// Préremplir le formulaire avec les données enregistrées.
$erreur = '';
$titre = $atelier['titre'];
$description = $atelier['description'];
$dateInitiale = date('Y-m-d\TH:i', strtotime($atelier['date_atelier']));
$date_atelier = $dateInitiale;
$lieu = $atelier['lieu'];
$places = $atelier['nombre_places'];
$prix = $atelier['prix'];
$niveau = $atelier['niveau'];

// Cocher les compétences déjà associées à cet atelier.
$competences = $pdo->query("SELECT id, nom FROM competences ORDER BY nom")->fetchAll();
$stmt = $pdo->prepare("SELECT competence_id FROM atelier_competence WHERE atelier_id = ?");
$stmt->execute([$atelierId]);
$choix = $stmt->fetchAll(PDO::FETCH_COLUMN);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 2. Lire le formulaire. Seules les compétences sont un tableau.
    foreach ($_POST as $champ => $valeur) {
        if ($champ !== 'competences' && (!is_string($valeur) || str_contains($valeur, "\0"))) {
            exit('Formulaire invalide.');
        }
    }

    $titre = trim($_POST['titre'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $date_atelier = $_POST['date_atelier'] ?? '';
    $lieu = trim($_POST['lieu'] ?? '');
    $places = $_POST['places'] ?? '';
    $prix = $_POST['prix'] ?? '';
    $niveau = $_POST['niveau'] ?? '';
    $choix = $_POST['competences'] ?? [];

    // 3. Vérifier les compétences sélectionnées.
    if (!is_array($choix)) {
        exit('Sélection invalide.');
    }

    $ids = array_column($competences, 'id');
    foreach ($choix as $id) {
        if (!filter_var($id, FILTER_VALIDATE_INT) || !in_array($id, $ids)) {
            exit('Compétence invalide.');
        }
    }
    $choix = array_unique($choix);

    // 4. Vérifier les informations de l'atelier.
    $date = strtotime($date_atelier);

    if ($titre === '' || $description === '' || $lieu === '') {
        $erreur = 'Renseignez le titre, la description et le lieu.';
    } elseif (iconv_strlen($titre, 'UTF-8') > 150 || iconv_strlen($lieu, 'UTF-8') > 150) {
        $erreur = 'Le titre et le lieu sont limités à 150 caractères chacun.';
    } elseif (strlen($description) > 65535) {
        $erreur = 'La description est trop longue.';
    } elseif ($date === false || ($date_atelier !== $dateInitiale && $date <= time())) {
        $erreur = 'Choisissez une date et une heure futures.';
    } elseif (!filter_var($places, FILTER_VALIDATE_INT) || $places < 1) {
        $erreur = 'Le nombre de places doit être un entier positif.';
    } elseif (!is_numeric($prix) || $prix < 0) {
        $erreur = 'Le prix doit être un nombre positif ou nul.';
    } elseif (!in_array($niveau, ['debutant', 'intermediaire', 'avance'], true)) {
        $erreur = 'Choisissez un niveau.';
    } elseif (empty($choix)) {
        $erreur = 'Sélectionnez au moins une compétence.';
    }

    if ($erreur === '') {
        // Conserver les secondes si la date n'a pas changé.
        $dateSql = $atelier['date_atelier'];
        if ($date_atelier !== $dateInitiale) {
            $dateSql = date('Y-m-d H:i:s', $date);
        }

        try {
            // 5. Enregistrer l'atelier et ses compétences ensemble.
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("UPDATE ateliers
                SET titre = ?, description = ?, date_atelier = ?, lieu = ?,
                    nombre_places = ?, prix = ?, niveau = ?
                WHERE id = ? AND animateur_id = ?");
            $stmt->execute([
                $titre,
                $description,
                $dateSql,
                $lieu,
                $places,
                $prix,
                $niveau,
                $atelierId,
                $animateurId
            ]);

            // Remplacer les anciens liens par les compétences cochées.
            $stmt = $pdo->prepare("DELETE FROM atelier_competence WHERE atelier_id = ?");
            $stmt->execute([$atelierId]);

            $lien = $pdo->prepare("INSERT INTO atelier_competence (atelier_id, competence_id) VALUES (?, ?)");
            foreach ($choix as $competenceId) {
                $lien->execute([$atelierId, $competenceId]);
            }

            $pdo->commit();
            $_SESSION['succes'] = 'Votre atelier a été modifié.';
            header('Location: /dashboard.php', true, 303);
            exit;
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $erreur = "Impossible de modifier l'atelier. Veuillez réessayer.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier un atelier | SkillSwap</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>

<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <?php include __DIR__ . '/../includes/header-member.php'; ?>
    <main class="mx-auto min-h-[70vh] max-w-6xl px-4 py-9 sm:px-6 sm:py-12 lg:px-8">
        <div class="mx-auto max-w-3xl">
            <a href="../dashboard.php"
                class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-emerald-700">←
                Mes ateliers</a>
            <div class="mt-6">
                <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h1 class="text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Modifier un atelier</h1>
                        <p class="mt-2 text-slate-600">Renseignez les informations de votre atelier.</p>
                    </div>
                </div>
            </div>
            <section class="rounded-2xl border border-slate-200 bg-white shadow-sm p-6 sm:p-8">
                <?php if ($erreur !== ''): ?>
                    <p role="alert" class="mb-3 text-red-700"><?= htmlspecialchars($erreur) ?></p>
                <?php endif; ?>
                <form method="post" class="space-y-5">
                    <div>
                        <label for="titre" class="block text-sm font-semibold text-slate-800">Titre</label>
                        <input id="titre" value="<?= htmlspecialchars($titre) ?>" name="titre" type="text"
                            class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-base text-slate-900 placeholder:text-slate-400 focus:border-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-100"
                            required placeholder="Ex. Initiation à la photographie">
                    </div>
                    <div>
                        <label for="description" class="block text-sm font-semibold text-slate-800">Description</label>
                        <textarea id="description" name="description" rows="5" required
                            class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-base text-slate-900 placeholder:text-slate-400 focus:border-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-100"
                            placeholder="Décrivez votre atelier"><?= htmlspecialchars($description) ?></textarea>
                    </div>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="date_atelier" class="block text-sm font-semibold text-slate-800">Date et
                                heure</label>
                            <input id="date_atelier" value="<?= htmlspecialchars($date_atelier) ?>" name="date_atelier" type="datetime-local"
                                class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-base text-slate-900 placeholder:text-slate-400 focus:border-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-100"
                                required>
                        </div>
                        <div>
                            <label for="lieu" class="block text-sm font-semibold text-slate-800">Lieu</label>
                            <input id="lieu" value="<?= htmlspecialchars($lieu) ?>" name="lieu" type="text"
                                class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-base text-slate-900 placeholder:text-slate-400 focus:border-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-100"
                                required placeholder="Ex. Salle polyvalente">
                        </div>
                    </div>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="places" class="block text-sm font-semibold text-slate-800">Nombre de
                                places</label>
                            <input id="places" value="<?= htmlspecialchars($places) ?>" name="places" type="number"
                                class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-base text-slate-900 placeholder:text-slate-400 focus:border-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-100"
                                required min="1" step="1">
                        </div>
                        <div>
                            <label for="prix" class="block text-sm font-semibold text-slate-800">Prix (DH)</label>
                            <input id="prix" value="<?= htmlspecialchars($prix) ?>" name="prix" type="number"
                                class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-base text-slate-900 placeholder:text-slate-400 focus:border-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-100"
                                required min="0" step="0.01">
                        </div>
                    </div>
                    <div>
                        <label for="niveau" class="block text-sm font-semibold text-slate-800">Niveau</label>
                        <select id="niveau" name="niveau"
                            class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-base text-slate-900 placeholder:text-slate-400 focus:border-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-100"
                            required>
                            <option value="">Choisir un niveau</option>
                            <option value="debutant" <?= $niveau === 'debutant' ? 'selected' : '' ?>>Débutant</option>
                            <option value="intermediaire" <?= $niveau === 'intermediaire' ? 'selected' : '' ?>>Intermédiaire</option>
                            <option value="avance" <?= $niveau === 'avance' ? 'selected' : '' ?>>Avancé</option>
                        </select>
                    </div>
                    <fieldset>
                        <legend class="text-sm font-semibold text-slate-800">Compétences</legend>
                        <p class="mt-1 text-xs text-slate-500">Sélectionnez au moins une compétence.</p>
                        <div class="mt-3 grid gap-2.5 sm:grid-cols-2">
                            <?php foreach ($competences as $competence): ?>
                                <label
                                    class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 px-3 py-3 text-sm hover:border-emerald-500">
                                    <input type="checkbox" name="competences[]" value="<?= $competence['id'] ?>"
                                        <?= in_array($competence['id'], $choix) ? 'checked' : '' ?>
                                        class="h-4 w-4 accent-emerald-700"><?= htmlspecialchars($competence['nom']) ?></label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                    <div class="flex flex-wrap items-center justify-end gap-3 border-t border-slate-100 pt-5">
                        <a href="../dashboard.php"
                            class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-emerald-700">Annuler</a>
                        <button type="submit"
                            class="inline-flex items-center justify-center rounded-xl bg-emerald-700 px-5 py-3 text-sm font-semibold text-white hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700">Enregistrer les modifications</button>
                    </div>
                </form>
            </section>
        </div>
    </main>
    <?php include __DIR__ . '/../includes/footer.html'; ?>
</body>

</html>
