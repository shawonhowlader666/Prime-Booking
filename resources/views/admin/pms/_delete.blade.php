{{-- One dialog for every hotel on the page --}}
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content form-card p-0" style="border-radius:4px;" method="POST" action="#">
            @csrf @method('DELETE')
            <div class="modal-header" style="padding:14px 20px;"><h6 class="modal-title fw-bold" id="deleteModalTitle">Delete</h6><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body row g-3" style="padding:8px 20px 20px;">
                <p class="mb-0" style="font-size:13px; color:#64748b;">Its staff cannot sign in any more and the hotel leaves this list. Bills, guests and payments are kept, and you can put it back from "Deleted".</p>
                <div class="col-12"><label class="form-label" for="deleteCode">Write <strong id="deleteCodeText"></strong> to confirm *</label><input id="deleteCode" name="code" required maxlength="20" autocomplete="off" autocapitalize="characters" class="form-control"></div>
            </div>
            <div class="modal-footer" style="padding:12px 20px;"><button type="submit" class="btn btn-danger" style="font-size:13px; height:36px; padding:0 18px; border-radius:4px;">Delete</button></div>
        </form>
    </div>
</div>
<script>
    document.getElementById('deleteModal').addEventListener('show.bs.modal', function (event) {
        const d = event.relatedTarget.dataset;
        this.querySelector('form').action = d.action;
        this.querySelector('.modal-title').textContent = 'Delete: ' + d.name;
        document.getElementById('deleteCodeText').textContent = d.code;
        document.getElementById('deleteCode').value = '';
    });
</script>
