@props(['title', 'help' => null, 'columns' => ''])
<section class="rh-form__section">
    <header><h2 class="rh-section">{{ $title }}</h2>@if ($help)<p class="rh-meta">{{ $help }}</p>@endif</header>
    <div class="rh-form__grid {{ $columns }}">{{ $slot }}</div>
</section>
