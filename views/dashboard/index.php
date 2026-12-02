<?php
/** @var array<string, mixed> $company */
/** @var list<array<string, mixed>> $tenders */
?>
<div class="d-flex align-items-center mb-3">
    <h1 class="h3 mb-0 flex-grow-1"><?= e($company['name']) ?></h1>
    <a href="/tenders/create" class="btn btn-primary">+ Novi tender</a>
</div>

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
                        <dd class="mb-0"><a href="<?= e($company['website']) ?>" rel="noopener" target="_blank"><?= e($company['website']) ?></a></dd>
                    <?php endif; ?>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                <h2 class="h5">Moji tenderi <span class="text-muted fw-normal">(<?= count($tenders) ?>)</span></h2>

                <?php if ($tenders === []): ?>
                    <p class="text-muted mb-0">
                        Još niste objavili nijedan tender. <a href="/tenders/create">Objavite prvi</a>.
                    </p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                            <tr>
                                <th>Naslov</th>
                                <th>Kategorija</th>
                                <th>Rok</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($tenders as $tender): ?>
                                <tr>
                                    <td><a href="/tenders/<?= e($tender['id']) ?>"><?= e($tender['title']) ?></a></td>
                                    <td class="text-muted"><?= e($tender['category_name']) ?></td>
                                    <td class="text-nowrap"><?= e(format_date($tender['deadline'])) ?></td>
                                    <td><?= tender_badge($tender) ?></td>
                                    <td class="text-end">
                                        <a href="/tenders/<?= e($tender['id']) ?>/edit" class="btn btn-sm btn-outline-primary">Izmeni</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
