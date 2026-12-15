<?php

/**
 * Copyright © 2015-2016 Marcos García de La Fuente <hola@marcosgdf.com>
 * Copyright © 2026 Open-DSI <info@open-dsi.fr>
 *
 * This file is part of Multismtp.
 *
 * Multismtp is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Multismtp is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with Multismtp.  If not, see <http://www.gnu.org/licenses/>.
 */

dol_include_once('/multismtp/class/Multismtp.class.php');

class ActionsMultismtp
{
	/** @var string Last error message */
	public $error = '';

	/** @var string[] Error messages list */
	public $errors = array();

	/**
	 * Fixes XOAUTH2 token lookup failure on 2nd+ call in the same PHP request.
	 *
	 * CMailFile::sendfile() uses require_once for oauth.lib.php, so $supportedoauth2array
	 * is only defined on the first call → subsequent calls get $OAUTH_SERVICENAME = 'Unknown'
	 * → TokenNotFoundException. This hook intercepts XOAUTH2/smtps sends, retrieves the token
	 * via getTokenOAuth2() (function-based, always correct), performs the SMTP send directly
	 * and returns 1 to replace the broken standard code.
	 *
	 * @param	array		$parameters		Hook parameters
	 * @param	CMailFile	$object			CMailFile instance
	 * @param	string		$action			Current action
	 * @param	HookManager	$hookmanager	Hook manager
	 * @return	int		0 = continue standard code, 1 = replaced, -1 = error
	 */
	public function sendMail($parameters, &$object, &$action, $hookmanager)
	{
		global $conf, $db, $user;

		if (!getDolGlobalString('MULTISMTP_SMTP_ENABLED')) {
			return 0;
		}

		// Resolve config keys based on sendcontext — mirrors CMailFile::sendfile() lines ~760-783
		$keyforsmtpauthtype = 'MAIN_MAIL_SMTPS_AUTH_TYPE';
		$keyforsmtpoauthservice = 'MAIN_MAIL_SMTPS_OAUTH_SERVICE';
		$keyforsmtpserver = 'MAIN_MAIL_SMTP_SERVER';
		$keyforsmtpport = 'MAIN_MAIL_SMTP_PORT';
		$keyforsmtpid = 'MAIN_MAIL_SMTPS_ID';
		$keyfortls = 'MAIN_MAIL_EMAIL_TLS';
		$keyforstarttls = 'MAIN_MAIL_EMAIL_STARTTLS';

		$smtpContextSendMode = '';
		if (!empty($object->sendcontext)) {
			$smtpContextKey = strtoupper($object->sendcontext);
			$smtpContextSendMode = getDolGlobalString('MAIN_MAIL_SENDMODE_'.$smtpContextKey);
			if (!empty($smtpContextSendMode) && $smtpContextSendMode != 'default') {
				$keyforsmtpauthtype = 'MAIN_MAIL_SMTPS_AUTH_TYPE_'.$smtpContextKey;
				$keyforsmtpoauthservice = 'MAIN_MAIL_SMTPS_OAUTH_SERVICE_'.$smtpContextKey;
				$keyforsmtpserver = 'MAIN_MAIL_SMTP_SERVER_'.$smtpContextKey;
				$keyforsmtpport = 'MAIN_MAIL_SMTP_PORT_'.$smtpContextKey;
				$keyforsmtpid = 'MAIN_MAIL_SMTPS_ID_'.$smtpContextKey;
				$keyfortls = 'MAIN_MAIL_EMAIL_TLS_'.$smtpContextKey;
				$keyforstarttls = 'MAIN_MAIL_EMAIL_STARTTLS_'.$smtpContextKey;
			}
		}

		// The SMTP secret of the user cannot be decrypted (see Multismtp::replaceConfiguration()): cancel the sending
		// rather than send it with the Dolibarr SMTP setup
		// Only when the mail goes with the general SMTP setup (the one replaced by the personal account) and a mode using
		// the SMTP password: a context with its own setup (tickets, emailing...) or PHP mail() never uses the personal account
		$useGeneralSetup = empty($smtpContextSendMode) || $smtpContextSendMode == 'default';
		if (Multismtp::$smtpUnreadableSecret !== '' && $useGeneralSetup && in_array($object->sendmode, array('smtps', 'swiftmailer'))) {
			global $langs;
			$msg = $langs->trans('ErrorMultismtpUnreadableSecretInUse', $langs->transnoentitiesnoconv('MultismtpSecretField_' . Multismtp::$smtpUnreadableSecret));
			dol_syslog(__METHOD__ . ' ' . Multismtp::$smtpUnreadableSecret . ' of user ' . $user->id . ' is unreadable, mail not sent', LOG_ERR);
			$this->error = $msg;
			$this->errors[] = $msg;
			$object->errors = array_merge((array) $object->errors, array($msg));
			setEventMessages($msg, null, 'errors');
			return -1;
		}

		if ($object->sendmode !== 'smtps') {
			return 0;
		}

		if (getDolGlobalString($keyforsmtpauthtype) !== 'XOAUTH2') {
			return 0;
		}

		dol_include_once('/multismtp/class/Multismtp.class.php');
		$multismtp = new Multismtp($db);
		if ($multismtp->fetch($user) <= 0) {
			return 0;
		}

		if ($multismtp->smtp_auth_type !== 'XOAUTH2') {
			return 0;
		}

		$oauthService = getDolGlobalString($keyforsmtpoauthservice);
		$token = $multismtp->getTokenOAuth2($oauthService);
		if ($token === null) {
			$this->error = $multismtp->error;
			$this->errors = array_merge($this->errors, $multismtp->errors);
			$object->errors = array_merge((array) $object->errors, $multismtp->errors);
			return -1;
		}

		$server = getDolGlobalString($keyforsmtpserver);
		if (empty($server)) {
			$server = ini_get('SMTP');
		}
		$port = getDolGlobalString($keyforsmtpport);
		if (empty($port)) {
			$port = ini_get('smtp_port');
		}
		$secure = '';
		if (getDolGlobalString($keyfortls) && function_exists('openssl_open')) {
			$secure = 'ssl';
		}
		if (getDolGlobalString($keyforstarttls) && function_exists('openssl_open')) {
			$secure = 'tls';
		}

		$object->smtps->setTransportType(0);
		$object->smtps->setHost(($secure ? $secure.'://' : '').$server);
		$object->smtps->setPort($port);

		$loginid = getDolGlobalString($keyforsmtpid);
		if ($loginid) {
			$object->smtps->setID($loginid);
		}
		$object->smtps->setToken($token);

		$from = $object->smtps->getFrom('org');
		if (!$from) {
			$this->error = "Sender address invalid";
			$this->errors[] = $this->error;
			$object->errors[] = $this->error;
			return -1;
		}
		$dest = $object->smtps->getTo();
		if (!$dest) {
			$this->error = "Recipient address invalid";
			$this->errors[] = $this->error;
			$object->errors[] = $this->error;
			return -1;
		}

		if (!empty($conf->global->MAIN_MAIL_DEBUG)) {
			$object->smtps->setDebug(true);
		}

		$smtpResult = $object->smtps->sendMsg();

		if (!empty($conf->global->MAIN_MAIL_DEBUG)) {
			$object->dump_mail();
		}

		if (!$smtpResult) {
			dol_syslog(__METHOD__.': SMTP error code '.$object->smtps->lastretval, LOG_WARNING);
		}

		$smtpErrors = $object->smtps->getErrors();
		if (empty($smtpErrors) && !$smtpResult) {
			$smtpErrors = 'SMTP error code: '.$object->smtps->lastretval;
		}
		if (empty($object->error) && empty($smtpErrors)) {
			dol_syslog(__METHOD__.': mail end success', LOG_DEBUG);
			return 1;
		}

		if (empty($object->error)) {
			$object->error = $smtpErrors;
		}
		$object->errors[] = $smtpErrors;
		$this->error = $object->error;
		$this->errors[] = $this->error;
		dol_syslog(__METHOD__.': mail end error - '.$object->error, LOG_ERR);
		if (!empty($conf->global->MAIN_MAIL_DEBUG)) {
			$object->save_dump_mail_in_err('XOAUTH2 smtp error with topic '.$object->subject);
		}
		return -1;
	}

