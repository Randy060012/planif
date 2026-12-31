@props(['title', 'subtitle' => null])
<div class="rh-head">
    <div>
        <h1 class="rh-title">{{ $title }}</h1>
        @if ($subtitle)<span class="rh-meta">{{ $subtitle }}</span>@endif
    </div>
    @if ($slot->isNotEmpty())<div class="rh-row">{{ $slot }}</div>@endif
</div>
