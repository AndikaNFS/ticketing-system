@php
    $key = 'schedule.'.$day;
    $prefix = 'schedule['.$day.']';
    $selectedShift = old($key.'.shift_code', $record->shift_code ?? '');
    $onDuty = (bool) old($key.'.on_duty', !empty($record->duty_start));
    $fieldClass = 'mt-1 w-full rounded-lg border-gray-300 text-sm';
@endphp
<div data-duty-day="{{ $day }}" class="min-w-0 space-y-2 text-sm text-gray-800">
    <label class="block">Shift kerja
        <select name="{{ $prefix }}[shift_code]" data-shift class="{{ $fieldClass }}">
            <option value="">Tanpa shift</option>
            @foreach (\App\Support\ScheduleLabel::SHIFTS as $code => $label)
                <option value="{{ $code }}" @selected($selectedShift === $code)>{{ $code }} · {{ $label }}</option>
            @endforeach
        </select>
    </label>
    <input type="hidden" name="{{ $prefix }}[on_duty]" value="0">
    <label class="flex items-center gap-2 font-medium">
        <input type="checkbox" data-duty-toggle name="{{ $prefix }}[on_duty]" value="1" @checked($onDuty)>
        Piket IT Support
    </label>
    <fieldset data-duty-fields class="rounded-lg bg-blue-50 p-2">
        {{-- <label class="block">Keterangan piket
            <input type="text" name="{{ $prefix }}[duty_note]" maxlength="150"
                value="{{ old($key.'.duty_note', $record->duty_note ?? '') }}"
                placeholder="Liburan Nasional" class="{{ $fieldClass }}">
        </label> --}}
        <div class="mt-2 flex flex-wrap gap-2">
            @foreach (['duty_start' => 'Mulai', 'duty_end' => 'Selesai'] as $field => $label)
                <label class="flex-1">{{ $label }}
                    <input type="time" step="60" name="{{ $prefix }}[{{ $field }}]"
                        value="{{ old($key.'.'.$field, substr($record->{$field} ?? '', 0, 5)) }}"
                        class="{{ $fieldClass }}">
                </label>
            @endforeach
        </div>
    </fieldset>
    @foreach ($errors->get($key.'.*') as $messages)
        @foreach ($messages as $message)
            <p class="text-red-600">{{ $day }} · {{ $message }}</p>
        @endforeach
    @endforeach
</div>
@once
<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-duty-day]').forEach(box => {
        const toggle = box.querySelector('[data-duty-toggle]');
        const fields = box.querySelector('[data-duty-fields]');
        const shift = box.querySelector('[data-shift]');
        const status = toggle.form.elements.namedItem('schedule[' + box.dataset.dutyDay + '][status]');
        function refresh() {
            fields.hidden = fields.disabled = !toggle.checked;
            fields.querySelectorAll('input').forEach(input => input.required = toggle.checked);
            if (status) shift.disabled = status.value !== 'Work';
        }
        toggle.form.addEventListener('change', refresh);
        refresh();
    });
});
</script>
@endonce
