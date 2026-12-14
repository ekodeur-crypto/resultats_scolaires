<?php $old = flashed('old', []); ?>
<section class="card card-narrow">
    <p class="muted">Un mot de passe temporaire sera généré et affiché une seule fois. La personne devra le remplacer à sa première connexion.</p>
    <form method="post" action="<?= e(url('admins/store')) ?>" class="form" novalidate>
        <?= csrf_field() ?>
        <div class="field"><label for="nom">Nom</label><input type="text" id="nom" name="nom" value="<?= e($old['nom'] ?? '') ?>" maxlength="100" required></div>
        <div class="field"><label for="prenoms">Prénom(s)</label><input type="text" id="prenoms" name="prenoms" value="<?= e($old['prenoms'] ?? '') ?>" maxlength="150" required></div>
        <div class="field"><label for="email">Adresse e-mail</label><input type="email" id="email" name="email" value="<?= e($old['email'] ?? '') ?>" maxlength="190" required></div>
        <fieldset class="field fieldset">
            <legend>Droits particuliers</legend>
            <label class="check"><input type="checkbox" name="peut_publier" value="1" <?= !empty($old['peut_publier']) ? 'checked' : '' ?>> Publier les résultats</label>
            <label class="check"><input type="checkbox" name="peut_deverrouiller" value="1" <?= !empty($old['peut_deverrouiller']) ? 'checked' : '' ?>> Déverrouiller les notes après publication</label>
            <label class="check"><input type="checkbox" name="peut_gerer_annees" value="1" <?= !empty($old['peut_gerer_annees']) ? 'checked' : '' ?>> Gérer les années scolaires</label>
            <label class="check"><input type="checkbox" name="peut_gerer_classes" value="1" <?= !empty($old['peut_gerer_classes']) ? 'checked' : '' ?>> Gérer les classes</label>
        </fieldset>
        <div class="actions">
            <button type="submit" class="btn btn-primary">Créer le compte</button>
            <a class="btn btn-outline" href="<?= e(url('admins')) ?>">Annuler</a>
        </div>
    </form>
</section>