<?php

namespace App\Http\Controllers\pages;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\Crm\CrmClient;
use App\Models\Crm\CrmLead;
use App\Models\Crm\CrmWhatsAppLog;
use App\Models\Crm\CrmActivity;
use App\Models\Crm\CrmPartner;

class UserProfile extends Controller
{
  public function index()
  {
    $user = Auth::user() ?? User::first();

    // Dynamic CRM Metrics from DB
    $totalClients = CrmClient::count();
    $totalLeads = CrmLead::count();
    $totalLogs = CrmWhatsAppLog::count();
    $totalAumFormatted = '₹' . number_format(CrmClient::sum('total_aum') ?: 0);

    // Dynamic DB Activities
    $recentActivities = CrmActivity::with(['lead', 'client', 'creator'])->latest()->take(5)->get();

    // Dynamic DB Connections (Clients & Users)
    $connections = CrmClient::latest()->take(5)->get();

    // Dynamic DB Teams/Partners
    $partners = CrmPartner::latest()->take(5)->get();

    return view('content.pages.pages-profile-user', compact(
      'user',
      'totalClients',
      'totalLeads',
      'totalLogs',
      'totalAumFormatted',
      'recentActivities',
      'connections',
      'partners'
    ));
  }
}

