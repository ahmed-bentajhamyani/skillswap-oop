<?php
session_start();
require_once __DIR__ . '/config/db.php';

// 1. Lire l'identifiant dans l'URL (atelier.php?id=3).
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$atelier = false;

if ($id > 0) {
    // 2. Récupérer un seul atelier avec le nom de son animateur.
    $stmt = $pdo->prepare("SELECT a.*, u.nom AS animateur
                           FROM ateliers a
                           JOIN utilisateurs u ON u.id = a.animateur_id
                           WHERE a.id = ?");
    $stmt->execute([$id]);
    $atelier = $stmt->fetch();
}

if (!$atelier) {
    http_response_code(404);
} else {
    // 3. Récupérer toutes les compétences de cet atelier.
    $stmt = $pdo->prepare("SELECT c.nom, c.domaine
                           FROM competences c
                           JOIN atelier_competence ac ON ac.competence_id = c.id
                           WHERE ac.atelier_id = ?
                           ORDER BY c.nom");
    $stmt->execute([$id]);
    $competences = $stmt->fetchAll();

    $domaines = array_unique(array_column($competences, 'domaine'));
    $date = strtotime($atelier['date_atelier']);
    $niveaux = ['debutant' => 'Débutant', 'intermediaire' => 'Intermédiaire', 'avance' => 'Avancé'];
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détail d’un atelier | SkillSwap</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>

<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <?php
    if (!isset($_SESSION['utilisateur_id'])) {
        include __DIR__ . '/includes/header.html';
    } elseif ($_SESSION['role'] === 'admin') {
        include __DIR__ . '/includes/header-admin.php';
    } else {
        include __DIR__ . '/includes/header-member.php';
    }
    ?>
    <main class="mx-auto min-h-[70vh] max-w-6xl px-4 py-9 sm:px-6 sm:py-12 lg:px-8">
        <div class="mb-5">
            <a href="index.php"
                class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-emerald-700">←
                Retour au catalogue</a>
        </div>
        <?php if (!$atelier): ?>
            <h1 class="text-2xl font-bold">Atelier introuvable</h1>
            <p class="mt-2 text-slate-600">Vérifiez le lien ou choisissez un autre atelier dans le catalogue.</p>
        <?php else: ?>
            <div class="grid gap-6 lg:grid-cols-[1.7fr_1fr]">
                <article class="rounded-2xl border border-slate-200 bg-white shadow-sm p-6 sm:p-8">
                    <span
                        class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-800"><?= htmlspecialchars(implode(', ', $domaines)) ?></span>
                    <span class="ml-2 text-sm text-slate-500"><?= $niveaux[$atelier['niveau']] ?></span>
                    <h1 class="mt-4 text-3xl font-bold tracking-tight sm:text-4xl"><?= htmlspecialchars($atelier['titre']) ?></h1>
                    <p class="mt-2 text-slate-600">Animé par <?= htmlspecialchars($atelier['animateur']) ?></p>
                    <h2 class="mt-8 text-lg font-semibold">À propos de cet atelier</h2>
                    <p class="mt-3 leading-relaxed text-slate-700"><?= nl2br(htmlspecialchars($atelier['description'])) ?></p>
                    <h2 class="mt-8 text-lg font-semibold">Compétences mobilisées</h2>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <?php foreach ($competences as $competence): ?>
                            <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-800">
                                <?= htmlspecialchars($competence['nom']) ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                </article>
                <aside class="rounded-2xl border border-slate-200 bg-white shadow-sm self-start p-6">
                    <h2 class="text-xl font-bold">Informations pratiques</h2>
                    <dl class="mt-5 divide-y divide-slate-100">
                        <div class="flex justify-between gap-5 py-3">
                            <dt class="text-slate-600">Date</dt>
                            <dd class="text-right font-semibold"><?= date('d/m/Y', $date) ?></dd>
                        </div>
                        <div class="flex justify-between gap-5 py-3">
                            <dt class="text-slate-600">Heure</dt>
                            <dd class="text-right font-semibold"><?= date('H:i', $date) ?></dd>
                        </div>
                        <div class="flex justify-between gap-5 py-3">
                            <dt class="text-slate-600">Lieu</dt>
                            <dd class="text-right font-semibold"><?= htmlspecialchars($atelier['lieu']) ?></dd>
                        </div>
                        <div class="flex justify-between gap-5 py-3">
                            <dt class="text-slate-600">Capacité</dt>
                            <dd class="text-right font-semibold"><?= $atelier['nombre_places'] ?> <?= $atelier['nombre_places'] == 1 ? 'place' : 'places' ?></dd>
                        </div>
                        <div class="flex justify-between gap-5 py-3">
                            <dt class="text-slate-600">Prix</dt>
                            <dd class="text-right font-semibold"><?= $atelier['prix'] == 0 ? 'Gratuit' : $atelier['prix'] . ' DH' ?></dd>
                        </div>
                    </dl>
                </aside>
            </div>
        <?php endif; ?>
    </main>
    <?php include __DIR__ . '/includes/footer.html'; ?>
</body>

</html>
