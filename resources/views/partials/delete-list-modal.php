<div class="modal fade" id="tfDeleteListModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content tf-modal">
            <form id="tfDeleteListForm">
                <input type="hidden" id="dlmListId" value="">
                <div class="modal-header border-bottom tf-divider">
                    <h5 class="modal-title fs-6 fw-bold">Delete List</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="small mb-3">
                        You are deleting <strong id="dlmListName"></strong>.
                        <span id="dlmTaskCountNote" class="text-muted"></span>
                    </p>
                    <div id="dlmOptions">
                        <div class="form-check p-3 rounded-3 tf-surface-subtle mb-2">
                            <input class="form-check-input ms-0 me-2" type="radio" name="dlm_action" id="dlmActionMove" value="move" checked>
                            <label class="form-check-label small fw-medium" for="dlmActionMove">
                                Move tasks to another list
                            </label>
                            <div class="mt-2 ps-4">
                                <select id="dlmTargetList" class="form-select form-select-sm">
                                    <option value="">No List (Unlisted)</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-check p-3 rounded-3 tf-surface-subtle border border-danger-subtle">
                            <input class="form-check-input ms-0 me-2" type="radio" name="dlm_action" id="dlmActionDelete" value="delete">
                            <label class="form-check-label small fw-medium text-danger" for="dlmActionDelete">
                                Permanently delete all tasks in this list
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top tf-divider">
                    <button type="button" class="btn btn-light btn-sm rounded-3 px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger btn-sm rounded-3 px-3 fw-medium" id="dlmConfirmBtn">Delete List</button>
                </div>
            </form>
        </div>
    </div>
</div>
