<?php

/* This file is part of Jeedom.
*
* Jeedom is free software: you can redistribute it and/or modify
* it under the terms of the GNU General Public License as published by
* the Free Software Foundation, either version 3 of the License, or
* (at your option) any later version.
*
* Jeedom is distributed in the hope that it will be useful,
* but WITHOUT ANY WARRANTY; without even the implied warranty of
* MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
* GNU General Public License for more details.
*
* You should have received a copy of the GNU General Public License
* along with Jeedom. If not, see <http://www.gnu.org/licenses/>.
*/
// Les premières traductions lisent déjà la table config, avant l'enregistrement de l'autoloader.
if (PHP_SAPI !== 'cli' && substr($_SERVER['SCRIPT_FILENAME'] ?? '', -9) === '.ajax.php') {
	require_once __DIR__ . '/../class/fileLock.class.php';
	if (fileLock::isLocked('restore')) {
		require_once __DIR__ . '/../class/ajax.class.php';
		http_response_code(503);
		header('Content-Type: application/json');
		header('Cache-Control: no-store');
		header('Retry-After: 5');
		header('X-Jeedom-Restore: 1');
		ajax::error('Restauration en cours', 503);
	}
}

date_default_timezone_set('Europe/Brussels');
require_once __DIR__ . '/../../vendor/autoload.php';
include_file('core', 'jeedom', 'config');

/**
 * Autoload function for specific Jeedom classes
 * this function is called after the default Composer autoloader
 * it will load specific classes such as Cmd, Real, etc.
 * for plugins that do not use namespaces or Composer autoloading
 */
function jeedomAutoload($_classname) {
	if (strpos($_classname, '\\') !== false || strpos($_classname, '/') !== false) {
	    return;
	}
	/* autoload for plugins : no namespace */
	$classname = str_replace(array('Real', 'Cmd'), '', $_classname);
	$plugin_active = config::byKey('active', $classname, null);
	if (($plugin_active === null || $plugin_active == '' || $plugin_active == 0) && strpos($classname, '_') !== false) {
		$classname = explode('_', $classname)[0];
		$plugin_active = config::byKey('active', $classname, null);
	}
	if ($plugin_active == 1) {
		try {
			if ($classname !== $_classname && file_exists(__DIR__ . "/../../plugins/$classname/core/class/$_classname.class.php")) {
				include_file('core', $_classname, 'class', $classname);
			} else {
				include_file('core', $classname, 'class', $classname);
			}
		} catch (\Throwable $e) {
			log::add('plugin', 'error', $e->getMessage());
		}
	}
}

// Composer's autoloader (registered via vendor/autoload.php above) runs first.
// jeedomAutoload is a fallback for legacy plugin classes without namespace.
spl_autoload_register('jeedomAutoload');

try {
	$configs = config::byKeys(array('timezone', 'log::level'));
	if (isset($configs['timezone'])) {
		date_default_timezone_set($configs['timezone']);
	}
} catch (\Throwable $e) {
	log::add('core', 'error', 'core.inc.php : Error setting timezone: ' . $e->getMessage());
}

try {
	if (isset($configs['log::level'])) {
		log::define_error_reporting($configs['log::level']);
	}
} catch (\Throwable $e) {
	log::add('core', 'error', 'core.inc.php : Error setting log level: ' . $e->getMessage());
}