{{-- Used by the member page and by Admin → Trip Board → Edit. Needs $trip, $limits, $action, $back. --}}
@php
    $editing = $trip->exists;
    $local   = fn ($date) => $date?->timezone(site_tz())->format('Y-m-d\TH:i');
    $images  = $editing ? $trip->media->where('kind', 'image') : collect();
    $other   = $editing ? $trip->media->whereIn('kind', ['video', 'voice']) : collect();
@endphp

    <form method="post" enctype="multipart/form-data" id="tbForm" action="{{ $action }}">
        @csrf
        <section class="tb-panel"><h2>{{ __('The trip') }}</h2>
            <div class="tb-grid">
                <div class="full"><label for="title">{{ __('Title') }}</label><input class="tb-input" id="title" name="title" maxlength="150" required value="{{ old('title', $trip->title) }}" placeholder="{{ __('Tanguar Haor by houseboat, 2 days') }}"></div>
                <div><label for="type">{{ __('Type') }}</label><select class="tb-input" id="type" name="type">@foreach(\App\Models\TripPost::TYPES as $key => $type)<option value="{{ $key }}" @selected(old('type', $trip->type) === $key)>{{ __($type['label']) }}</option>@endforeach</select></div>
                <div><label for="meeting_point">{{ __('Meeting point (optional)') }}</label><input class="tb-input" id="meeting_point" name="meeting_point" data-places="{{ route('geo.places') }}" maxlength="200" value="{{ old('meeting_point', $trip->meeting_point) }}" placeholder="{{ __('Sadarghat, Dhaka') }}"></div>
                <div><label for="from_place">{{ __('Leaving from') }}</label><input class="tb-input" id="from_place" name="from_place" data-places="{{ route('geo.places') }}" maxlength="100" required value="{{ old('from_place', $trip->from_place) }}"></div>
                <div><label for="destination">{{ __('Going to') }}</label><input class="tb-input" id="destination" name="destination" data-places="{{ route('geo.places') }}" maxlength="100" required value="{{ old('destination', $trip->destination) }}"></div>
                <div><label for="departs_at">{{ __('Departure') }}</label><input class="tb-input" id="departs_at" type="datetime-local" name="departs_at" required value="{{ old('departs_at', $local($trip->departs_at)) }}"></div>
                <div><label for="returns_at">{{ __('Return (optional)') }}</label><input class="tb-input" id="returns_at" type="datetime-local" name="returns_at" value="{{ old('returns_at', $local($trip->returns_at)) }}"></div>
                <div class="full"><label for="description">{{ __('Details') }}</label><textarea class="tb-input" id="description" name="description" rows="6" minlength="20" maxlength="5000" required placeholder="{{ __('Plan, stay, food, rules, what to bring') }}">{{ old('description', $trip->description) }}</textarea>
                    <p class="tb-help">{{ __('Do not write a phone number or link here. Passengers get your number after their seats are confirmed.') }}</p></div>
                <div class="full"><label for="inclusions">{{ __('What is included (separate with commas)') }}</label><input class="tb-input" id="inclusions" name="inclusions" maxlength="1000" value="{{ old('inclusions', implode(', ', $trip->inclusions ?? [])) }}" placeholder="{{ __('Cabin, meals, life jacket, guide') }}"></div>
            </div>
        </section>

        <section class="tb-panel"><h2>{{ __('Seats and price') }}</h2>
            <div class="tb-grid">
                <div><label for="seats_total">{{ __('Total seats for sale') }}</label><input class="tb-input" id="seats_total" type="number" name="seats_total" min="{{ max(1, (int) $trip->seats_booked) }}" max="500" required value="{{ old('seats_total', $trip->seats_total) }}"></div>
                <div><label for="price_per_seat">{{ __('Price per seat (৳)') }}</label><input class="tb-input" id="price_per_seat" type="number" name="price_per_seat" min="10" max="500000" step="0.01" required value="{{ old('price_per_seat', $trip->price_per_seat) }}"></div>
                <div><label for="discount_percent">{{ __('Your discount (%)') }}</label><input class="tb-input" id="discount_percent" type="number" name="discount_percent" min="0" max="90" step="0.01" value="{{ old('discount_percent', $trip->discount_percent) }}"></div>
                <div><label for="contact_phone">{{ __('Your phone') }}</label><input class="tb-input" id="contact_phone" type="tel" name="contact_phone" maxlength="20" required value="{{ old('contact_phone', $trip->contact_phone) }}"></div>
            </div>
        </section>

        <section class="tb-panel"><h2>{{ __('Photos, video and voice') }}</h2>
            @if($images->isNotEmpty() || $other->isNotEmpty())
                <p class="tb-help" style="margin:0;">{{ __('Tick a file to remove it.') }}</p>
                <div class="tb-thumbs" style="margin-bottom:18px;">
                    @foreach($images as $m)<label><img src="{{ $m->url }}" alt=""><input type="checkbox" name="remove_media[]" value="{{ $m->id }}"> {{ __('Remove') }}</label>@endforeach
                    @foreach($other as $m)<label><span class="file"><i class="fa-solid {{ $m->kind === 'video' ? 'fa-film' : 'fa-microphone' }}"></i></span><input type="checkbox" name="remove_media[]" value="{{ $m->id }}"> {{ $m->kind === 'video' ? __('Remove video') : __('Remove voice') }}</label>@endforeach
                </div>
            @endif
            <div class="tb-grid">
                <div><label for="banner">{{ __('Banner image') }}</label><input class="tb-input" id="banner" type="file" name="banner" accept="image/jpeg,image/png,image/webp" data-max="{{ $limits['image'] }}"><p class="tb-help">{{ __('Wide picture, up to :size MB', ['size' => $limits['image']]) }}</p></div>
                <div><label for="images">{{ __('Photos') }}</label><input class="tb-input" id="images" type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp" data-max="{{ $limits['image'] }}"><p class="tb-help">{{ __('Up to :count photos, :size MB each', ['count' => \App\Http\Controllers\Trips\TripPostController::MAX_IMAGES, 'size' => $limits['image']]) }}</p></div>
                <div><label for="video">{{ __('Video') }}</label><input class="tb-input" id="video" type="file" name="video" accept="video/mp4,video/webm,video/quicktime" data-max="{{ $limits['video'] }}"><p class="tb-help">{{ __('MP4, up to :size MB', ['size' => $limits['video']]) }}</p></div>
                <div><label for="video_url">{{ __('Or a YouTube link') }}</label><input class="tb-input" id="video_url" type="url" name="video_url" maxlength="250" value="{{ old('video_url', $trip->video_url) }}" placeholder="https://youtu.be/..."></div>
                <div class="full"><label for="voice">{{ __('Voice message') }}</label>
                    <div class="tb-rec">
                        <button type="button" class="tb-btn tb-btn-dark tb-btn-sm" id="tbRec" data-start="{{ __('Record') }}" data-stop="{{ __('Stop') }}" hidden><i class="fa-solid fa-microphone"></i> <span>{{ __('Record') }}</span></button>
                        <input class="tb-input" style="width:auto; flex:1 1 220px;" id="voice" type="file" name="voice" accept="audio/*" data-max="{{ $limits['voice'] }}">
                        <span class="tb-rec-time" id="tbRecTime" role="timer" hidden>0:00 / 3:00</span>
                        <audio id="tbRecPlay" controls hidden></audio>
                        <button type="button" class="tb-btn tb-btn-red tb-btn-sm" id="tbRecDel" hidden><i class="fa-solid fa-trash"></i> {{ __('Delete recording') }}</button>
                    </div>
                    <p class="tb-help" id="tbRecMsg" aria-live="polite">{{ __('Tell people about the trip in your own voice. Up to 3 minutes.') }}</p></div>
            </div>
            <p class="tb-err" id="tbFileErr" role="alert" hidden></p>
        </section>
        <button class="tb-btn tb-btn-main" id="tbSend" style="min-width:200px;">{{ $editing ? __('Save changes') : __('Send trip') }}</button>
        <a class="tb-btn tb-btn-line" href="{{ $back }}">{{ __('Cancel') }}</a>
    </form>
