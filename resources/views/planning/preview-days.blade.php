<fieldset class="rh-choices is-7 rh-wide">
    <legend class="rh-label">{{ $single ? 'Jour' : 'Jours' }}</legend>
    @foreach ($days as $day)
        <label><input type="{{ $single ? 'radio' : 'checkbox' }}" id="jour-{{ $day['date'] }}" name="days[]" value="{{ $day['date'] }}" @checked($day['checked'])>{{ Str::ucfirst($day['label']) }}<small>{{ $day['existing'] ? 'Occupé' : ($employee ? 'Libre' : '') }}</small></label>
    @endforeach
</fieldset>
