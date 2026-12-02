<?php

use App\Core\Csrf;

/** @var array<string, mixed> $tender */
/** @var bool $canManage */
?>
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="/">Tenderi</a></li>
        <li class="breadcrumb-item active" aria-current="page"><?= e($tender['category_name']) ?></li>
    </ol>
</nav>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="d-flex align-items-start gap-2 mb-2">
            <h1 class="h3 mb-0 flex-grow-1"><?= e($tender['title']) ?></h1>
            <?= tender_badge($tender) ?>
        </div>
        <p class="text-muted">
            <?= e($tender['category_name']) ?> &middot; <?= e($tender['city']) ?>
            &middot; objavljeno <?= e(format_date($tender['created_at'])) ?>
        </p>

        <div class="card">
            <div class="card-body">
                <h2 class="h6 text-muted text-uppercase">Opis</h2>
                <!-- e() first, then nl2br: line breaks become <br>, everything else stays escaped -->
                <div class="tender-description"><?= nl2br(e($tender['description'])) ?></div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-body">
                <dl class="mb-0">
                    <dt>Rok za ponude</dt>
                    <dd><?= e(format_date($tender['deadline'])) ?></dd>
                    <dt>Budžet</dt>
                    <dd><?= e(format_money($tender['budget'])) ?></dd>
                    <dt>Mesto</dt>
                    <dd class="mb-0"><?= e($tender['city']) ?></dd>
                </dl>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <h2 class="h6 text-muted text-uppercase">Naručilac</h2>
                <p class="fw-semibold mb-1"><?= e($tender['company_name']) ?></p>
                <p class="text-muted mb-0"><?= e($tender['company_city']) ?></p>
                <?php if ($tender['company_website'] !== null): ?>
                    <a href="<?= e($tender['company_website']) ?>" rel="noopener" target="_blank"><?= e($tender['company_website']) ?></a>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($canManage): ?>
            <div class="card border-primary">
                <div class="card-body d-grid gap-2">
                    <h2 class="h6 text-muted text-uppercase mb-1">Upravljanje</h2>
                    <a href="/tenders/<?= e($tender['id']) ?>/edit" class="btn btn-outline-primary">Izmeni</a>

                    <?php if ($tender['status'] === 'open'): ?>
                        <form method="post" action="/tenders/<?= e($tender['id']) ?>/close" class="d-grid"
                              onsubmit="return confirm('Zatvoriti tender? Posle toga se više ne primaju ponude.')">
                            <?= Csrf::field() ?>
                            <button type="submit" class="btn btn-outline-secondary">Zatvori tender</button>
                        </form>
                    <?php endif; ?>

                    <form method="post" action="/tenders/<?= e($tender['id']) ?>/delete" class="d-grid"
                          onsubmit="return confirm('Trajno obrisati tender? Ovo se ne može poništiti.')">
                        <?= Csrf::field() ?>
                        <button type="submit" class="btn btn-outline-danger">Obriši</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
