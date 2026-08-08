# Implantação — Acompanhamento de Impressões

Este guia explica como ligar o **Windows Server** (onde as impressoras estão
compartilhadas) ao sistema CIT, para que a página **Impressões** seja
alimentada automaticamente.

Resumo do funcionamento: um script do PowerShell roda periodicamente no
Windows Server, lê o Log de Eventos de impressão do Windows, e envia os
dados novos para o sistema CIT por HTTP. Não precisa instalar nada além do
que o Windows já tem (PowerShell já vem de fábrica).

## 1. Atualizar o sistema CIT

Primeiro, aplique as mudanças de código no seu servidor onde o CIT já roda
(o mesmo processo de sempre):

```bash
docker compose down
docker compose up -d --build
```

Isso vai:
- Criar a tabela `print_jobs` no banco (migration automática).
- Adicionar a página **Impressões** no menu.
- Gerar automaticamente um **token de autenticação**, salvo dentro do
  container em `storage/app/print_ingest_token.txt` (isso só acontece uma
  vez — reinicializações seguintes não geram um token novo).

## 2. Pegar o token de autenticação

Com o container já rodando, pegue o token gerado:

```bash
docker compose exec app cat storage/app/print_ingest_token.txt
```

Copie o valor mostrado (uma sequência longa de letras e números). Você vai
precisar dele no passo 4.

> ⚠️ Trate esse token como uma senha: quem tiver ele consegue enviar dados
> de impressão para o seu sistema. Não é necessário compartilhar com
> ninguém além de quem for configurar o Windows Server.

## 3. Habilitar o Log de Impressão no Windows Server

Por padrão, o Windows **não** grava o log detalhado de impressão — é
preciso habilitar uma vez. No servidor Windows, abra o **PowerShell como
Administrador** e rode:

```powershell
wevtutil sl "Microsoft-Windows-PrintService/Operational" /e:true
```

Para conferir se deu certo:

```powershell
Get-WinEvent -ListLog "Microsoft-Windows-PrintService/Operational" | Select-Object LogName, IsEnabled
```

Deve mostrar `IsEnabled : True`.

## 4. Configurar o script

1. Copie o arquivo `enviar_impressoes.ps1` para uma pasta no servidor
   Windows, por exemplo: `C:\Scripts\CIT-Impressoes\enviar_impressoes.ps1`
