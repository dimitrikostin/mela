<x-layouts.app title="Материалы и благодарности">
    <div class="card" style="max-width:900px">
        <h1>Материалы и благодарности</h1>
        <p class="muted">На сайте используются материалы других авторов. Спасибо им! Ниже — что именно, кто автор и на каких условиях.</p>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Материал</th><th>Автор</th><th>Лицензия</th><th>Где используется</th></tr></thead>
                <tbody>
                @foreach((array) config('slonj.credits', []) as $__c)
                    <tr>
                        <td><span class="muted small">{{ $__c['type'] ?? '' }}</span><br><b>{{ $__c['name'] ?? '' }}</b></td>
                        <td>@if(!empty($__c['url']))<a href="{{ $__c['url'] }}" target="_blank" rel="noopener">{{ $__c['author'] ?? $__c['url'] }}</a>@else{{ $__c['author'] ?? '' }}@endif</td>
                        <td class="small">{{ $__c['license'] ?? '' }}</td>
                        <td class="small">{{ $__c['where'] ?? '' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.app>
