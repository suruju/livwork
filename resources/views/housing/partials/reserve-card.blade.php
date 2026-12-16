                    <x-card :title="__('Reserve this home')">
                        @guest
                            <p class="text-sm leading-6 text-ink-muted">{{ __('Log in or create a student account to request these dates. The host confirms availability before anything is reserved.') }}</p>
                            <div class="mt-4 flex flex-col gap-2">
                                <x-button :href="route('login')" class="w-full">{{ __('Log in') }}</x-button>
                                <x-button :href="route('register')" variant="secondary" class="w-full">{{ __('Create account') }}</x-button>
                            </div>
                        @else
                            @if (auth()->user()->isStudent())
                                @if ($reservation ?? null)
                                    <div class="flex items-center justify-between gap-3 rounded-xl border border-line bg-panel-strong/40 px-4 py-3">
                                        <span class="text-sm text-ink-muted">{{ __('Your reservation') }}</span>
                                        <x-badge :variant="$reservation->status->badgeVariant()">{{ $reservation->status->label() }}</x-badge>
                                    </div>
                                    <p class="mt-3 text-sm leading-6 text-ink-muted">{{ __(':from to :to · :guests guest(s)', ['from' => $reservation->check_in->format('j M Y'), 'to' => $reservation->check_out->format('j M Y'), 'guests' => $reservation->guests]) }}</p>
                                    @if ($reservation->payment)
                                        <p class="mt-2 text-sm text-ink-muted">
                                            {{ __('Protection deposit') }}: <span class="font-medium text-ink">{{ $reservation->payment->amountLabel() }}</span> · {{ $reservation->payment->status->label() }}
                                        </p>
                                    @endif
                                    <div class="mt-4">
                                        <x-button :href="route('student.accommodation-reservations.show', $reservation)" variant="secondary" class="w-full">{{ __('View reservation') }}</x-button>
                                    </div>
                                @elseif ($property->isProtectionEligible() && ($protectionEnabled ?? true))
                                    <x-alert type="info">
                                        {{ __('This is a protected reservation. You pay a refundable protection deposit of :amount to hold these dates. The host must confirm within the allowed window or you are refunded. Once you land and confirm the home matches this listing, an admin releases :release to the owner and refunds the remaining :remainder to you.', ['amount' => $protectionAmountLabel ?? '—', 'release' => $protectionHostReleaseLabel ?? '—', 'remainder' => $protectionRemainderLabel ?? '—']) }}
                                    </x-alert>
                                    <form method="POST" action="{{ route('student.accommodation-reservations.store', $property) }}" class="mt-4 space-y-4">
                                        @csrf
                                        <div class="grid gap-4 sm:grid-cols-2">
                                            <x-input name="check_in" type="date" :label="__('Check-in')" :value="$property->available_from->format('Y-m-d')" required />
                                            <x-input name="check_out" type="date" :label="__('Check-out')" :value="$property->available_from->copy()->addMonths(max(1, $property->minimum_stay_months))->format('Y-m-d')" required />
                                        </div>
                                        <x-input name="guests" type="number" :label="__('Guests')" value="1" min="1" :max="min(10, max(1, $property->max_guests))" required />
                                        <x-textarea name="message" :label="__('Message to host (optional)')" :rows="3" maxlength="2000" />

                                        @if (($paypalConfigured ?? false) || ($fonepayConfigured ?? false))
                                            <fieldset>
                                                <legend class="text-sm font-medium text-ink">{{ __('Payment method') }}</legend>
                                                <div class="mt-2 space-y-2">
                                                    @if ($paypalConfigured ?? false)
                                                        <label class="flex items-center gap-2 text-sm text-ink">
                                                            <input type="radio" name="gateway" value="paypal" checked class="h-4 w-4 border-line bg-panel text-brand-600 focus:ring-brand-500/20">
                                                            {{ __('PayPal') }}
                                                        </label>
                                                    @endif
                                                    @if ($fonepayConfigured ?? false)
                                                        <label class="flex items-center gap-2 text-sm text-ink">
                                                            <input type="radio" name="gateway" value="fonepay" @checked(!($paypalConfigured ?? false)) class="h-4 w-4 border-line bg-panel text-brand-600 focus:ring-brand-500/20">
                                                            {{ __('Fonepay') }}
                                                        </label>
                                                    @endif
                                                </div>
                                            </fieldset>
                                        @else
                                            <p class="text-xs text-ink-muted">{{ __('Demo payment — no real money moves in this environment.') }}</p>
                                        @endif

                                        <label class="flex items-start gap-2 text-sm text-ink">
                                            <input type="checkbox" name="agreed" value="1" required class="mt-0.5 h-4 w-4 rounded border-line bg-panel text-brand-600 focus:ring-brand-500/20">
                                            <span>{{ __('I agree to the protection reservation terms above, including the owner release on arrival and the refund rules.') }}</span>
                                        </label>
                                        @error('agreed')
                                            <p class="text-sm text-rose-600">{{ $message }}</p>
                                        @enderror
                                        @error('payment')
                                            <p class="text-sm text-rose-600">{{ $message }}</p>
                                        @enderror

                                        <x-button type="submit" class="w-full">{{ __('Pay protection deposit and request reservation') }}</x-button>
                                    </form>
                                @else
                                    <p class="text-sm leading-6 text-ink-muted">{{ __('Request these dates and the host will confirm that the room is reserved for you. Minimum stay: :count month(s).', ['count' => $property->minimum_stay_months]) }}</p>
                                    <form method="POST" action="{{ route('student.accommodation-reservations.store', $property) }}" class="mt-4 space-y-4">
                                        @csrf
                                        <div class="grid gap-4 sm:grid-cols-2">
                                            <x-input name="check_in" type="date" :label="__('Check-in')" :value="$property->available_from->format('Y-m-d')" required />
                                            <x-input name="check_out" type="date" :label="__('Check-out')" :value="$property->available_from->copy()->addMonths(max(1, $property->minimum_stay_months))->format('Y-m-d')" required />
                                        </div>
                                        <x-input name="guests" type="number" :label="__('Guests')" value="1" min="1" :max="min(10, max(1, $property->max_guests))" required />
                                        <x-textarea name="message" :label="__('Message to host (optional)')" :rows="3" maxlength="2000" />
                                        <x-button type="submit" class="w-full">{{ __('Request reservation') }}</x-button>
                                    </form>
                                @endif
                            @else
                                <x-alert type="info">{{ __('Only student accounts can request reservations.') }}</x-alert>
                            @endif
                        @endguest
                    </x-card>
