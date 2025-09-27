<?php
declare(strict_types=1);

namespace App\Controllers;

class AdController
{
    /** MIME permitidos para creatividades */
    private array $imgMimes = ['image/jpeg','image/png','image/webp','image/gif'];

    /**
     * GET /ads
     * Panel del usuario: lista anuncios del perfil y de sus comunidades (owner/moderator).
     * Filtros: ?placement=profile|community&community_id={id}
     */
    public function index()
    {
        auth_require();
        [$page, $per, $offset, $limit] = paginate(20);
        $meId = auth_user_id();

        $placement = ($_GET['placement'] ?? '') === 'community' ? 'community' : 'profile';
        $communityFilter = isset($_GET['community_id']) && ctype_digit((string)$_GET['community_id']) ? (int)$_GET['community_id'] : null;

        $communityIds = $this->myCommunityIds($meId); // owner o moderator

        if ($placement === 'profile') {
            $rows = db_all(
                'SELECT id, owner_id, placement, image, url, active
                   FROM ads
                  WHERE placement="profile" AND owner_id = ?
                  ORDER BY active DESC, id DESC
                  LIMIT ? OFFSET ?',
                [$meId, $limit, $offset]
            );
        } else {
            $params = [];
            $where = ['placement="community"'];
            if ($communityFilter && in_array($communityFilter, $communityIds, true)) {
                $where[] = 'owner_id = ?';
                $params[] = $communityFilter;
            } else {
                if (empty($communityIds)) {
                    $rows = [];
                    return view('ads/index.php', [
                        'title' => 'Mis anuncios',
                        'rows'  => $rows,
                        'placement' => $placement,
                        'communities' => $this->myCommunities($meId),
                        'page' => $page, 'per' => $per,
                    ]);
                }
                [$in, $inParams] = db_in($communityIds);
                $where[] = "owner_id IN $in";
                $params = array_merge($params, $inParams);
            }

            $rows = db_all(
                'SELECT id, owner_id, placement, image, url, active
                   FROM ads
                  WHERE ' . implode(' AND ', $where) . '
                  ORDER BY active DESC, id DESC
                  LIMIT ? OFFSET ?',
                array_merge($params, [$limit, $offset])
            );

            // anexa metadatos de comunidad para render
            foreach ($rows as &$r) {
                $c = db_row('SELECT id, slug, title_es AS title FROM communities WHERE id=?', [(int)$r['owner_id']]);
                $r['community'] = $c ?: null;
            }
        }

        return view('ads/index.php', [
            'title' => 'Mis anuncios',
            'rows'  => $rows,
            'placement' => $placement,
            'communities' => $this->myCommunities($meId),
            'page' => $page, 'per' => $per,
        ]);
    }

    /* ===================== CREAR: PERFIL ===================== */

    /** GET /ads/profile/create */
    public function createProfile()
    {
        auth_require();
        return view('ads/create_profile.php', [
            'title' => 'Nuevo anuncio (perfil)',
        ]);
    }

    /** POST /ads/profile */
    public function storeProfile()
    {
        auth_require();
        csrf_require_post();

        $meId = auth_user_id();
        [$imagePath, $url] = $this->validateAndUploadAd();

        db_exec(
            'INSERT INTO ads (owner_id, placement, image, url, active) VALUES (?, "profile", ?, ?, 0)',
            [$meId, $imagePath, $url]
        );

        flash('success', 'Anuncio creado. Quedará visible cuando sea aprobado.');
        return redirect('/ads?placement=profile');
    }

    /* ===================== CREAR: COMUNIDAD ===================== */

    /** GET /ads/community/{communityId}/create */
    public function createCommunity(int $communityId)
    {
        auth_require();
        $this->authorizeCommunityAdmin($communityId);

        $c = db_row('SELECT id, slug, title_es AS title FROM communities WHERE id=?', [$communityId]);
        if (!$c) abort(404);

        return view('ads/create_community.php', [
            'title' => 'Nuevo anuncio (comunidad)',
            'community' => $c,
        ]);
    }

    /** POST /ads/community/{communityId} */
    public function storeCommunity(int $communityId)
    {
        auth_require();
        csrf_require_post();
        $this->authorizeCommunityAdmin($communityId);

        [$imagePath, $url] = $this->validateAndUploadAd();

        db_exec(
            'INSERT INTO ads (owner_id, placement, image, url, active) VALUES (?, "community", ?, ?, 0)',
            [$communityId, $imagePath, $url]
        );

        flash('success', 'Anuncio creado. Quedará visible cuando sea aprobado.');
        return redirect('/ads?placement=community&community_id=' . $communityId);
    }

    /* ===================== EDITAR / ACTUALIZAR ===================== */