<script>
(function () {
    const form = document.getElementById('tbForm'), err = document.getElementById('tbFileErr'), send = document.getElementById('tbSend');
    const tooBig = @json(__('is larger than')), denied = @json(__('The microphone is not available. You can choose a file instead.'));
    // Say it before a long upload, not after.
    form.addEventListener('submit', function (e) {
        for (const input of form.querySelectorAll('input[type=file][data-max]')) {
            for (const file of input.files) {
                if (file.size > input.dataset.max * 1048576) {
                    e.preventDefault();
                    err.textContent = file.name + ' ' + tooBig + ' ' + input.dataset.max + ' MB';
                    err.hidden = false;
                    input.focus();
                    return;
                }
            }
        }
        send.disabled = true;
    });
    window.addEventListener('pageshow', () => { send.disabled = false; });

    const button = document.getElementById('tbRec'), voice = document.getElementById('voice'), play = document.getElementById('tbRecPlay'), msg = document.getElementById('tbRecMsg'), time = document.getElementById('tbRecTime'), del = document.getElementById('tbRecDel');
    const listen = (file) => { if (play.src) URL.revokeObjectURL(play.src); play.hidden = del.hidden = !file; if (file) play.src = URL.createObjectURL(file); else play.removeAttribute('src'); };
    voice.addEventListener('change', () => listen(voice.files[0]));
    del.addEventListener('click', () => { voice.value = ''; listen(null); });
    if (!navigator.mediaDevices || !window.MediaRecorder || !window.DataTransfer) return;
    button.hidden = false;
    let recorder = null, timer = null, clock = null, busy = false;
    const label = button.querySelector('span');
    button.addEventListener('click', async function () {
        if (recorder && recorder.state === 'recording') { recorder.stop(); return; }
        if (busy) return; // the browser is still asking for permission
        busy = true;
        try {
            const stream = await navigator.mediaDevices.getUserMedia({audio: true});
            const parts = [];
            recorder = new MediaRecorder(stream);
            recorder.ondataavailable = (e) => parts.push(e.data);
            recorder.onstop = function () {
                clearTimeout(timer); clearInterval(clock);
                time.hidden = true; send.disabled = false; button.classList.remove('rec');
                stream.getTracks().forEach((t) => t.stop());
                label.textContent = button.dataset.start;
                const type = (recorder.mimeType || 'audio/webm').split(';')[0], blob = new Blob(parts, {type});
                const files = new DataTransfer();
                files.items.add(new File([blob], 'voice.' + (type.includes('mp4') ? 'm4a' : type.includes('ogg') ? 'ogg' : 'webm'), {type}));
                voice.files = files.files;
                listen(blob);
            };
            recorder.start();
            label.textContent = button.dataset.stop; button.classList.add('rec');
            listen(null); send.disabled = true; // a half-made recording cannot be sent
            const began = Date.now(), tick = () => { const s = Math.min(180, Math.floor((Date.now() - began) / 1000)); time.textContent = Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0') + ' / 3:00'; };
            tick(); time.hidden = false; clock = setInterval(tick, 500);
            timer = setTimeout(() => recorder.state === 'recording' && recorder.stop(), 180000);
        } catch (e) { msg.textContent = denied; } finally { busy = false; }
    });
})();
</script>
