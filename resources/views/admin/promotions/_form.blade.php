{{-- Shared form partial for Create & Edit --}}

@if($errors->any())
<div class="admin-alert error mb-4" style="border-radius:4px; padding:12px 16px;">
    <ul class="mb-0 ps-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
</div>
@endif

<div class="row g-4">

    {{-- LEFT: Main content --}}
    <div class="col-lg-8">

        {{-- Content card --}}
        <div class="form-card mb-4" style="background:#ffffff; border:1px solid #e2e8f0; border-radius:4px; padding:20px;">
            <div class="border-bottom pb-2 mb-3" style="font-weight:700; font-size:14.5px; color:#0f172a;">
                <i class="fa-solid fa-pen-to-square me-2 text-primary"></i> Promotion Content
            </div>

            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label" style="font-size:12.5px; font-weight:600; color:#1e293b; margin-bottom:5px;">Title <span class="text-danger">*</span></label>
                    <input type="text" name="title" class="form-control @error('title') is-invalid @enderror"
                        value="{{ old('title', $promotion?->title) }}" placeholder="e.g. Last Minute Hotel Deals" required maxlength="100" style="font-size:13px; border-radius:4px; height:38px; padding:0 12px;">
                    @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label" style="font-size:12.5px; font-weight:600; color:#1e293b; margin-bottom:5px;">Subtitle</label>
                    <input type="text" name="subtitle" class="form-control"
                        value="{{ old('subtitle', $promotion?->subtitle) }}" placeholder="e.g. Book now & save" maxlength="150" style="font-size:13px; border-radius:4px; height:38px; padding:0 12px;">
                </div>

                <div class="col-md-6">
                    <label class="form-label" style="font-size:12.5px; font-weight:600; color:#1e293b; margin-bottom:5px;">Badge Text</label>
                    <input type="text" name="badge_text" class="form-control"
                        value="{{ old('badge_text', $promotion?->badge_text) }}" placeholder="e.g. LIMITED TIME" maxlength="50" style="font-size:13px; border-radius:4px; height:38px; padding:0 12px;">
                </div>

                <div class="col-md-6">
                    <label class="form-label" style="font-size:12.5px; font-weight:600; color:#1e293b; margin-bottom:5px;">Call-to-Action Text</label>
                    <input type="text" name="cta_text" class="form-control"
                        value="{{ old('cta_text', $promotion?->cta_text) }}" placeholder="e.g. Up to 40% OFF" maxlength="60" style="font-size:13px; border-radius:4px; height:38px; padding:0 12px;">
                </div>

                <div class="col-md-6">
                    <label class="form-label" style="font-size:12.5px; font-weight:600; color:#1e293b; margin-bottom:5px;">CTA Link (URL or /path)</label>
                    <input type="text" name="cta_link" class="form-control"
                        value="{{ old('cta_link', $promotion?->cta_link) }}" placeholder="/search?type=hotel or https://..." maxlength="300" style="font-size:13px; border-radius:4px; height:38px; padding:0 12px;">
                </div>

                <div class="col-md-6">
                    <label class="form-label" style="font-size:12.5px; font-weight:600; color:#1e293b; margin-bottom:5px;">Icon / Emoji</label>
                    <input type="text" name="icon" class="form-control"
                        value="{{ old('icon', $promotion?->icon) }}" placeholder="fa-solid fa-plane  or  🏨" maxlength="60" style="font-size:13px; border-radius:4px; height:38px; padding:0 12px;">
                </div>

                <div class="col-md-6">
                    <label class="form-label" style="font-size:12.5px; font-weight:600; color:#1e293b; margin-bottom:5px;">Image URL (optional background)</label>
                    <input type="url" name="image_url" class="form-control"
                        value="{{ old('image_url', $promotion?->image_url) }}" placeholder="https://...jpg" style="font-size:13px; border-radius:4px; height:38px; padding:0 12px;">
                </div>

                <div class="col-md-6">
                    <label class="form-label" style="font-size:12.5px; font-weight:600; color:#1e293b; margin-bottom:5px;">Home Card Layout</label>
                    <select name="layout" class="form-select" style="font-size:13px; border-radius:4px; height:38px; padding:0 12px;">
                        @foreach(\App\Models\Promotion::LAYOUTS as $lk => $lv)
                            <option value="{{ $lk }}" @selected(old('layout', $promotion?->layout ?? 'split') === $lk)>{{ $lv }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label" style="font-size:12.5px; font-weight:600; color:#1e293b; margin-bottom:5px;">Offer Line</label>
                    <input type="text" name="highlight" class="form-control"
                        value="{{ old('highlight', $promotion?->highlight) }}" placeholder="From [{min_price}]  ·  Up to {max_discount} OFF" maxlength="120" style="font-size:13px; border-radius:4px; height:38px; padding:0 12px;">
                    <small class="text-muted" style="font-size:11px;">[text] is shown large. Live values: {min_price} (uses Target City), {max_discount}, {package_count}. A token with no real value hides the line.</small>
                </div>

                <div class="col-md-6">
                    <label class="form-label" style="font-size:12.5px; font-weight:600; color:#1e293b; margin-bottom:5px;">Small Print</label>
                    <input type="text" name="fine_print" class="form-control"
                        value="{{ old('fine_print', $promotion?->fine_print) }}" placeholder="T&amp;Cs apply" maxlength="80" style="font-size:13px; border-radius:4px; height:38px; padding:0 12px;">
                </div>

                <div class="col-md-6">
                    <label class="form-label" style="font-size:12.5px; font-weight:600; color:#1e293b; margin-bottom:5px;">Badge Icon (Font Awesome)</label>
                    <input type="text" name="icon_secondary" class="form-control"
                        value="{{ old('icon_secondary', $promotion?->icon_secondary) }}" placeholder="fa-solid fa-globe" maxlength="60" style="font-size:13px; border-radius:4px; height:38px; padding:0 12px;">
                </div>

                <div class="col-12">
                    <label class="form-label" style="font-size:12.5px; font-weight:600; color:#1e293b; margin-bottom:5px;">Advanced Style (JSON, optional)</label>
                    <textarea name="extra" class="form-control font-monospace" rows="2" style="font-size:12px; border-radius:4px;" placeholder='{"highlight_size": 16, "badge_color": "#854d0e", "highlight_fallback": "Today&#39;s best prices"}'>{{ old('extra', $promotion?->extra ? json_encode($promotion->extra, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : '') }}</textarea>
                </div>
            </div>
        </div>

        {{-- Appearance card --}}
        <div class="form-card mb-4" style="background:#ffffff; border:1px solid #e2e8f0; border-radius:4px; padding:20px;">
            <div class="border-bottom pb-2 mb-3" style="font-weight:700; font-size:14.5px; color:#0f172a;">
                <i class="fa-solid fa-palette me-2 text-purple" style="color:#7367f0;"></i> Appearance &amp; Colors
            </div>

            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label" style="font-size:12.5px; font-weight:600; color:#1e293b; margin-bottom:5px;">Background Color <span class="text-danger">*</span></label>
                    <div class="d-flex gap-2 align-items-center">
                        <input type="color" name="bg_color" class="form-control form-control-color"
                            value="{{ old('bg_color', $promotion?->bg_color ?? '#1890ff') }}" style="height:38px; width:45px; border-radius:4px; cursor:pointer;">
                        <input type="text" id="bg_color_hex" class="form-control"
                            value="{{ old('bg_color', $promotion?->bg_color ?? '#1890ff') }}" oninput="document.querySelector('[name=bg_color]').value=this.value" style="font-size:12.5px; border-radius:4px; height:38px; padding:0 10px;">
                    </div>
                </div>

                <div class="col-md-4">
                    <label class="form-label" style="font-size:12.5px; font-weight:600; color:#1e293b; margin-bottom:5px;">Gradient End Color</label>
                    <div class="d-flex gap-2 align-items-center">
                        {{-- A saved promotion with no end colour is a solid card: the text box stays empty and
                             nothing is sent for the picker (a colour picker can never be empty by itself). --}}
                        @php $pbEndColour = old('bg_color_end', $promotion ? (string) $promotion->bg_color_end : '#096dd9'); @endphp
                        <input type="color" name="bg_color_end" class="form-control form-control-color"
                            value="{{ $pbEndColour !== '' ? $pbEndColour : old('bg_color', $promotion?->bg_color ?? '#1890ff') }}" style="height:38px; width:45px; border-radius:4px; cursor:pointer;">
                        <input type="text" id="bg_color_end_hex" class="form-control"
                            value="{{ $pbEndColour }}" oninput="if (this.value.trim() !== '') document.querySelector('[name=bg_color_end]').value=this.value" style="font-size:12.5px; border-radius:4px; height:38px; padding:0 10px;">
                    </div>
                    <small class="text-muted" style="font-size:11px; margin-top:3px; display:block;">Leave empty for solid color</small>
                </div>

                <div class="col-md-4">
                    <label class="form-label" style="font-size:12.5px; font-weight:600; color:#1e293b; margin-bottom:5px;">Text Color</label>
                    <div class="d-flex gap-2 align-items-center">
                        <input type="color" name="text_color" class="form-control form-control-color"
                            value="{{ old('text_color', $promotion?->text_color ?? '#ffffff') }}" style="height:38px; width:45px; border-radius:4px; cursor:pointer;">
                        <input type="text" class="form-control"
                            value="{{ old('text_color', $promotion?->text_color ?? '#ffffff') }}" oninput="document.querySelector('[name=text_color]').value=this.value" style="font-size:12.5px; border-radius:4px; height:38px; padding:0 10px;">
                    </div>
                </div>

                <div class="col-md-4">
                    <label class="form-label" style="font-size:12.5px; font-weight:600; color:#1e293b; margin-bottom:5px;">Badge Background</label>
                    <div class="d-flex gap-2 align-items-center">
                        <input type="color" name="badge_bg" class="form-control form-control-color"
                            value="{{ old('badge_bg', $promotion?->badge_bg ?? '#f5c518') }}" style="height:38px; width:45px; border-radius:4px; cursor:pointer;">
                        <input type="text" class="form-control"
                            value="{{ old('badge_bg', $promotion?->badge_bg ?? '#f5c518') }}" oninput="document.querySelector('[name=badge_bg]').value=this.value" style="font-size:12.5px; border-radius:4px; height:38px; padding:0 10px;">
                    </div>
                </div>

                <div class="col-12 mt-3">
                    <label class="form-label" style="font-size:12.5px; font-weight:600; color:#1e293b; margin-bottom:8px;">Live Preview</label>
                    <div id="promoPreview" style="
                        border-radius: 8px; padding: 16px 20px; display:flex; flex-direction:column;
                        align-items:flex-start; min-height:90px; max-width:320px; transition:all 0.3s;
                        background: linear-gradient(135deg, #1890ff, #096dd9); color:#fff;
                    ">
                        <span id="prev_badge" style="font-size:10px;background:#f5c518;color:#000;border-radius:4px;padding:2px 6px;margin-bottom:6px;font-weight:700;">BADGE</span>
                        <div id="prev_title" style="font-size:16px;font-weight:800;">Title Here</div>
                        <div id="prev_subtitle" style="font-size:12px;opacity:0.85;">Subtitle</div>
                        <div id="prev_cta" style="margin-top:8px;background:rgba(255,255,255,0.2);padding:3px 10px;border-radius:20px;font-size:12px;font-weight:600;">CTA Button</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Scheduling --}}
        <div class="form-card" style="background:#ffffff; border:1px solid #e2e8f0; border-radius:4px; padding:20px;">
            <div class="border-bottom pb-2 mb-3" style="font-weight:700; font-size:14.5px; color:#0f172a;">
                <i class="fa-solid fa-calendar me-2 text-success"></i> Schedule (Optional)
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" style="font-size:12.5px; font-weight:600; color:#1e293b; margin-bottom:5px;">Start Date</label>
                    <input type="datetime-local" name="starts_at" class="form-control"
                        value="{{ old('starts_at', $promotion?->starts_at?->format('Y-m-d\TH:i')) }}" style="font-size:13px; border-radius:4px; height:38px; padding:0 12px;">
                    <small class="text-muted" style="font-size:11px; margin-top:3px; display:block;">Leave empty = always active</small>
                </div>
                <div class="col-md-6">
                    <label class="form-label" style="font-size:12.5px; font-weight:600; color:#1e293b; margin-bottom:5px;">End Date</label>
                    <input type="datetime-local" name="ends_at" class="form-control"
                        value="{{ old('ends_at', $promotion?->ends_at?->format('Y-m-d\TH:i')) }}" style="font-size:13px; border-radius:4px; height:38px; padding:0 12px;">
                    <small class="text-muted" style="font-size:11px; margin-top:3px; display:block;">Leave empty = no expiry</small>
                </div>
            </div>
        </div>
    </div>

    {{-- RIGHT: Settings --}}
    <div class="col-lg-4">
        <div class="form-card mb-4" style="background:#ffffff; border:1px solid #e2e8f0; border-radius:4px; padding:20px;">
            <div class="border-bottom pb-2 mb-3" style="font-weight:700; font-size:14.5px; color:#0f172a;">
                <i class="fa-solid fa-sliders me-2 text-warning"></i> Settings
            </div>

            <div class="mb-3">
                <label class="form-label" style="font-size:12.5px; font-weight:600; color:#1e293b; margin-bottom:5px;">Promotion Type <span class="text-danger">*</span></label>
                <select name="type" class="form-select" required style="font-size:13px; border-radius:4px; height:38px; padding:0 12px;">
                    <option value="accommodation" @selected(old('type', $promotion?->type) == 'accommodation')>🏨 Accommodation</option>
                    <option value="flights"       @selected(old('type', $promotion?->type) == 'flights')>✈️ Flights</option>
                    <option value="activities"    @selected(old('type', $promotion?->type) == 'activities')>🎯 Activities</option>
                    <option value="destination"   @selected(old('type', $promotion?->type) == 'destination')>🗺️ Destination</option>
                    <option value="general"       @selected(old('type', $promotion?->type) == 'general')>📢 General</option>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label" style="font-size:12.5px; font-weight:600; color:#1e293b; margin-bottom:5px;">Target Property Type</label>
                <input type="text" name="target_type" class="form-control"
                    value="{{ old('target_type', $promotion?->target_type) }}" placeholder="hotel, resort, houseboat…" style="font-size:13px; border-radius:4px; height:38px; padding:0 12px;">
            </div>

            <div class="mb-3">
                <label class="form-label" style="font-size:12.5px; font-weight:600; color:#1e293b; margin-bottom:5px;">Target City</label>
                <input type="text" name="target_city" class="form-control"
                    value="{{ old('target_city', $promotion?->target_city) }}" placeholder="Cox's Bazar, Dhaka…" style="font-size:13px; border-radius:4px; height:38px; padding:0 12px;">
            </div>

            <div class="mb-3">
                <label class="form-label" style="font-size:12.5px; font-weight:600; color:#1e293b; margin-bottom:5px;">Sort Order</label>
                <input type="number" name="sort_order" class="form-control"
                    value="{{ old('sort_order', $promotion?->sort_order ?? 0) }}" min="0" max="999" style="font-size:13px; border-radius:4px; height:38px; padding:0 12px;">
                <small class="text-muted" style="font-size:11px; margin-top:3px; display:block;">Lower = appears first</small>
            </div>

            <div class="p-3 bg-light border d-flex flex-column gap-2.5 mt-3" style="border-radius:4px;">
                <div class="form-check form-switch mb-0 d-flex align-items-center gap-2">
                    {{-- An unticked box sends nothing; the 0 makes "switched off" reach the server. --}}
                    <input type="hidden" name="is_active" value="0">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active"
                        {{ old('is_active', $promotion?->is_active ?? true) ? 'checked' : '' }} style="cursor:pointer; margin-top:0;">
                    <label class="form-check-label fw-bold text-dark mb-0" for="is_active" style="font-size:12.5px; cursor:pointer;">
                        <i class="fa-solid fa-toggle-on me-1 text-success"></i> Active (visible on site)
                    </label>
                </div>
                <div class="form-check form-switch mb-0 d-flex align-items-center gap-2">
                    <input type="hidden" name="is_featured" value="0">
                    <input class="form-check-input" type="checkbox" name="is_featured" value="1" id="is_featured"
                        {{ old('is_featured', $promotion?->is_featured ?? false) ? 'checked' : '' }} style="cursor:pointer; margin-top:0;">
                    <label class="form-check-label fw-bold text-warning mb-0" for="is_featured" style="font-size:12.5px; cursor:pointer;">
                        <i class="fa-solid fa-star me-1" style="color:#f5c518;"></i> Featured (pinned to top)
                    </label>
                </div>
            </div>
        </div>

        {{-- Quick color presets --}}
        <div class="form-card" style="background:#ffffff; border:1px solid #e2e8f0; border-radius:4px; padding:20px;">
            <div class="border-bottom pb-2 mb-3" style="font-weight:700; font-size:14.5px; color:#0f172a;">
                <i class="fa-solid fa-swatchbook me-2 text-info"></i> Color Presets
            </div>
            <div class="d-flex flex-wrap gap-2 mt-2">
                @php
                    $presets = [
                        ['name'=>'Blue',    'start'=>'#0ea5e9','end'=>'#0284c7'],
                        ['name'=>'Purple',  'start'=>'#7c3aed','end'=>'#4f46e5'],
                        ['name'=>'Green',   'start'=>'#059669','end'=>'#047857'],
                        ['name'=>'Orange',  'start'=>'#f97316','end'=>'#ea580c'],
                        ['name'=>'Red',     'start'=>'#dc2626','end'=>'#b91c1c'],
                        ['name'=>'Pink',    'start'=>'#db2777','end'=>'#be185d'],
                        ['name'=>'Teal',    'start'=>'#0d9488','end'=>'#0f766e'],
                        ['name'=>'Indigo',  'start'=>'#4f46e5','end'=>'#3730a3'],
                    ];
                @endphp
                @foreach($presets as $p)
                <button type="button"
                    onclick="applyPreset('{{ $p['start'] }}','{{ $p['end'] }}')"
                    title="{{ $p['name'] }}"
                    style="width:36px;height:36px;border-radius:4px;border:2px solid rgba(0,0,0,0.1);cursor:pointer;
                           background:linear-gradient(135deg,{{ $p['start'] }},{{ $p['end'] }});">
                </button>
                @endforeach
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
const inputs = {
    title:     document.querySelector('[name=title]'),
    subtitle:  document.querySelector('[name=subtitle]'),
    badge_text:document.querySelector('[name=badge_text]'),
    cta_text:  document.querySelector('[name=cta_text]'),
    bg_color:  document.querySelector('[name=bg_color]'),
    bg_color_end: document.querySelector('[name=bg_color_end]'),
    text_color:document.querySelector('[name=text_color]'),
    badge_bg:  document.querySelector('[name=badge_bg]'),
};

function updatePreview() {
    const preview = document.getElementById('promoPreview');
    if (!preview) return;
    const bg = inputs.bg_color?.value || '#1890ff';
    const endHex = document.getElementById('bg_color_end_hex');
    const bgEnd = endHex && endHex.value.trim() === '' ? '' : inputs.bg_color_end?.value;
    const tc = inputs.text_color?.value || '#fff';
    const bb = inputs.badge_bg?.value || '#f5c518';

    preview.style.background = bgEnd
        ? `linear-gradient(135deg, ${bg}, ${bgEnd})`
        : bg;
    preview.style.color = tc;

    document.getElementById('prev_badge').style.background  = bb;
    document.getElementById('prev_badge').textContent  = inputs.badge_text?.value || 'BADGE';
    document.getElementById('prev_title').textContent  = inputs.title?.value      || 'Title';
    document.getElementById('prev_subtitle').textContent = inputs.subtitle?.value || 'Subtitle';
    document.getElementById('prev_cta').textContent   = inputs.cta_text?.value   || 'CTA Button';
}

Object.values(inputs).forEach(i => i?.addEventListener('input', updatePreview));
document.addEventListener('DOMContentLoaded', updatePreview);

// Each colour has a picker and a text box: keep the text box in step with the picker.
['bg_color', 'bg_color_end', 'text_color', 'badge_bg'].forEach(name => {
    const picker = inputs[name];
    const text = picker?.parentElement?.querySelector('input[type=text]');
    if (picker && text) picker.addEventListener('input', () => { text.value = picker.value; });
});
(function () {
    const endHex = document.getElementById('bg_color_end_hex');
    if (!endHex) return;
    endHex.addEventListener('input', updatePreview);
    // Empty end colour = solid card: send an empty value instead of the picker's colour.
    endHex.form?.addEventListener('submit', () => {
        if (endHex.value.trim() !== '' || !inputs.bg_color_end) return;
        inputs.bg_color_end.disabled = true;
        const empty = document.createElement('input');
        empty.type = 'hidden'; empty.name = 'bg_color_end'; empty.value = '';
        endHex.form.appendChild(empty);
    });
})();

function applyPreset(start, end) {
    if (inputs.bg_color) inputs.bg_color.value = start;
    if (inputs.bg_color_end) inputs.bg_color_end.value = end;
    ['bg_color', 'bg_color_end'].forEach(name => {
        const text = inputs[name]?.parentElement?.querySelector('input[type=text]');
        if (text) text.value = inputs[name].value;
    });
    updatePreview();
}
</script>
@endpush
