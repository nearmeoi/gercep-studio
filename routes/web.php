<?php

use App\Http\Controllers\AccessController;
use App\Http\Controllers\ArchiveController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\BulkActionController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\Company\AssetController;
use App\Http\Controllers\Company\AttendanceController;
use App\Http\Controllers\Company\ContractController;
use App\Http\Controllers\Company\LeaveController;
use App\Http\Controllers\CompanySettingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExecutiveDashboardController;
use App\Http\Controllers\ExpenseClaimController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\Finance\BillController;
use App\Http\Controllers\Finance\ClaimApprovalController;
use App\Http\Controllers\Finance\FinanceAccountController;
use App\Http\Controllers\Finance\FinanceCategoryController;
use App\Http\Controllers\Finance\FinanceDashboardController;
use App\Http\Controllers\Finance\FinanceProjectController;
use App\Http\Controllers\Finance\FinanceReserveController;
use App\Http\Controllers\Finance\FinanceTransactionController;
use App\Http\Controllers\Finance\InvoiceController;
use App\Http\Controllers\Finance\PayrollController;
use App\Http\Controllers\Finance\RecurringExpenseController;
use App\Http\Controllers\Finance\ReportController;
use App\Http\Controllers\FollowUpController;
use App\Http\Controllers\GlobalSearchController;
use App\Http\Controllers\MilestoneController;
use App\Http\Controllers\PayslipController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectBoardController;
use App\Http\Controllers\ProjectCalendarController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectDocumentController;
use App\Http\Controllers\ProjectFinanceController;
use App\Http\Controllers\ProjectTeamController;
use App\Http\Controllers\PublicMilestoneController;
use App\Http\Controllers\PublicProjectController;
use App\Http\Controllers\PublicRevisionController;
use App\Http\Controllers\QuoteController;
use App\Http\Controllers\ReferralController;
use App\Http\Controllers\RelationController;
use App\Http\Controllers\RevisionController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TeamCalendarController;
use App\Http\Controllers\TutorialController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WorkOrderController;
use App\Http\Middleware\EnsureModuleAccess;
use App\Http\Middleware\GenerateRecurringBills;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public project page (read-only, no login)
|--------------------------------------------------------------------------
*/
Route::get('/p/{token}', [PublicProjectController::class, 'show'])
    ->where('token', '[A-Za-z0-9]{48}')
    ->name('public.projects.show');

Route::post('/p/{token}/tahap/{milestone}/setujui', [PublicMilestoneController::class, 'approve'])
    ->where(['token' => '[A-Za-z0-9]{48}', 'milestone' => '[0-9]+'])
    ->middleware('throttle:10,1')
    ->name('public.projects.milestones.approve');

Route::post('/p/{token}/revisi', [PublicRevisionController::class, 'store'])
    ->where('token', '[A-Za-z0-9]{48}')
    ->middleware('throttle:10,1')
    ->name('public.projects.revisions.store');

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');

});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::get('search', GlobalSearchController::class)
    ->middleware(['auth', 'throttle:120,1'])
    ->name('search');

Route::post('favorites/toggle', [FavoriteController::class, 'toggle'])
    ->middleware(['auth', 'throttle:60,1'])
    ->name('favorites.toggle');

Route::delete('favorites/{favorite}', [FavoriteController::class, 'destroy'])
    ->middleware(['auth', 'throttle:60,1'])
    ->name('favorites.destroy');

