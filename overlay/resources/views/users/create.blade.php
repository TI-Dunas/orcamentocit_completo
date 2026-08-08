@extends('layouts.app')

@section('title', 'Novo Usuário')

@section('content')
    <h1 class="h3 mb-4">Novo Usuário</h1>

    <div class="bg-white p-4 rounded shadow-sm" style="max-width: 480px;">
        <form action="{{ route('users.store') }}" method="POST">
            @csrf
            <div class="mb-3">
                <label for="name" class="form-label">Nome</label>
                <input type="text" name="name" id="name" class="form-control" value="{{ old('name') }}" required>
            </div>
            <div class="mb-3">
                <label for="email" class="form-label">E-mail</label>
                <input type="email" name="email" id="email" class="form-control" value="{{ old('email') }}" required>
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Senha</label>
                <input type="password" name="password" id="password" class="form-control" required minlength="6">
            </div>
            <div class="mb-3">
                <label for="role" class="form-label">Papel</label>
                <select name="role" id="role" class="form-select">
                    <option value="usuario">Usuário (apenas visualiza)</option>
                    <option value="operador">Operador (cadastra e edita, com aprovação)</option>
                    <option value="admin">Administrador (acesso total)</option>
                </select>
                <div class="form-text">
                    <strong>Operador</strong> pode importar orçamentos e propor edições de Nome/Serviço, mas
                    precisa de aprovação de um administrador para essas edições valerem, e não pode excluir registros.
                </div>
            </div>
            <button type="submit" class="btn btn-success">Criar Usuário</button>
        </form>
    </div>
@endsection
