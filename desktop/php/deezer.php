<?php
if (!isConnect('admin')) {
  throw new Exception('{{401 - Accès non autorisé}}');
}
$plugin = plugin::byId('deezer');
sendVarToJS('eqType', $plugin->getId());
$eqLogics = eqLogic::byType($plugin->getId());
?>

<div class="row row-overflow">
  <div class="col-xs-12 eqLogicThumbnailDisplay">
    <legend><i class="fas fa-cog"></i> {{Gestion}}</legend>
    <div class="eqLogicThumbnailContainer">
      <div class="cursor eqLogicAction logoPrimary" data-action="add">
        <i class="fas fa-plus-circle"></i>
        <br>
        <span>{{Ajouter une Echo}}</span>
      </div>
      <div class="cursor eqLogicAction logoSecondary" data-action="gotoPluginConf">
        <i class="fas fa-wrench"></i>
        <br>
        <span>{{Configuration}}</span>
      </div>
    </div>
    <legend><i class="fas fa-music"></i> {{Mes Echo}}</legend>
    <?php
    if (count($eqLogics) == 0) {
      echo '<br><div class="text-center" style="font-size:1.2em;font-weight:bold;">{{Aucune Echo : cliquez sur Ajouter une Echo}}</div>';
    } else {
      echo '<div class="input-group" style="margin:5px;">';
      echo '<input class="form-control roundedLeft" placeholder="{{Rechercher}}" id="in_searchEqlogic">';
      echo '<div class="input-group-btn">';
      echo '<a id="bt_resetSearch" class="btn" style="width:30px"><i class="fas fa-times"></i></a>';
      echo '<a class="btn roundedRight hidden" id="bt_pluginDisplayAsTable" data-coreSupport="1" data-state="0"><i class="fas fa-grip-lines"></i></a>';
      echo '</div></div>';
      echo '<div class="eqLogicThumbnailContainer">';
      foreach ($eqLogics as $eqLogic) {
        $opacity = ($eqLogic->getIsEnable()) ? '' : 'disableCard';
        echo '<div class="eqLogicDisplayCard cursor ' . $opacity . '" data-eqLogic_id="' . $eqLogic->getId() . '">';
        echo '<img src="' . $plugin->getPathImgIcon() . '">';
        echo '<br>';
        echo '<span class="name">' . $eqLogic->getHumanName(true, true) . '</span>';
        echo '</div>';
      }
      echo '</div>';
    }
    ?>
  </div>

  <div class="col-xs-12 eqLogic" style="display: none;">
    <div class="input-group pull-right" style="display:inline-flex;">
      <span class="input-group-btn">
        <a class="btn btn-sm btn-default eqLogicAction roundedLeft" data-action="configure"><i class="fas fa-cogs"></i><span class="hidden-xs"> {{Configuration avancée}}</span></a><a class="btn btn-sm btn-success eqLogicAction" data-action="save"><i class="fas fa-check-circle"></i> {{Sauvegarder}}</a><a class="btn btn-sm btn-danger eqLogicAction roundedRight" data-action="remove"><i class="fas fa-minus-circle"></i> {{Supprimer}}</a>
      </span>
    </div>
    <ul class="nav nav-tabs" role="tablist">
      <li role="presentation"><a href="#" class="eqLogicAction" aria-controls="home" role="tab" data-toggle="tab" data-action="returnToThumbnailDisplay"><i class="fas fa-arrow-circle-left"></i></a></li>
      <li role="presentation" class="active"><a href="#eqlogictab" aria-controls="home" role="tab" data-toggle="tab"><i class="fas fa-tachometer-alt"></i> {{Équipement}}</a></li>
      <li role="presentation"><a href="#commandtab" aria-controls="profile" role="tab" data-toggle="tab"><i class="fas fa-list"></i> {{Commandes}}</a></li>
    </ul>
    <div class="tab-content">
      <div role="tabpanel" class="tab-pane active" id="eqlogictab">
        <br>
        <form class="form-horizontal">
          <fieldset>
            <div class="form-group">
              <label class="col-sm-3 control-label">{{Nom de l'équipement}}</label>
              <div class="col-sm-4">
                <input type="text" class="eqLogicAttr form-control" data-l1key="id" style="display:none;">
                <input type="text" class="eqLogicAttr form-control" data-l1key="name" placeholder="{{Nom de l'équipement}}">
              </div>
            </div>
            <div class="form-group">
              <label class="col-sm-3 control-label">{{Objet parent}}</label>
              <div class="col-sm-4">
                <select class="eqLogicAttr form-control" data-l1key="object_id">
                  <option value="">{{Aucun}}</option>
                  <?php
                  $options = '';
                  foreach ((jeeObject::buildTree(null, false)) as $object) {
                    $options .= '<option value="' . $object->getId() . '">' . str_repeat('&nbsp;&nbsp;', $object->getConfiguration('parentNumber')) . $object->getName() . '</option>';
                  }
                  echo $options;
                  ?>
                </select>
              </div>
            </div>
            <div class="form-group">
              <label class="col-sm-3 control-label">{{Catégorie}}</label>
              <div class="col-sm-9">
                <?php
                foreach (jeedom::getConfiguration('eqLogic:category') as $key => $value) {
                  echo '<label class="checkbox-inline"><input type="checkbox" class="eqLogicAttr" data-l1key="category" data-l2key="' . $key . '">' . $value['name'] . '</label>';
                }
                ?>
              </div>
            </div>
            <div class="form-group">
              <label class="col-sm-3 control-label">{{Options}}</label>
              <div class="col-sm-7">
                <label class="checkbox-inline"><input type="checkbox" class="eqLogicAttr" data-l1key="isEnable" checked>{{Activer}}</label>
                <label class="checkbox-inline"><input type="checkbox" class="eqLogicAttr" data-l1key="isVisible" checked>{{Visible}}</label>
              </div>
            </div>
            <legend><i class="fas fa-volume-up"></i> {{Où jouer : Echo et groupes proposés}}</legend>
            <div class="alert alert-info">{{Cochez les Echo et les groupes du plugin Alexa à proposer dans le sélecteur du widget et des tuiles. Le premier coché est utilisé par défaut (et par les scénarios). Un groupe multipièce (ex. Partout) n'a pas de Commande Texte : la musique est demandée à la première Echo cochée, « sur » le groupe.}}</div>
            <?php
            $alexas = array();
            if (class_exists('alexaapiv2')) {
              foreach (eqLogic::byType('alexaapiv2', true) as $a) {
                if (!is_object($a->getCmd('action', 'setSpeakerVolume'))) continue;
                $alexas[] = $a;
              }
            }
            if (count($alexas) == 0) {
              echo '<div class="alert alert-warning">{{Aucune Echo trouvée dans le plugin Alexa (alexaapiv2).}}</div>';
            }
            foreach ($alexas as $a) {
              $hasText = is_object($a->getCmd('action', 'sendTextCommand'));
              echo '<div class="form-group">';
              echo '<label class="col-sm-3 control-label">' . $a->getHumanName(true, true) . '</label>';
              echo '<div class="col-sm-2"><label class="checkbox-inline"><input type="checkbox" class="eqLogicAttr" data-l1key="configuration" data-l2key="target_' . $a->getId() . '">' . ($hasText ? '{{Echo}}' : '{{Groupe}}') . '</label></div>';
              if (!$hasText) {
                $ph = trim(preg_replace('/^alexa\s+/i', '', $a->getName()));
                echo '<div class="col-sm-3"><input type="text" class="eqLogicAttr form-control input-sm" data-l1key="configuration" data-l2key="groupname_' . $a->getId() . '" placeholder="' . htmlspecialchars($ph) . '" title="{{Nom exact du groupe dans l\'appli Alexa}}"></div>';
              }
              echo '</div>';
            }
            if (class_exists('alexaplayer')) {
              echo '<legend><i class="fas fa-compact-disc"></i> {{Lecteur Alexa (état, titre et pochette)}}</legend>';
              echo '<div class="alert alert-info">{{Choisissez l\'équipement du plugin Alexa Lecteur qui suit l\'enceinte. Deezer recale alors son état et sa pochette sur ce qui joue réellement.}}</div>';
              echo '<div class="form-group"><label class="col-sm-3 control-label">{{Équipement Alexa Lecteur}}</label>';
              echo '<div class="col-sm-5"><select class="eqLogicAttr form-control input-sm" data-l1key="configuration" data-l2key="player"><option value="">{{Aucun (estimation)}}</option>';
              foreach (eqLogic::byType('alexaplayer', true) as $pl) {
                echo '<option value="' . $pl->getId() . '">' . htmlspecialchars($pl->getHumanName(true, true)) . '</option>';
              }
              echo '</select></div></div>';
            }
            ?>
          </fieldset>
        </form>
      </div>

      <div role="tabpanel" class="tab-pane" id="commandtab">
        <br>
        <div class="table-responsive">
          <table id="table_cmd" class="table table-bordered table-condensed">
            <thead>
              <tr>
                <th class="hidden-xs" style="min-width:50px;width:70px;">ID</th>
                <th style="min-width:200px;width:350px;">{{Nom}}</th>
                <th>{{Type}}</th>
                <th>{{Valeur}}</th>
                <th style="min-width:260px;width:310px;">{{Options}}</th>
                <th style="min-width:80px;width:200px;">{{Actions}}</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include_file('desktop', 'deezer', 'js', 'deezer'); ?>
<?php include_file('core', 'plugin.template', 'js'); ?>
