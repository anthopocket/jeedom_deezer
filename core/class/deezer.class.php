<?php
/* Plugin Deezer pour Jeedom
 * - Parcourt tout ce que l'API publique de Deezer propose (sans compte développeur)
 * - Lance la lecture sur une Echo en envoyant une phrase exacte à la
 *   « Commande Texte » du plugin Alexa choisie dans l'équipement.
 * Pas de démon, pas de dépendance, rien d'exposé sur Internet.
 */
require_once __DIR__ . '/../../../../core/php/core.inc.php';

class deezer extends eqLogic {

  /* ================= Phrases envoyées à Alexa ================= */

  public static function phraseDefaults() {
    return array(
      'tpl_track'      => array('label' => __('Titre', __FILE__), 'text' => 'joue {titre} de {artiste} sur Deezer'),
      'tpl_album'      => array('label' => __('Album', __FILE__), 'text' => "joue l'album {titre} de {artiste} sur Deezer"),
      'tpl_artist'     => array('label' => __('Artiste', __FILE__), 'text' => 'joue {artiste} sur Deezer'),
      'tpl_playlist'   => array('label' => __('Playlist', __FILE__), 'text' => 'joue la playlist {titre} sur Deezer'),
      'tpl_myplaylist' => array('label' => __('Ma playlist', __FILE__), 'text' => 'joue ma playlist {titre} sur Deezer'),
      'tpl_radio'      => array('label' => __('Mix / radio Deezer', __FILE__), 'text' => 'joue le mix {titre} sur Deezer'),
      'tpl_podcast'    => array('label' => __('Podcast', __FILE__), 'text' => 'joue le podcast {titre} sur Deezer'),
      'tpl_episode'    => array('label' => __('Épisode de podcast', __FILE__), 'text' => "joue l'épisode {titre} du podcast {artiste} sur Deezer"),
      'tpl_flow'       => array('label' => __('Flow', __FILE__), 'text' => 'joue mon Flow sur Deezer'),
      'tpl_favorites'  => array('label' => __('Coups de cœur', __FILE__), 'text' => 'joue mes coups de cœur sur Deezer'),
      'tpl_pause'      => array('label' => __('Pause', __FILE__), 'text' => 'pause'),
      'tpl_resume'     => array('label' => __('Reprendre', __FILE__), 'text' => 'reprends la musique'),
      'tpl_next'       => array('label' => __('Suivant', __FILE__), 'text' => 'chanson suivante'),
      'tpl_previous'   => array('label' => __('Précédent', __FILE__), 'text' => 'chanson précédente'),
      'tpl_shuffle'    => array('label' => __('Aléatoire', __FILE__), 'text' => 'active la lecture aléatoire'),
      'tpl_shuffle_off' => array('label' => __('Aléatoire : désactiver', __FILE__), 'text' => 'désactive la lecture aléatoire'),
      'tpl_repeat'     => array('label' => __('Répéter', __FILE__), 'text' => 'active la répétition'),
      'tpl_repeat_off' => array('label' => __('Répéter : désactiver', __FILE__), 'text' => 'désactive la répétition'),
      'tpl_group'      => array('label' => __('Ajout pour un groupe multipièce', __FILE__), 'text' => 'sur {groupe}'),
    );
  }

  public static function phrase($_key, $_title = '', $_artist = '') {
    $defaults = self::phraseDefaults();
    $text = trim(config::byKey($_key, 'deezer', ''));
    if ($text == '') $text = $defaults[$_key]['text'];
    return trim(str_replace(array('{titre}', '{artiste}'), array($_title, $_artist), $text));
  }

  // Retire ce qu'Alexa comprend mal : "(Remastered 2011)", "[Live]", "- Radio Edit"...
  private static function clean($_text) {
    $text = preg_replace('/\s*[\(\[].*?[\)\]]/u', '', $_text);
    $text = preg_replace('/\s+-\s+.*$/u', '', $text);
    return trim($text) != '' ? trim($text) : trim($_text);
  }

  /* ================= API Deezer (publique) ================= */

  public static function api($_path, $_params = array()) {
    $url = 'https://api.deezer.com/' . ltrim($_path, '/');
    if (count($_params) > 0) $url .= '?' . http_build_query($_params);
    $cacheKey = 'deezer::' . md5($url);
    $cached = cache::byKey($cacheKey)->getValue('');
    if ($cached != '') return json_decode($cached, true);

    $ch = curl_init($url);
    curl_setopt_array($ch, array(
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_CONNECTTIMEOUT => 5,
      CURLOPT_TIMEOUT => 10,
      CURLOPT_HTTPHEADER => array('Accept-Language: fr'),
    ));
    $response = curl_exec($ch);
    $error = curl_error($ch);
    curl_close($ch);
    if ($response === false) {
      throw new Exception(__('Deezer injoignable', __FILE__) . ' : ' . $error);
    }
    $data = json_decode($response, true);
    if (!is_array($data)) {
      throw new Exception(__('Réponse Deezer illisible', __FILE__));
    }
    if (isset($data['error'])) {
      throw new Exception('Deezer : ' . ($data['error']['message'] ?? json_encode($data['error'])));
    }
    cache::set($cacheKey, $response, 600); // 10 min
    return $data;
  }

  private static function userId() {
    return trim(config::byKey('userId', 'deezer'));
  }

  private static function duration($_s) {
    if (!isset($_s)) return '';
    return gmdate($_s >= 3600 ? 'G:i:s' : 'i:s', intval($_s));
  }

