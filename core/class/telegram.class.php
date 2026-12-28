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
require_once dirname(__FILE__) . '/../../../../core/php/core.inc.php';

class telegram extends eqLogic {

	/*     * *************************Attributs****************************** */

	/*     * ***********************Methode static*************************** */

	public static function health() {
		$https = strpos(network::getNetworkAccess('external'), 'https') !== false;
		$return[] = array(
			'test' => __('HTTPS', __FILE__),
			'result' => ($https) ? __('OK', __FILE__) : __('NOK', __FILE__),
			'advice' => ($https) ? '' : __('Votre Jeedom ne permet pas le fonctionnement de Telegram sans HTTPS', __FILE__),
			'state' => $https,
		);
		return $return;
	}

	/**
	 * Protège un argument de ligne de commande.
	 * escapeshellarg() n'est pas utilisé car, selon la locale du serveur, il supprime les caractères accentués.
	 */
	public static function shellArg($_value) {
		return "'" . str_replace(array("\0", "'"), array('', "'\\''"), (string) $_value) . "'";
	}

	/**
	 * Enlève les guillemets qui entourent une option saisie sous la forme option="valeur"
	 */
	public static function unquote($_value) {
		$value = trim((string) $_value);
		if (strlen($value) > 1 && ($value[0] == '"' || $value[0] == "'") && substr($value, -1) == $value[0]) {
			$value = substr($value, 1, -1);
		}
		return $value;
	}

	/**
	 * Découpe une liste d'options (curl_opts) comme le ferait un shell et protège chaque élément
	 */
	public static function shellArgs($_options) {
		$return = array();
		preg_match_all('/(?:[^\s"\']+|"[^"]*"|\'[^\']*\')+/', self::unquote($_options), $matches);
		foreach ($matches[0] as $arg) {
			$return[] = self::shellArg(preg_replace('/"([^"]*)"|\'([^\']*)\'/', '$1$2', $arg));
		}
		return implode(' ', $return);
	}

	/**
	 * Nom sous lequel enregistrer un fichier reçu : sans chemin, et vide si le type n'est pas accepté
	 */
	public static function safeFileName($_name) {
		$name = preg_replace('/[\x00-\x1f\x7f]/', '', (string) $_name);
		$name = basename(str_replace('\\', '/', $name));
		$name = trim($name, ". \t");
		if (preg_match('/\.(php\d*|phtml|pht|phps|phar|shtml|cgi|htaccess)(\.|$)/i', $name)) {
			return '';
		}
		return $name;
	}

	/*     * *********************Methode d'instance************************* */

