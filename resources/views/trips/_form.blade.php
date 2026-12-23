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
                    @foreach($other as $m)<label><span class="file"><i class="fa-solid {{ $m->kind === 'video' ? 'fa-film' : 'fa-microphone' }}"></i></span><input type="checkbox" name="remove_media[]" value="{{ $m->id }}" @if($m->kind === 'voice') data-voice-old @endif> {{ $m->kind === 'video' ? __('Remove video') : __('Remove voice') }}</label>@endforeach
                </div>
                @if($other->contains('kind', 'voice'))<div style="margin:-6px 0 18px;"><x-trips.voice :clips="$other->where('kind', 'voice')" /></div>@endif
            @endif
            <div class="tb-grid">
                <div><label for="banner">{{ __('Banner image') }}</label><input class="tb-input" id="banner" type="file" name="banner" accept="image/jpeg,image/png,image/webp" data-max="{{ $limits['image'] }}"><p class="tb-help">{{ __('Wide picture, up to :size MB', ['size' => $limits['image']]) }}</p></div>
                <div><label for="images">{{ __('Photos') }}</label><input class="tb-input" id="images" type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp" data-max="{{ $limits['image'] }}"><p class="tb-help">{{ __('Up to :count photos, :size MB each', ['count' => \App\Http\Controllers\Trips\TripPostController::MAX_IMAGES, 'size' => $limits['image']]) }}</p></div>
                <div><label for="video">{{ __('Video') }}</label><input class="tb-input" id="video" type="file" name="video" accept="video/mp4,video/webm,video/quicktime" data-max="{{ $limits['video'] }}"><p class="tb-help">{{ __('MP4, up to :size MB', ['size' => $limits['video']]) }}</p></div>
                <div><label for="video_url">{{ __('Or a YouTube link') }}</label><input class="tb-input" id="video_url" type="url" name="video_url" maxlength="250" value="{{ old('video_url', $trip->video_url) }}" placeholder="https://youtu.be/..."></div>
                <div class="full"><label for="voices">{{ __('Voice messages') }}</label>
                    <div class="tb-recbox">
                        <div class="tb-rec">
                            <button type="button" class="tb-btn tb-btn-red" id="tbRec" data-start="{{ __('Record') }}" data-stop="{{ __('Stop') }}" hidden><i class="fa-solid fa-microphone"></i> <span>{{ __('Record') }}</span></button>
                            <span class="tb-rec-time" id="tbRecTime" role="timer" hidden>0:00 / 3:00</span>
                            <button type="button" class="tb-btn tb-btn-line" id="tbPick"><i class="fa-solid fa-upload"></i> {{ __('Choose audio files') }}</button>
                            <input id="voices" type="file" name="voices[]" multiple accept="audio/*" data-max="{{ $limits['voice'] }}" tabindex="-1" class="tb-hide">
                        </div>
                        <div id="tbClips" data-max="{{ \App\Http\Controllers\Trips\TripPostController::MAX_VOICES }}" data-kept="{{ $other->where('kind', 'voice')->count() }}" aria-live="polite"></div>
                        <template id="tbClip">
                            <div class="tb-clip"><span class="vc-pill"></span>
                                <div class="vc-player">
                                    <button type="button" class="vc-play" data-play="{{ __('Play') }}" data-pause="{{ __('Pause') }}"><i class="fa-solid fa-play" aria-hidden="true"></i></button>
                                    <input type="range" class="vc-bar" min="0" max="100" step="0.1" value="0" aria-label="{{ __('Position in the clip') }}">
                                    <span class="vc-time">0:00</span><audio preload="metadata"></audio>
                                </div>
                                <button type="button" class="tb-clip-del" aria-label="{{ __('Delete recording') }}"><i class="fa-solid fa-trash"></i></button>
                            </div>
                        </template>
                        <p class="tb-help" id="tbRecMsg" role="status">{{ __('Tell people about the trip in your own voice. Up to :count clips, 3 minutes each.', ['count' => \App\Http\Controllers\Trips\TripPostController::MAX_VOICES]) }}</p>
                    </div></div>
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

    // Voice clips: each recording or chosen file joins the list; the list is what the file input sends.
    const button = document.getElementById('tbRec'), input = document.getElementById('voices'), list = document.getElementById('tbClips'), msg = document.getElementById('tbRecMsg'), time = document.getElementById('tbRecTime');
    const clipName = @json(__('Clip :n')), full = @json(__('A trip can have at most :count voice clips.', ['count' => \App\Http\Controllers\Trips\TripPostController::MAX_VOICES]));
    const pick = document.getElementById('tbPick');
    pick.addEventListener('click', () => input.click());
    if (!window.DataTransfer) return;
    let clips = [];
    const kept = () => list.dataset.kept - form.querySelectorAll('input[data-voice-old]:checked').length;
    const room = () => list.dataset.max - kept() - clips.length;
    function draw() {
        const files = new DataTransfer();
        list.querySelectorAll('audio').forEach((a) => { a.pause(); URL.revokeObjectURL(a.src); });
        list.textContent = '';
        clips.forEach((file, i) => {
            files.items.add(file);
            const row = document.getElementById('tbClip').content.cloneNode(true).firstElementChild;
            row.querySelector('.vc-pill').textContent = clipName.replace(':n', i + 1);
            row.querySelector('.vc-pill').classList.add('c' + i % 5);
            row.querySelector('audio').src = URL.createObjectURL(file);
            row.querySelector('.tb-clip-del').addEventListener('click', () => { clips.splice(i, 1); draw(); button.focus(); });
            list.append(row);
            if (window.voiceClips) window.voiceClips(row);
        });
        input.files = files.files;
    }
    const add = (files) => { if (files.length > room()) msg.textContent = full; clips = clips.concat([...files].slice(0, Math.max(0, room()))); draw(); };
    input.addEventListener('change', () => add([...input.files]));

    if (!navigator.mediaDevices || !window.MediaRecorder) return;
    button.hidden = false;
    let recorder = null, timer = null, clock = null, busy = false;
    const label = button.querySelector('span');
    button.addEventListener('click', async function () {
        if (recorder && recorder.state === 'recording') { recorder.stop(); return; }
        if (busy) return; // the browser is still asking for permission
        if (room() < 1) { msg.textContent = full; return; }
        busy = true;
        try {
            const stream = await navigator.mediaDevices.getUserMedia({audio: true}), parts = [];
            document.querySelectorAll('audio').forEach((a) => a.pause());
            recorder = new MediaRecorder(stream);
            recorder.ondataavailable = (e) => parts.push(e.data);
            recorder.onstop = function () {
                clearTimeout(timer); clearInterval(clock);
                time.hidden = true; send.disabled = pick.disabled = false; button.classList.remove('rec');
                stream.getTracks().forEach((t) => t.stop());
                label.textContent = button.dataset.start;
                const type = (recorder.mimeType || 'audio/webm').split(';')[0];
                add([new File(parts, 'voice.' + (type.includes('mp4') ? 'm4a' : type.includes('ogg') ? 'ogg' : 'webm'), {type})]);
            };
            recorder.start();
            label.textContent = button.dataset.stop; button.classList.add('rec');
            send.disabled = pick.disabled = true; // a half-made recording cannot be sent
            const began = Date.now(), tick = () => { const s = Math.min(180, Math.floor((Date.now() - began) / 1000)); time.textContent = Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0') + ' / 3:00'; };
            tick(); time.hidden = false; clock = setInterval(tick, 500);
            timer = setTimeout(() => recorder.state === 'recording' && recorder.stop(), 180000);
        } catch (e) { msg.textContent = denied; } finally { busy = false; }
    });
})();
</script>