  // Met chaque objet Deezer au même format pour le widget
  public static function item($_type, $_d) {
    if (!is_array($_d) || !isset($_d['id'])) return null;
    $it = array('type' => $_type, 'id' => $_d['id'], 'title' => '', 'sub' => '', 'img' => '', 'big' => '');
    switch ($_type) {
      case 'track':
        $it['title'] = $_d['title'] ?? '';
        $it['sub'] = $_d['artist']['name'] ?? '';
        $it['img'] = $_d['album']['cover_small'] ?? '';
        $it['big'] = $_d['album']['cover_medium'] ?? '';
        $it['duration'] = self::duration($_d['duration'] ?? null);
        $it['explicit'] = !empty($_d['explicit_lyrics']) ? 1 : 0;
        $it['artist'] = $_d['artist']['name'] ?? '';
        break;
      case 'album':
        $it['title'] = $_d['title'] ?? '';
        $it['sub'] = $_d['artist']['name'] ?? (isset($_d['release_date']) ? substr($_d['release_date'], 0, 4) : '');
        $it['artist'] = $_d['artist']['name'] ?? '';
        $it['img'] = $_d['cover_small'] ?? '';
        $it['big'] = $_d['cover_medium'] ?? '';
        break;
      case 'artist':
        $it['title'] = $_d['name'] ?? '';
        $it['sub'] = isset($_d['nb_fan']) ? number_format($_d['nb_fan'], 0, ',', ' ') . ' fans' : __('Artiste', __FILE__);
        $it['img'] = $_d['picture_small'] ?? '';
        $it['big'] = $_d['picture_medium'] ?? '';
        break;
      case 'playlist':
        $owner = $_d['creator'] ?? ($_d['user'] ?? array());
        $it['title'] = $_d['title'] ?? '';
        $it['sub'] = isset($_d['nb_tracks']) ? $_d['nb_tracks'] . ' ' . __('titres', __FILE__) : ($owner['name'] ?? '');
        $it['img'] = $_d['picture_small'] ?? '';
        $it['big'] = $_d['picture_medium'] ?? '';
        $it['mine'] = (self::userId() != '' && isset($owner['id']) && (string) $owner['id'] == self::userId()) ? 1 : 0;
        $it['artist'] = $owner['name'] ?? '';
        break;
      case 'radio':
        $it['title'] = $_d['title'] ?? '';
        $it['sub'] = __('Mix', __FILE__);
        $it['img'] = $_d['picture_small'] ?? '';
        $it['big'] = $_d['picture_medium'] ?? '';
        break;
      case 'podcast':
        $it['title'] = $_d['title'] ?? '';
        $it['sub'] = isset($_d['fans']) ? number_format($_d['fans'], 0, ',', ' ') . ' fans' : __('Podcast', __FILE__);
        $it['img'] = $_d['picture_small'] ?? '';
        $it['big'] = $_d['picture_medium'] ?? '';
        break;
      case 'episode':
        $it['title'] = $_d['title'] ?? '';
        $it['sub'] = trim(substr($_d['release_date'] ?? '', 0, 10) . ' · ' . self::duration($_d['duration'] ?? null), ' ·');
        $it['img'] = $_d['picture_small'] ?? ($_d['podcast']['picture_small'] ?? '');
        $it['big'] = $_d['picture_medium'] ?? ($_d['podcast']['picture_medium'] ?? '');
        $it['artist'] = $_d['podcast']['title'] ?? '';
        break;
      case 'genre':
        $it['title'] = $_d['name'] ?? '';
        $it['img'] = $_d['picture_small'] ?? '';
        $it['big'] = $_d['picture_medium'] ?? '';
        break;
      default:
        return null;
    }
    // Mémorisé 1 h : un clic sur cet élément n'aura pas besoin de rappeler Deezer
    $known = cache::byKey('deezer::it::' . $_type . '::' . $it['id'])->getValue('');
    $keep = array('title' => $it['title'], 'artist' => $it['artist'] ?? '', 'cover' => $it['big'], 'mine' => $it['mine'] ?? 0);
    if ($known == '' || ($keep['artist'] != '' && $keep['cover'] != '')) {
      cache::set('deezer::it::' . $_type . '::' . $it['id'], json_encode($keep), 3600);
    }
    return $it;
  }

  // Une rubrique du widget. En cas d'erreur (ex. donnée privée), la rubrique est simplement omise.
  private static function section($_title, $_layout, $_path, $_type, $_params = array(), $_key = null, $_max = null) {
    try {
      $data = self::api($_path, $_params);
      $raw = ($_key === null) ? ($data['data'] ?? array()) : ($data[$_key]['data'] ?? array());
      $items = array();
      foreach ($raw as $d) {
        $it = self::item($_type, $d);
        if ($it !== null) $items[] = $it;
      }
      if ($_max !== null) $items = array_slice($items, 0, $_max);
      if (count($items) == 0) return null;
      return array('title' => $_title, 'layout' => $_layout, 'items' => $items);
    } catch (Exception $e) {
      log::add('deezer', 'debug', $_path . ' : ' . $e->getMessage());
      return null;
    }
  }

  /* ================= Vues du widget ================= */

