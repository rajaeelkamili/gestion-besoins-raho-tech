<!-- views/components/modal-validation.php -->
<div class="modal fade" id="confirmationModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">Confirmation</h5>
                <button type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p id="modalMessage">
                    Êtes-vous sûr de vouloir effectuer cette action ?
                </p>
            </div>
            <div class="modal-footer">
                <button type="button"
                    class="btn btn-secondary"
                    data-bs-dismiss="modal">
                    Annuler
                </button>
                <button type="button"
                    class="btn btn-primary"
                    id="confirmBtn">
                    Confirmer
                </button>
            </div>
        </div>
    </div>
</div>