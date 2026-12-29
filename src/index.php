<?php
session_start();
require_once __DIR__ . '/config/db.php';

function e($texte)
{
    return htmlspecialchars($texte, ENT_QUOTES, 'UTF-8');
}

$recherche = trim(filter_input(INPUT_GET, 'q') ?? '');
$competence = filter_input(INPUT_GET, 'competence', FILTER_VALIDATE_INT);
$niveau = filter_input(INPUT_GET, 'niveau') ?? '';
$niveaux = ['debutant' => 'Débutant', 'intermediaire' => 'Intermédiaire', 'avance' => 'Avancé'];

$competences = $pdo->query("SELECT id, nom FROM competences ORDER BY nom")->fetchAll();

// Regrouper les compétences pour obtenir une seule carte par atelier.
$sql = "SELECT a.*, u.nom AS animateur,
               GROUP_CONCAT(c.nom ORDER BY c.nom SEPARATOR ', ') AS competences,
               GROUP_CONCAT(DISTINCT c.domaine ORDER BY c.domaine SEPARATOR ', ') AS domaines
        FROM ateliers a
        JOIN utilisateurs u ON u.id = a.utilisateur_id
        JOIN atelier_competence ac ON ac.atelier_id = a.id
        JOIN competences c ON c.id = ac.competence_id
        WHERE a.titre LIKE :titre";

$parametres = ['titre' => '%' . $recherche . '%'];

if ($niveau !== '') {
    $sql .= " AND a.niveau = :niveau";
    $parametres['niveau'] = $niveau;
}

if ($competence) {
    // Filtrer les ateliers sans masquer leurs autres compétences.
    $sql .= " AND a.id IN (SELECT atelier_id FROM atelier_competence WHERE competence_id = :competence)";
    $parametres['competence'] = $competence;
}

$sql .= " GROUP BY a.id, u.nom ORDER BY a.date_atelier";
$requete = $pdo->prepare($sql);
$requete->execute($parametres);
$ateliers = $requete->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catalogue | SkillSwap</title>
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
        <?php if (isset($_SESSION['succes'])): ?>
            <p role="status" class="mb-5 rounded-xl bg-emerald-100 p-4 text-emerald-900">
                <?= htmlspecialchars($_SESSION['succes']) ?>
            </p>
            <?php unset($_SESSION['succes']); ?>
        <?php endif; ?>
        <section class="mb-9 rounded-3xl bg-emerald-900 px-6 py-9 text-white sm:px-10 sm:py-12">
            <h1 class="max-w-2xl text-3xl font-bold tracking-tight sm:text-5xl">Apprenez de vos voisins.</h1>
            <p class="mt-4 max-w-xl text-base leading-relaxed text-emerald-100 sm:text-lg">Découvrez les ateliers près
                de chez vous, partagez vos compétences et rencontrez de nouvelles personnes.</p>
        </section>
        <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Les ateliers</h1>
                <p class="mt-2 text-slate-600">Trouvez un atelier selon vos centres d’intérêt.</p>
            </div>
        </div>
        <form action="index.php" method="get"
            class="rounded-2xl border border-slate-200 bg-white shadow-sm mb-6 grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-[2fr_1fr_1fr_auto] lg:items-end">
            <div>
                <label for="q" class="block text-sm font-semibold text-slate-800">Rechercher</label>
                <input id="q" name="q" value="<?= e($recherche) ?>" type="text"
                    class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-base text-slate-900 placeholder:text-slate-400 focus:border-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-100"
                    placeholder="Titre de l’atelier">
            </div>
            <div>
                <label for="competence" class="block text-sm font-semibold text-slate-800">Compétence</label>
                <select id="competence" name="competence"
                    class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-base text-slate-900 placeholder:text-slate-400 focus:border-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                    <option value="">Toutes</option>
                    <?php foreach ($competences as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= $competence == $c['id'] ? 'selected' : '' ?>>
                            <?= e($c['nom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="niveau" class="block text-sm font-semibold text-slate-800">Niveau</label>
                <select id="niveau" name="niveau"
                    class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-base text-slate-900 placeholder:text-slate-400 focus:border-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                    <option value="">Tous</option>
                    <?php foreach ($niveaux as $valeur => $libelle): ?>
                        <option value="<?= $valeur ?>" <?= $niveau === $valeur ? 'selected' : '' ?>>
                            <?= $libelle ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit"
                class="inline-flex items-center justify-center rounded-xl bg-emerald-700 px-5 py-3 text-sm font-semibold text-white hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700">Rechercher</button>
        </form>
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <p class="text-sm font-medium text-slate-600"><?= count($ateliers) ?> atelier<?= count($ateliers) > 1 ? 's' : '' ?></p>
            <a href="index.php"
                class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-emerald-700">Réinitialiser</a>
        </div>
        <?php if (empty($ateliers)): ?>
            <p>Aucun atelier ne correspond à votre recherche.</p>
        <?php endif; ?>
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <?php foreach ($ateliers as $atelier): ?>
                <article class="rounded-2xl border border-slate-200 bg-white shadow-sm flex flex-col p-5">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                        <span
                            class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-800"><?= e($atelier['domaines']) ?></span>
                        <span class="text-xs font-medium text-slate-500"><?= $niveaux[$atelier['niveau']] ?></span>
                    </div>
                    <h2 class="text-lg font-bold text-slate-900"><?= e($atelier['titre']) ?></h2>
                    <p class="mt-1 text-sm text-slate-600">Animé par <?= e($atelier['animateur']) ?></p>
                    <dl class="my-4 space-y-1.5 text-sm text-slate-600">
                        <div>
                            <dt class="sr-only">Date</dt>
                            <dd><?= date('d/m/Y à H:i', strtotime($atelier['date_atelier'])) ?></dd>
                        </div>
                        <div>
                            <dt class="sr-only">Lieu</dt>
                            <dd><?= e($atelier['lieu']) ?></dd>
                        </div>
                        <div>
                            <dt class="sr-only">Capacité</dt>
                            <dd><?= $atelier['nombre_places'] ?> places</dd>
                        </div>
                    </dl>
                    <div class="mb-5 flex flex-wrap gap-1.5">
                        <span class="rounded-md border border-slate-200 px-2 py-1 text-xs text-slate-600"><?= e($atelier['competences']) ?></span>
                    </div>
                    <div class="mt-auto flex items-center justify-between gap-3 border-t border-slate-100 pt-4">
                        <span class="font-bold text-emerald-800"><?= $atelier['prix'] == 0 ? 'Gratuit' : $atelier['prix'] . ' DH' ?></span>
                        <details class="ml-4 flex-1 text-sm">
                            <summary class="cursor-pointer text-right font-semibold">Voir le détail</summary>
                            <p class="mt-2"><?= e($atelier['description']) ?></p>
                        </details>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </main>
    <?php include __DIR__ . '/includes/footer.html'; ?>
</body>

</html>
