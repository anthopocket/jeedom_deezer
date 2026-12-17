<?php
try {
  require_once dirname(__FILE__) . '/../../../../core/php/core.inc.php';
  include_file('core', 'authentification', 'php');
  if (!isConnect()) {
    throw new Exception(__('401 - Accès non autorisé', __FILE__));
  }
  ajax::init();

  $action = init('action');

  // Navigation : home, explore, library, search, genre, playlist, album, artist, radio, podcast
  if ($action == 'view') {
    ajax::success(deezer::view(init('view'), init('id'), init('q')));
  }

  // Actions sur une Echo
  $eqLogic = deezer::byId(init('eqLogic_id'));
  if (!is_object($eqLogic) || $eqLogic->getEqType_name() != 'deezer') {
    throw new Exception(__('Équipement introuvable', __FILE__));
  }
  if ($action == 'play') {
    if (init('type') == 'quick') {
      ajax::success($eqLogic->quick(init('id')));
    }
    ajax::success($eqLogic->playItem(init('type'), init('id')));
  }
  if ($action == 'control') {
    $cmd = $eqLogic->getCmd('action', init('what'));
    if (!is_object($cmd)) {
      throw new Exception(__('Commande inconnue', __FILE__) . ' : ' . init('what'));
    }
    $cmd->execCmd();
    ajax::success(true);
  }

  throw new Exception(__('Aucune méthode correspondante à', __FILE__) . ' : ' . $action);
} catch (Exception $e) {
  ajax::error(displayException($e), $e->getCode());
}