	/**
	 * Catches updateSession hook to replace SMTP configuration
	 *
	 * @return int
	 */
	public function updateSession()
	{
		global $conf, $langs;

		if (is_object($langs)) {
			$langs->load('multismtp@multismtp');
		}

		if (!getDolGlobalString('MULTISMTP_SMTP_ENABLED')) {
			return 0;
		}

		//We do not want to replace constants when navigating to admin/mails.php page
		if (strpos('/admin/mails.php', $_SERVER['PHP_SELF']) !== false) {
			return 0;
		}

		global $db, $user;
		dol_include_once('/multismtp/class/Multismtp.class.php');

		if (!Multismtp::replaceConfiguration($db, $user)) {
			if (is_object($langs)) {
				setEventMessage($langs->trans('SMTPInjectionError'), 'errors');
			}
		}

		// On the Dolibarr OAuth2 callback pages, the token may be generated for another user than the
		// connected one: an admin clicking "Get access" on somebody else's card. The OAuth2 constants of
		// that user (OAUTH_<PROVIDER>-MultiSmtpUser<id><Smtp|Imap>_ID...) must then be injected too, or the
		// callback page stops with "Setup of service ... is not complete. Customer ID is missing".
		$callbackUserId = Multismtp::getOAuthCallbackUserId();
		if ($callbackUserId > 0 && $callbackUserId != $user->id) {
			if (empty($user->admin) && !$user->hasRight('user', 'user', 'write')) {
				dol_syslog(__METHOD__ . ' User ' . $user->id . ' is not allowed to manage the OAuth2 token of user ' . $callbackUserId, LOG_WARNING);
			} else {
				$callbackUser = new User($db);
				if ($callbackUser->fetch($callbackUserId) > 0) {
					if (!Multismtp::replaceConfiguration($db, $callbackUser) && is_object($langs)) {
						setEventMessage($langs->trans('SMTPInjectionError'), 'errors');
					}
				} else {
					dol_syslog(__METHOD__ . ' Could not fetch user ' . $callbackUserId . ' for the OAuth2 callback', LOG_ERR);
				}
			}
		}

		return 1;
	}

}