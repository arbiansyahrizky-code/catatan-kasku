<?php
declare(strict_types=1);

/**
 * Session Handler berbasis Database (MySQL & PostgreSQL/Supabase)
 * Wajib digunakan di Vercel / container stateless agar sesi login & CSRF
 * tidak hilang saat instance scale-down atau request pindah instance.
 */
final class DbSessionHandler implements SessionHandlerInterface
{
    private PDO $pdo;
    private bool $isPgsql;

    public function __construct(PDO $pdo, bool $isPgsql)
    {
        $this->pdo = $pdo;
        $this->isPgsql = $isPgsql;
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        $stmt = $this->pdo->prepare('SELECT payload FROM app_sessions WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return '';
        }
        return (string) $row['payload'];
    }

    public function write(string $id, string $data): bool
    {
        $now = time();
        if ($this->isPgsql) {
            $stmt = $this->pdo->prepare(
                'INSERT INTO app_sessions (id, payload, last_activity)
                 VALUES (:id, :payload, :ts)
                 ON CONFLICT (id) DO UPDATE
                 SET payload = EXCLUDED.payload, last_activity = EXCLUDED.last_activity'
            );
        } else {
            $stmt = $this->pdo->prepare(
                'INSERT INTO app_sessions (id, payload, last_activity)
                 VALUES (:id, :payload, :ts)
                 ON DUPLICATE KEY UPDATE payload = VALUES(payload), last_activity = VALUES(last_activity)'
            );
        }
        return $stmt->execute([
            ':id' => $id,
            ':payload' => $data,
            ':ts' => $now,
        ]);
    }

    public function destroy(string $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM app_sessions WHERE id = :id');
        return $stmt->execute([':id' => $id]);
    }

    public function gc(int $max_lifetime): int|false
    {
        $threshold = time() - $max_lifetime;
        $stmt = $this->pdo->prepare('DELETE FROM app_sessions WHERE last_activity < :threshold');
        $stmt->execute([':threshold' => $threshold]);
        return $stmt->rowCount();
    }
}

