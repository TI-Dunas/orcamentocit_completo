@extends('layouts.app')

@section('title', 'Usuários')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Usuários</h1>
        <a href="{{ route('users.create') }}" class="btn btn-success">+ Novo Usuário</a>
    </div>

    <div class="table-responsive bg-white rounded shadow-sm">
        <table class="table table-striped table-bordered mb-0 align-middle">
            <thead class="table-dark">
                <tr>
                    <th>Nome</th>
                    <th>E-mail</th>
                    <th>Papel</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($users as $user)
                    <tr>
                        <td>{{ $user->name }}</td>
                        <td>{{ $user->email }}</td>
                        <td>
                            @if ($user->is_admin)
                                <span class="badge bg-success">Administrador</span>
                            @elseif ($user->is_operator)
                                <span class="badge bg-warning text-dark">Operador</span>
                            @else
                                <span class="badge bg-secondary">Usuário</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
