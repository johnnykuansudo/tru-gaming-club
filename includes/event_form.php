<?php
// Shared event form for event_create.php and event_edit.php.
// Expects: $data (field values), $errors (field => message), $isCreate (bool), $formAction, $cancelUrl.
?>
<?php if ($errors): ?>
    <div class="alert alert-danger">Please fix the highlighted fields.</div>
<?php endif; ?>

<form method="post" action="<?= e($formAction) ?>" class="card shadow-sm" novalidate>
    <?= csrf_field() ?>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6">
                <label for="event_name" class="form-label">Event name</label>
                <input type="text" class="form-control<?= invalid_class($errors, 'event_name') ?>" id="event_name"
                       name="event_name" value="<?= e($data['event_name']) ?>" maxlength="100" required>
                <?= field_error($errors, 'event_name') ?>
            </div>
            <div class="col-md-6">
                <label for="game_title" class="form-label">Game title</label>
                <input type="text" class="form-control<?= invalid_class($errors, 'game_title') ?>" id="game_title"
                       name="game_title" value="<?= e($data['game_title']) ?>" maxlength="100" required>
                <?= field_error($errors, 'game_title') ?>
            </div>
            <div class="col-md-6">
                <label for="event_date" class="form-label">Date and time</label>
                <input type="datetime-local" class="form-control<?= invalid_class($errors, 'event_date') ?>" id="event_date"
                       name="event_date" value="<?= e($data['event_date']) ?>" required>
                <?= field_error($errors, 'event_date') ?>
            </div>
            <div class="col-md-6">
                <label for="location" class="form-label">Location</label>
                <input type="text" class="form-control<?= invalid_class($errors, 'location') ?>" id="location"
                       name="location" value="<?= e($data['location']) ?>" maxlength="100" required
                       placeholder="e.g. Old Main OM 1450">
                <?= field_error($errors, 'location') ?>
            </div>
            <div class="col-md-6">
                <label for="max_players" class="form-label">Max players</label>
                <input type="number" class="form-control<?= invalid_class($errors, 'max_players') ?>" id="max_players"
                       name="max_players" value="<?= e($data['max_players']) ?>"
                       min="1" max="<?= EVENT_MAX_PLAYERS_LIMIT ?>" step="1" required>
                <?= field_error($errors, 'max_players') ?>
            </div>
        </div>
    </div>
    <div class="card-footer d-flex gap-2">
        <button type="submit" class="btn btn-primary"><?= $isCreate ? 'Create event' : 'Save changes' ?></button>
        <a href="<?= e($cancelUrl) ?>" class="btn btn-outline-secondary">Cancel</a>
    </div>
</form>
