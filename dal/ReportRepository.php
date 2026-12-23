<?php

final class ReportRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    private function run(string $sql, array $args): PDOStatement
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($args);
        return $stmt;
    }

    // Lock the target even on their first report, when no report_state row exists.
    private function change(string $target, int $round, callable $action): void
    {
        $this->db->beginTransaction();
        try {
            $lock = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
            $name = $this->run('SELECT username FROM users WHERE username = ?' . $lock, [$target])->fetchColumn();
            if ($name === false) throw new DomainException('使用者不存在。');
            $state = $this->run('SELECT report_round, flagged FROM report_state WHERE username = ?', [$name])->fetch();
            if ($round !== (int)($state['report_round'] ?? 1)) {
                throw new DomainException('檢舉紀錄已重設，請重新整理頁面。');
            }
            if (!$state) {
                $this->run('INSERT INTO report_state (username) VALUES (?)', [$name]);
            }
            $action($name, !empty($state['flagged']));
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function report(string $actor, string $target, int $round, string $request): void
    {
        if (!preg_match('/^[a-f0-9]{32}$/D', $request)) throw new DomainException('請重新整理頁面。');
        $this->change($target, $round, function (string $name, bool $flagged) use ($actor, $request, $round) {
            $reporter = $this->run('SELECT username FROM users WHERE username = ?', [$actor])->fetchColumn();
            if ($reporter === false || $reporter === $name) throw new DomainException('無法檢舉自己。');
            if ($flagged) return;
            // Only collapse retries of one submission. A fresh form counts even for the same reporter.
            if ($this->run('SELECT 1 FROM user_reports WHERE target_user = ? AND request_id = ?',
                [$name, $request])->fetchColumn()) return;
            $this->run('INSERT INTO user_reports (target_user, request_id, reporter) VALUES (?, ?, ?)',
                [$name, $request, $reporter]);
            $count = (int)$this->run('SELECT COUNT(*) FROM user_reports WHERE target_user = ?', [$name])->fetchColumn();
            if ($count >= ($round === 1 ? 6 : 5)) {
                $this->run('UPDATE report_state SET flagged = 1 WHERE username = ?', [$name]);
            }
        });
    }

    public function reflect(string $actor, int $round, string $phrase): void
    {
        if ($phrase !== '我錯了') throw new DomainException('請完整輸入「我錯了」，不要加空格或標點。');
        $this->change($actor, $round, function (string $name, bool $flagged) {
            if (!$flagged) throw new DomainException('目前沒有需要移除的標籤。');
            $this->run('DELETE FROM user_reports WHERE target_user = ?', [$name]);
            $this->run('UPDATE report_state SET flagged = 0, report_round = report_round + 1 WHERE username = ?', [$name]);
        });
    }
}