/*
|--------------------------------------------------------------------------
| Internal application
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', EnsureModuleAccess::class])->group(function () {
    Route::get('/portal', PortalController::class)->name('portal');
    Route::get('/ringkasan', ExecutiveDashboardController::class)->name('executive');
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::get('profil', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('profil/password', [ProfileController::class, 'updatePassword'])
        ->middleware('throttle:10,1')
        ->name('profile.password');

    Route::post('tutorial/progress', [TutorialController::class, 'progress'])
        ->name('tutorial.progress');
    Route::post('tutorial/complete', [TutorialController::class, 'complete'])
        ->name('tutorial.complete');
    Route::post('tutorial/replay', [TutorialController::class, 'replay'])
        ->name('tutorial.replay');
    Route::post('tutorial/stop', [TutorialController::class, 'stopReplay'])
        ->name('tutorial.stop');

    // Module 1 — Client Tracker
    Route::post('clients/massal', [BulkActionController::class, 'clients'])->name('clients.bulk');
    Route::resource('clients', ClientController::class);
    Route::post('clients/{client}/follow-ups', [FollowUpController::class, 'store'])
        ->name('clients.follow-ups.store');
    Route::post('clients/{client}/calon-proyek', [ClientController::class, 'storeProspect'])
        ->name('clients.prospects.store');

    // Module 1b - Relasi & pipeline referral
    Route::get('relations/export', [RelationController::class, 'export'])
        ->name('relations.export');
    Route::get('relations/template', [RelationController::class, 'template'])
        ->name('relations.template');
    Route::post('relations/import', [RelationController::class, 'import'])
        ->name('relations.import');
    Route::post('relations/massal', [BulkActionController::class, 'relations'])->name('relations.bulk');
    Route::resource('relations', RelationController::class);
    Route::post('relations/{relation}/interaksi', [RelationController::class, 'logInteraction'])
        ->name('relations.interactions.store');
    Route::post('relations/{relation}/calon-klien', [RelationController::class, 'makeClient'])
        ->name('relations.client');

    // Penawaran harga
    Route::post('quotes/massal', [BulkActionController::class, 'quotes'])->name('quotes.bulk');
    Route::resource('quotes', QuoteController::class);
    Route::patch('quotes/{quote}/status', [QuoteController::class, 'updateStatus'])
        ->name('quotes.status');
    Route::put('quotes/{quote}/rab', [QuoteController::class, 'updateBudget'])
        ->middleware('can:view-finance')
        ->name('quotes.budget');
    Route::post('quotes/{quote}/proyek', [QuoteController::class, 'convert'])
        ->name('quotes.convert');
    Route::get('quotes/{quote}/cetak', [QuoteController::class, 'print'])
        ->name('quotes.print');

    // Komisi referral berisi nominal, jadi hanya untuk tim keuangan.
    Route::middleware('can:module.referrals')->group(function () {
        Route::get('referrals/export', [ReferralController::class, 'export'])
            ->name('referrals.export');
        Route::get('referrals', [ReferralController::class, 'index'])
            ->name('referrals.index');
        Route::get('referrals/{client}/slip', [ReferralController::class, 'slip'])
            ->name('referrals.slip');
        Route::get('referrals/{client}/bukti', [ReferralController::class, 'proof'])
            ->name('referrals.proof');
        Route::put('referrals/{client}', [ReferralController::class, 'update'])
            ->name('referrals.update');
    });

    // Module 2 — Projects & tasks
    Route::get('projects/kanban', [ProjectBoardController::class, 'all'])
        ->name('projects.kanban.all');
    Route::post('projects/massal', [BulkActionController::class, 'projects'])->name('projects.bulk');
    Route::resource('projects', ProjectController::class);
    Route::patch('projects/{project}/status', [ProjectController::class, 'updateStatus'])->name('projects.status');
    Route::get('projects/{project}/kanban', [ProjectBoardController::class, 'kanban'])
        ->name('projects.kanban');
    Route::get('projects/{project}/kalender', [ProjectCalendarController::class, 'show'])
        ->name('projects.calendar');
    Route::get('projects/{project}/tim', [ProjectTeamController::class, 'edit'])
        ->name('projects.team');
    Route::post('projects/{project}/tim', [ProjectTeamController::class, 'store'])
        ->name('projects.team.store');
    Route::patch('projects/{project}/tim/manager', [ProjectTeamController::class, 'updateManager'])
        ->name('projects.team.manager');
    Route::delete('projects/{project}/tim/{user}', [ProjectTeamController::class, 'destroy'])
        ->name('projects.team.destroy');
    Route::get('projects/spk/{workOrder}', WorkOrderController::class)->name('projects.work-orders.show');
    Route::get('projects/{project}/arsip', [ProjectDocumentController::class, 'index'])
        ->name('projects.archive');
    Route::post('projects/{project}/arsip', [ProjectDocumentController::class, 'store'])
        ->name('projects.archive.store');
    Route::get('projects/{project}/arsip/{document}/unduh', [ProjectDocumentController::class, 'download'])
        ->name('projects.archive.download');
    Route::delete('projects/{project}/arsip/{document}', [ProjectDocumentController::class, 'destroy'])
        ->name('projects.archive.destroy');
    Route::get('projects/{project}/keuangan', [ProjectFinanceController::class, 'show'])
        ->name('projects.finance');
    Route::put('projects/{project}/keuangan', [ProjectFinanceController::class, 'update'])
        ->name('projects.finance.update');
    Route::post('projects/{project}/keuangan/transaksi', [ProjectFinanceController::class, 'storeEntry'])
        ->name('projects.finance.entries.store');
    Route::put('projects/{project}/keuangan/transaksi/{entry}', [ProjectFinanceController::class, 'updateEntry'])
        ->name('projects.finance.entries.update');
    Route::delete('projects/{project}/keuangan/transaksi/{entry}', [ProjectFinanceController::class, 'destroyEntry'])
        ->name('projects.finance.entries.destroy');
    Route::patch('projects/{project}/arsipkan', [ProjectController::class, 'toggleArchive'])
        ->name('projects.archived.toggle');
    Route::get('kalender-tim', [TeamCalendarController::class, 'index'])
        ->name('team.calendar');
    Route::get('projects/{project}/mingguan', [ProjectController::class, 'weekly'])
        ->name('projects.weekly');
    Route::get('projects/{project}/laporan', [ProjectController::class, 'report'])
        ->name('projects.report');
    Route::patch('projects/{project}/public', [ProjectController::class, 'togglePublic'])
        ->name('projects.public.toggle');
    Route::post('projects/{project}/public/regenerate', [ProjectController::class, 'regeneratePublic'])
        ->name('projects.public.regenerate');

    Route::get('projects/{project}/tasks/create', [TaskController::class, 'create'])
        ->name('projects.tasks.create');
    Route::post('projects/{project}/tasks', [TaskController::class, 'store'])
        ->name('projects.tasks.store');
    Route::post('projects/{project}/tasks/massal', [BulkActionController::class, 'tasks'])->name('projects.tasks.bulk');
    Route::post('projects/{project}/tasks/urutan', [TaskController::class, 'reorder'])->name('projects.tasks.reorder');
    Route::get('tasks/{task}/edit', [TaskController::class, 'edit'])->name('tasks.edit');
    Route::put('tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
    Route::patch('tasks/{task}/status', [TaskController::class, 'updateStatus'])->name('tasks.status');
    Route::delete('tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');

    Route::post('projects/{project}/milestones', [MilestoneController::class, 'store'])
        ->name('projects.milestones.store');
    Route::put('milestones/{milestone}', [MilestoneController::class, 'update'])
        ->name('milestones.update');
    Route::post('milestones/{milestone}/setujui', [MilestoneController::class, 'approve'])
        ->name('milestones.approve');
    Route::patch('milestones/{milestone}/toggle', [MilestoneController::class, 'toggle'])
        ->name('milestones.toggle');
    Route::delete('milestones/{milestone}', [MilestoneController::class, 'destroy'])
        ->name('milestones.destroy');

    Route::patch('revisions/{revision}', [RevisionController::class, 'update'])
        ->name('revisions.update');

    // Module — Arsip lintas proyek
    Route::get('arsip', [ArchiveController::class, 'index'])
        ->name('archive.index');
    Route::post('arsip', [ArchiveController::class, 'store'])
        ->name('archive.store');

    // Pengajuan biaya dan slip gaji milik sendiri
    Route::get('pengajuan-biaya', [ExpenseClaimController::class, 'index'])->name('claims.index');
    Route::post('pengajuan-biaya', [ExpenseClaimController::class, 'store'])->middleware('throttle:20,1')->name('claims.store');
    Route::delete('pengajuan-biaya/{claim}', [ExpenseClaimController::class, 'destroy'])->name('claims.destroy');
    Route::get('pengajuan-biaya/{claim}/bukti', [ExpenseClaimController::class, 'proof'])->name('claims.proof');
    Route::get('slip-gaji/{item}', PayslipController::class)->name('payslips.show');

    // Module — Keuangan (finance team only)
    Route::middleware(['can:view-finance', GenerateRecurringBills::class])
        ->prefix('keuangan')
        ->name('finance.')
        ->group(function () {
            Route::get('/', FinanceDashboardController::class)->name('index');

            Route::get('transaksi/export', [FinanceTransactionController::class, 'export'])
                ->name('transactions.export');
            Route::get('transaksi', [FinanceTransactionController::class, 'index'])
                ->name('transactions.index');
            Route::get('transaksi/create', [FinanceTransactionController::class, 'create'])
                ->name('transactions.create');
            Route::get('transaksi/{entry}/edit', [FinanceTransactionController::class, 'edit'])
                ->name('transactions.edit');

            Route::get('transaksi/{entry}/bukti', [FinanceTransactionController::class, 'proof'])
                ->name('transactions.proof');

            Route::get('transaksi/{entry}/kwitansi', [FinanceTransactionController::class, 'receipt'])
                ->name('transactions.receipt');

            Route::get('rekening', [FinanceAccountController::class, 'index'])
                ->name('accounts.index');
            Route::get('tagihan', [InvoiceController::class, 'index'])
                ->name('invoices.index');
            Route::get('tagihan/{invoice}/cetak', [InvoiceController::class, 'print'])
                ->name('invoices.print');

            Route::get('proyek', [FinanceProjectController::class, 'index'])
                ->name('projects');
            Route::get('cadangan', [FinanceReserveController::class, 'index'])
                ->name('reserves.index');
            Route::get('kategori', [FinanceCategoryController::class, 'index'])
                ->name('categories.index');

            Route::middleware('can:manage-finance')->group(function () {
                Route::post('transaksi', [FinanceTransactionController::class, 'store'])
                    ->name('transactions.store');
                Route::put('transaksi/{entry}', [FinanceTransactionController::class, 'update'])
                    ->name('transactions.update');
                Route::delete('transaksi/{entry}', [FinanceTransactionController::class, 'destroy'])
                    ->name('transactions.destroy');

                Route::post('rekening', [FinanceAccountController::class, 'store'])->name('accounts.store');
                Route::post('rekening/pasangkan', [FinanceAccountController::class, 'assign'])->name('accounts.assign');
                Route::post('rekening/pindah-dana', [FinanceAccountController::class, 'storeTransfer'])->name('transfers.store');
                Route::delete('rekening/pindah-dana/{transfer}', [FinanceAccountController::class, 'destroyTransfer'])->name('transfers.destroy');
                Route::put('rekening/{account}', [FinanceAccountController::class, 'update'])->name('accounts.update');
                Route::delete('rekening/{account}', [FinanceAccountController::class, 'destroy'])->name('accounts.destroy');

                Route::resource('tagihan', InvoiceController::class)
                    ->parameters(['tagihan' => 'invoice'])
                    ->names('invoices')
                    ->except('index');
                Route::post('tagihan/{invoice}/kirim', [InvoiceController::class, 'send'])->name('invoices.send');
                Route::post('tagihan/{invoice}/batal', [InvoiceController::class, 'cancel'])->name('invoices.cancel');
                Route::post('tagihan/{invoice}/bayar', [InvoiceController::class, 'pay'])->name('invoices.pay');

                Route::get('biaya-rutin', [RecurringExpenseController::class, 'index'])->name('recurring.index');
                Route::post('biaya-rutin', [RecurringExpenseController::class, 'store'])->name('recurring.store');
                Route::put('biaya-rutin/{expense}', [RecurringExpenseController::class, 'update'])->name('recurring.update');
                Route::delete('biaya-rutin/{expense}', [RecurringExpenseController::class, 'destroy'])->name('recurring.destroy');

                Route::resource('tagihan-vendor', BillController::class)
                    ->parameters(['tagihan-vendor' => 'bill'])
                    ->names('bills');
                Route::post('tagihan-vendor/{bill}/bayar', [BillController::class, 'pay'])->name('bills.pay');

                Route::get('pengajuan', [ClaimApprovalController::class, 'index'])->name('claims.index');
                Route::patch('pengajuan/{claim}', [ClaimApprovalController::class, 'decide'])->name('claims.decide');
                Route::post('pengajuan/{claim}/bayar', [ClaimApprovalController::class, 'pay'])->name('claims.pay');

                Route::get('penggajian', [PayrollController::class, 'index'])->name('payroll.index');
                Route::post('penggajian', [PayrollController::class, 'store'])->name('payroll.store');
                Route::put('penggajian/gaji-tetap', [PayrollController::class, 'updateSalaries'])->name('payroll.salaries');
                Route::get('penggajian/{run}', [PayrollController::class, 'show'])->name('payroll.show');
                Route::put('penggajian/{run}', [PayrollController::class, 'update'])->name('payroll.update');
                Route::delete('penggajian/{run}', [PayrollController::class, 'destroy'])->name('payroll.destroy');
                Route::post('penggajian/{run}/bayar', [PayrollController::class, 'pay'])->name('payroll.pay');
                Route::post('penggajian/{run}/batalkan', [PayrollController::class, 'reopen'])->middleware('can:reopen-payroll')->name('payroll.reopen');
                Route::delete('penggajian/{run}/anggota/{item}', [PayrollController::class, 'destroyItem'])->name('payroll.items.destroy');

                Route::get('laporan', [ReportController::class, 'profitLoss'])->name('reports.profit-loss');
                Route::get('laporan/arus-kas', [ReportController::class, 'cashFlow'])->name('reports.cash-flow');
                Route::get('anggaran', [ReportController::class, 'budget'])->name('budget');
                Route::put('anggaran', [ReportController::class, 'updateBudget'])->name('budget.update');
                Route::post('anggaran/salin', [ReportController::class, 'copyBudget'])->name('budget.copy');

                Route::post('cadangan', [FinanceReserveController::class, 'store'])
                    ->name('reserves.store');
                Route::delete('cadangan/{entry}', [FinanceReserveController::class, 'destroy'])
                    ->name('reserves.destroy');

                Route::post('kategori', [FinanceCategoryController::class, 'store'])
                    ->name('categories.store');
                Route::match(['put', 'patch'], 'kategori/{category}', [FinanceCategoryController::class, 'update'])
                    ->name('categories.update');
                Route::delete('kategori/{category}', [FinanceCategoryController::class, 'destroy'])
                    ->name('categories.destroy');
            });
        });

    // Module — Perusahaan
    Route::prefix('perusahaan')->group(function () {
        Route::get('absensi', [AttendanceController::class, 'index'])->name('attendances.index');
        Route::post('absensi', [AttendanceController::class, 'store'])->name('attendances.store');
        Route::patch('absensi/pulang', [AttendanceController::class, 'checkout'])->name('attendances.checkout');
        Route::patch('absensi/lanjut', [AttendanceController::class, 'reopen'])->name('attendances.reopen');

        Route::get('cuti', [LeaveController::class, 'index'])->name('leaves.index');
        Route::post('cuti', [LeaveController::class, 'store'])->name('leaves.store');
        Route::delete('cuti/{leave}', [LeaveController::class, 'destroy'])->name('leaves.destroy');
        Route::patch('cuti/{leave}', [LeaveController::class, 'decide'])->middleware('can:manage-company')->name('leaves.decide');

        Route::middleware('can:manage-assets')->group(function () {
            Route::resource('inventaris', AssetController::class)
                ->parameters(['inventaris' => 'asset'])->names('assets')->except(['index', 'show']);
            Route::post('inventaris/{asset}/serah-terima', [AssetController::class, 'transfer'])->name('assets.transfer');
        });
        Route::resource('inventaris', AssetController::class)
            ->parameters(['inventaris' => 'asset'])->names('assets')->only(['index', 'show']);

        Route::middleware('can:manage-contracts')->group(function () {
            Route::resource('kontrak', ContractController::class)->parameters(['kontrak' => 'contract'])->names('contracts');
            Route::get('kontrak/{contract}/cetak', [ContractController::class, 'print'])->name('contracts.print');
            Route::get('kontrak/{contract}/berkas', [ContractController::class, 'file'])->name('contracts.file');
            Route::post('kontrak/{contract}/berkas', [ContractController::class, 'sign'])->name('contracts.sign');
        });
    });

    // Pengaturan perusahaan (admin)
    Route::middleware('can:manage-company')->group(function () {
        Route::get('perusahaan/pengaturan', [CompanySettingController::class, 'edit'])->name('company.settings');
        Route::put('perusahaan/pengaturan', [CompanySettingController::class, 'update'])->name('company.settings.update');
    });

    Route::get('hak-akses', [AccessController::class, 'index'])->name('access.index');
    Route::patch('hak-akses/{user}', [AccessController::class, 'update'])->name('access.update');
    Route::delete('hak-akses/{user}', [AccessController::class, 'reset'])->name('access.reset');

    // Director-only user management (policy enforced)
    Route::resource('users', UserController::class)->only(['index', 'create', 'store', 'edit', 'update']);
    Route::post('users/{user}/reset-password', [UserController::class, 'resetPassword'])
        ->name('users.reset-password');
});
