<?php

use App\Http\Controllers\PrintJobController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Rotas aqui usam o grupo de middleware "api" (sem sessão, sem CSRF), o
| que é o que o script do servidor Windows precisa para enviar os dados
| de impressão via requisição HTTP simples. A autenticação é feita por um
| token compartilhado (veja PrintJobController::store()), não por login.
*/

Route::post('/impressoes', [PrintJobController::class, 'store']);
