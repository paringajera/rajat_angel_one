<?php

namespace App\Http\Controllers\dashboard;

use App\Http\Controllers\Controller;
use App\Models\Angel\AngelClient;
use App\Models\Crm\CrmActivity;
use App\Models\Crm\CrmClient;
use App\Models\Crm\CrmCommission;
use App\Models\Crm\CrmLead;
use App\Models\Crm\CrmProduct;
use App\Models\Crm\CrmRevenue;
use App\Models\Crm\CrmServiceRequest;
use App\Models\Crm\CrmTransaction;
use App\Models\Crm\CrmWhatsAppLog;
use Carbon\Carbon;

class Analytics extends Controller
{
  public function index()
  {
    $now = Carbon::now();
    $today = Carbon::today();
    $user = auth()->user();

    // ---------------------------------------------------------------
    // Gamification card
    // ---------------------------------------------------------------
    $todaysFollowups = CrmActivity::whereDate('due_date', $today)->where('status', 'Pending')->count();
    $overdueFollowups = CrmActivity::whereDate('due_date', '<', $today)->where('status', 'Pending')->count();
    $completedToday = CrmActivity::whereDate('updated_at', $today)->where('status', 'Completed')->count();
    $gamification = [
      'name' => $user->name ?? 'User',
      'todays_followups' => $todaysFollowups,
      'overdue_followups' => $overdueFollowups,
      'completed_today' => $completedToday,
    ];

    // ---------------------------------------------------------------
    // Total Clients (last 4 months growth)
    // ---------------------------------------------------------------
    $angelTotal = AngelClient::count();
    $crmTotal = CrmClient::count();
    $totalClients = $angelTotal + $crmTotal;
    $fourMonthsAgo = $now->copy()->subMonths(4);
    $eightMonthsAgo = $now->copy()->subMonths(8);
    $newClients4m = AngelClient::where('created_at', '>=', $fourMonthsAgo)->count()
      + CrmClient::where('created_at', '>=', $fourMonthsAgo)->count();
    $newClientsPrev4m = AngelClient::whereBetween('created_at', [$eightMonthsAgo, $fourMonthsAgo])->count()
      + CrmClient::whereBetween('created_at', [$eightMonthsAgo, $fourMonthsAgo])->count();
    $clientsCard = [
      'total' => $totalClients,
      'growth' => $this->pctChange($newClients4m, $newClientsPrev4m),
    ];

    // ---------------------------------------------------------------
    // WhatsApp messages (last 6 months line chart)
    // ---------------------------------------------------------------
    $waMonths = [];
    for ($i = 5; $i >= 0; $i--) {
      $m = $now->copy()->startOfMonth()->subMonths($i);
      $waMonths[] = CrmWhatsAppLog::whereBetween('created_at', [$m, $m->copy()->endOfMonth()])->count();
    }
    $whatsappCard = [
      'total' => array_sum($waMonths),
      'growth' => $this->pctChange($waMonths[5], $waMonths[4]),
      'series' => $waMonths,
    ];

    // ---------------------------------------------------------------
    // Total Transactions (this week vs last week, by weekday) + Report
    // ---------------------------------------------------------------
    $weekStart = $now->copy()->startOfWeek(Carbon::MONDAY);
    $lastWeekStart = $weekStart->copy()->subWeek();
    $thisWeek = [];
    $lastWeek = [];
    for ($d = 0; $d < 7; $d++) {
      $thisWeek[] = CrmTransaction::whereDate('transaction_date', $weekStart->copy()->addDays($d))->count();
      $lastWeek[] = CrmTransaction::whereDate('transaction_date', $lastWeekStart->copy()->addDays($d))->count();
    }
    $thisWeekAmount = (float) CrmTransaction::whereBetween('transaction_date', [$weekStart, $weekStart->copy()->endOfWeek(Carbon::SUNDAY)])->sum('amount');
    $lastWeekAmount = (float) CrmTransaction::whereBetween('transaction_date', [$lastWeekStart, $weekStart->copy()->subDay()])->sum('amount');

    $monthStart = $now->copy()->startOfMonth();
    $lastMonthStart = $monthStart->copy()->subMonth();
    $lastMonthEnd = $monthStart->copy()->subDay()->endOfDay();
    $lastMonthTxnAmount = (float) CrmTransaction::whereBetween('transaction_date', [$lastMonthStart, $lastMonthEnd])->sum('amount');
    $thisMonthRevenue = (float) CrmRevenue::where('revenue_date', '>=', $monthStart)->sum('revenue_amount');
    $lastMonthRevenue = (float) CrmRevenue::whereBetween('revenue_date', [$lastMonthStart, $lastMonthEnd])->sum('revenue_amount');

    $transactionsChart = [
      'this_week' => $thisWeek,
      'last_week' => $lastWeek,
    ];
    $report = [
      'last_month_amount' => $lastMonthTxnAmount,
      'count_change' => $this->pctChange(array_sum($thisWeek), array_sum($lastWeek)),
      'amount_change' => $this->pctChange($thisWeekAmount, $lastWeekAmount),
      'performance' => $this->pctChange($thisMonthRevenue, $lastMonthRevenue),
    ];

    // ---------------------------------------------------------------
    // Performance radar (Revenue vs Commission, last 6 months)
    // ---------------------------------------------------------------
    $perf = ['categories' => [], 'revenue' => [], 'commission' => []];
    for ($i = 5; $i >= 0; $i--) {
      $m = $now->copy()->startOfMonth()->subMonths($i);
      $e = $m->copy()->endOfMonth();
      $perf['categories'][] = $m->format('M');
      $perf['revenue'][] = round((float) CrmRevenue::whereBetween('revenue_date', [$m, $e])->sum('revenue_amount'), 2);
      $perf['commission'][] = round((float) CrmCommission::whereBetween('created_at', [$m, $e])->sum('commission_amount'), 2);
    }

    // ---------------------------------------------------------------
    // Product statistics (business per product)
    // ---------------------------------------------------------------
    $productStats = CrmProduct::query()
      ->withSum('transactions as business_amount', 'amount')
      ->orderByDesc('business_amount')
      ->orderBy('name')
      ->limit(5)
      ->get();

    // ---------------------------------------------------------------
    // Small widgets
    // ---------------------------------------------------------------
    // Total Revenue: last 4 months revenue vs commission
    $revenueChart = ['earning' => [], 'expense' => []];
    for ($i = 3; $i >= 0; $i--) {
      $m = $now->copy()->startOfMonth()->subMonths($i);
      $e = $m->copy()->endOfMonth();
      $revenueChart['earning'][] = round((float) CrmRevenue::whereBetween('revenue_date', [$m, $e])->sum('revenue_amount'), 2);
      $revenueChart['expense'][] = round((float) CrmCommission::whereBetween('created_at', [$m, $e])->sum('commission_amount'), 2);
    }
    $rev4m = array_sum($revenueChart['earning']);
    $revPrev4m = (float) CrmRevenue::whereBetween('revenue_date', [
      $now->copy()->startOfMonth()->subMonths(7), $now->copy()->startOfMonth()->subMonths(4)->subDay(),
    ])->sum('revenue_amount');
    $revenueCard = ['total' => $rev4m, 'growth' => $this->pctChange($rev4m, $revPrev4m)];

    // Total Sales: transaction amount last 6 months
    $sixMonthsAgo = $now->copy()->subMonths(6);
    $sales6m = (float) CrmTransaction::where('transaction_date', '>=', $sixMonthsAgo)->sum('amount');
    $salesPrev6m = (float) CrmTransaction::whereBetween('transaction_date', [$now->copy()->subMonths(12), $sixMonthsAgo])->sum('amount');
    $salesCard = ['total' => $sales6m, 'growth' => $this->pctChange($sales6m, $salesPrev6m)];

    // Total Leads: last one year
    $yearAgo = $now->copy()->subYear();
    $leads1y = CrmLead::where('created_at', '>=', $yearAgo)->count();
    $leadsPrev1y = CrmLead::whereBetween('created_at', [$now->copy()->subYears(2), $yearAgo])->count();
    $leadsCard = ['total' => $leads1y, 'growth' => $this->pctChange($leads1y, $leadsPrev1y)];

    // Overview: total AUM + active client ratio
    $totalAum = (float) AngelClient::sum('equity_aum') + (float) AngelClient::sum('mf_aum') + (float) CrmClient::sum('total_aum');
    $activeClients = AngelClient::where('status', 'Active')->count() + CrmClient::where('status', 'Active')->count();
    $overviewCard = [
      'aum' => $totalAum,
      'active_pct' => $totalClients > 0 ? round($activeClients / $totalClients * 100) : 0,
    ];

    // ---------------------------------------------------------------
    // Leads by region (top 5 states)
    // ---------------------------------------------------------------
    $regionRows = CrmLead::selectRaw("COALESCE(NULLIF(TRIM(state), ''), 'Unknown') as region, COUNT(*) as total")
      ->groupBy('region')
      ->orderByDesc('total')
      ->limit(5)
      ->get();
    $leadRegions = [
      'total' => CrmLead::count(),
      'categories' => $regionRows->pluck('region')->values(),
      'data' => $regionRows->pluck('total')->map(fn ($v) => (int) $v)->values(),
    ];

    // ---------------------------------------------------------------
    // Top referral (lead) sources
    // ---------------------------------------------------------------
    $sourceCounts = CrmLead::selectRaw("COALESCE(NULLIF(TRIM(source), ''), 'Other') as src, COUNT(*) as total")
      ->groupBy('src')
      ->orderByDesc('total')
      ->limit(4)
      ->get();
    $referralSources = $sourceCounts->map(function ($row) {
      $query = CrmLead::with('product')->latest()->limit(5);
      $row->src === 'Other'
        ? $query->where(fn ($q) => $q->whereNull('source')->orWhere('source', '')->orWhere('source', 'Other'))
        : $query->where('source', $row->src);

      return [
        'source' => $row->src,
        'total' => (int) $row->total,
        'icon' => $this->sourceIcon($row->src),
        'leads' => $query->get(),
      ];
    });

    // ---------------------------------------------------------------
    // Monthly business (last 7 months): revenue vs commission, net line
    // ---------------------------------------------------------------
    $weekly = ['categories' => [], 'earning' => [], 'expense' => [], 'net' => []];
    for ($i = 6; $i >= 0; $i--) {
      $m = $now->copy()->startOfMonth()->subMonths($i);
      $e = $m->copy()->endOfMonth();
      $earn = round((float) CrmRevenue::whereBetween('revenue_date', [$m, $e])->sum('revenue_amount'), 2);
      $exp = round((float) CrmCommission::whereBetween('created_at', [$m, $e])->sum('commission_amount'), 2);
      $weekly['categories'][] = $m->format('M');
      $weekly['earning'][] = $earn;
      $weekly['expense'][] = -$exp;
      $weekly['net'][] = round($earn - $exp, 2);
    }
    $salesSummary = [
      'total_sales' => (float) CrmTransaction::where('transaction_date', '>=', $now->copy()->startOfMonth()->subMonths(6))->sum('amount'),
      'net_income' => array_sum($weekly['earning']),
      'expense' => abs(array_sum($weekly['expense'])),
    ];

    // ---------------------------------------------------------------
    // WhatsApp activity by weekday (last 90 days)
    // ---------------------------------------------------------------
    $dayCounts = array_fill(0, 7, 0); // 0 = Sunday
    CrmWhatsAppLog::where('created_at', '>=', $now->copy()->subDays(90))
      ->selectRaw('DAYOFWEEK(created_at) as dow, COUNT(*) as total')
      ->groupBy('dow')
      ->get()
      ->each(function ($r) use (&$dayCounts) {
        $dayCounts[((int) $r->dow) - 1] = (int) $r->total;
      });
    $dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    $maxDay = array_keys($dayCounts, max($dayCounts))[0];
    $visitsByDay = [
      'data' => $dayCounts,
      'total' => array_sum($dayCounts),
      'top_day' => $dayNames[$maxDay],
      'top_count' => $dayCounts[$maxDay],
    ];

    // ---------------------------------------------------------------
    // Activity timeline (latest CRM events)
    // ---------------------------------------------------------------
    $timeline = collect();
    CrmActivity::with(['lead', 'client', 'assignedUser'])->latest()->limit(3)->get()->each(function ($a) use ($timeline) {
      $person = $a->client->name ?? $a->lead->name ?? null;
      $timeline->push([
        'color' => 'primary',
        'title' => ($a->activity_type ? $a->activity_type . ': ' : '') . $a->subject,
        'description' => $a->description ?: ('Status: ' . $a->status . ($a->due_date ? ' • Due ' . Carbon::parse($a->due_date)->format('d M Y') : '')),
        'person' => $person,
        'person_sub' => $a->client ? 'Client' : ($a->lead ? 'Lead' : null),
        'assigned' => $a->assignedUser->name ?? null,
        'time' => $a->created_at,
      ]);
    });
    CrmTransaction::with(['client', 'product'])->latest()->limit(3)->get()->each(function ($t) use ($timeline) {
      $timeline->push([
        'color' => 'success',
        'title' => ($t->transaction_type ?? 'Transaction') . ' of ₹' . number_format((float) $t->amount, 2),
        'description' => ($t->product->name ?? 'Product') . ' • ' . ($t->transaction_number ?? '') . ' • ' . $t->status,
        'person' => $t->client->name ?? null,
        'person_sub' => $t->client ? 'Client' : null,
        'assigned' => null,
        'time' => $t->created_at,
      ]);
    });
    CrmLead::with('assignedUser')->latest()->limit(3)->get()->each(function ($l) use ($timeline) {
      $timeline->push([
        'color' => 'info',
        'title' => 'New lead: ' . $l->name,
        'description' => 'Source: ' . ($l->source ?? 'N/A') . ' • Status: ' . $l->status,
        'person' => $l->name,
        'person_sub' => $l->mobile,
        'assigned' => $l->assignedUser->name ?? null,
        'time' => $l->created_at,
      ]);
    });
    CrmServiceRequest::with('client')->latest()->limit(2)->get()->each(function ($s) use ($timeline) {
      $timeline->push([
        'color' => 'warning',
        'title' => 'Service request: ' . $s->subject,
        'description' => ($s->ticket_number ?? '') . ' • ' . ($s->category ?? '') . ' • ' . $s->status,
        'person' => $s->client->name ?? null,
        'person_sub' => $s->client ? 'Client' : null,
        'assigned' => null,
        'time' => $s->created_at,
      ]);
    });
    $timeline = $timeline->sortByDesc('time')->take(4)->values();

    $analyticsData = [
      'whatsapp' => $whatsappCard['series'],
      'transactions' => $transactionsChart,
      'performance' => $perf,
      'revenue' => $revenueChart,
      'overview' => $overviewCard['active_pct'],
      'regions' => ['categories' => $leadRegions['categories'], 'data' => $leadRegions['data']],
      'weekly' => $weekly,
      'visitsByDay' => $visitsByDay['data'],
    ];

    return view('content.dashboard.dashboards-analytics', compact(
      'gamification', 'clientsCard', 'whatsappCard', 'report', 'productStats',
      'revenueCard', 'salesCard', 'leadsCard', 'overviewCard', 'leadRegions',
      'referralSources', 'salesSummary', 'visitsByDay', 'timeline', 'analyticsData'
    ));
  }