    /** GET /ads/{id}/edit */
    public function edit(int $id)
    {
        auth_require();
        $ad = $this->findMyAdOrFail($id);

        $community = null;
        if ($ad['placement'] === 'community') {
            $community = db_row('SELECT id, slug, title_es AS title FROM communities WHERE id=?', [(int)$ad['owner_id']]);
        }

        return view('ads/edit.php', [
            'title' => 'Editar anuncio',
            'ad'    => $ad,
            'community' => $community,
        ]);
    }

    /** POST /ads/{id}/update */
    public function update(int $id)
    {
        auth_require();
        csrf_require_post();

        $ad = $this->findMyAdOrFail($id);

        $url = trim($_POST['url'] ?? $ad['url']);
        if (!$this->isValidUrl($url)) {
            flash('error', 'URL inválida.');
            return redirect('/ads/' . $id . '/edit');
        }

        // Imagen opcionalmente reemplazada
        $imagePath = $ad['image'];
        if (!empty($_FILES['image']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $imagePath = $this->uploadOne($_FILES['image'], PUBLIC_PATH . '/uploads/ads');
        }

        db_exec('UPDATE ads SET image=?, url=?, active=0 WHERE id=?', [$imagePath, $url, $ad['id']]);
        flash('success', 'Anuncio actualizado. Requiere nueva aprobación.');
        return redirect('/ads' . ($ad['placement'] === 'community' ? '?placement=community' : '?placement=profile'));
    }

    /* ===================== PAUSAR / BORRAR ===================== */

    /**
     * POST /ads/{id}/pause
     * Dueño puede pausar su anuncio (active=0). Reactivarlo requiere aprobación admin.
     */
    public function pause(int $id)
    {
        auth_require();
        csrf_require_post();

        $ad = $this->findMyAdOrFail($id);
        if ((int)$ad['active'] === 0) {
            return $this->jsonOrBack(['ok'=>true, 'msg'=>'Ya estaba en pausa.']);
        }

        db_exec('UPDATE ads SET active=0 WHERE id=?', [$ad['id']]);
        return $this->jsonOrBack(['ok'=>true, 'msg'=>'Anuncio pausado.']);
    }

    /** POST /ads/{id}/delete */
    public function destroy(int $id)
    {
        auth_require();
        csrf_require_post();

        $ad = $this->findMyAdOrFail($id);
        db_exec('DELETE FROM ads WHERE id=?', [$ad['id']]);

        flash('success', 'Anuncio eliminado.');
        return redirect('/ads' . ($ad['placement'] === 'community' ? '?placement=community' : '?placement=profile'));
    }

    /* ===================== STATS BÁSICAS ===================== */

    /**
     * GET /ads/{id}/stats
     * Muestra impresiones totales y por día (últimos 14 días) + estimado de recompensa simulada.
     */
    public function stats(int $id)
    {
        auth_require();
        $ad = $this->findMyAdOrFail($id);

        $total = (int) db_one('SELECT COUNT(*) FROM ad_impressions WHERE ad_id=?', [$ad['id']]);

        $byDay = db_all(
            'SELECT DATE(created_at) d, COUNT(*) c
               FROM ad_impressions
              WHERE ad_id=? AND created_at >= (UTC_TIMESTAMP() - INTERVAL 14 DAY)
              GROUP BY d ORDER BY d ASC',
            [$ad['id']]
        );

        $rate = (float)(config('plans.ad_rewards.rate_per_1000') ?? 10.0); // 10 KOS / 1000 impresiones
        $estimate = round(($total / 1000) * $rate, 4);

        return view('ads/stats.php', [
            'title' => 'Estadísticas de anuncio',
            'ad'    => $ad,
            'total' => $total,
            'byDay' => $byDay,
            'estimate_kos' => $estimate,
            'rate_kos_per_1000' => $rate,
        ]);
    }

    /* ===================== TRACK IMPRESIÓN ===================== */

    /**
     * GET /ads/{id}/track
     * Endpoint ligero para registrar una impresión **única por usuario/IP** en ventana de 30 min.
     * Devuelve 204 No Content (ideal para fetch() o <img src> 1x1).
     */
    public function trackImpression(int $id)
    {
        // No requiere auth; cuenta por user si está logueado, o por IP hash si no.
        $ad = db_row('SELECT id FROM ads WHERE id=? AND active=1', [$id]);
        if (!$ad) {
            http_response_code(204); // silencioso
            exit;
        }

        $userId = auth_user_id();
        $ipHash = ip_hash();

        $exists = (int) db_one(
            'SELECT COUNT(*) FROM ad_impressions
              WHERE ad_id=? AND ( (user_id IS NOT NULL AND user_id = ?) OR (user_id IS NULL AND ip_hash = ?) )
                AND created_at >= (UTC_TIMESTAMP() - INTERVAL 30 MINUTE)',
            [$ad['id'], $userId ?? 0, $ipHash]
        );

        if ($exists === 0) {
            db_exec('INSERT INTO ad_impressions (ad_id, user_id, ip_hash, created_at) VALUES (?, ?, ?, UTC_TIMESTAMP())',
                [$ad['id'], $userId, $userId ? null : $ipHash]
            );
        }

        // 1x1 transparente opcional: si prefieres imagen real, cambia cabeceras.
        http_response_code(204);
        exit;
    }

    /* ===================== HELPERS ===================== */

    /** Devuelve el anuncio si pertenece al usuario o a una comunidad que administra; si no, 403/404. */
    private function findMyAdOrFail(int $id): array
    {
        $ad = db_row('SELECT id, owner_id, placement, image, url, active FROM ads WHERE id=?', [$id]);
        if (!$ad) abort(404);

        $me = current_user();
        if ($me['role'] === 'admin') return $ad;

        if ($ad['placement'] === 'profile') {
            if ((int)$ad['owner_id'] !== (int)$me['id']) abort(403);
        } else { // community
            $this->authorizeCommunityAdmin((int)$ad['owner_id']); // owner_id = community_id
        }
        return $ad;
    }

    /** Valida URL e imagen y sube al directorio /public/uploads/ads; devuelve [pathRel, url]. */
    private function validateAndUploadAd(): array
    {
        $url = trim($_POST['url'] ?? '');
        if (!$this->isValidUrl($url)) {
            flash('error', 'URL inválida.');
            $this->back('/ads');
        }

        if (empty($_FILES['image']) || ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            flash('error', 'Debes subir una imagen.');
            $this->back('/ads');
        }

        $pathRel = $this->uploadOne($_FILES['image'], PUBLIC_PATH . '/uploads/ads');

        return [$pathRel, $url];
    }

    /** Sube un archivo (una sola imagen) con validación fuerte de MIME y tamaño (hasta 5 MB). Devuelve ruta relativa pública. */
    private function uploadOne(array $file, string $destDir): string
    {
        ensure_dir($destDir);
        $rel = upload_move_validated($file, $destDir, $this->imgMimes, 5 /* MB */);
        return '/uploads/ads/' . basename($rel);
    }

    /** Autorización: owner o moderator de la comunidad, o admin global. */
    private function authorizeCommunityAdmin(int $communityId): void
    {
        $me = current_user();
        if (!$me) abort(403);
        if ($me['role'] === 'admin') return;

        $owner = (int) db_one('SELECT owner_id FROM communities WHERE id=?', [$communityId]);
        if ($owner === (int)$me['id']) return;

        $role = db_one('SELECT role FROM community_admins WHERE community_id=? AND user_id=?', [$communityId, $me['id']]);
        if (!$role) abort(403, 'No eres admin de esta comunidad.');
    }

    /** IDs de comunidades donde el usuario es owner o moderator. */
    private function myCommunityIds(int $userId): array
    {
        $rows = db_all(
            'SELECT c.id
               FROM communities c
              WHERE c.owner_id = ?
              UNION
             SELECT ca.community_id AS id
               FROM community_admins ca
              WHERE ca.user_id = ?',
            [$userId, $userId]
        );
        return array_map(fn($r) => (int)$r['id'], $rows ?: []);
    }

    /** Metadatos de comunidades (id, slug, title) donde el usuario administra. */
    private function myCommunities(int $userId): array
    {
        $ids = $this->myCommunityIds($userId);
        if (empty($ids)) return [];
        [$in, $p] = db_in($ids);
        return db_all("SELECT id, slug, title_es AS title FROM communities WHERE id IN $in ORDER BY title_es ASC", $p);
    }

    private function isValidUrl(string $u): bool
    {
        if ($u === '') return false;
        if (!preg_match('#^https?://#i', $u)) return false;
        return filter_var($u, FILTER_VALIDATE_URL) !== false;
    }

    private function back(string $fallback = '/ads'): void
    {
        $ref = $_SERVER['HTTP_REFERER'] ?? $fallback;
        $url = parse_url($ref);
        $safe = $ref && isset($url['path']) ? $url['path'] . (isset($url['query']) ? '?' . $url['query'] : '') : $fallback;
        redirect($safe); exit;
    }

    private function wantsJson(): bool
    {
        $h = $_SERVER['HTTP_ACCEPT'] ?? '';
        $xhr = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
        return str_contains($h, 'application/json') || strcasecmp($xhr, 'XMLHttpRequest') === 0;
    }

    private function jsonOrBack(array $payload)
    {
        if ($this->wantsJson()) return json($payload);
        if (($payload['ok'] ?? false) === true) flash('success', $payload['msg'] ?? 'Acción realizada.');
        else flash('error', $payload['error'] ?? 'No se pudo completar la acción.');
        $this->back('/ads');
    }
}
