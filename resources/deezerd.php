<?php
/* Démon Deezer : relit toutes les 20 secondes (et 20 s après une action faite depuis le plugin) l'enceinte Alexa de chaque équipement Deezer
 * (numéro de série saisi dans la configuration), via le démon d'Alexa Premium en loopback.
 * Après une erreur, l'équipement est mis en pause 5 minutes pour ne pas surcharger Alexa Premium. */
require_once __DIR__ . '/../../../core/php/core.inc.php';

$pidFile = jeedom::getTmpFolder('deezer') . '/daemon.pid';
file_put_contents($pidFile, getmypid());
log::add('deezer_daemon', 'info', 'Démon démarré (pid ' . getmypid() . ')');

// Si PHP s'arrête tout seul (erreur fatale, mémoire), on le note dans le log avant de mourir
register_shutdown_function(function () {
	$err = error_get_last();
	$msg = $err ? ' : ' . $err['message'] . ' (' . basename($err['file']) . ':' . $err['line'] . ')' : '';
	log::add('deezer_daemon', 'error', 'Démon arrêté' . $msg);
});

$interval = 20;
$pauseAfterError = 60;
$retryAt = array();
$nextAt = array();
$eqs = array();
$eqsAt = 0;

// Boucle à la seconde : chaque enceinte est relue toutes les 20 s, et 20 s pile après une action faite depuis le plugin
while (true) {
	$now = time();
	try {
		if ($now - $eqsAt >= 60) { // liste des équipements relue chaque minute
			$eqs = eqLogic::byType('deezer', true);
			$eqsAt = $now;
		}
		foreach ($eqs as $eq) {
			$id = $eq->getId();
			if (trim($eq->getConfiguration('serial', '')) === '') continue;
			if (isset($retryAt[$id]) && $now < $retryAt[$id]) continue;
			$asked = intval(cache::byKey('deezer::pollat::' . $id)->getValue(0));
			$due = isset($nextAt[$id]) ? $nextAt[$id] : 0;
			if ($asked > 0 && $asked <= $now) {
				$due = 0;
				cache::delete('deezer::pollat::' . $id);
			}
			if ($now < $due) continue;
			$nextAt[$id] = $now + $interval;
			try {
				$eq->pollPlayer();
				$eq->clearError();
				unset($retryAt[$id]);
			} catch (Throwable $e) {
				$retryAt[$id] = time() + $pauseAfterError;
				try { $eq->reportError($e->getMessage()); } catch (Throwable $ignored) { }
				log::add('deezer_daemon', 'warning', $eq->getHumanName() . ' : ' . $e->getMessage() . ' (nouvel essai dans 1 min)');
			}
		}
	} catch (Throwable $t) {
		// Le démon ne doit jamais s'arrêter : on journalise et on continue
		log::add('deezer_daemon', 'error', 'Erreur interne : ' . $t->getMessage() . ' (' . basename($t->getFile()) . ':' . $t->getLine() . ')');
	}
	sleep(1);
}
