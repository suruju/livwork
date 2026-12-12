<x-layouts.app :title="__('Sandbox payment approval')">
    <div class="mx-auto w-full max-w-xl px-4 py-10 sm:px-6 lg:px-8">
        <x-card tone="violet" :title="__('Sandbox payment approval')" :description="__('Demo approval screen standing in for :gateway. No real money moves in demo mode.', ['gateway' => $payment->gateway === 'fonepay' ? 'Fonepay' : 'PayPal'])">
            <dl class="space-y-3 text-sm">
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-ink-muted">{{ __('Amount') }}</dt>
                    <dd class="font-semibold text-ink">{{ $payment->amountLabel() }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-ink-muted">{{ __('Employer') }}</dt>
                    <dd class="font-medium text-ink">{{ $payment->company?->name ?? __('Employer removed') }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-ink-muted">{{ __('Role') }}</dt>
                    <dd class="font-medium text-ink">{{ $payment->vacancy?->title ?? __('Vacancy removed') }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-ink-muted">{{ __('Appointment') }}</dt>
                    <dd class="font-medium text-ink">{{ $payment->scheduled_for?->format('j M Y, H:i') }}</dd>
                </div>
            </dl>

            <div class="mt-6 flex flex-wrap gap-2">
                <form method="POST" action="{{ route('student.appointments.payments.demo.approve', $payment) }}">
                    @csrf
                    <x-button type="submit" variant="violet">{{ __('Approve payment') }}</x-button>
                </form>

                <x-button :href="route('student.appointments.payments.cancel', [$payment, $payment->gateway])" variant="secondary">{{ __('Cancel') }}</x-button>
            </div>
        </x-card>
    </div>
</x-layouts.app>
