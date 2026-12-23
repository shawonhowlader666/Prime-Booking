@props(['id', 'title', 'action' => '', 'method' => 'POST', 'submit' => 'Save', 'files' => false, 'danger' => false])
<dialog id="{{ $id }}" aria-labelledby="{{ $id }}_t">
    <form method="POST" action="{{ $action }}" @if($files) enctype="multipart/form-data" @endif>
        @csrf
        @if($method !== 'POST') @method($method) @endif
        <header><h2 id="{{ $id }}_t">{{ __($title) }}</h2><button type="button" class="x" data-close aria-label="{{ __('Close') }}">&times;</button></header>
        <div class="body">{{ $slot }}</div>
        <footer>
            <button type="button" class="btn" data-close>{{ __('Close') }}</button>
            <button @class(['btn', 'go' => ! $danger, 'stop' => $danger])>{{ __($submit) }}</button>
        </footer>
    </form>
</dialog>