  // layouts : list (lignes), row (carrousel), round (carrousel rond), grid (tuiles), quick (raccourcis)
  public static function view($_view, $_id = '', $_q = '') {
    $id = intval($_id);
    $head = null;
    $s = array();
    switch ($_view) {

      case 'home':
        $s[] = array('title' => '', 'layout' => 'quick', 'items' => array(
          array('type' => 'quick', 'id' => 'flow', 'title' => 'Flow', 'icon' => 'fas fa-water'),
          array('type' => 'quick', 'id' => 'favorites', 'title' => __('Coups de cœur', __FILE__), 'icon' => 'fas fa-heart'),
        ));
        if (self::userId() != '') {
          $s[] = self::section(__('Mes playlists', __FILE__), 'row', 'user/' . self::userId() . '/playlists', 'playlist', array('limit' => 20));
        }
        $s[] = self::section(__('Nouveautés', __FILE__), 'row', 'editorial/0/releases', 'album', array('limit' => 20));
        $s[] = self::section(__('Top titres', __FILE__), 'list', 'chart/0/tracks', 'track', array('limit' => 10));
        $s[] = self::section(__('Top albums', __FILE__), 'row', 'chart/0/albums', 'album', array('limit' => 20));
        $s[] = self::section(__('Playlists du moment', __FILE__), 'row', 'chart/0/playlists', 'playlist', array('limit' => 20));
        $s[] = self::section(__('Top artistes', __FILE__), 'round', 'chart/0/artists', 'artist', array('limit' => 20));
        $s[] = self::section(__('Top mixes', __FILE__), 'row', 'radio/top', 'radio', array('limit' => 20));
        break;

      case 'explore':
        $s[] = self::section(__('Genres', __FILE__), 'grid', 'genre', 'genre');
        $s[] = self::section(__('Mixes', __FILE__), 'grid', 'radio', 'radio', array('limit' => 100));
        break;

      case 'genre':
        $g = self::api('genre/' . $id);
        $head = array('type' => 'genre', 'id' => $id, 'title' => $g['name'] ?? '', 'sub' => __('Genre', __FILE__),
          'img' => $g['picture_big'] ?? ($g['picture_medium'] ?? ''));
        $s[] = self::section(__('Nouveautés', __FILE__), 'row', 'editorial/' . $id . '/releases', 'album', array('limit' => 20));
        $s[] = self::section(__('Top titres', __FILE__), 'list', 'editorial/' . $id . '/charts', 'track', array(), 'tracks', 10);
        $s[] = self::section(__('Top albums', __FILE__), 'row', 'editorial/' . $id . '/charts', 'album', array(), 'albums');
        $s[] = self::section(__('Playlists', __FILE__), 'row', 'editorial/' . $id . '/charts', 'playlist', array(), 'playlists');
        $s[] = self::section(__('Artistes', __FILE__), 'round', 'genre/' . $id . '/artists', 'artist');
        $s[] = self::section(__('Mixes', __FILE__), 'row', 'genre/' . $id . '/radios', 'radio');
        break;

      case 'library':
        if (self::userId() == '') {
          throw new Exception(__("Renseignez votre ID utilisateur Deezer dans la configuration du plugin", __FILE__));
        }
        $u = 'user/' . self::userId();
        $s[] = array('title' => '', 'layout' => 'quick', 'items' => array(
          array('type' => 'quick', 'id' => 'flow', 'title' => 'Flow', 'icon' => 'fas fa-water'),
          array('type' => 'quick', 'id' => 'favorites', 'title' => __('Coups de cœur', __FILE__), 'icon' => 'fas fa-heart'),
        ));
        $s[] = self::section(__('Mes playlists', __FILE__), 'list', $u . '/playlists', 'playlist', array('limit' => 100));
        $s[] = self::section(__('Mes albums', __FILE__), 'row', $u . '/albums', 'album', array('limit' => 50));
        $s[] = self::section(__('Mes artistes', __FILE__), 'round', $u . '/artists', 'artist', array('limit' => 50));
        $s[] = self::section(__('Mes titres coups de cœur', __FILE__), 'list', $u . '/tracks', 'track', array('limit' => 100));
        $s[] = self::section(__('Mes titres les plus écoutés', __FILE__), 'list', $u . '/charts/tracks', 'track', array('limit' => 25));
        break;

      case 'search':
        $q = trim($_q);
        if ($q == '') break;
        $types = array('track' => array(__('Titres', __FILE__), 'list'), 'artist' => array(__('Artistes', __FILE__), 'round'),
          'album' => array(__('Albums', __FILE__), 'row'), 'playlist' => array(__('Playlists', __FILE__), 'row'),
'radio' => array(__('Mixes', __FILE__), 'row'));
        $only = isset($types[$_id]) ? $_id : '';
        foreach ($types as $type => $t) {
          if ($only != '' && $only != $type) continue;
          $limit = ($only != '') ? 50 : (($type == 'track') ? 6 : 15);
          $s[] = self::section($t[0], ($only != '') ? 'list' : $t[1], 'search/' . $type, $type, array('q' => $q, 'limit' => $limit));
        }
        break;

      case 'playlist':
        $d = self::api('playlist/' . $id);
        $head = array('type' => 'playlist', 'id' => $id, 'title' => $d['title'] ?? '',
          'sub' => trim(($d['creator']['name'] ?? '') . ' · ' . ($d['nb_tracks'] ?? 0) . ' ' . __('titres', __FILE__)
            . ' · ' . self::duration($d['duration'] ?? null), ' ·'),
          'desc' => $d['description'] ?? '', 'img' => $d['picture_big'] ?? ($d['picture_medium'] ?? ''));
        $s[] = self::section('', 'list', 'playlist/' . $id . '/tracks', 'track', array('limit' => 200));
        break;

      case 'album':
        $d = self::api('album/' . $id);
        $head = array('type' => 'album', 'id' => $id, 'title' => $d['title'] ?? '',
          'sub' => trim(($d['artist']['name'] ?? '') . ' · ' . substr($d['release_date'] ?? '', 0, 4) . ' · '
            . ($d['nb_tracks'] ?? '') . ' ' . __('titres', __FILE__), ' ·'),
          'desc' => $d['label'] ?? '', 'img' => $d['cover_big'] ?? ($d['cover_medium'] ?? ''),
          'artist' => isset($d['artist']['id']) ? array('id' => $d['artist']['id'], 'name' => $d['artist']['name'] ?? '') : null);
        $items = array();
        foreach ($d['tracks']['data'] ?? array() as $t) {
          $t['album'] = array('cover_small' => $d['cover_small'] ?? '', 'cover_medium' => $d['cover_medium'] ?? '');
          $it = self::item('track', $t);
          if ($it !== null) $items[] = $it;
        }
        $s[] = array('title' => '', 'layout' => 'list', 'items' => $items, 'numbered' => 1);
        break;

      case 'artist':
        $d = self::api('artist/' . $id);
        $head = array('type' => 'artist', 'id' => $id, 'title' => $d['name'] ?? '',
          'sub' => trim((isset($d['nb_fan']) ? number_format($d['nb_fan'], 0, ',', ' ') . ' fans' : '') . ' · '
            . ($d['nb_album'] ?? '') . ' ' . __('albums', __FILE__), ' ·'),
          'img' => $d['picture_big'] ?? ($d['picture_medium'] ?? ''), 'round' => 1);
        $s[] = self::section(__('Titres populaires', __FILE__), 'list', 'artist/' . $id . '/top', 'track', array('limit' => 10));
        $s[] = self::section(__('Discographie', __FILE__), 'row', 'artist/' . $id . '/albums', 'album', array('limit' => 50));
        $s[] = self::section(__('Artistes similaires', __FILE__), 'round', 'artist/' . $id . '/related', 'artist', array('limit' => 20));
        $s[] = self::section(__('Playlists avec cet artiste', __FILE__), 'row', 'artist/' . $id . '/playlists', 'playlist', array('limit' => 20));
        $s[] = self::section(__('Le mix de cet artiste', __FILE__), 'list', 'artist/' . $id . '/radio', 'track', array('limit' => 25));
        break;

      case 'radio':
        $d = self::api('radio/' . $id);
        $head = array('type' => 'radio', 'id' => $id, 'title' => $d['title'] ?? '', 'sub' => __('Mix', __FILE__),
          'desc' => $d['description'] ?? '', 'img' => $d['picture_big'] ?? ($d['picture_medium'] ?? ''));
        $s[] = self::section(__('Aperçu des titres', __FILE__), 'list', 'radio/' . $id . '/tracks', 'track', array('limit' => 40));
        break;

      case 'podcast':
        $d = self::api('podcast/' . $id);
        $head = array('type' => 'podcast', 'id' => $id, 'title' => $d['title'] ?? '',
          'sub' => isset($d['fans']) ? number_format($d['fans'], 0, ',', ' ') . ' fans' : __('Podcast', __FILE__),
          'desc' => $d['description'] ?? '', 'img' => $d['picture_big'] ?? ($d['picture_medium'] ?? ''));
        $s[] = self::section(__('Épisodes', __FILE__), 'list', 'podcast/' . $id . '/episodes', 'episode', array('limit' => 50));
        break;

      default:
        throw new Exception(__('Vue inconnue', __FILE__) . ' : ' . $_view);
    }
    return array('head' => $head, 'sections' => array_values(array_filter($s)));
  }

