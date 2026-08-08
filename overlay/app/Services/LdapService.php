<?php

namespace App\Services;

use App\Models\LdapSetting;
use RuntimeException;

/**
 * Servico responsavel por conversar com o Active Directory via LDAP:
 * testar conexao, buscar um usuario e redefinir a senha dele.
 *
 * A redefinicao de senha usa o atributo "unicodePwd" do AD, que so pode
 * ser alterado em uma conexao criptografada (LDAPS). Por isso o metodo
 * resetPassword() exige que "use_ldaps" esteja ativo nas configuracoes.
 */
class LdapService
{
    protected ?LdapSetting $settings;

    public function __construct()
    {
        $this->settings = LdapSetting::first();
    }

    /**
     * Abre e autentica uma conexao LDAP usando a conta de servico
     * cadastrada em Configuracoes. Lanca RuntimeException em caso de erro.
     *
     * @return resource|\LDAP\Connection
     */
    protected function connect()
    {
        if (!extension_loaded('ldap')) {
            throw new RuntimeException(
                'A extensao PHP "ldap" nao esta instalada nesta imagem Docker. ' .
                'Reconstrua a imagem (docker compose build --no-cache) apos atualizar o Dockerfile.'
            );
        }

        if (!$this->settings) {
            throw new RuntimeException('As configuracoes de LDAP/AD ainda nao foram cadastradas.');
        }

        $protocol = $this->settings->use_ldaps ? 'ldaps' : 'ldap';
        $uri = "{$protocol}://{$this->settings->host}:{$this->settings->port}";

        $connection = ldap_connect($uri);

        if (!$connection) {
            throw new RuntimeException("Nao foi possivel iniciar a conexao com {$uri}.");
        }

        ldap_set_option($connection, LDAP_OPT_PROTOCOL_VERSION, 3);
        ldap_set_option($connection, LDAP_OPT_REFERRALS, 0);

        if ($this->settings->use_ldaps && $this->settings->ignore_cert_validation && defined('LDAP_OPT_X_TLS_REQUIRE_CERT')) {
            // Necessario quando o AD usa certificado interno/autoassinado.
            ldap_set_option($connection, LDAP_OPT_X_TLS_REQUIRE_CERT, LDAP_OPT_X_TLS_NEVER);
        }

        $bindPrincipal = $this->buildBindPrincipal();

        $bound = @ldap_bind($connection, $bindPrincipal, $this->settings->bind_password);

        if (!$bound) {
            $error = ldap_error($connection);
            throw new RuntimeException("Falha na autenticacao da conta de servico ({$bindPrincipal}): {$error}");
        }

        return $connection;
    }

    /**
     * Monta o "usuario" usado para o bind da conta de servico. Se o valor
     * cadastrado ja parece um DN ou um UPN (contem "=" ou "@"), usa como
     * esta. Caso contrario, tenta montar um UPN com o dominio cadastrado.
     */
    protected function buildBindPrincipal(): string
    {
        $bindDn = $this->settings->bind_dn;

        if (str_contains($bindDn, '=') || str_contains($bindDn, '@')) {
            return $bindDn;
        }

        if ($this->settings->account_domain) {
            return $bindDn . '@' . $this->settings->account_domain;
        }

        return $bindDn;
    }

    public function testConnection(): bool
    {
        $connection = $this->connect();
        ldap_unbind($connection);

        return true;
    }

