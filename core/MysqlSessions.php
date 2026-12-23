<?php
declare(strict_types=1);

// All workers must use the same MySQL writer. Release locks at session_write_close().
final class MysqlSessions implements SessionHandlerInterface, SessionIdInterface, SessionUpdateTimestampHandlerInterface
{
    private ?string $lock = null;

    public function __construct(private PDO $db, private int $ttl = 1800) {}

    public function create_sid(): string
    {
        return bin2hex(random_bytes(32));
    }

    private function run(string $sql, array $params): PDOStatement
    {
        $s = $this->db->prepare($sql);
        $s->execute($params);
        return $s;
    }

    private function acquire(string $id): string
    {
        $key = hash('sha256', $id);
        if ($this->lock !== $key) {
            $this->close();
            if ((int)$this->run('SELECT GET_LOCK(?, 4)', [$key])->fetchColumn() !== 1) {
                throw new RuntimeException('Session lock unavailable');
            }
            $this->lock = $key;
        }
        return $key;
    }

    public function open(string $path, string $name): bool { return true; }

    public function close(): bool
    {
        if ($this->lock !== null) {
            $this->run('SELECT RELEASE_LOCK(?)', [$this->lock])->fetchColumn();
            $this->lock = null;
        }
        return true;
    }

    public function validateId(string $id): bool
    {
        $valid = (bool)$this->run(
            'SELECT 1 FROM sessions WHERE id_hash=UNHEX(?) AND expires_at>UNIX_TIMESTAMP()',
            [$this->acquire($id)]
        )->fetchColumn();
        if (!$valid) $this->close();
        return $valid;
    }

    public function read(string $id): string
    {
        $value = $this->run(
            'SELECT payload FROM sessions WHERE id_hash=UNHEX(?) AND expires_at>UNIX_TIMESTAMP()',
            [$this->acquire($id)]
        )->fetchColumn();
        return $value === false ? '' : $value;
    }

    public function write(string $id, string $data): bool
    {
        // Anonymous visits need no persistent row.
        if ($data === '') return $this->destroy($id);
        $this->run('INSERT INTO sessions(id_hash,payload,expires_at)
            VALUES(UNHEX(?),?,UNIX_TIMESTAMP()+?)
            ON DUPLICATE KEY UPDATE payload=?, expires_at=UNIX_TIMESTAMP()+?',
            [$this->acquire($id), $data, $this->ttl, $data, $this->ttl]);
        return true;
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        if ($data !== '') {
            $this->run('UPDATE sessions SET expires_at=UNIX_TIMESTAMP()+? WHERE id_hash=UNHEX(?)',
                [$this->ttl, $this->acquire($id)]);
        }
        return true;
    }

    public function destroy(string $id): bool
    {
        $this->run('DELETE FROM sessions WHERE id_hash=UNHEX(?)', [$this->acquire($id)]);
        return $this->close();
    }

    public function gc(int $max_lifetime): int|false
    {
        return $this->run('DELETE FROM sessions WHERE expires_at<=UNIX_TIMESTAMP() LIMIT 500', [])->rowCount();
    }
}
