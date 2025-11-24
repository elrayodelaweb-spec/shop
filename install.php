<?php
/**
 * MassolaCommerce - Instalador de Base de Datos
 * Ejecutar UNA SOLA VEZ después de importar schema.sql
 */

require_once __DIR__ . '/includes/init.php';

// Verificar si ya se ejecutó
if (file_exists(__DIR__ . '/.installed')) {
    die("La instalación ya se completó anteriormente.");
}

echo "<h1>MassolaCommerce - Instalador</h1>";
echo "<pre>";

try {
    // Verificar conexión
    echo "✓ Conexión a base de datos exitosa\n";
    
    // Verificar si existen tablas
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    echo "✓ Tablas encontradas: " . count($tables) . "\n";
    
    // Crear usuario admin si no existe
    $checkAdmin = $pdo->prepare("SELECT id FROM users WHERE username = 'admin' LIMIT 1");
    $checkAdmin->execute();
    
    if (!$checkAdmin->fetch()) {
        // Generar contraseña segura
        $adminPass = 'Admin@' . rand(1000, 9999);
        $hash = password_hash($adminPass, PASSWORD_BCRYPT);
        
        // Crear usuario
        $createAdmin = $pdo->prepare("INSERT INTO users (username, email, password_hash, is_active, created_at) VALUES ('admin', 'admin@massolagroup.com', :hash, 1, NOW())");
        $createAdmin->execute([':hash' => $hash]);
        $adminId = $pdo->lastInsertId();
        
        // Asignar rol superadmin
        $roleStmt = $pdo->prepare("SELECT id FROM roles WHERE slug = 'superadmin' LIMIT 1");
        $roleStmt->execute();
        $role = $roleStmt->fetch();
        
        if ($role) {
            $assignRole = $pdo->prepare("INSERT INTO user_roles (user_id, role_id) VALUES (:uid, :rid)");
            $assignRole->execute([':uid' => $adminId, ':rid' => $role['id']]);
        }
        
        echo "\n✓ Usuario admin creado\n";
        echo "\n=================================\n";
        echo "CREDENCIALES DE ADMINISTRADOR:\n";
        echo "Usuario: admin\n";
        echo "Contraseña: $adminPass\n";
        echo "=================================\n";
        echo "\n⚠️ IMPORTANTE: Guarda estas credenciales y cambia la contraseña después del primer acceso\n";
    } else {
        echo "✓ Usuario admin ya existe\n";
    }
    
    // Marcar como instalado
    file_put_contents(__DIR__ . '/.installed', date('Y-m-d H:i:s'));
    
    echo "\n✅ Instalación completada exitosamente\n";
    echo "\nPuedes acceder a:\n";
    echo "- Página principal: " . $config->site->url . "\n";
    echo "- Panel admin: " . $config->site->url . "/admin\n";
    echo "\n⚠️ Por seguridad, elimina este archivo install.php\n";
    
} catch (Exception $e) {
    echo "\n❌ Error durante la instalación: " . $e->getMessage() . "\n";
}

echo "</pre>";