2. Abra o arquivo num editor de texto (Bloco de Notas, VS Code, etc.) e
   ajuste as 3 linhas no topo, na seção "CONFIGURACAO":

   ```powershell
   $ApiUrl = "http://SEU-SERVIDOR-CIT:8000/api/impressoes"
   $Token = "COLE_AQUI_O_TOKEN"
   $StateFilePath = "C:\Scripts\CIT-Impressoes\ultimo_evento_enviado.txt"
   ```

   - `$ApiUrl`: troque `SEU-SERVIDOR-CIT` pelo endereço ou IP onde o CIT
     roda (o mesmo que você usa no navegador), mantendo `:8000/api/impressoes`
     no final.
   - `$Token`: cole o token do passo 2.
   - `$StateFilePath`: pode deixar como está, contanto que a pasta
     `C:\Scripts\CIT-Impressoes\` exista (o script cria sozinho se não
     existir).

## 5. Testar manualmente antes de agendar

Ainda no PowerShell (como Administrador), rode o script uma vez à mão:

```powershell
powershell -ExecutionPolicy Bypass -File "C:\Scripts\CIT-Impressoes\enviar_impressoes.ps1"
```

Na **primeira** execução, é esperado ver uma mensagem como:

```
Primeira execucao detectada - nao ha registro de onde parar. Vou comecar a contar a partir de agora.
Marcador inicial salvo (RecordId ...)
```

Isso é normal — o script não manda o histórico antigo de uma vez, só o que
for impresso a partir de agora. Depois disso:

1. Imprima algo de teste em qualquer impressora compartilhada por esse
   servidor.
2. Rode o script de novo (mesmo comando acima).
3. Deve aparecer algo como:
   ```
   Encontrados 1 trabalho(s) de impressao novo(s).
     -> Lote enviado: 1 criado(s), 0 ja existia(m).
   Concluido com sucesso. 1 trabalho(s) enviado(s) ao todo.
   ```
4. Acesse a página **Impressões** no CIT (pelo navegador) e confira se o
   trabalho de teste apareceu.

Se aparecer algum erro, veja a seção **Solução de problemas** no final
deste documento.

## 6. Agendar para rodar automaticamente

Com o teste manual funcionando, configure o **Agendador de Tarefas**
(Task Scheduler) do Windows para rodar o script periodicamente (recomendado:
a cada 15 minutos).

**Pela interface gráfica:**

1. Abra o **Agendador de Tarefas** (Task Scheduler).
2. **Ação → Criar Tarefa...** (não "Criar Tarefa Básica", para ter mais opções)
3. Aba **Geral**:
   - Nome: `CIT - Envio de Impressoes`
   - Marque **Executar estando o usuário conectado ou não**
   - Marque **Executar com privilégios mais altos**
4. Aba **Disparadores** → **Novo...**:
   - Iniciar a tarefa: **Em um agendamento**
   - Repetir a cada: **15 minutos**, por um período de **Indefinidamente**
5. Aba **Ações** → **Novo...**:
   - Ação: **Iniciar um programa**
   - Programa/script: `powershell.exe`
   - Adicionar argumentos:
     ```
     -ExecutionPolicy Bypass -File "C:\Scripts\CIT-Impressoes\enviar_impressoes.ps1"
     ```
6. Salve (vai pedir a senha do usuário/conta de serviço configurada).

**Ou, via PowerShell (mais rápido, roda como Administrador):**

```powershell
$acao = New-ScheduledTaskAction -Execute "powershell.exe" `
    -Argument '-ExecutionPolicy Bypass -File "C:\Scripts\CIT-Impressoes\enviar_impressoes.ps1"'

$disparador = New-ScheduledTaskTrigger -Once -At (Get-Date) `
    -RepetitionInterval (New-TimeSpan -Minutes 15) `
    -RepetitionDuration ([TimeSpan]::MaxValue)

Register-ScheduledTask -TaskName "CIT - Envio de Impressoes" `
    -Action $acao -Trigger $disparador -RunLevel Highest -User "SYSTEM"
```

## 7. Rede / Firewall

O Windows Server precisa conseguir alcançar o endereço/porta do CIT pela
rede (o mesmo `$ApiUrl` configurado). Se o CIT estiver em outra máquina ou
atrás de firewall, confirme que a porta (padrão `8000`) está liberada entre
os dois servidores. Teste rápido, no próprio Windows Server:

```powershell
Invoke-WebRequest -Uri "http://SEU-SERVIDOR-CIT:8000" -UseBasicParsing
```

Se isso não responder, o problema é de rede/firewall, não do script.

## Solução de problemas

**"ERRO: nao foi possivel acessar o log..."**
→ Volte ao passo 3 (habilitar o log). Precisa rodar o PowerShell **como
Administrador**.

**"ERRO ao enviar lote para o CIT: ... 401 ..."**
→ O token configurado no script (`$Token`) não bate com o token do
servidor. Confira novamente com:
```bash
docker compose exec app cat storage/app/print_ingest_token.txt
```

**"ERRO ao enviar lote para o CIT: Unable to connect..."**
→ Problema de rede — confira o passo 7 (Rede/Firewall) e se o `$ApiUrl`
está com o endereço/porta corretos.

**A tarefa agendada não roda / não aparece nada na página Impressões**
→ Abra o Agendador de Tarefas, clique na tarefa, aba **Histórico**, e veja
se ela está sendo disparada e se termina com sucesso. Você também pode
rodar o script manualmente (passo 5) a qualquer momento para conferir o
que está acontecendo — ele imprime mensagens explicando cada etapa.

**Quero reprocessar tudo de novo / zerar o "de onde continuar"**
→ Apague o arquivo `C:\Scripts\CIT-Impressoes\ultimo_evento_enviado.txt` e
rode o script manualmente uma vez (ele vai recomeçar a contagem a partir
de agora, como na primeira execução).
