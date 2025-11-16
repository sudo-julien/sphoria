<?php
// SCRIPT PARA CORREGIR TODOS LOS (int)$me['id'] y similares

$directories = [
    __DIR__ . '/app/controllers',
    __DIR__ . '/app/views',
    __DIR__ . '/app/models',
    __DIR__ . '/app/services'
];

$fixes = 0;
$files_processed = 0;

foreach ($directories as $dir) {
    if (!is_dir($dir)) continue;

    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));

    foreach ($iterator as $file) {
        if ($file->getExtension() !== 'php') continue;

        $filepath = $file->getRealPath();
        $content = file_get_contents($filepath);
        $original = $content;

        // Patrones a corregir
        $patterns = [
            // (int)$me['id'] -> $me['id']
            '/\(int\)\$me\[\'id\'\]/' => '$me[\'id\']',

            // (int)$user['id'] -> $user['id']
            '/\(int\)\$user\[\'id\'\]/' => '$user[\'id\']',

            // (int)($_SESSION['user_id']) -> $_SESSION['user_id']
            '/\(int\)\(\$_SESSION\[\'user_id\'\]\)/' => '$_SESSION[\'user_id\']',

            // (int)$_SESSION['user_id'] -> $_SESSION['user_id']
            '/\(int\)\$_SESSION\[\'user_id\'\]/' => '$_SESSION[\'user_id\']',

            // Patrones más generales para IDs de usuario
            '/\(int\)\$([a-zA-Z_][a-zA-Z0-9_]*)\[\'id\'\]/' => '$\1[\'id\']',
            '/\(int\)\$([a-zA-Z_][a-zA-Z0-9_]*)\[\'user_id\'\]/' => '$\1[\'user_id\']',
        ];

        foreach ($patterns as $pattern => $replacement) {
            $content = preg_replace($pattern, $replacement, $content);
        }

        if ($content !== $original) {
            file_put_contents($filepath, $content);
            echo "✅ Corregido: " . str_replace(__DIR__, '', $filepath) . "\n";
            $fixes++;
        }

        $files_processed++;
    }
}

echo "\n🎉 SCRIPT COMPLETADO\n";
echo "📁 Archivos procesados: $files_processed\n";
echo "🔧 Archivos corregidos: $fixes\n";

if ($fixes > 0) {
    echo "\n⚠️  IMPORTANTE: Revisa los cambios antes de usar en producción\n";
} else {
    echo "\n✨ No se encontraron problemas de casting de IDs\n";
}
?>