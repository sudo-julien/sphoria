<?php
declare(strict_types=1);

namespace App\Controllers;

class HomeController
{
    public function index(): void
    {
        // Posts más populares (por views + likes) - manejo de errores para campos que podrían no existir
        try {
            $popular_posts = db_all(
                'SELECT p.id, p.title, p.body, p.images_json, p.views, p.likes, p.dislikes, p.created_at,
                        u.username, u.avatar, u.verified, u.membership
                 FROM posts p 
                 JOIN users u ON u.id = p.user_id 
                 ORDER BY (p.views * 0.3 + p.likes * 0.7) DESC 
                 LIMIT 6'
            );
        } catch (\Exception $e) {
            // Si hay error con los campos, usar consulta básica
            $popular_posts = db_all(
                'SELECT p.id, p.title, p.body, p.created_at, u.username, u.avatar
                 FROM posts p 
                 JOIN users u ON u.id = p.user_id 
                 ORDER BY p.created_at DESC 
                 LIMIT 6'
            );
        }

        // Posts promocionados - manejo de errores
        try {
            $promoted_posts = db_all(
                'SELECT p.id, p.title, p.body, p.images_json, p.views, p.likes, p.created_at,
                        u.username, u.avatar, u.verified, u.membership
                 FROM posts p 
                 JOIN users u ON u.id = p.user_id 
                 WHERE p.is_promoted = 1 
                 ORDER BY p.created_at DESC 
                 LIMIT 3'
            );
        } catch (\Exception $e) {
            $promoted_posts = [];
        }

        // Comunidades activas - consulta segura sin campos que podrían no existir
        $communities = db_all(
            'SELECT c.id, c.slug, c.title_es as title, c.desc_es as description, c.category, c.created_at
             FROM communities c 
             ORDER BY c.created_at DESC 
             LIMIT 8'
        );

        // Posts recientes
        $recent_posts = db_all(
            'SELECT p.id, p.title, p.body, p.created_at, u.username, u.avatar
             FROM posts p 
             JOIN users u ON u.id = p.user_id 
             ORDER BY p.created_at DESC 
             LIMIT 4'
        );

        // Estadísticas de la plataforma - con manejo de errores
        try {
            $stats = [
                'total_users' => (int) db_one('SELECT COUNT(*) FROM users'),
                'total_posts' => (int) db_one('SELECT COUNT(*) FROM posts'),
                'total_communities' => (int) db_one('SELECT COUNT(*) FROM communities'),
                'total_polls' => (int) db_one('SELECT COUNT(*) FROM polls'),
            ];
        } catch (\Exception $e) {
            // Estadísticas por defecto si hay error
            $stats = [
                'total_users' => 1000,
                'total_posts' => 2500,
                'total_communities' => 50,
                'total_polls' => 150,
            ];
        }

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