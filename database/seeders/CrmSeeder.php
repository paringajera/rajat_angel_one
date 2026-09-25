<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Crm\CrmSetting;
use App\Models\Crm\CrmPartner;
use App\Models\Crm\CrmProduct;
use App\Models\Crm\CrmCampaign;
use App\Models\Crm\CrmLead;
use App\Models\Crm\CrmProspect;
use App\Models\Crm\CrmClient;
use App\Models\Crm\CrmApplication;
use App\Models\Crm\CrmActivity;
use App\Models\Crm\CrmTransaction;
use App\Models\Crm\CrmPortfolio;
use App\Models\Crm\CrmRevenue;
use App\Models\Crm\CrmCommission;
use App\Models\Crm\CrmDocument;
use App\Models\Crm\CrmKyc;
use App\Models\Crm\CrmServiceRequest;
use App\Models\Crm\CrmTask;
use App\Models\Crm\CrmNote;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class CrmSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Users / Team Members
        $rm1 = User::firstOrCreate(
            ['email' => 'rajesh.rm@angelbroking-partner.com'],
            [
                'name' => 'Rajesh Sharma',
                'password' => Hash::make('password'),
                'role' => 'Relationship Manager',
                'mobile' => '+91 98765 43210',
                'employee_code' => 'EMP-1001',
                'designation' => 'Senior Relationship Manager',
                'status' => 'Active',
            ]
        );

        $rm2 = User::firstOrCreate(
            ['email' => 'priya.sales@angelbroking-partner.com'],
            [
                'name' => 'Priya Patel',
                'password' => Hash::make('password'),
                'role' => 'Sales Executive',
                'mobile' => '+91 98765 43211',
                'employee_code' => 'EMP-1002',
                'designation' => 'Sales Executive',
                'status' => 'Active',
            ]
        );

        $rm3 = User::firstOrCreate(
            ['email' => 'amit.tele@angelbroking-partner.com'],
            [
                'name' => 'Amit Kumar',
                'password' => Hash::make('password'),
                'role' => 'Telecaller',
                'mobile' => '+91 98765 43212',
                'employee_code' => 'EMP-1003',
                'designation' => 'Senior Telecalling Specialist',
                'status' => 'Active',
            ]
        );

        $adminUser = User::firstOrCreate(
            ['email' => 'admin@angelbroking-partner.com'],
            [
                'name' => 'Admin User',
                'password' => Hash::make('password'),
                'role' => 'Super Admin',
                'mobile' => '+91 98765 00000',
                'employee_code' => 'ADM-0001',
                'designation' => 'Principal Business Partner',
                'status' => 'Active',
            ]
        );

        // 2. Default Settings
        $settings = [
            ['key' => 'lead_sources', 'label' => 'Lead Sources', 'value' => json_encode(['Website', 'WhatsApp', 'Facebook', 'Instagram', 'Google', 'Referral', 'Existing Client', 'Partner', 'Campaign', 'Walk-in', 'Calling', 'Other']), 'type' => 'array', 'group' => 'lead'],
            ['key' => 'lead_statuses', 'label' => 'Lead Statuses', 'value' => json_encode(['New', 'Contacted', 'Interested', 'Follow-up', 'Meeting', 'Application', 'Converted', 'Not Interested', 'Lost', 'Duplicate']), 'type' => 'array', 'group' => 'lead'],
            ['key' => 'pipeline_stages', 'label' => 'Pipeline Stages', 'value' => json_encode(['New', 'Contacted', 'Interested', 'Meeting', 'Product Discussion', 'Proposal', 'Application', 'KYC', 'Converted', 'Lost']), 'type' => 'array', 'group' => 'pipeline'],
            ['key' => 'product_categories', 'label' => 'Product Categories', 'value' => json_encode(['Equity', 'Mutual Funds', 'IPO', 'Bonds', 'ETFs', 'Insurance', 'Loans', 'Fixed Deposits', 'PMS', 'AIF', 'NPS', 'Other']), 'type' => 'array', 'group' => 'product'],
            ['key' => 'activity_types', 'label' => 'Activity Types', 'value' => json_encode(['Call', 'WhatsApp', 'Email', 'Meeting', 'Follow-up', 'Demo', 'Product Discussion', 'Document Collection', 'KYC', 'Application', 'Service', 'Other']), 'type' => 'array', 'group' => 'activity'],
            ['key' => 'document_types', 'label' => 'Document Types', 'value' => json_encode(['PAN', 'Aadhaar', 'Address Proof', 'Bank Proof', 'KYC', 'Application Form', 'Agreement', 'Statement', 'Other']), 'type' => 'array', 'group' => 'document'],
        ];

        foreach ($settings as $setting) {
            CrmSetting::updateOrCreate(['key' => $setting['key']], $setting);
        }

        // 3. Financial Products
        $p1 = CrmProduct::firstOrCreate(
            ['name' => 'Angel One Demat & Trading Account'],
            [
                'category' => 'Equity',
                'provider' => 'Angel One Broking',
                'description' => 'Zero brokerage on equity delivery, flat Rs. 20 for F&O, Intraday & Commodities.',
                'eligibility' => 'PAN Card, Aadhaar, Bank Account, Mobile linked with Aadhaar',
                'min_investment' => 0.00,
                'commission_type' => 'Fixed',
                'commission_rate' => 500.00,
                'status' => 'Active',
                'required_documents' => ['PAN', 'Aadhaar', 'Bank Proof'],
            ]
        );

        $p2 = CrmProduct::firstOrCreate(
            ['name' => 'HDFC Top 100 Mutual Fund'],
            [
                'category' => 'Mutual Funds',
                'provider' => 'HDFC Mutual Fund',
                'description' => 'Large-cap equity scheme seeking long-term capital appreciation.',
                'eligibility' => 'KYC Verified Investor',
                'min_investment' => 500.00,
                'commission_type' => 'Percentage',
                'commission_rate' => 1.25,
                'status' => 'Active',
                'required_documents' => ['PAN', 'KYC'],
            ]
        );

        $p3 = CrmProduct::firstOrCreate(
            ['name' => 'SBI Wealth Portfolio PMS'],
            [
                'category' => 'PMS',
                'provider' => 'SBI Funds Management',
                'description' => 'Discretionary Portfolio Management Services focusing on high-growth Indian equities.',
                'eligibility' => 'HNI Investors',
                'min_investment' => 5000000.00,
                'commission_type' => 'Percentage',
                'commission_rate' => 2.50,
                'status' => 'Active',
                'required_documents' => ['PAN', 'Aadhaar', 'Bank Proof', 'Agreement'],
            ]
        );

        $p4 = CrmProduct::firstOrCreate(
            ['name' => 'NTPC Green Energy IPO'],
            [
                'category' => 'IPO',
                'provider' => 'Angel One ASBA IPO Services',
                'description' => 'Initial Public Offering for green energy leader with high growth potential.',
                'eligibility' => 'Active Demat Account Holder',
                'min_investment' => 14800.00,
                'commission_type' => 'Fixed',
                'commission_rate' => 150.00,
                'status' => 'Active',
                'required_documents' => ['PAN', 'Demat Account'],
            ]
        );

        $p5 = CrmProduct::firstOrCreate(
            ['name' => 'Max Life Term Insurance Plan'],
            [
                'category' => 'Insurance',
                'provider' => 'Max Life Insurance',
                'description' => 'Comprehensive term life cover with critical illness rider options.',
                'eligibility' => 'Age 18-65 years',
                'min_investment' => 12000.00,
                'commission_type' => 'Percentage',
                'commission_rate' => 15.00,
                'status' => 'Active',
                'required_documents' => ['PAN', 'Aadhaar', 'Income Proof'],
            ]
        );

        // 4. Partners
        $partner1 = CrmPartner::firstOrCreate(
            ['partner_code' => 'AP-MUM-01'],
            [
                'name' => 'Apex Financial Advisory',
                'contact_person' => 'Sanjay Mehta',
                'mobile' => '+91 99887 76655',
                'email' => 'sanjay@apexfin.com',
                'city' => 'Mumbai',
                'state' => 'Maharashtra',
                'joining_date' => Carbon::now()->subMonths(8),
                'status' => 'Active',
                'rm_id' => $rm1->id,
                'target_amount' => 5000000.00,
                'achieved_amount' => 3800000.00,
                'total_revenue' => 245000.00,
                'total_commission' => 122500.00,
            ]
        );

        $partner2 = CrmPartner::firstOrCreate(
            ['partner_code' => 'AP-DEL-02'],
            [
                'name' => 'North Star Wealth Partners',
                'contact_person' => 'Vikram Malhotra',
                'mobile' => '+91 99887 11223',
                'email' => 'vikram@northstarwealth.in',
                'city' => 'Delhi',
                'state' => 'Delhi NCR',
                'joining_date' => Carbon::now()->subMonths(5),
                'status' => 'Active',
                'rm_id' => $rm2->id,
                'target_amount' => 3000000.00,
                'achieved_amount' => 2100000.00,
                'total_revenue' => 165000.00,
                'total_commission' => 82500.00,
            ]
        );

        // 5. Campaigns
        $campaign1 = CrmCampaign::firstOrCreate(
            ['name' => 'Diwali Angel One Trading Drive'],
            [
                'type' => 'Digital',
                'start_date' => Carbon::now()->subMonth(),
                'end_date' => Carbon::now()->addMonth(),
                'budget' => 50000.00,
                'source' => 'Meta Ads & Google',
                'target_leads' => 200,
                'status' => 'Active',
                'description' => 'Targeting young investors for online demat opening via Angel One.',
            ]
        );

        // 6. Leads
        $lead1 = CrmLead::firstOrCreate(
            ['lead_number' => 'LD-2026-001'],
            [
                'name' => 'Vikrant Desai',
                'mobile' => '+91 91234 56789',
                'email' => 'vikrant.desai@gmail.com',
                'gender' => 'Male',
                'city' => 'Mumbai',
                'state' => 'Maharashtra',
                'source' => 'Website',
                'campaign_id' => $campaign1->id,
                'product_id' => $p1->id,
                'investment_capacity' => 100000.00,
                'assigned_to' => $rm1->id,
                'partner_id' => $partner1->id,
                'priority' => 'High',
                'status' => 'Follow-up',
                'next_followup_date' => Carbon::today()->setHour(14)->setMinute(30),
                'last_contact_date' => Carbon::yesterday(),
                'remarks' => 'Interested in Angel One Demat account for F&O trading.',
                'created_by' => $adminUser->id,
            ]
        );

        $lead2 = CrmLead::firstOrCreate(
            ['lead_number' => 'LD-2026-002'],
            [
                'name' => 'Ananya Sen',
                'mobile' => '+91 92345 67890',
                'email' => 'ananya.sen@yahoo.com',
                'gender' => 'Female',
                'city' => 'Bengaluru',
                'state' => 'Karnataka',
                'source' => 'WhatsApp',
                'product_id' => $p2->id,
                'investment_capacity' => 250000.00,
                'assigned_to' => $rm2->id,
                'priority' => 'Medium',
                'status' => 'New',
                'next_followup_date' => Carbon::today()->setHour(11)->setMinute(0),
                'remarks' => 'Enquired about monthly SIP options in large-cap funds.',
                'created_by' => $rm2->id,
            ]
        );

        $lead3 = CrmLead::firstOrCreate(
            ['lead_number' => 'LD-2026-003'],
            [
                'name' => 'Karan Kapoor',
                'mobile' => '+91 93456 78901',
                'email' => 'karan.k@outlook.com',
                'gender' => 'Male',
                'city' => 'Delhi',
                'state' => 'Delhi NCR',
                'source' => 'Referral',
                'partner_id' => $partner2->id,
                'product_id' => $p3->id,
                'investment_capacity' => 5000000.00,
                'assigned_to' => $rm1->id,
                'priority' => 'Urgent',
                'status' => 'Meeting',
                'next_followup_date' => Carbon::tomorrow()->setHour(15)->setMinute(0),
                'last_contact_date' => Carbon::now()->subDays(2),
                'remarks' => 'HNI lead looking for PMS portfolio allocation.',
                'created_by' => $adminUser->id,
            ]
        );

        $lead4 = CrmLead::firstOrCreate(
            ['lead_number' => 'LD-2026-004'],
            [
                'name' => 'Meera Nair',
                'mobile' => '+91 94567 89012',
                'email' => 'meera.nair@hotmail.com',
                'gender' => 'Female',
                'city' => 'Kochi',
                'state' => 'Kerala',
                'source' => 'Google',
                'product_id' => $p4->id,
                'investment_capacity' => 50000.00,
                'assigned_to' => $rm3->id,
                'priority' => 'Low',
                'status' => 'Contacted',
                'next_followup_date' => Carbon::yesterday()->setHour(10)->setMinute(0), // Overdue
                'remarks' => 'Wants to apply for green energy IPO ASBA.',
                'created_by' => $rm3->id,
            ]
        );

        // 7. Prospects
        $prospect1 = CrmProspect::firstOrCreate(
            ['prospect_number' => 'PR-2026-001'],
            [
                'lead_id' => $lead3->id,
                'name' => 'Karan Kapoor',
                'mobile' => '+91 93456 78901',
                'email' => 'karan.k@outlook.com',
                'partner_id' => $partner2->id,
                'rm_id' => $rm1->id,
                'product_id' => $p3->id,
                'investment_capacity' => 5000000.00,
                'risk_profile' => 'High',
                'expected_investment' => 5000000.00,
                'expected_closing_date' => Carbon::today()->addDays(10),
                'pipeline_stage' => 'Proposal',
                'next_followup_date' => Carbon::tomorrow(),
                'notes' => 'Proposal sent for SBI Wealth PMS portfolio.',
            ]
        );

        // 8. Clients
        $client1 = CrmClient::firstOrCreate(
            ['client_code' => 'CL-ANG-1001'],
            [
                'name' => 'Rohan Joshi',
                'mobile' => '+91 98200 11223',
                'email' => 'rohan.joshi@gmail.com',
                'gender' => 'Male',
                'dob' => '1988-06-15',
                'pan' => 'ABCDE1234F',
                'aadhaar_last4' => '8899',
                'city' => 'Mumbai',
                'state' => 'Maharashtra',
                'address' => '402 Sunrise Heights, Bandra West',
                'pincode' => '400050',
                'partner_id' => $partner1->id,
                'rm_id' => $rm1->id,
                'trading_client_code' => 'ANG-RJ88',
                'dp_id' => 'IN300123',
                'demat_account_no' => '1208160012345678',
                'bank_name' => 'HDFC Bank',
                'bank_account_no' => '50100234567890',
                'bank_ifsc' => 'HDFC0000060',
                'occupation' => 'Salaried Professional',
                'annual_income' => '15-25 Lakhs',
                'risk_profile' => 'Moderate',
                'total_aum' => 1250000.00,
                'kyc_status' => 'Verified',
                'status' => 'Active',
                'last_activity_date' => Carbon::now()->subDays(1),
            ]
        );

        $client2 = CrmClient::firstOrCreate(
            ['client_code' => 'CL-ANG-1002'],
            [
                'name' => 'Sunita Verma',
                'mobile' => '+91 98211 44556',
                'email' => 'sunita.verma@techsolutions.com',
                'gender' => 'Female',
                'dob' => '1992-09-20',
                'pan' => 'XYZPS9876K',
                'aadhaar_last4' => '1234',
                'city' => 'Pune',
                'state' => 'Maharashtra',
                'partner_id' => $partner2->id,
                'rm_id' => $rm2->id,
                'trading_client_code' => 'ANG-SV92',
                'dp_id' => 'IN300124',
                'demat_account_no' => '1208160098765432',
                'bank_name' => 'ICICI Bank',
                'bank_account_no' => '000401567890',
                'bank_ifsc' => 'ICIC0000004',
                'occupation' => 'IT Consultant',
                'annual_income' => '10-15 Lakhs',
                'risk_profile' => 'Moderate',
                'total_aum' => 450000.00,
                'kyc_status' => 'Verified',
                'status' => 'Active',
                'last_activity_date' => Carbon::now()->subDays(3),
            ]
        );

        // 9. Applications
        $app1 = CrmApplication::firstOrCreate(
            ['application_number' => 'APP-2026-001'],
            [
                'client_id' => $client1->id,
                'partner_id' => $partner1->id,
                'rm_id' => $rm1->id,
                'product_id' => $p1->id,
                'application_date' => Carbon::now()->subDays(15),
                'amount' => 50000.00,
                'reference_number' => 'ANG-REF-998811',
                'status' => 'Completed',
                'kyc_status' => 'Verified',
                'document_status' => 'Verified',
                'approval_date' => Carbon::now()->subDays(12),
                'remarks' => 'Angel Broking Demat activated cleanly.',
                'created_by' => $rm1->id,
            ]
        );

        $app2 = CrmApplication::firstOrCreate(
            ['application_number' => 'APP-2026-002'],
            [
                'client_id' => $client2->id,
                'partner_id' => $partner2->id,
                'rm_id' => $rm2->id,
                'product_id' => $p2->id,
                'application_date' => Carbon::now()->subDays(5),
                'amount' => 100000.00,
                'reference_number' => 'HDFC-MF-445522',
                'status' => 'Under Review',
                'kyc_status' => 'Verified',
                'document_status' => 'Verified',
                'remarks' => 'Lumpsum investment application in process.',
                'created_by' => $rm2->id,
            ]
        );

        // 10. Activities
        CrmActivity::firstOrCreate(
            ['subject' => 'Follow up call regarding Demat F&O activation'],
            [
                'activity_type' => 'Call',
                'lead_id' => $lead1->id,
                'assigned_to' => $rm1->id,
                'due_date' => Carbon::today(),
                'due_time' => '14:30',
                'priority' => 'High',
                'status' => 'Pending',
                'description' => 'Verify if client has uploaded 6-month bank statement for F&O segment activation.',
                'created_by' => $rm1->id,
            ]
        );

        CrmActivity::firstOrCreate(
            ['subject' => 'Discuss Large-Cap Mutual Fund SIP details'],
            [
                'activity_type' => 'WhatsApp',
                'lead_id' => $lead2->id,
                'assigned_to' => $rm2->id,
                'due_date' => Carbon::today(),
                'due_time' => '11:00',
                'priority' => 'Medium',
                'status' => 'Pending',
                'description' => 'Send scheme information document and CAGR performance track record.',
                'created_by' => $rm2->id,
            ]
        );

        CrmActivity::firstOrCreate(
            ['subject' => 'Overdue client portfolio review call'],
            [
                'activity_type' => 'Call',
                'client_id' => $client1->id,
                'assigned_to' => $rm1->id,
                'due_date' => Carbon::yesterday(),
                'due_time' => '16:00',
                'priority' => 'Urgent',
                'status' => 'Pending', // Overdue
                'description' => 'Quarterly portfolio review meeting scheduling.',
                'created_by' => $rm1->id,
            ]
        );

        // 11. Transactions
        $tx1 = CrmTransaction::firstOrCreate(
            ['transaction_number' => 'TXN-2026-001'],
            [
                'client_id' => $client1->id,
                'partner_id' => $partner1->id,
                'employee_id' => $rm1->id,
                'product_id' => $p1->id,
                'application_id' => $app1->id,
                'transaction_type' => 'Buy',
                'amount' => 50000.00,
                'quantity' => 1.0000,
                'transaction_date' => Carbon::now()->subDays(10),
                'reference_number' => 'TXN-ANG-778899',
                'status' => 'Completed',
                'revenue_amount' => 500.00,
                'commission_amount' => 250.00,
                'remarks' => 'Demat opening brokerage setup fee.',
            ]
        );

        $tx2 = CrmTransaction::firstOrCreate(
            ['transaction_number' => 'TXN-2026-002'],
            [
                'client_id' => $client2->id,
                'partner_id' => $partner2->id,
                'employee_id' => $rm2->id,
                'product_id' => $p2->id,
                'transaction_type' => 'SIP',
                'amount' => 25000.00,
                'quantity' => 245.5000,
                'transaction_date' => Carbon::now()->subDays(2),
                'reference_number' => 'SIP-HDFC-100223',
                'status' => 'Completed',
                'revenue_amount' => 312.50,
                'commission_amount' => 156.25,
                'remarks' => 'Monthly SIP installment processed.',
            ]
        );

        // 12. Portfolio Holdings
        CrmPortfolio::firstOrCreate(
            ['client_id' => $client1->id, 'asset_name' => 'Angel One Equity Holdings'],
            [
                'product_id' => $p1->id,
                'asset_category' => 'Equity',
                'units' => 250.0000,
                'buy_price' => 3200.00,
                'invested_value' => 800000.00,
                'current_value' => 950000.00,
                'profit_loss' => 150000.00,
                'aum_contribution' => 950000.00,
            ]
        );

        CrmPortfolio::firstOrCreate(
            ['client_id' => $client2->id, 'asset_name' => 'HDFC Top 100 Mutual Fund'],
            [
                'product_id' => $p2->id,
                'asset_category' => 'Mutual Funds',
                'units' => 3500.0000,
                'buy_price' => 110.00,
                'invested_value' => 385000.00,
                'current_value' => 450000.00,
                'profit_loss' => 65000.00,
                'aum_contribution' => 450000.00,
            ]
        );

        // 13. Revenues
        CrmRevenue::firstOrCreate(
            ['transaction_id' => $tx1->id],
            [
                'client_id' => $client1->id,
                'partner_id' => $partner1->id,
                'employee_id' => $rm1->id,
                'product_id' => $p1->id,
                'gross_amount' => 50000.00,
                'revenue_amount' => 500.00,
                'revenue_date' => Carbon::now()->subDays(10),
                'status' => 'Realized',
                'remarks' => 'Partner revenue shared from Angel One Demat activation.',
            ]
        );

        CrmRevenue::firstOrCreate(
            ['transaction_id' => $tx2->id],
            [
                'client_id' => $client2->id,
                'partner_id' => $partner2->id,
                'employee_id' => $rm2->id,
                'product_id' => $p2->id,
                'gross_amount' => 25000.00,
                'revenue_amount' => 312.50,
                'revenue_date' => Carbon::now()->subDays(2),
                'status' => 'Realized',
                'remarks' => 'HDFC MF trail commission revenue.',
            ]
        );

        // 14. Commissions
        CrmCommission::firstOrCreate(
            ['transaction_id' => $tx1->id],
            [
                'client_id' => $client1->id,
                'partner_id' => $partner1->id,
                'product_id' => $p1->id,
                'commission_type' => 'Fixed',
                'commission_rate' => 500.00,
                'commission_amount' => 250.00,
                'status' => 'Approved',
                'approval_date' => Carbon::now()->subDays(8),
                'remarks' => 'Approved 50% payout for Apex Financial Advisory.',
            ]
        );

        CrmCommission::firstOrCreate(
            ['transaction_id' => $tx2->id],
            [
                'client_id' => $client2->id,
                'partner_id' => $partner2->id,
                'product_id' => $p2->id,
                'commission_type' => 'Percentage',
                'commission_rate' => 50.00,
                'commission_amount' => 156.25,
                'status' => 'Pending',
                'remarks' => 'Pending monthly settlement payout.',
            ]
        );

        // 15. KYC
        CrmKyc::firstOrCreate(
            ['client_id' => $client1->id],
            [
                'kyc_status' => 'Verified',
                'pan_status' => 'Verified',
                'address_status' => 'Verified',
                'bank_status' => 'Verified',
                'risk_profile' => 'Moderate',
                'verification_date' => Carbon::now()->subDays(15),
                'verified_by' => $adminUser->id,
                'remarks' => 'KRA KYC verified via CSDL / NSDL portal.',
            ]
        );

        CrmKyc::firstOrCreate(
            ['client_id' => $client2->id],
            [
                'kyc_status' => 'Verified',
                'pan_status' => 'Verified',
                'address_status' => 'Verified',
                'bank_status' => 'Verified',
                'risk_profile' => 'Moderate',
                'verification_date' => Carbon::now()->subDays(10),
                'verified_by' => $adminUser->id,
                'remarks' => 'C-KYC verified successfully.',
            ]
        );

        // 16. Service Requests
        CrmServiceRequest::firstOrCreate(
            ['ticket_number' => 'SR-2026-001'],
            [
                'client_id' => $client1->id,
                'partner_id' => $partner1->id,
                'category' => 'Account Issue',
                'priority' => 'High',
                'subject' => 'Request for F&O Segment Activation in Angel Demat',
                'description' => 'Client submitted 6-month bank statement to enable derivative trading.',
                'assigned_to' => $rm1->id,
                'status' => 'In Progress',
                'sla_due_date' => Carbon::tomorrow(),
                'created_by' => $rm1->id,
            ]
        );

        // 17. Tasks
        CrmTask::firstOrCreate(
            ['title' => 'Send monthly financial planning report to Rohan Joshi'],
            [
                'assigned_to' => $rm1->id,
                'client_id' => $client1->id,
                'partner_id' => $partner1->id,
                'priority' => 'Medium',
                'due_date' => Carbon::today(),
                'status' => 'Pending',
                'description' => 'Prepare portfolio gain/loss report and email to client.',
                'created_by' => $rm1->id,
            ]
        );

        // 18. Notes
        CrmNote::firstOrCreate(
            ['lead_id' => $lead1->id, 'note' => 'Client is comfortable with Rs. 20 flat brokerage fee structure of Angel One.'],
            ['created_by' => $rm1->id]
        );
    }
}
