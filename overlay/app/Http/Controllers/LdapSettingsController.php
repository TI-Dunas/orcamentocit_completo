<?php

namespace App\Http\Controllers;

use App\Models\LdapSetting;
use App\Services\LdapService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Throwable;

class LdapSettingsController extends Controller
{
    public function index()
    {
        $this->ensureAdmin();

        $settings = LdapSetting::first();

        return view('ldap-settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $this->ensureAdmin();

        $data = $request->validate([
            'host' => ['required', 'string', 'max:255'],
            'port' => ['required', 'integer'],
            'base_dn' => ['required', 'string', 'max:255'],
            'bind_dn' => ['required', 'string', 'max:255'],
            'bind_password' => ['nullable', 'string'],
            'account_domain' => ['nullable', 'string', 'max:255'],
        ]);

        $settings = LdapSetting::first() ?? new LdapSetting();
        $settings->host = $data['host'];
        $settings->port = $data['port'];
        $settings->use_ldaps = $request->boolean('use_ldaps');
        $settings->ignore_cert_validation = $request->boolean('ignore_cert_validation');
        $settings->base_dn = $data['base_dn'];
        $settings->bind_dn = $data['bind_dn'];
        $settings->account_domain = $data['account_domain'] ?? null;

        // So sobrescreve a senha da conta de servico se um novo valor foi digitado
        if (!empty($data['bind_password'])) {
            $settings->bind_password = $data['bind_password'];
        }

        $settings->active = $request->boolean('active');
        $settings->save();

        return back()->with('status', 'Configurações de LDAP/AD salvas com sucesso.');
    }

    public function testConnection(LdapService $ldap)
    {
        $this->ensureAdmin();

        try {
            $ldap->testConnection();

            return back()->with('status', 'Conexão com o LDAP/AD estabelecida com sucesso.');
        } catch (Throwable $e) {
            return back()->with('ldap_error', 'Falha ao conectar: ' . $e->getMessage());
        }
    }

    public function searchUser(Request $request, LdapService $ldap)
    {
        $this->ensureAdmin();

        $data = $request->validate([
            'username' => ['required', 'string', 'max:255'],
        ]);

        try {
            $user = $ldap->findUser($data['username']);

            if (!$user) {
                return back()->with('ldap_error', 'Usuário não encontrado no AD.')->withInput();
            }

            return back()->with('ldap_user', $user)->withInput();
        } catch (Throwable $e) {
            return back()->with('ldap_error', 'Erro ao buscar usuário: ' . $e->getMessage())->withInput();
        }
    }

    public function resetPassword(Request $request, LdapService $ldap)
    {
        $this->ensureAdmin();

        $data = $request->validate([
            'username' => ['required', 'string', 'max:255'],
            'new_password' => ['required', 'string', 'min:8'],
            'new_password_confirmation' => ['required', 'same:new_password'],
        ]);

        try {
            $ldap->resetPassword($data['username'], $data['new_password'], $request->boolean('force_change'));

            return back()->with('status', "Senha do usuário \"{$data['username']}\" redefinida com sucesso no AD.");
        } catch (Throwable $e) {
            return back()->with('ldap_error', 'Erro ao redefinir a senha: ' . $e->getMessage())->withInput();
        }
    }

    public function moveUser(Request $request, LdapService $ldap)
    {
        $this->ensureAdmin();

        $data = $request->validate([
            'username' => ['required', 'string', 'max:255'],
            'new_ou' => ['required', 'string', 'max:1000'],
        ]);

        try {
            $ldap->moveUser($data['username'], $data['new_ou']);

            return back()->with('status', "Usuário \"{$data['username']}\" movido com sucesso para a nova OU.");
        } catch (Throwable $e) {
            return back()->with('ldap_error', 'Erro ao mover usuário: ' . $e->getMessage())->withInput();
        }
    }

    private function ensureAdmin(): void
    {
        abort_unless(optional(Auth::user())->is_admin, 403, 'Apenas administradores podem acessar esta página.');
    }
}