  /**
   * Percentage change; null when there is nothing to compare.
   */
  private function pctChange(float $current, float $previous): ?float
  {
    if ($previous == 0) {
      return $current > 0 ? 100.0 : null;
    }
    return round((($current - $previous) / abs($previous)) * 100, 1);
  }

  /**
   * Brand image for known sources, otherwise a Remix icon class.
   */
  private function sourceIcon(string $source): array
  {
    $s = strtolower($source);
    return match (true) {
      str_contains($s, 'google') => ['img' => 'assets/img/icons/brands/google.png'],
      str_contains($s, 'facebook') || str_contains($s, 'meta') => ['img' => 'assets/img/icons/brands/facebook-rounded.png'],
      str_contains($s, 'instagram') => ['img' => 'assets/img/icons/brands/instagram-rounded.png'],
      str_contains($s, 'reddit') => ['img' => 'assets/img/icons/brands/reddit-rounded.png'],
      str_contains($s, 'linkedin') => ['img' => 'assets/img/icons/brands/linkedin.png'],
      str_contains($s, 'whatsapp') => ['ri' => 'ri-whatsapp-line', 'color' => 'success'],
      str_contains($s, 'web') => ['ri' => 'ri-global-line', 'color' => 'info'],
      str_contains($s, 'referral') || str_contains($s, 'partner') => ['ri' => 'ri-user-shared-line', 'color' => 'warning'],
      str_contains($s, 'call') || str_contains($s, 'phone') => ['ri' => 'ri-phone-line', 'color' => 'primary'],
      str_contains($s, 'email') => ['ri' => 'ri-mail-line', 'color' => 'danger'],
      default => ['ri' => 'ri-links-line', 'color' => 'secondary'],
    };
  }
}
