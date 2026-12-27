<div class="form-group">
    <label for="password"><?= e($passwordLabel) ?></label>
    <div class="desk-password">
        <input type="password" id="password" name="password" class="form-control"
               autocomplete="<?= $signIn ? 'current-password' : 'new-password' ?>"
               <?= $optional ? 'aria-describedby="password-note"' : 'required' ?>>
        <button type="button" aria-controls="password" aria-label="Show password" hidden data-password-toggle>Show</button>
    </div>
    <?php if ($optional): ?>
        <small id="password-note">Leave blank to keep the current password.</small>
    <?php endif; ?>
</div>
