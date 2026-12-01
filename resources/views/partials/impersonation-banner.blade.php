@if(session('impersonator_id') && auth()->check())
    <div style="position:sticky; top:0; z-index:2000; background:#7c2d12; color:#fff; font-size:13px; padding:8px 16px; display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap;">
        <span><i class="fa-solid fa-user-secret me-1"></i> Support session: you are signed in as <strong>{{ auth()->user()->name }}</strong>. Every action is logged.</span>
        <form action="{{ route('impersonation.leave') }}" method="POST" style="margin:0;">
            @csrf
            <button type="submit" style="background:#fff; color:#7c2d12; border:0; border-radius:4px; padding:4px 12px; font-weight:700; cursor:pointer;">Return to admin</button>
        </form>
    </div>
@endif
