<form method="post" action="{{ url($path) }}" @if($confirm ?? false) data-confirm="{{ $label }}?" onsubmit="return window.confirm(this.dataset.confirm)" @endif>
    @csrf
    @if(($method ?? 'POST') !== 'POST') @method($method) @endif
    <button class="{{ $style ?? (($confirm ?? false) ? 'danger' : 'secondary') }}">{{ $label }}</button>
</form>
