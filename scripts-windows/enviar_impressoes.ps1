<#
.SYNOPSIS
    Le o Log de Eventos do Windows (Microsoft-Windows-PrintService/Operational)
    e envia os trabalhos de impressao novos para o sistema CIT.

.DESCRIPTION
    Este script deve ser agendado no Agendador de Tarefas do Windows (Task
    Scheduler) para rodar periodicamente (ex: a cada 15 minutos) no servidor
    de impressao. A cada execucao, ele:

    1. Le os eventos de impressao concluida (Event ID 307) do log do Windows.
    2. Envia apenas os eventos NOVOS desde a ultima execucao (controla isso
       num arquivo local de "estado").
    3. Envia os dados via HTTP (POST) para o sistema CIT, autenticando com
       um token compartilhado.

.NOTES
    Antes de usar, veja as instrucoes de implantacao completas (arquivo
    "IMPLANTACAO_IMPRESSOES.md" que acompanha este script).
#>

# =====================================================================
# CONFIGURACAO - ajuste estas 3 linhas para o seu ambiente
# =====================================================================

# Endereco do seu sistema CIT (o mesmo que voce acessa pelo navegador),
# terminando em /api/impressoes
$ApiUrl = "http://SEU-SERVIDOR-CIT:8000/api/impressoes"

# Token de autenticacao. Para pegar o valor certo, rode no servidor onde o
# CIT esta rodando (Docker):
#     docker compose exec app cat storage/app/print_ingest_token.txt
$Token = "COLE_AQUI_O_TOKEN"

# Onde este script guarda "ate onde ja enviou" - nao precisa mexer nisso,
# so garanta que a pasta exista e o script tenha permissao de escrita nela.
$StateFilePath = "C:\Scripts\CIT-Impressoes\ultimo_evento_enviado.txt"

# =====================================================================
# Nao e necessario alterar nada abaixo desta linha
# =====================================================================

$LogName = "Microsoft-Windows-PrintService/Operational"
$EventoImpressaoConcluida = 307
$TamanhoDoLote = 200  # quantos eventos enviar por requisicao HTTP

function Escrever-Log {
    param([string]$Mensagem)
    $timestamp = Get-Date -Format "yyyy-MM-dd HH:mm:ss"
    Write-Output "[$timestamp] $Mensagem"
}

# ---------------------------------------------------------------------
# 1. Verifica se o log de impressao esta habilitado
# ---------------------------------------------------------------------
try {
    $logInfo = Get-WinEvent -ListLog $LogName -ErrorAction Stop
} catch {
    Escrever-Log "ERRO: nao foi possivel acessar o log '$LogName'. Ele existe no Windows, mas roda DESABILITADO por padrao."
    Escrever-Log "Para habilitar, rode como Administrador (uma unica vez):"
    Escrever-Log "    wevtutil sl `"$LogName`" /e:true"
    exit 1
}

if (-not $logInfo.IsEnabled) {
    Escrever-Log "ERRO: o log '$LogName' existe mas esta DESABILITADO."
    Escrever-Log "Para habilitar, rode como Administrador (uma unica vez):"
    Escrever-Log "    wevtutil sl `"$LogName`" /e:true"
    exit 1
}

# ---------------------------------------------------------------------
# 2. Descobre a partir de qual evento continuar (ultimo RecordId enviado)
# ---------------------------------------------------------------------
$pastaState = Split-Path -Path $StateFilePath -Parent
if (-not (Test-Path $pastaState)) {
    New-Item -ItemType Directory -Path $pastaState -Force | Out-Null
}

$ultimoRecordId = 0
if (Test-Path $StateFilePath) {
    $conteudo = Get-Content -Path $StateFilePath -Raw
    if ($conteudo -match '^\d+$') {
        $ultimoRecordId = [int64]$conteudo.Trim()
    }
}

if ($ultimoRecordId -eq 0) {
    # Primeira execucao: nao manda o historico inteiro de uma vez (poderia
    # ser muita coisa). Em vez disso, comeca a partir de agora e so envia
    # o que for impresso dai para frente.
    Escrever-Log "Primeira execucao detectada - nao ha registro de onde parar. Vou comecar a contar a partir de agora."
    try {
        $ultimoEvento = Get-WinEvent -LogName $LogName -MaxEvents 1 -ErrorAction Stop
        $ultimoRecordId = $ultimoEvento.RecordId
    } catch {
        $ultimoRecordId = 0  # log vazio, sem eventos ainda
    }
    Set-Content -Path $StateFilePath -Value $ultimoRecordId
    Escrever-Log "Marcador inicial salvo (RecordId $ultimoRecordId). Na proxima execucao, os eventos novos serao enviados."
    exit 0
}

