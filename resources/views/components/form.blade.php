{{-- Formulaire d'écriture d'une page d'entreprise : jeton CSRF et garde-fou business_id compris. --}}
@props(['action', 'method' => 'post', 'global' => false])
<form {{ $attributes }} method="post" action="{{ $action }}">
    @csrf
    @if (strtolower($method) !== 'post')
        @method($method)
    @endif
    @unless ($global)
        <x-business-field />
    @endunless
    {{ $slot }}
</form>
