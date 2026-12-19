<?php
declare(strict_types=1);
namespace App\Utils;

final class JsonStore
{
    private $base;
    public function __construct(string $base) { $this->base = rtrim($base, DIRECTORY_SEPARATOR); }
    private function path(string $relative): string {
        if ($relative === '' || strpos($relative, '..') !== false || strpos($relative, "\0") !== false || !preg_match('/^[a-zA-Z0-9_\/-]+\.json$/', $relative)) throw new \RuntimeException('Caminho de dados inválido.');
        $path = $this->base . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        $parent = dirname($path); if (!is_dir($parent) && !mkdir($parent, 0750, true) && !is_dir($parent)) throw new \RuntimeException('Não foi possível criar diretório.');
        return $path;
    }
    public function read(string $relative, array $default = []): array {
        $path = $this->path($relative); if (!is_file($path)) return $default;
        $raw = file_get_contents($path); if ($raw === false) throw new \RuntimeException('Falha ao ler dados.');
        $data = json_decode($raw, true); if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE) throw new \RuntimeException('Arquivo JSON inválido: ' . basename($path));
        return $data;
    }
    public function write(string $relative, array $data): void {
        $path = $this->path($relative); $lockPath = $path . '.lock'; $lock = fopen($lockPath, 'c');
        if (!$lock || !flock($lock, LOCK_EX)) throw new \RuntimeException('Não foi possível bloquear os dados.');
        try {
            $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
            if ($json === false) throw new \RuntimeException('Falha ao serializar JSON.');
            $tmp = $path . '.tmp.' . bin2hex(random_bytes(5));
            if (file_put_contents($tmp, $json, LOCK_EX) === false || !rename($tmp, $path)) { @unlink($tmp); throw new \RuntimeException('Falha ao gravar dados.'); }
            @chmod($path, 0640);
        } finally { flock($lock, LOCK_UN); fclose($lock); }
    }
    public function update(string $relative, callable $callback, array $default = []): array {
        $path = $this->path($relative); $lock = fopen($path . '.lock', 'c');
        if (!$lock || !flock($lock, LOCK_EX)) throw new \RuntimeException('Não foi possível bloquear os dados.');
        try {
            $current = is_file($path) ? json_decode((string)file_get_contents($path), true) : $default;
            if (!is_array($current) || json_last_error() !== JSON_ERROR_NONE) throw new \RuntimeException('Arquivo JSON inválido.');
            $next = $callback($current); if (!is_array($next)) throw new \RuntimeException('Atualização inválida.');
            $json = json_encode($next, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
            $tmp = $path . '.tmp.' . bin2hex(random_bytes(5));
            if ($json === false || file_put_contents($tmp, $json, LOCK_EX) === false || !rename($tmp, $path)) { @unlink($tmp); throw new \RuntimeException('Falha ao atualizar dados.'); }
            return $next;
        } finally { flock($lock, LOCK_UN); fclose($lock); }
    }
}
