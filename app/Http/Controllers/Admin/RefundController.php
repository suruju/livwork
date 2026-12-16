<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\RefundAppointmentPayment;
use App\Http\Controllers\Controller;
use App\Models\AppointmentPayment;
use App\Services\Payments\AppointmentDepositPricing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RefundController extends Controller
{
    public function __invoke(Request $request, AppointmentDepositPricing $pricing): View
    {
        $segment = $this->queryString($request, 'segment') ?? 'pending';
        $segment = in_array($segment, ['pending', 'refunded'], true) ? $segment : 'pending';
        $search = $this->queryString($request, 'search');

        $payments = AppointmentPayment::query()
            ->with(['user', 'studentProfile.user', 'vacancy', 'company'])
            ->when($segment === 'pending', fn (Builder $query): Builder => $query->pendingRefund())
            ->when($segment === 'refunded', fn (Builder $query): Builder => $query->refunded())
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
            ->when($segment === 'pending', fn (Builder $query): Builder => $query->orderByDesc('paid_at')->orderByDesc('id'))
            ->when($segment === 'refunded', fn (Builder $query): Builder => $query->orderByDesc('refunded_at')->orderByDesc('id'))
            ->paginate(15)
            ->withQueryString();

        $pendingQuery = AppointmentPayment::query()->pendingRefund();
        $refundedQuery = AppointmentPayment::query()->refunded();

        return view('admin.refunds.index', [
            'segment' => $segment,
            'search' => $search ?? '',
            'payments' => $payments,
            'pendingCount' => (clone $pendingQuery)->count(),
            'pendingTotalLabel' => $pricing->formatAmount((int) (clone $pendingQuery)->sum('refundable_minor')),
            'refundedCount' => (clone $refundedQuery)->count(),
            'refundedTotalLabel' => $pricing->formatAmount((int) (clone $refundedQuery)->sum('refundable_minor')),
        ]);
    }

    public function refund(Request $request, AppointmentPayment $payment, RefundAppointmentPayment $refunder): RedirectResponse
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
