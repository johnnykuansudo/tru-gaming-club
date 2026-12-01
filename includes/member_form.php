<?php
// Shared member form for member_create.php and member_edit.php.
// Expects: $data (field values), $errors (field => message), $isCreate (bool),
//          $isSelf (bool: the admin is editing their own account), $formAction, $cancelUrl.
?>
<?php if ($errors): ?>
    <div class="alert alert-danger">Please fix the highlighted fields.</div>
<?php endif; ?>

<form method="post" action="<?= e($formAction) ?>" class="card shadow-sm" novalidate>
    <?= csrf_field() ?>
    <div class="card-body">
        <h2 class="h5">Login account</h2>
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <label for="username" class="form-label">Username</label>
                <input type="text" class="form-control<?= invalid_class($errors, 'username') ?>" id="username"
                       name="username" value="<?= e($data['username']) ?>" maxlength="50" required>
                <?= field_error($errors, 'username') ?>
            </div>
            <div class="col-md-6">
                <label for="role" class="form-label">Role</label>
                <select class="form-select<?= invalid_class($errors, 'role') ?>" id="role" name="role"
                        <?= $isSelf ? 'disabled' : '' ?>>
                    <?php foreach (MEMBER_ROLES as $role): ?>
                        <option value="<?= e($role) ?>" <?= $data['role'] === $role ? 'selected' : '' ?>><?= e(ucfirst($role)) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'role') ?>
                <?php if ($isSelf): ?>
                    <div class="form-text">You can't change your own role.</div>
                <?php endif; ?>
            </div>
            <div class="col-md-6">
                <label for="password" class="form-label">
                    <?= $isCreate ? 'Password' : 'New password' ?>
                </label>
                <input type="password" class="form-control<?= invalid_class($errors, 'password') ?>" id="password"
                       name="password" minlength="8" maxlength="72" autocomplete="new-password" <?= $isCreate ? 'required' : '' ?>>
                <?= field_error($errors, 'password') ?>
                <div class="form-text">
                    <?= $isCreate ? 'At least 8 characters.' : 'Leave blank to keep the current password.' ?>
                </div>
            </div>
            <div class="col-md-6">
                <label for="password_confirm" class="form-label">Confirm password</label>
                <input type="password" class="form-control<?= invalid_class($errors, 'password_confirm') ?>"
                       id="password_confirm" name="password_confirm" maxlength="72" autocomplete="new-password">
                <?= field_error($errors, 'password_confirm') ?>
            </div>
        </div>

        <h2 class="h5">Member profile</h2>
        <div class="row g-3">
            <div class="col-md-6">
                <label for="real_name" class="form-label">Real name</label>
                <input type="text" class="form-control<?= invalid_class($errors, 'real_name') ?>" id="real_name"
                       name="real_name" value="<?= e($data['real_name']) ?>" maxlength="100" required>
                <?= field_error($errors, 'real_name') ?>
            </div>
            <div class="col-md-6">
                <label for="gamertag" class="form-label">Gamertag</label>
                <input type="text" class="form-control<?= invalid_class($errors, 'gamertag') ?>" id="gamertag"
                       name="gamertag" value="<?= e($data['gamertag']) ?>" maxlength="50" required>
                <?= field_error($errors, 'gamertag') ?>
            </div>
            <div class="col-md-6">
                <label for="email" class="form-label">Email</label>
                <input type="email" class="form-control<?= invalid_class($errors, 'email') ?>" id="email"
                       name="email" value="<?= e($data['email']) ?>" maxlength="100" required>
                <?= field_error($errors, 'email') ?>
            </div>
            <div class="col-md-6">
                <label for="program" class="form-label">Program</label>
                <input type="text" class="form-control<?= invalid_class($errors, 'program') ?>" id="program"
                       name="program" value="<?= e($data['program']) ?>" maxlength="100" required>
                <?= field_error($errors, 'program') ?>
            </div>
            <div class="col-md-6">
                <label for="favorite_game" class="form-label">Favorite game <span class="text-muted">(optional)</span></label>
                <input type="text" class="form-control<?= invalid_class($errors, 'favorite_game') ?>" id="favorite_game"
                       name="favorite_game" value="<?= e($data['favorite_game']) ?>" maxlength="100">
                <?= field_error($errors, 'favorite_game') ?>
            </div>
            <div class="col-md-6">
                <label for="gaming_platform" class="form-label">Gaming platform <span class="text-muted">(optional)</span></label>
                <input type="text" class="form-control<?= invalid_class($errors, 'gaming_platform') ?>" id="gaming_platform"
                       name="gaming_platform" value="<?= e($data['gaming_platform']) ?>" maxlength="50"
                       placeholder="e.g. PC, PlayStation 5, Xbox, Switch">
                <?= field_error($errors, 'gaming_platform') ?>
            </div>
            <div class="col-md-6">
                <label for="join_date" class="form-label">Join date</label>
                <input type="date" class="form-control<?= invalid_class($errors, 'join_date') ?>" id="join_date"
                       name="join_date" value="<?= e($data['join_date']) ?>" max="<?= e(date('Y-m-d')) ?>" required>
                <?= field_error($errors, 'join_date') ?>
            </div>
        </div>
    </div>
    <div class="card-footer d-flex gap-2">
        <button type="submit" class="btn btn-primary"><?= $isCreate ? 'Create member' : 'Save changes' ?></button>
        <a href="<?= e($cancelUrl) ?>" class="btn btn-outline-secondary">Cancel</a>
    </div>
</form>
