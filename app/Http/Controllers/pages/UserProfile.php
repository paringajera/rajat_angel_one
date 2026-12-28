<?php

namespace App\Http\Controllers\pages;

use App\Http\Controllers\Controller;
use App\Models\Angel\AngelClient;
use App\Models\Angel\AngelClientFollowup;
use App\Models\Angel\AngelRevenueDrilldown;
use App\Models\Crm\CrmActivity;
use App\Models\Crm\CrmClient;
use App\Models\Crm\CrmLead;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class UserProfile extends Controller
{
    public function index()
    {
        $user = Auth::user() ?? User::firstOrFail();
        $isAdmin = $user->isAdmin();
        $assignedCodes = $isAdmin ? null : $user->assignedAngelClientCodes();
        $scopedCodes = $isAdmin ? null : (!empty($assignedCodes) ? $assignedCodes : ['__NONE__']);

        $scopeAngel = function ($query) use ($scopedCodes) {
            if ($scopedCodes !== null) {
                $query->whereIn('client_code', $scopedCodes);
            }
            return $query;
        };

        // Real Scoped Metrics
        $angelClientsCount = $scopeAngel(AngelClient::query())->count();
        $crmClientsCount = $isAdmin
            ? CrmClient::count()
            : CrmClient::where('rm_id', $user->id)->count();
        $totalClients = $angelClientsCount + $crmClientsCount;

        $totalLeads = $isAdmin
            ? CrmLead::count()
            : CrmLead::where('assigned_to', $user->id)->count();

        $followupsQuery = AngelClientFollowup::with(['client', 'creator']);
        if ($scopedCodes !== null) {
            $followupsQuery->where(function ($q) use ($scopedCodes, $user) {
                $q->whereIn('client_code', $scopedCodes)
                  ->orWhere('created_by', $user->id);
            });
        }
        $totalFollowups = (clone $followupsQuery)->count();
        $recentFollowups = (clone $followupsQuery)->orderByDesc('created_at')->orderByDesc('id')->take(10)->get();

        $angelEquityAum = (float) $scopeAngel(AngelClient::query())->sum('equity_aum');
        $angelMfAum = (float) $scopeAngel(AngelClient::query())->sum('mf_aum');
        $crmAum = (float) ($isAdmin ? CrmClient::sum('total_aum') : CrmClient::where('rm_id', $user->id)->sum('total_aum'));
        $totalAum = $angelEquityAum + $angelMfAum + $crmAum;
        $totalAumFormatted = $totalAum >= 10000000
            ? '₹' . number_format($totalAum / 10000000, 2) . ' Cr'
            : ($totalAum >= 100000 ? '₹' . number_format($totalAum / 100000, 2) . ' L' : '₹' . number_format($totalAum, 0));

        $totalRevenueShare = (float) $scopeAngel(AngelRevenueDrilldown::query())->sum('your_share');
        $totalRevenueFormatted = '₹' . number_format($totalRevenueShare, 2);

        // Real Activity Timeline (combining AngelClientFollowup + CrmActivity for this user)
        $crmActivitiesQuery = CrmActivity::with(['lead', 'client', 'creator']);
        if (!$isAdmin) {
            $crmActivitiesQuery->where(function ($q) use ($user) {
                $q->where('assigned_to', $user->id)->orWhere('created_by', $user->id);
            });
        }
        $crmActivities = $crmActivitiesQuery->latest()->take(5)->get();

        $timelineItems = collect();
        foreach ($recentFollowups->take(5) as $f) {
            $timelineItems->push((object) [
                'source' => 'followup',
                'title' => $f->title ?: ($f->entry_type . ' - ' . ($f->client->client_name ?? $f->client_code)),
                'badge' => $f->entry_type,
                'description' => $f->note,
                'client_label' => ($f->client->client_name ?? $f->client_code) . ' (' . $f->client_code . ')',
                'url' => route('angel.clients.show', ['id' => $f->client->id ?? $f->client_code, 'tab' => 'followup-note', 'followup_id' => $f->id]) . '#followupNoteForm',
                'user_name' => $f->creator->name ?? $user->name,
                'created_at' => $f->created_at,
            ]);
        }
        foreach ($crmActivities as $act) {
            $timelineItems->push((object) [
                'source' => 'activity',
                'title' => $act->subject ?? $act->activity_type ?? 'CRM Activity',
                'badge' => $act->activity_type ?? 'Activity',
                'description' => $act->description ?: 'Activity recorded in CRM.',
                'client_label' => $act->client ? ($act->client->name . ' (' . $act->client->client_code . ')') : ($act->lead ? ($act->lead->name . ' (Lead)') : null),
                'url' => $act->client ? route('crm.clients.show', $act->client->id) : ($act->lead ? route('crm.leads.show', $act->lead->id) : null),
                'user_name' => $act->creator->name ?? $user->name,
                'created_at' => $act->created_at,
            ]);
        }
        $recentActivities = $timelineItems->sortByDesc('created_at')->take(6)->values();

        // Assigned Angel Clients (or latest Angel Clients for Admin)
        $assignedClients = $isAdmin
            ? AngelClient::orderByDesc('updated_at')->take(6)->get()
            : $user->assignedAngelClients()->orderBy('client_name')->take(6)->get();

        // Real Login History for this user
        $loginHistories = $user->loginHistories()->limit(6)->get();

        return view('content.pages.pages-profile-user', compact(
            'user',
            'isAdmin',
            'totalClients',
            'angelClientsCount',
            'totalLeads',
            'totalFollowups',
            'totalAumFormatted',
            'totalRevenueFormatted',
            'recentActivities',
            'recentFollowups',
            'assignedClients',
            'loginHistories'
        ));
    }
}
