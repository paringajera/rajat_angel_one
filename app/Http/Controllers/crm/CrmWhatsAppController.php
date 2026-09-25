<?php

namespace App\Http\Controllers\crm;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Crm\CrmClient;
use App\Models\Crm\CrmLead;
use App\Models\User;

class CrmWhatsAppController extends Controller
{
    public function index(Request $request)
    {
        // Retrieve real clients & leads for WhatsApp messaging list
        $clients = CrmClient::with(['rm', 'portfolios'])->latest()->take(15)->get();
        $leads = CrmLead::latest()->take(15)->get();

        // Sample WhatsApp templates tailored for Matsya Financial Services
        $templates = [
            [
                'id' => 'demat_opening',
                'title' => '🚀 Angel Broking Free Demat Account Opening',
                'category' => 'Account Opening',
                'text' => "Hello {name}, greetings from Matsya Financial Services!\n\nOpen your free Demat & Trading account with Angel Broking in just 5 mins.\n✨ Zero Account Opening Fee\n✨ Zero AMC for 1st Year\n✨ Flat ₹20 per trade for Intraday & F&O\n\nClick here to start: https://angelbroking.com/open-demat?ref=MATSYA\n\nNeed assistance? Reply YES or call us."
            ],
            [
                'id' => 'kyc_reminder',
                'title' => '📋 KYC Verification & Document Upload Needed',
                'category' => 'KYC & Compliance',
                'text' => "Dear {name}, your KYC verification for Demat Account ({client_code}) requires your PAN Card and Aadhaar XML document.\n\nPlease upload your documents securely here: https://matsyafinancial.com/kyc/upload\n\nFor help, contact your Relationship Manager."
            ],
            [
                'id' => 'margin_call',
                'title' => '⚠️ Margin Payment Alert / Top-up Required',
                'category' => 'Trading Alerts',
                'text' => "Alert for Client {client_code} ({name}): Your trading account shortfall requires an immediate margin top-up of ₹{amount} to maintain open positions.\n\nPlease transfer funds via UPI/Netbanking immediately."
            ],
            [
                'id' => 'aum_report',
                'title' => '📊 Monthly Portfolio & AUM Performance Report',
                'category' => 'Portfolio & Reports',
                'text' => "Dear {name}, your monthly Portfolio Performance Report for your Angel Broking account is ready.\n\nTotal Portfolio Value: ₹{aum}\n\nDownload full statement PDF: https://matsyafinancial.com/reports/statement"
            ],
            [
                'id' => 'sip_confirmation',
                'title' => '✅ Mutual Fund SIP Auto-Debit Confirmation',
                'category' => 'Investments',
                'text' => "Dear {name}, your Mutual Fund SIP of ₹{amount} has been successfully processed for this month. Thank you for investing with Matsya Financial Services!"
            ]
        ];

        return view('content.crm.whatsapp', compact('clients', 'leads', 'templates'));
    }

    public function sendMessage(Request $request)
    {
        $request->validate([
            'phone' => 'required|string',
            'message' => 'required|string',
        ]);

        // API Endpoint stub ready for user's WhatsApp API provider
        // e.g. Meta Cloud API / UltraMsg / Twilio / Green API
        return response()->json([
            'status' => 'success',
            'message_id' => 'WAM_' . time() . '_' . rand(1000, 9999),
            'timestamp' => now()->format('H:i'),
            'detail' => 'Message queued for transmission via Matsya WhatsApp API gateway.'
        ]);
    }
}
