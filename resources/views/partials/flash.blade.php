@if(!empty($flash))
    <div class="alert alert-{{ $flashType === 'danger' ? 'danger' : 'ok' }}">{{ $flash }}</div>
@endif
