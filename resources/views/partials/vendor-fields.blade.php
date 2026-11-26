@php($value = fn (string $key, mixed $fallback = null) => ($vendor ?? null)?->{$key} ?? $fallback)
<x-field name="name" label="Store name" required :value="$value('name')" maxlength="80" />
<x-field name="phone" label="Mobile number" type="tel" required :value="$value('phone', $defaults['phone'] ?? null)" placeholder="01712345678" />
<x-field name="email" label="Contact email" type="email" required :value="$value('email', $defaults['email'] ?? null)" />
<div><label for="district" class="field-label">District</label><select id="district" name="district" required class="field">@foreach (App\Support\Districts::ALL as $district)<option @selected(old('district', $value('district', 'Dhaka')) === $district)>{{ $district }}</option>@endforeach</select></div>
<x-field name="address" label="Address" required :value="$value('address')" class="sm:col-span-2" />
<x-field name="description" label="About the store" type="textarea" :value="$value('description')" maxlength="3000" class="sm:col-span-2" style="height:auto" rows="4" />
<div><label for="payout_method" class="field-label">Get paid by</label><select id="payout_method" name="payout_method" class="field">@foreach (App\Models\Vendor::PAYOUT_METHODS as $key => $label)<option value="{{ $key }}" @selected(old('payout_method', $value('payout_method', 'bkash')) === $key)>{{ $label }}</option>@endforeach</select></div>
<x-field name="payout_account" label="Payout account" :value="$value('payout_account')" maxlength="500" hint="Wallet number, or bank, branch and account number. Stored encrypted." />
