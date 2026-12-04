<?php
declare(strict_types=1);

namespace App\Admin;

/**
 * Login do painel. Usuário e senha (com hash bcrypt/argon) ficam em storage/admin.json.
 * Bloqueia o IP por 15 minutos depois de 5 tentativas erradas.
 */
final class Autenticacao
{
    private const MAX_TENTATIVAS = 5;
    private const BLOQUEIO_SEGUNDOS = 900;
    private const INATIVIDADE_SEGUNDOS = 7200; // 2 horas sem uso → pede login de novo

    private string $arquivoAdmin;
    private string $arquivoTentativas;

    public function __construct()
    {
        $this->arquivoAdmin = BASE_PATH . '/storage/admin.json';
        $this->arquivoTentativas = BASE_PATH . '/storage/tentativas-login.json';
    }

    public function existeAdmin(): bool
    {
        return is_file($this->arquivoAdmin);
    }

    public function criarAdmin(string $usuario, string $senha): void
    {
        $this->gravarAdmin(['usuario' => $usuario, 'hash' => password_hash($senha, PASSWORD_DEFAULT)]);
    }

    public function usuario(): string
    {
        return (string) ($this->lerAdmin()['usuario'] ?? '');
    }

    public function segundosBloqueado(string $ip): int
    {
        $registro = $this->lerTentativas()[$ip] ?? null;
        if (!$registro || $registro['falhas'] < self::MAX_TENTATIVAS) {
            return 0;
        }
        return max(0, $registro['ultima'] + self::BLOQUEIO_SEGUNDOS - time());
    }

    public function entrar(string $usuario, string $senha, string $ip): bool
    {
        if ($this->segundosBloqueado($ip) > 0) {
            return false;
        }
        $admin = $this->lerAdmin();
        $ok = $admin
            && hash_equals(mb_strtolower($admin['usuario']), mb_strtolower(trim($usuario)))
            && password_verify($senha, $admin['hash']);

        $tentativas = $this->lerTentativas();
        if (!$ok) {
            $anterior = $tentativas[$ip] ?? ['falhas' => 0, 'ultima' => 0];
            if (time() - $anterior['ultima'] > self::BLOQUEIO_SEGUNDOS) {
                $anterior['falhas'] = 0;
            }
            $tentativas[$ip] = ['falhas' => $anterior['falhas'] + 1, 'ultima' => time()];
            $this->gravarTentativas($tentativas);
            return false;
        }

        unset($tentativas[$ip]);
        $this->gravarTentativas($tentativas);

        if (password_needs_rehash($admin['hash'], PASSWORD_DEFAULT)) {
            $this->criarAdmin($admin['usuario'], $senha);
        }
        session_regenerate_id(true);
        $_SESSION['admin'] = ['usuario' => $admin['usuario'], 'ultimo_uso' => time()];
        return true;
    }

    public function logado(): bool
    {
        $sessao = $_SESSION['admin'] ?? null;
        if (!$sessao || time() - $sessao['ultimo_uso'] > self::INATIVIDADE_SEGUNDOS) {
            unset($_SESSION['admin']);
            return false;
        }
        $_SESSION['admin']['ultimo_uso'] = time();
        return true;
    }

    public function sair(): void
    {
        unset($_SESSION['admin']);
        session_regenerate_id(true);
    }

    public function alterarSenha(string $senhaAtual, string $novaSenha): bool
    {
        $admin = $this->lerAdmin();
        if (!$admin || !password_verify($senhaAtual, $admin['hash'])) {
            return false;
        }
        $this->criarAdmin($admin['usuario'], $novaSenha);
        return true;
    }

    private function lerAdmin(): ?array
    {
        if (!is_file($this->arquivoAdmin)) {
            return null;
        }
        $dados = json_decode((string) file_get_contents($this->arquivoAdmin), true);
        return is_array($dados) && isset($dados['usuario'], $dados['hash']) ? $dados : null;
    }

    private function gravarAdmin(array $dados): void
    {
        file_put_contents($this->arquivoAdmin, json_encode($dados, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
    }

    private function lerTentativas(): array
    {
        if (!is_file($this->arquivoTentativas)) {
            return [];
        }
        $dados = json_decode((string) file_get_contents($this->arquivoTentativas), true);
        return is_array($dados) ? $dados : [];
    }

    private function gravarTentativas(array $dados): void
    {
        // descarta registros antigos
        $dados = array_filter($dados, fn ($r) => time() - $r['ultima'] < self::BLOQUEIO_SEGUNDOS);
        @file_put_contents($this->arquivoTentativas, json_encode($dados), LOCK_EX);
    }
}
