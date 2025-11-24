<?php
/**
 * MASSOLACOMMERCE - INSTALADOR COMPLETO v1.0
 * Este script crea toda la estructura de la plataforma
 * 
 * INSTRUCCIONES:
 * 1. Sube este archivo a tu hosting
 * 2. Accede a él desde el navegador
 * 3. Espera a que termine (puede tomar 2-3 minutos)
 * 4. Elimina este archivo después de usarlo
 */

set_time_limit(300);
error_reporting(E_ALL);
ini_set('display_errors', 1);

$BASE_DIR = __DIR__;
$CREATED_FILES = 0;
$CREATED_DIRS = 0;

// Función para crear directorio
function createDir($path) {
    global $CREATED_DIRS;
    if (!is_dir($path)) {
        if (mkdir($path, 0755, true)) {
            $CREATED_DIRS++;
            echo "✓ Carpeta creada: $path<br>";
            return true;
        }
        echo "✗ Error creando: $path<br>";
        return false;
    }
    return true;
}

// Función para crear archivo
function createFile($path, $content) {
    global $CREATED_FILES;
    $dir = dirname($path);
    createDir($dir);
    if (file_put_contents($path, $content) !== true) {
        $CREATED_FILES++;
        echo "✓ Archivo creado: " . basename($path) . "<br>";
        return true;
    }
    echo "✗ Error creando archivo: $path<br>";
    return false;
}

echo "<h1>MassolaCommerce - Instalador</h1>";
echo "<pre style='background:#f5f5f5;padding:10px;'>";

// ===========================================
// PASO 1: CREAR ESTRUCTURA DE CARPETAS
// ===========================================
echo "<h3>PASO 1: Creando estructura de carpetas...</h3>";

$directories = [
    'admin',
    'assets/css',
    'assets/js', 
    'assets/images',
    'config',
    'cron',
    'db',
    'includes',
    'public/dashboard',
    'public/legal',
    'scripts',
    'storage/backups',
    'storage/cache',
    'storage/logs',
    'storage/uploads',
    'themes/default',
    'themes/default/assets',
    'themes/default/templates'
];

foreach ($directories as $dir) {
    createDir($BASE_DIR . '/' . $dir);
}

// ===========================================
// PASO 2: CREAR ARCHIVO CONFIG.PHP
// ===========================================
echo "<h3>PASO 2: Creando archivo de configuración...</h3>";

$config_content = '<?php
/**
 * MassolaCommerce - Configuración Principal
 * IMPORTANTE: Actualiza estos valores con tus datos reales
 */

return (object)[
    \'db\' => (object)[
        \'host\' => \'127.0.0.1\',
        \'port\' => 3306,
        \'name\' => \'massolag_negocios\',
        \'user\' => \'massolag_negocios\',
        \'pass\' => \'Admin123*\',
        \'charset\' => \'utf8mb4\'
    ],
    
    \'site\' => (object)[
        \'name\' => \'MassolaCommerce\',
        \'url\' => \'https://negocios.massolagroup.com\',
        \'brand\' => \'MassolaGroup\',
        \'support_email\' => \'soporte@negocios.massolagroup.com\',
        \'sales_email\' => \'comercial@negocios.massolagroup.com\',
        \'timezone\' => \'America/Havana\'
    ],
    
    \'payments\' => (object)[
        \'stripe_secret\' => \'\',
        \'stripe_publishable\' => \'\',
        \'stripe_connect_client_id\' => \'\',
        \'stripe_webhook_secret\' => \'\'
    ],
    
    \'platform\' => (object)[
        \'platform_fee_percent\' => 10,
        \'trial_days\' => 14
    ],
    
    \'smtp\' => (object)[
        \'host\' => \'\',
        \'port\' => 587,
        \'user\' => \'\',
        \'pass\' => \'\',
        \'from_email\' => \'no-reply@negocios.massolagroup.com\',
        \'from_name\' => \'MassolaCommerce\'
    ]
];';

createFile($BASE_DIR . '/config.php', $config_content);

// ===========================================
// PASO 3: CREAR ARCHIVOS INCLUDES
// ===========================================
echo "<h3>PASO 3: Creando archivos includes...</h3>";

// includes/db.php
$db_content = '<?php
// includes/db.php - Conexión a base de datos
if (session_status() === PHP_SESSION_NONE) session_start();

$config = require __DIR__ . \'/../config.php\';

try {
    $host = $config->db->host;
    $port = $config->db->port;
    $name = $config->db->name;
    $user = $config->db->user;
    $pass = $config->db->pass;
    $charset = $config->db->charset;
    
    $dsn = "mysql:host={$host};port={$port};dbname={$name};charset={$charset}";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    
    $pdo->exec("SET NAMES \'utf8mb4\'");
    $pdo->exec("SET CHARACTER SET utf8mb4");
} catch (Exception $e) {
    error_log("DB connect error: " . $e->getMessage());
    die("Error conectando a la base de datos. Revisa la configuración.");
}';

createFile($BASE_DIR . '/includes/db.php', $db_content);

// includes/functions.php
$functions_content = '<?php
// includes/functions.php - Funciones auxiliares
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . \'/db.php\';

