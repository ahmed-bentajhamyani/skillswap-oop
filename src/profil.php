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

// 1. Charger le profil du membre connecté.
$id = $_SESSION['utilisateur_id'];
$stmt = $pdo->prepare("SELECT nom, email, date_inscription, mot_de_passe FROM utilisateurs WHERE id = ?");
$stmt->execute([$id]);
$membre = $stmt->fetch();

if (!$membre) {
    session_destroy();
    header('Location: /login.php');
    exit;
}

$nom = $membre['nom'];
$email = $membre['email'];
$erreur = '';

// TODO : Ajouter un jeton CSRF aux deux formulaires et le vérifier avant les modifications.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // 2. Modifier le nom et l'adresse e-mail.
    if ($action === 'modifier') {
        $nom = $_POST['nom'] ?? '';
        $email = $_POST['email'] ?? '';

        if (!is_string($nom) || !is_string($email)) {
            exit('Formulaire invalide.');
        }

        $nom = trim($nom);
        $email = trim($email);

        if ($nom === '' || iconv_strlen($nom, 'UTF-8') > 100) {
            $erreur = 'Le nom doit contenir entre 1 et 100 caractères.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            $erreur = 'Adresse e-mail invalide.';
        } else {
            try {
                // La colonne email est unique dans MySQL.
                $stmt = $pdo->prepare("UPDATE utilisateurs SET nom = ?, email = ? WHERE id = ?");
                $stmt->execute([$nom, $email, $id]);

                $_SESSION['nom'] = $nom;
                $_SESSION['email'] = $email;
                $_SESSION['succes'] = 'Votre profil a été mis à jour.';
                header('Location: /profil.php');
                exit;
            } catch (PDOException $exception) {
                $erreur = 'Impossible de modifier le profil.';
                if (($exception->errorInfo[1] ?? 0) === 1062) {
                    $erreur = 'Cette adresse e-mail est déjà utilisée.';
                }
            }
        }
    }

    // 3. Supprimer le compte seulement si le membre n'anime aucun atelier.
    if ($action === 'supprimer') {
        $motDePasse = $_POST['password'] ?? '';

        if (!is_string($motDePasse) || !password_verify($motDePasse, $membre['mot_de_passe'])) {
            $erreur = 'Mot de passe incorrect. Votre compte est toujours actif.';
        } else {
            $stmt = $pdo->prepare("DELETE FROM utilisateurs WHERE id = ?
                                   AND NOT EXISTS (SELECT 1 FROM ateliers WHERE animateur_id = ?)");
            $stmt->execute([$id, $id]);

            if ($stmt->rowCount() === 1) {
                $_SESSION = [];
                session_regenerate_id(true);
                $_SESSION['succes'] = 'Votre compte a été supprimé.';
                header('Location: /index.php');
                exit;
            }

            $erreur = 'Supprimez vos ateliers avant de supprimer votre compte.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon profil | SkillSwap</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>

<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <?php include __DIR__ . '/includes/header-member.php'; ?>
    <main class="mx-auto min-h-[70vh] max-w-6xl px-4 py-9 sm:px-6 sm:py-12 lg:px-8">
        <div class="mx-auto max-w-3xl">
            <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 class="text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Mon profil</h1>
                    <p class="mt-2 text-slate-600">Consultez ou modifiez vos informations personnelles.</p>
                </div>
            </div>
            <?php if (isset($_SESSION['succes'])): ?>
                <p role="status" class="mb-4 text-emerald-700"><?= htmlspecialchars($_SESSION['succes']) ?></p>
                <?php unset($_SESSION['succes']); ?>
            <?php endif; ?>
            <?php if ($erreur !== ''): ?>
                <p role="alert" class="mb-4 text-red-700"><?= htmlspecialchars($erreur) ?></p>
            <?php endif; ?>
            <section class="rounded-2xl border border-slate-200 bg-white shadow-sm p-6 sm:p-8">
                <div class="mb-6 flex items-center gap-4">
                    <span
                        class="grid h-14 w-14 place-items-center rounded-full bg-emerald-100 text-xl font-bold text-emerald-800"><?= htmlspecialchars(iconv_substr($membre['nom'], 0, 1, 'UTF-8')) ?></span>
                    <div>
                        <p class="font-bold"><?= htmlspecialchars($membre['nom']) ?></p>
                        <p class="text-sm text-slate-600">Membre depuis le <?= date('d/m/Y', strtotime($membre['date_inscription'])) ?></p>
                    </div>
                </div>
                <form method="post" class="space-y-5">
                    <input type="hidden" name="action" value="modifier">
                    <div>
                        <label for="nom" class="block text-sm font-semibold text-slate-800">Nom affiché</label>
                        <input id="nom" name="nom" type="text"
                            class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-base text-slate-900 placeholder:text-slate-400 focus:border-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-100"
                            required maxlength="100" value="<?= htmlspecialchars($nom) ?>">
                    </div>
                    <div>
                        <label for="email" class="block text-sm font-semibold text-slate-800">Adresse e-mail</label>
                        <input id="email" name="email" type="email"
                            class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-base text-slate-900 placeholder:text-slate-400 focus:border-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-100"
                            required maxlength="150" value="<?= htmlspecialchars($email) ?>">
                    </div>
                    <button type="submit"
                        class="inline-flex items-center justify-center rounded-xl bg-emerald-700 px-5 py-3 text-sm font-semibold text-white hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700">Enregistrer
                        les modifications</button>
                </form>
            </section>
            <section class="mt-6 rounded-2xl border border-rose-200 bg-white p-6">
                <h2 class="font-bold text-rose-800">Supprimer le compte</h2>
                <p class="my-3 text-sm text-slate-600">La suppression est définitive. Supprimez d’abord vos ateliers.</p>
                <form method="post" onsubmit="return confirm('Supprimer définitivement votre compte ?')">
                    <input type="hidden" name="action" value="supprimer">
                    <label for="password" class="block text-sm font-semibold">Mot de passe actuel</label>
                    <input id="password" name="password" type="password" autocomplete="current-password"
                        class="mt-2 mb-4 block w-full rounded-xl border border-slate-300 px-3 py-2" required>
                    <button type="submit"
                        class="inline-flex items-center justify-center rounded-xl border border-rose-200 bg-white px-3.5 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50">Supprimer
                        mon compte</button>
                </form>
            </section>
        </div>
    </main>
    <?php include __DIR__ . '/includes/footer.html'; ?>
</body>

</html>
