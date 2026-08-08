<?php

namespace App\Services;

use App\Models\GlpiSetting;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Servico responsavel por conversar com a API REST do GLPI:
 * testar conexao, buscar ativos e obter os detalhes completos de um ativo.
 *
 * Usa autenticacao via "user_token" (gerado em Preferencias > API do
 * proprio usuario no GLPI), combinado com o App-Token da aplicacao
 * (cadastrado em Configurar > Geral > API do GLPI).
 */
class GlpiService
{
    protected ?GlpiSetting $settings;

    public function __construct()
    {
        $this->settings = GlpiSetting::first();
    }

    protected function ensureConfigured(): GlpiSetting
    {
        if (!$this->settings) {
            throw new RuntimeException('As configuracoes do GLPI ainda nao foram cadastradas.');
        }

        return $this->settings;
    }

    /**
     * Abre uma sessao na API REST do GLPI e retorna o session_token.
     */
    protected function initSession(): string
    {
        $settings = $this->ensureConfigured();

        $response = Http::withOptions(['verify' => (bool) $settings->verify_ssl])
            ->withHeaders([
                'App-Token' => $settings->app_token,
                'Authorization' => 'user_token ' . $settings->user_token,
            ])
            ->get(rtrim($settings->api_url, '/') . '/initSession');

        if (!$response->successful()) {
            throw new RuntimeException('Nao foi possivel abrir sessao no GLPI: ' . $response->body());
        }

        $sessionToken = $response->json('session_token');

        if (!$sessionToken) {
            throw new RuntimeException('O GLPI nao retornou um session_token valido.');
        }

        return $sessionToken;
    }

    protected function killSession(string $sessionToken): void
    {
        $settings = $this->ensureConfigured();

        Http::withOptions(['verify' => (bool) $settings->verify_ssl])
            ->withHeaders([
                'App-Token' => $settings->app_token,
                'Session-Token' => $sessionToken,
            ])
            ->get(rtrim($settings->api_url, '/') . '/killSession');
    }

    public function testConnection(): bool
    {
        $sessionToken = $this->initSession();
        $this->killSession($sessionToken);

        return true;
    }

    /**
     * Busca ativos cujo nome OU numero de serie contenha o texto
     * informado. Retorna uma lista simples, sem duplicados.
     */
    public function searchAssets(string $query, string $itemtype = 'Computer'): array
    {
        $settings = $this->ensureConfigured();
        $sessionToken = $this->initSession();

        try {
            $byName = $this->runSearch($sessionToken, $settings, $itemtype, 1, $query);
            $bySerial = $this->runSearch($sessionToken, $settings, $itemtype, 5, $query);

            // 1a passada: remove repeticoes do mesmo item (mesmo ID), que pode
            // acontecer quando o item bate tanto no filtro de nome quanto no
            // de serie, ou quando o GLPI retorna mais de uma linha por item
            // (ex: por causa de portas de rede/discos vinculados).
            $byId = [];
            foreach (array_merge($byName, $bySerial) as $row) {
                if ($row['id'] !== null) {
                    $byId[$row['id']] = $row;
                }
            }

            // 2a passada: remove "maquinas duplicadas" no sentido de cadastro
            // (dois registros diferentes no GLPI com o mesmo numero de serie,
            // ou o mesmo nome quando nao ha serie) - mantem o de menor ID.
            ksort($byId);
            $deduped = [];
            foreach ($byId as $row) {
                $key = !empty($row['serial']) ? 'serial:' . mb_strtolower($row['serial']) : 'name:' . mb_strtolower((string) $row['name']);

                if (!isset($deduped[$key])) {
                    $deduped[$key] = $row;
                }
            }

            return array_values($deduped);
        } finally {
            $this->killSession($sessionToken);
        }
    }

    protected function runSearch(string $sessionToken, GlpiSetting $settings, string $itemtype, int $field, string $query): array
    {
        $response = Http::withOptions(['verify' => (bool) $settings->verify_ssl])
            ->withHeaders([
                'App-Token' => $settings->app_token,
                'Session-Token' => $sessionToken,
            ])
            ->get(rtrim($settings->api_url, '/') . '/search/' . $itemtype, [
                'criteria' => [
                    [
                        'field' => $field,
                        'searchtype' => 'contains',
                        'value' => $query,
                    ],
                ],
                'forcedisplay' => [2, 1, 5],
                'range' => '0-49',
            ]);

        if (!$response->successful()) {
            throw new RuntimeException('Erro ao consultar o GLPI: ' . $response->body());
        }

        $rows = $response->json('data') ?? [];

        return array_map(function ($row) {
            return [
                'id' => $row['2'] ?? null,
                'name' => $row['1'] ?? null,
                'serial' => $row['5'] ?? null,
            ];
        }, $rows);
    }

    /**
     * Busca o historico de alteracoes (log) de um ativo no GLPI. O GLPI
     * registra ali todas as mudancas de campos, incluindo trocas de
     * usuario responsavel - por isso este historico serve tambem como
     * "quais usuarios ja utilizaram esta maquina".
     *
     * Retorna uma lista com date_mod, usuario que fez a alteracao e uma
     * descricao textual da mudanca (o formato exato do campo de descricao
     * varia um pouco entre versoes do GLPI, por isso pegamos os campos
     * mais comuns).
     */
    public function getAssetLog(string $itemtype, int $id): array
    {
        $settings = $this->ensureConfigured();
        $sessionToken = $this->initSession();

        try {
            $response = Http::withOptions(['verify' => (bool) $settings->verify_ssl])
                ->withHeaders([
                    'App-Token' => $settings->app_token,
                    'Session-Token' => $sessionToken,
                ])
                ->get(rtrim($settings->api_url, '/') . '/' . $itemtype . '/' . $id . '/Log', [
                    'range' => '0-99',
                    'sort' => 'date_mod',
                    'order' => 'DESC',
                ]);

            if (!$response->successful()) {
                // Nem toda instalacao/versao do GLPI expoe o sub-item "Log" da
                // mesma forma - se falhar, retorna vazio em vez de derrubar a
                // tela de detalhes do ativo.
                return [];
            }

            $rows = $response->json() ?? [];

            return array_map(function ($row) {
                return [
                    'date' => $row['date_mod'] ?? null,
                    'user' => $row['user_name'] ?? ($row['user'] ?? null),
                    'field' => $row['field'] ?? ($row['id_search_option'] ?? null),
                    'old_value' => $row['old_value'] ?? null,
                    'new_value' => $row['new_value'] ?? null,
                ];
            }, $rows);
        } finally {
            $this->killSession($sessionToken);
        }
    }

    /**
     * Busca os detalhes completos de um ativo, com os dropdowns (local,
     * fabricante, etc.) expandidos para texto legivel.
     */
    public function getAssetDetails(string $itemtype, int $id): array
    {
        $settings = $this->ensureConfigured();
        $sessionToken = $this->initSession();

        try {
            $response = Http::withOptions(['verify' => (bool) $settings->verify_ssl])
                ->withHeaders([
                    'App-Token' => $settings->app_token,
                    'Session-Token' => $sessionToken,
                ])
                ->get(rtrim($settings->api_url, '/') . '/' . $itemtype . '/' . $id, [
                    'expand_dropdowns' => true,
                ]);

            if (!$response->successful()) {
                throw new RuntimeException('Erro ao buscar detalhes do ativo no GLPI: ' . $response->body());
            }

            return $response->json() ?? [];
        } finally {
            $this->killSession($sessionToken);
        }
    }
}
