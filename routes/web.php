<?php

use App\Http\Controllers\ErpController;
use App\Http\Controllers\ExtendedSuiteController;
use App\Http\Controllers\PlatformController;
use App\Http\Controllers\SuiteController;
use Illuminate\Support\Facades\Route;

// Public School Website, Alumni Reunion RSVP & Certificate Verification (No Login Required)
Route::get('/s/{subdomain}', [ExtendedSuiteController::class, 'publicWebsite'])->name('public.website');
Route::get('/reunion/{slug}', [ExtendedSuiteController::class, 'publicRsvp'])->name('public.rsvp');
Route::post('/reunion/{slug}', [ExtendedSuiteController::class, 'publicRsvpSubmit'])->name('public.rsvp.submit');
Route::get('/verify/certificate/{code}', [ExtendedSuiteController::class, 'certificateVerify'])->name('certificate.verify');

Route::get('/setup', [ErpController::class, 'setup'])->middleware('guest')->name('setup');
Route::post('/setup', [ErpController::class, 'register'])->middleware(['guest', 'throttle:5,1']);
Route::view('/login', 'erp.login')->middleware('guest')->name('login');
Route::post('/login', [ErpController::class, 'login'])->middleware(['guest', 'throttle:8,1']);
Route::post('/quick-login', [ErpController::class, 'quickLogin'])->middleware(['guest', 'throttle:20,1'])->name('quick-login');
Route::get('/invite/{token}', [ErpController::class, 'showInvite'])->name('invite.show');
Route::post('/invite/{token}', [ErpController::class, 'acceptInvite'])->name('invite.accept');

Route::post('/locale', [ErpController::class, 'setLocale'])->name('locale.set');
Route::post('/theme', [ErpController::class, 'setTheme'])->name('theme.set');