  public static function myPlaylists() {
    if (self::userId() == '') return array();
    $sec = self::section('', 'list', 'user/' . self::userId() . '/playlists', 'playlist', array('limit' => 100));
    return is_array($sec) ? $sec['items'] : array();
  }

  /* ================= Lecture ================= */

  // Prépare la phrase exacte : depuis le cache (élément déjà affiché), sinon relu chez Deezer par son ID
  public static function prepare($_type, $_id) {
    $types = array('track', 'album', 'artist', 'playlist', 'radio', 'podcast', 'episode');
    if (!in_array($_type, $types)) {
      throw new Exception(__('Type non jouable', __FILE__) . ' : ' . $_type);
    }
    $id = intval($_id);
    $known = cache::byKey('deezer::it::' . $_type . '::' . $id)->getValue('');
    $it = ($known != '') ? json_decode($known, true) : null;
    if (!is_array($it) || ($_type != 'artist' && $_type != 'radio' && $_type != 'podcast' && ($it['artist'] ?? '') == '')) {
      $full = self::item($_type, self::api($_type . '/' . $id));
      $it = array('title' => $full['title'] ?? '', 'artist' => $full['artist'] ?? '', 'cover' => $full['big'] ?? '', 'mine' => $full['mine'] ?? 0);
    }
    $title = $it['title'];
    $artist = $it['artist'] ?? '';
    if ($title == '') {
      throw new Exception(__('Élément introuvable chez Deezer', __FILE__));
    }
    switch ($_type) {
      case 'track':    $phrase = self::phrase('tpl_track', self::clean($title), $artist); break;
      case 'album':    $phrase = self::phrase('tpl_album', self::clean($title), $artist); break;
      case 'artist':   $phrase = self::phrase('tpl_artist', '', $title); $artist = ''; break;
      case 'playlist': $phrase = self::phrase(!empty($it['mine']) ? 'tpl_myplaylist' : 'tpl_playlist', $title, $artist); break;
      case 'radio':    $phrase = self::phrase('tpl_radio', $title); $artist = ''; break;
      case 'podcast':  $phrase = self::phrase('tpl_podcast', $title); $artist = ''; break;
      case 'episode':  $phrase = self::phrase('tpl_episode', $title, $artist); break;
    }
    $label = ($artist != '' && $artist != $title && $_type != 'playlist') ? $title . ' - ' . $artist : $title;
    return array('label' => $label, 'cover' => $it['cover'] ?? '', 'phrase' => $phrase, 'type' => $_type, 'id' => $id);
  }

