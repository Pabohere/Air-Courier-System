<div class="field-grid">
<label>{{ __('Name') }}<input name="name" value="{{ old('name', $carrier->name ?? '') }}" maxlength="150" required></label>
<label>{{ __('Phone') }}<input name="phone" value="{{ old('phone', $carrier->phone ?? '') }}" maxlength="50" required></label>
<label>{{ __('Passport / ID (optional)') }}<input name="identity_number" value="{{ old('identity_number', $carrier->identity_number ?? '') }}" maxlength="150"></label>
<label class="full">{{ __('Notes') }}<textarea name="notes" maxlength="2000">{{ old('notes', $carrier->notes ?? '') }}</textarea></label>
</div>
<div class="form-actions"><button class="button">{{ __('Save') }}</button></div>
