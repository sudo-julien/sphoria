<?php
declare(strict_types=1);
/**
 * Sphoria – /app/config/mail.php
 *
 * Configuración de email. Por defecto SMTP (recomendado en Hostinger).
 * Usa variables de entorno; no pongas secretos en el repo.
 *
 * Dir de logs sugerido: /app/storage/logs (créalo si no existe).
 */

// Helper para leer variables de entorno con fallback y casteo básico
if (!function_exists('env_val')) {
    function env_val(string $key, $default = null) {
        $v = getenv($key);
        if ($v === false) return $default;
        if (is_string($v)) {
            $vl = strtolower($v);
            if (in_array($vl, ['true','false','on','off','yes','no'], true)) {
                return in_array($vl, ['true','on','yes'], true);
            }
            if (is_numeric($v)) {
                return (strpos($v, '.') !== false) ? (float)$v : (int)$v;
            }
        }
        return $v;
    }
}

$mail = [
    // Driver: smtp | sendmail | log | array (testing)
    'driver' => (string) env_val('MAIL_DRIVER', 'smtp'),

    // Dirección remitente por defecto
    'from' => [
        'address' => (string) env_val('MAIL_FROM', 'no-reply@tu-dominio.com'),
        'name'    => (string) env_val('MAIL_FROM_NAME', 'Sphoria'),
        'reply_to' => (string) env_val('MAIL_REPLY_TO', 'soporte@tu-dominio.com'),
        // Return-Path para rebotes (si tu proveedor lo permite)
        'return_path' => (string) env_val('MAIL_RETURN_PATH', 'bounce@tu-dominio.com'),
    ],

    // Config SMTP
    'smtp' => [
        'host' => (string) env_val('SMTP_HOST', 'smtp.tu-dominio.com'),
        'port' => (int) env_val('SMTP_PORT', 587), // 587 TLS, 465 SSL
        'username' => (string) env_val('SMTP_USER', ''),
        'password' => (string) env_val('SMTP_PASS', ''),
        'encryption' => (string) env_val('SMTP_ENCRYPTION', 'tls'), // tls | ssl | none
        'timeout' => (int) env_val('SMTP_TIMEOUT', 15), // segundos
        'auth' => (bool) env_val('SMTP_AUTH', true),
        // TLS peer verification; desactiva solo para debug local
        'verify_peer' => (bool) env_val('SMTP_VERIFY_PEER', true),
    ],

    // Config sendmail (alternativa)
    'sendmail' => [
        'path' => (string) env_val('SENDMAIL_PATH', '/usr/sbin/sendmail -bs'),
    ],

    // Logging / modo "simulado"
    'log' => [
        'enabled' => (bool) env_val('MAIL_LOG_ENABLED', true),
        'dir'     => (string) env_val('MAIL_LOG_DIR', realpath(__DIR__ . '/../../storage/logs') ?: (__DIR__ . '/../../storage/logs')),
        'file'    => (string) env_val('MAIL_LOG_FILE', 'mail.log'),
    ],

    // Limites básicos anti-spam (aplícalos en NotificationService)
    'rate_limit' => [
        'per_minute' => (int) env_val('MAIL_PER_MIN', 60),
        'per_hour'   => (int) env_val('MAIL_PER_HOUR', 500),
    ],

    // Cola de envío (opcional, Fase 1 puede ir sin cola)
    'queue' => [
        'enabled' => (bool) env_val('MAIL_QUEUE_ENABLED', false),
        'driver'  => (string) env_val('MAIL_QUEUE_DRIVER', 'db'), // db | redis
    ],

    // DKIM (opcional pero recomendado para deliverability)
    'dkim' => [
        'enabled' => (bool) env_val('MAIL_DKIM_ENABLED', false),
        'domain' => (string) env_val('MAIL_DKIM_DOMAIN', ''),
        'selector' => (string) env_val('MAIL_DKIM_SELECTOR', 'default'),
        'private_key_path' => (string) env_val('MAIL_DKIM_KEY', ''),
        'passphrase' => (string) env_val('MAIL_DKIM_PASSPHRASE', ''),
    ],

    // Adjuntos (límite y tipos permitidos)
    'attachments' => [
        'max_total_mb' => (int) env_val('MAIL_ATTACH_MAX_MB', 10),
        'allowed_mimes' => [
            'image/jpeg','image/png','image/webp','application/pdf','text/plain'
        ],
    ],

    // Plantillas (vistas)
    'templates' => [
        'path' => (string) env_val('MAIL_TEMPLATES_PATH', realpath(__DIR__ . '/../views/emails') ?: (__DIR__ . '/../views/emails')),
    ],

    // Feature flags de notificaciones
    'features' => [
        'email_recovery'        => (bool) env_val('MAIL_ENABLE_RECOVERY', true),
        'creator_decisions'     => (bool) env_val('MAIL_ENABLE_CREATOR_DECISION', true),
        'report_notifications'  => (bool) env_val('MAIL_ENABLE_REPORTS', true),
        'dm_instant_notice'     => (bool) env_val('MAIL_ENABLE_DM_INSTANT', true),
        'admin_alerts'          => (bool) env_val('MAIL_ENABLE_ADMIN_ALERTS', true),
    ],

    // Modo desarrollo: forzar envío a un correo seguro
    'dev' => [
        'force_to' => (string) env_val('MAIL_DEV_FORCE_TO', ''), // p.ej. tu-correo@dominio.com
        'allowed_domain' => (string) env_val('MAIL_DEV_ALLOWED_DOMAIN', ''), // p.ej. @tudominio.com
    ],
];

return $mail;
