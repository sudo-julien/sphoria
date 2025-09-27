<?php
declare(strict_types=1);

/**
 * CoinSphere – User Model (Fase 1)
 *
 * Ubicación: /app/models/User.php
 *
 * Dependencias: requiere que se hayan cargado bootstrap.php, db.php y helpers.php
 * - helpers: config(), now_utc(), random_str(), slugify()
 * - db: db_row(), db_all(), db_one(), db_exec(), db_run()
 */

namespace App\Models;

use RuntimeException;

class User
{
    public int $id;
    public string $username;
    public string $wallet_address; // normalizada (lowercase, sin espacios)
    public ?string $pin_hash;      // hash argon2id/bcrypt – puede ser null si se migrara a SIWE only
    public ?string $email;
    public ?string $bio;
    public ?string $avatar;
    public array $links = [];
    public string $role = 'user'; // user|admin
    public string $membership = 'none'; // none|gold|diamond|platinum
    public bool $creator = false; // Content Creator aprobado
    public bool $verified = false; // check azul
    public int $strikes_count = 0;
    public ?string $last_post_at = null; // UTC
    public ?string $last_msg_at  = null; // UTC
    public string $created_at;
    public string $updated_at;

    /**
     * Construye el objeto desde una fila de BD.
     */
    public static function fromRow(array $row): self
    {
        $u = new self();
        $u->id             = (int)$row['id'];
        $u->username       = (string)$row['username'];
        $u->wallet_address = (string)$row['wallet_address'];
        $u->pin_hash       = $row['pin_hash'] !== null ? (string)$row['pin_hash'] : null;
        $u->email          = $row['email'] !== null ? (string)$row['email'] : null;
        $u->bio            = $row['bio'] !== null ? (string)$row['bio'] : null;
        $u->avatar         = $row['avatar'] !== null ? (string)$row['avatar'] : null;
        $u->links          = $row['links_json'] ? (json_decode((string)$row['links_json'], true) ?: []) : [];
        $u->role           = (string)($row['role'] ?? 'user');
        $u->membership     = (string)($row['membership'] ?? 'none');
        $u->creator        = (bool)$row['creator'];
        $u->verified       = (bool)$row['verified'];
        $u->strikes_count  = (int)$row['strikes_count'];
        $u->last_post_at   = $row['last_post_at'] !== null ? (string)$row['last_post_at'] : null;
        $u->last_msg_at    = $row['last_msg_at']  !== null ? (string)$row['last_msg_at']  : null;
        $u->created_at     = (string)$row['created_at'];
        $u->updated_at     = (string)$row['updated_at'];
        return $u;
    }

    /** =====================
     *  BÚSQUEDA / LECTURA
     *  ===================== */

    public static function find(int $id): ?self
    {
        $row = db_row('SELECT * FROM users WHERE id = ?', [$id]);
        return $row ? self::fromRow($row) : null;
    }

    public static function findByWallet(string $wallet): ?self
    {
        $wallet = self::normalizeWallet($wallet);
        $row = db_row('SELECT * FROM users WHERE wallet_address = ?', [$wallet]);
        return $row ? self::fromRow($row) : null;
    }

    public static function findByUsername(string $username): ?self
    {
        $row = db_row('SELECT * FROM users WHERE username = ?', [$username]);
        return $row ? self::fromRow($row) : null;
    }

    /** =====================
     *  CREACIÓN
     *  ===================== */

    /**
     * Crea usuario nuevo a partir de wallet. Si username ya existe, intenta con sufijos.
     * $pin_hash debe llegar ya hasheado (argon2id/bcrypt) por el flujo de auth.
     */
    public static function createFromWallet(string $wallet, ?string $pin_hash = null, ?string $email = null): self
    {
        $wallet = self::normalizeWallet($wallet);
        $baseUsername = self::defaultUsernameFromWallet($wallet);
        $username = self::ensureUniqueUsername($baseUsername);

        $now = now_utc();
        db_exec('INSERT INTO users (username, wallet_address, pin_hash, email, links_json, role, membership, creator, verified, strikes_count, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, "user", "none", 0, 0, 0, ?, ?)',
            [
                $username,
                $wallet,
                $pin_hash,
                $email,
                json_encode([]),
                $now,
                $now,
            ]
        );
        $id = (int)db_one('SELECT LAST_INSERT_ID()');
        $row = db_row('SELECT * FROM users WHERE id = ?', [$id]);
        if (!$row) {
            throw new RuntimeException('No se pudo crear el usuario.');
        }
        return self::fromRow($row);
    }

