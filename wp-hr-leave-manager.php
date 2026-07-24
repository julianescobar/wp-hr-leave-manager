<?php
/**
 * Plugin Name:       WP HR Leave Manager
 * Plugin URI:        https://github.com/julianescobar/wp-hr-leave-manager
 * Description:       Gestión de vacaciones y permisos para RRHH. Integración con API REST, flujo de aprobación configurable y panel de reportes.
 * Version:           1.0.0
 * Author:            Julian Escobar
 * License:           GPL-2.0+
 * Text Domain:       wp-hr-leave-manager
 * Domain Path:       /languages
 */

declare(strict_types=1);

namespace HR\LeaveManager;

use HR\LeaveManager\Core\Plugin;

defined('ABSPATH') || exit;

if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
} else {
    spl_autoload_register(function (string $class): void {
        $prefix = 'HR\\LeaveManager\\';
        $baseDir = __DIR__ . '/src/';

        if (strncmp($prefix, $class, strlen($prefix)) !== 0) {
            return;
        }

        $relativeClass = substr($class, strlen($prefix));
        $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

        if (file_exists($file)) {
            require_once $file;
        }
    });
}

define('HR_LM_VERSION', '1.0.0');
define('HR_LM_FILE', __FILE__);
define('HR_LM_PATH', plugin_dir_path(__FILE__));
define('HR_LM_URL', plugin_dir_url(__FILE__));

function init(): void {
    static $plugin = null;
    if ($plugin === null) {
        $plugin = new Plugin();
        $plugin->boot();
    }
}

add_action('plugins_loaded', __NAMESPACE__ . '\\init');

register_activation_hook(__FILE__, function () {
    require_once __DIR__ . '/src/Core/Activator.php';
    Core\Activator::activate();
});

register_deactivation_hook(__FILE__, function () {
    require_once __DIR__ . '/src/Core/Deactivator.php';
    Core\Deactivator::deactivate();
});
