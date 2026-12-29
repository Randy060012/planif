{{-- Messages d'une seule page : notification brève, lien à copier, compte rendu et erreurs. --}}
<div class="app-toasts" aria-live="polite">
    @if (session('status'))
        <div class="rh-alert rh-alert--success rh-toast" data-toast><span aria-hidden="true">✓</span><div>{{ session('status') }}</div></div>
    @endif
</div>
@if (session('warning'))
    <div class="rh-alert rh-alert--warning" role="status"><span aria-hidden="true">▲</span><div>{{ session('warning') }}</div></div>
@endif
@if (session('error'))
    <div class="rh-alert rh-alert--danger" role="alert"><span aria-hidden="true">✕</span><div>{{ session('error') }}</div></div>
@endif
@if (session('link'))
    <div class="rh-alert" role="status">
        <span aria-hidden="true">i</span>
        <div>
            {{ session('link')['label'] }} Ce lien ne sera plus affiché.
            <div class="rh-row app-link-row"><input class="rh-input" type="text" readonly value="{{ session('link')['url'] }}" aria-label="Lien à copier" id="lien-a-copier"><button type="button" class="rh-btn rh-btn--secondary" data-copy="lien-a-copier">Copier</button></div>
        </div>
    </div>
@endif
@if ($errors->any())
    <div class="rh-alert rh-alert--danger" role="alert">
        <span aria-hidden="true">✕</span>
        <div>
            @if ($errors->has('planning'))
                @foreach ($errors->get('planning') as $message)
                    <div>{{ $message }}</div>
                @endforeach
            @else
                Le formulaire contient {{ $errors->count() > 1 ? $errors->count().' erreurs' : 'une erreur' }}. Rien n’a été enregistré.
            @endif
        </div>
    </div>
@endif