    /** =====================
     *  ACTUALIZACIÓN PERFIL
     *  ===================== */

    public function updateProfile(array $data): bool
    {
        $fields = [];
        $params = [];

        if (isset($data['username']) && $data['username'] !== $this->username) {
            $new = self::sanitizeUsername((string)$data['username']);
            $new = self::ensureUniqueUsername($new, $this->id);
            $fields[] = 'username = ?';
            $params[] = $new;
            $this->username = $new;
        }
        if (array_key_exists('bio', $data)) {
            $bio = $data['bio'] !== null ? trim((string)$data['bio']) : null;
            $fields[] = 'bio = ?';
            $params[] = $bio;
            $this->bio = $bio;
        }
        if (array_key_exists('avatar', $data)) {
            $avatar = $data['avatar'] !== null ? (string)$data['avatar'] : null;
            $fields[] = 'avatar = ?';
            $params[] = $avatar;
            $this->avatar = $avatar;
        }
        if (array_key_exists('links', $data)) {
            $links = is_array($data['links']) ? $data['links'] : [];
            $fields[] = 'links_json = ?';
            $params[] = json_encode($links);
            $this->links = $links;
        }
        if (array_key_exists('email', $data)) {
            $email = $data['email'] !== null ? trim((string)$data['email']) : null;
            $fields[] = 'email = ?';
            $params[] = $email;
            $this->email = $email;
        }

        if (!$fields) return true; // nada que actualizar

        $fields[] = 'updated_at = ?';
        $params[] = now_utc();
        $params[] = $this->id;

        $sql = 'UPDATE users SET '.implode(', ', $fields).' WHERE id = ?';
        db_exec($sql, $params);
        return true;
    }

    public function setMembership(string $plan): void
    {
        $plan = strtolower($plan);
        $valid = ['none','gold','diamond','platinum'];
        if (!in_array($plan, $valid, true)) {
            throw new RuntimeException('Plan de membresía inválido.');
        }
        db_exec('UPDATE users SET membership = ?, updated_at = ? WHERE id = ?', [$plan, now_utc(), $this->id]);
        $this->membership = $plan;
    }

    public function setRole(string $role): void
    {
        $role = strtolower($role);
        if (!in_array($role, ['user','admin'], true)) {
            throw new RuntimeException('Rol inválido.');
        }
        db_exec('UPDATE users SET role = ?, updated_at = ? WHERE id = ?', [$role, now_utc(), $this->id]);
        $this->role = $role;
    }

    public function setCreator(bool $approved): void
    {
        db_exec('UPDATE users SET creator = ?, updated_at = ? WHERE id = ?', [$approved ? 1 : 0, now_utc(), $this->id]);
        $this->creator = $approved;
    }

    public function setVerified(bool $value): void
    {
        db_exec('UPDATE users SET verified = ?, updated_at = ? WHERE id = ?', [$value ? 1 : 0, now_utc(), $this->id]);
        $this->verified = $value;
    }

    public function incrementStrikes(int $by = 1): void
    {
        $this->strikes_count += $by;
        db_exec('UPDATE users SET strikes_count = ?, updated_at = ? WHERE id = ?', [$this->strikes_count, now_utc(), $this->id]);
    }

    /** =====================
     *  COOL DOWNS (posteos / DM)
     *  ===================== */

    public function canPostNow(): bool
    {
        $cooldown = $this->getCooldownSeconds('post');
        if ($cooldown <= 0) return true;
        if ($this->last_post_at === null) return true;
        return (time() - strtotime($this->last_post_at)) >= $cooldown;
    }

    public function markPosted(): void
    {
        $now = now_utc();
        db_exec('UPDATE users SET last_post_at = ?, updated_at = ? WHERE id = ?', [$now, $now, $this->id]);
        $this->last_post_at = $now;
    }

    public function canSendMessageNow(): bool
    {
        $cooldown = $this->getCooldownSeconds('dm');
        if ($cooldown <= 0) return true;
        if ($this->last_msg_at === null) return true;
        return (time() - strtotime($this->last_msg_at)) >= $cooldown;
    }

    public function markMessaged(): void
    {
        $now = now_utc();
        db_exec('UPDATE users SET last_msg_at = ?, updated_at = ? WHERE id = ?', [$now, $now, $this->id]);
        $this->last_msg_at = $now;
    }

