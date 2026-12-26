{{-- Избранное и «Поделиться». $type: vacancy|service|request, $id, $url (абсолютный), $title --}}
@php($__on = \App\Models\Favorite::has($type, (string) $id))
<span class="favshare">
    <button type="button" class="fs-btn fs-fav {{ $__on ? 'on' : '' }}" data-fav-type="{{ $type }}" data-fav-id="{{ $id }}" aria-pressed="{{ $__on ? 'true' : 'false' }}" aria-label="В избранное" title="В избранное">
        <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M12 20.5s-7.5-4.6-9.3-9.2C1.4 7.9 3.4 5 6.4 5c1.9 0 3.5 1 4.3 2.5h.6C12.1 6 13.7 5 15.6 5c3 0 5 2.9 3.7 6.3-1.8 4.6-9.3 9.2-9.3 9.2z" transform="translate(1 0)" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
    </button>
    <button type="button" class="fs-btn fs-share" data-share-url="{{ $url }}" data-share-title="{{ $title }}" aria-label="Поделиться" title="Поделиться">
        <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="6" cy="12" r="2.4"/><circle cx="17.5" cy="6" r="2.4"/><circle cx="17.5" cy="18" r="2.4"/><path d="M8.2 10.9l7.1-3.7M8.2 13.1l7.1 3.7"/></g></svg>
    </button>
</span>