    /**
     * Procura um usuario no AD pelo sAMAccountName. Retorna null se nao
     * encontrado.
     */
    public function findUser(string $username): ?array
    {
        $connection = $this->connect();

        try {
            $filter = '(sAMAccountName=' . ldap_escape($username, '', LDAP_ESCAPE_FILTER) . ')';

            $search = @ldap_search(
                $connection,
                $this->settings->base_dn,
                $filter,
                [
                    'cn', 'displayname', 'mail', 'sAMAccountName', 'distinguishedname',
                    'useraccountcontrol', 'postOfficeBox', 'memberOf', 'givenName', 'sn',
                ]
            );

            if (!$search) {
                throw new RuntimeException(ldap_error($connection));
            }

            $entries = ldap_get_entries($connection, $search);

            if (($entries['count'] ?? 0) < 1) {
                return null;
            }

            $entry = $entries[0];
            $uac = (int) ($entry['useraccountcontrol'][0] ?? 0);
            $disabled = ($uac & 2) === 2; // bit 0x2 = ACCOUNTDISABLE

            // Grupos (memberOf traz uma lista de DNs, ex: "CN=Financeiro,OU=Grupos,DC=...")
            $groups = [];
            $memberOfCount = (int) ($entry['memberof']['count'] ?? 0);
            for ($i = 0; $i < $memberOfCount; $i++) {
                $groups[] = $this->extractRdnValue($entry['memberof'][$i]);
            }
            sort($groups);

            return [
                'dn' => $entry['dn'],
                'username' => $entry['samaccountname'][0] ?? $username,
                'name' => $entry['displayname'][0] ?? ($entry['cn'][0] ?? null),
                'full_name' => $entry['cn'][0] ?? ($entry['displayname'][0] ?? null),
                'email' => $entry['mail'][0] ?? null,
                'post_office_box' => $entry['postofficebox'][0] ?? null,
                'ou' => $this->extractParentDn($entry['dn']),
                'groups' => $groups,
                'disabled' => $disabled,
            ];
        } finally {
            ldap_unbind($connection);
        }
    }

    /**
     * Extrai o "valor" do primeiro componente de um DN.
     * Ex: "CN=Joao Silva,OU=TI,DC=empresa,DC=local" -> "Joao Silva"
     * (aproximacao simples: nao trata virgulas escapadas dentro do valor,
     * o que é raro na pratica para nomes de usuario/grupo).
     */
    protected function extractRdnValue(string $dn): string
    {
        $firstComponent = explode(',', $dn, 2)[0] ?? $dn;
        $parts = explode('=', $firstComponent, 2);

        return trim($parts[1] ?? $firstComponent);
    }

    /**
     * Extrai o DN "pai" (a OU/container onde o objeto esta), removendo o
     * primeiro componente (RDN) do DN completo.
     * Ex: "CN=Joao Silva,OU=TI,DC=empresa,DC=local" -> "OU=TI,DC=empresa,DC=local"
     */
    protected function extractParentDn(string $dn): string
    {
        $pieces = explode(',', $dn, 2);

        return $pieces[1] ?? $dn;
    }

    /**
     * Move um usuario do AD para outra OU (Organizational Unit).
     * $newOuDn deve ser o DN completo da OU de destino, ex:
     * "OU=Financeiro,OU=Usuarios,DC=empresa,DC=local".
     */
    public function moveUser(string $username, string $newOuDn): void
    {
        $user = $this->findUser($username);

        if (!$user) {
            throw new RuntimeException('Usuario nao encontrado no AD.');
        }

        $connection = $this->connect();

        try {
            $rdn = explode(',', $user['dn'], 2)[0] ?? null;

            if (!$rdn) {
                throw new RuntimeException('Nao foi possivel determinar o RDN do usuario para movimentacao.');
            }

            $result = @ldap_rename($connection, $user['dn'], $rdn, $newOuDn, true);

            if (!$result) {
                throw new RuntimeException(ldap_error($connection));
            }
        } finally {
            ldap_unbind($connection);
        }
    }

    /**
     * Redefine a senha de um usuario do AD. Requer conexao criptografada
     * (LDAPS) - exigencia do proprio Active Directory para alterar o
     * atributo unicodePwd.
     */
    public function resetPassword(string $username, string $newPassword, bool $forceChangeAtLogon = false): void
    {
        if (!$this->settings || !$this->settings->use_ldaps) {
            throw new RuntimeException(
                'A redefinicao de senha exige conexao criptografada (LDAPS). Marque a opcao ' .
                '"Usar LDAPS" nas configuracoes e informe a porta LDAPS do seu AD (normalmente 636).'
            );
        }

        $user = $this->findUser($username);

        if (!$user) {
            throw new RuntimeException('Usuario nao encontrado no AD.');
        }

        $connection = $this->connect();

        try {
            $encodedPassword = iconv('UTF-8', 'UTF-16LE', '"' . $newPassword . '"');

            $modifications = [
                'unicodePwd' => [$encodedPassword],
            ];

            if ($forceChangeAtLogon) {
                $modifications['pwdLastSet'] = ['0'];
            }

            $result = @ldap_mod_replace($connection, $user['dn'], $modifications);

            if (!$result) {
                throw new RuntimeException(ldap_error($connection));
            }
        } finally {
            ldap_unbind($connection);
        }
    }
}