	public function postSave() {
		$text = $this->getCmd(null, 'text');
		if (!is_object($text)) {
			$text = new telegramCmd();
			$text->setLogicalId('text');
			$text->setIsVisible(0);
			$text->setName(__('Message', __FILE__));
		}
		$text->setType('info');
		$text->setSubType('string');
		$text->setEqLogic_id($this->getId());
		$text->save();

		$sender = $this->getCmd(null, 'sender');
		if (!is_object($sender)) {
			$sender = new telegramCmd();
			$sender->setLogicalId('sender');
			$sender->setIsVisible(0);
			$sender->setName(__('Expediteur', __FILE__));
		}
		$sender->setType('info');
		$sender->setSubType('string');
		$sender->setEqLogic_id($this->getId());
		$sender->save();

		$ask_sender = $this->getCmd(null, 'ask_sender');
		if (!is_object($ask_sender)) {
			$ask_sender = new telegramCmd();
			$ask_sender->setLogicalId('ask_sender');
			$ask_sender->setIsVisible(0);
			$ask_sender->setName(__('Dernier expediteur ASK', __FILE__));
		}
		$ask_sender->setType('info');
		$ask_sender->setSubType('string');
		$ask_sender->setEqLogic_id($this->getId());
		$ask_sender->save();

		$sender = $this->getCmd(null, 'chat');
		if (!is_object($sender)) {
			$sender = new telegramCmd();
			$sender->setLogicalId('chat');
			$sender->setIsVisible(0);
			$sender->setName(__('Chat', __FILE__));
		}
		$sender->setType('info');
		$sender->setSubType('string');
		$sender->setEqLogic_id($this->getId());
		$sender->save();

		$cmd = $this->getCmd(null, 'lastaskuser');
		if (!is_object($cmd)) {
			$cmd = new telegramCmd();
			$cmd->setLogicalId('lastaskuser');
			$cmd->setIsVisible(1);
			$cmd->setName(__('Dernier utilisateur ASK', __FILE__));
			$cmd->setType('action');
			$cmd->setConfiguration('chatid', 'Dernier utilisateur ASK');
			$cmd->setConfiguration('firstname', 'Dernier utilisateur ASK');
			$cmd->setConfiguration('username', 'Dernier utilisateur ASK');
			$cmd->setSubType('message');
			$cmd->setEqLogic_id($this->getId());
			$cmd->setDisplay('title_placeholder', __('Options', __FILE__));
			$cmd->setDisplay('message_placeholder', __('Message', __FILE__));
			$cmd->save();
		}

		$cmd = $this->getCmd(null, 'lastuser');
		if (!is_object($cmd)) {
			$cmd = new telegramCmd();
			$cmd->setLogicalId('lastuser');
			$cmd->setIsVisible(1);
			$cmd->setName(__('Dernier utilisateur', __FILE__));
			$cmd->setType('action');
			$cmd->setConfiguration('chatid', 'Dernier utilisateur');
			$cmd->setConfiguration('firstname', 'Dernier utilisateur');
			$cmd->setConfiguration('username', 'Dernier utilisateur');
			$cmd->setSubType('message');
			$cmd->setEqLogic_id($this->getId());
			$cmd->setDisplay('title_placeholder', __('Options', __FILE__));
			$cmd->setDisplay('message_placeholder', __('Message', __FILE__));
			$cmd->save();
		}

		$cmd = $this->getCmd(null, 'alluser');
		if (!is_object($cmd)) {
			$cmd = new telegramCmd();
			$cmd->setLogicalId('alluser');
			$cmd->setIsVisible(1);
			$cmd->setName(__('Tous', __FILE__));
			$cmd->setType('action');
			$cmd->setConfiguration('chatid', 'Tous les utilisateurs');
			$cmd->setConfiguration('firstname', 'Tous les utilisateurs');
			$cmd->setConfiguration('username', 'Tous les utilisateurs');
			$cmd->setSubType('message');
			$cmd->setEqLogic_id($this->getId());
			$cmd->setDisplay('title_placeholder', __('Options', __FILE__));
			$cmd->setDisplay('message_placeholder', __('Message', __FILE__));
			$cmd->save();
		}
		$url = network::getNetworkAccess('external') . '/plugins/telegram/core/api/jeeTelegram.php?apikey=' . jeedom::getApiKey('telegram') . '&id=' . $this->getId();
		$token = trim($this->getConfiguration('bot_token'));
		$request_http = new com_http('https://api.telegram.org/bot' . $token . '/setWebhook');
		log::add('telegram', 'debug', 'Enregistrement du webhook pour ' . $this->getHumanName());
		$post = array(
			'url' => $url,
		);
		$request_http->setPost($post);
		try {
			$result = $request_http->exec(60, 1);
		} catch (Exception $e) {
			$result = str_replace($token, '***', $e->getMessage());
		}
		log::add('telegram', 'debug', $result);
	}

	/**
	 * Un groupe devenu supergroupe change d'identifiant : son contact garde son nom, ses réglages et sa place dans les scénarios
	 */
	public static function migrateChat($_eqLogic, $_oldId, $_newId) {
		$cmd = $_eqLogic->getCmd('action', $_oldId);
		if (!is_object($cmd)) {
			return;
		}
		$cmd->setConfiguration('chatid', $_newId);
		// si le supergroupe a déjà été déclaré à part, l'ancien contact continue simplement d'écrire au bon endroit
		if (!is_object($_eqLogic->getCmd('action', $_newId))) {
			$cmd->setLogicalId($_newId);
		}
		$cmd->save();
		log::add('telegram', 'info', __('Groupe devenu supergroupe : ', __FILE__) . $_oldId . ' -> ' . $_newId);
	}
}

class telegramCmd extends cmd {

	public function preSave() {
		if ($this->getSubtype() == 'message') {
			$this->setDisplay('title_disable', 0);
			$this->setDisplay('message_disable', 0);
			//$this->setDisplay('title_placeholder', __('Options', __FILE__));
			//$this->setDisplay('message_placeholder', __('Message', __FILE__));
		}
	}

	private function callTelegram($_url, $_type, $_chatid, $_data) {
		$_data['chat_id'] = $_chatid;
		$request_http = new com_http($_url);
		if ($_type == 'file') {
			$request_http->setHeader(array("Content-Type:multipart/form-data"));
		}
		$request_http->setPost($_data);
		$request_http->setNoReportError(true);
		log::add('telegram', 'debug', 'Call ' . basename($_url) . ' with option ' . print_r($_data, true));
		$output = $request_http->exec(90);
		log::add('telegram', 'debug', 'Result : ' . $output);
		return $output;
	}

