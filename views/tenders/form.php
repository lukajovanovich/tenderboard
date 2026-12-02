<?php

use App\Core\Csrf;

/** Shared form for creating and editing a tender. */
/** @var string $title */
/** @var string $action */
/** @var string $submit */
/** @var string $cancelUrl */
/** @var list<array{id: int, name: string}> $categories */
/** @var array<string, mixed> $old */
/** @var array<string, string> $errors */

$tomorrow = date('Y-m-d', strtotime('+1 day'));
?>
<div class="row justify-content-center">
    <div class="col-lg-8">
        <h1 class="h3 mb-3"><?= e($title) ?></h1>

        <div class="card">
            <div class="card-body">
                <form method="post" action="<?= e($action) ?>" novalidate>
                    <?= Csrf::field() ?>

                    <div class="row g-3">
                        <div class="col-12">
                            <label for="title" class="form-label">Naslov *</label>
                            <input id="title" name="title" class="<?= field_class($errors, 'title') ?>"
                                   value="<?= e($old['title'] ?? '') ?>" maxlength="200" required>
                            <?= field_error($errors, 'title') ?>
                        </div>

                        <div class="col-md-6">
                            <label for="category_id" class="form-label">Kategorija *</label>
                            <select id="category_id" name="category_id" class="<?= field_class($errors, 'category_id', 'form-select') ?>" required>
                                <option value="">Izaberite kategoriju</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?= e($category['id']) ?>"
                                        <?= (string) ($old['category_id'] ?? '') === (string) $category['id'] ? 'selected' : '' ?>>
                                        <?= e($category['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?= field_error($errors, 'category_id') ?>
                        </div>

                        <div class="col-md-6">
                            <label for="city" class="form-label">Grad *</label>
                            <input id="city" name="city" class="<?= field_class($errors, 'city') ?>"
                                   value="<?= e($old['city'] ?? '') ?>" maxlength="100" required>
                            <?= field_error($errors, 'city') ?>
                        </div>

                        <div class="col-md-6">
                            <label for="budget" class="form-label">Budžet (RSD)</label>
                            <input id="budget" name="budget" type="number" min="0" step="0.01" inputmode="decimal"
                                   class="<?= field_class($errors, 'budget') ?>" value="<?= e($old['budget'] ?? '') ?>">
                            <?= field_error($errors, 'budget') ?>
                            <div class="form-text">Opciono. Samo broj, npr. 1500000</div>
                        </div>

                        <div class="col-md-6">
                            <label for="deadline" class="form-label">Rok za ponude *</label>
                            <input id="deadline" name="deadline" type="date" min="<?= e($tomorrow) ?>"
                                   class="<?= field_class($errors, 'deadline') ?>" value="<?= e($old['deadline'] ?? '') ?>" required>
                            <?= field_error($errors, 'deadline') ?>
                        </div>

                        <div class="col-12">
                            <label for="description" class="form-label">Opis *</label>
                            <textarea id="description" name="description" rows="8" maxlength="5000"
                                      class="<?= field_class($errors, 'description') ?>" required><?= e($old['description'] ?? '') ?></textarea>
                            <?= field_error($errors, 'description') ?>
                            <div class="form-text">Šta je predmet nabavke, uslovi, kako se dostavlja ponuda (najmanje 20 karaktera).</div>
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary"><?= e($submit) ?></button>
                        <a href="<?= e($cancelUrl) ?>" class="btn btn-outline-secondary">Odustani</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
