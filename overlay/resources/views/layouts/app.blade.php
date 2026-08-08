<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>@yield('title', 'CIT - Orçamentos')</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f4f6f5; }
        .navbar-cit { background-color: #0d3b26; }
        .nav-link.active { font-weight: 600; border-bottom: 2px solid #7fc27d; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark navbar-cit mb-4">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('documents.index') }}">
                <img src="{{ asset('images/logo.jpg') }}" alt="Logo CIT" height="40" class="rounded">
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navMenu">
                <div class="navbar-nav me-auto">
                    <a class="nav-link {{ request()->routeIs('documents.index') ? 'active' : '' }}"
                       href="{{ route('documents.index') }}">Página Principal</a>
                    <a class="nav-link {{ request()->routeIs('upload.*') ? 'active' : '' }}"
                       href="{{ route('upload.create') }}">Upload</a>
                    <a class="nav-link {{ request()->routeIs('statistics.*') ? 'active' : '' }}"
                       href="{{ route('statistics.index') }}">Estatísticas</a>
                    <a class="nav-link {{ request()->routeIs('prints.*') ? 'active' : '' }}"
                       href="{{ route('prints.index') }}">Impressões</a>
                    <a class="nav-link {{ request()->routeIs('disposal.*') ? 'active' : '' }}"
                       href="{{ route('disposal.index') }}">Descarte</a>
                    @if (optional(auth()->user())->is_admin)
                        @php $pendingApprovalsCount = \App\Models\DocumentEditRequest::where('status', 'pending')->count(); @endphp
                        <a class="nav-link {{ request()->routeIs('edit-requests.*') ? 'active' : '' }}"
                           href="{{ route('edit-requests.index') }}">
                            Aprovações
                            @if ($pendingApprovalsCount > 0)
                                <span class="badge bg-warning text-dark">{{ $pendingApprovalsCount }}</span>
                            @endif
                        </a>
                        <a class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}"
                           href="{{ route('users.index') }}">Usuários</a>
                        <a class="nav-link {{ request()->routeIs('email-settings.*') ? 'active' : '' }}"
                           href="{{ route('email-settings.index') }}">Config. E-mail</a>
                        <a class="nav-link {{ request()->routeIs('ldap-settings.*') ? 'active' : '' }}"
                           href="{{ route('ldap-settings.index') }}">Config. LDAP/AD</a>
                        <a class="nav-link {{ request()->routeIs('glpi-settings.*') ? 'active' : '' }}"
                           href="{{ route('glpi-settings.index') }}">Config. GLPI</a>
                    @endif
                </div>
                <form action="{{ route('logout') }}" method="POST" class="d-flex align-items-center gap-2">
                    @csrf
                    <span class="navbar-text text-white-50 small">{{ optional(auth()->user())->name }}</span>
                    <button class="btn btn-outline-light btn-sm" type="submit">Sair</button>
                </form>
            </div>
        </div>
    </nav>

    <div class="container pb-5">
        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
