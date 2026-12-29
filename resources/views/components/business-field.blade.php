{{-- Obligatoire dans chaque formulaire d'écriture d'une page d'entreprise (voir VerifyFormBusiness). --}}
<input type="hidden" name="business_id" value="{{ app(\App\Services\BusinessContext::class)->id() }}">