function sanitize($s) {
    return htmlspecialchars(trim($s ?? \'\'), ENT_QUOTES, \'UTF-8\');
}

function create_slug($s) {
    $s = iconv(\'UTF-8\', \'ASCII//TRANSLIT\', $s);
    $s = preg_replace(\'/[^a-z0-9]+/i\',\'-\', strtolower($s));
    return trim($s, \'-\');
}

function require_login() {
    if (empty($_SESSION[\'user_id\'])) {
        header(\'Location: /public/login.php\');
        exit;
    }
}

function is_superadmin() {
    return (!empty($_SESSION[\'role\']) && $_SESSION[\'role\'] === \'superadmin\');
}

function current_user($pdo) {
    if (empty($_SESSION[\'user_id\'])) return null;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
    $stmt->execute([\':id\' => $_SESSION[\'user_id\']]);
    return $stmt->fetch();
}

function getTenantFromRequest($pdo = null) {
    $host = $_SERVER[\'HTTP_HOST\'] ?? \'\';
    $tenantSlug = null;
    
    // Check subdomain
    $parts = explode(\'.\', $host);
    if (count($parts) > 2) {
        $tenantSlug = $parts[0];
    }
    
    // Check GET parameter
    if (!$tenantSlug && !empty($_GET[\'t\'])) {
        $tenantSlug = preg_replace(\'/[^a-z0-9-_]/i\', \'\', $_GET[\'t\']);
    }
    
    if ($tenantSlug && $pdo) {
        $stmt = $pdo->prepare("SELECT * FROM tenants WHERE slug = :slug AND deleted_at IS NULL LIMIT 1");
        $stmt->execute([\':slug\' => $tenantSlug]);
        return $stmt->fetch();
    }
    
    return null;
}';

createFile($BASE_DIR . '/includes/functions.php', $functions_content);

// includes/csrf.php
$csrf_content = '<?php
// includes/csrf.php - Protección CSRF
if (session_status() === PHP_SESSION_NONE) session_start();

function csrf_token() {
    if (empty($_SESSION[\'_csrf_token\'])) {
        $_SESSION[\'_csrf_token\'] = bin2hex(random_bytes(32));
    }
    return $_SESSION[\'_csrf_token\'];
}

function csrf_field() {
    return \'<input type="hidden" name="_csrf" value="\' . sanitize(csrf_token()) . \'">\';
}

function csrf_verify($token) {
    if (empty($token) || empty($_SESSION[\'_csrf_token\'])) return false;
    return hash_equals($_SESSION[\'_csrf_token\'], $token);
}';

createFile($BASE_DIR . '/includes/csrf.php', $csrf_content);

// includes/init.php
$init_content = '<?php
// includes/init.php - Bootstrap
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . \'/db.php\';
require_once __DIR__ . \'/functions.php\';
require_once __DIR__ . \'/csrf.php\';';

createFile($BASE_DIR . '/includes/init.php', $init_content);

// includes/mailer.php
$mailer_content = '<?php
// includes/mailer.php
$config = require __DIR__ . \'/../config.php\';

function send_mail($to, $subject, $body, $from = null) {
    global $config;
    $from = $from ?: $config->site->support_email;
    $headers = "From: {$from}\\r\\nContent-Type: text/plain; charset=UTF-8\\r\\n";
    return @mail($to, $subject, $body, $headers);
}';

createFile($BASE_DIR . '/includes/mailer.php', $mailer_content);

// ===========================================
// PASO 4: CREAR ARCHIVOS PUBLIC
// ===========================================
echo "<h3>PASO 4: Creando archivos públicos...</h3>";

// public/index.php
$public_index = '<?php
// public/index.php - Página principal
require_once __DIR__ . \'/../includes/init.php\';

$tenant = getTenantFromRequest($pdo);

include_once __DIR__ . \'/../header.php\';
?>
<div class="container">
    <h1>Bienvenido a MassolaCommerce</h1>
    <p>La plataforma de comercio electrónico para emprendedores cubanos.</p>
    
    <div class="cta-buttons">
        <a href="/public/register.php" class="btn btn-primary">Crear Tienda Gratis</a>
        <a href="/public/login.php" class="btn btn-secondary">Iniciar Sesión</a>
    </div>
    
    <div class="features">
        <h2>Características</h2>
        <ul>
            <li>✓ Crea tu tienda online en minutos</li>
            <li>✓ Gestión de productos y pedidos</li>
            <li>✓ Pagos seguros con Stripe</li>
            <li>✓ Temas personalizables</li>
            <li>✓ Panel de administración completo</li>
            <li>✓ Soporte técnico incluido</li>
        </ul>
    </div>
</div>
<?php include_once __DIR__ . \'/../footer.php\'; ?>';

createFile($BASE_DIR . '/public/index.php', $public_index);

// public/login.php
$login_content = '<?php
// public/login.php
require_once __DIR__ . \'/../includes/init.php\';

$error = \'\';

if ($_SERVER[\'REQUEST_METHOD\'] === \'POST\') {
    if (!csrf_verify($_POST[\'_csrf\'] ?? \'\')) {
        $error = "Token de seguridad inválido.";
    } else {
        $username = trim($_POST[\'username\'] ?? \'\');
        $password = $_POST[\'password\'] ?? \'\';
        
        if (!$username || !$password) {
            $error = "Por favor completa todos los campos.";
        } else {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE (username = :u OR email = :u) AND is_active = 1 LIMIT 1");
            $stmt->execute([\':u\' => $username]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user[\'password_hash\'])) {
                session_regenerate_id(true);
                $_SESSION[\'user_id\'] = $user[\'id\'];
                $_SESSION[\'tenant_id\'] = $user[\'tenant_id\'];
                
                // Obtener rol
                $roleStmt = $pdo->prepare("SELECT r.slug FROM roles r JOIN user_roles ur ON ur.role_id = r.id WHERE ur.user_id = :uid LIMIT 1");
                $roleStmt->execute([\':uid\' => $user[\'id\']]);
                $role = $roleStmt->fetch();
                $_SESSION[\'role\'] = $role ? $role[\'slug\'] : \'customer\';
                
                // Redirigir según rol
                if ($_SESSION[\'role\'] === \'superadmin\') {
                    header(\'Location: /admin/index.php\');
                } else {
                    header(\'Location: /public/dashboard/index.php\');
                }
                exit;
            } else {
                $error = "Usuario o contraseña incorrectos.";
            }
        }
    }
}

include_once __DIR__ . \'/../header.php\';
?>
<div class="container">
    <div class="login-form">
        <h2>Iniciar Sesión</h2>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?= sanitize($error) ?></div>
        <?php endif; ?>
        
        <form method="post">
            <?= csrf_field() ?>
            
            <div class="form-group">
                <label>Usuario o Email</label>
                <input type="text" name="username" required autofocus>
            </div>
            
            <div class="form-group">
                <label>Contraseña</label>
                <input type="password" name="password" required>
            </div>
            
            <button type="submit" class="btn btn-primary">Entrar</button>
        </form>
        
        <p>¿No tienes cuenta? <a href="/public/register.php">Regístrate aquí</a></p>
        <p><a href="/public/password_reset.php">¿Olvidaste tu contraseña?</a></p>
    </div>
</div>
<?php include_once __DIR__ . \'/../footer.php\'; ?>';

createFile($BASE_DIR . '/public/login.php', $login_content);

// public/register.php
$register_content = '<?php
// public/register.php
require_once __DIR__ . \'/../includes/init.php\';

$error = \'\';
$success = false;

if ($_SERVER[\'REQUEST_METHOD\'] === \'POST\') {
    if (!csrf_verify($_POST[\'_csrf\'] ?? \'\')) {
        $error = "Token de seguridad inválido.";
    } else {
        $username = trim($_POST[\'username\'] ?? \'\');
        $email = trim($_POST[\'email\'] ?? \'\');
        $password = $_POST[\'password\'] ?? \'\';
        $store_name = trim($_POST[\'store_name\'] ?? \'\');
        $plan = $_POST[\'plan\'] ?? \'basic\';
        
        // Validaciones
        if (!$username || !$email || !$password || !$store_name) {
            $error = "Por favor completa todos los campos.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Email inválido.";
        } elseif (strlen($password) < 8) {
            $error = "La contraseña debe tener al menos 8 caracteres.";
        } else {
            // Verificar si existe
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = :u OR email = :e LIMIT 1");
            $stmt->execute([\':u\' => $username, \':e\' => $email]);
            
            if ($stmt->fetch()) {
                $error = "El usuario o email ya está registrado.";
            } else {
                try {
                    $pdo->beginTransaction();
                    
                    // Crear tenant (tienda)
                    $store_slug = create_slug($store_name);
                    $tenantStmt = $pdo->prepare("INSERT INTO tenants (name, slug, email, created_at) VALUES (:n, :s, :e, NOW())");
                    $tenantStmt->execute([\':n\' => $store_name, \':s\' => $store_slug, \':e\' => $email]);
                    $tenant_id = $pdo->lastInsertId();
                    
                    // Crear usuario
                    $hash = password_hash($password, PASSWORD_BCRYPT);
                    $userStmt = $pdo->prepare("INSERT INTO users (tenant_id, username, email, password_hash, is_active, created_at) VALUES (:t, :u, :e, :h, 1, NOW())");
                    $userStmt->execute([\':t\' => $tenant_id, \':u\' => $username, \':e\' => $email, \':h\' => $hash]);
                    $user_id = $pdo->lastInsertId();
                    
                    // Asignar rol
                    $roleStmt = $pdo->prepare("SELECT id FROM roles WHERE slug = \'tenant_admin\' LIMIT 1");
                    $roleStmt->execute();
                    $role = $roleStmt->fetch();
                    
                    if ($role) {
                        $urStmt = $pdo->prepare("INSERT INTO user_roles (user_id, role_id, tenant_id) VALUES (:u, :r, :t)");
                        $urStmt->execute([\':u\' => $user_id, \':r\' => $role[\'id\'], \':t\' => $tenant_id]);
                    }
                    
                    // Crear suscripción
                    $planStmt = $pdo->prepare("SELECT id FROM plans WHERE slug = :p LIMIT 1");
                    $planStmt->execute([\':p\' => $plan]);
                    $planData = $planStmt->fetch();
                    
                    if ($planData) {
                        $subStmt = $pdo->prepare("INSERT INTO subscriptions (tenant_id, plan_id, status, current_period_start, current_period_end, created_at) VALUES (:t, :p, \'trialing\', NOW(), DATE_ADD(NOW(), INTERVAL 14 DAY), NOW())");
                        $subStmt->execute([\':t\' => $tenant_id, \':p\' => $planData[\'id\']]);
                    }
                    
                    $pdo->commit();
                    $success = true;
                    
                    // Auto login
                    $_SESSION[\'user_id\'] = $user_id;
                    $_SESSION[\'tenant_id\'] = $tenant_id;
                    $_SESSION[\'role\'] = \'tenant_admin\';
                    
                    header(\'Location: /public/dashboard/index.php\');
                    exit;
                    
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $error = "Error al crear la cuenta: " . $e->getMessage();
                }
            }
        }
    }
}

// Obtener planes
$plans = $pdo->query("SELECT * FROM plans ORDER BY price ASC")->fetchAll();

include_once __DIR__ . \'/../header.php\';
?>
<div class="container">
    <div class="register-form">
        <h2>Crear Tu Tienda Online</h2>
        <p>Comienza tu prueba gratuita de 14 días</p>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?= sanitize($error) ?></div>
        <?php endif; ?>
        
        <form method="post">
            <?= csrf_field() ?>
            
            <div class="form-group">
                <label>Nombre de tu tienda</label>
                <input type="text" name="store_name" required>
                <small>Este será el nombre de tu tienda online</small>
            </div>
            
            <div class="form-group">
                <label>Usuario</label>
                <input type="text" name="username" required>
            </div>
            
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" required>
            </div>
            
            <div class="form-group">
                <label>Contraseña</label>
                <input type="password" name="password" required minlength="8">
                <small>Mínimo 8 caracteres</small>
            </div>
            
            <div class="form-group">
                <label>Plan</label>
                <select name="plan">
                    <option value="basic">Básico - $9.99/mes</option>
                    <option value="professional">Profesional - $29.99/mes</option>
                    <option value="enterprise">Empresa - $99.99/mes</option>
                </select>
            </div>
            
            <button type="submit" class="btn btn-primary">Crear Mi Tienda</button>
        </form>
        
        <p>¿Ya tienes cuenta? <a href="/public/login.php">Inicia sesión aquí</a></p>
    </div>
</div>
<?php include_once __DIR__ . \'/../footer.php\'; ?>';

createFile($BASE_DIR . '/public/register.php', $register_content);

// public/logout.php
$logout_content = '<?php
// public/logout.php
session_start();
session_destroy();
header(\'Location: /public/login.php\');
exit;';

createFile($BASE_DIR . '/public/logout.php', $logout_content);

// ===========================================
// PASO 5: CREAR DASHBOARD
// ===========================================
echo "<h3>PASO 5: Creando dashboard...</h3>";

// public/dashboard/index.php
$dashboard_index = '<?php
// public/dashboard/index.php
require_once __DIR__ . \'/../../includes/init.php\';
require_login();

$user = current_user($pdo);
$tenant_id = $user[\'tenant_id\'] ?? null;

if ($tenant_id) {
    $stmt = $pdo->prepare("SELECT * FROM tenants WHERE id = :id LIMIT 1");
    $stmt->execute([\':id\' => $tenant_id]);
    $tenant = $stmt->fetch();
}

// Estadísticas
$stats = [
    \'products\' => 0,
    \'orders\' => 0,
    \'revenue\' => 0,
    \'customers\' => 0
];

if ($tenant_id) {
    $stats[\'products\'] = $pdo->prepare("SELECT COUNT(*) FROM products WHERE tenant_id = :t")->execute([\':t\' => $tenant_id])->fetchColumn();
    $stats[\'orders\'] = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE tenant_id = :t")->execute([\':t\' => $tenant_id])->fetchColumn();
    $stats[\'revenue\'] = $pdo->prepare("SELECT COALESCE(SUM(total), 0) FROM orders WHERE tenant_id = :t AND status = \'paid\'")->execute([\':t\' => $tenant_id])->fetchColumn();
}

include_once __DIR__ . \'/../../header.php\';
?>
<div class="container">
    <h1>Panel de Control</h1>
    
    <?php if ($tenant): ?>
        <p>Bienvenido a <strong><?= sanitize($tenant[\'name\']) ?></strong></p>
        
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Productos</h3>
                <p class="stat-number"><?= $stats[\'products\'] ?></p>
                <a href="/public/dashboard/products.php">Gestionar →</a>
            </div>
            
            <div class="stat-card">
                <h3>Pedidos</h3>
                <p class="stat-number"><?= $stats[\'orders\'] ?></p>
                <a href="/public/dashboard/orders.php">Ver todos →</a>
            </div>
            
            <div class="stat-card">
                <h3>Ingresos</h3>
                <p class="stat-number">$<?= number_format($stats[\'revenue\'], 2) ?></p>
                <a href="/public/dashboard/reports.php">Reportes →</a>
            </div>
            
            <div class="stat-card">
                <h3>Configuración</h3>
                <p class="stat-number">⚙️</p>
                <a href="/public/dashboard/settings.php">Ajustes →</a>
            </div>
        </div>
        
        <div class="quick-actions">
            <h2>Acciones Rápidas</h2>
            <a href="/public/dashboard/products.php?action=new" class="btn btn-primary">Añadir Producto</a>
            <a href="/public/dashboard/orders.php" class="btn">Ver Pedidos</a>
            <a href="/public/dashboard/settings.php" class="btn">Configuración</a>
            <a href="/public/dashboard/tickets.php" class="btn">Soporte</a>
        </div>
    <?php else: ?>
        <div class="alert alert-warning">
            No tienes una tienda asociada. <a href="/public/create_store.php">Crear tienda ahora</a>
        </div>
    <?php endif; ?>
</div>
<?php include_once __DIR__ . \'/../../footer.php\'; ?>';

createFile($BASE_DIR . '/public/dashboard/index.php', $dashboard_index);

// ===========================================
// PASO 6: CREAR BASE DE DATOS SQL
// ===========================================
echo "<h3>PASO 6: Creando archivo SQL...</h3>";

$sql_content = '-- MassolaCommerce Database Schema
-- Version: 1.0.0

CREATE DATABASE IF NOT EXISTS `massolag_negocios` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `massolag_negocios`;

-- Tabla: tenants (tiendas)
CREATE TABLE IF NOT EXISTS tenants (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(191) NOT NULL,
  slug VARCHAR(191) NOT NULL UNIQUE,
  email VARCHAR(191),
  currency CHAR(3) DEFAULT \'USD\',
  timezone VARCHAR(100) DEFAULT \'UTC\',
  payment_provider VARCHAR(50) DEFAULT NULL,
  payment_account_id VARCHAR(191) DEFAULT NULL,
  settings JSON DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL,
  deleted_at TIMESTAMP NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla: users (usuarios)
CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED DEFAULT NULL,
  username VARCHAR(100) DEFAULT NULL,
  email VARCHAR(191) DEFAULT NULL,
  password_hash VARCHAR(255) DEFAULT NULL,
  is_active TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL,
  deleted_at TIMESTAMP NULL DEFAULT NULL,
  INDEX (tenant_id),
  UNIQUE KEY username_unique (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla: roles
CREATE TABLE IF NOT EXISTS roles (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  slug VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla: user_roles
CREATE TABLE IF NOT EXISTS user_roles (
  user_id BIGINT UNSIGNED NOT NULL,
  role_id INT UNSIGNED NOT NULL,
  tenant_id BIGINT UNSIGNED DEFAULT NULL,
  PRIMARY KEY (user_id, role_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla: plans
CREATE TABLE IF NOT EXISTS plans (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(191) NOT NULL,
  slug VARCHAR(191) NOT NULL UNIQUE,
  price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `interval` ENUM(\'monthly\',\'yearly\') DEFAULT \'monthly\',
  features JSON DEFAULT NULL,
  stripe_price_id VARCHAR(191) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla: subscriptions
CREATE TABLE IF NOT EXISTS subscriptions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  plan_id INT UNSIGNED NOT NULL,
  provider_subscription_id VARCHAR(191) DEFAULT NULL,
  status ENUM(\'active\',\'past_due\',\'cancelled\',\'trialing\') DEFAULT \'trialing\',
  current_period_start TIMESTAMP NULL,
  current_period_end TIMESTAMP NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL,
  FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
  FOREIGN KEY (plan_id) REFERENCES plans(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla: products
CREATE TABLE IF NOT EXISTS products (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  sku VARCHAR(100) DEFAULT NULL,
  title VARCHAR(191) NOT NULL,
  slug VARCHAR(191) NOT NULL,
  description TEXT,
  price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  inventory INT DEFAULT 0,
  active TINYINT(1) DEFAULT 1,
  currency CHAR(3) DEFAULT \'USD\',
  metadata JSON DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL,
  FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
  INDEX (tenant_id),
  INDEX (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla: orders
CREATE TABLE IF NOT EXISTS orders (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NULL,
  total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  currency CHAR(3) DEFAULT \'USD\',
  status ENUM(\'pending\',\'paid\',\'shipped\',\'cancelled\',\'refunded\') DEFAULT \'pending\',
  shipping_address JSON DEFAULT NULL,
  billing_address JSON DEFAULT NULL,
  metadata JSON DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL,
  FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
  INDEX (tenant_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla: order_items
CREATE TABLE IF NOT EXISTS order_items (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  order_id BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL DEFAULT 1,
  unit_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla: payments
CREATE TABLE IF NOT EXISTS payments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED DEFAULT NULL,
  order_id BIGINT UNSIGNED NULL,
  provider VARCHAR(50) DEFAULT NULL,
  provider_payment_id VARCHAR(191) DEFAULT NULL,
  amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  currency CHAR(3) DEFAULT \'USD\',
  status ENUM(\'pending\',\'succeeded\',\'failed\',\'refunded\') DEFAULT \'pending\',
  metadata JSON DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL,
  FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla: tickets
CREATE TABLE IF NOT EXISTS tickets (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED DEFAULT NULL,
  user_id BIGINT UNSIGNED DEFAULT NULL,
  type ENUM(\'soporte\',\'comercial\') DEFAULT \'soporte\',
  subject VARCHAR(255),
  message TEXT,
  status ENUM(\'open\',\'in_progress\',\'closed\') DEFAULT \'open\',
  priority ENUM(\'low\',\'normal\',\'high\') DEFAULT \'normal\',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla: tenant_settings
CREATE TABLE IF NOT EXISTS tenant_settings (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  key_name VARCHAR(191) NOT NULL,
  value TEXT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL,
  UNIQUE KEY tenant_key (tenant_id, key_name),
  FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla: payouts
CREATE TABLE IF NOT EXISTS payouts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED DEFAULT NULL,
  order_id BIGINT UNSIGNED DEFAULT NULL,
  requested_amount DECIMAL(12,2) NOT NULL,
  amount_cents INT NOT NULL,
  currency CHAR(3) DEFAULT \'USD\',
  stripe_transfer_id VARCHAR(191) DEFAULT NULL,
  stripe_payout_id VARCHAR(191) DEFAULT NULL,
  status ENUM(\'requested\',\'processing\',\'transferred\',\'paid\',\'failed\',\'cancelled\') DEFAULT \'requested\',
  notes TEXT DEFAULT NULL,
  metadata JSON DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL,
  INDEX (tenant_id),
  INDEX (order_id),
  INDEX (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insertar datos iniciales
INSERT INTO roles (name, slug) VALUES 
(\'Superadmin\', \'superadmin\'),
(\'Tenant Admin\', \'tenant_admin\'),
(\'Customer\', \'customer\');

INSERT INTO plans (name, slug, price, `interval`) VALUES
(\'Básico\', \'basic\', 9.99, \'monthly\'),
(\'Profesional\', \'professional\', 29.99, \'monthly\'),
(\'Empresa\', \'enterprise\', 99.99, \'monthly\');

-- Crear usuario admin por defecto (cambiar contraseña después)
INSERT INTO users (username, email, password_hash, is_active) VALUES
(\'admin\', \'admin@massolagroup.com\', \'$2y$10$YourHashHere\', 1);

-- Asignar rol superadmin al usuario admin
INSERT INTO user_roles (user_id, role_id) VALUES (1, 1);';

createFile($BASE_DIR . '/db/schema.sql', $sql_content);

// ===========================================
// PASO 7: CREAR ARCHIVOS HEADER Y FOOTER
// ===========================================
echo "<h3>PASO 7: Creando header y footer...</h3>";

$header_content = '<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? \'MassolaCommerce - Tu Tienda Online\' ?></title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <header class="main-header">
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <a href="/">MassolaCommerce</a>
                </div>
                <nav class="main-nav">
                    <ul>
                        <?php if (!empty($_SESSION[\'user_id\'])): ?>
                            <li><a href="/public/dashboard/index.php">Dashboard</a></li>
                            <li><a href="/public/logout.php">Salir</a></li>
                        <?php else: ?>
                            <li><a href="/public/login.php">Iniciar Sesión</a></li>
                            <li><a href="/public/register.php" class="btn-nav">Crear Tienda</a></li>
                        <?php endif; ?>
                    </ul>
                </nav>
            </div>
        </div>
    </header>
    <main>';

createFile($BASE_DIR . '/header.php', $header_content);

$footer_content = '    </main>
    <footer class="main-footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>MassolaCommerce</h3>
                    <p>La plataforma de comercio electrónico para emprendedores cubanos.</p>
                </div>
                <div class="footer-section">
                    <h4>Enlaces</h4>
                    <ul>
                        <li><a href="/public/legal/terms.php">Términos de Servicio</a></li>
                        <li><a href="/public/legal/privacy.php">Privacidad</a></li>
                        <li><a href="/public/legal/cookies.php">Cookies</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4>Contacto</h4>
                    <p>Email: soporte@negocios.massolagroup.com</p>
                    <p>Tel: +53 5 XXX-XXXX</p>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; <?= date(\'Y\') ?> MassolaGroup. Todos los derechos reservados.</p>
            </div>
        </div>
    </footer>
    <script src="/assets/js/main.js"></script>
</body>
</html>';

createFile($BASE_DIR . '/footer.php', $footer_content);

// ===========================================
// PASO 8: CREAR CSS BÁSICO
// ===========================================
echo "<h3>PASO 8: Creando estilos CSS...</h3>";

$css_content = '/* MassolaCommerce - Estilos Base */
:root {
    --primary-color: #2563eb;
    --secondary-color: #64748b;
    --success-color: #22c55e;
    --danger-color: #ef4444;
    --warning-color: #f59e0b;
    --dark-color: #1e293b;
    --light-color: #f8fafc;
    --border-color: #e2e8f0;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
    font-size: 16px;
    line-height: 1.6;
    color: var(--dark-color);
    background-color: var(--light-color);
}

.container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
}

/* Header */
.main-header {
    background: white;
    border-bottom: 1px solid var(--border-color);
    padding: 1rem 0;
}

.header-content {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.logo a {
    font-size: 1.5rem;
    font-weight: 700;
    color: var(--primary-color);
    text-decoration: none;
}

.main-nav ul {
    display: flex;
    list-style: none;
    gap: 2rem;
}

.main-nav a {
    color: var(--dark-color);
    text-decoration: none;
    transition: color 0.3s;
}

.main-nav a:hover {
    color: var(--primary-color);
}

/* Buttons */
.btn, button {
    display: inline-block;
    padding: 0.5rem 1rem;
    background: var(--primary-color);
    color: white;
    text-decoration: none;
    border: none;
    border-radius: 0.25rem;
    cursor: pointer;
    transition: background 0.3s;
}

.btn:hover, button:hover {
    background: #1d4ed8;
}

.btn-secondary {
    background: var(--secondary-color);
}

.btn-secondary:hover {
    background: #475569;
}

/* Forms */
.form-group {
    margin-bottom: 1rem;
}

.form-group label {
    display: block;
    margin-bottom: 0.25rem;
    font-weight: 500;
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 0.5rem;
    border: 1px solid var(--border-color);
    border-radius: 0.25rem;
    font-size: 1rem;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    outline: none;
    border-color: var(--primary-color);
}

/* Alerts */
.alert {
    padding: 1rem;
    border-radius: 0.25rem;
    margin-bottom: 1rem;
}

.alert-error {
    background: #fee;
    color: var(--danger-color);
    border: 1px solid #fcc;
}

.alert-success {
    background: #efe;
    color: var(--success-color);
    border: 1px solid #cfc;
}

.alert-warning {
    background: #fef;
    color: var(--warning-color);
    border: 1px solid #ffc;
}

/* Dashboard */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1rem;
    margin: 2rem 0;
}

.stat-card {
    background: white;
    padding: 1.5rem;
    border-radius: 0.5rem;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

.stat-card h3 {
    color: var(--secondary-color);
    font-size: 0.875rem;
    text-transform: uppercase;
    margin-bottom: 0.5rem;
}

.stat-number {
    font-size: 2rem;
    font-weight: 700;
    color: var(--dark-color);
}

/* Tables */
table {
    width: 100%;
    background: white;
    border-collapse: collapse;
}

th, td {
    padding: 0.75rem;
    text-align: left;
    border-bottom: 1px solid var(--border-color);
}

th {
    background: var(--light-color);
    font-weight: 600;
}

/* Footer */
.main-footer {
    background: var(--dark-color);
    color: white;
    padding: 2rem 0;
    margin-top: 4rem;
}

.footer-content {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 2rem;
    margin-bottom: 2rem;
}

.footer-section h3,
.footer-section h4 {
    margin-bottom: 1rem;
}

.footer-section ul {
    list-style: none;
}

.footer-section a {
    color: #cbd5e1;
    text-decoration: none;
}

.footer-section a:hover {
    color: white;
}

.footer-bottom {
    text-align: center;
    padding-top: 2rem;
    border-top: 1px solid #475569;
    color: #94a3b8;
}

/* Login/Register Forms */
.login-form,
.register-form {
    max-width: 400px;
    margin: 2rem auto;
    background: white;
    padding: 2rem;
    border-radius: 0.5rem;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

.login-form h2,
.register-form h2 {
    margin-bottom: 1rem;
    text-align: center;
}

/* Responsive */
@media (max-width: 768px) {
    .header-content {
        flex-direction: column;
        gap: 1rem;
    }
    
    .main-nav ul {
        flex-direction: column;
        text-align: center;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .footer-content {
        grid-template-columns: 1fr;
        text-align: center;
    }
}';

createFile($BASE_DIR . '/assets/css/style.css', $css_content);

// ===========================================
// PASO 9: CREAR HTACCESS
// ===========================================
echo "<h3>PASO 9: Creando archivo .htaccess...</h3>";

$htaccess_content = '# MassolaCommerce .htaccess
Options -Indexes
Options +FollowSymlinks
RewriteEngine On

# Seguridad
<FilesMatch "\.(env|json|lock|git|md)$">
    Order allow,deny
    Deny from all
</FilesMatch>

# Proteger carpetas sensibles
RewriteRule ^(includes|config|storage|db)/ - [F,L]

# Redirigir a HTTPS
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}/$1 [R=301,L]

# WWW to non-WWW
RewriteCond %{HTTP_HOST} ^www\.(.+)$ [NC]
RewriteRule ^ https://%1%{REQUEST_URI} [L,R=301]

# Manejar subdominios de tiendas
RewriteCond %{HTTP_HOST} ^([^.]+)\.negocios\.massolagroup\.com$ [NC]
RewriteCond %1 !=www
RewriteRule ^$ /public/index.php?t=%1 [L,QSA]

# PHP settings
php_value upload_max_filesize 10M
php_value post_max_size 10M
php_value max_execution_time 300
php_value max_input_time 300

# Comprensión
<IfModule mod_deflate.c>
    AddOutputFilterByType DEFLATE text/html text/css text/javascript application/javascript
</IfModule>

# Cache
<IfModule mod_expires.c>
    ExpiresActive On
    ExpiresByType image/jpg "access plus 1 month"
    ExpiresByType image/jpeg "access plus 1 month"
    ExpiresByType image/gif "access plus 1 month"
    ExpiresByType image/png "access plus 1 month"
    ExpiresByType text/css "access plus 1 week"
    ExpiresByType application/javascript "access plus 1 week"
</IfModule>';

createFile($BASE_DIR . '/.htaccess', $htaccess_content);

// ===========================================
// PASO 10: CREAR README
// ===========================================
echo "<h3>PASO 10: Creando documentación...</h3>";

$readme_content = '# MassolaCommerce - Plataforma de Comercio Electrónico

## Instalación Rápida

### Requisitos
- PHP 7.4 o superior
- MySQL 5.7 o superior
- Apache con mod_rewrite
- Extensiones PHP: PDO, mysqli, gd, zip, curl

### Pasos de Instalación

1. **Subir archivos**
   - Sube todos los archivos a tu hosting
   - Asegúrate que las carpetas storage/ tengan permisos 755

2. **Configurar base de datos**
   - Crea una base de datos MySQL
   - Importa el archivo `db/schema.sql`
   - Actualiza los datos en `config.php`

3. **Configurar Stripe (opcional)**
   - Obtén tus claves API de Stripe
   - Actualiza las claves en `config.php`
   - Configura el webhook en Stripe Dashboard

4. **Primer acceso**
   - Accede a tu dominio
   - Usuario admin por defecto: admin
   - IMPORTANTE: Cambia la contraseña inmediatamente

### Estructura de Carpetas

```
/
├── admin/          # Panel de administración
├── assets/         # CSS, JS, imágenes
├── config/         # Configuraciones
├── cron/           # Tareas programadas
├── db/             # Esquemas SQL
├── includes/       # Librerías PHP
├── public/         # Archivos públicos
│   ├── dashboard/  # Panel de tienda
│   └── legal/      # Páginas legales
├── scripts/        # Scripts de mantenimiento
├── storage/        # Archivos subidos y logs
└── themes/         # Temas de tiendas
```

### Configuración de Cron Jobs

Añade estas tareas en tu cPanel:

```bash
# Procesar suscripciones (diario)
0 0 * * * php /home/tu-usuario/public_html/cron/subscriptions.php

# Procesar pagos (cada 15 minutos)
*/15 * * * * php /home/tu-usuario/public_html/cron/payouts_processor.php

# Backup de BD (diario)
0 3 * * * /home/tu-usuario/public_html/scripts/backup_db.sh
```

### Soporte

- Email: soporte@negocios.massolagroup.com
- Documentación: https://docs.massolagroup.com

## Licencia

© 2024 MassolaGroup. Todos los derechos reservados.';

createFile($BASE_DIR . '/README.md', $readme_content);

// ===========================================
// PASO 11: CREAR ARCHIVO INSTALL.PHP
// ===========================================
echo "<h3>PASO 11: Creando instalador de base de datos...</h3>";

$install_content = '<?php
/**
 * MassolaCommerce - Instalador de Base de Datos
 * Ejecutar UNA SOLA VEZ después de importar schema.sql
 */

require_once __DIR__ . \'/includes/init.php\';

// Verificar si ya se ejecutó
if (file_exists(__DIR__ . \'/.installed\')) {
    die("La instalación ya se completó anteriormente.");
}

echo "<h1>MassolaCommerce - Instalador</h1>";
echo "<pre>";

try {
    // Verificar conexión
    echo "✓ Conexión a base de datos exitosa\\n";
    
    // Verificar si existen tablas
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    echo "✓ Tablas encontradas: " . count($tables) . "\\n";
    
    // Crear usuario admin si no existe
    $checkAdmin = $pdo->prepare("SELECT id FROM users WHERE username = \'admin\' LIMIT 1");
    $checkAdmin->execute();
    
    if (!$checkAdmin->fetch()) {
        // Generar contraseña segura
        $adminPass = \'Admin@\' . rand(1000, 9999);
        $hash = password_hash($adminPass, PASSWORD_BCRYPT);
        
        // Crear usuario
        $createAdmin = $pdo->prepare("INSERT INTO users (username, email, password_hash, is_active, created_at) VALUES (\'admin\', \'admin@massolagroup.com\', :hash, 1, NOW())");
        $createAdmin->execute([\':hash\' => $hash]);
        $adminId = $pdo->lastInsertId();
        
        // Asignar rol superadmin
        $roleStmt = $pdo->prepare("SELECT id FROM roles WHERE slug = \'superadmin\' LIMIT 1");
        $roleStmt->execute();
        $role = $roleStmt->fetch();
        
        if ($role) {
            $assignRole = $pdo->prepare("INSERT INTO user_roles (user_id, role_id) VALUES (:uid, :rid)");
            $assignRole->execute([\':uid\' => $adminId, \':rid\' => $role[\'id\']]);
        }
        
        echo "\\n✓ Usuario admin creado\\n";
        echo "\\n=================================\\n";
        echo "CREDENCIALES DE ADMINISTRADOR:\\n";
        echo "Usuario: admin\\n";
        echo "Contraseña: $adminPass\\n";
        echo "=================================\\n";
        echo "\\n⚠️ IMPORTANTE: Guarda estas credenciales y cambia la contraseña después del primer acceso\\n";
    } else {
        echo "✓ Usuario admin ya existe\\n";
    }
    
    // Marcar como instalado
    file_put_contents(__DIR__ . \'/.installed\', date(\'Y-m-d H:i:s\'));
    
    echo "\\n✅ Instalación completada exitosamente\\n";
    echo "\\nPuedes acceder a:\\n";
    echo "- Página principal: " . $config->site->url . "\\n";
    echo "- Panel admin: " . $config->site->url . "/admin\\n";
    echo "\\n⚠️ Por seguridad, elimina este archivo install.php\\n";
    
} catch (Exception $e) {
    echo "\\n❌ Error durante la instalación: " . $e->getMessage() . "\\n";
}

echo "</pre>";';

createFile($BASE_DIR . '/install.php', $install_content);

// ===========================================
// RESUMEN FINAL
// ===========================================
echo "</pre>";
echo "<div style='background:#d4edda;color:#155724;padding:15px;border-radius:5px;margin-top:20px;'>";
echo "<h2>✅ Instalación Completada</h2>";
echo "<p><strong>Se crearon:</strong></p>";
echo "<ul>";
echo "<li>$CREATED_DIRS carpetas</li>";
echo "<li>$CREATED_FILES archivos</li>";
echo "</ul>";
echo "<p><strong>Siguientes pasos:</strong></p>";
echo "<ol>";
echo "<li>Importa <code>db/schema.sql</code> en tu base de datos</li>";
echo "<li>Actualiza <code>config.php</code> con tus datos</li>";
echo "<li>Accede a <code>install.php</code> para completar la instalación</li>";
echo "<li>Elimina este archivo y <code>install.php</code> después de usarlos</li>";
echo "</ol>";
echo "</div>";

echo "<div style='background:#f8d7da;color:#721c24;padding:15px;border-radius:5px;margin-top:20px;'>";
echo "<h3>⚠️ Seguridad</h3>";
echo "<ul>";
echo "<li>Cambia la contraseña del admin inmediatamente</li>";
echo "<li>Configura HTTPS en tu hosting</li>";
echo "<li>Actualiza las claves de Stripe en config.php</li>";
echo "<li>Configura los permisos de carpetas correctamente</li>";
echo "</ul>";
echo "</div>";
?>