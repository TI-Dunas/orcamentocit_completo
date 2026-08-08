<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DisposalController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DocumentEditRequestController;
use App\Http\Controllers\EmailSettingsController;
use App\Http\Controllers\GlpiSettingsController;
use App\Http\Controllers\LdapSettingsController;
use App\Http\Controllers\PrintJobController;
use App\Http\Controllers\StatisticsController;
use App\Http\Controllers\UploadController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/', [DocumentController::class, 'index'])->name('documents.index');
    Route::get('/documentos/relatorio', [DocumentController::class, 'report'])->name('documents.report');
    Route::delete('/documentos/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');
    Route::put('/documentos/{document}', [DocumentController::class, 'update'])->name('documents.update');

    Route::get('/aprovacoes', [DocumentEditRequestController::class, 'index'])->name('edit-requests.index');
    Route::post('/aprovacoes/{editRequest}/aprovar', [DocumentEditRequestController::class, 'approve'])->name('edit-requests.approve');
    Route::post('/aprovacoes/{editRequest}/rejeitar', [DocumentEditRequestController::class, 'reject'])->name('edit-requests.reject');

    Route::get('/upload', [UploadController::class, 'create'])->name('upload.create');
    Route::post('/upload', [UploadController::class, 'store'])->name('upload.store');

    Route::get('/estatisticas', [StatisticsController::class, 'index'])->name('statistics.index');
    Route::get('/estatisticas/relatorio', [StatisticsController::class, 'report'])->name('statistics.report');

    Route::get('/impressoes', [PrintJobController::class, 'index'])->name('prints.index');
    Route::get('/impressoes/relatorio', [PrintJobController::class, 'report'])->name('prints.report');
    Route::post('/impressoes/custos', [PrintJobController::class, 'updateCosts'])->name('prints.update-costs');

    Route::get('/descarte', [DisposalController::class, 'index'])->name('disposal.index');
    Route::get('/descarte/novo', [DisposalController::class, 'create'])->name('disposal.create');
    Route::post('/descarte', [DisposalController::class, 'store'])->name('disposal.store');
    Route::get('/descarte/relatorio', [DisposalController::class, 'report'])->name('disposal.report');
    Route::get('/descarte/{orderNumber}/relatorio', [DisposalController::class, 'reportByOrder'])->name('disposal.report.order');

    Route::get('/usuarios', [UserController::class, 'index'])->name('users.index');
    Route::get('/usuarios/novo', [UserController::class, 'create'])->name('users.create');
    Route::post('/usuarios', [UserController::class, 'store'])->name('users.store');

    Route::get('/config-email', [EmailSettingsController::class, 'index'])->name('email-settings.index');
    Route::post('/config-email', [EmailSettingsController::class, 'update'])->name('email-settings.update');
    Route::post('/config-email/remetentes', [EmailSettingsController::class, 'storeSender'])->name('email-settings.senders.store');
    Route::delete('/config-email/remetentes/{sender}', [EmailSettingsController::class, 'destroySender'])->name('email-settings.senders.destroy');
    Route::post('/config-email/chaves', [EmailSettingsController::class, 'storeSearchKey'])->name('email-settings.keys.store');
    Route::delete('/config-email/chaves/{searchKey}', [EmailSettingsController::class, 'destroySearchKey'])->name('email-settings.keys.destroy');
    Route::post('/config-email/palavras-assunto', [EmailSettingsController::class, 'storeSubjectKeyword'])->name('email-settings.subject-keywords.store');
    Route::delete('/config-email/palavras-assunto/{subjectKeyword}', [EmailSettingsController::class, 'destroySubjectKeyword'])->name('email-settings.subject-keywords.destroy');
    Route::post('/config-email/verificar-agora', [EmailSettingsController::class, 'runNow'])->name('email-settings.run-now');

    Route::get('/config-ldap', [LdapSettingsController::class, 'index'])->name('ldap-settings.index');
    Route::post('/config-ldap', [LdapSettingsController::class, 'update'])->name('ldap-settings.update');
    Route::post('/config-ldap/testar', [LdapSettingsController::class, 'testConnection'])->name('ldap-settings.test');
    Route::post('/config-ldap/buscar-usuario', [LdapSettingsController::class, 'searchUser'])->name('ldap-settings.search-user');
    Route::post('/config-ldap/redefinir-senha', [LdapSettingsController::class, 'resetPassword'])->name('ldap-settings.reset-password');
    Route::post('/config-ldap/mover-ou', [LdapSettingsController::class, 'moveUser'])->name('ldap-settings.move-user');

    Route::get('/config-glpi', [GlpiSettingsController::class, 'index'])->name('glpi-settings.index');
    Route::post('/config-glpi', [GlpiSettingsController::class, 'update'])->name('glpi-settings.update');
    Route::post('/config-glpi/testar', [GlpiSettingsController::class, 'testConnection'])->name('glpi-settings.test');
    Route::post('/config-glpi/buscar', [GlpiSettingsController::class, 'searchAssets'])->name('glpi-settings.search');
    Route::get('/config-glpi/ativo/{itemtype}/{id}', [GlpiSettingsController::class, 'showAsset'])->name('glpi-settings.asset');
});
