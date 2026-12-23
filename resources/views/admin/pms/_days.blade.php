@php $days = $hotel->daysLeft(); @endphp
@if($hotel->state !== 'open')<span style="color:#94a3b8;">—</span>
@elseif($days === null)<span class="badge-status pending">No end date</span>
@elseif($days < 0)<span class="badge-status cancelled">Locked {{ -$days }} {{ Str::plural('day', -$days) }} ago</span>
@elseif($days === 0)<span class="badge-status cancelled">Last day today</span>
@else<span class="badge-status {{ $days <= 7 ? 'pending' : 'confirmed' }}">{{ $days }} {{ Str::plural('day', $days) }} left</span>@endif
