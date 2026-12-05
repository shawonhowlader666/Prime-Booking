@extends('layouts.main', ['activePage' => 'home'])

@section('title', 'Photo credits | Prime Booking')

@section('content')
<div style="max-width: 1000px; margin: 0 auto; padding: 32px 15px 48px;">
    <h1 style="font-size: 24px; font-weight: 700; color: #1b2631; margin-bottom: 8px;">Photo credits</h1>
    <p style="font-size: 14px; color: #5e6b82; margin-bottom: 24px;">
        Some destination photos on this site come from Wikimedia Commons and are used under free licences.
        Thank you to the photographers below.
    </p>

    @if($credits->isEmpty())
        <p style="font-size: 14px; color: #5e6b82;">No third-party photos are in use at the moment.</p>
    @else
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 16px;">
            @foreach($credits as $d)
                @php $c = $d->image_credit; @endphp
                <figure style="margin: 0; border: 1px solid #dddfe2; border-radius: 8px; overflow: hidden; background: #fff;">
                    <img src="{{ media_url($d->image_url, asset('images/placeholder-hotel.svg')) }}" alt="{{ $d->city }}" loading="lazy"
                         style="width: 100%; height: 160px; object-fit: cover; display: block;">
                    <figcaption style="padding: 10px 12px; font-size: 13px; line-height: 1.5; color: #2a2a2e;">
                        <strong style="font-size: 14px;">{{ $d->city }}</strong><br>
                        <a href="{{ $c['source'] }}" target="_blank" rel="noopener nofollow" style="color: #2067e1;">{{ $c['title'] ?? 'Photo' }}</a>
                        by {{ $c['author'] ?? 'Unknown author' }},
                        @if(!empty($c['license_url']))
                            <a href="{{ $c['license_url'] }}" target="_blank" rel="noopener nofollow license" style="color: #2067e1;">{{ $c['license'] ?? 'licence' }}</a>
                        @else
                            {{ $c['license'] ?? '' }}
                        @endif
                        @if(!empty($c['changes']))
                            <br><span style="color: #5e6b82;">{{ $c['changes'] }}</span>
                        @endif
                    </figcaption>
                </figure>
            @endforeach
        </div>
    @endif
</div>
@endsection
