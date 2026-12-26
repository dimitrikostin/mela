@props(['for'])
<button type="button" class="pw-eye" wire:ignore.self aria-label="Показать пароль" title="Показать пароль" aria-pressed="false"
                onclick="var i=document.getElementById('{{ $for }}'),s=i.type==='password';i.type=s?'text':'password';this.setAttribute('aria-pressed',s?'true':'false');this.setAttribute('aria-label',s?'Скрыть пароль':'Показать пароль');this.title=s?'Скрыть пароль':'Показать пароль';i.focus();">
                <svg class="pw-on" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg class="pw-off" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.9 10.9 0 0 1 12 19c-6.5 0-10-7-10-7a18.5 18.5 0 0 1 4.06-5.06M9.9 5.24A10.4 10.4 0 0 1 12 5c6.5 0 10 7 10 7a18.5 18.5 0 0 1-2.16 3.19M14.12 14.12a3 3 0 1 1-4.24-4.24"/><path d="M1 1l22 22"/></svg>
            </button>
