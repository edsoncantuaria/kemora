<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\CnpjController;
use App\Http\Controllers\CompetencyController;
use App\Http\Controllers\ContractController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\PropertyController;
use App\Http\Controllers\QuickSearchController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ServiceContractController;
use App\Http\Controllers\TenantConfirmationController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/idioma/{locale}', LanguageController::class)->name('locale.switch');

// Links de cliente: assinados, com prazo e confirmação de identidade antes dos dados.
foreach ([
    'receipts.public' => ['/recibo/{receipt}', [ReceiptController::class, 'publicShow'], 'receipt'],
    'receipts.public-pdf' => ['/recibo/{receipt}/pdf', [ReceiptController::class, 'publicPdf'], 'receipt'],
    'portal.public' => ['/inquilino/{contract}', [PortalController::class, 'publicShow'], 'contract'],
] as $name => [$uri, $action, $subject]) {
    Route::get($uri, $action)->middleware(['signed', 'tenant.identity'])->name($name);
    Route::post($uri, [TenantConfirmationController::class, $subject])
        ->middleware(['signed', 'throttle:tenant-confirm'])
        ->name($name.'.confirm');
}

Route::middleware('guest')->group(function (): void {
    Route::get('/registro', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/registro', [RegisteredUserController::class, 'store'])->middleware('throttle:register');

    Route::get('/entrar', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/entrar', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:login');

    Route::get('/esqueci-senha', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/esqueci-senha', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:password-reset')
        ->name('password.email');

    Route::get('/redefinir-senha/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/redefinir-senha', [NewPasswordController::class, 'store'])
        ->middleware('throttle:password-reset')
        ->name('password.update');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/sair', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/primeiros-passos', [OnboardingController::class, 'create'])->name('onboarding');
    Route::post('/primeiros-passos', [OnboardingController::class, 'store'])->name('onboarding.store');

    Route::get('/consulta/cnpj/{cnpj}', [CnpjController::class, 'show'])->middleware('throttle:cnpj')->name('cnpj.show');

    Route::get('/painel', DashboardController::class)->name('dashboard');
    Route::get('/busca-rapida', QuickSearchController::class)->name('quick-search');
    Route::get('/relatorios', ReportController::class)->name('reports.index');
    Route::get('/portal/{contract}', [PortalController::class, 'show'])->name('portal.show');

    Route::get('/imoveis', [PropertyController::class, 'index'])->name('properties.index');
    Route::get('/imoveis/novo', [PropertyController::class, 'create'])->name('properties.create');
    Route::post('/imoveis', [PropertyController::class, 'store'])->name('properties.store');
    Route::get('/imoveis/{property}/foto', [PropertyController::class, 'photo'])->name('properties.photo');
    Route::get('/imoveis/{property}/editar', [PropertyController::class, 'edit'])->name('properties.edit');
    Route::put('/imoveis/{property}', [PropertyController::class, 'update'])->name('properties.update');
    Route::post('/imoveis/{property}/despesas', [ExpenseController::class, 'store'])->name('expenses.store');
    Route::delete('/despesas/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');
    Route::post('/despesas/{expense}/restaurar', [ExpenseController::class, 'restore'])->withTrashed()->name('expenses.restore');

    Route::get('/imoveis/{property}/contratos/novo', [ContractController::class, 'create'])->name('contracts.create');
    Route::post('/imoveis/{property}/contratos', [ContractController::class, 'store'])->name('contracts.store');
    Route::get('/contratos/{contract}', [ContractController::class, 'show'])->name('contracts.show');
    Route::get('/contratos/{contract}/editar', [ContractController::class, 'edit'])->name('contracts.edit');
    Route::put('/contratos/{contract}', [ContractController::class, 'update'])->name('contracts.update');
    Route::post('/contratos/{contract}/reajuste', [ContractController::class, 'scheduleAdjustment'])->name('contracts.schedule-adjustment');
    Route::post('/contratos/{contract}/checklist', [ContractController::class, 'updateChecklist'])->name('contracts.checklist');
    Route::post('/contratos/{contract}/encerrar', [ContractController::class, 'end'])->name('contracts.end');
    Route::post('/contratos/{contract}/lembrete', [ContractController::class, 'sendReminder'])->name('contracts.reminder');

    Route::post('/competencias/{competency}/receber', [CompetencyController::class, 'receive'])->name('competencies.receive');
    Route::post('/competencias/{competency}/desfazer-recebimento', [CompetencyController::class, 'undoReceive'])->name('competencies.undo-receive');
    Route::post('/competencias/{competency}/ajustar-valor', [CompetencyController::class, 'updateAmount'])->name('competencies.update-amount');
    Route::post('/competencias/{competency}/parcelar', [CompetencyController::class, 'createInstallments'])->name('competencies.installments.store');
    Route::post('/competencias/{competency}/parcelas/{payment}/baixar', [CompetencyController::class, 'payInstallment'])->name('competencies.installments.pay');
    Route::post('/competencias/{competency}/parcelar/cancelar', [CompetencyController::class, 'cancelInstallments'])->name('competencies.installments.cancel');
    Route::post('/competencias/{competency}/pagamentos/{payment}/estornar', [CompetencyController::class, 'refundPayment'])->name('competencies.payments.refund');

    Route::post('/competencias/{competency}/recibo', [ReceiptController::class, 'store'])->name('receipts.store');
    Route::get('/recibos', [ReceiptController::class, 'index'])->name('receipts.index');
    Route::get('/recibos/{receipt}', [ReceiptController::class, 'show'])->name('receipts.show');
    Route::get('/recibos/{receipt}/pdf', [ReceiptController::class, 'pdf'])->name('receipts.pdf');
    Route::post('/recibos/{receipt}/cancelar', [ReceiptController::class, 'cancel'])->name('receipts.cancel');
    Route::post('/recibos/{receipt}/enviar', [ReceiptController::class, 'sendEmail'])->name('receipts.email');

    Route::get('/servicos/contratos', [ServiceContractController::class, 'index'])->name('service-contracts.index');
    Route::get('/servicos/contratos/novo', [ServiceContractController::class, 'create'])->name('service-contracts.create');
    Route::post('/servicos/contratos', [ServiceContractController::class, 'store'])->name('service-contracts.store');
    Route::get('/servicos/contratos/{contract}', [ServiceContractController::class, 'show'])->name('service-contracts.show');
    Route::get('/servicos/contratos/{contract}/editar', [ServiceContractController::class, 'edit'])->name('service-contracts.edit');
    Route::put('/servicos/contratos/{contract}', [ServiceContractController::class, 'update'])->name('service-contracts.update');
    Route::delete('/servicos/contratos/{contract}', [ServiceContractController::class, 'destroy'])->name('service-contracts.destroy');
    Route::post('/servicos/contratos/{contract}/restaurar', [ServiceContractController::class, 'restore'])->withTrashed()->name('service-contracts.restore');
    Route::get('/servicos/contratos/{contract}/pdf', [ServiceContractController::class, 'pdf'])->name('service-contracts.pdf');

    Route::get('/exportar/competencias.csv', [ExportController::class, 'csv'])->name('export.csv');
    Route::get('/exportar/backup.json', [ExportController::class, 'backup'])->name('export.backup');

    Route::get('/conta', [AccountController::class, 'show'])->name('account.show');
    Route::put('/conta/perfil', [AccountController::class, 'updateProfile'])->name('account.profile');
    Route::put('/conta/senha', [AccountController::class, 'updatePassword'])->name('account.password');
    Route::delete('/conta', [AccountController::class, 'destroy'])->name('account.destroy');
    Route::post('/conta/api-token', [AccountController::class, 'regenerateApiToken'])->name('account.api-token');
});