  /* ---------- Cibles : Echo et groupes cochés dans l'équipement ---------- */

  private $alexaId = null;   // Echo / groupe visé pour cette requête

  public function useTarget($_alexaId) {
    $this->alexaId = ($_alexaId !== null && $_alexaId !== '') ? intval($_alexaId) : null;
  }

  // Echo / groupes cochés : id, nom, commande texte, réglage volume, groupe, nom du groupe
  public function targetList() {
    $list = array();
    foreach (eqLogic::byType('alexaapiv2') as $a) {
      if (!$this->getConfiguration('target_' . $a->getId())) continue;
      $text = $a->getCmd('action', 'sendTextCommand');
      $gname = trim($this->getConfiguration('groupname_' . $a->getId()));
      if ($gname == '') $gname = trim(preg_replace('/^alexa\s+/i', '', $a->getName()));
      $list[] = array('id' => $a->getId(), 'name' => is_object($text) ? $a->getName() : $gname, 'text' => is_object($text) ? $text : null,
        'volume' => $a->getCmd('action', 'setSpeakerVolume'), 'group' => !is_object($text), 'groupName' => $gname);
    }
    return $list;
  }

  private function currentTarget() {
    $list = $this->targetList();
    if (count($list) == 0) return null;
    foreach ($list as $t) {
      if ($this->alexaId !== null && $t['id'] == $this->alexaId) return $t;
    }
    return $list[0];
  }

  // Pour un groupe : on ajoute son nom à la phrase (« … sur Partout »)
  public function withTarget($_phrase) {
    $t = $this->currentTarget();
    $group = ($t !== null) ? ($t['group'] ? $t['groupName'] : '') : trim($this->getConfiguration('group'));
    if ($group == '') return $_phrase;
    return $_phrase . ' ' . str_replace('{groupe}', $group, self::phrase('tpl_group'));
  }

  // Envoie la phrase à Alexa et met à jour « En cours »
  public function launch($_prepared) {
    // Titre enregistré avant l'envoi à Alexa : il survit à un rafraîchissement de la page
    $this->checkAndUpdateCmd('nowplaying', $_prepared['label']);
    $this->checkAndUpdateCmd('cover', $_prepared['cover']);
    $this->remember(array('type' => $_prepared['type'] ?? '', 'id' => $_prepared['id'] ?? ''));
    $this->pbSet('playing');
    $start = microtime(true);
    $this->sendToAlexa($this->withTarget($_prepared['phrase']));
    log::add('deezer', 'debug', 'Envoi à Alexa : ' . round((microtime(true) - $start) * 1000) . ' ms');
  }

  private function remember($_what) {
    cache::set('deezer::last::' . $this->getId(), json_encode($_what), 86400);
  }

  // Bascule : pause sur l'ancienne enceinte, puis même lecture sur la nouvelle
  public function transfer($_fromAlexaId, $_toAlexaId) {
    $last = json_decode(cache::byKey('deezer::last::' . $this->getId())->getValue(''), true);
    if (!is_array($last) || ($last['type'] ?? '') == '') {
      throw new Exception(__('Rien à basculer : aucune lecture lancée depuis Jeedom', __FILE__));
    }
    $this->useTarget($_fromAlexaId);
    try {
      $this->control('pause');
    } catch (Exception $e) {
      log::add('deezer', 'warning', 'Pause avant bascule : ' . $e->getMessage());
    }
    $this->useTarget($_toAlexaId);
    if ($last['type'] == 'quick') {
      return $this->quick($last['id']);
    }
    return $this->playItem($last['type'], $last['id']);
  }

  public function playItem($_type, $_id) {
    $prepared = self::prepare($_type, $_id);
    $this->launch($prepared);
    return $prepared;
  }

  // Texte libre (scénarios) : on cherche chez Deezer et on prend le 1er résultat exact.
  // Préfixes : playlist:, album:, artiste:, titre:, mix:, podcast: (sans préfixe = titre)
  public function playText($_text) {
    $text = trim($_text);
    if ($text == '') throw new Exception(__('Rien à jouer', __FILE__));
    $lower = mb_strtolower($text);
    if ($lower == 'flow') return $this->quick('flow');
    if ($lower == 'coups de coeur' || $lower == 'coups de cœur') return $this->quick('favorites');
    $prefixes = array('playlist' => 'playlist', 'album' => 'album', 'artiste' => 'artist', 'artist' => 'artist',
      'titre' => 'track', 'mix' => 'radio', 'radio' => 'radio', 'podcast' => 'podcast');
    $type = 'track';
    if (preg_match('/^(\w+)\s*:\s*(.+)$/u', $text, $m) && isset($prefixes[mb_strtolower($m[1])])) {
      $type = $prefixes[mb_strtolower($m[1])];
      $text = trim($m[2]);
    }
    if ($type == 'playlist') {
      foreach (self::myPlaylists() as $p) {
        if (mb_strtolower($p['title']) == mb_strtolower($text)) {
          return $this->playItem('playlist', $p['id']);
        }
      }
    }
    $sec = self::section('', 'list', 'search/' . $type, $type, array('q' => $text, 'limit' => 1));
    if (!is_array($sec)) {
      throw new Exception(__('Aucun résultat Deezer pour', __FILE__) . ' : ' . $text);
    }
    return $this->playItem($type, $sec['items'][0]['id']);
  }

