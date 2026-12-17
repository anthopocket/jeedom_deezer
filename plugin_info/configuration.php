<?php
require_once dirname(__FILE__) . '/../../../core/php/core.inc.php';
include_file('core', 'authentification', 'php');
if (!isConnect()) {
  include_file('desktop', '404', 'php');
  die();
}
?>
<form class="form-horizontal">
  <fieldset>
    <legend><i class="fas fa-user"></i> {{Compte Deezer}}</legend>
    <div class="form-group">
      <label class="col-md-4 control-label">{{ID utilisateur Deezer}}
        <sup><i class="fas fa-question-circle tooltips" title="{{Le nombre à la fin de l'adresse de votre profil : deezer.com/fr/profile/123456789. Vos playlists doivent être publiques.}}"></i></sup>
      </label>
      <div class="col-md-3">
        <input class="configKey form-control" data-l1key="userId" placeholder="123456789"/>
      </div>
    </div>

    <legend><i class="fas fa-comment"></i> {{Phrases envoyées à Alexa}}</legend>
    <div class="alert alert-info">{{Variables : {titre} et {artiste}. Laisser vide pour la phrase par défaut.}}</div>
    <?php
    foreach (deezer::phraseDefaults() as $key => $default) {
      echo '<div class="form-group">';
      echo '<label class="col-md-4 control-label">' . $default['label'] . '</label>';
      echo '<div class="col-md-5"><input class="configKey form-control" data-l1key="' . $key . '" placeholder="' . htmlspecialchars($default['text']) . '"/></div>';
      echo '</div>';
    }
    ?>
  </fieldset>
</form>
