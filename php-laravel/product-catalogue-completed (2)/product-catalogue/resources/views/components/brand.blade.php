@props(['href' => route('home')])
<a href="{{ $href }}" class="brand">
    <span class="brand__mark" aria-hidden="true">{{ mb_strtoupper(mb_substr(config('app.name'), 0, 1)) }}</span>
    {{ config('app.name') }}
</a>
