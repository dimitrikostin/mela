@php
    $__geo = app(\App\Support\Geo::class);
    $__city = $__geo->city();
@endphp
@if($__city)
@if(! empty($inline))
        {{-- Выбор города внутри шапки --}}
        <details class="city-pick">
            <summary>📍 {{ $__city->name }}</summary>
            <form method="POST" action="{{ route('city.set') }}" class="city-form">
                @csrf
                <select name="city_id" class="input" aria-label="Город">
                    @foreach(\App\Support\Geo::tree() as $__region)
                        <optgroup label="{{ $__region->name }}">
                            @foreach($__region->cities as $__c)
                                <option value="{{ $__c->id }}" @selected($__c->id === $__city->id)>{{ $__c->name }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                <button class="btn btn-primary btn-sm" type="submit">Сменить</button>
            </form>
        </details>
@elseif(! $__geo->confirmed())
    {{-- Тонкая строка с вопросом «Ваш город — …?», пока город не подтверждён --}}
    <div class="city-bar">
        <div class="container city-bar-in">
            <span class="city-ask">Ваш город — <b>{{ $__city->name }}</b>?</span>
            <form method="POST" action="{{ route('city.set') }}" style="display:inline">@csrf
                <input type="hidden" name="city_id" value="{{ $__city->id }}">
                <button class="btn btn-primary cb-btn" type="submit">Да</button>
            </form>
            <button type="button" class="cb-link" onclick="event.stopPropagation();var d=document.querySelector('.city-pick');if(!d)return;window.scrollTo({top:0,behavior:'smooth'});d.open=true;var s=d.querySelector('select');s&&setTimeout(function(){s.focus()},250)">Сменить</button>
        </div>
    </div>
@endif
@endif
