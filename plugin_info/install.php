<?php
require_once dirname(__FILE__) . '/../../../core/php/core.inc.php';

function deezer_install() {
}

function deezer_update() {
  // Recrée les commandes manquantes après une mise à jour
  foreach (eqLogic::byType('deezer') as $eqLogic) {
    $eqLogic->save();
  }
}

function deezer_remove() {
}
