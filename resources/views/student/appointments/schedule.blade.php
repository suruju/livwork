<x-layouts.app :title="__('Schedule appointment')">
    <div class="mx-auto w-full max-w-3xl px-4 py-8 sm:px-6 lg:px-8">
        <a href="{{ route('student.appointments.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-ink-muted transition hover:text-ink">
            <span aria-hidden="true">←</span>
            {{ __('Back to pending appointments') }}
        </a>

        <header class="mt-6">
            <x-badge variant="violet">{{ __('Appointment deposit') }}</x-badge>
            <h1 class="mt-3 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ __('Schedule your meeting') }}</h1>
            <p class="mt-2 text-sm leading-6 text-ink-muted">
                {{ __('Pick a date and time, agree to the deposit terms, and pay to confirm your interview appointment.') }}
            </p>
        </header>

        @php
            $vacancy = $meetingRequest->vacancy;
            $company = $meetingRequest->company;
            $nonRefundableMinor = $amountMinor - $refundableMinor;
            $format = fn (int $minor): string => $currency.' '.number_format($minor / 100, 2);
        @endphp

        <div class="mt-8 space-y-6" x-data="{ agreed: false }">
            <x-card tone="violet" :title="__('Appointment')" :description="$notification->data['message'] ?? __('You have an appointment request.')">
                <dl class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.16em] text-violet-700">{{ __('Employer') }}</dt>
                        <dd class="mt-1 text-sm font-medium text-ink">{{ $company?->name ?? __('Employer removed') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.16em] text-violet-700">{{ __('Role') }}</dt>
                        <dd class="mt-1 text-sm font-medium text-ink">{{ $vacancy?->title ?? __('Vacancy removed') }}</dd>
                    </div>
                </dl>
            </x-card>

            <x-card :title="__('Deposit and refund terms')">
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-3 rounded-xl border border-line bg-panel-strong/40 px-4 py-3">
                        <span class="text-sm text-ink-muted">{{ __('Total deposit to pay now') }}</span>
                        <span class="text-base font-semibold text-ink">{{ $format($amountMinor) }}</span>
                    </div>

                    <div class="flex items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3">
                        <span class="text-sm text-emerald-800">{{ __('Refundable if you attend but are not selected') }}</span>
                        <span class="text-base font-semibold text-emerald-800">{{ $format($refundableMinor) }}</span>
                    </div>

                    <div class="flex items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3">
                        <span class="text-sm text-amber-800">{{ __('Non-refundable portion') }}</span>
                        <span class="text-base font-semibold text-amber-800">{{ $format($nonRefundableMinor) }}</span>
                    </div>

                    <ul class="list-disc space-y-2 pl-5 text-sm leading-6 text-ink-muted">
                        <li>{{ __('If you are hired or placed in the role, the deposit is not refunded.') }}</li>
                        <li>{{ __('If you attend the interview but are not selected, :amount is refunded to your original payment method.', ['amount' => $format($refundableMinor)]) }}</li>
                        <li>{{ __('The non-refundable portion of :amount covers scheduling and processing and is kept in all cases.', ['amount' => $format($nonRefundableMinor)]) }}</li>
                        <li>{{ __('Your appointment is only confirmed once the deposit payment succeeds.') }}</li>
                    </ul>
                </div>
            </x-card>

            <x-card :title="__('Choose a time and pay')">
                <form method="POST" action="{{ route('student.appointments.pay', $notification->id) }}" class="space-y-5">
                    @csrf

                    <div>
                        <label for="scheduled_for" class="text-sm font-medium text-ink">{{ __('Preferred date and time') }}</label>
                        <input
                            id="scheduled_for"
                            type="datetime-local"
                            name="scheduled_for"
                            required
                            value="{{ old('scheduled_for', $booking?->scheduled_for?->format('Y-m-d\TH:i')) }}"
                            class="mt-2 w-full rounded-xl border border-line bg-panel px-3 py-2.5 text-sm text-ink shadow-sm focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-500/30"
                        >
                        <p class="mt-1 text-xs text-ink-muted">{{ __('Pick a future date and time for your meeting/interview appointment.') }}</p>
                        @error('scheduled_for')
                            <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <fieldset>
                        <legend class="text-sm font-medium text-ink">{{ __('Payment method') }}</legend>
                        <div class="mt-2 grid gap-3 sm:grid-cols-2">
                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-line bg-panel px-4 py-3 transition hover:border-brand-200">
                                <input type="radio" name="gateway" value="paypal" class="mt-0.5" {{ old('gateway', $booking?->gateway ?? 'paypal') === 'paypal' ? 'checked' : '' }}>
                                <span>
                                    <span class="block text-sm font-semibold text-ink">{{ __('PayPal') }} <span class="text-xs font-normal text-ink-muted">({{ $paypalConfigured ? __('Sandbox') : __('Sandbox demo') }})</span></span>
                                    <span class="mt-0.5 block text-xs text-ink-muted">{{ __('Pay with your PayPal sandbox account.') }}</span>
                                </span>
                            </label>

                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-line bg-panel px-4 py-3 transition hover:border-brand-200">
                                <input type="radio" name="gateway" value="fonepay" class="mt-0.5" {{ old('gateway') === 'fonepay' ? 'checked' : '' }}>
                                <span>
                                    <span class="block text-sm font-semibold text-ink">{{ __('Fonepay') }} <span class="text-xs font-normal text-ink-muted">({{ $fonepayConfigured ? __('Sandbox') : __('Sandbox demo') }})</span></span>
                                    <span class="mt-0.5 block text-xs text-ink-muted">{{ __('Pay via Fonepay (Nepal) sandbox checkout.') }}</span>
                                </span>
                            </label>
                        </div>
                        @error('gateway')
                            <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                        @error('gateway_error')
                            <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </fieldset>

                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-line bg-panel-strong/40 px-4 py-3">
                        <input type="checkbox" name="agreed" value="1" x-model="agreed" class="mt-0.5 h-4 w-4 rounded border-line text-brand-600 focus:ring-brand-500" {{ old('agreed') ? 'checked' : '' }}>
                        <span class="text-sm leading-6 text-ink">
                            {{ __('I agree to the appointment deposit terms above, including the refundable and non-refundable amounts.') }}
                        </span>
                    </label>
                    @error('agreed')
                        <p class="text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                    @error('gateway')
                        <p class="text-sm text-rose-600">{{ $message }}</p>
                    @enderror

                    <x-button type="submit" variant="violet" class="w-full" x-bind:disabled="!agreed">
                        {{ __('Pay :amount', ['amount' => $format($amountMinor)]) }}
                    </x-button>
                    <p class="text-center text-xs leading-5 text-ink-muted">
                        @if ($paypalConfigured || $fonepayConfigured)
                            {{ __('You will be redirected to the selected gateway to complete payment in its sandbox.') }}
                        @else
                            {{ __('Sandbox demo: no real money moves. Add PayPal/Fonepay sandbox keys to switch to real gateway checkout.') }}
                        @endif
                    </p>
                </form>
            </x-card>
        </div>
    </div>
</x-layouts.app>
