<?php

use App\Core\Csrf;

/** @var array<string, string> $old */
/** @var array<string, string> $errors */
?>
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <h1 class="h3 mb-3">Prijava</h1>

        <div class="card">
            <div class="card-body">
                <?php if (isset($errors['form'])): ?>
                    <div class="alert alert-danger"><?= e($errors['form']) ?></div>
                <?php endif; ?>

                <form method="post" action="/login" novalidate>
                    <?= Csrf::field() ?>

                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input id="email" name="email" type="email" class="<?= field_class($errors, 'email') ?>"
                               value="<?= e($old['email'] ?? '') ?>" autocomplete="email" required autofocus>
                        <?= field_error($errors, 'email') ?>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Lozinka</label>
                        <input id="password" name="password" type="password" autocomplete="current-password"
                               class="<?= field_class($errors, 'password') ?>" required>
                        <?= field_error($errors, 'password') ?>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Prijavi se</button>
                </form>
            </div>
        </div>

        <p class="mt-3 text-muted">Nemate nalog? <a href="/register">Registrujte firmu</a>.</p>
    </div>
</div>
