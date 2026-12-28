<?php
/* Démon Deezer : relit toutes les 20 secondes l'enceinte Alexa de chaque équipement Deezer
 * (numéro de série saisi dans la configuration), via le démon d'Alexa Premium en loopback.
 * Après une erreur, l'équipement est mis en pause 5 minutes pour ne pas surcharger Alexa Premium. */
require_once __DIR__ . '/../../../core/php/core.inc.php';

$pidFile = jeedom::getTmpFolder('deezer') . '/daemon.pid';
file_put_contents($pidFile, getmypid());
log::add('deezer_daemon', 'info', 'Démon démarré (pid ' . getmypid() . ')');

$interval = 20;
$pauseAfterError = 60;
$retryAt = array();

while (true) {
	foreach (eqLogic::byType('deezer', true) as $eq) {
		$id = $eq->getId();
		if (trim($eq->getConfiguration('serial', '')) === '') continue;
		if (isset($retryAt[$id]) && time() < $retryAt[$id]) continue;
		try {
			$eq->pollPlayer();
			$eq->clearError();
			unset($retryAt[$id]);
		} catch (Exception $e) {
			$retryAt[$id] = time() + $pauseAfterError;
			$eq->reportError($e->getMessage());
			log::add('deezer_daemon', 'warning', $eq->getHumanName() . ' : ' . $e->getMessage() . ' (nouvel essai dans 1 min)');
		}
	}
	sleep($interval);
}
