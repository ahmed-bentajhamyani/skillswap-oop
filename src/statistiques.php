<?php
session_start();
require_once __DIR__ . '/config/db.php';

// Question 4 : le LEFT JOIN conserve les compétences sans atelier.
$sql = "SELECT c.nom, c.domaine, COUNT(ac.atelier_id) AS nombre
        FROM competences c
        LEFT JOIN atelier_competence ac ON ac.competence_id = c.id
        GROUP BY c.id, c.nom, c.domaine
        ORDER BY nombre DESC, c.nom";
$competences = $pdo->query($sql)->fetchAll();

// Question 5 : DISTINCT garde une seule ligne par domaine et par atelier.
// Deux ateliers au même prix restent distincts grâce à leur identifiant.
$sql = "SELECT domaine, COUNT(atelier_id) AS nombre, AVG(prix) AS prix_moyen
        FROM (
            SELECT DISTINCT c.domaine, a.id AS atelier_id, a.prix
            FROM competences c
            LEFT JOIN atelier_competence ac ON ac.competence_id = c.id
            LEFT JOIN ateliers a ON a.id = ac.atelier_id
        ) AS ateliers_par_domaine
        GROUP BY domaine
        ORDER BY domaine";
$domaines = $pdo->query($sql)->fetchAll();

// Question 6 : HAVING filtre les compétences après le comptage.
$sql = "SELECT c.nom, COUNT(ac.atelier_id) AS nombre
        FROM competences c
        JOIN atelier_competence ac ON ac.competence_id = c.id
        GROUP BY c.id, c.nom
        HAVING COUNT(ac.atelier_id) >= 3
        ORDER BY nombre DESC, c.nom";
$competencesFrequentes = $pdo->query($sql)->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Statistiques | SkillSwap</title>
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
        <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Statistiques</h1>
                <p class="mt-2 text-slate-600">Découvrez les compétences et les ateliers proposés par la communauté.</p>
            </div>
        </div>
        <div class="grid gap-6 lg:grid-cols-2">
            <section class="min-w-0">
                <h2 class="mb-4 text-xl font-bold">Ateliers par compétence</h2>
                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-x-auto">
                    <table class="w-full min-w-[390px] text-left text-sm">
                        <thead class="bg-slate-50 text-slate-600">
                            <tr>
                                <th scope="col" class="px-5 py-3.5 font-semibold">Compétence</th>
                                <th scope="col" class="px-5 py-3.5 font-semibold">Domaine</th>
                                <th scope="col" class="px-5 py-3.5 font-semibold">Nombre d’ateliers</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php if (empty($competences)): ?>
                                <tr>
                                    <td colspan="3" class="px-5 py-4">Aucune compétence enregistrée.</td>
                                </tr>
                            <?php endif; ?>
                            <?php foreach ($competences as $competence): ?>
                                <tr class="hover:bg-slate-50">
                                    <td class="px-5 py-4 align-middle"><?= htmlspecialchars($competence['nom']) ?></td>
                                    <td class="px-5 py-4 align-middle"><?= htmlspecialchars($competence['domaine']) ?></td>
                                    <td class="px-5 py-4 align-middle"><?= $competence['nombre'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
            <section class="min-w-0">
                <h2 class="mb-4 text-xl font-bold">Ateliers et prix moyen par domaine</h2>
                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-x-auto">
                    <table class="w-full min-w-[390px] text-left text-sm">
                        <thead class="bg-slate-50 text-slate-600">
                            <tr>
                                <th scope="col" class="px-5 py-3.5 font-semibold">Domaine</th>
                                <th scope="col" class="px-5 py-3.5 font-semibold">Nombre d’ateliers</th>
                                <th scope="col" class="px-5 py-3.5 font-semibold">Prix moyen</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php if (empty($domaines)): ?>
                                <tr>
                                    <td colspan="3" class="px-5 py-4">Aucun domaine enregistré.</td>
                                </tr>
                            <?php endif; ?>
                            <?php foreach ($domaines as $domaine): ?>
                                <tr class="hover:bg-slate-50">
                                    <td class="px-5 py-4 align-middle"><?= htmlspecialchars($domaine['domaine']) ?></td>
                                    <td class="px-5 py-4 align-middle"><?= $domaine['nombre'] ?></td>
                                    <td class="px-5 py-4 align-middle"><?= $domaine['prix_moyen'] === null ? '—' : number_format($domaine['prix_moyen'], 2, ',', ' ') . ' DH' ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
            <section class="min-w-0 lg:col-span-2">
                <h2 class="mb-4 text-xl font-bold">Compétences associées à au moins 3 ateliers</h2>
                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-x-auto">
                    <table class="w-full min-w-[390px] text-left text-sm">
                        <thead class="bg-slate-50 text-slate-600">
                            <tr>
                                <th scope="col" class="px-5 py-3.5 font-semibold">Compétence</th>
                                <th scope="col" class="px-5 py-3.5 font-semibold">Nombre d’ateliers</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php if (empty($competencesFrequentes)): ?>
                                <tr>
                                    <td colspan="2" class="px-5 py-4">Aucune compétence ne figure dans trois ateliers ou plus.</td>
                                </tr>
                            <?php endif; ?>
                            <?php foreach ($competencesFrequentes as $competence): ?>
                                <tr class="hover:bg-slate-50">
                                    <td class="px-5 py-4 align-middle"><?= htmlspecialchars($competence['nom']) ?></td>
                                    <td class="px-5 py-4 align-middle"><?= $competence['nombre'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </main>
    <?php include __DIR__ . '/includes/footer.html'; ?>
</body>

</html>