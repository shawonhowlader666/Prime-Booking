{{-- Styles and scripts of the listing forms. Pinned CDN versions; our own files are cache-busted by mtime. --}}
@section('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="{{ asset('css/listing-form.css') }}?v={{ @filemtime(public_path('css/listing-form.css')) }}">
@endsection

@section('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
    <script src="{{ asset('js/listing-form.js') }}?v={{ @filemtime(public_path('js/listing-form.js')) }}"></script>
@endsection
