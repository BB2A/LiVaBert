<?php
/* Copyright (C) 2026\t\tAnthony BERTON\t\t\t<anthony.berton@bb2a.fr>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */
/**
 * \file\t\tpublic/pwa/identifiants/index.php
 * \ingroup\tlistes
 * \brief\t\tPWA page for the Identifiants list (cards + add modal).
 */

// The add form is a state-changing POST: force Dolibarr's native CSRF token
// check so main.inc.php validates the token centrally.
define('CSRFCHECK_WITH_TOKEN', 1);

require_once __DIR__.'/../pwa_listes_env.inc.php';
require_once __DIR__.'/../pwa_listes.lib.php';
require_once DOL_DOCUMENT_ROOT.'/listes/class/identifiants.class.php';

$user = pwaListesBootstrap($db);
$langs->loadLangs(array('listes@listes', 'pwa@pwa'));

if (!$user->hasRight('listes', 'identifiants', 'read')) {
	header('Location: '.dol_buildpath('/pwa/public/index.php', 1).'?pwa=1&error=permission_denied');
	exit;
}

$hookmanager->initHooks(array('pwa_listes_identifiants', 'pwa_menu'));

$object = new Identifiants($db);

/* Actions */

$create_error = '';
$created_notice = false;

if (GETPOST('action', 'aZ09') === 'add' && GETPOSTISSET('action')) {
	$form_fields = array('fk_type', 'fk_type_mat', 'identifiant', 'password', 'ip', 'lien', 'port', 'Info_supp_3', 'description', 'fk_soc');
	list($ok, $msg) = pwaListesHandleCreate($object, $user, $form_fields, 'identifiants');
	if ($ok) {
		header('Location: index.php?pwa=1&created=1');
		exit;
	}
	$create_error = $msg;
} elseif (GETPOST('errorcode', 'aZ09') === 'InvalidToken') {
	$create_error = $langs->trans('ErrorTokenNotValid');
}

$created_notice = (GETPOST('created', 'int') > 0);

/* Data: list of identifiants (with the third-party name) */

$rows = $object->fetchAll('DESC', 't.tms', 200, 0);

// Enrich each row with the third-party name (avoid N+1: one query for all).
if (is_array($rows) && count($rows) > 0) {
	$socids = array();
	foreach ($rows as $r) {
		if (!empty($r->fk_soc)) {
			$socids[(int) $r->fk_soc] = (int) $r->fk_soc;
		}
	}
	$socnames = array();
	if (count($socids) > 0) {
		$sql = "SELECT rowid, nom FROM ".MAIN_DB_PREFIX."societe WHERE rowid IN (".implode(',', $socids).")";
		$resql = $db->query($sql);
		if ($resql) {
			while ($obj = $db->fetch_object($resql)) {
				$socnames[(int) $obj->rowid] = $obj->nom;
			}
			$db->free($resql);
		}
	}
	foreach ($rows as $r) {
		$r->socname = isset($socnames[(int) $r->fk_soc]) ? $socnames[(int) $r->fk_soc] : '';
		// Human readable type label from the dictionary loaded by the constructor.
		if (isset($object->fields['fk_type']['arrayofkeyval'][$r->fk_type])) {
			$r->type_label = $object->fields['fk_type']['arrayofkeyval'][$r->fk_type];
		} else {
			$r->type_label = '';
		}
	}
} else {
	$rows = array();
}

/* Views */

$config = array(
	'object' => $object,
	'active_section' => 'listes_identifiants',
	'title_key' => 'PwaListesIdentifiantsTitle',
	'subtitle_key' => 'PwaListesIdentifiantsSubtitle',
	'card_url' => '/listes/identifiants_card.php',
	'gradient' => array('#6a11cb', '#2575fc'),
	'icon' => 'fa-key',
	'rows' => $rows,
	'card_fields' => array(
		array('type_label', 'fa-tag'),
		array('identifiant', 'fa-user'),
		array('ip', 'fa-globe'),
		array('socname', 'fa-building'),
	),
	'badge_field' => 'ref',
	'title_field' => 'identifiant',
	'empty_key' => 'PwaListesIdentifiantsEmpty',
	'add_key' => 'PwaListesIdentifiantsAdd',
	'add_title_key' => 'PwaListesIdentifiantsAddTitle',
	'form_fields' => array('fk_type', 'fk_type_mat', 'identifiant', 'password', 'ip', 'lien', 'port', 'Info_supp_3', 'fk_soc', 'description'),
	'right_subobject' => 'identifiants',
);

pwaListesRenderPage($config, $user, $create_error, $created_notice);

if (!defined('INC_FROM_CLI')) {
	$db->close();
}
