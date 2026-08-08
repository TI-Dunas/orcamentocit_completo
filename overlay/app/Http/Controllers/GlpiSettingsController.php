<?php

namespace App\Http\Controllers;

use App\Models\GlpiSetting;
use App\Services\GlpiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Throwable;

class GlpiSettingsController extends Controller
{
    public function index()
    {
        $this->ensureAdmin();

        $settings = GlpiSetting::first();

        return view('glpi-settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $this->ensureAdmin();

        $data = $request->validate([
            'api_url' => ['required', 'string', 'max:255'],
            'app_token' => ['required', 'string', 'max:255'],
            'user_token' => ['nullable', 'string'],
        ]);

        $settings = GlpiSetting::first() ?? new GlpiSetting();
        $settings->api_url = rtrim($data['api_url'], '/');
        $settings->app_token = $data['app_token'];

        // So sobrescreve o token se um novo valor foi digitado
        if (!empty($data['user_token'])) {
            $settings->user_token = $data['user_token'];
        }

        $settings->verify_ssl = $request->boolean('verify_ssl');
        $settings->active = $request->boolean('active');
        $settings->save();

        return back()->with('status', 'Configurações do GLPI salvas com sucesso.');
    }

    public function testConnection(GlpiService $glpi)
    {
        $this->ensureAdmin();

        try {
            $glpi->testConnection();

            return back()->with('status', 'Conexão com o GLPI estabelecida com sucesso.');
        } catch (Throwable $e) {
            return back()->with('glpi_error', 'Falha ao conectar: ' . $e->getMessage());
        }
    }

    public function searchAssets(Request $request, GlpiService $glpi)
    {
        $this->ensureAdmin();

        $data = $request->validate([
            'query' => ['required', 'string', 'max:255'],
        ]);

        try {
            $results = $glpi->searchAssets($data['query']);

            return back()->with('glpi_results', $results)->withInput();
        } catch (Throwable $e) {
            return back()->with('glpi_error', 'Erro ao buscar no GLPI: ' . $e->getMessage())->withInput();
        }
    }

    public function showAsset(GlpiService $glpi, string $itemtype, int $id)
    {
        $this->ensureAdmin();

        try {
            $asset = $glpi->getAssetDetails($itemtype, $id);
            $log = $glpi->getAssetLog($itemtype, $id);

            return back()
                ->with('glpi_asset_detail', $asset)
                ->with('glpi_asset_itemtype', $itemtype)
                ->with('glpi_asset_log', $log);
        } catch (Throwable $e) {
            return back()->with('glpi_error', 'Erro ao buscar detalhes do ativo: ' . $e->getMessage());
        }
    }

    private function ensureAdmin(): void
    {
        abort_unless(optional(Auth::user())->is_admin, 403, 'Apenas administradores podem acessar esta página.');
    }
}
