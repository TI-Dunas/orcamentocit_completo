@extends('layouts.app')

@section('title', 'Configurações do GLPI')

@section('content')
    <h1 class="h3 mb-4">Sincronização com o GLPI</h1>

    <div class="alert alert-info">
        Cadastre aqui os dados de acesso à <strong>API REST do GLPI</strong> para buscar informações
        de ativos (computadores, por nome ou número de série) diretamente do seu GLPI, sem precisar
        abrir o sistema dele.
    </div>

    @if (session('glpi_error'))
        <div class="alert alert-danger">{{ session('glpi_error') }}</div>
    @endif

    <div class="row">
        <div class="col-lg-6 mb-4">
            <div class="bg-white p-4 rounded shadow-sm h-100">
                <h2 class="h5 mb-3">Conexão com a API do GLPI</h2>

                <form action="{{ route('glpi-settings.update') }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label for="api_url" class="form-label">URL da API</label>
                        <input type="text" name="api_url" id="api_url" class="form-control"
                               value="{{ old('api_url', optional($settings)->api_url) }}"
                               placeholder="https://glpi.empresa.local/apirest.php" required>
                    </div>

                    <div class="mb-3">
                        <label for="app_token" class="form-label">App-Token</label>
                        <input type="text" name="app_token" id="app_token" class="form-control"
                               value="{{ old('app_token', optional($settings)->app_token) }}" required>
                        <div class="form-text">
                            Gerado em <code>Configurar → Geral → API</code>, no GLPI (é preciso que o
                            cliente da API REST esteja ativado).
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="user_token" class="form-label">User-Token</label>
                        <input type="password" name="user_token" id="user_token" class="form-control"
                               placeholder="{{ $settings ? 'Deixe em branco para manter o atual' : '' }}">
                        <div class="form-text">
                            Gerado pelo próprio usuário em <code>Preferências → Chave de acesso remoto da API</code>,
                            no GLPI.
                        </div>
                    </div>

                    <div class="mb-3 form-check">
                        <input type="checkbox" name="verify_ssl" id="verify_ssl" class="form-check-input" value="1"
                               {{ optional($settings)->verify_ssl !== false ? 'checked' : '' }}>
                        <label for="verify_ssl" class="form-check-label">
                            Verificar certificado SSL do GLPI (desmarque se ele usar certificado autoassinado)
                        </label>
                    </div>

                    <div class="mb-3 form-check">
                        <input type="checkbox" name="active" id="active" class="form-check-input" value="1"
                               {{ optional($settings)->active !== false ? 'checked' : '' }}>
                        <label for="active" class="form-check-label">Integração ativa</label>
                    </div>

                    <button type="submit" class="btn btn-success">Salvar Configurações</button>
                </form>

                @if ($settings)
                    <form action="{{ route('glpi-settings.test') }}" method="POST" class="mt-3">
                        @csrf
                        <button type="submit" class="btn btn-outline-dark">🔌 Testar Conexão</button>
                    </form>
                @endif
            </div>
        </div>

        <div class="col-lg-6 mb-4">
            <div class="bg-white p-4 rounded shadow-sm h-100">
                <h2 class="h5 mb-3">Buscar Ativo</h2>

                <form action="{{ route('glpi-settings.search') }}" method="POST" class="row g-2 mb-4">
                    @csrf
                    <div class="col-12">
                        <input type="text" name="query" class="form-control"
                               value="{{ old('query') }}"
                               placeholder="Nome ou número de série do equipamento" required>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-outline-success w-100">🔍 Buscar no GLPI</button>
                    </div>
                </form>

                @if (session('glpi_results') !== null)
                    @php $glpiResults = session('glpi_results'); @endphp

                    @if (empty($glpiResults))
                        <p class="text-muted">Nenhum ativo encontrado com esse nome/número de série.</p>
                    @else
                        <table class="table table-sm table-striped">
                            <thead>
                                <tr>
                                    <th>Nome</th>
                                    <th>N/S</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($glpiResults as $asset)
                                    <tr>
                                        <td>{{ $asset['name'] ?? '-' }}</td>
                                        <td>{{ $asset['serial'] ?? '-' }}</td>
                                        <td>
                                            @if ($asset['id'])
                                                <form action="{{ route('glpi-settings.asset', ['itemtype' => 'Computer', 'id' => $asset['id']]) }}"
                                                      method="GET">
                                                    <button type="submit" class="btn btn-outline-primary btn-sm">Ver detalhes</button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                @endif
            </div>
        </div>
    </div>

    @if (session('glpi_asset_detail'))
        @php $assetDetail = session('glpi_asset_detail'); @endphp
        <div class="bg-white p-4 rounded shadow-sm mb-4">
            <h2 class="h5 mb-3">Detalhes do Ativo</h2>
            <table class="table table-sm">
                <tbody>
                    <tr><th style="width: 220px;">Nome</th><td>{{ $assetDetail['name'] ?? '-' }}</td></tr>
                    <tr><th>Número de Série</th><td>{{ $assetDetail['serial'] ?? '-' }}</td></tr>
                    <tr><th>Nº de Inventário</th><td>{{ $assetDetail['otherserial'] ?? '-' }}</td></tr>
                    <tr><th>Local</th><td>{{ $assetDetail['locations_id'] ?? '-' }}</td></tr>
                    <tr><th>Fabricante</th><td>{{ $assetDetail['manufacturers_id'] ?? '-' }}</td></tr>
                    <tr><th>Modelo</th><td>{{ $assetDetail['computermodels_id'] ?? '-' }}</td></tr>
                    <tr><th>Status</th><td>{{ $assetDetail['states_id'] ?? '-' }}</td></tr>
                    <tr><th>Usuário responsável</th><td>{{ $assetDetail['users_id'] ?? '-' }}</td></tr>
                    <tr><th>Última atualização</th><td>{{ $assetDetail['date_mod'] ?? '-' }}</td></tr>
                </tbody>
            </table>

            <h3 class="h6 mt-4">Histórico de Alterações (inclui trocas de usuário)</h3>
            <p class="text-muted small">
                O GLPI registra aqui todas as mudanças feitas no ativo. As trocas de
                "Usuário" mostram quem já utilizou esta máquina anteriormente.
            </p>

            @if (empty(session('glpi_asset_log')))
                <p class="text-muted">Nenhum histórico disponível para este ativo.</p>
            @else
                <table class="table table-sm table-striped">
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Alterado por</th>
                            <th>Campo</th>
                            <th>De</th>
                            <th>Para</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach (session('glpi_asset_log') as $entry)
                            <tr>
                                <td>{{ $entry['date'] ?? '-' }}</td>
                                <td>{{ $entry['user'] ?? '-' }}</td>
                                <td>{{ $entry['field'] ?? '-' }}</td>
                                <td>{{ $entry['old_value'] ?? '-' }}</td>
                                <td>{{ $entry['new_value'] ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    @endif

    <div class="bg-white p-4 rounded shadow-sm">
        <h2 class="h6">Como habilitar a API do GLPI</h2>
        <ol class="mb-0">
            <li>No GLPI, vá em <code>Configurar → Geral → API</code> e ative "API REST habilitada".</li>
            <li>Copie o <strong>App-Token</strong> gerado (ou crie um cliente de API dedicado).</li>
            <li>No seu usuário, vá em <code>Preferências → aba API</code> e gere a "Chave de acesso remoto" (User-Token).</li>
            <li>Preencha os dados acima e clique em "Testar Conexão".</li>
        </ol>
    </div>
@endsection
