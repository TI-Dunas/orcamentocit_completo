# CIT - Sistema de Orçamentos, Descarte e Estatísticas

Sistema em Laravel que permite fazer upload (arrasta-e-solta) de PDFs de
orçamento, extrai automaticamente as informações relevantes (produto,
serviço, valor orçado, status/data de aprovação) e apresenta tudo em uma
tabela na página principal, ordenada pela data de aprovação. Inclui também
gerenciamento de usuários, cadastro de máquinas para descarte com geração
de relatório em PDF, e uma página de estatísticas de gastos com reparos.

## Stack

- **Laravel 10** (PHP 8.2)
- **SQLite** como banco de dados
- **smalot/pdfparser** para extração de texto do PDF
- **barryvdh/laravel-dompdf** para geração do relatório de descarte em PDF
- **Chart.js** (via CDN) para os gráficos da página de estatísticas
- **Docker** (multi-stage build) + **docker-compose**

## Como o projeto é montado

Como o Laravel depende de centenas de arquivos gerados pelo Composer, este
projeto **não** inclui o esqueleto completo do framework manualmente. Em vez
disso, o `Dockerfile`:

1. Roda `composer create-project laravel/laravel` **durante o build**
   (usando a internet da sua máquina, não a do assistente) — gera um
   esqueleto 100% correto e atualizado.
2. Copia os arquivos customizados deste sistema (pasta `overlay/`) por cima
   do esqueleto gerado.
3. Configura o `.env` para usar SQLite.

Você não precisa ter PHP, Composer ou Laravel instalados na sua máquina —
só Docker.

## Como rodar

```bash
docker compose up -d --build
```

Aguarde o build terminar (a primeira vez demora um pouco) e acesse:

```
http://localhost:8000
```

## Login padrão (usuário admin)

| Campo    | Valor              |
|----------|---------------------|
| E-mail   | `admin@cit.local`   |
| Senha    | `admin123`          |

> ⚠️ **Troque essa senha assim que possível.** Não existe (ainda) uma tela
> de "editar meu perfil" — para trocar a senha do admin, use
> `docker compose exec app php artisan tinker` e rode:
> ```php
> $u = App\Models\User::where('email', 'admin@cit.local')->first();
> $u->password = Hash::make('NovaSenhaForte123!');
> $u->save();
> ```

## Menu / Páginas do sistema

| Página | O que faz |
|---|---|
| **Página Principal** | Tabela com todos os orçamentos importados, ordenada por data de aprovação (mais recente primeiro) |
| **Upload** | Envio de PDF(s) via arrasta-e-solta (ou clique para selecionar). Aceita múltiplos arquivos de uma vez |
| **Estatísticas** | Total gasto por ano, detalhado por mês (gráfico + tabela) e por item danificado/reparado. Soma automaticamente conforme novos orçamentos aprovados são importados |
| **Descarte** | Cadastro de máquinas para descarte, com número de ordem sequencial automático (`DESC-0001`, `DESC-0002`...) e geração de relatório em PDF |
| **Usuários** | Criação de novos usuários (visível apenas para administradores) |
| **Config. E-mail** | Cadastro da conta Gmail (IMAP) e dos remetentes autorizados para importação automática de PDFs recebidos por e-mail (visível apenas para administradores) |

## Importação automática via e-mail (novo)

Além do upload manual, o sistema pode verificar periodicamente uma caixa de
e-mail (via **IMAP** — não SMTP, que serve só para *enviar*) e importar
automaticamente PDFs anexados, desde que o remetente esteja na lista de
"Remetentes Autorizados".

### Como configurar

1. Vá em **Config. E-mail** (menu, visível só para admin)
2. Preencha os dados da conta Gmail:
   - Servidor: `imap.gmail.com`
   - Porta: `993`
   - Criptografia: `SSL`
   - E-mail: sua conta Gmail
   - Senha: **não é a senha normal da conta** — veja abaixo