    /**
     * Obtiene el cooldown según plan desde plans.php
     * @param 'post'|'dm' $type
     */
    public function getCooldownSeconds(string $type): int
    {
        $type = $type === 'dm' ? 'dm' : 'post';
        $plans = (array)config('plans.memberships');
        $plan  = $plans[$this->membership] ?? $plans['none'] ?? null;
        if (!$plan) return 0;
        $minutes = (int)($plan['cooldowns'][$type] ?? 0);
        return max(0, $minutes * 60);
    }

    /** =====================
     *  FOLLOW / UNFOLLOW (helpers)
     *  ===================== */

    public function follow(int $targetUserId): bool
    {
        if ($targetUserId === $this->id) return false;
        // Evitar duplicados
        $exists = db_one('SELECT 1 FROM follows WHERE follower_id = ? AND followed_id = ?', [$this->id, $targetUserId]);
        if ($exists) return true;
        db_exec('INSERT INTO follows (follower_id, followed_id, created_at) VALUES (?, ?, ?)', [$this->id, $targetUserId, now_utc()]);
        return true;
    }

    public function unfollow(int $targetUserId): bool
    {
        db_exec('DELETE FROM follows WHERE follower_id = ? AND followed_id = ?', [$this->id, $targetUserId]);
        return true;
    }

    public function isFollowing(int $targetUserId): bool
    {
        return (bool)db_one('SELECT 1 FROM follows WHERE follower_id = ? AND followed_id = ?', [$this->id, $targetUserId]);
    }

    public function followersCount(): int
    {
        return (int)db_one('SELECT COUNT(*) FROM follows WHERE followed_id = ?', [$this->id]);
    }

    public function followingCount(): int
    {
        return (int)db_one('SELECT COUNT(*) FROM follows WHERE follower_id = ?', [$this->id]);
    }

    public function postsCount(): int
    {
        return (int)db_one('SELECT COUNT(*) FROM posts WHERE user_id = ?', [$this->id]);
    }

    /** =====================
     *  UTILIDADES
     *  ===================== */

    public static function normalizeWallet(string $wallet): string
    {
        $w = strtolower(trim($wallet));
        // eliminar espacios internos accidentales
        $w = preg_replace('/\s+/', '', $w);
        return $w;
    }

    public static function defaultUsernameFromWallet(string $wallet): string
    {
        $prefix = 'user_'.substr($wallet, 0, 6);
        return self::sanitizeUsername($prefix);
    }

    public static function sanitizeUsername(string $value): string
    {
        $value = strtolower(trim($value));
        // permitir a-z, 0-9, _ y . ; convertir espacios/raros en _
        $value = preg_replace('/[^a-z0-9_.]+/i', '_', $value);
        $value = trim($value, '._');
        // longitud mínima/máxima
        if ($value === '') $value = 'user_'.substr(random_str(6), 0, 6);
        return substr($value, 0, 32);
    }

    public static function ensureUniqueUsername(string $base, ?int $excludeId = null): string
    {
        $u = $base;
        $i = 0;
        while (true) {
            if ($excludeId) {
                $row = db_row('SELECT id FROM users WHERE username = ? AND id <> ? LIMIT 1', [$u, $excludeId]);
            } else {
                $row = db_row('SELECT id FROM users WHERE username = ? LIMIT 1', [$u]);
            }
            if (!$row) return $u;
            $i++;
            $suffix = $i < 10 ? (string)$i : substr((string)$i, 0, 4);
            $u = substr($base, 0, max(1, 32 - 1 - strlen($suffix))).'_'.$suffix;
        }
    }

    public function toPublicArray(): array
    {
        return [
            'id'         => $this->id,
            'username'   => $this->username,
            'avatar'     => $this->avatar,
            'bio'        => $this->bio,
            'links'      => $this->links,
            'membership' => $this->membership,
            'creator'    => $this->creator,
            'verified'   => $this->verified,
            'stats'      => [
                'followers' => $this->followersCount(),
                'following' => $this->followingCount(),
                'posts'     => $this->postsCount(),
            ],
        ];
    }

    /** =====================
     *  PIN (opcional – usado por auth.php)
     *  ===================== */

    public function updatePinHash(?string $pinHash): void
    {
        db_exec('UPDATE users SET pin_hash = ?, updated_at = ? WHERE id = ?', [$pinHash, now_utc(), $this->id]);
        $this->pin_hash = $pinHash;
    }
}
