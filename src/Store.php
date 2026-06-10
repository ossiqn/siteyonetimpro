<?php

namespace App;

use PDO;

class Store
{
    private PDO $db;
    private array $created = [];

    private const TABLES = [
        'users', 'settings', 'sites', 'units', 'dues', 'expenses',
        'announcements', 'tickets', 'payments', 'accruals', 'activity',
        'mail_log', 'sms_log', 'leases', 'lease_payments', 'decisions',
        'assets', 'budgets',
    ];

    private const SITE_SCOPED = [
        'units', 'dues', 'expenses', 'announcements', 'tickets', 'payments', 'accruals',
        'leases', 'lease_payments', 'decisions', 'assets', 'budgets',
    ];

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    private function safe(string $name): string
    {
        if (!preg_match('/^[a-z_]+$/', $name)) {
            throw new \RuntimeException('Gecersiz tablo adi: ' . $name);
        }
        return $name;
    }

    private function ensureTable(string $name): void
    {
        $name = $this->safe($name);
        if (isset($this->created[$name])) {
            return;
        }
        $this->db->exec(
            "CREATE TABLE IF NOT EXISTS `$name` (
                id INT AUTO_INCREMENT PRIMARY KEY,
                site_id INT NOT NULL DEFAULT 0,
                data LONGTEXT NOT NULL,
                INDEX idx_site (site_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
        $this->created[$name] = true;
    }

    private function q(string $name): string
    {
        return "`$name`";
    }

    private function scoped(string $name): bool
    {
        return in_array($name, self::SITE_SCOPED, true) && App::multiSite();
    }

    private function decode(array $r): array
    {
        $row = json_decode($r['data'] ?? '[]', true);
        if (!is_array($row)) {
            $row = [];
        }
        $row['id'] = (int) $r['id'];
        if ((int) ($r['site_id'] ?? 0) !== 0) {
            $row['site_id'] = (int) $r['site_id'];
        }
        return $row;
    }

    public function raw(string $name): array
    {
        $this->ensureTable($name);
        $t = $this->q($name);
        $stmt = $this->db->query("SELECT id, site_id, data FROM $t ORDER BY id");
        return array_map(fn ($r) => $this->decode($r), $stmt->fetchAll());
    }

    public function all(string $name): array
    {
        $this->ensureTable($name);
        $t = $this->q($name);
        if ($this->scoped($name)) {
            $stmt = $this->db->prepare("SELECT id, site_id, data FROM $t WHERE site_id = ? ORDER BY id");
            $stmt->execute([App::currentSiteId()]);
        } else {
            $stmt = $this->db->query("SELECT id, site_id, data FROM $t ORDER BY id");
        }
        return array_map(fn ($r) => $this->decode($r), $stmt->fetchAll());
    }

    public function find(string $name, $id): ?array
    {
        $this->ensureTable($name);
        $t = $this->q($name);
        $stmt = $this->db->prepare("SELECT id, site_id, data FROM $t WHERE id = ?");
        $stmt->execute([(int) $id]);
        $r = $stmt->fetch();
        if (!$r) {
            return null;
        }
        if ($this->scoped($name) && (int) $r['site_id'] !== App::currentSiteId()) {
            return null;
        }
        return $this->decode($r);
    }

    public function where(string $name, callable $fn): array
    {
        return array_values(array_filter($this->all($name), $fn));
    }

    public function first(string $name, callable $fn): ?array
    {
        foreach ($this->all($name) as $row) {
            if ($fn($row)) {
                return $row;
            }
        }
        return null;
    }

    private function rowSiteId(string $name, array $row): int
    {
        if ($this->scoped($name)) {
            return App::currentSiteId();
        }
        return (int) ($row['site_id'] ?? 0);
    }

    public function insert(string $name, array $row): array
    {
        $this->ensureTable($name);
        $t = $this->q($name);
        $siteId = $this->rowSiteId($name, $row);
        unset($row['id'], $row['site_id']);
        $stmt = $this->db->prepare("INSERT INTO $t (site_id, data) VALUES (?, ?)");
        $stmt->execute([$siteId, $this->encode($row)]);
        $row['id'] = (int) $this->db->lastInsertId();
        if ($siteId !== 0) {
            $row['site_id'] = $siteId;
        }
        return $row;
    }

    public function update(string $name, $id, array $patch): ?array
    {
        $existing = $this->find($name, $id);
        if ($existing === null) {
            return null;
        }
        $merged = array_merge($existing, $patch);
        $store = $merged;
        unset($store['id'], $store['site_id']);
        $t = $this->q($name);
        $stmt = $this->db->prepare("UPDATE $t SET data = ? WHERE id = ?");
        $stmt->execute([$this->encode($store), (int) $id]);
        return $merged;
    }

    public function delete(string $name, $id): void
    {
        $this->ensureTable($name);
        if ($this->scoped($name) && $this->find($name, $id) === null) {
            return;
        }
        $t = $this->q($name);
        $stmt = $this->db->prepare("DELETE FROM $t WHERE id = ?");
        $stmt->execute([(int) $id]);
    }

    public function save(string $name, array $rows): void
    {
        $this->ensureTable($name);
        $t = $this->q($name);
        if ($this->scoped($name)) {
            $sid = App::currentSiteId();
            $stmt = $this->db->prepare("DELETE FROM $t WHERE site_id = ?");
            $stmt->execute([$sid]);
            foreach ($rows as $row) {
                unset($row['id'], $row['site_id']);
                $ins = $this->db->prepare("INSERT INTO $t (site_id, data) VALUES (?, ?)");
                $ins->execute([$sid, $this->encode($row)]);
            }
            return;
        }
        $this->writeRawPublic($name, $rows);
    }

    public function writeRawPublic(string $name, array $rows): void
    {
        $this->ensureTable($name);
        $t = $this->q($name);
        $this->db->exec("DELETE FROM $t");
        $ins = $this->db->prepare("INSERT INTO $t (site_id, data) VALUES (?, ?)");
        foreach ($rows as $row) {
            $sid = (int) ($row['site_id'] ?? 0);
            $store = $row;
            unset($store['id'], $store['site_id']);
            $ins->execute([$sid, $this->encode($store)]);
        }
    }

    private function encode(array $row): string
    {
        return json_encode($row, JSON_UNESCAPED_UNICODE);
    }

    public function adoptSite(string $name, int $siteId): void
    {
        $this->ensureTable($name);
        $t = $this->q($name);
        $stmt = $this->db->prepare("UPDATE $t SET site_id = ? WHERE site_id = 0");
        $stmt->execute([$siteId]);
    }

    public function writeRowPreservingId(string $name, array $row): void
    {
        $this->ensureTable($name);
        $t = $this->q($name);
        $id = (int) ($row['id'] ?? 0);
        $sid = (int) ($row['site_id'] ?? 0);
        $store = $row;
        unset($store['id'], $store['site_id']);
        if ($id > 0) {
            $stmt = $this->db->prepare("INSERT INTO $t (id, site_id, data) VALUES (?, ?, ?)");
            $stmt->execute([$id, $sid, $this->encode($store)]);
        } else {
            $stmt = $this->db->prepare("INSERT INTO $t (site_id, data) VALUES (?, ?)");
            $stmt->execute([$sid, $this->encode($store)]);
        }
    }
}
