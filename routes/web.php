<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\laravel_example\UserManagement;
use App\Http\Controllers\dashboard\Analytics;
use App\Http\Controllers\dashboard\Crm;
use App\Http\Controllers\language\LanguageController;
use App\Http\Controllers\layouts\CollapsedMenu;
use App\Http\Controllers\layouts\ContentNavbar;
use App\Http\Controllers\layouts\ContentNavSidebar;
use App\Http\Controllers\layouts\Horizontal;
use App\Http\Controllers\layouts\Vertical;
use App\Http\Controllers\layouts\WithoutMenu;
use App\Http\Controllers\layouts\WithoutNavbar;
use App\Http\Controllers\layouts\Fluid;
use App\Http\Controllers\layouts\Container;
use App\Http\Controllers\layouts\Blank;
use App\Http\Controllers\front_pages\Landing;
use App\Http\Controllers\front_pages\Pricing;
use App\Http\Controllers\front_pages\Payment;
use App\Http\Controllers\front_pages\Checkout;
use App\Http\Controllers\front_pages\HelpCenter;
use App\Http\Controllers\front_pages\HelpCenterArticle;
use App\Http\Controllers\apps\Email;
use App\Http\Controllers\apps\Chat;
use App\Http\Controllers\apps\Calendar;
use App\Http\Controllers\apps\Kanban;
use App\Http\Controllers\apps\EcommerceDashboard;
use App\Http\Controllers\apps\EcommerceProductList;
use App\Http\Controllers\apps\EcommerceProductAdd;
use App\Http\Controllers\apps\EcommerceProductCategory;
use App\Http\Controllers\apps\EcommerceOrderList;
use App\Http\Controllers\apps\EcommerceOrderDetails;
use App\Http\Controllers\apps\EcommerceCustomerAll;
use App\Http\Controllers\apps\EcommerceCustomerDetailsOverview;
use App\Http\Controllers\apps\EcommerceCustomerDetailsSecurity;
use App\Http\Controllers\apps\EcommerceCustomerDetailsBilling;
use App\Http\Controllers\apps\EcommerceCustomerDetailsNotifications;
use App\Http\Controllers\apps\EcommerceManageReviews;
use App\Http\Controllers\apps\EcommerceReferrals;
use App\Http\Controllers\apps\EcommerceSettingsDetails;
use App\Http\Controllers\apps\EcommerceSettingsPayments;
use App\Http\Controllers\apps\EcommerceSettingsCheckout;
use App\Http\Controllers\apps\EcommerceSettingsShipping;
use App\Http\Controllers\apps\EcommerceSettingsLocations;
use App\Http\Controllers\apps\EcommerceSettingsNotifications;
use App\Http\Controllers\apps\AcademyDashboard;
use App\Http\Controllers\apps\AcademyCourse;
use App\Http\Controllers\apps\AcademyCourseDetails;
use App\Http\Controllers\apps\LogisticsDashboard;
use App\Http\Controllers\apps\LogisticsFleet;
use App\Http\Controllers\apps\InvoiceList;
use App\Http\Controllers\apps\InvoicePreview;
use App\Http\Controllers\apps\InvoicePrint;
use App\Http\Controllers\apps\InvoiceEdit;
use App\Http\Controllers\apps\InvoiceAdd;
use App\Http\Controllers\apps\UserList;
use App\Http\Controllers\apps\UserViewAccount;
use App\Http\Controllers\apps\UserViewSecurity;
use App\Http\Controllers\apps\UserViewBilling;
use App\Http\Controllers\apps\UserViewNotifications;
use App\Http\Controllers\apps\UserViewConnections;
use App\Http\Controllers\apps\AccessRoles;
use App\Http\Controllers\apps\AccessPermission;
use App\Http\Controllers\pages\UserProfile;
use App\Http\Controllers\pages\UserTeams;
use App\Http\Controllers\pages\UserProjects;
use App\Http\Controllers\pages\UserConnections;
use App\Http\Controllers\pages\AccountSettingsAccount;
use App\Http\Controllers\pages\AccountSettingsSecurity;
use App\Http\Controllers\pages\AccountSettingsBilling;
use App\Http\Controllers\pages\AccountSettingsNotifications;
use App\Http\Controllers\pages\AccountSettingsConnections;
use App\Http\Controllers\pages\Faq;
use App\Http\Controllers\pages\Pricing as PagesPricing;
use App\Http\Controllers\pages\MiscError;
use App\Http\Controllers\pages\MiscUnderMaintenance;
use App\Http\Controllers\pages\MiscComingSoon;
use App\Http\Controllers\pages\MiscNotAuthorized;
use App\Http\Controllers\pages\MiscServerError;
use App\Http\Controllers\authentications\LoginBasic;
use App\Http\Controllers\authentications\LoginCover;
use App\Http\Controllers\authentications\RegisterBasic;
use App\Http\Controllers\authentications\RegisterCover;
use App\Http\Controllers\authentications\RegisterMultiSteps;
use App\Http\Controllers\authentications\VerifyEmailBasic;
use App\Http\Controllers\authentications\VerifyEmailCover;
use App\Http\Controllers\authentications\ResetPasswordBasic;
use App\Http\Controllers\authentications\ResetPasswordCover;
use App\Http\Controllers\authentications\ForgotPasswordBasic;
use App\Http\Controllers\authentications\ForgotPasswordCover;
use App\Http\Controllers\authentications\TwoStepsBasic;
use App\Http\Controllers\authentications\TwoStepsCover;
use App\Http\Controllers\wizard_example\Checkout as WizardCheckout;
use App\Http\Controllers\wizard_example\PropertyListing;
use App\Http\Controllers\wizard_example\CreateDeal;
use App\Http\Controllers\modal\ModalExample;
use App\Http\Controllers\cards\CardBasic;
use App\Http\Controllers\cards\CardAdvance;
use App\Http\Controllers\cards\CardStatistics;
use App\Http\Controllers\cards\CardAnalytics;
use App\Http\Controllers\cards\CardGamifications;
use App\Http\Controllers\cards\CardActions;
use App\Http\Controllers\user_interface\Accordion;
use App\Http\Controllers\user_interface\Alerts;
use App\Http\Controllers\user_interface\Badges;
use App\Http\Controllers\user_interface\Buttons;
use App\Http\Controllers\user_interface\Carousel;
use App\Http\Controllers\user_interface\Collapse;
use App\Http\Controllers\user_interface\Dropdowns;
use App\Http\Controllers\user_interface\Footer;
use App\Http\Controllers\user_interface\ListGroups;
use App\Http\Controllers\user_interface\Modals;
use App\Http\Controllers\user_interface\Navbar;
use App\Http\Controllers\user_interface\Offcanvas;
use App\Http\Controllers\user_interface\PaginationBreadcrumbs;
use App\Http\Controllers\user_interface\Progress;
use App\Http\Controllers\user_interface\Spinners;
use App\Http\Controllers\user_interface\TabsPills;
use App\Http\Controllers\user_interface\Toasts;
use App\Http\Controllers\user_interface\TooltipsPopovers;
use App\Http\Controllers\user_interface\Typography;
use App\Http\Controllers\extended_ui\Avatar;
use App\Http\Controllers\extended_ui\BlockUI;
use App\Http\Controllers\extended_ui\DragAndDrop;
use App\Http\Controllers\extended_ui\MediaPlayer;
use App\Http\Controllers\extended_ui\PerfectScrollbar;
use App\Http\Controllers\extended_ui\StarRatings;
use App\Http\Controllers\extended_ui\SweetAlert;
use App\Http\Controllers\extended_ui\TextDivider;
use App\Http\Controllers\extended_ui\TimelineBasic;
use App\Http\Controllers\extended_ui\TimelineFullscreen;
use App\Http\Controllers\extended_ui\Tour;
use App\Http\Controllers\extended_ui\Treeview;
use App\Http\Controllers\extended_ui\Misc;
use App\Http\Controllers\icons\RiIcons;
use App\Http\Controllers\form_elements\BasicInput;
use App\Http\Controllers\form_elements\InputGroups;
use App\Http\Controllers\form_elements\CustomOptions;
use App\Http\Controllers\form_elements\Editors;
use App\Http\Controllers\form_elements\FileUpload;
use App\Http\Controllers\form_elements\Picker;
use App\Http\Controllers\form_elements\Selects;
use App\Http\Controllers\form_elements\Sliders;
use App\Http\Controllers\form_elements\Switches;
use App\Http\Controllers\form_elements\Extras;
use App\Http\Controllers\form_layouts\VerticalForm;
use App\Http\Controllers\form_layouts\HorizontalForm;
use App\Http\Controllers\form_layouts\StickyActions;
use App\Http\Controllers\form_wizard\Numbered as FormWizardNumbered;
use App\Http\Controllers\form_wizard\Icons as FormWizardIcons;
use App\Http\Controllers\form_validation\Validation;
use App\Http\Controllers\tables\Basic as TablesBasic;
use App\Http\Controllers\tables\DatatableBasic;
use App\Http\Controllers\tables\DatatableAdvanced;
use App\Http\Controllers\tables\DatatableExtensions;
use App\Http\Controllers\charts\ApexCharts;
use App\Http\Controllers\charts\ChartJs;
use App\Http\Controllers\maps\Leaflet;