	public function sendTelegram($_url, $_type, $_to, $_data) {
		foreach ($_to as $chatid) {
			$output = $this->callTelegram($_url, $_type, $chatid, $_data);
			$result = is_json($output) ? json_decode($output, true) : array('ok' => false);
			// le groupe est devenu un supergroupe : Telegram donne son nouvel identifiant
			if (!$result['ok'] && isset($result['parameters']['migrate_to_chat_id'])) {
				$newChatid = $result['parameters']['migrate_to_chat_id'];
				telegram::migrateChat($this->getEqLogic(), $chatid, $newChatid);
				$output = $this->callTelegram($_url, $_type, $newChatid, $_data);
				$result = is_json($output) ? json_decode($output, true) : array('ok' => false);
			}
			if (!$result['ok']) {
				throw new Exception(__('Erreur lors de l\'envoi telegram : ', __FILE__) . $output);
			}
		}
	}

	public function execute($_options = array()) {
		if ($this->getType() == 'info') {
			return;
		}
		$data = array();
		$options = array();
		if (isset($_options['title'])) {
			$options = arg2array($_options['title']);
		}
		$eqLogic = $this->getEqLogic();
		$to = array();
		if ($this->getLogicalId() == 'alluser') {
			foreach ($eqLogic->getCmd('action') as $cmd) {
				if (!in_array($cmd->getLogicalId(), ['alluser', 'lastaskuser', 'lastuser'])) {
					$to[] = $cmd->getConfiguration('chatid');
				}
			}
		} elseif ($this->getLogicalId() == 'lastaskuser') {
			$to[] = $eqLogic->getCmd(null, 'ask_sender')->execCmd();
		} elseif ($this->getLogicalId() == 'lastuser') {
			$to[] = $eqLogic->getCmd(null, 'sender')->execCmd();
		} else {
			$to[] = $this->getConfiguration('chatid');
		}
		$request_http = "https://api.telegram.org/bot" . trim($eqLogic->getConfiguration('bot_token'));
		$data['disable_notification'] = $eqLogic->getConfiguration('disable_notify', 0);
		if (isset($options['disable_notification'])) {
			$data['disable_notification'] = $options['disable_notification'];
		}
		$data['parse_mode'] = $eqLogic->getConfiguration('parse_mode', 'HTML');
		if (isset($options['parse_mode'])) {
			$data['parse_mode'] = $options['parse_mode'];
		}
		$data = array_merge($data, $options);

		if (isset($_options['answer'])) {
			$data['disable_notification'] = 0;
			if (strpos($_options['answer'][0], 'answers_per_line') !== false) {
				$data['reply_markup'] = json_encode(array(
					'keyboard' => array_chunk(array_splice($_options['answer'], 1), str_replace("answers_per_line=", "", $_options['answer'][0])),
					'one_time_keyboard' => true,
					'resize_keyboard' => true,
				));
			} else {
				$data['reply_markup'] = json_encode(array(
					'keyboard' => array($_options['answer']),
					'one_time_keyboard' => true,
					'resize_keyboard' => true,
				));
			}
		}
		/*using inline keyboard, not really good for usage
            $inline = array();
            foreach ($_options['answer'] as $value) {
                $inline[] = array('text' => $value, 'callback_data' => $value);
            }
            $data['reply_markup'] = json_encode(array(
            'inline_keyboard' => array($inline)
        ));*/

		if (isset($options['empty'])) {
			unset($data['empty']);
			$data['text'] = "Délai dépassé ou quelqu'un a répondu";
			if ($_options['message'] != '') {
				$data['text'] = $_options['message'];
			}
			$data['reply_markup'] = json_encode(array(
				'remove_keyboard' => true,
			));
			$url = $request_http . "/sendMessage";
			$this->sendTelegram($url, 'message', $to, $data);
			return;
		}

		if (isset($options['location'])) {
			unset($data['location']);
			if (strrpos($options['location'], '#') !== false) {
				$geolocval = geotravCmd::byEqLogicIdAndLogicalId(str_replace('#', '', $options['location']), 'location:coordinate')->execCmd();
			} else {
				$geolocval = $options['location'];
			}
			$coordinate = explode(',', $geolocval);
			$data['latitude'] = $coordinate[0];
			$data['longitude'] = $coordinate[1];
			$url = $request_http . "/sendLocation";
			$this->sendTelegram($url, 'message', $to, $data);
		}

		if (isset($options['tts'])) {
			unset($data['tts']);
			$options['tts'] = telegram::unquote($options['tts']);
			if (is_file(realpath($options['tts']))) {
				$data['voice'] = new CURLFile(realpath($options['tts']));
			} else {
				exec('pico2wave -l fr-FR -w /tmp/voice.wav -- ' . telegram::shellArg($options['tts']));
				exec("opusenc --bitrate 64 /tmp/voice.wav /tmp/voice.ogg");
				$data['voice'] = new CURLFile(realpath('/tmp/voice.ogg'));
			}
			$url = $request_http . "/sendVoice";
			$this->sendTelegram($url, 'file', $to, $data);
		}

		if (isset($options['file'])) {
			unset($data['file']);
			$_options['files'] = explode(',', $options['file']);
		}
		
		if (isset($options['url'])) {
			unset($data['url']);
			foreach(explode(',', telegram::unquote($options['url'])) as $file) {
				$file = trim($file);
				$save = '/tmp/' . basename($file);
				log::add('telegram', 'debug', 'URL save : ' . $save);
				if (file_exists($save)) {
					unlink($save);
				}
				$cmd = 'curl -o ' . telegram::shellArg($save) . ' --url ' . telegram::shellArg($file);
				shell_exec($cmd);
				$_options['files'][] = $save;
			}
		}
		
		if (isset($options['snapshot'])) {
			unset($data['snapshot']);
			$save = '/tmp/telegram_' . $this->getId() . '.png';
			if (file_exists($save)) {
				unlink($save);
			}
			$cmd = 'curl ' . (isset($options['curl_opts']) ? telegram::shellArgs($options['curl_opts']) : '') . ' -o ' . telegram::shellArg($save) . ' --url ' . telegram::shellArg(telegram::unquote($options['snapshot']));
			shell_exec($cmd);
			$_options['files'][] = $save;
		}
		
		if (isset($options['rtspSnapshot'])) {
			unset($data['rtsp']);
			$save = '/tmp/telegram_' . $this->getId() . '.png';
			if (file_exists($save)) {
				unlink($save);
			}
			$cmd = 'ffmpeg -rtsp_transport tcp -loglevel fatal -i ' . telegram::shellArg(telegram::unquote($options['rtspSnapshot'])) . ' -f image2 -vf fps=fps=1 ' . $save;
			shell_exec($cmd);
			$_options['files'][] = $save;
		}
		
		if (isset($options['rtspVideo'])) {
			unset($data['rtsp']);
			$save = '/tmp/telegram_' . $this->getId() . '.mp4';
			if (file_exists($save)) {
				unlink($save);
			}
			$cmd = 'ffmpeg -rtsp_transport tcp -loglevel fatal -i ' . telegram::shellArg(telegram::unquote($options['rtspVideo'])) . ' -c:v copy -bsf:a aac_adtstoasc -y -t 10 -movflags faststart ' . $save;
			shell_exec($cmd);
			$_options['files'][] = $save;
		}

		if (!isset($_options['files']) && $_options['message'] != '') {
			$data['text'] = trim($_options['message']);
			$url = $request_http . "/sendMessage";
			$this->sendTelegram($url, 'message', $to, $data);
		}

		if (isset($_options['files']) && is_array($_options['files'])) {
			foreach ($_options['files'] as $file) {
				if (trim($file) == '') {
					continue;
				}
				$text = ($_options['message'] == '') ? pathinfo($file, PATHINFO_FILENAME) : $_options['message'];
				$ext = pathinfo($file, PATHINFO_EXTENSION);
				if ($ext == 'mp4') {
					copy($file, substr($file, 0, -3) . 'mkv');
					$file = substr($file, 0, -3) . 'mkv';
				}
				if (in_array($ext, array('gif', 'jpeg', 'jpg', 'png'))) {
					$data['photo'] = new CURLFile(realpath($file));
					$data['caption'] = $text;
					$url = $request_http . '/sendPhoto';
				} else if (in_array($ext, array('ogg', 'mp3'))) {
					$data['audio'] = new CURLFile(realpath($file));
					$data['title'] = $text;
					$url = $request_http . '/sendAudio';
				} else if (in_array($ext, array('avi', 'mpeg', 'mpg', 'mkv', 'mp4', 'mpe'))) {
					$data['video'] = new CURLFile(realpath($file));
					$data['caption'] = $text;
					$url = $request_http . '/sendVideo';
				} else {
					$data['document'] = new CURLFile(realpath($file));
					$data['caption'] = $text;
					$url = $request_http . '/sendDocument';
				}
				$this->sendTelegram($url, 'file', $to, $data);
				if ($ext == 'mp4') {
					unlink($file);
				}
			}
		}
	}

	/*     * **********************Getteur Setteur*************************** */
}
