<?php
session_start();

if (!isset($_SESSION['utilisateur_id'])) {
    header('Location: /login.php');
    exit;
}

if ($_SESSION['role'] !== 'admin') {
    http_response_code(403);
    exit('Accès refusé.');
}

require_once __DIR__ . '/../config/db.php';
$erreur = '';

// TODO : Ajouter la protection CSRF au formulaire de suppression.
// Supprimer une compétence uniquement si aucun atelier ne l'utilise.
if (isset($_POST['supprimer'])) {
    $id = filter_input(INPUT_POST, 'supprimer', FILTER_VALIDATE_INT);

    try {
        $stmt = $pdo->prepare("DELETE FROM competences WHERE id = ?");
        $stmt->execute([$id]);

        if ($stmt->rowCount() === 1) {
            $_SESSION['succes'] = 'Compétence supprimée.';
            header('Location: competences.php');
            exit;
        }
        $erreur = 'Compétence introuvable.';
    } catch (PDOException $exception) {
        // La clé étrangère empêche de supprimer une compétence utilisée.
        $erreur = 'Suppression impossible.';
        if (($exception->errorInfo[1] ?? 0) === 1451) {
            $erreur = 'Cette compétence est utilisée par un atelier. Retirez-la de ses ateliers avant de la supprimer.';
        }
    }
}

$competences = $pdo->query("SELECT * FROM competences ORDER BY nom")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Compétences | SkillSwap</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>

<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <?php include __DIR__ . '/../includes/header-admin.php'; ?>
    <main class="mx-auto min-h-[70vh] max-w-6xl px-4 py-9 sm:px-6 sm:py-12 lg:px-8">
        <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Gestion des compétences</h1>
                <p class="mt-2 text-slate-600">Ajoutez, modifiez ou supprimez les compétences du catalogue.</p>
            </div>
            <a href="competence-create.php"
                class="rounded-xl bg-emerald-700 px-5 py-3 font-semibold text-white hover:bg-emerald-800">+ Ajouter une compétence</a>
        </div>
        <?php if ($erreur !== ''): ?>
            <p role="alert" class="mb-4 text-red-700"><?= htmlspecialchars($erreur) ?></p>
        <?php endif; ?>
        <?php if (isset($_SESSION['succes'])): ?>
            <p role="status" class="mb-4 text-emerald-700"><?= htmlspecialchars($_SESSION['succes']) ?></p>
            <?php unset($_SESSION['succes']); ?>
        <?php endif; ?>
        <section class="min-w-0">
            <h2 class="mb-4 text-xl font-bold">Liste des compétences</h2>
            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-x-auto">
                <table class="w-full min-w-[440px] text-left text-sm">
                    <thead class="bg-slate-50 text-slate-600">
                        <tr>
                            <th scope="col" class="px-5 py-3.5 font-semibold">Nom</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold">Domaine</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($competences)): ?>
                            <tr>
                                <td colspan="3" class="p-5">Aucune compétence enregistrée.</td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach ($competences as $competence): ?>
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-4 align-middle">
                                    <span class="font-semibold"><?= htmlspecialchars($competence['nom']) ?></span>
                                </td>
                                <td class="px-5 py-4 align-middle"><?= htmlspecialchars($competence['domaine']) ?></td>
                                <td class="px-5 py-4 align-middle">
                                    <div class="flex flex-wrap gap-2">
                                        <a href="competence-edit.php?id=<?= $competence['id'] ?>"
                                            class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-emerald-700">Modifier</a>
                                        <form method="post" onsubmit="return confirm('Supprimer cette compétence ?')">
                                            <button type="submit" name="supprimer" value="<?= $competence['id'] ?>"
                                                class="inline-flex items-center justify-center rounded-xl border border-rose-200 bg-white px-3.5 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50">Supprimer</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
    <?php include __DIR__ . '/../includes/footer.html'; ?>
</body>

</html>