  public function quick($_what) {
    $labels = array('flow' => 'Flow', 'favorites' => __('Coups de cœur', __FILE__));
    $this->checkAndUpdateCmd('nowplaying', $labels[$_what] ?? $_what);
    $this->checkAndUpdateCmd('cover', '');
    $this->remember(array('type' => 'quick', 'id' => $_what));
    $this->pbSet('playing');
    $this->sendToAlexa($this->withTarget(self::phrase($_what == 'flow' ? 'tpl_flow' : 'tpl_favorites')));
    return array('label' => $labels[$_what] ?? $_what, 'cover' => '');
  }

  // Commande Texte : celle de l'Echo visée ; pour un groupe, celle de la première Echo cochée
  private function alexaTextCmd() {
    $t = $this->currentTarget();
    if ($t !== null) {
      if ($t['text'] !== null) return $t['text'];
      foreach ($this->targetList() as $x) {
        if ($x['text'] !== null) return $x['text'];
      }
      throw new Exception(__('Cochez au moins une Echo (avec Commande Texte) pour lancer la musique sur un groupe', __FILE__));
    }
    $human = trim($this->getConfiguration('alexaCmd'));
    if ($human == '') {
      throw new Exception(__("Cochez les Echo à utiliser dans l'équipement Deezer", __FILE__));
    }
    $cmd = cmd::byId(str_replace('#', '', cmd::humanReadableToCmd($human)));
    if (!is_object($cmd)) {
      throw new Exception(__('Commande Alexa introuvable', __FILE__) . ' : ' . $human);
    }
    return $cmd;
  }

  // Nom de l'Echo ou du groupe visé (affichage)
  public function echoName() {
    $t = $this->currentTarget();
    if ($t !== null) return $t['name'];
    $group = trim($this->getConfiguration('group'));
    if ($group != '') return $group;
    try {
      return $this->alexaTextCmd()->getEqLogic()->getName();
    } catch (Exception $e) {
      return $this->getName();
    }
  }

  public function sendToAlexa($_text) {
    $cmd = $this->alexaTextCmd();
    log::add('deezer', 'info', $this->getHumanName() . ' [' . $this->echoName() . ' via ' . $cmd->getHumanName() . '] -> « ' . $_text . ' »');
    $cmd->execCmd(array('message' => $_text, 'title' => ''));
  }

  // Exécute une commande de l'équipement en gardant l'Echo / le groupe choisi
  public function control($_logicalId, $_options = array()) {
    switch ($_logicalId) {
      case 'play':
        return $this->playText($_options['message'] ?? '');
      case 'flow':
      case 'favorites':
        return $this->quick($_logicalId);
      case 'pause':
      case 'resume':
        $phrase = self::controlPhrase($_logicalId);
        if ($phrase != '') $this->sendToAlexa($phrase);
        $this->pbSet($_logicalId == 'pause' ? 'paused' : 'playing');
        return;
      case 'next':
      case 'previous':
        // Piste suivante / précédente : commande directe sur la session (suit la file de l'album),
        // sinon la phrase vocale en secours
        $serial = trim($this->getConfiguration('serial', ''));
        try {
          if ($serial == '') throw new Exception('numéro de série non renseigné');
          self::daemonGet('controlSession?device=' . urlencode($serial) . '&command=' . $_logicalId);
        } catch (Exception $e) {
          log::add('deezer', 'warning', 'Commande directe impossible (' . $e->getMessage() . '), phrase vocale utilisée');
          $phrase = self::controlPhrase($_logicalId);
          if ($phrase != '') $this->sendToAlexa($phrase);
        }
        $this->pbSet('playing');
        return;
      case 'vol_up':
        return $this->setVolume($this->volumeTarget(10));
      case 'vol_down':
        return $this->setVolume($this->volumeTarget(-10));
      case 'volume':
        return $this->setVolume($_options['slider'] ?? 30);
      default:
        $phrase = self::controlPhrase($_logicalId);
        if ($phrase != '') $this->sendToAlexa($phrase);
    }
  }

  /* ---------- État de lecture (estimé) ----------
   * Alexa ne renvoie pas son état : Jeedom mémorise les actions faites depuis le plugin.
   * Une pause faite à la voix n'est donc pas vue. */
  // $_state : playing ou paused
  public function pbSet($_state) {
    cache::set('deezer::pb::' . $this->getId(), $_state, 86400);
    // Après une action depuis Jeedom, Alexa met quelques secondes à changer : on garde le titre choisi
    cache::set('deezer::hold::' . $this->getId(), time() + 18, 120);
    cache::set('deezer::pollat::' . $this->getId(), time() + 20, 120); // le démon relit l'enceinte 20 s après l'action
    $this->checkAndUpdateCmd('etat', $_state);
  }

  public function pbNow() {
    $state = cache::byKey('deezer::pb::' . $this->getId())->getValue('');
    return array('state' => ($state == 'playing' || $state == 'paused') ? $state : 'idle');
  }

