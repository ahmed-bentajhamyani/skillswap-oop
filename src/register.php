<?php
session_start();

if (isset($_SESSION['utilisateur_id'])) {
    header('Location: /index.php');
    exit;
}

$nom = '';
$email = '';
$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = $_POST['nom'] ?? '';
    $email = $_POST['email'] ?? '';
    $motDePasse = $_POST['password'] ?? '';
    $confirmation = $_POST['password_confirmation'] ?? '';

    if (!is_string($nom) || !is_string($email) || !is_string($motDePasse) || !is_string($confirmation)) {
        exit('Formulaire invalide.');
    }

    $nom = trim($nom);
    $email = trim($email);

    if ($nom === '' || iconv_strlen($nom, 'UTF-8') > 100) {
        $erreur = 'Le nom doit contenir entre 1 et 100 caractères.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        $erreur = 'Adresse e-mail invalide.';
    } elseif (iconv_strlen($motDePasse, 'UTF-8') < 8) {
        $erreur = 'Choisissez au moins 8 caractères.';
    } elseif (strlen($motDePasse) > 72 || str_contains($motDePasse, "\0")) {
        $erreur = 'Mot de passe invalide ou trop long.';
    } elseif ($motDePasse !== $confirmation) {
        $erreur = 'Les mots de passe ne correspondent pas.';
    } else {
        require_once __DIR__ . '/config/db.php';

        // Vérifier si l'adresse existe déjà.
        $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE LOWER(email) = LOWER(?)");
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            $erreur = 'Cette adresse e-mail est déjà utilisée.';
        } else {
            // Créer le compte.
            $hash = password_hash($motDePasse, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO utilisateurs (nom, email, mot_de_passe) VALUES (?, ?, ?)");
            $stmt->execute([$nom, $email, $hash]);

            $_SESSION['inscription'] = true;
            header('Location: /login.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription | SkillSwap</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>

<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <?php include __DIR__ . '/includes/header.html'; ?>
    <main class="mx-auto min-h-[70vh] max-w-6xl px-4 py-9 sm:px-6 sm:py-12 lg:px-8">
        <div class="mx-auto max-w-md">
            <div class="mb-7 text-center">
                <h1 class="text-3xl font-bold tracking-tight">Créer un compte</h1>
                <p class="mt-2 text-slate-600">Partagez vos savoir-faire avec le quartier.</p>
            </div>
            <section class="rounded-2xl border border-slate-200 bg-white shadow-sm p-6 sm:p-8">
                <?php if ($erreur !== ''): ?>
                    <p class="mb-3 text-red-700" role="alert"><?= htmlspecialchars($erreur) ?></p>
                <?php endif; ?>
                <form method="post" class="space-y-5">
                    <div>
                        <label for="nom" class="block text-sm font-semibold text-slate-800">Nom affiché</label>
                        <input id="nom" value="<?= htmlspecialchars($nom) ?>" name="nom" type="text"
                            class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-base text-slate-900 placeholder:text-slate-400 focus:border-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-100"
                            required placeholder="Votre nom" autocomplete="name">
                    </div>
                    <div>
                        <label for="email" class="block text-sm font-semibold text-slate-800">Adresse e-mail</label>
                        <input id="email" value="<?= htmlspecialchars($email) ?>" name="email" type="email"
                            class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-base text-slate-900 placeholder:text-slate-400 focus:border-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-100"
                            required placeholder="exemple@email.com" autocomplete="email">
                    </div>
                    <div>
                        <label for="password" class="block text-sm font-semibold text-slate-800">Mot de passe</label>
                        <input id="password" name="password" type="password"
                            class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-base text-slate-900 placeholder:text-slate-400 focus:border-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-100"
                            required minlength="8" autocomplete="new-password">
                    </div>
                    <div>
                        <label for="password_confirmation" class="block text-sm font-semibold text-slate-800">Confirmer
                            le mot de passe</label>
                        <input id="password_confirmation" name="password_confirmation" type="password"
                            class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-base text-slate-900 placeholder:text-slate-400 focus:border-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-100"
                            required minlength="8" autocomplete="new-password">
                    </div>
                    <div class="pt-1">
                        <button type="submit"
                            class="inline-flex items-center justify-center rounded-xl bg-emerald-700 px-5 py-3 text-sm font-semibold text-white hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700 w-full">S’inscrire</button>
                    </div>
                </form>
                <p class="mt-6 text-center text-sm text-slate-600">Déjà membre ? <a href="login.php"
                        class="font-semibold text-emerald-800 underline">Se connecter</a>
                </p>
            </section>
        </div>
    </main>
    <?php include __DIR__ . '/includes/footer.html'; ?>
</body>

</html>
