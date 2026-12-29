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

require_once __DIR__ . '/config/db.php';

// Récupérer uniquement les ateliers du membre connecté.
$animateurId = $_SESSION['utilisateur_id'];
$stmt = $pdo->prepare("SELECT * FROM ateliers WHERE animateur_id = ? ORDER BY date_atelier");
$stmt->execute([$animateurId]);
$ateliers = $stmt->fetchAll();

// TODO : Générer un jeton CSRF aléatoire et le conserver dans la session.
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes ateliers | SkillSwap</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>

<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <?php include __DIR__ . '/includes/header-member.php'; ?>
    <main class="mx-auto min-h-[70vh] max-w-6xl px-4 py-9 sm:px-6 sm:py-12 lg:px-8">
        <?php if (isset($_SESSION['erreur'])): ?>
            <p role="alert" class="mb-5 rounded-xl bg-red-100 p-4 text-red-900">
                <?= htmlspecialchars($_SESSION['erreur']) ?>
            </p>
            <?php unset($_SESSION['erreur']); ?>
        <?php endif; ?>
        <?php if (isset($_SESSION['succes'])): ?>
            <p role="status" class="mb-5 rounded-xl bg-emerald-100 p-4 text-emerald-900">
                <?= htmlspecialchars($_SESSION['succes']) ?>
            </p>
            <?php unset($_SESSION['succes']); ?>
        <?php endif; ?>
        <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Mes ateliers (<?= count($ateliers) ?>)</h1>
                <p class="mt-2 text-slate-600">Gérez les ateliers que vous animez.</p>
            </div>
            <a href="ateliers/create.php"
                class="inline-flex items-center justify-center rounded-xl bg-emerald-700 px-5 py-3 text-sm font-semibold text-white hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700">+
                Créer un atelier</a>
        </div>
        <?php if (empty($ateliers)): ?>
            <p class="rounded-2xl border border-slate-200 bg-white p-5">Vous n’avez pas encore créé d’atelier.</p>
        <?php else: ?>
            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-x-auto">
                <table class="w-full min-w-[600px] text-left text-sm">
                    <thead class="bg-slate-50 text-slate-600">
                        <tr>
                            <th scope="col" class="px-5 py-3.5 font-semibold">Atelier</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold">Date</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold">Capacité</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold">Prix</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($ateliers as $atelier): ?>
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-4 align-middle">
                                    <span class="font-semibold"><?= htmlspecialchars($atelier['titre']) ?></span>
                                </td>
                                <td class="px-5 py-4 align-middle"><?= date('d/m/Y à H:i', strtotime($atelier['date_atelier'])) ?></td>
                                <td class="px-5 py-4 align-middle"><?= $atelier['nombre_places'] ?> <?= $atelier['nombre_places'] == 1 ? 'place' : 'places' ?></td>
                                <td class="px-5 py-4 align-middle"><?= $atelier['prix'] == 0 ? 'Gratuit' : $atelier['prix'] . ' DH' ?></td>
                                <td class="px-5 py-4 align-middle">
                                    <div class="flex flex-wrap gap-2">
                                        <a href="ateliers/edit.php?id=<?= $atelier['id'] ?>"
                                            class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-emerald-700">Modifier</a>
                                        <form action="ateliers/delete.php" method="post"
                                            onsubmit="return confirm('Supprimer définitivement cet atelier ?')">
                                            <input type="hidden" name="id" value="<?= $atelier['id'] ?>">
                                            <!-- TODO : Envoyer le jeton CSRF dans un champ caché. -->
                                            <button type="submit"
                                                class="inline-flex items-center justify-center rounded-xl border border-rose-200 bg-white px-3.5 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50">Supprimer</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>
    <?php include __DIR__ . '/includes/footer.html'; ?>
</body>

</html>
