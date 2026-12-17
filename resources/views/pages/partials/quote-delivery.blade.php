{{-- After payment: collection or delivery to a pin on the map. Shown on a paid quote's page; changeable until fulfilled. --}}
@php
    use App\Commerce\Models\QuoteStatus;
    $canEdit = $quote->status === QuoteStatus::Paid;
    $card = 'block cursor-pointer rounded-2xl border-2 p-4 transition has-[:checked]:border-leaf has-[:checked]:bg-mist has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-leaf border-ink/10 bg-white hover:border-leaf/50';
@endphp
<div id="delivery" class="mt-8 border-t border-ink/10 pt-8" x-data="{ editing: {{ ($delivery === null || $errors->any()) && $canEdit ? 'true' : 'false' }} }">
    @if ($delivery)
        <div x-show="! editing">
            <h2 class="text-2xl">{{ $delivery->isDelivery() ? 'Delivery' : 'Collection' }} details</h2>
            <p class="mt-2 text-ink/80">{{ $delivery->summary() }}</p>
            @if ($delivery->mapUrl())<a href="{{ $delivery->mapUrl() }}" target="_blank" rel="noopener" class="mt-2 inline-flex text-sm font-semibold text-forest underline">See the pin on the map</a>@endif
            <p class="mt-3 text-ink/80">We'll call to confirm the date.</p>
            @if ($canEdit)<button type="button" class="btn-dark mt-5 inline-flex" @click="editing = true">Change details</button>@endif
        </div>
    @endif

    @if ($canEdit)
        @php $old = fn ($k, $d = null) => old($k, $delivery?->{$k} ?? $d); @endphp
        <form method="POST" action="{{ route('commerce.pay.delivery', $quote->pay_token) }}" x-show="editing" @if ($delivery) x-cloak @endif
              x-data="{ fulfilment: @js($old('fulfilment', 'delivery')) }">
            @csrf
            <h2 class="text-2xl">How would you like to get your plants?</h2>
            <p class="mt-2 text-ink/80">Tell us now and we'll call to confirm the date.</p>

            <fieldset class="mt-5">
                <legend class="sr-only">Collection or delivery</legend>
                <div class="grid gap-3 sm:grid-cols-2">
                    <label class="{{ $card }}">
                        <input type="radio" name="fulfilment" value="delivery" class="sr-only" x-model="fulfilment">
                        <span class="block font-semibold">Deliver to me</span>
                        <span class="mt-1 block text-sm text-ink/70">Drop a pin where we should bring them. Delivery prices vary with location.</span>
                    </label>
                    <label class="{{ $card }}">
                        <input type="radio" name="fulfilment" value="collect" class="sr-only" x-model="fulfilment">
                        <span class="block font-semibold">Collect at the nursery</span>
                        <span class="mt-1 block text-sm text-ink/70">{{ setting('collection_note') ?: setting('address') }}</span>
                    </label>
                </div>
                @error('fulfilment')<p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>@enderror
            </fieldset>

            <div class="mt-5" x-show="fulfilment === 'delivery'" x-cloak
                 x-data="locationPicker({ lat: @js($old('latitude') !== null ? (float) $old('latitude') : null), lng: @js($old('longitude') !== null ? (float) $old('longitude') : null), place: @js($old('place', '')) })">
                <label for="d-search" class="label">Find the place</label>
                <div class="flex gap-2">
                    <input id="d-search" type="search" class="input flex-1" placeholder="Town, estate, school or landmark" x-model="query" @keydown.enter.prevent="search()" autocomplete="off">
                    <button type="button" class="btn-dark shrink-0" @click="search()" :disabled="searching"><span x-text="searching ? 'Searching…' : 'Search'">Search</span></button>
                </div>
                <ul class="mt-2 divide-y divide-ink/10 overflow-hidden rounded-xl border border-ink/10 bg-white" x-show="results.length" x-cloak>
                    <template x-for="r in results" :key="r.place_id">
                        <li><button type="button" class="block w-full px-4 py-3 text-left text-sm hover:bg-mist" @click="choose(r)" x-text="r.display_name"></button></li>
                    </template>
                </ul>
                <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-sm">
                    <p class="text-ink/70" x-text="message || 'Or tap the map, then drag the pin to the exact spot.'">Or tap the map, then drag the pin to the exact spot.</p>
                    <button type="button" class="font-semibold text-forest underline" @click="locate()">Use my location</button>
                </div>
                <div x-ref="map" class="mt-3 h-80 overflow-hidden rounded-2xl border border-ink/10 bg-mist" role="application" aria-label="Map: tap to drop the delivery pin"></div>
                <p class="mt-2 text-sm text-ink/80" x-show="lat" x-cloak>Pin: <span x-text="place || (lat + ', ' + lng)"></span></p>
                <input type="hidden" name="latitude" :value="lat ?? ''">
                <input type="hidden" name="longitude" :value="lng ?? ''">
                <input type="hidden" name="place" :value="place">
                @error('latitude')<p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>@enderror

                <x-field prefix="d" name="address_details" label="Gate, building or landmark (optional)" :value="$old('address_details')" placeholder="e.g. Blue gate opposite the church" class="mt-4" maxlength="500" />
            </div>

            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <x-field prefix="d" name="contact_phone" label="Phone to call" type="tel" required :value="$old('contact_phone') ? \App\Support\Phone::display($old('contact_phone')) : $phone" autocomplete="tel" />
                <x-field prefix="d" name="preferred_date" label="Preferred date (optional)" type="date" :value="$old('preferred_date') ? \Illuminate\Support\Carbon::parse($old('preferred_date'))->format('Y-m-d') : null" :min="now()->format('Y-m-d')" />
                <x-field prefix="d" name="notes" label="Anything else? (optional)" textarea :value="$old('notes')" placeholder="Planting date, sizes, access for a truck" class="sm:col-span-2" maxlength="2000" />
            </div>
            <div class="mt-6 flex flex-wrap gap-3">
                <button class="btn-dark">Save details</button>
                @if ($delivery)<button type="button" class="font-semibold text-forest underline" @click="editing = false">Cancel</button>@endif
            </div>
        </form>
    @endif
</div>
