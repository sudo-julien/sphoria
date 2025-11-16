<?php
// =====================================================
// CONFIGURACIÓN DE BASE DE DATOS PARA SPHORIA
// =====================================================
// Este archivo contiene la configuración de conexión a la base de datos
// Para uso en producción en sphereforum.com

return [
    'db' => [
        'driver' => 'mysql',
        'host' => 'localhost',
        'port' => '3306',
        'database' => 'u910345901_sphoria',
        'username' => 'u910345901_sphoria_user', // Ajusta según tu configuración
        'password' => '', // DEBES CONFIGURAR LA CONTRASEÑA REAL
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
        'options' => [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
        ]
    ]
];