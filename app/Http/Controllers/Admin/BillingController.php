<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\RefundAppointmentPayment;
use App\Enums\AppointmentPaymentStatus;
use App\Enums\VacancyUnlockStatus;
use App\Http\Controllers\Controller;
use App\Models\AppointmentPayment;
use App\Models\VacancyUnlock;
use App\Services\CandidateAccess\CandidateUnlockPricing;
use App\Services\Payments\AppointmentDepositPricing;
use App\Services\Payments\PayPalGateway;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class BillingController extends Controller
{
    public function __invoke(Request $request, CandidateUnlockPricing $pricing, AppointmentDepositPricing $appointmentPricing): View
    {
        $segment = $this->queryString($request, 'segment') ?? 'vacancy';
        $segment = in_array($segment, ['vacancy', 'jobseeker'], true) ? $segment : 'vacancy';

        $search = $this->queryString($request, 'search');
        $currency = $this->queryString($request, 'currency');
        $currency = $currency === 'all' ? null : $currency;
        $status = $this->queryString($request, 'status') ?? 'paid';
        $status = $segment === 'jobseeker'
            ? (in_array($status, ['paid', 'refunded', 'forfeited', 'pending', 'all'], true) ? $status : 'paid')
            : (in_array($status, ['paid', 'voided', 'all'], true) ? $status : 'paid');
        $mainCurrency = $pricing->currency();

        $payments = VacancyUnlock::query()
            ->with(['vacancy', 'company.user'])
            ->when($status === 'paid', fn (Builder $query): Builder => $query->where('status', VacancyUnlockStatus::Paid))
            ->when($status === 'voided', fn (Builder $query): Builder => $query->where('status', VacancyUnlockStatus::Cancelled))
            ->when($search !== null, function (Builder $query) use ($search): void {
                $like = "%{$search}%";

                $query->where(function (Builder $query) use ($like): void {
                    $query
                        ->where('payment_reference', 'like', $like)
                        ->orWhereHas('company', fn (Builder $query): Builder => $query->where('name', 'like', $like))
                        ->orWhereHas('vacancy', fn (Builder $query): Builder => $query->where('title', 'like', $like));
                });
            })
            ->when($currency !== null, fn (Builder $query): Builder => $query->where('currency', $currency))
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $currencyTotals = VacancyUnlock::query()
            ->paid()
            ->selectRaw('currency, count(*) as payments_count, sum(amount) as total_minor')
            ->groupBy('currency')
            ->orderByDesc('total_minor')
            ->get()
            ->map(fn (VacancyUnlock $row): array => [
                'currency' => $row->currency,
                'payments_count' => (int) $row->payments_count,
                'total_minor' => (int) $row->total_minor,
                'total_label' => $pricing->formatAmount((int) $row->total_minor, $row->currency),
            ]);

        $mainCurrencyRow = $currencyTotals->firstWhere('currency', $mainCurrency);
        $mainCurrencyTotalMinor = $mainCurrencyRow['total_minor'] ?? 0;

        $monthStart = now()->startOfMonth()->subMonths(11);

        $monthlyTotals = VacancyUnlock::query()
            ->paid()
            ->where('currency', $mainCurrency)
            ->whereNotNull('paid_at')
            ->where('paid_at', '>=', $monthStart)
            ->get(['amount', 'paid_at'])
            ->groupBy(fn (VacancyUnlock $unlock): string => $unlock->paid_at->format('Y-m'))
            ->map(fn (Collection $group): int => (int) $group->sum('amount'));

        $chartMonths = [];
        $chartValues = [];

        foreach (CarbonPeriod::create($monthStart, '1 month', now()->startOfMonth()) as $month) {
            $chartMonths[] = $month->format('M');
            $chartValues[] = round(((int) $monthlyTotals->get($month->format('Y-m'), 0)) / 100, 2);
        }

        $thisMonthTotalMinor = (int) VacancyUnlock::query()
            ->paid()
            ->where('currency', $mainCurrency)
            ->where('paid_at', '>=', now()->startOfMonth())
            ->sum('amount');

        $currencyOptions = VacancyUnlock::query()
            ->whereIn('status', [VacancyUnlockStatus::Paid, VacancyUnlockStatus::Cancelled])
            ->distinct()
            ->orderBy('currency')
            ->pluck('currency')
            ->all();

        $jobseekerPayments = AppointmentPayment::query()
            ->with(['user', 'studentProfile.user', 'vacancy', 'company'])
            ->when($status === 'paid' && $segment === 'jobseeker', fn (Builder $query): Builder => $query->where('status', AppointmentPaymentStatus::Paid))
            ->when($status === 'refunded' && $segment === 'jobseeker', fn (Builder $query): Builder => $query->where('status', AppointmentPaymentStatus::RefundedPartial))
            ->when($status === 'forfeited' && $segment === 'jobseeker', fn (Builder $query): Builder => $query->where('status', AppointmentPaymentStatus::Forfeited))
            ->when($status === 'pending' && $segment === 'jobseeker', fn (Builder $query): Builder => $query->where('status', AppointmentPaymentStatus::Pending))
            ->when($search !== null, function (Builder $query) use ($search): void {
                $like = "%{$search}%";

                $query->where(function (Builder $query) use ($like): void {
                    $query
                        ->where('gateway_reference', 'like', $like)
                        ->orWhere('prn', 'like', $like)
                        ->orWhere('refund_reference', 'like', $like)
                        ->orWhereHas('user', fn (Builder $query): Builder => $query->where('name', 'like', $like)->orWhere('email', 'like', $like))
                        ->orWhereHas('company', fn (Builder $query): Builder => $query->where('name', 'like', $like))
                        ->orWhereHas('vacancy', fn (Builder $query): Builder => $query->where('title', 'like', $like));
                });
            })
            ->when($currency !== null && $segment === 'jobseeker', fn (Builder $query): Builder => $query->where('currency', $currency))
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'jobseeker_page')
            ->withQueryString();

        $everPaidPayments = AppointmentPayment::query()
            ->whereIn('status', [AppointmentPaymentStatus::Paid, AppointmentPaymentStatus::RefundedPartial, AppointmentPaymentStatus::Forfeited])
            ->get(['status', 'amount_minor', 'refundable_minor', 'non_refundable_minor']);

        $jobseekerCollectedMinor = (int) $everPaidPayments->sum(
            fn (AppointmentPayment $payment): int => $payment->status === AppointmentPaymentStatus::RefundedPartial
                ? $payment->non_refundable_minor
                : $payment->amount_minor,
        );
        $refundedPayments = $everPaidPayments->where('status', AppointmentPaymentStatus::RefundedPartial);
        $jobseekerRefundedMinor = (int) $refundedPayments->sum('refundable_minor');

        $jobseekerCollectedByMonth = AppointmentPayment::query()
            ->whereIn('status', [AppointmentPaymentStatus::Paid, AppointmentPaymentStatus::RefundedPartial, AppointmentPaymentStatus::Forfeited])
            ->whereNotNull('paid_at')
            ->where('paid_at', '>=', $monthStart)
            ->get(['amount_minor', 'paid_at'])
            ->groupBy(fn (AppointmentPayment $payment): string => $payment->paid_at->format('Y-m'))
            ->map(fn (Collection $group): int => (int) $group->sum('amount_minor'));

        $jobseekerRefundedByMonth = AppointmentPayment::query()
            ->where('status', AppointmentPaymentStatus::RefundedPartial)
            ->whereNotNull('refunded_at')
            ->where('refunded_at', '>=', $monthStart)
            ->get(['refundable_minor', 'refunded_at'])
            ->groupBy(fn (AppointmentPayment $payment): string => $payment->refunded_at->format('Y-m'))
            ->map(fn (Collection $group): int => (int) $group->sum('refundable_minor'));

        $jobseekerChartMonths = [];
        $jobseekerChartCollected = [];
        $jobseekerChartRefunded = [];

        foreach (CarbonPeriod::create($monthStart, '1 month', now()->startOfMonth()) as $month) {
            $jobseekerChartMonths[] = $month->format('M');
            $jobseekerChartCollected[] = round(((int) $jobseekerCollectedByMonth->get($month->format('Y-m'), 0)) / 100, 2);
            $jobseekerChartRefunded[] = round(((int) $jobseekerRefundedByMonth->get($month->format('Y-m'), 0)) / 100, 2);
        }

        return view('admin.billing.index', [
            'payments' => $payments,
            'currencyTotals' => $currencyTotals,
            'currencyOptions' => $currencyOptions,
            'mainCurrency' => $mainCurrency,
            'mainCurrencyTotalLabel' => $pricing->formatAmount($mainCurrencyTotalMinor, $mainCurrency),
            'paidCount' => VacancyUnlock::query()->paid()->count(),
            'thisMonthTotalLabel' => $pricing->formatAmount($thisMonthTotalMinor, $mainCurrency),
            'currentPriceLabel' => $pricing->priceLabel(),
            'chartMonths' => $chartMonths,
            'chartValues' => $chartValues,
            'chartCurrency' => $mainCurrency,
            'chartRangeLabel' => $monthStart->format('M Y').' – '.now()->format('M Y'),
            'chartTotalLabel' => $pricing->formatAmount((int) round(array_sum($chartValues) * 100), $mainCurrency),
            'search' => $search ?? '',
            'currency' => $currency ?? 'all',
            'status' => $status,
            'segment' => $segment,
            'jobseekerPayments' => $jobseekerPayments,
            'jobseekerCollectedLabel' => $appointmentPricing->formatAmount($jobseekerCollectedMinor),
            'jobseekerPaidCount' => $everPaidPayments->count(),
            'jobseekerRefundedLabel' => $appointmentPricing->formatAmount($jobseekerRefundedMinor),
            'jobseekerRefundedCount' => $refundedPayments->count(),
            'appointmentDepositLabel' => $appointmentPricing->amountLabel(),
            'appointmentRefundableLabel' => $appointmentPricing->refundableLabel(),
            'jobseekerChartMonths' => $jobseekerChartMonths,
            'jobseekerChartCollected' => $jobseekerChartCollected,
            'jobseekerChartRefunded' => $jobseekerChartRefunded,
            'jobseekerChartCurrency' => $appointmentPricing->currency(),
            'jobseekerChartCollectedLabel' => $appointmentPricing->formatAmount((int) round(array_sum($jobseekerChartCollected) * 100)),
            'jobseekerChartRefundedLabel' => $appointmentPricing->formatAmount((int) round(array_sum($jobseekerChartRefunded) * 100)),
            'formatAmount' => fn (int $minor, ?string $code = null): string => $pricing->formatAmount($minor, $code),
        ]);
    }

    public function void(VacancyUnlock $unlock, PayPalGateway $payPal): RedirectResponse
    {
        abort_unless($unlock->isPaid(), 422);

        $refundReference = $unlock->refund_reference;

        // A real gateway capture must be refunded through the gateway;
        // never merely flip the status (which would revoke access while
        // keeping the employer's money). Demo/no-gateway unlocks simply
        // void internally as before.
        if (in_array($unlock->gateway_mode, ['sandbox', 'live'], true) && filled($unlock->capture_reference)) {
            if ($unlock->gateway !== 'paypal' || ! $payPal->isConfigured()) {
                return back()->withErrors(['gateway' => __('This payment cannot be refunded automatically. Refund it through the gateway portal first, then void it.')]);
            }

            try {
                $refundReference = $payPal->refundCapture($unlock->capture_reference, $unlock->amount, $unlock->currency);
            } catch (\Throwable) {
                $refundReference = null;
            }

            if ($refundReference === null) {
                return back()->withErrors(['gateway' => __('The gateway refund could not be processed. The payment was not voided.')]);
            }
        }

        $unlock->update([
            'status' => VacancyUnlockStatus::Cancelled,
            'refund_reference' => $refundReference,
        ]);

        return back()->with('status', __('Payment voided. The employer no longer has unlocked access to this vacancy.'));
    }

    public function restore(VacancyUnlock $unlock): RedirectResponse
    {
        abort_unless($unlock->status === VacancyUnlockStatus::Cancelled, 422);

        $unlock->update(['status' => VacancyUnlockStatus::Paid]);

        return back()->with('status', __('Payment restored. The employer can access this vacancy again.'));
    }

    public function refundAppointment(Request $request, AppointmentPayment $payment, RefundAppointmentPayment $refunder): RedirectResponse
    {
        $reference = $refunder->handle($payment, $request->user(), $request->boolean('external_confirmation'));

        if ($reference === null) {
            return back()->withErrors(['gateway' => __('The refund could not be processed by the payment gateway. Please try again.')]);
        }

        return back()->with('status', __('Refunded :amount to :name.', [
            'amount' => $payment->refundableLabel(),
            'name' => $payment->user?->name ?? __('the jobseeker'),
        ]));
    }

    private function queryString(Request $request, string $key): ?string
    {
        $value = $request->query($key);

        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }
}
