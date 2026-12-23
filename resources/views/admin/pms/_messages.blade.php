@if(! $configured)
    <div class="admin-alert error mb-3"><i class="fa-solid fa-plug-circle-xmark me-1"></i> The PMS connection is not set up. Set <strong>PMS_URL</strong> and <strong>PMS_SECRET</strong> on the server.</div>
@endif
@if(session('success'))
    <div class="admin-alert success mb-3"><i class="fa-solid fa-circle-check me-1"></i> {{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="admin-alert error mb-3"><i class="fa-solid fa-triangle-exclamation me-1"></i> {{ session('error') }}</div>
@endif
@if($errors->any())
    <div class="admin-alert error mb-3">
        <i class="fa-solid fa-triangle-exclamation me-1"></i>
        <span>@foreach($errors->all() as $message){{ $message }}@if(! $loop->last)<br>@endif @endforeach</span>
    </div>
@endif
