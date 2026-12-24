{{-- One dialog for every hotel on the page. The PMS opens in a new tab. --}}
<div class="modal fade" id="supportModal" tabindex="-1" aria-labelledby="supportModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content form-card p-0" style="border-radius:4px;" method="POST" action="#" target="_blank">
            @csrf
            <div class="modal-header" style="padding:14px 20px;"><h6 class="modal-title fw-bold" id="supportModalTitle">Login to PMS</h6><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body row g-3" style="padding:8px 20px 20px;">
                <p class="mb-0" style="font-size:13px; color:#64748b;">The hotel sees your name and this reason in its activity log.</p>
                <div class="col-12"><label class="form-label" for="supportReason">Reason *</label><input id="supportReason" name="reason" required minlength="5" maxlength="255" value="Support visit" class="form-control"></div>
            </div>
            <div class="modal-footer" style="padding:12px 20px;"><button type="submit" class="btn-add-primary" style="font-size:13px; height:36px; padding:0 18px; border-radius:4px;">Login to PMS</button></div>
        </form>
    </div>
</div>
<script>
    (() => {
        const box = document.getElementById('supportModal');
        box.addEventListener('show.bs.modal', (event) => {
            box.querySelector('form').action = event.relatedTarget.dataset.action;
            box.querySelector('.modal-title').textContent = 'Login to PMS: ' + event.relatedTarget.dataset.name;
        });
        box.querySelector('form').addEventListener('submit', () => bootstrap.Modal.getInstance(box)?.hide());
    })();
</script>
