<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AdminSegment;
use App\Enums\AppointmentPaymentStatus;
use App\Enums\UserRole;
use App\Enums\VacancyUnlockStatus;
use App\Http\Controllers\Controller;
use App\Models\AppointmentPayment;
use App\Models\MeetingRequest;
use App\Models\User;
use App\Models\VacancyUnlock;
use App\Services\CandidateAccess\CandidateUnlockPricing;
use App\Services\Payments\AppointmentDepositPricing;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, CandidateUnlockPricing $pricing, AppointmentDepositPricing $appointmentPricing): View|Response
    {
        $user = $request->user();

        if (! $user->canAccessAdminSegment('overview')) {
            foreach (AdminSegment::cases() as $segment) {
                if ($segment !== AdminSegment::Overview && $user->canAccessAdminSegment($segment->value)) {
                    return redirect()->to($segment->defaultRoute());
                }
            }

            abort(403);
        }

        // One aggregate query for all user counts (was seven separate count() queries).
        $userCounts = User::query()
            ->selectRaw(
                'COUNT(*) as users,
                SUM(role = ?) as students,
                SUM(role = ?) as employers,
                SUM(role = ?) as hosts,
                SUM(suspended_at IS NOT NULL) as suspended,
                SUM(is_host = 1 AND host_verified_at IS NOT NULL) as verified_hosts,
                SUM(is_host = 1 AND host_verified_at IS NULL) as unverified_hosts',
                [UserRole::Student->value, UserRole::Employer->value, UserRole::Host->value]
            )
            ->first();

        $counts = [
            'users' => (int) $userCounts->users,
            'students' => (int) $userCounts->students,
            'employers' => (int) $userCounts->employers,
            'hosts' => (int) $userCounts->hosts,
            'suspended' => (int) $userCounts->suspended,
            'verified_hosts' => (int) $userCounts->verified_hosts,
            'unverified_hosts' => (int) $userCounts->unverified_hosts,
            'meeting_requests' => MeetingRequest::query()->pending()->count(),
        ];

        $monthStart = now()->startOfMonth()->subMonths(11);

        // Monthly totals via SQL aggregation (was: load every paid row into
        // PHP and group there, which grows without bound). Cached briefly
        // because this dashboard is hit often and the chart tolerates 60s
        // of staleness.
        /** @var array{months: array<int, string>, totals: array<int, float>, refunded: array<int, float>} $chart */
        $chart = Cache::remember('admin-dashboard-chart', 60, function () use ($monthStart): array {
            $vacancyByMonth = VacancyUnlock::query()
                ->selectRaw("DATE_FORMAT(paid_at, '%Y-%m') as month, SUM(amount) as total")
                ->where('status', VacancyUnlockStatus::Paid)
                ->whereNotNull('paid_at')
                ->where('paid_at', '>=', $monthStart)
                ->groupBy('month')
                ->pluck('total', 'month')
                ->map(fn (mixed $total): int => (int) $total);

            $appointmentByMonth = AppointmentPayment::query()
                ->selectRaw("DATE_FORMAT(paid_at, '%Y-%m') as month, SUM(amount_minor) as total")
                ->whereIn('status', [AppointmentPaymentStatus::Paid, AppointmentPaymentStatus::RefundedPartial, AppointmentPaymentStatus::Forfeited])
                ->whereNotNull('paid_at')
                ->where('paid_at', '>=', $monthStart)
                ->groupBy('month')
                ->pluck('total', 'month')
                ->map(fn (mixed $total): int => (int) $total);

            $refundedByMonth = AppointmentPayment::query()
                ->selectRaw("DATE_FORMAT(refunded_at, '%Y-%m') as month, SUM(refundable_minor) as total")
                ->where('status', AppointmentPaymentStatus::RefundedPartial)
                ->whereNotNull('refunded_at')
                ->where('refunded_at', '>=', $monthStart)
                ->groupBy('month')
                ->pluck('total', 'month')
                ->map(fn (mixed $total): int => (int) $total);

            $months = [];
            $totals = [];
            $refunded = [];

            foreach (CarbonPeriod::create($monthStart, '1 month', now()->startOfMonth()) as $month) {
                $key = $month->format('Y-m');
                $months[] = $month->format('M');
                $totals[] = round(((int) $vacancyByMonth->get($key, 0) + (int) $appointmentByMonth->get($key, 0)) / 100, 2);
                $refunded[] = round(((int) $refundedByMonth->get($key, 0)) / 100, 2);
            }

            return ['months' => $months, 'totals' => $totals, 'refunded' => $refunded];
        });

        $chartMonths = $chart['months'];
        $chartTotals = $chart['totals'];
        $chartRefunded = $chart['refunded'];

        $totalMinor = (int) round(array_sum($chartTotals) * 100);
        $refundedMinor = (int) round(array_sum($chartRefunded) * 100);

        return view('admin.dashboard', [
            'counts' => $counts,
            'chartMonths' => $chartMonths,
            'chartTotals' => $chartTotals,
            'chartRefunded' => $chartRefunded,
            'chartTotalLabel' => $pricing->formatAmount($totalMinor),
            'chartRefundedLabel' => $appointmentPricing->formatAmount($refundedMinor),
            'chartCurrencySymbol' => (string) config('livwork.currencies.'.$pricing->currency(), $pricing->currency().' '),
            'chartRangeLabel' => $monthStart->format('M Y').' – '.now()->format('M Y'),
        ]);
    }
}