3. Cadastre os **remetentes autorizados** (e-mail + nome opcional). Só
   e-mails vindos desses remetentes são processados — qualquer outro e-mail
   na caixa é ignorado.
4. O campo "Nome" de cada remetente autorizado vira automaticamente o
   **Nome** do orçamento importado (mesma coluna usada no upload manual).

### Gerando a senha de app do Gmail (obrigatório)

O Gmail não aceita mais autenticação com a senha normal da conta para apps
de terceiros. É necessário gerar uma **senha de app**:

1. Ative a **verificação em duas etapas** na conta Google (obrigatório)
2. Acesse `myaccount.google.com/apppasswords`
3. Crie uma senha de app (ex: nome "CIT Orçamentos")
4. Use o código de 16 caracteres gerado no campo "Senha de app" do sistema

### Como funciona por baixo dos panos

- O sistema roda um agendamento interno (`php artisan schedule:work`, em
  background dentro do próprio container) que verifica a caixa **a cada 5
  minutos**
- Só e-mails **não lidos** são verificados; depois de processados, são
  marcados como lidos (não são apagados nem movidos)
- Só anexos com extensão `.pdf` são considerados
- Use o botão **"Verificar agora"** na tela de configurações para testar
  sem esperar os 5 minutos

### Ver o log da verificação de e-mail

```bash
docker compose exec app tail -f storage/logs/email-import.log
```

## Como funciona a extração de dados do PDF (importante ler)

Como PDFs têm layouts muito variados, a extração em
`overlay/app/Services/PdfImportService.php` usa uma abordagem **heurística**:

### 1. Linhas tabulares (`Nome do produto/serviço ... R$ 123,45`)
Identifica linhas de texto que terminam com um valor `R$ 123,45` — cada uma
vira um registro separado. Linhas de totalização (`Total`, `Subtotal`,
`Desconto`, `Frete`) são automaticamente ignoradas.

### 2. Fallback por rótulos
Se nenhuma linha tabular for encontrada, procura por `Produto:`, `Serviço:`,
`Valor:`, criando um único registro.

### 3. Detecção de aprovação
Procura no texto por `aprovado` / `reprovado` / `não aprovado` para marcar o
status, e por `Aprovação:` ou `Aprovado em:` seguido de uma data
(`dd/mm/aaaa`) para a data específica de aprovação. Se não encontrar uma
data de aprovação explícita, usa a primeira data encontrada no documento.

### Se o seu PDF tem um layout diferente
Você provavelmente vai precisar ajustar as expressões regulares no
`PdfImportService.php` para o formato exato dos seus PDFs — os pontos mais
comuns de ajuste estão comentados no próprio arquivo. Depois de editar,
reconstrua a imagem:
```bash
docker compose up -d --build
```

## Integração com LDAP / Active Directory (novo)

Na aba **Config. LDAP/AD** (visível só para administradores) é possível cadastrar
uma conta de serviço do AD e, a partir dela:

- **Buscar um usuário** pelo login (sAMAccountName) e ver nome, e-mail e se a
  conta está ativa/desabilitada.
- **Redefinir a senha** desse usuário diretamente no AD.

### Requisitos

- A conta de serviço cadastrada precisa ter a permissão delegada **"Reset
  Password"** nas OUs onde estão os usuários (Delegation of Control Wizard,
  no AD Users and Computers).
- A redefinição de senha **exige LDAPS** (conexão criptografada na porta 636,
  normalmente) — é uma exigência do próprio Active Directory para alterar o
  atributo `unicodePwd`. Sem LDAPS, a busca de usuário funciona, mas a
  redefinição de senha é bloqueada com uma mensagem explicando o motivo.
- Se o Controlador de Domínio usa certificado interno/autoassinado, marque a
  opção "Ignorar validação do certificado TLS".

### Importante sobre o Docker

Esta versão do `Dockerfile` já inclui a extensão PHP `ldap` necessária. Se
você estiver atualizando de uma versão anterior do sistema, é obrigatório
reconstruir a imagem sem cache para essa extensão ser instalada:

```bash
docker compose build --no-cache
docker compose up -d
```

## Integração com o GLPI (novo)

Na aba **Config. GLPI** (visível só para administradores) é possível cadastrar
o acesso à API REST do GLPI e buscar informações de ativos (computadores) por
nome ou número de série, sem precisar abrir o GLPI.

### Como configurar

1. No GLPI, vá em `Configurar → Geral → API` e ative "API REST habilitada".
   Copie o **App-Token** do cliente da API (ou crie um novo cliente).
2. No seu usuário do GLPI, vá em `Preferências → aba API` e gere a **chave de
   acesso remoto** (User-Token).
3. Na aba Config. GLPI deste sistema, preencha a URL da API (geralmente
   `https://seu-glpi/apirest.php`), o App-Token e o User-Token.
4. Se o GLPI usa certificado autoassinado, desmarque "Verificar certificado
   SSL".
5. Clique em "Testar Conexão" para confirmar.

A busca de ativos procura tanto no **nome** quanto no **número de série** do
equipamento (tipo "Computador" do GLPI) e mostra os resultados com opção de
ver detalhes completos (local, fabricante, modelo, status, responsável).

## Como funciona a página de Estatísticas

A cada orçamento importado (com valor e data de aprovação), o sistema:
- Agrupa por **ano** (mais recente primeiro)
- Dentro de cada ano, soma o total gasto **por mês** (gráfico de barras +
  tabela)
- Dentro de cada ano, soma o total gasto **por item** (produto/serviço),
  mostrando também a quantidade de ocorrências
- Mostra o **total geral** (todos os anos somados) no topo da página

Tudo é calculado dinamicamente a partir da tabela `documents` — ou seja,
assim que um novo PDF é importado e aprovado, os totais são recalculados
automaticamente na próxima vez que a página for aberta. Não é necessário
nenhum passo manual de "atualizar estatísticas".

## Cadastro de Descarte e Relatório

Cada máquina cadastrada recebe automaticamente um **número de ordem**
sequencial (`DESC-0001`, `DESC-0002`, ...). O botão **"Gerar Relatório"** na
página de Descarte baixa um PDF com todos os cadastros, seus números de
ordem, motivo e data — gerado com `barryvdh/laravel-dompdf`.

## Trocar o logotipo

O logo fica em `overlay/public/images/logo.jpg`. Para trocar, substitua esse
arquivo (mantenha o mesmo nome ou ajuste as referências em
`resources/views/layouts/app.blade.php` e `resources/views/auth/login.blade.php`)
e reconstrua a imagem.

## Onde ficam os dados

- **PDFs enviados:** `storage/app/pdfs/` dentro do container (persistido via
  volume Docker `app_storage`)
- **Banco de dados SQLite:** `database/database.sqlite` dentro do container
  (persistido via volume Docker `app_database`)

## Comandos úteis

Ver logs:
```bash
docker compose logs -f app
```

Rodar um comando artisan dentro do container:
```bash
docker compose exec app php artisan tinker
```

Resetar o banco (apaga todos os dados, inclusive usuários — o admin padrão
será recriado automaticamente na próxima subida):
```bash
docker compose down -v
docker compose up -d --build
```

Parar o sistema:
```bash
docker compose down
```

## Limitações conhecidas

- PDFs **escaneados/imagem** (sem texto real) não são suportados — seria
  necessário adicionar OCR (ex: `tesseract`).
- A extração por regex é heurística; PDFs com layouts muito diferentes do
  esperado podem não gerar nenhum registro (o sistema avisa na tela, sem
  quebrar).
- Não há tela de "editar/excluir" usuários ou orçamentos nesta versão —
  apenas criação e listagem.
- O servidor embutido (`php artisan serve`) é adequado para uso interno/
  baixo volume. Para produção com mais tráfego, considere trocar por
  PHP-FPM + Nginx no estágio final do Dockerfile.
