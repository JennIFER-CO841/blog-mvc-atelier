<?php
$account ??= ['role' => 'USER', 'username' => '', 'email' => ''];
?>
<section class="shell profile-shell">
    <div class="section-heading"><div><p class="eyebrow">Espace membre</p><h1>Mon profil</h1></div><span class="role-tag"><?= e($account['role']) ?></span></div>
    <form method="post" action="<?= e(url('/profile')) ?>" class="profile-form">
        <?= csrf_field() ?>
        <div class="form-row"><label>Pseudo<input name="username" value="<?= e($account['username']) ?>" minlength="3" maxlength="50" required autocomplete="username"></label><label>Adresse e-mail<input type="email" name="email" value="<?= e($account['email']) ?>" maxlength="254" required autocomplete="email"></label></div>
        <div class="password-section"><h2>Changer le mot de passe</h2><p class="muted-copy">Laisse les champs vides si tu ne souhaites pas le modifier.</p>
            <div class="form-row"><label>Mot de passe actuel<input type="password" name="current_password" autocomplete="current-password"></label><label>Nouveau mot de passe<input type="password" name="new_password" minlength="8" maxlength="72" autocomplete="new-password"></label></div>
        </div>
        <button class="button button--dark" type="submit">Enregistrer les modifications</button>
    </form>
</section>
