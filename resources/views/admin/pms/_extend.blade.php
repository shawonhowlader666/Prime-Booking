{{-- One dialog for every hotel on the page. It sends the date itself, so pressing twice cannot add time twice. --}}
<div class="modal fade" id="extendModal" tabindex="-1" aria-labelledby="extendModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content form-card p-0" style="border-radius:4px;" method="POST" action="#">
            @csrf
            <div class="modal-header" style="padding:14px 20px;"><h6 class="modal-title fw-bold" id="extendModalTitle">Change end date</h6><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body row g-3" style="padding:8px 20px 20px;">
                <p class="mb-0" style="font-size:13px; color:#64748b;">Now valid until <strong id="extendNow"></strong>. The hotel can work until the end of the day you choose, and is locked after it.</p>
                <div class="col-12 d-flex gap-2 flex-wrap">
                    @foreach(['3 days' => [0, 3], '7 days' => [0, 7], '15 days' => [0, 15], '1 month' => [1, 0], '3 months' => [3, 0], '6 months' => [6, 0], '1 year' => [12, 0]] as $label => [$months, $days])
                        <button type="button" class="btn-table-action" data-months="{{ $months }}" data-days="{{ $days }}">+ {{ $label }}</button>
                    @endforeach
                </div>
                <div class="col-6"><label class="form-label" for="extendDate">New end date *</label><input id="extendDate" type="date" name="expires_on" min="{{ site_today() }}" required class="form-control"></div>
                <div class="col-6"><label class="form-label" for="extendReason">Reason *</label><input id="extendReason" name="reason" required minlength="3" maxlength="150" class="form-control" placeholder="Example: will pay on Sunday"></div>
                <p class="mb-0" style="font-size:12px; color:#64748b;">Money received? Use Record payment on the hotel's page instead, so it is in the payment list.</p>
            </div>
            <div class="modal-footer" style="padding:12px 20px;"><button type="submit" class="btn-add-primary" style="font-size:13px; height:36px; padding:0 18px; border-radius:4px;">Save</button></div>
        </form>
    </div>
</div>
<script>
    (() => {
        const box = document.getElementById('extendModal'), date = document.getElementById('extendDate'), today = @json(site_today());
        let from = today;
        box.addEventListener('show.bs.modal', (event) => {
            const d = event.relatedTarget.dataset;
            from = d.until && d.until > today ? d.until : today; // time that has passed is not sold again
            box.querySelector('form').action = d.action;
            box.querySelector('.modal-title').textContent = 'Change end date: ' + d.name;
            document.getElementById('extendNow').textContent = d.until || 'no end date';
            date.value = d.until > today ? d.until : '';
        });
        box.querySelectorAll('[data-months]').forEach((button) => button.addEventListener('click', () => { date.value = window.pmsAddTime(from, +button.dataset.months, +button.dataset.days); }));
    })();
</script>