Route::middleware(['auth', 'active.account'])->group(function () {
    Route::get('/', [PlatformController::class, 'dashboard'])->name('dashboard');
    Route::post('/logout', [ErpController::class, 'logout'])->name('logout');
    Route::post('/notifications/read', [ErpController::class, 'markNotificationsRead'])->name('notifications.read');
    Route::get('/reports', [ErpController::class, 'reports'])->middleware('permission:reports.view')->name('reports');

    // Platform Console Modules
    Route::prefix('platform')->name('platform.')->group(function () {
        Route::get('/profile', [PlatformController::class, 'profile'])->name('profile');
        Route::put('/profile', [PlatformController::class, 'updateProfile'])->name('profile.update');
        Route::put('/profile/password', [PlatformController::class, 'updatePassword'])->name('profile.password');

        // Schools Management & Per-School Sub-modules
        Route::middleware('permission:platform.schools')->group(function () {
            Route::get('/schools', [PlatformController::class, 'schools'])->name('schools');
            Route::get('/schools/create', [PlatformController::class, 'schoolCreate'])->name('schools.create');
            Route::post('/schools', [PlatformController::class, 'schoolStore'])->name('schools.store');
            Route::post('/schools/impersonate/exit', [PlatformController::class, 'schoolImpersonateExit'])->name('impersonate.exit');

            Route::prefix('/schools/{id}')->whereNumber('id')->group(function () {
                Route::get('/analytics', [PlatformController::class, 'schoolAnalytics'])->name('schools.analytics');
                Route::get('/backups', [PlatformController::class, 'schoolBackups'])->name('schools.backups');
                Route::post('/backups', [PlatformController::class, 'schoolBackupCreate'])->name('schools.backups.create');
                Route::get('/backups/{backupId}/download', [PlatformController::class, 'schoolBackupDownload'])->whereNumber('backupId')->name('schools.backups.download');
                Route::delete('/backups/{backupId}', [PlatformController::class, 'schoolBackupDelete'])->whereNumber('backupId')->name('schools.backups.delete');

                Route::get('/explorer', [PlatformController::class, 'schoolExplorer'])->name('schools.explorer');

                Route::get('/billing', [PlatformController::class, 'schoolBilling'])->name('schools.billing');
                Route::post('/billing/details', [PlatformController::class, 'schoolBillingSave'])->name('schools.billing.save');
                Route::post('/billing/invoices', [PlatformController::class, 'schoolInvoiceCreate'])->name('schools.invoices.create');
                Route::post('/billing/invoices/{invoiceId}/pay', [PlatformController::class, 'schoolInvoicePay'])->whereNumber('invoiceId')->name('schools.invoices.pay');

                Route::get('/edit', [PlatformController::class, 'schoolEdit'])->name('schools.edit');
                Route::put('/edit', [PlatformController::class, 'schoolUpdate'])->name('schools.update');
                Route::post('/impersonate', [PlatformController::class, 'schoolImpersonate'])->name('schools.impersonate');
                Route::post('/security-reset', [PlatformController::class, 'schoolSecurityReset'])->name('schools.security-reset');
                Route::post('/retry-invite', [PlatformController::class, 'schoolRetryInvite'])->name('schools.retry-invite');
                Route::post('/terminate', [PlatformController::class, 'schoolTerminate'])->name('schools.terminate');
            });
        });

        // Plans, Add-ons, Team, Billing, Templates, Settings, Comms, API Docs, Tickets
        Route::get('/plans', [PlatformController::class, 'plans'])->middleware('permission:platform.plans')->name('plans');
        Route::get('/plans/create', [PlatformController::class, 'planCreate'])->middleware('permission:platform.plans')->name('plans.create');
        Route::get('/plans/{id}/edit', [PlatformController::class, 'planEdit'])->middleware('permission:platform.plans')->whereNumber('id')->name('plans.edit');
        Route::post('/plans', [PlatformController::class, 'planSave'])->middleware('permission:platform.plans')->name('plans.save');
        Route::get('/plans/{id}/delete', [PlatformController::class, 'planDeleteConfirm'])->middleware('permission:platform.plans')->whereNumber('id')->name('plans.delete-confirm');
        Route::delete('/plans/{id}', [PlatformController::class, 'planDelete'])->middleware('permission:platform.plans')->whereNumber('id')->name('plans.delete');

        Route::get('/addons', [PlatformController::class, 'addons'])->middleware('permission:platform.addons')->name('addons');
        Route::get('/addons/create', [PlatformController::class, 'addonCreate'])->middleware('permission:platform.addons')->name('addons.create');
        Route::get('/addons/{id}/edit', [PlatformController::class, 'addonEdit'])->middleware('permission:platform.addons')->whereNumber('id')->name('addons.edit');
        Route::post('/addons', [PlatformController::class, 'addonSave'])->middleware('permission:platform.addons')->name('addons.save');
        Route::delete('/addons/{id}', [PlatformController::class, 'addonDelete'])->middleware('permission:platform.addons')->whereNumber('id')->name('addons.delete');

        Route::get('/team', [PlatformController::class, 'team'])->middleware('permission:platform.team')->name('team');
        Route::post('/team', [PlatformController::class, 'teamSave'])->middleware('permission:platform.team')->name('team.save');
        Route::put('/team/{id}/role', [PlatformController::class, 'teamUpdateRole'])->middleware('permission:platform.team')->whereNumber('id')->name('team.role');
        Route::delete('/team/{id}', [PlatformController::class, 'teamDelete'])->middleware('permission:platform.team')->whereNumber('id')->name('team.delete');

        Route::get('/billing', [PlatformController::class, 'billing'])->middleware('permission:platform.billing')->name('billing');
        Route::post('/billing/invoice', [PlatformController::class, 'billingInvoiceCreate'])->middleware('permission:platform.billing')->name('billing.invoice.create');
        Route::post('/billing/presets', [PlatformController::class, 'billingPresetsSave'])->middleware('permission:platform.billing')->name('billing.presets.save');
        Route::get('/templates', [PlatformController::class, 'templates'])->middleware('permission:platform.templates')->name('templates');
        Route::get('/templates/create', [PlatformController::class, 'templateCreate'])->middleware('permission:platform.templates')->name('templates.create');
        Route::get('/templates/designer', [PlatformController::class, 'templateDesigner'])->middleware('permission:platform.templates')->name('templates.designer');
        Route::get('/templates/{id}/edit', [PlatformController::class, 'templateEdit'])->middleware('permission:platform.templates')->whereNumber('id')->name('templates.edit');
        Route::post('/templates', [PlatformController::class, 'templateSave'])->middleware('permission:platform.templates')->name('templates.save');
        Route::delete('/templates/{id}', [PlatformController::class, 'templateDelete'])->middleware('permission:platform.templates')->whereNumber('id')->name('templates.delete');

        Route::prefix('reports')->name('reports.')->group(function () {
            Route::get('/login-logs', [PlatformController::class, 'reportLoginLogs'])->middleware('permission:reports.login-logs')->name('login-logs');
            Route::delete('/login-logs', [PlatformController::class, 'reportLoginLogsClear'])->middleware('permission:reports.login-logs.clear')->name('login-logs.clear');
            Route::get('/schools-usage', [PlatformController::class, 'reportSchoolsUsage'])->middleware('permission:reports.schools-usage')->name('schools-usage');
            Route::get('/fee-collections', [PlatformController::class, 'reportFeeCollections'])->middleware('permission:reports.fee-collections')->name('fee-collections');
            Route::get('/income-expense', [PlatformController::class, 'reportIncomeExpense'])->middleware('permission:reports.income-expense')->name('income-expense');
            Route::get('/attendance-trends', [PlatformController::class, 'reportAttendanceTrends'])->middleware('permission:reports.attendance-trends')->name('attendance-trends');
            Route::get('/engagement-audit', [PlatformController::class, 'reportEngagementAudit'])->middleware('permission:reports.engagement-audit')->name('engagement-audit');
            Route::get('/communications', [PlatformController::class, 'reportCommunications'])->middleware('permission:reports.communications')->name('communications');
        });
        Route::get('/settings', [PlatformController::class, 'settings'])->middleware('permission:platform.settings')->name('settings');
        Route::get('/settings/general', [PlatformController::class, 'settingsGeneral'])->middleware('permission:platform.settings')->name('settings.general');
        Route::post('/settings', [PlatformController::class, 'settingsSave'])->middleware('permission:platform.settings')->name('settings.save');
        Route::post('/settings/roles', [PlatformController::class, 'saveRolePermissions'])->middleware('permission:platform.settings')->name('settings.roles.save');
        Route::post('/settings/roles/create', [PlatformController::class, 'createRole'])->middleware('permission:platform.settings')->name('settings.roles.create');
        Route::delete('/settings/roles/{id}', [PlatformController::class, 'deleteRole'])->middleware('permission:platform.settings')->whereNumber('id')->name('settings.roles.delete');
        Route::get('/comms', [PlatformController::class, 'comms'])->middleware('permission:platform.comms')->name('comms');
        Route::post('/comms', [PlatformController::class, 'commsTopup'])->middleware('permission:platform.comms')->name('comms.topup');
        Route::get('/api-docs', [PlatformController::class, 'apiDocs'])->middleware('permission:platform.api-docs')->name('api-docs');
        Route::get('/tickets', [PlatformController::class, 'tickets'])->middleware('permission:platform.tickets')->name('tickets');
        Route::post('/tickets', [PlatformController::class, 'ticketSave'])->middleware('permission:platform.tickets')->name('tickets.save');
        Route::post('/tickets/{id}/reply', [PlatformController::class, 'ticketReply'])->middleware('permission:platform.tickets')->whereNumber('id')->name('tickets.reply');
    });

    // V3.8.0 Interactive Suite Modules
    Route::prefix('suite')->name('suite.')->group(function () {
        Route::post('/leads/{id}/convert', [SuiteController::class, 'convertLead'])->middleware(['permission:module.leads', 'permission:records.write'])->whereNumber('id')->name('leads.convert');
        Route::get('/hpc', [SuiteController::class, 'hpc'])->middleware('permission:module.results')->name('hpc');
        Route::get('/canteen-pos', [SuiteController::class, 'canteenPos'])->middleware('permission:module.canteen_wallets')->name('canteen-pos');
        Route::post('/canteen-pos', [SuiteController::class, 'canteenCharge'])->middleware(['permission:module.canteen_wallets', 'permission:records.write'])->name('canteen.charge');
        Route::get('/id-cards', [SuiteController::class, 'idCards'])->middleware('permission:module.students')->name('id-cards');
        Route::get('/students/{id}/profile', [ExtendedSuiteController::class, 'studentProfile'])->middleware('permission:module.students')->whereNumber('id')->name('students.profile');
        Route::match(['get', 'post'], '/ai-assistant', [SuiteController::class, 'aiAssistant'])->name('ai-assistant');
        Route::get('/apps-center', [SuiteController::class, 'appsCenter'])->name('apps-center');
        Route::get('/import-hub', [SuiteController::class, 'importHub'])->middleware('permission:records.write')->name('import-hub');
        Route::post('/import-hub', [SuiteController::class, 'importRun'])->middleware('permission:records.write')->name('import-hub.run');
        Route::post('/import-hub/{batchId}/undo', [SuiteController::class, 'importUndo'])->middleware('permission:records.write')->whereNumber('batchId')->name('import-hub.undo');
        Route::get('/undo-center', [SuiteController::class, 'undoCenter'])->name('undo-center');
        Route::post('/undo-center/setting/{historyId}', [SuiteController::class, 'undoSetting'])->middleware('permission:platform.settings')->whereNumber('historyId')->name('undo-center.setting');
        Route::post('/undo-center/student/{studentId}', [SuiteController::class, 'restoreStudent'])->middleware('permission:records.write')->whereNumber('studentId')->name('undo-center.restore-student');
        Route::get('/reports-360', [SuiteController::class, 'reports360'])->middleware('permission:reports.view')->name('reports-360');
        Route::get('/navigator', [SuiteController::class, 'navigator'])->name('navigator');
        Route::get('/payrolls/{id}/slip', [SuiteController::class, 'payrollSlip'])->middleware('permission:module.payrolls')->whereNumber('id')->name('payrolls.slip');
        Route::get('/courses/{id}', [SuiteController::class, 'courseManage'])->middleware('permission:module.online_courses')->whereNumber('id')->name('courses.manage');
        Route::post('/courses/{id}/lessons', [SuiteController::class, 'courseLessonAdd'])->middleware(['permission:module.online_courses', 'permission:records.write'])->whereNumber('id')->name('courses.lesson');
        Route::get('/exams/{id}/questions', [SuiteController::class, 'examQuestions'])->middleware(['permission:module.online_exams', 'permission:records.write'])->whereNumber('id')->name('exams.questions');
        Route::post('/exams/{id}/questions', [SuiteController::class, 'examQuestionAdd'])->middleware(['permission:module.online_exams', 'permission:records.write'])->whereNumber('id')->name('exams.question.add');
        Route::get('/rooms-finder', [SuiteController::class, 'roomsFinder'])->middleware('permission:module.rooms')->name('rooms-finder');

        // Phase A-D Extended Workflows
        Route::post('/courses/{id}/enroll', [ExtendedSuiteController::class, 'courseEnroll'])->middleware(['permission:module.online_courses', 'permission:records.write'])->whereNumber('id')->name('courses.enroll');
        Route::post('/courses/enrollments/{enrollmentId}/complete', [ExtendedSuiteController::class, 'courseComplete'])->middleware(['permission:module.online_courses', 'permission:records.write'])->whereNumber('enrollmentId')->name('courses.complete');
        Route::get('/certificates', [ExtendedSuiteController::class, 'certificateGenerator'])->middleware('permission:module.results')->name('certificates');
        Route::post('/certificates/issue', [ExtendedSuiteController::class, 'certificateIssue'])->middleware(['permission:module.results', 'permission:records.write'])->name('certificates.issue');
        Route::post('/certificates/{id}/revoke', [ExtendedSuiteController::class, 'certificateRevoke'])->middleware(['permission:module.results', 'permission:records.write'])->whereNumber('id')->name('certificates.revoke');
        Route::get('/exams/{id}/attempt', [ExtendedSuiteController::class, 'examAttempt'])->middleware('permission:module.online_exams')->whereNumber('id')->name('exams.attempt');
        Route::post('/exams/{id}/attempt', [ExtendedSuiteController::class, 'examSubmit'])->middleware('permission:module.online_exams')->whereNumber('id')->name('exams.submit');
        Route::get('/lab-desk', [ExtendedSuiteController::class, 'labDesk'])->middleware('permission:module.labs')->name('lab-desk');
        Route::post('/lab-desk', [ExtendedSuiteController::class, 'labLogStore'])->middleware(['permission:module.labs', 'permission:records.write'])->name('lab-desk.store');
        Route::post('/lab-desk/{id}/return', [ExtendedSuiteController::class, 'labLogReturn'])->middleware(['permission:module.labs', 'permission:records.write'])->whereNumber('id')->name('lab-desk.return');
        Route::delete('/lab-desk/{id}', [ExtendedSuiteController::class, 'labLogDestroy'])->middleware(['permission:module.labs', 'permission:records.write'])->whereNumber('id')->name('lab-desk.destroy');
        Route::get('/room-bookings', [ExtendedSuiteController::class, 'roomBookings'])->middleware('permission:module.rooms')->name('room-bookings');
        Route::post('/room-bookings', [ExtendedSuiteController::class, 'roomBookingStore'])->middleware(['permission:module.rooms', 'permission:records.write'])->name('room-bookings.store');
        Route::post('/room-bookings/{id}/approve', [ExtendedSuiteController::class, 'roomBookingApprove'])->middleware(['permission:module.rooms', 'permission:records.write'])->whereNumber('id')->name('room-bookings.approve');
        Route::post('/room-bookings/{id}/reject', [ExtendedSuiteController::class, 'roomBookingReject'])->middleware(['permission:module.rooms', 'permission:records.write'])->whereNumber('id')->name('room-bookings.reject');
        Route::delete('/room-bookings/{id}', [ExtendedSuiteController::class, 'roomBookingDestroy'])->middleware(['permission:module.rooms', 'permission:records.write'])->whereNumber('id')->name('room-bookings.destroy');
        Route::get('/reunions', [ExtendedSuiteController::class, 'reunions'])->middleware('permission:module.alumni')->name('reunions');
        Route::post('/reunions', [ExtendedSuiteController::class, 'reunionStore'])->middleware(['permission:module.alumni', 'permission:records.write'])->name('reunions.store');
        Route::delete('/reunions/{id}', [ExtendedSuiteController::class, 'reunionDestroy'])->middleware(['permission:module.alumni', 'permission:records.write'])->whereNumber('id')->name('reunions.destroy');
        Route::post('/reunions/rsvp/{id}/checkin', [ExtendedSuiteController::class, 'rsvpCheckin'])->middleware(['permission:module.alumni', 'permission:records.write'])->whereNumber('id')->name('reunions.checkin');
        Route::post('/reunions/rsvp/{id}/promote', [ExtendedSuiteController::class, 'rsvpPromote'])->middleware(['permission:module.alumni', 'permission:records.write'])->whereNumber('id')->name('reunions.promote');
        Route::delete('/reunions/rsvp/{id}', [ExtendedSuiteController::class, 'rsvpDestroy'])->middleware(['permission:module.alumni', 'permission:records.write'])->whereNumber('id')->name('reunions.rsvp.destroy');
        Route::post('/canteen/topup', [ExtendedSuiteController::class, 'canteenTopup'])->middleware(['permission:module.canteen_wallets', 'permission:records.write'])->name('canteen.topup');
        Route::post('/canteen/items', [ExtendedSuiteController::class, 'canteenItemStore'])->middleware(['permission:module.canteen_wallets', 'permission:records.write'])->name('canteen.items.store');
        Route::get('/library-issues', [ExtendedSuiteController::class, 'libraryIssues'])->middleware('permission:module.library')->name('library-issues');
        Route::post('/library-issues', [ExtendedSuiteController::class, 'libraryIssueStore'])->middleware(['permission:module.library', 'permission:records.write'])->name('library-issues.store');
        Route::post('/library-issues/{id}/return', [ExtendedSuiteController::class, 'libraryReturn'])->middleware(['permission:module.library', 'permission:records.write'])->whereNumber('id')->name('library-issues.return');
        Route::delete('/library-issues/{id}', [ExtendedSuiteController::class, 'libraryIssueDestroy'])->middleware(['permission:module.library', 'permission:records.write'])->whereNumber('id')->name('library-issues.destroy');
        Route::get('/transport-boarding', [ExtendedSuiteController::class, 'transportBoarding'])->middleware('permission:module.transport')->name('transport-boarding');
        Route::post('/transport-boarding', [ExtendedSuiteController::class, 'transportBoardStore'])->middleware(['permission:module.transport', 'permission:records.write'])->name('transport-boarding.store');
        Route::delete('/transport-boarding/{id}', [ExtendedSuiteController::class, 'transportBoardDestroy'])->middleware(['permission:module.transport', 'permission:records.write'])->whereNumber('id')->name('transport-boarding.destroy');
        Route::get('/hostel-allocations', [ExtendedSuiteController::class, 'hostelAllocations'])->middleware('permission:module.hostels')->name('hostel-allocations');
        Route::post('/hostel-allocations', [ExtendedSuiteController::class, 'hostelAllocate'])->middleware(['permission:module.hostels', 'permission:records.write'])->name('hostel-allocations.store');
        Route::post('/hostel-allocations/{id}/vacate', [ExtendedSuiteController::class, 'hostelVacate'])->middleware(['permission:module.hostels', 'permission:records.write'])->whereNumber('id')->name('hostel-allocations.vacate');
        Route::delete('/hostel-allocations/{id}', [ExtendedSuiteController::class, 'hostelDestroy'])->middleware(['permission:module.hostels', 'permission:records.write'])->whereNumber('id')->name('hostel-allocations.destroy');
        Route::get('/promotions', [ExtendedSuiteController::class, 'promotions'])->middleware(['permission:module.students', 'permission:records.write'])->name('promotions');
        Route::post('/promotions', [ExtendedSuiteController::class, 'promoteStore'])->middleware(['permission:module.students', 'permission:records.write'])->name('promotions.store');
        Route::post('/promotions/{id}/undo', [ExtendedSuiteController::class, 'promoteUndo'])->middleware(['permission:module.students', 'permission:records.write'])->whereNumber('id')->name('promotions.undo');
        Route::get('/fees', [ExtendedSuiteController::class, 'feesWorkspace'])->middleware('permission:module.fees')->name('fees.workspace');
        Route::post('/fees/discounts', [ExtendedSuiteController::class, 'feeDiscountStore'])->middleware(['permission:module.fees', 'permission:records.write'])->name('fees.discounts.store');
        Route::post('/fees/discounts/{id}/update', [ExtendedSuiteController::class, 'feeDiscountUpdate'])->middleware(['permission:module.fees', 'permission:records.write'])->whereNumber('id')->name('fees.discounts.update');
        Route::post('/fees/discounts/{id}/delete', [ExtendedSuiteController::class, 'feeDiscountDelete'])->middleware(['permission:module.fees', 'permission:records.write'])->whereNumber('id')->name('fees.discounts.delete');
        Route::post('/fees/discounts/apply', [ExtendedSuiteController::class, 'feeDiscountApply'])->middleware(['permission:module.fees', 'permission:records.write'])->name('fees.discounts.apply');
        Route::post('/fees/collect', [ExtendedSuiteController::class, 'feesCollect'])->middleware(['permission:module.fees', 'permission:records.write'])->name('fees.collect');
        Route::post('/fees/assign', [ExtendedSuiteController::class, 'feesAssign'])->middleware(['permission:module.fees', 'permission:records.write'])->name('fees.assign');
        Route::post('/fees/unassign', [ExtendedSuiteController::class, 'feesUnassign'])->middleware(['permission:module.fees', 'permission:records.write'])->name('fees.unassign');
        Route::post('/fees/carry-forward', [ExtendedSuiteController::class, 'feesCarryForward'])->middleware(['permission:module.fees', 'permission:records.write'])->name('fees.carry-forward');
        Route::post('/fees/{id}/revert', [ExtendedSuiteController::class, 'feeRevert'])->middleware(['permission:module.fees', 'permission:records.write'])->whereNumber('id')->name('fees.revert');
        Route::get('/smart-attendance', [ExtendedSuiteController::class, 'smartAttendance'])->middleware('permission:module.attendance')->name('smart-attendance');
        Route::post('/smart-attendance', [ExtendedSuiteController::class, 'qrCheckin'])->middleware(['permission:module.attendance', 'permission:records.write'])->name('smart-attendance.checkin');
        Route::delete('/smart-attendance/{id}', [ExtendedSuiteController::class, 'smartAttendanceDestroy'])->middleware(['permission:module.attendance', 'permission:records.write'])->whereNumber('id')->name('smart-attendance.destroy');
        Route::post('/import-hub/dry-run', [ExtendedSuiteController::class, 'importDryRun'])->middleware('permission:records.write')->name('import-hub.dry-run');
        Route::post('/reports-360/save-view', [ExtendedSuiteController::class, 'saveReportView'])->middleware('permission:reports.view')->name('reports-360.save-view');
    });

    // Existing Generic ERP CRUD Modules
    Route::post('/manage/inventory_items/{id}/adjust', [ErpController::class, 'adjustInventory'])->middleware(['permission:module.inventory_items', 'permission:records.write'])->whereNumber('id')->name('erp.inventory.adjust');
    Route::get('/manage/{module}/export', [ErpController::class, 'export'])->name('erp.export');
    Route::get('/manage/{module}', [ErpController::class, 'index'])->name('erp.index');
    Route::post('/manage/{module}', [ErpController::class, 'save'])->name('erp.create');
    Route::put('/manage/{module}/{id}', [ErpController::class, 'save'])->whereNumber('id')->name('erp.update');
    Route::delete('/manage/{module}/{id}', [ErpController::class, 'delete'])->whereNumber('id')->name('erp.delete');
});
