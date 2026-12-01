<section class="shell auth-shell">
    <div class="auth-panel"><p class="eyebrow">Espace membre</p><h1>Content de te revoir.</h1><p class="muted-copy">Connecte-toi pour retrouver ton profil et participer aux échanges.</p>
        <form method="post" action="<?= e(url('/login')) ?>" class="stack-form">
            <?= csrf_field() ?>
            <label>Adresse e-mail<input type="email" name="email" maxlength="254" required autocomplete="email"></label>
            <label>Mot de passe<input type="password" name="password" required autocomplete="current-password"></label>
            <button class="button button--dark" type="submit">Se connecter</button>
        </form>
        <p class="auth-switch">Pas encore de compte ? <a href="<?= e(url('/register')) ?>">Créer un compte</a></p>
    </div>
    <aside class="auth-note"><span class="note-number">01</span><p>Un espace simple pour suivre les discussions et gérer ton profil.</p></aside>
</section>