# ---------------------------------------------------------------------
# 3. Busca os eventos de impressao concluida mais recentes que o ultimo enviado
# ---------------------------------------------------------------------
Escrever-Log "Buscando eventos de impressao apos o RecordId $ultimoRecordId..."

try {
    $eventos = @(Get-WinEvent -FilterHashtable @{ LogName = $LogName; Id = $EventoImpressaoConcluida } -ErrorAction Stop |
        Where-Object { $_.RecordId -gt $ultimoRecordId } |
        Sort-Object RecordId)
} catch [System.Exception] {
    if ($_.Exception.Message -like "*No events were found*") {
        Escrever-Log "Nenhum evento de impressao encontrado no log ainda."
        exit 0
    }
    Escrever-Log "ERRO ao ler o log de eventos: $($_.Exception.Message)"
    exit 1
}

if (-not $eventos -or $eventos.Count -eq 0) {
    Escrever-Log "Nenhum trabalho de impressao novo desde a ultima execucao."
    exit 0
}

Escrever-Log "Encontrados $($eventos.Count) trabalho(s) de impressao novo(s)."

# ---------------------------------------------------------------------
# 4. Converte cada evento nos campos que o CIT espera
# ---------------------------------------------------------------------
# A mensagem do evento 307 segue o padrao:
#   "Document N, NOME_DOCUMENTO owned by USUARIO on COMPUTADOR was printed
#    on IMPRESSORA through port PORTA. Size in bytes: TAMANHO. Pages
#    printed: PAGINAS. No user action is required."
# As mesmas informacoes tambem vem, na ordem, em $_.Properties - usamos
# Properties por ser mais confiavel que interpretar o texto da mensagem
# (que pode mudar de idioma dependendo do Windows).

$trabalhos = foreach ($evento in $eventos) {
    try {
        $propriedades = $evento.Properties

        [PSCustomObject]@{
            printer_name     = [string]$propriedades[4].Value
            user_name        = [string]$propriedades[2].Value
            document_name    = [string]$propriedades[1].Value
            pages            = [int]$propriedades[7].Value
            copies           = 1
            printed_at       = $evento.TimeCreated.ToString("yyyy-MM-dd HH:mm:ss")
            event_record_id  = [string]$evento.RecordId
        }
    } catch {
        Escrever-Log "  -> Aviso: nao foi possivel interpretar o evento RecordId $($evento.RecordId), pulando. Detalhe: $($_.Exception.Message)"
        $null
    }
}

$trabalhos = @($trabalhos | Where-Object { $_ -ne $null })

if ($trabalhos.Count -eq 0) {
    Escrever-Log "Nenhum trabalho pode ser interpretado corretamente. Nada foi enviado."
    exit 1
}

# ---------------------------------------------------------------------
# 5. Envia em lotes para o sistema CIT
# ---------------------------------------------------------------------
$nomeComputador = $env:COMPUTERNAME
$maiorRecordIdEnviado = $ultimoRecordId
$totalEnviado = 0
$falhou = $false

for ($i = 0; $i -lt $trabalhos.Count; $i += $TamanhoDoLote) {
    $lote = @($trabalhos[$i..([Math]::Min($i + $TamanhoDoLote - 1, $trabalhos.Count - 1))])

    $corpo = @{
        source_computer = $nomeComputador
        jobs            = $lote
    } | ConvertTo-Json -Depth 5

    try {
        $resposta = Invoke-RestMethod -Uri $ApiUrl -Method Post -Body $corpo `
            -ContentType "application/json; charset=utf-8" `
            -Headers @{ "X-Print-Ingest-Token" = $Token } `
            -ErrorAction Stop

        Escrever-Log "  -> Lote enviado: $($resposta.criados) criado(s), $($resposta.ignorados_duplicados) ja existia(m)."
        $totalEnviado += $lote.Count
        $ultimoJobDoLote = $lote | Select-Object -Last 1
        $maiorRecordIdEnviado = [int64]$ultimoJobDoLote.event_record_id
    } catch {
        Escrever-Log "ERRO ao enviar lote para o CIT: $($_.Exception.Message)"
        Escrever-Log "Interrompendo aqui - o marcador NAO sera avancado, entao este lote sera tentado novamente na proxima execucao."
        $falhou = $true
        break
    }
}

# ---------------------------------------------------------------------
# 6. Atualiza o marcador (so avanca ate onde realmente foi enviado com sucesso)
# ---------------------------------------------------------------------
Set-Content -Path $StateFilePath -Value $maiorRecordIdEnviado

if ($falhou) {
    Escrever-Log "Concluido com falha parcial. $totalEnviado trabalho(s) enviado(s) antes do erro."
    exit 1
}

Escrever-Log "Concluido com sucesso. $totalEnviado trabalho(s) enviado(s) ao todo."
