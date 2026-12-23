@props(['clips'])
{{-- The organizer's voice clips: one coloured button per clip and one player (js/voice-clips.js), as on the Nexus Tutor job card. --}}
@if($clips->isNotEmpty())
<div class="tb-voice" data-voice>
    <strong><i class="fa-solid fa-microphone-lines"></i> {{ __('Voice message from the organizer') }}</strong>
    <div class="vc-pills">
        @foreach($clips->values() as $clip)<button type="button" class="vc-pill c{{ $loop->index % 5 }}" data-src="{{ $clip->url }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}"><i class="fa-solid fa-play" aria-hidden="true"></i> {{ __('Clip :n', ['n' => $loop->iteration]) }}</button>@endforeach
    </div>
    <div class="vc-player">
        <button type="button" class="vc-play" data-play="{{ __('Play') }}" data-pause="{{ __('Pause') }}" aria-label="{{ __('Play') }}"><i class="fa-solid fa-play" aria-hidden="true"></i></button>
        <input type="range" class="vc-bar" min="0" max="100" step="0.1" value="0" aria-label="{{ __('Position in the clip') }}">
        <span class="vc-time">0:00</span>
        <audio preload="metadata" src="{{ $clips->first()->url }}"></audio>
    </div>
</div>
@endif
