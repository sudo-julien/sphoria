<?php
// servidor_debug.php - Diagnóstico completo para resolver el error 404

header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🚨 Debug Servidor - sphereforum.com</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 1200px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .status { padding: 10px; margin: 5px 0; border-radius: 4px; font-weight: bold; }
        .ok { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .warning { background: #fff3cd; color: #856404; border: 1px solid #ffeaa7; }
        .info { background: #cce7ff; color: #004085; border: 1px solid #99d5ff; }
        pre { background: #f8f9fa; padding: 15px; border-radius: 5px; overflow-x: auto; border: 1px solid #e9ecef; }
        .section { margin: 25px 0; border: 1px solid #dee2e6; border-radius: 5px; overflow: hidden; }
        .section-header { background: #007bff; color: white; padding: 12px 15px; margin: 0; font-size: 18px; }
        .section-body { padding: 15px; }
        .file-info { background: #f8f9fa; padding: 8px; margin: 5px 0; border-radius: 3px; border-left: 4px solid #007bff; }
        .code-block { background: #282c34; color: #abb2bf; padding: 15px; border-radius: 5px; overflow-x: auto; font-family: 'Courier New', monospace; }
        .highlight { background: yellow; padding: 2px 4px; border-radius: 3px; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        th, td { border: 1px solid #dee2e6; padding: 8px; text-align: left; }
        th { background: #f8f9fa; font-weight: bold; }
        .action-needed { background: #dc3545; color: white; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .success { background: #28a745; color: white; padding: 15px; border-radius: 5px; margin: 10px 0; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🚨 Debug Servidor - sphereforum.com</h1>
        <div class="info">
            <strong>URL actual:</strong> <?= $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'] ?><br>
            <strong>Fecha:</strong> <?= date('Y-m-d H:i:s') ?><br>
            <strong>IP:</strong> <?= $_SERVER['REMOTE_ADDR'] ?? 'N/A' ?>
        </div>

        <!-- SECCIÓN 1: DIAGNÓSTICO CRÍTICO -->
        <div class="section">
            <h2 class="section-header">🔍 Diagnóstico Crítico</h2>
            <div class="section-body">
                <?php
                $critical_issues = [];
                $warnings = [];
                $success = [];

                // Verificar .htaccess
                if (file_exists('.htaccess')) {
                    $htaccess_content = file_get_contents('.htaccess');
                    if (strpos($htaccess_content, 'RewriteEngine On') !== false) {
                        $success[] = "✅ .htaccess existe y tiene RewriteEngine On";
                    } else {
                        $critical_issues[] = "❌ .htaccess existe pero no tiene RewriteEngine On";
                    }
                } else {
                    $critical_issues[] = "❌ .htaccess NO EXISTE";
                }

                // Verificar index.php raíz
                if (file_exists('index.php')) {
                    $index_content = file_get_contents('index.php');
                    if (strpos($index_content, 'bootstrap.php') !== false) {
                        $success[] = "✅ index.php en raíz existe y carga bootstrap";
                    } else {
                        $warnings[] = "⚠️ index.php existe pero no parece cargar bootstrap";
                    }
                } else {
                    $critical_issues[] = "❌ index.php NO EXISTE en la raíz";
                }

                // Verificar public/index.php (debería NO existir)
                if (file_exists('public/index.php')) {
                    $critical_issues[] = "❌ public/index.php EXISTE (debería eliminarse)";
                } else {
                    $success[] = "✅ public/index.php no existe (correcto)";
                }

                // Verificar router.php
                if (file_exists('app/core/router.php')) {
                    $router_content = file_get_contents('app/core/router.php');
                    if (strpos($router_content, 'route_clean_path') !== false) {
                        $success[] = "✅ router.php existe con función route_clean_path";
                    } else {
                        $critical_issues[] = "❌ router.php existe pero no tiene route_clean_path";
                    }
                } else {
                    $critical_issues[] = "❌ app/core/router.php NO EXISTE";
                }

                // Mostrar resultados
                foreach ($critical_issues as $issue) {
                    echo "<div class='error'>$issue</div>";
                }
                foreach ($warnings as $warning) {
                    echo "<div class='warning'>$warning</div>";
                }
                foreach ($success as $good) {
                    echo "<div class='ok'>$good</div>";
                }

                if (!empty($critical_issues)) {
                    echo "<div class='action-needed'>";
                    echo "<strong>🚨 ACCIÓN REQUERIDA:</strong><br>";
                    echo "Hay " . count($critical_issues) . " problemas críticos que deben solucionarse.<br>";
                    echo "Sigue las instrucciones en INSTRUCCIONES_SERVIDOR.md";
                    echo "</div>";
                } else if (empty($warnings)) {
                    echo "<div class='success'>";
                    echo "<strong>🎉 ¡CONFIGURACIÓN CORRECTA!</strong><br>";
                    echo "Todos los archivos están en su lugar. Si aún hay errores, puede ser caché del servidor.";
                    echo "</div>";
                }
                ?>
            </div>
        </div>

        <!-- SECCIÓN 2: CONTENIDO DE ARCHIVOS -->
        <div class="section">
            <h2 class="section-header">📄 Contenido de Archivos Críticos</h2>
            <div class="section-body">
                
                <h3>🔧 .htaccess actual:</h3>
                <?php if (file_exists('.htaccess')): ?>
                    <pre class="code-block"><?= htmlspecialchars(file_get_contents('.htaccess')) ?></pre>
                <?php else: ?>
                    <div class="error">❌ Archivo .htaccess no encontrado</div>
                <?php endif; ?>

                <h3>📄 index.php actual (primeras 50 líneas):</h3>
                <?php if (file_exists('index.php')): ?>
                    <pre class="code-block"><?php
                    $lines = file('index.php');
                    echo htmlspecialchars(implode('', array_slice($lines, 0, 50)));
                    if (count($lines) > 50) echo "\n... (archivo truncado - total: " . count($lines) . " líneas)";
                    ?></pre>
                <?php else: ?>
                    <div class="error">❌ Archivo index.php no encontrado</div>
                <?php endif; ?>

                <h3>🗂️ Carpeta public/ :</h3>
                <?php if (is_dir('public')): ?>
                    <div class="warning">⚠️ La carpeta public/ existe. Contenido:</div>
                    <ul>
                    <?php
                    $files = scandir('public');
                    foreach ($files as $file) {
                        if ($file !== '.' && $file !== '..') {
                            echo "<li>$file</li>";
                        }
                    }
                    ?>
                    </ul>
                <?php else: ?>
                    <div class="ok">✅ La carpeta public/ no existe (correcto)</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- SECCIÓN 3: TEST DE FUNCIONES -->
        <div class="section">
            <h2 class="section-header">🧪 Test de Funciones</h2>
            <div class="section-body">
                <?php
                echo "<h3>Test de route_clean_path():</h3>";
                
                if (file_exists('app/core/router.php')) {
                    try {
                        require_once 'app/core/router.php';
                        
                        if (function_exists('route_clean_path')) {
                            echo "<div class='ok'>✅ Función route_clean_path() cargada correctamente</div>";
                            
                            $test_cases = [
                                '/public/index.php' => 'Debería limpiar a /',
                                '/public/index.php/home' => 'Debería limpiar a /home',
                                '/index.php' => 'Debería limpiar a /',
                                '/index.php/home' => 'Debería limpiar a /home',
                                '/' => 'Debería quedar como /',
                                '/home' => 'Debería quedar como /home'
                            ];
                            
                            echo "<table>";
                            echo "<tr><th>URL Original</th><th>Resultado</th><th>Esperado</th><th>Estado</th></tr>";
                            
                            foreach ($test_cases as $url => $expected_desc) {
                                $_SERVER['REQUEST_URI'] = $url;
                                $_SERVER['SCRIPT_NAME'] = '/index.php';
                                $result = route_clean_path($url);
                                
                                if ($url === '/public/index.php' || $url === '/index.php') {
                                    $expected = '/';
                                } elseif ($url === '/public/index.php/home' || $url === '/index.php/home') {
                                    $expected = '/home';
                                } else {
                                    $expected = $url;
                                }
                                
                                $status = ($result === $expected) ? 
                                    "<span class='ok'>✅ OK</span>" : 
                                    "<span class='error'>❌ FALLO</span>";
                                
                                echo "<tr>";
                                echo "<td><code>$url</code></td>";
                                echo "<td><code>$result</code></td>";
                                echo "<td>$expected_desc</td>";
                                echo "<td>$status</td>";
                                echo "</tr>";
                            }
                            echo "</table>";
                            
                        } else {
                            echo "<div class='error'>❌ Función route_clean_path() no existe</div>";
                        }
                    } catch (Exception $e) {
                        echo "<div class='error'>❌ Error cargando router.php: " . $e->getMessage() . "</div>";
                    }
                } else {
                    echo "<div class='error'>❌ No se puede cargar app/core/router.php</div>";
                }
                ?>
            </div>
        </div>

        <!-- SECCIÓN 4: INFORMACIÓN DEL SERVIDOR -->
        <div class="section">
            <h2 class="section-header">🌐 Información del Servidor</h2>
            <div class="section-body">
                <table>
                    <tr><th>Variable</th><th>Valor</th></tr>
                    <tr><td>PHP Version</td><td><?= PHP_VERSION ?></td></tr>
                    <tr><td>REQUEST_URI</td><td><?= $_SERVER['REQUEST_URI'] ?? 'N/A' ?></td></tr>
                    <tr><td>SCRIPT_NAME</td><td><?= $_SERVER['SCRIPT_NAME'] ?? 'N/A' ?></td></tr>
                    <tr><td>DOCUMENT_ROOT</td><td><?= $_SERVER['DOCUMENT_ROOT'] ?? 'N/A' ?></td></tr>
                    <tr><td>HTTP_HOST</td><td><?= $_SERVER['HTTP_HOST'] ?? 'N/A' ?></td></tr>
                    <tr><td>REQUEST_METHOD</td><td><?= $_SERVER['REQUEST_METHOD'] ?? 'N/A' ?></td></tr>
                    <tr><td>SERVER_SOFTWARE</td><td><?= $_SERVER['SERVER_SOFTWARE'] ?? 'N/A' ?></td></tr>
                    <tr><td>QUERY_STRING</td><td><?= $_SERVER['QUERY_STRING'] ?? 'N/A' ?></td></tr>
                </table>

                <h3>📁 Directorio actual:</h3>
                <pre><?= getcwd() ?></pre>

                <h3>📋 Módulos Apache (si disponible):</h3>
                <pre><?php
                if (function_exists('apache_get_modules')) {
                    $modules = apache_get_modules();
                    if (in_array('mod_rewrite', $modules)) {
                        echo "✅ mod_rewrite ACTIVADO\n";
                    } else {
                        echo "❌ mod_rewrite NO ENCONTRADO\n";
                    }
                    echo "Módulos: " . implode(', ', array_slice($modules, 0, 10)) . "...\n";
                } else {
                    echo "❓ Información de Apache no disponible\n";
                }
                ?></pre>
            </div>
        </div>

        <!-- SECCIÓN 5: ACCIONES RECOMENDADAS -->
        <div class="section">
            <h2 class="section-header">🔧 Acciones Recomendadas</h2>
            <div class="section-body">
                <?php if (!empty($critical_issues)): ?>
                    <div class="action-needed">
                        <h3>🚨 URGENTE - Pasos a seguir:</h3>
                        <ol>
                            <li><strong>Sube htaccess_servidor.txt como .htaccess</strong></li>
                            <li><strong>Sube index_servidor.php como index.php</strong></li>
                            <li><strong>Elimina o renombra la carpeta public/</strong></li>
                            <li><strong>Reinicia PHP desde el panel de Hostinger</strong></li>
                            <li><strong>Prueba las URLs: / y /home</strong></li>
                        </ol>
                    </div>
                <?php else: ?>
                    <div class="success">
                        <h3>✅ Configuración aparentemente correcta</h3>
                        <p>Si aún ves errores, intenta:</p>
                        <ul>
                            <li>Reiniciar PHP desde el panel de Hostinger</li>
                            <li>Limpiar caché del navegador</li>
                            <li>Esperar 5-10 minutos para propagación</li>
                        </ul>
                    </div>
                <?php endif; ?>

                <h3>🔗 Enlaces de prueba:</h3>
                <ul>
                    <li><a href="/" target="_blank">https://sphereforum.com/</a> (Debe funcionar)</li>
                    <li><a href="/home" target="_blank">https://sphereforum.com/home</a> (Debe funcionar)</li>
                    <li><a href="/public/index.php" target="_blank">https://sphereforum.com/public/index.php</a> (Debe dar 404)</li>
                </ul>
            </div>
        </div>

        <div class="info" style="margin-top: 30px;">
            <strong>💡 Tip:</strong> Guarda esta página y refresca después de hacer cambios para ver el progreso.
        </div>
    </div>
</body>
</html>