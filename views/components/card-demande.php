<!-- views/components/card-demande.php -->
<div class="card h-100 border-0 shadow-sm border-start border-4 border-<?= $d->statut === 'validee'
                                                                            ? 'success'
                                                                            : ($d->statut === 'rejetee' ? 'danger' : 'warning') ?>">
    <div class="card-body">
        <div class="d-flex justify-content-between mb-2">
            <span class="badge" style="background:<?= $d->typeBesoinCouleur ?>">
                <?= htmlspecialchars($d->typeBesoinLibelle) ?>
            </span>
            <small class="text-muted">
                <?= date('d/m', strtotime($d->createdAt)) ?>
            </small>
        </div>
        <h5 class="card-title text-truncate">
            <?= html_entity_decode($d->titre, ENT_QUOTES) ?>
        </h5>
        <p class="card-text small text-muted">
            <?= htmlspecialchars(substr($d->description, 0, 60)) ?>...
        </p>
        <a href="detail-demande.php?id=<?= $d->id ?>"
            class="btn btn-sm btn-outline-primary stretched-link">
            Voir
        </a>
    </div>
</div>