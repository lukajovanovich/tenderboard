<?php
/** @var array<string, mixed> $company */
?>
<h1 class="h3 mb-3"><?= e($company['name']) ?></h1>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-body">
                <h2 class="h6 text-muted text-uppercase">Podaci o firmi</h2>
                <dl class="mb-0">
                    <dt>Email</dt>
                    <dd><?= e($company['email']) ?></dd>
                    <dt>Grad</dt>
                    <dd><?= e($company['city']) ?></dd>
                    <?php if ($company['industry'] !== null): ?>
                        <dt>Delatnost</dt>
                        <dd><?= e($company['industry']) ?></dd>
                    <?php endif; ?>
                    <?php if ($company['website'] !== null): ?>
                        <dt>Sajt</dt>
                        <dd><a href="<?= e($company['website']) ?>" rel="noopener" target="_blank"><?= e($company['website']) ?></a></dd>
                    <?php endif; ?>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                <h2 class="h5">Moji tenderi</h2>
                <p class="text-muted mb-0">Ovde će se prikazivati tenderi vaše firme.</p>
            </div>
        </div>
    </div>
</div>