  /* ---------- Lecture Alexa : état, titre, pochette, temps ----------
   * Le démon de ce plugin interroge le démon d'Alexa Premium (loopback) pour l'enceinte
   * dont le numéro de série est saisi dans la configuration de l'équipement. */
  public static function daemonGet($path) {
    $port = intval(config::byKey('daemon_port', 'alexaapiv2', 3467));
    $ch = curl_init('http://127.0.0.1:' . $port . '/' . ltrim($path, '/'));
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 12]);
    $res = curl_exec($ch);
    $err = curl_errno($ch) ? curl_error($ch) : null;
    curl_close($ch);
    if ($err !== null) throw new Exception('Démon Alexa Premium injoignable : ' . $err);
    $json = json_decode($res, true);
    if (!is_array($json)) throw new Exception('Réponse invalide du démon Alexa Premium');
    if (isset($json['code']) && intval($json['code']) >= 400) {
      throw new Exception('Erreur démon Alexa Premium : ' . ($json['message'] ?? $json['code']));
    }
    return $json;
  }

  // Lit l'enceinte et met à jour les commandes Deezer
  public function pollPlayer() {
    $serial = trim($this->getConfiguration('serial', ''));
    if ($serial === '') return;
    $r = self::daemonGet('getPlayerInfo?device=' . urlencode($serial));
    $pi = $r['data']['playerInfo'] ?? array();
    $alexaState = strtoupper($pi['state'] ?? '');
    $title = $pi['infoText']['title'] ?? '';
    $artist = $pi['infoText']['subText1'] ?? '';
    $label = $title . ($artist != '' ? ' - ' . $artist : '');
    $hold = intval(cache::byKey('deezer::hold::' . $this->getId())->getValue(0));
    if ($alexaState == 'PLAYING' && time() >= $hold) {
      $this->checkAndUpdateCmd('nowplaying', $label);
      $this->checkAndUpdateCmd('cover', $pi['mainArt']['url'] ?? '');
    }
    if ($alexaState == 'PLAYING') {
      cache::set('deezer::pb::' . $this->getId(), 'playing', 86400);
    } elseif ($alexaState == 'PAUSED') {
      cache::set('deezer::pb::' . $this->getId(), 'paused', 86400);
    } else {
      cache::set('deezer::pb::' . $this->getId(), 'idle', 86400);
    }
    $this->checkAndUpdateCmd('etat', $alexaState == 'PLAYING' ? 'playing' : ($alexaState == 'PAUSED' ? 'paused' : 'idle'));
    $this->checkAndUpdateCmd('position', intval($pi['progress']['mediaProgress'] ?? 0));
    $this->checkAndUpdateCmd('duree', intval($pi['progress']['mediaLength'] ?? 0));
  }

  // Erreur de lecture Alexa : la commande ne change qu'au début et à la fin d'une panne (un seul déclenchement de scénario)
  public function reportError($_msg) {
    if ($this->getCmdValue('erreur') === '') $this->checkAndUpdateCmd('erreur', $_msg);
  }

  public function clearError() {
    if ($this->getCmdValue('erreur') !== '') $this->checkAndUpdateCmd('erreur', '');
  }

  private function getCmdValue($_logicalId) {
    $c = $this->getCmd(null, $_logicalId);
    return is_object($c) ? (string) $c->execCmd() : '';
  }

  /* ---------- Démon ---------- */
  public static function deamon_info() {
    $return = array('log' => 'deezer_daemon', 'state' => 'nok', 'launchable' => 'ok', 'launchable_message' => '', 'auto' => 1);
    $pidFile = jeedom::getTmpFolder('deezer') . '/daemon.pid';
    if (file_exists($pidFile)) {
      $pid = intval(trim(file_get_contents($pidFile)));
      if ($pid > 0 && posix_kill($pid, 0)) $return['state'] = 'ok';
    }
    return $return;
  }

  public static function deamon_start() {
    self::deamon_stop();
    $cmd = 'php ' . __DIR__ . '/../../resources/deezerd.php >> ' . log::getPathToLog('deezer_daemon') . ' 2>&1 &';
    exec($cmd);
    sleep(2);
    if (self::deamon_info()['state'] !== 'ok') {
      throw new Exception('Le démon Deezer n\'a pas démarré');
    }
  }

  public static function deamon_stop() {
    $pidFile = jeedom::getTmpFolder('deezer') . '/daemon.pid';
    if (file_exists($pidFile)) {
      $pid = intval(trim(file_get_contents($pidFile)));
      if ($pid > 0) posix_kill($pid, 15);
      unlink($pidFile);
    }
  }

  // Volume : réglage de l'Echo / du groupe visé
  private function volumeCmd() {
    $t = $this->currentTarget();
    if ($t !== null && is_object($t['volume'])) return $t['volume'];
    $human = trim($this->getConfiguration('volumeCmd'));
    if ($human != '') {
      $cmd = cmd::byId(str_replace('#', '', cmd::humanReadableToCmd($human)));
      if (is_object($cmd)) return $cmd;
    }
    $cmd = $this->alexaTextCmd()->getEqLogic()->getCmd('action', 'setSpeakerVolume');
    if (!is_object($cmd)) {
      throw new Exception(__("Commande « Réglage Volume des HP » introuvable", __FILE__));
    }
    return $cmd;
  }

  public function volumeTarget($_delta) {
    $last = cache::byKey('deezer::vol::' . $this->getId() . '::' . $this->alexaId)->getValue('');
    if ($last !== '') {
      $current = intval($last);
    } else {
      $info = cmd::byId(str_replace('#', '', $this->volumeCmd()->getValue()));
      $current = is_object($info) ? intval($info->execCmd()) : 30;
    }
    $target = max(0, min(100, $current + $_delta));
    cache::set('deezer::vol::' . $this->getId() . '::' . $this->alexaId, $target, 20); // clics rapides : on part de la dernière consigne
    return $target;
  }

  public function setVolume($_value) {
    log::add('deezer', 'info', $this->getHumanName() . ' -> volume ' . $_value);
    $this->volumeCmd()->execCmd(array('slider' => intval($_value)));
  }

  // Toutes les cibles pour le sélecteur du widget et des tuiles (id = « équipement:echo »)
  public static function targets() {
    $list = array();
    foreach (self::byType('deezer', true) as $eq) {
      $t = $eq->targetList();
      if (count($t) == 0) {
        $list[] = array('id' => (string) $eq->getId(), 'name' => $eq->getName(), 'group' => trim($eq->getConfiguration('group')) != '' ? 1 : 0, 'echo' => $eq->echoName());
        continue;
      }
      foreach ($t as $x) {
        $list[] = array('id' => $eq->getId() . ':' . $x['id'], 'name' => $x['name'], 'group' => $x['group'] ? 1 : 0, 'echo' => $x['name']);
      }
    }
    return $list;
  }

  /* ================= Équipement / commandes ================= */

  private static function cmdDefs() {
    return array(
      // logicalId => array(nom, type, sous-type, visible, phrase envoyée à Alexa)
      'nowplaying' => array('En cours', 'info', 'string', 1, ''),
      'cover'      => array('Pochette', 'info', 'string', 0, ''),
      'etat'       => array('État', 'info', 'string', 1, ''),
      'position'   => array('Position', 'info', 'numeric', 1, ''),
      'duree'      => array('Durée', 'info', 'numeric', 1, ''),
      'erreur'     => array('Erreur Alexa', 'info', 'string', 1, ''),
      'play'       => array('Jouer', 'action', 'message', 0, ''),
      'pause'      => array('Pause', 'action', 'other', 0, 'tpl_pause'),
      'resume'     => array('Reprendre', 'action', 'other', 0, 'tpl_resume'),
      'next'       => array('Suivant', 'action', 'other', 0, 'tpl_next'),
      'previous'   => array('Précédent', 'action', 'other', 0, 'tpl_previous'),
      'vol_up'     => array('Volume +', 'action', 'other', 0, ''),
      'vol_down'   => array('Volume -', 'action', 'other', 0, ''),
      'volume'     => array('Volume', 'action', 'slider', 0, ''),
      'shuffle'    => array('Aléatoire', 'action', 'other', 0, 'tpl_shuffle'),
      'shuffle_off' => array('Aléatoire off', 'action', 'other', 0, 'tpl_shuffle_off'),
      'repeat'     => array('Répéter', 'action', 'other', 0, 'tpl_repeat'),
      'repeat_off' => array('Répéter off', 'action', 'other', 0, 'tpl_repeat_off'),
      'flow'       => array('Flow', 'action', 'other', 0, ''),
      'favorites'  => array('Coups de cœur', 'action', 'other', 0, ''),
    );
  }

  public static function controlPhrase($_logicalId) {
    $defs = self::cmdDefs();
    $key = $defs[$_logicalId][4] ?? '';
    return ($key != '') ? self::phrase($key) : '';
  }

  public function preInsert() {
    $this->setDisplay('width', '370px');
    $this->setDisplay('height', '595px');
  }

  public function postSave() {
    $order = 0;
    foreach (self::cmdDefs() as $logicalId => $def) {
      $cmd = $this->getCmd(null, $logicalId);
      if (!is_object($cmd)) {
        $cmd = new deezerCmd();
        $cmd->setLogicalId($logicalId);
        $cmd->setEqLogic_id($this->getId());
        $cmd->setName(__($def[0], __FILE__));
        $cmd->setType($def[1]);
        $cmd->setSubType($def[2]);
        $cmd->setIsVisible($def[3]);
        $cmd->setOrder($order);
        if ($logicalId == 'volume') {
          $cmd->setConfiguration('minValue', 0);
          $cmd->setConfiguration('maxValue', 100);
        }
        if ($logicalId == 'play') {
          $cmd->setDisplay('title_disable', 1);
          $cmd->setDisplay('message_placeholder', 'playlist:Chill / album:… / artiste:… / mix:… / podcast:… / titre…');
        }
        $cmd->save();
      }
      $order++;
    }
  }

  public function toHtml($_version = 'dashboard') {
    $replace = $this->preToHtml($_version);
    if (!is_array($replace)) {
      return $replace;
    }
    $version = jeedom::versionAlias($_version);
    $now = $this->getCmd(null, 'nowplaying');
    $cover = $this->getCmd(null, 'cover');
    $replace['#nowplaying#'] = is_object($now) ? htmlspecialchars($now->execCmd()) : '';
    $replace['#cover#'] = is_object($cover) ? htmlspecialchars($cover->execCmd()) : '';
    return $this->postToHtml($_version, template_replace($replace, getTemplate('core', $version, 'deezer', 'deezer')));
  }
}

class deezerCmd extends cmd {

  public function execute($_options = array()) {
    if ($this->getType() != 'action') return;
    $this->getEqLogic()->control($this->getLogicalId(), $_options);
  }
}
