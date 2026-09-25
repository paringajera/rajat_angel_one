<?php

namespace App\Http\Controllers\pages;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Crm\CrmClient;
use App\Models\Crm\CrmLead;
use App\Models\Crm\CrmWhatsAppLog;

class UserProfile extends Controller
{
  public function index()
  {
    $user = Auth::user();

    // Dynamic CRM Metrics
    $totalClients = CrmClient::count();
    $totalLeads = CrmLead::count();
    $totalLogs = CrmWhatsAppLog::count();
    $totalAumFormatted = '₹' . number_format(CrmClient::sum('total_aum') ?: 0);

    return view('content.pages.pages-profile-user', compact(
      'user',
      'totalClients',
      'totalLeads',
      'totalLogs',
      'totalAumFormatted'
    ));
  }
}
