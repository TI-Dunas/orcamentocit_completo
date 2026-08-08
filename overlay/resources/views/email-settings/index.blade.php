@extends('layouts.app')

@section('title', 'Configurações de E-mail')

@section('content')
    <h1 class="h3 mb-4">Configurações de E-mail</h1>

    <div class="alert alert-info">
        O sistema verifica a caixa de e-mail configurada abaixo <strong>a cada 5 minutos</strong>,
        procurando mensagens não lidas vindas de remetentes autorizados <strong>e</strong> cujo
        assunto contenha alguma das Palavras-chave de Assunto cadastradas abaixo. PDFs anexados são
        importados automaticamente, usando o "Nome" cadastrado do remetente — a menos que uma das
        <strong>Chaves de Busca do Nome</strong> cadastradas seja encontrada no e-mail ou no PDF,
        caso em que o valor encontrado tem prioridade.
    </div>

    <div class="row">
        <div class="col-lg-6 mb-4">
            <div class="bg-white p-4 rounded shadow-sm h-100">
                <h2 class="h5 mb-3">Conta de E-mail (IMAP)</h2>

                <form action="{{ route('email-settings.update') }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label for="imap_host" class="form-label">Servidor IMAP</label>
                        <input type="text" name="imap_host" id="imap_host" class="form-control"
                               value="{{ old('imap_host', optional($settings)->imap_host ?? 'imap.gmail.com') }}" required>
                    </div>

                    <div class="mb-3">
                        <label for="imap_port" class="form-label">Porta</label>
                        <input type="number" name="imap_port" id="imap_port" class="form-control"
                               value="{{ old('imap_port', optional($settings)->imap_port ?? 993) }}" required>
                    </div>

                    <div class="mb-3">
                        <label for="imap_encryption" class="form-label">Criptografia</label>
                        <select name="imap_encryption" id="imap_encryption" class="form-select">
                            <option value="ssl" {{ optional($settings)->imap_encryption === 'ssl' ? 'selected' : '' }}>SSL</option>
                            <option value="tls" {{ optional($settings)->imap_encryption === 'tls' ? 'selected' : '' }}>TLS</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="username" class="form-label">E-mail (usuário)</label>
                        <input type="email" name="username" id="username" class="form-control"
                               value="{{ old('username', optional($settings)->username) }}"
                               placeholder="suaconta@gmail.com" required>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Senha de app do Gmail</label>
                        <input type="password" name="password" id="password" class="form-control"
                               placeholder="{{ $settings ? 'Deixe em branco para manter a atual' : '' }}">
                        <div class="form-text">
                            O Gmail exige uma <strong>senha de app</strong> (16 caracteres), não a senha normal
                            da conta. Veja como gerar no rodapé desta página.
                        </div>
                    </div>

                    <div class="mb-3 form-check">
                        <input type="checkbox" name="active" id="active" class="form-check-input" value="1"
                               {{ optional($settings)->active !== false ? 'checked' : '' }}>
                        <label for="active" class="form-check-label">Verificação ativa</label>
                    </div>

                    <button type="submit" class="btn btn-success">Salvar Configurações</button>
                </form>

                @if ($settings)
                    <form action="{{ route('email-settings.run-now') }}" method="POST" class="mt-3">
                        @csrf
                        <button type="submit" class="btn btn-outline-dark">🔄 Verificar agora</button>
                    </form>
                @endif
            </div>
        </div>

        <div class="col-lg-6 mb-4">
            <div class="bg-white p-4 rounded shadow-sm h-100">
                <h2 class="h5 mb-3">Remetentes Autorizados</h2>

                <form action="{{ route('email-settings.senders.store') }}" method="POST" class="row g-2 mb-4">
                    @csrf
                    <div class="col-12">
                        <input type="email" name="email" class="form-control" placeholder="E-mail do remetente" required>
                    </div>
                    <div class="col-12">
                        <input type="text" name="name" class="form-control" placeholder="Nome (opcional, usado como 'Nome' na importação)">
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-success">+ Adicionar Remetente</button>
                    </div>
                </form>

                @if ($senders->isEmpty())
                    <p class="text-muted">Nenhum remetente autorizado cadastrado ainda. Sem remetentes, nenhum e-mail será importado.</p>
                @else
                    <table class="table table-sm table-striped">
                        <thead>
                            <tr>
                                <th>E-mail</th>
                                <th>Nome</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($senders as $sender)
                                <tr>
                                    <td>{{ $sender->email }}</td>
                                    <td>{{ $sender->name ?? '-' }}</td>
                                    <td>
                                        <form action="{{ route('email-settings.senders.destroy', $sender) }}" method="POST"
                                              onsubmit="return confirm('Remover este remetente?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm">Remover</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>

    <div class="bg-white p-4 rounded shadow-sm mb-4">
        <h2 class="h5 mb-3">Palavras-chave de Assunto</h2>
        <p class="text-muted">
            Cadastre uma ou mais palavras que devem aparecer no <strong>assunto</strong> do e-mail
            para que ele seja considerado um e-mail de orçamento e tenha seus PDFs importados. Não
            diferencia maiúsculas/minúsculas nem acentos (<code>orçamento</code> também bate com
            <code>Orcamento</code>). Um e-mail é processado se o assunto contiver <strong>pelo
            menos uma</strong> das palavras-chave cadastradas. Pode cadastrar quantas precisar —
            por exemplo <code>orçamento</code>, <code>cotação</code>, <code>proposta</code>.
        </p>

        <form action="{{ route('email-settings.subject-keywords.store') }}" method="POST" class="row g-2 mb-4">
            @csrf
            <div class="col-sm-8">
                <input type="text" name="keyword" class="form-control" placeholder="Ex: orçamento" required>
            </div>
            <div class="col-sm-4">
                <button type="submit" class="btn btn-success w-100">+ Adicionar Palavra-chave</button>
            </div>
        </form>

        @if ($subjectKeywords->isEmpty())
            <p class="text-muted">
                Nenhuma palavra-chave cadastrada. Sem nenhuma, o sistema usa o padrão original e
                procura por "orçamento"/"orçamentos" no assunto.
            </p>
        @else
            <table class="table table-sm table-striped mb-0">
                <thead>
                    <tr>
                        <th>Palavra-chave</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($subjectKeywords as $subjectKeyword)
                        <tr>
                            <td>{{ $subjectKeyword->keyword }}</td>
                            <td>
                                <form action="{{ route('email-settings.subject-keywords.destroy', $subjectKeyword) }}" method="POST"
                                      onsubmit="return confirm('Remover esta palavra-chave de assunto?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Remover</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="bg-white p-4 rounded shadow-sm mb-4">
        <h2 class="h5 mb-3">Chaves de Busca do Nome</h2>
        <p class="text-muted">
            Cadastre uma ou mais palavras-chave que o sistema deve procurar no e-mail (assunto/corpo)
            ou no texto do PDF. Quando uma chave for encontrada, o valor logo em seguida a ela é
            usado como o <strong>Nome</strong> na tabela principal — em vez do nome do remetente
            cadastrado. Exemplo: cadastrando a chave <code>SELB</code>, um e-mail ou PDF contendo
            "equipamento de selb: 34ff" preenche o Nome automaticamente como <code>34ff</code>.
            Pode cadastrar quantas chaves precisar; todas são verificadas, na ordem em que foram
            cadastradas, e a primeira encontrada é usada.
        </p>

        <form action="{{ route('email-settings.keys.store') }}" method="POST" class="row g-2 mb-4">
            @csrf
            <div class="col-sm-8">
                <input type="text" name="keyword" class="form-control" placeholder="Ex: SELB" required>
            </div>
            <div class="col-sm-4">
                <button type="submit" class="btn btn-success w-100">+ Adicionar Chave</button>
            </div>
        </form>

        @if ($searchKeys->isEmpty())
            <p class="text-muted">
                Nenhuma chave cadastrada ainda. Sem chaves, o Nome continua vindo apenas do
                remetente autorizado (ou do campo preenchido no upload manual).
            </p>
        @else
            <table class="table table-sm table-striped mb-0">
                <thead>
                    <tr>
                        <th>Chave</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($searchKeys as $searchKey)
                        <tr>
                            <td>{{ $searchKey->keyword }}</td>
                            <td>
                                <form action="{{ route('email-settings.keys.destroy', $searchKey) }}" method="POST"
                                      onsubmit="return confirm('Remover esta chave de busca?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Remover</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="bg-white p-4 rounded shadow-sm">
        <h2 class="h6">Como gerar a senha de app do Gmail</h2>
        <ol class="mb-0">
            <li>Ative a verificação em duas etapas na conta Google (obrigatório para gerar senha de app)</li>
            <li>Acesse <code>myaccount.google.com/apppasswords</code></li>
            <li>Crie uma nova senha de app (ex: nome "CIT Orçamentos")</li>
            <li>Copie o código de 16 caracteres gerado e cole no campo "Senha de app" acima</li>
        </ol>
    </div>
@endsection
