<?php
use App\Core\Csrf;

$roleLabels = [
    'utilisateur' => 'Utilisateur',
    'gestionnaire' => 'Gestionnaire',
    'administrateur' => 'Administrateur',
];
?>

<section class="page-heading">
    <p class="eyebrow">Administration</p>
    <h1>Gestion des rôles</h1>
    <p>Chaque changement de rôle est inscrit dans le journal. Vous ne pouvez pas modifier votre propre rôle.</p>
</section>

<?php require VIEW_PATH . DIRECTORY_SEPARATOR . 'partials' . DIRECTORY_SEPARATOR . 'flash.php'; ?>

<div class="table-wrapper">
    <table class="data-table">
        <thead>
            <tr>
                <th>E-mail</th>
                <th>Adresse vérifiée</th>
                <th>Rôle</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $user): ?>
                <tr>
                    <td><?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= $user['email_verified_at'] !== null ? 'Oui' : 'Non' ?></td>
                    <td><?= htmlspecialchars($roleLabels[$user['role']] ?? $user['role'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td>
                        <?php if ((int) $user['id'] === $currentUserId): ?>
                            <span>Votre compte</span>
                        <?php else: ?>
                            <form method="post" action="/admin/utilisateurs/<?= (int) $user['id'] ?>/role" class="status-form">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
                                <label class="visually-hidden" for="role-<?= (int) $user['id'] ?>">Nouveau rôle</label>
                                <select id="role-<?= (int) $user['id'] ?>" name="role">
                                    <?php foreach ($roles as $role): ?>
                                        <option value="<?= htmlspecialchars($role, ENT_QUOTES, 'UTF-8') ?>" <?= $user['role'] === $role ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($roleLabels[$role] ?? $role, ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="button button-secondary" type="submit">Enregistrer</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
