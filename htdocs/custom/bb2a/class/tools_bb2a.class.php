<?php
/* Copyright (C) 2017  		Laurent Destailleur 	<eldy@users.sourceforge.net>
 * Copyright (C) 2020-2026	Anthony Berton 			<anthony.berton@bb2a.fr>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \file    bb2a/class/tools_bb2a.class.php
 * \ingroup bb2a
 * \brief   Example hook overload.
 *
 * Put detailed description here.
 */

/**
 * Class ToolsBB2A
 */
class ToolsBB2A
{
	/**
	 * @var DoliDB Database handler.
	 */
	public $db;

	/**
	 * @var string Error code (or message)
	 */
	public $error = '';

	/**
	 * @var array Errors
	 */
	public $errors = array();

	/**
	 * Constructor
	 *
	 *  @param		DoliDB		$db      Database handler
	 */
	public function __construct($db)
	{
		$this->db = $db;
	}

	/**
	 * Clean session database table
	 *
	 * @param	string			$max_lifetime	Maximum lifetime of sessions
	 * @return	int								<0 if KO,
	 *											=0 if OK but we want to process standard actions too,
	 *											>0 if OK and we want to replace standard actions.
	 */
	public function sessionDbClean($max_lifetime = 0)
	{
		global $db, $conf;

		$errors = 0;
		$output = '';

		include_once DOL_DOCUMENT_ROOT . '/core/lib/phpsessionindb.lib.php';
		if ($max_lifetime <= 0) {
			$max_lifetime = getDolGlobalInt('MAIN_SESSION_TIMEOUT') ? getDolGlobalInt('MAIN_SESSION_TIMEOUT') : ini_get('session.gc_maxlifetime');
		}
		$result = dolSessionGC($max_lifetime);

		dol_syslog(__METHOD__, LOG_DEBUG);

		if ($result === false) {
			$errors++;
			$output .= 'Error during session cleanup.';
		} else {
			$output .= 'Session cleanup done successfully.';
		}

		$this->error = $errors;
		$this->output = $output;

		return 0;
	}

	/**
	* @param   int          $from   	from
	* @param   int          $sendto    	sender
	* @param   int          $subject    subject
	* @param   int          $message    message
	* @param   int          $filename   filename
	* @return  int	0 if OK, <>0 if KO (this function is used also by cron so only 0 is OK)
	*/
	public function sendMail($from = '', $sendto = '', $subject = '', $message = '', $filename = '')
	{
		global $conf, $langs;

		// Send email to assigned user

		if (empty($from)) {
			$from = dol_escape_htmltag($conf->global->MAIN_MAIL_EMAIL_FROM);
		} else {
			$from = dol_escape_htmltag($from);
		}

		if (empty($sendto)) {
			$sendto = dol_escape_htmltag($conf->global->FUNDING_MAIL_DEFAULT);
		} else {
			$sendto = dol_escape_htmltag($sendto);
		}

		if (empty($subject)) {
			$subject = dol_escape_htmltag($langs->convToOutputCharset($langs->transnoentitiesnoconv("Funding")));
		} else {
			$subject = mb_encode_mimeheader($subject, 'UTF-8');
			$subject = dol_escape_htmltag($langs->convToOutputCharset($subject));
		}

		if (empty($message)) {
			$message = $langs->transnoentitiesnoconv("Funding");
		}

		if (empty($filename)) {
			$filename = $filename;
		}

		include_once DOL_DOCUMENT_ROOT . '/core/class/CMailFile.class.php';
		$mailfile = new CMailFile(utf8_encode($subject), $sendto, $from, $message, '', '', '', '', '', 0, 1);
		$result = $mailfile->sendfile();

		return $result;
	}
}
