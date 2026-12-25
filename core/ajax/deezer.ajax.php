<?php
// Répond tout de suite au widget, puis envoie l'ordre à Alexa :
// l'affichage n'attend plus le plugin Alexa.
function answerThenRun($_result, $_run) {
  ignore_user_abort(true);
  set_time_limit(60);
  session_write_close();
  $body = json_encode(array('state' => 'ok', 'result' => $_result));
  if (function_exists('fastcgi_finish_request')) {
    echo $body;
    fastcgi_finish_request();            // PHP-FPM
  } else {
    while (ob_get_level() > 0) ob_end_clean();
    header('Content-Type: application/json');
    header('Content-Encoding: none');    // évite que la compression retienne la réponse
    header('Connection: close');
    header('Content-Length: ' . strlen($body));
    echo $body;
    flush();                             // Apache + mod_php
  }
  try {
    $_run();
  } catch (Exception $e) {
    log::add('deezer', 'error', $e->getMessage());
  }
  die();
}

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
  if ($action == 'targets') {
    ajax::success(deezer::targets());
  }

  // Actions sur une Echo
  $target = explode(':', (string) init('eqLogic_id'));
  $eqLogic = deezer::byId($target[0]);
  if (!is_object($eqLogic) || $eqLogic->getEqType_name() != 'deezer') {
    throw new Exception(__('Équipement introuvable', __FILE__));
  }
  $eqLogic->useTarget($target[1] ?? null);
  if ($action == 'echo') {
    ajax::success(array('name' => $eqLogic->echoName()));
  }
  if ($action == 'state') {
    $now = $eqLogic->pbNow();
    $nowCmd = $eqLogic->getCmd(null, 'nowplaying');
    $coverCmd = $eqLogic->getCmd(null, 'cover');
    $now['label'] = is_object($nowCmd) ? $nowCmd->execCmd() : '';
    $now['cover'] = is_object($coverCmd) ? $coverCmd->execCmd() : '';
    ajax::success($now);
  }
  if ($action == 'play') {
    if (init('type') == 'quick') {
      $cmd = $eqLogic->getCmd('action', init('id'));
      $prepared = array('label' => is_object($cmd) ? $cmd->getName() : init('id'), 'cover' => '');
      $run = function () use ($eqLogic) { $eqLogic->quick(init('id')); };
    } else {
      $prepared = deezer::prepare(init('type'), init('id'));
      $run = function () use ($eqLogic, $prepared) { $eqLogic->launch($prepared); };
    }
    answerThenRun($prepared, $run);
  }
  if ($action == 'transfer') {
    $from = explode(':', (string) init('from'));
    $to = $target[1] ?? null;
    answerThenRun(true, function () use ($eqLogic, $from, $to) { $eqLogic->transfer($from[1] ?? null, $to); });
  }
  if ($action == 'control') {
    $cmd = $eqLogic->getCmd('action', init('what'));
    if (!is_object($cmd)) {
      throw new Exception(__('Commande inconnue', __FILE__) . ' : ' . init('what'));
    }
    if (init('what') == 'vol_up' || init('what') == 'vol_down') {
      $steps = max(1, min(10, intval(init('steps', 1))));
      $target = $eqLogic->volumeTarget((init('what') == 'vol_up' ? 10 : -10) * $steps);
      answerThenRun(array('volume' => $target), function () use ($eqLogic, $target) { $eqLogic->setVolume($target); });
    }
    $what = init('what');
    answerThenRun(true, function () use ($eqLogic, $what) { $eqLogic->control($what); });
  }

  throw new Exception(__('Aucune méthode correspondante à', __FILE__) . ' : ' . $action);
} catch (Exception $e) {
  ajax::error(displayException($e), $e->getCode());
}
