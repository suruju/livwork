<?php

namespace App\Http\Controllers\Admin;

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
use Illuminate\Support\Str;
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

    public function void(VacancyUnlock $unlock): RedirectResponse
    {
        abort_unless($unlock->isPaid(), 422);

        $unlock->update(['status' => VacancyUnlockStatus::Cancelled]);

        return back()->with('status', __('Payment voided. The employer no longer has unlocked access to this vacancy.'));
    }

    public function restore(VacancyUnlock $unlock): RedirectResponse
    {
        abort_unless($unlock->status === VacancyUnlockStatus::Cancelled, 422);

        $unlock->update(['status' => VacancyUnlockStatus::Paid]);

        return back()->with('status', __('Payment restored. The employer can access this vacancy again.'));
    }

    public function refundAppointment(AppointmentPayment $payment, PayPalGateway $payPal): RedirectResponse
    {
        abort_unless($payment->isPaid() && $payment->interview_status !== 'hired', 422);

        $reference = $this->refundReference($payment, $payPal);

        if ($reference === null) {
            return back()->withErrors(['gateway' => __('The refund could not be processed by the payment gateway. Please try again.')]);
        }

        $payment->update([
            'status' => AppointmentPaymentStatus::RefundedPartial,
            'refund_reference' => $reference,
            'refunded_at' => now(),
        ]);

        return back()->with('status', __('Refunded :amount to :name.', [
            'amount' => $payment->refundableLabel(),
            'name' => $payment->user?->name ?? __('the jobseeker'),
        ]));
    }

    private function refundReference(AppointmentPayment $payment, PayPalGateway $payPal): ?string
    {
        if ($payment->gateway_mode === 'sandbox' && $payment->gateway === 'paypal' && $payPal->isConfigured() && filled($payment->capture_reference)) {
            try {
                return $payPal->refundCapture($payment->capture_reference, $payment->refundable_minor, $payment->currency);
            } catch (\Throwable) {
                return null;
            }
        }

        if ($payment->gateway_mode === 'sandbox' && $payment->gateway === 'fonepay') {
            return 'FONEPAY-MANUAL-'.strtoupper(Str::random(10));
        }

        return 'DEMO-REFUND-'.strtoupper(Str::random(10));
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