use Illuminate\Support\Facades\Auth;

// Auth Routes
Route::get('/login', [\App\Http\Controllers\authentications\LoginBasic::class, 'index'])->name('login');
Route::post('/login', [\App\Http\Controllers\authentications\LoginBasic::class, 'login'])->name('login.post');
Route::get('/logout', [\App\Http\Controllers\authentications\LoginBasic::class, 'logout'])->name('logout');
Route::post('/logout', [\App\Http\Controllers\authentications\LoginBasic::class, 'logout']);

// Locale
Route::get('/lang/{locale}', [LanguageController::class, 'swap']);

// Authentication Views (Public Demo Pages)
Route::get('/auth/login-basic', [LoginBasic::class, 'index'])->name('auth-login-basic');
Route::get('/auth/login-cover', [LoginCover::class, 'index'])->name('auth-login-cover');
Route::get('/auth/register-basic', function() { return redirect()->route('login'); })->name('auth-register-basic');
Route::get('/auth/register-cover', function() { return redirect()->route('login'); })->name('auth-register-cover');
Route::get('/auth/register-multisteps', function() { return redirect()->route('login'); })->name('auth-register-multisteps');
Route::get('/auth/verify-email-basic', [VerifyEmailBasic::class, 'index'])->name('auth-verify-email-basic');
Route::get('/auth/verify-email-cover', [VerifyEmailCover::class, 'index'])->name('auth-verify-email-cover');
Route::get('/auth/reset-password-basic', [ResetPasswordBasic::class, 'index'])->name('auth-reset-password-basic');
Route::get('/auth/reset-password-cover', [ResetPasswordCover::class, 'index'])->name('auth-reset-password-cover');
Route::get('/auth/forgot-password-basic', [ForgotPasswordBasic::class, 'index'])->name('auth-forgot-password-basic');
Route::get('/auth/forgot-password-cover', [ForgotPasswordCover::class, 'index'])->name('auth-forgot-password-cover');
Route::get('/auth/two-steps-basic', [TwoStepsBasic::class, 'index'])->name('auth-two-steps-basic');
// Gupshup WhatsApp Public Webhook Routes (No Auth required)
Route::match(['get', 'post'], '/api/gupshup/webhook', [\App\Http\Controllers\crm\CrmWhatsAppController::class, 'handleWebhook']);
Route::match(['get', 'post'], '/api/v1/whatsapp/webhook', [\App\Http\Controllers\crm\CrmWhatsAppController::class, 'handleWebhook']);
Route::match(['get', 'post'], '/api/whatsapp/webhook', [\App\Http\Controllers\crm\CrmWhatsAppController::class, 'handleWebhook']);
Route::match(['get', 'post'], '/gupshup/webhook', [\App\Http\Controllers\crm\CrmWhatsAppController::class, 'handleWebhook']);
Route::match(['get', 'post'], '/v1/whatsapp/webhook', [\App\Http\Controllers\crm\CrmWhatsAppController::class, 'handleWebhook']);
Route::match(['get', 'post'], '/whatsapp/webhook', [\App\Http\Controllers\crm\CrmWhatsAppController::class, 'handleWebhook']);
Route::match(['get', 'post'], '/webhook/whatsapp', [\App\Http\Controllers\crm\CrmWhatsAppController::class, 'handleWebhook']);

