<section class="shell auth-shell">
    <div class="auth-panel"><p class="eyebrow">Rejoindre le carnet</p><h1>Créer un compte.</h1><p class="muted-copy">Choisis un pseudo et une adresse e-mail pour commencer.</p>
        <form method="post" action="<?= e(url('/register')) ?>" class="stack-form">
            <?= csrf_field() ?>
            <label>Pseudo<input name="username" minlength="3" maxlength="50" required autocomplete="username"></label>
            <label>Adresse e-mail<input type="email" name="email" maxlength="254" required autocomplete="email"></label>
            <label>Mot de passe<input type="password" name="password" minlength="8" maxlength="72" required autocomplete="new-password"><small>8 caractères minimum.</small></label>
            <button class="button button--dark" type="submit">Créer mon compte</button>
        </form>
        <p class="auth-switch">Déjà inscrit ? <a href="<?= e(url('/login')) ?>">Se connecter</a></p>
    </div>
    <aside class="auth-note"><span class="note-number">02</span><p>Ton compte te permet de gérer tes informations et de commenter les articles.</p></aside>
</section>
