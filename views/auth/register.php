<?php

use App\Core\Csrf;

/** @var array<string, string> $old */
/** @var array<string, string> $errors */
?>
<div class="row justify-content-center">
    <div class="col-lg-7">
        <h1 class="h3 mb-3">Registracija firme</h1>

        <div class="card">
            <div class="card-body">
                <form method="post" action="/register" novalidate>
                    <?= Csrf::field() ?>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="name" class="form-label">Naziv firme *</label>
                            <input id="name" name="name" class="<?= field_class($errors, 'name') ?>"
                                   value="<?= e($old['name'] ?? '') ?>" maxlength="150" required>
                            <?= field_error($errors, 'name') ?>
                        </div>

                        <div class="col-md-6">
                            <label for="city" class="form-label">Grad *</label>
                            <input id="city" name="city" class="<?= field_class($errors, 'city') ?>"
                                   value="<?= e($old['city'] ?? '') ?>" maxlength="100" required>
                            <?= field_error($errors, 'city') ?>
                        </div>

                        <div class="col-md-6">
                            <label for="email" class="form-label">Email *</label>
                            <input id="email" name="email" type="email" class="<?= field_class($errors, 'email') ?>"
                                   value="<?= e($old['email'] ?? '') ?>" maxlength="190" autocomplete="email" required>
                            <?= field_error($errors, 'email') ?>
                        </div>

                        <div class="col-md-6">
                            <label for="industry" class="form-label">Delatnost</label>
                            <input id="industry" name="industry" class="<?= field_class($errors, 'industry') ?>"
                                   value="<?= e($old['industry'] ?? '') ?>" maxlength="100">
                            <?= field_error($errors, 'industry') ?>
                        </div>

                        <div class="col-12">
                            <label for="website" class="form-label">Sajt</label>
                            <input id="website" name="website" type="url" placeholder="https://"
                                   class="<?= field_class($errors, 'website') ?>"
                                   value="<?= e($old['website'] ?? '') ?>" maxlength="255">
                            <?= field_error($errors, 'website') ?>
                        </div>

                        <div class="col-12">
                            <label for="description" class="form-label">O firmi</label>
                            <textarea id="description" name="description" rows="3" maxlength="2000"
                                      class="<?= field_class($errors, 'description') ?>"><?= e($old['description'] ?? '') ?></textarea>
                            <?= field_error($errors, 'description') ?>
                        </div>

                        <div class="col-md-6">
                            <label for="password" class="form-label">Lozinka *</label>
                            <input id="password" name="password" type="password" autocomplete="new-password"
                                   class="<?= field_class($errors, 'password') ?>" required>
                            <?= field_error($errors, 'password') ?>
                            <div class="form-text">Najmanje 8 karaktera.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="password_confirmation" class="form-label">Ponovite lozinku *</label>
                            <input id="password_confirmation" name="password_confirmation" type="password"
                                   autocomplete="new-password" class="form-control" required>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary mt-4">Registruj firmu</button>
                </form>
            </div>
        </div>

        <p class="mt-3 text-muted">Već imate nalog? <a href="/login">Prijavite se</a>.</p>
    </div>
</div>
