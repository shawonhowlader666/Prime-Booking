@props(['clips'])
{{-- The organizer's voice clips on one slim line (js/voice-clips.js). Numbers appear only when there are several. --}}
@if($clips->isNotEmpty())
<div class="vc-player tb-voice" data-voice role="group" aria-label="{{ __('Voice message from the organizer') }}">
    <button type="button" class="vc-play" data-play="{{ __('Play') }}" data-pause="{{ __('Pause') }}" aria-label="{{ __('Play') }}"><i class="fa-solid fa-play" aria-hidden="true"></i></button>
    <input type="range" class="vc-bar" min="0" max="100" step="0.1" value="0" aria-label="{{ __('Position in the clip') }}">
    <span class="vc-time">0:00</span>
    @if($clips->count() > 1)
        <span class="vc-nums">@foreach($clips->values() as $clip)<button type="button" class="vc-num" data-src="{{ $clip->url }}" aria-label="{{ __('Clip :n', ['n' => $loop->iteration]) }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ $loop->iteration }}</button>@endforeach</span>
    @else
        <i class="fa-solid fa-microphone vc-mic" aria-hidden="true"></i>
    @endif
    <audio preload="metadata" src="{{ $clips->first()->url }}"></audio>
</div>
@endif
