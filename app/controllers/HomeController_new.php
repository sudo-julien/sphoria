<?php
declare(strict_types=1);

namespace App\Controllers;

class HomeController
{
    public function index(): void
    {
        // Posts más populares (por views + likes)
        $popular_posts = db_all(
            'SELECT p.id, p.title, p.body, p.images_json, p.views, p.likes, p.dislikes, p.created_at,
                    u.username, u.avatar, u.verified, u.membership
             FROM posts p 
             JOIN users u ON u.id = p.user_id 
             WHERE p.status = "active" 
             ORDER BY (p.views * 0.3 + p.likes * 0.7) DESC 
             LIMIT 6'
        );

        // Posts con promoción/ads
        $promoted_posts = db_all(
            'SELECT p.id, p.title, p.body, p.images_json, p.views, p.likes, p.created_at,
                    u.username, u.avatar, u.verified, u.membership
             FROM posts p 
             JOIN users u ON u.id = p.user_id 
             WHERE p.status = "active" AND p.is_promoted = 1 
             ORDER BY p.created_at DESC 
             LIMIT 3'
        );

        // Comunidades activas
        $communities = db_all(
            'SELECT c.id, c.slug, c.title_es as title, c.desc_es as description, c.category, c.members_count
             FROM communities c 
             WHERE c.status = "active" 
             ORDER BY c.members_count DESC 
             LIMIT 8'
        );

        // Posts recientes para rellenar
        $recent_posts = db_all(
            'SELECT p.id, p.title, p.body, p.views, p.likes, p.created_at,
                    u.username, u.avatar, u.verified
             FROM posts p 
             JOIN users u ON u.id = p.user_id 
             WHERE p.status = "active" 
             ORDER BY p.created_at DESC 
             LIMIT 4'
        );

        // Estadísticas de la plataforma
        $stats = [
            'total_users' => (int) db_one('SELECT COUNT(*) FROM users'),
            'total_posts' => (int) db_one('SELECT COUNT(*) FROM posts WHERE status = "active"'),
            'total_communities' => (int) db_one('SELECT COUNT(*) FROM communities WHERE status = "active"'),
            'total_polls' => (int) db_one('SELECT COUNT(*) FROM polls WHERE status != "cancelled"'),
        ];

        $data = [
            'title' => 'Sphoria - Plataforma Social Cripto',
            'user' => current_user(),
            'popular_posts' => $popular_posts,
            'promoted_posts' => $promoted_posts, 
            'communities' => $communities,
            'recent_posts' => $recent_posts,
            'stats' => $stats,
        ];

        echo view('home/index', $data);
    }
}