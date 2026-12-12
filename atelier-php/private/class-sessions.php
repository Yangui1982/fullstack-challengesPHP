<?php

declare(strict_types=1);

namespace AtelierPhp\Classroom;

use PDO;
use SessionHandlerInterface;
use SessionUpdateTimestampHandlerInterface;

require_once __DIR__ . '/class-store.php';

final class ClassSessions implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface
{
    private ?string $locked = null;

    public function __construct(private PDO $db)
    {
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        if ($this->locked !== null) {
            $query = $this->db->prepare('SELECT pg_advisory_unlock(hashtextextended(?, 127363))');
            $query->execute([$this->locked]);
            $this->locked = null;
        }

        return true;
    }

    private function lock(string $key): void
    {
        if ($key === $this->locked) {
            return;
        }

        $this->close();
        $query = $this->db->prepare('SELECT pg_advisory_lock(hashtextextended(?, 127363))');
        $query->execute([$key]);
        $this->locked = $key;
    }

    public function validateId(string $id): bool
    {
        $query = $this->db->prepare('SELECT 1 FROM atelier_class_sessions WHERE id = ? AND expires_at > ?');
        $query->execute([hash('sha256', $id), time()]);
        return $query->fetchColumn() !== false;
    }

    public function read(string $id): string|false
    {
        $key = hash('sha256', $id);
        $this->lock($key);
        $query = $this->db->prepare('SELECT payload FROM atelier_class_sessions WHERE id = ? AND expires_at > ?');
        $query->execute([$key, time()]);
        $payload = $query->fetchColumn();
        return $payload === false ? '' : base64_decode($payload, true);
    }

    public function write(string $id, string $data): bool
    {
        $key = hash('sha256', $id);
        $this->lock($key);
        $query = $this->db->prepare(<<<'SQL'
            INSERT INTO atelier_class_sessions (id, payload, expires_at) VALUES (?, ?, ?)
            ON CONFLICT(id) DO UPDATE SET payload = excluded.payload, expires_at = excluded.expires_at
            SQL);
        return $query->execute([$key, base64_encode($data), time() + STUDENT_TOKEN_LIFETIME]);
    }

    public function destroy(string $id): bool
    {
        $key = hash('sha256', $id);
        $this->lock($key);
        $query = $this->db->prepare('DELETE FROM atelier_class_sessions WHERE id = ?');
        return $query->execute([$key]);
    }

    public function gc(int $max_lifetime): int|false
    {
        $query = $this->db->prepare('DELETE FROM atelier_class_sessions WHERE expires_at <= ?');
        return $query->execute([time()]) ? $query->rowCount() : false;
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        $key = hash('sha256', $id);
        $this->lock($key);
        $query = $this->db->prepare('UPDATE atelier_class_sessions SET expires_at = ? WHERE id = ?');
        return $query->execute([time() + STUDENT_TOKEN_LIFETIME, $key]);
    }
}