// Protected Routes (Require Authentication & Active User)
Route::middleware(['auth', 'active.user'])->group(function () {

    // Main Page Route - Default to CRM Dashboard
    Route::get('/', function() {
        return redirect()->route('crm.dashboard');
    })->name('dashboard');

    Route::get('/dashboard/analytics', [Analytics::class, 'index'])->name('dashboard-analytics');

    // Financial Services CRM Route Group
    Route::prefix('dashboard/crm')->name('crm.')->group(function () {
        Route::get('/', [\App\Http\Controllers\crm\CrmDashboardController::class, 'index'])->name('dashboard');

        // Leads
        Route::get('/leads', [\App\Http\Controllers\crm\CrmLeadController::class, 'index'])->name('leads.index');
        Route::post('/leads', [\App\Http\Controllers\crm\CrmLeadController::class, 'store'])->name('leads.store');
        Route::get('/leads/{id}', [\App\Http\Controllers\crm\CrmLeadController::class, 'show'])->name('leads.show');
        Route::put('/leads/{id}', [\App\Http\Controllers\crm\CrmLeadController::class, 'update'])->name('leads.update');
        Route::delete('/leads/{id}', [\App\Http\Controllers\crm\CrmLeadController::class, 'destroy'])->name('leads.destroy');
        Route::post('/leads/bulk-assign', [\App\Http\Controllers\crm\CrmLeadController::class, 'bulkAssign'])->name('leads.bulk-assign');
        Route::post('/leads/{id}/convert', [\App\Http\Controllers\crm\CrmLeadController::class, 'convert'])->name('leads.convert');

        // Prospects
        Route::get('/prospects', [\App\Http\Controllers\crm\CrmProspectController::class, 'index'])->name('prospects.index');
        Route::post('/prospects', [\App\Http\Controllers\crm\CrmProspectController::class, 'store'])->name('prospects.store');
        Route::put('/prospects/{id}', [\App\Http\Controllers\crm\CrmProspectController::class, 'update'])->name('prospects.update');
        Route::delete('/prospects/{id}', [\App\Http\Controllers\crm\CrmProspectController::class, 'destroy'])->name('prospects.destroy');

        // Clients
        Route::get('/clients', [\App\Http\Controllers\crm\CrmClientController::class, 'index'])->name('clients.index');
        Route::post('/clients', [\App\Http\Controllers\crm\CrmClientController::class, 'store'])->name('clients.store');
        Route::get('/clients/{id}', [\App\Http\Controllers\crm\CrmClientController::class, 'show'])->name('clients.show');
        Route::put('/clients/{id}', [\App\Http\Controllers\crm\CrmClientController::class, 'update'])->name('clients.update');
        Route::delete('/clients/{id}', [\App\Http\Controllers\crm\CrmClientController::class, 'destroy'])->name('clients.destroy');

        // Partners
        Route::get('/partners', [\App\Http\Controllers\crm\CrmPartnerController::class, 'index'])->name('partners.index');
        Route::post('/partners', [\App\Http\Controllers\crm\CrmPartnerController::class, 'store'])->name('partners.store');
        Route::get('/partners/{id}', [\App\Http\Controllers\crm\CrmPartnerController::class, 'show'])->name('partners.show');
        Route::put('/partners/{id}', [\App\Http\Controllers\crm\CrmPartnerController::class, 'update'])->name('partners.update');
        Route::delete('/partners/{id}', [\App\Http\Controllers\crm\CrmPartnerController::class, 'destroy'])->name('partners.destroy');

        // Products
        Route::get('/products', [\App\Http\Controllers\crm\CrmProductController::class, 'index'])->name('products.index');
        Route::post('/products', [\App\Http\Controllers\crm\CrmProductController::class, 'store'])->name('products.store');
        Route::put('/products/{id}', [\App\Http\Controllers\crm\CrmProductController::class, 'update'])->name('products.update');
        Route::delete('/products/{id}', [\App\Http\Controllers\crm\CrmProductController::class, 'destroy'])->name('products.destroy');

        // Applications
        Route::get('/applications', [\App\Http\Controllers\crm\CrmApplicationController::class, 'index'])->name('applications.index');
        Route::post('/applications', [\App\Http\Controllers\crm\CrmApplicationController::class, 'store'])->name('applications.store');
        Route::get('/applications/{id}', [\App\Http\Controllers\crm\CrmApplicationController::class, 'show'])->name('applications.show');
        Route::post('/applications/{id}/status', [\App\Http\Controllers\crm\CrmApplicationController::class, 'updateStatus'])->name('applications.update-status');

        // Pipeline
        Route::get('/pipeline', [\App\Http\Controllers\crm\CrmPipelineController::class, 'index'])->name('pipeline.index');
        Route::post('/pipeline/update-stage', [\App\Http\Controllers\crm\CrmPipelineController::class, 'updateStage'])->name('pipeline.update-stage');

        // Activities / Follow-ups
        Route::get('/activities', [\App\Http\Controllers\crm\CrmActivityController::class, 'index'])->name('activities.index');
        Route::post('/activities', [\App\Http\Controllers\crm\CrmActivityController::class, 'store'])->name('activities.store');
        Route::post('/activities/{id}/status', [\App\Http\Controllers\crm\CrmActivityController::class, 'updateStatus'])->name('activities.update-status');

        // Transactions
        Route::get('/transactions', [\App\Http\Controllers\crm\CrmTransactionController::class, 'index'])->name('transactions.index');
        Route::post('/transactions', [\App\Http\Controllers\crm\CrmTransactionController::class, 'store'])->name('transactions.store');

        // Portfolio
        Route::get('/portfolio', [\App\Http\Controllers\crm\CrmPortfolioController::class, 'index'])->name('portfolio.index');
        Route::post('/portfolio', [\App\Http\Controllers\crm\CrmPortfolioController::class, 'store'])->name('portfolio.store');

        // Revenue
        Route::get('/revenue', [\App\Http\Controllers\crm\CrmRevenueController::class, 'index'])->name('revenue.index');

        // Commissions
        Route::get('/commissions', [\App\Http\Controllers\crm\CrmCommissionController::class, 'index'])->name('commissions.index');
        Route::post('/commissions/{id}/status', [\App\Http\Controllers\crm\CrmCommissionController::class, 'updateStatus'])->name('commissions.update-status');

        // Documents
        Route::get('/documents', [\App\Http\Controllers\crm\CrmDocumentController::class, 'index'])->name('documents.index');
        Route::post('/documents', [\App\Http\Controllers\crm\CrmDocumentController::class, 'store'])->name('documents.store');
        Route::post('/documents/{id}/status', [\App\Http\Controllers\crm\CrmDocumentController::class, 'updateStatus'])->name('documents.update-status');
        Route::get('/documents/{id}/download', [\App\Http\Controllers\crm\CrmDocumentController::class, 'download'])->name('documents.download');

        // KYC & Compliance
        Route::get('/kyc', [\App\Http\Controllers\crm\CrmKycController::class, 'index'])->name('kyc.index');
        Route::post('/kyc/{id}/status', [\App\Http\Controllers\crm\CrmKycController::class, 'updateStatus'])->name('kyc.update-status');

        // Service Requests
        Route::get('/service-requests', [\App\Http\Controllers\crm\CrmServiceRequestController::class, 'index'])->name('service-requests.index');
        Route::post('/service-requests', [\App\Http\Controllers\crm\CrmServiceRequestController::class, 'store'])->name('service-requests.store');
        Route::post('/service-requests/{id}/status', [\App\Http\Controllers\crm\CrmServiceRequestController::class, 'updateStatus'])->name('service-requests.update-status');

        // Campaigns
        Route::get('/campaigns', [\App\Http\Controllers\crm\CrmCampaignController::class, 'index'])->name('campaigns.index');
        Route::post('/campaigns', [\App\Http\Controllers\crm\CrmCampaignController::class, 'store'])->name('campaigns.store');

        // Tasks
        Route::get('/tasks', [\App\Http\Controllers\crm\CrmTaskController::class, 'index'])->name('tasks.index');
        Route::post('/tasks', [\App\Http\Controllers\crm\CrmTaskController::class, 'store'])->name('tasks.store');
        Route::post('/tasks/{id}/status', [\App\Http\Controllers\crm\CrmTaskController::class, 'updateStatus'])->name('tasks.update-status');

        // Admin-only Administration Routes (Reports, Team/User Management, Settings)
        Route::middleware(['admin'])->group(function () {
            Route::get('/reports', [\App\Http\Controllers\crm\CrmReportController::class, 'index'])->name('reports.index');

            // User Management & Team
            Route::get('/team', [\App\Http\Controllers\crm\CrmTeamController::class, 'index'])->name('team.index');
            Route::post('/team', [\App\Http\Controllers\crm\CrmTeamController::class, 'store'])->name('team.store');
            Route::put('/team/{id}', [\App\Http\Controllers\crm\CrmTeamController::class, 'update'])->name('team.update');
            Route::post('/team/{id}/password', [\App\Http\Controllers\crm\CrmTeamController::class, 'updatePassword'])->name('team.password');
            Route::patch('/team/{id}/toggle-status', [\App\Http\Controllers\crm\CrmTeamController::class, 'toggleStatus'])->name('team.toggle-status');
            Route::get('/team/{id}/angel-clients', [\App\Http\Controllers\crm\CrmTeamController::class, 'getAngelClients'])->name('team.angel-clients');
            Route::post('/team/{id}/assign-clients', [\App\Http\Controllers\crm\CrmTeamController::class, 'assignClients'])->name('team.assign-clients');
            Route::get('/team/{id}/login-history', [\App\Http\Controllers\crm\CrmTeamController::class, 'loginHistory'])->name('team.login-history');

            // Settings
            Route::get('/settings', [\App\Http\Controllers\crm\CrmSettingController::class, 'index'])->name('settings.index');
            Route::post('/settings', [\App\Http\Controllers\crm\CrmSettingController::class, 'update'])->name('settings.update');
        });

        // WhatsApp Communication
        Route::get('/whatsapp', [\App\Http\Controllers\crm\CrmWhatsAppController::class, 'index'])->name('whatsapp.index');
        Route::get('/whatsapp/conversations', [\App\Http\Controllers\crm\CrmWhatsAppController::class, 'getConversationsPaginated'])->name('whatsapp.conversations');
        Route::get('/whatsapp/search', [\App\Http\Controllers\crm\CrmWhatsAppController::class, 'search'])->name('whatsapp.search');
        Route::get('/whatsapp/profile', [\App\Http\Controllers\crm\CrmWhatsAppController::class, 'getGupshupProfile'])->name('whatsapp.profile');
        Route::get('/whatsapp/templates', [\App\Http\Controllers\crm\CrmWhatsAppController::class, 'getGupshupTemplates'])->name('whatsapp.templates');
        Route::get('/whatsapp/messages/{mobile}', [\App\Http\Controllers\crm\CrmWhatsAppController::class, 'getMessages'])->name('whatsapp.messages');
        Route::post('/whatsapp/send', [\App\Http\Controllers\crm\CrmWhatsAppController::class, 'sendMessage'])->name('whatsapp.send');
        Route::post('/whatsapp/template/send', [\App\Http\Controllers\crm\CrmWhatsAppController::class, 'sendTemplateMessage'])->name('whatsapp.send_template');
        Route::get('/whatsapp/broadcast/recipients', [\App\Http\Controllers\crm\CrmWhatsAppController::class, 'getBroadcastRecipients'])->name('whatsapp.broadcast.recipients');
        Route::post('/whatsapp/broadcast/lookup-recipients', [\App\Http\Controllers\crm\CrmWhatsAppController::class, 'lookupRecipients'])->name('whatsapp.broadcast.lookup');
        Route::post('/whatsapp/broadcast', [\App\Http\Controllers\crm\CrmWhatsAppController::class, 'sendBroadcast'])->name('whatsapp.broadcast');
        Route::get('/whatsapp/auto-replies', [\App\Http\Controllers\crm\CrmWhatsAppController::class, 'getAutoReplies'])->name('whatsapp.auto_replies.index');
        Route::post('/whatsapp/auto-replies', [\App\Http\Controllers\crm\CrmWhatsAppController::class, 'saveAutoReply'])->name('whatsapp.auto_replies.save');
        Route::post('/whatsapp/auto-replies/{id}/toggle', [\App\Http\Controllers\crm\CrmWhatsAppController::class, 'toggleAutoReplyStatus'])->name('whatsapp.auto_replies.toggle');
        Route::delete('/whatsapp/auto-replies/{id}', [\App\Http\Controllers\crm\CrmWhatsAppController::class, 'deleteAutoReply'])->name('whatsapp.auto_replies.delete');
        Route::post('/whatsapp/auto-replies/{id}/restore', [\App\Http\Controllers\crm\CrmWhatsAppController::class, 'restoreAutoReply'])->name('whatsapp.auto_replies.restore');
        Route::delete('/whatsapp/auto-replies/{id}/force', [\App\Http\Controllers\crm\CrmWhatsAppController::class, 'forceDeleteAutoReply'])->name('whatsapp.auto_replies.force_delete');

        // Gupshup WhatsApp Template Manager Module
        Route::get('/whatsapp-templates', [\App\Http\Controllers\crm\WhatsAppTemplateController::class, 'index'])->name('whatsapp.templates.index');
        Route::post('/whatsapp-templates/create', [\App\Http\Controllers\crm\WhatsAppTemplateController::class, 'store'])->name('whatsapp.templates.store');
        Route::get('/whatsapp-templates/{id}', [\App\Http\Controllers\crm\WhatsAppTemplateController::class, 'show'])->name('whatsapp.templates.show');
        Route::post('/whatsapp-templates/sync', [\App\Http\Controllers\crm\WhatsAppTemplateController::class, 'sync'])->name('whatsapp.templates.sync');
        Route::post('/whatsapp-templates/{id}/sync', [\App\Http\Controllers\crm\WhatsAppTemplateController::class, 'syncOne'])->name('whatsapp.templates.sync_one');
        Route::post('/whatsapp-templates/test-send', [\App\Http\Controllers\crm\WhatsAppTemplateController::class, 'sendTest'])->name('whatsapp.templates.test_send');
        Route::post('/whatsapp-templates/{id}/update-media', [\App\Http\Controllers\crm\WhatsAppTemplateController::class, 'updateMedia'])->name('whatsapp.templates.update_media');

        // IMAP Email Communication
        Route::get('/email', [\App\Http\Controllers\crm\CrmEmailController::class, 'index'])->name('email.index');
        Route::post('/email/connect', [\App\Http\Controllers\crm\CrmEmailController::class, 'connect'])->name('email.connect');
        Route::post('/email/test-connection', [\App\Http\Controllers\crm\CrmEmailController::class, 'testConnection'])->name('email.test');
        Route::post('/email/sync', [\App\Http\Controllers\crm\CrmEmailController::class, 'sync'])->name('email.sync');
        Route::get('/email/message/{id}', [\App\Http\Controllers\crm\CrmEmailController::class, 'showMessage'])->name('email.message');
        Route::get('/email/attachment/{id}/download', [\App\Http\Controllers\crm\CrmEmailController::class, 'downloadAttachment'])->name('email.attachment');
        Route::post('/email/disconnect', [\App\Http\Controllers\crm\CrmEmailController::class, 'disconnect'])->name('email.disconnect');

        // Gmail route aliases pointing to IMAP CrmEmailController
        Route::get('/gmail', [\App\Http\Controllers\crm\CrmEmailController::class, 'index'])->name('gmail.index');
        Route::post('/gmail/sync', [\App\Http\Controllers\crm\CrmEmailController::class, 'sync'])->name('gmail.sync');
        Route::get('/gmail/message/{id}', [\App\Http\Controllers\crm\CrmEmailController::class, 'showMessage'])->name('gmail.message');
        Route::get('/gmail/attachment/{id}/download', [\App\Http\Controllers\crm\CrmEmailController::class, 'downloadAttachment'])->name('gmail.attachment');
        Route::post('/gmail/disconnect', [\App\Http\Controllers\crm\CrmEmailController::class, 'disconnect'])->name('gmail.disconnect');
    });

    // Angel One Sub-broker Management Route Group
    Route::prefix('angel')->name('angel.')->group(function () {
        Route::get('/', [\App\Http\Controllers\crm\AngelController::class, 'dashboard'])->name('dashboard');
        Route::get('/dashboard', [\App\Http\Controllers\crm\AngelController::class, 'dashboard'])->name('overview');
        Route::get('/clients', [\App\Http\Controllers\crm\AngelController::class, 'clients'])->name('clients');
        Route::get('/clients/{id}', [\App\Http\Controllers\crm\AngelController::class, 'showClient'])->name('clients.show');
        Route::post('/clients/{id}/update', [\App\Http\Controllers\crm\AngelController::class, 'updateClient'])->name('clients.update');
        Route::post('/clients/{id}/send-welcome-whatsapp', [\App\Http\Controllers\crm\AngelController::class, 'sendWelcomeWhatsApp'])->name('clients.send-welcome-whatsapp');
        Route::post('/clients/{id}/save-profile', [\App\Http\Controllers\crm\AngelController::class, 'saveClientProfile'])->name('clients.save-profile');
        Route::post('/clients/{id}/followups', [\App\Http\Controllers\crm\AngelController::class, 'storeClientFollowup'])->name('clients.followups.store');
        Route::patch('/clients/{id}/followups/{followupId}/status', [\App\Http\Controllers\crm\AngelController::class, 'updateClientFollowupStatus'])->name('clients.followups.status');
        Route::delete('/clients/{id}/followups/{followupId}', [\App\Http\Controllers\crm\AngelController::class, 'deleteClientFollowup'])->name('clients.followups.destroy');
        Route::get('/clients/{id}/profile-pdf', [\App\Http\Controllers\crm\AngelController::class, 'clientProfilePdf'])->name('clients.profile-pdf');
        Route::get('/holdings', [\App\Http\Controllers\crm\AngelController::class, 'holdings'])->name('holdings');
        Route::get('/revenue', [\App\Http\Controllers\crm\AngelController::class, 'revenue'])->name('revenue');
        Route::middleware(['admin'])->group(function () {
            Route::get('/import', [\App\Http\Controllers\crm\AngelController::class, 'import'])->name('import');
            Route::post('/import/upload', [\App\Http\Controllers\crm\AngelController::class, 'upload'])->name('import.upload');
            Route::post('/sync-google-sheet', [\App\Http\Controllers\crm\AngelController::class, 'syncGoogleSheet'])->name('sync-google-sheet');
        });
        Route::get('/ipo', [\App\Http\Controllers\crm\AngelController::class, 'ipo'])->name('ipo');
        Route::post('/ipo/sync', [\App\Http\Controllers\crm\AngelController::class, 'syncIpos'])->name('ipo.sync');
    });

    // Layouts
    Route::get('/layouts/collapsed-menu', [CollapsedMenu::class, 'index'])->name('layouts-collapsed-menu');
    Route::get('/layouts/content-navbar', [ContentNavbar::class, 'index'])->name('layouts-content-navbar');
    Route::get('/layouts/content-nav-sidebar', [ContentNavSidebar::class, 'index'])->name('layouts-content-nav-sidebar');
    Route::get('/layouts/horizontal', [Horizontal::class, 'index'])->name('layouts-horizontal');
    Route::get('/layouts/vertical', [Vertical::class, 'index'])->name('layouts-vertical');
    Route::get('/layouts/without-menu', [WithoutMenu::class, 'index'])->name('layouts-without-menu');
    Route::get('/layouts/without-navbar', [WithoutNavbar::class, 'index'])->name('layouts-without-navbar');
    Route::get('/layouts/fluid', [Fluid::class, 'index'])->name('layouts-fluid');
    Route::get('/layouts/container', [Container::class, 'index'])->name('layouts-container');
    Route::get('/layouts/blank', [Blank::class, 'index'])->name('layouts-blank');

    // Front Pages
    Route::get('/front-pages/landing', [Landing::class, 'index'])->name('front-pages-landing');
    Route::get('/front-pages/pricing', [Pricing::class, 'index'])->name('front-pages-pricing');
    Route::get('/front-pages/payment', [Payment::class, 'index'])->name('front-pages-payment');
    Route::get('/front-pages/checkout', [Checkout::class, 'index'])->name('front-pages-checkout');
    Route::get('/front-pages/help-center', [HelpCenter::class, 'index'])->name('front-pages-help-center');
    Route::get('/front-pages/help-center-article', [HelpCenterArticle::class, 'index'])->name('front-pages-help-center-article');

    // Apps
    Route::get('/app/email', [\App\Http\Controllers\crm\CrmEmailController::class, 'index'])->name('app-email');
    Route::get('/app/chat', [Chat::class, 'index'])->name('app-chat');
    Route::get('/app/calendar', [Calendar::class, 'index'])->name('app-calendar');
    Route::get('/app/calendar/events', [Calendar::class, 'getEvents'])->name('app-calendar.events');
    Route::post('/app/calendar/events', [Calendar::class, 'storeEvent'])->name('app-calendar.events.store');
    Route::put('/app/calendar/events/{id}', [Calendar::class, 'updateEvent'])->name('app-calendar.events.update');
    Route::post('/app/calendar/events/{id}/drag', [Calendar::class, 'dragEvent'])->name('app-calendar.events.drag');
    Route::delete('/app/calendar/events/{id}', [Calendar::class, 'destroyEvent'])->name('app-calendar.events.destroy');
    Route::post('/app/calendar/import-ics', [Calendar::class, 'importIcs'])->name('app-calendar.import-ics');
    Route::get('/app/calendar/upcoming-summary', [Calendar::class, 'getUpcomingSummary'])->name('app-calendar.upcoming-summary');
    Route::post('/app/calendar/send-birthday-wish', [Calendar::class, 'sendBirthdayWish'])->name('app-calendar.send-birthday-wish');
    Route::get('/app/kanban', [Kanban::class, 'index'])->name('app-kanban');
    Route::get('/app/ecommerce/dashboard', [EcommerceDashboard::class, 'index'])->name('app-ecommerce-dashboard');
    Route::get('/app/ecommerce/product/list', [EcommerceProductList::class, 'index'])->name('app-ecommerce-product-list');
    Route::get('/app/ecommerce/product/add', [EcommerceProductAdd::class, 'index'])->name('app-ecommerce-product-add');
    Route::get('/app/ecommerce/product/category', [EcommerceProductCategory::class, 'index'])->name('app-ecommerce-product-category');
    Route::get('/app/ecommerce/order/list', [EcommerceOrderList::class, 'index'])->name('app-ecommerce-order-list');
    Route::get('/app/ecommerce/order/details', [EcommerceOrderDetails::class, 'index'])->name('app-ecommerce-order-details');
    Route::get('/app/ecommerce/customer/all', [EcommerceCustomerAll::class, 'index'])->name('app-ecommerce-customer-all');
    Route::get('/app/ecommerce/customer/details/overview', [EcommerceCustomerDetailsOverview::class, 'index'])->name('app-ecommerce-customer-details-overview');
    Route::get('/app/ecommerce/customer/details/security', [EcommerceCustomerDetailsSecurity::class, 'index'])->name('app-ecommerce-customer-details-security');
    Route::get('/app/ecommerce/customer/details/billing', [EcommerceCustomerDetailsBilling::class, 'index'])->name('app-ecommerce-customer-details-billing');
    Route::get('/app/ecommerce/customer/details/notifications', [EcommerceCustomerDetailsNotifications::class, 'index'])->name('app-ecommerce-customer-details-notifications');
    Route::get('/app/ecommerce/manage/reviews', [EcommerceManageReviews::class, 'index'])->name('app-ecommerce-manage-reviews');
    Route::get('/app/ecommerce/referrals', [EcommerceReferrals::class, 'index'])->name('app-ecommerce-referrals');
    Route::get('/app/ecommerce/settings/details', [EcommerceSettingsDetails::class, 'index'])->name('app-ecommerce-settings-details');
    Route::get('/app/ecommerce/settings/payments', [EcommerceSettingsPayments::class, 'index'])->name('app-ecommerce-settings-payments');
    Route::get('/app/ecommerce/settings/checkout', [EcommerceSettingsCheckout::class, 'index'])->name('app-ecommerce-settings-checkout');
    Route::get('/app/ecommerce/settings/shipping', [EcommerceSettingsShipping::class, 'index'])->name('app-ecommerce-settings-shipping');
    Route::get('/app/ecommerce/settings/locations', [EcommerceSettingsLocations::class, 'index'])->name('app-ecommerce-settings-locations');
    Route::get('/app/ecommerce/settings/notifications', [EcommerceSettingsNotifications::class, 'index'])->name('app-ecommerce-settings-notifications');
    Route::get('/app/academy/dashboard', [AcademyDashboard::class, 'index'])->name('app-academy-dashboard');
    Route::get('/app/academy/course', [AcademyCourse::class, 'index'])->name('app-academy-course');
    Route::get('/app/academy/course-details', [AcademyCourseDetails::class, 'index'])->name('app-academy-course-details');
    Route::get('/app/logistics/dashboard', [LogisticsDashboard::class, 'index'])->name('app-logistics-dashboard');
    Route::get('/app/logistics/fleet', [LogisticsFleet::class, 'index'])->name('app-logistics-fleet');
    Route::get('/app/invoice/list', [InvoiceList::class, 'index'])->name('app-invoice-list');
    Route::get('/app/invoice/preview', [InvoicePreview::class, 'index'])->name('app-invoice-preview');
    Route::get('/app/invoice/print', [InvoicePrint::class, 'index'])->name('app-invoice-print');
    Route::get('/app/invoice/edit', [InvoiceEdit::class, 'index'])->name('app-invoice-edit');
    Route::get('/app/invoice/add', [InvoiceAdd::class, 'index'])->name('app-invoice-add');
    Route::get('/app/user/list', [UserList::class, 'index'])->name('app-user-list');
    Route::get('/app/user/view/account', [UserViewAccount::class, 'index'])->name('app-user-view-account');
    Route::get('/app/user/view/security', [UserViewSecurity::class, 'index'])->name('app-user-view-security');
    Route::get('/app/user/view/billing', [UserViewBilling::class, 'index'])->name('app-user-view-billing');
    Route::get('/app/user/view/notifications', [UserViewNotifications::class, 'index'])->name('app-user-view-notifications');
    Route::get('/app/user/view/connections', [UserViewConnections::class, 'index'])->name('app-user-view-connections');
    Route::get('/app/access-roles', [AccessRoles::class, 'index'])->name('app-access-roles');
    Route::get('/app/access-permission', [AccessPermission::class, 'index'])->name('app-access-permission');

    // Pages
    Route::get('/pages/profile-user', [UserProfile::class, 'index'])->name('pages-profile-user');
    Route::get('/pages/profile-teams', [UserTeams::class, 'index'])->name('pages-profile-teams');
    Route::get('/pages/profile-projects', [UserProjects::class, 'index'])->name('pages-profile-projects');
    Route::get('/pages/profile-connections', [UserConnections::class, 'index'])->name('pages-profile-connections');
    Route::get('/pages/account-settings-account', [AccountSettingsAccount::class, 'index'])->name('pages-account-settings-account');
    Route::post('/pages/account-settings-account', [AccountSettingsAccount::class, 'update'])->name('pages-account-settings-account.update');
    Route::post('/pages/account-settings-account/password', [AccountSettingsAccount::class, 'updatePassword'])->name('pages-account-settings-account.password');
    Route::get('/pages/account-settings-security', [AccountSettingsSecurity::class, 'index'])->name('pages-account-settings-security');
    Route::get('/pages/account-settings-billing', [AccountSettingsBilling::class, 'index'])->name('pages-account-settings-billing');
    Route::get('/pages/account-settings-notifications', [AccountSettingsNotifications::class, 'index'])->name('pages-account-settings-notifications');
    Route::get('/pages/account-settings-connections', [AccountSettingsConnections::class, 'index'])->name('pages-account-settings-connections');
    Route::get('/pages/faq', [Faq::class, 'index'])->name('pages-faq');
    Route::get('/pages/pricing', [PagesPricing::class, 'index'])->name('pages-pricing');
    Route::get('/pages/misc-error', [MiscError::class, 'index'])->name('pages-misc-error');
    Route::get('/pages/misc-under-maintenance', [MiscUnderMaintenance::class, 'index'])->name('pages-misc-under-maintenance');
    Route::get('/pages/misc-comingsoon', [MiscComingSoon::class, 'index'])->name('pages-misc-comingsoon');
    Route::get('/pages/misc-not-authorized', [MiscNotAuthorized::class, 'index'])->name('pages-misc-not-authorized');
    Route::get('/pages/misc-server-error', [MiscServerError::class, 'index'])->name('pages-misc-server-error');

    // Wizard
    Route::get('/wizard/ex-checkout', [WizardCheckout::class, 'index'])->name('wizard-ex-checkout');
    Route::get('/wizard/ex-property-listing', [PropertyListing::class, 'index'])->name('wizard-ex-property-listing');
    Route::get('/wizard/ex-create-deal', [CreateDeal::class, 'index'])->name('wizard-ex-create-deal');

    // Modal
    Route::get('/modal-examples', [ModalExample::class, 'index'])->name('modal-examples');

    // Cards
    Route::get('/cards/basic', [CardBasic::class, 'index'])->name('cards-basic');
    Route::get('/cards/advance', [CardAdvance::class, 'index'])->name('cards-advance');
    Route::get('/cards/statistics', [CardStatistics::class, 'index'])->name('cards-statistics');
    Route::get('/cards/analytics', [CardAnalytics::class, 'index'])->name('cards-analytics');
    Route::get('/cards/gamifications', [CardGamifications::class, 'index'])->name('cards-gamifications');
    Route::get('/cards/actions', [CardActions::class, 'index'])->name('cards-actions');

    // UI
    Route::get('/ui/accordion', [Accordion::class, 'index'])->name('ui-accordion');
    Route::get('/ui/alerts', [Alerts::class, 'index'])->name('ui-alerts');
    Route::get('/ui/badges', [Badges::class, 'index'])->name('ui-badges');
    Route::get('/ui/buttons', [Buttons::class, 'index'])->name('ui-buttons');
    Route::get('/ui/carousel', [Carousel::class, 'index'])->name('ui-carousel');
    Route::get('/ui/collapse', [Collapse::class, 'index'])->name('ui-collapse');
    Route::get('/ui/dropdowns', [Dropdowns::class, 'index'])->name('ui-dropdowns');
    Route::get('/ui/footer', [Footer::class, 'index'])->name('ui-footer');
    Route::get('/ui/list-groups', [ListGroups::class, 'index'])->name('ui-list-groups');
    Route::get('/ui/modals', [Modals::class, 'index'])->name('ui-modals');
    Route::get('/ui/navbar', [Navbar::class, 'index'])->name('ui-navbar');
    Route::get('/ui/offcanvas', [Offcanvas::class, 'index'])->name('ui-offcanvas');
    Route::get('/ui/pagination-breadcrumbs', [PaginationBreadcrumbs::class, 'index'])->name('ui-pagination-breadcrumbs');
    Route::get('/ui/progress', [Progress::class, 'index'])->name('ui-progress');
    Route::get('/ui/spinners', [Spinners::class, 'index'])->name('ui-spinners');
    Route::get('/ui/tabs-pills', [TabsPills::class, 'index'])->name('ui-tabs-pills');
    Route::get('/ui/toasts', [Toasts::class, 'index'])->name('ui-toasts');
    Route::get('/ui/tooltips-popovers', [TooltipsPopovers::class, 'index'])->name('ui-tooltips-popovers');
    Route::get('/ui/typography', [Typography::class, 'index'])->name('ui-typography');

    // Extended UI
    Route::get('/extended/ui-avatar', [Avatar::class, 'index'])->name('extended-ui-avatar');
    Route::get('/extended/ui-blockui', [BlockUI::class, 'index'])->name('extended-ui-blockui');
    Route::get('/extended/ui-drag-and-drop', [DragAndDrop::class, 'index'])->name('extended-ui-drag-and-drop');
    Route::get('/extended/ui-media-player', [MediaPlayer::class, 'index'])->name('extended-ui-media-player');
    Route::get('/extended/ui-perfect-scrollbar', [PerfectScrollbar::class, 'index'])->name('extended-ui-perfect-scrollbar');
    Route::get('/extended/ui-star-ratings', [StarRatings::class, 'index'])->name('extended-ui-star-ratings');
    Route::get('/extended/ui-sweetalert2', [SweetAlert::class, 'index'])->name('extended-ui-sweetalert2');
    Route::get('/extended/ui-text-divider', [TextDivider::class, 'index'])->name('extended-ui-text-divider');
    Route::get('/extended/ui-timeline-basic', [TimelineBasic::class, 'index'])->name('extended-ui-timeline-basic');
    Route::get('/extended/ui-timeline-fullscreen', [TimelineFullscreen::class, 'index'])->name('extended-ui-timeline-fullscreen');
    Route::get('/extended/ui-tour', [Tour::class, 'index'])->name('extended-ui-tour');
    Route::get('/extended/ui-treeview', [Treeview::class, 'index'])->name('extended-ui-treeview');
    Route::get('/extended/ui-misc', [Misc::class, 'index'])->name('extended-ui-misc');

    // Icons
    Route::get('/icons/icons-ri', [RiIcons::class, 'index'])->name('icons-ri');

    // Form Elements
    Route::get('/forms/basic-inputs', [BasicInput::class, 'index'])->name('forms-basic-inputs');
    Route::get('/forms/input-groups', [InputGroups::class, 'index'])->name('forms-input-groups');
    Route::get('/forms/custom-options', [CustomOptions::class, 'index'])->name('forms-custom-options');
    Route::get('/forms/editors', [Editors::class, 'index'])->name('forms-editors');
    Route::get('/forms/file-upload', [FileUpload::class, 'index'])->name('forms-file-upload');
    Route::get('/forms/pickers', [Picker::class, 'index'])->name('forms-pickers');
    Route::get('/forms/selects', [Selects::class, 'index'])->name('forms-selects');
    Route::get('/forms/sliders', [Sliders::class, 'index'])->name('forms-sliders');
    Route::get('/forms/switches', [Switches::class, 'index'])->name('forms-switches');
    Route::get('/forms/extras', [Extras::class, 'index'])->name('forms-extras');

    // Form Layouts
    Route::get('/form/layouts-vertical', [VerticalForm::class, 'index'])->name('form-layouts-vertical');
    Route::get('/form/layouts-horizontal', [HorizontalForm::class, 'index'])->name('form-layouts-horizontal');
    Route::get('/form/layouts-sticky', [StickyActions::class, 'index'])->name('form-layouts-sticky');

    // Form Wizards
    Route::get('/form/wizard-numbered', [FormWizardNumbered::class, 'index'])->name('form-wizard-numbered');
    Route::get('/form/wizard-icons', [FormWizardIcons::class, 'index'])->name('form-wizard-icons');
    Route::get('/form/validation', [Validation::class, 'index'])->name('form-validation');

    // Tables
    Route::get('/tables/basic', [TablesBasic::class, 'index'])->name('tables-basic');
    Route::get('/tables/datatables-basic', [DatatableBasic::class, 'index'])->name('tables-datatables-basic');
    Route::get('/tables/datatables-advanced', [DatatableAdvanced::class, 'index'])->name('tables-datatables-advanced');
    Route::get('/tables/datatables-extensions', [DatatableExtensions::class, 'index'])->name('tables-datatables-extensions');

    // Charts
    Route::get('/charts/apex', [ApexCharts::class, 'index'])->name('charts-apex');
    Route::get('/charts/chartjs', [ChartJs::class, 'index'])->name('charts-chartjs');

    // Maps
    Route::get('/maps/leaflet', [Leaflet::class, 'index'])->name('maps-leaflet');

    // Unified User Management (redirects to CRM User Management & Client Assignment)
    Route::middleware(['admin'])->group(function () {
        Route::get('/laravel/user-management', fn () => redirect()->route('crm.team.index'))->name('laravel-example-user-management');
        Route::resource('/user-list', UserManagement::class);
    });
});

// Public Media Storage Direct Serving (Prevents 403 Forbidden on Apache / cPanel / Hostinger symlinks)
Route::get('/storage/{path}', function ($path) {
    $candidates = [
        storage_path('app/public/' . $path),
        public_path('storage/' . $path),
        public_path('uploads/' . $path),
    ];
    foreach ($candidates as $filePath) {
        if (file_exists($filePath) && is_file($filePath)) {
            $mime = mime_content_type($filePath) ?: 'image/jpeg';
            return response()->file($filePath, [
                'Content-Type' => $mime,
                'Access-Control-Allow-Origin' => '*',
                'Cache-Control' => 'public, max-age=86400',
            ]);
        }
    }
    abort(404);
})->where('path', '.*');

Route::get('/uploads/{path}', function ($path) {
    $filePath = public_path('uploads/' . $path);
    if (file_exists($filePath) && is_file($filePath)) {
        $mime = mime_content_type($filePath) ?: 'image/jpeg';
        return response()->file($filePath, [
            'Content-Type' => $mime,
            'Access-Control-Allow-Origin' => '*',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
    abort(404);
})->where('path', '.*');
