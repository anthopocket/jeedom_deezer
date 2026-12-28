<?php
/* Démon Deezer : relit l'enceinte Alexa de chaque équipement Deezer (numéro de série saisi dans la configuration),
 * via le démon d'Alexa Premium en loopback : à la fin du morceau en cours (sinon chaque minute),
 * et 20 s après chaque action faite depuis le plugin.
 * Après une erreur, l'équipement est mis en pause 5 minutes pour ne pas surcharger Alexa Premium. */
require_once __DIR__ . '/../../../core/php/core.inc.php';

$pidFile = jeedom::getTmpFolder('deezer') . '/daemon.pid';
file_put_contents($pidFile, getmypid());
log::add('deezer_daemon', 'info', 'Démon démarré (pid ' . getmypid() . ')');

$pauseAfterError = 60;
$retryAt = array();
$nextAt = array();
$eqs = array();
$eqsAt = 0;

// Boucle à la seconde : chaque enceinte est relue quand son morceau se termine, et 20 s pile après une action
while (true) {
	$now = time();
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
		$nextAt[$id] = $now + 60;
		try {
			$nextAt[$id] = $now + intval($eq->pollPlayer());
			$eq->clearError();
			unset($retryAt[$id]);
		} catch (Exception $e) {
			$retryAt[$id] = time() + $pauseAfterError;
			$eq->reportError($e->getMessage());
			log::add('deezer_daemon', 'warning', $eq->getHumanName() . ' : ' . $e->getMessage() . ' (nouvel essai dans 1 min)');
		}
	}
	sleep(1);
}
