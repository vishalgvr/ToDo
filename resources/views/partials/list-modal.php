<div class="modal fade" id="tfListModal" tabindex="-1" aria-labelledby="tfListModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content tf-modal">
            <form id="tfListModalForm">
                <input type="hidden" id="lmListId" value="">
                <div class="modal-header border-bottom tf-divider">
                    <h5 class="modal-title fs-6 fw-bold" id="tfListModalTitle">New List</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="lmName" class="form-label small fw-medium">List Name</label>
                        <input type="text" id="lmName" name="name" class="form-control" placeholder="e.g. Work, Marketing" required maxlength="100">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-medium">Color</label>
                        <div class="d-flex flex-wrap gap-2" id="lmColorSwatches">
                            <?php foreach (['#0C383B', '#2563EB', '#0D9488', '#7C3AED', '#DC2626', '#D97706', '#059669', '#DB2777', '#475569'] as $hex): ?>
                                <button type="button" class="tf-color-swatch <?= $hex === '#0C383B' ? 'selected' : '' ?>" style="background-color: <?= $hex ?>;" data-color="<?= $hex ?>" aria-label="Color <?= $hex ?>"></button>
                            <?php endforeach; ?>
                        </div>
                        <input type="hidden" id="lmColor" name="color" value="#0C383B">
                    </div>
                    <div>
                        <label for="lmIcon" class="form-label small fw-medium">Icon</label>
                        <select id="lmIcon" name="icon" class="form-select form-select-sm">
                            <option value="bi-list-task">Checklist</option>
                            <option value="bi-briefcase">Work / Briefcase</option>
                            <option value="bi-megaphone">Marketing</option>
                            <option value="bi-person">Personal</option>
                            <option value="bi-rocket-takeoff">Projects</option>
                            <option value="bi-kanban">Board / Business</option>
                            <option value="bi-people">Meetings</option>
                            <option value="bi-telephone">Follow-ups</option>
                            <option value="bi-cart">Shopping</option>
                            <option value="bi-bookmark">Saved</option>
                            <option value="bi-lightning">Quick Wins</option>
                            <option value="bi-heart">Health</option>
                            <option value="bi-folder">Folder</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-top tf-divider">
                    <button type="button" class="btn btn-light btn-sm rounded-3 px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-teal btn-sm rounded-3 px-3 fw-medium" id="lmSubmitBtn">Save List</button>
                </div>
            </form>
        </div>
    </div>
</div>
