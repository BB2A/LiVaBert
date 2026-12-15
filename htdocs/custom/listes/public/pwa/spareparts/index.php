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
 * \file\t\tpublic/pwa/spareparts/index.php
 * \ingroup\tlistes
 * \brief\t\tPWA page for the Spare parts list (cards + add modal).
 */

// The add form is a state-changing POST: force Dolibarr's native CSRF token
// check so main.inc.php validates the token centrally.
define('CSRFCHECK_WITH_TOKEN', 1);

require_once __DIR__.'/../pwa_listes_env.inc.php';
require_once __DIR__.'/../pwa_listes.lib.php';
require_once DOL_DOCUMENT_ROOT.'/listes/class/spareparts.class.php';

$user = pwaListesBootstrap($db);
$langs->loadLangs(array('listes@listes', 'pwa@pwa'));

if (!$user->hasRight('listes', 'spareparts', 'read')) {
	header('Location: '.dol_buildpath('/pwa/public/index.php', 1).'?pwa=1&error=permission_denied');
	exit;
}

$hookmanager->initHooks(array('pwa_listes_spareparts', 'pwa_menu'));

$object = new Spareparts($db);

/* Actions */

$create_error = '';
$created_notice = false;

if (GETPOST('action', 'aZ09') === 'add' && GETPOSTISSET('action')) {
	$form_fields = array('fk_sparepartproduct', 'fk_supplier', 'ref_supplier', 'label', 'qty', 'fk_warehouse', 'fk_soc', 'fk_product', 'emergency', 'description');
	list($ok, $msg) = pwaListesHandleCreate($object, $user, $form_fields, 'spareparts');
	if ($ok) {
		header('Location: index.php?pwa=1&created=1');
		exit;
	}
	$create_error = $msg;
} elseif (GETPOST('errorcode', 'aZ09') === 'InvalidToken') {
	$create_error = $langs->trans('ErrorTokenNotValid');
}

$created_notice = (GETPOST('created', 'int') > 0);

/* Data: list of spare parts (with the third-party + supplier + warehouse names) */

$rows = $object->fetchAll('DESC', 't.tms', 200, 0);

if (is_array($rows) && count($rows) > 0) {
	// Batch-load supplier / third-party / warehouse names (avoid N+1).
	$socids = array();
	$supids = array();
	$whids = array();
	foreach ($rows as $r) {
		if (!empty($r->fk_soc)) {
			$socids[(int) $r->fk_soc] = (int) $r->fk_soc;
		}
		if (!empty($r->fk_supplier)) {
			$supids[(int) $r->fk_supplier] = (int) $r->fk_supplier;
		}
		if (!empty($r->fk_warehouse)) {
			$whids[(int) $r->fk_warehouse] = (int) $r->fk_warehouse;
		}
	}
	$allids = array_unique(array_merge($socids, $supids));
	$socnames = array();
	if (count($allids) > 0) {
		$sql = "SELECT rowid, nom FROM ".MAIN_DB_PREFIX."societe WHERE rowid IN (".implode(',', $allids).")";
		$resql = $db->query($sql);
		if ($resql) {
			while ($obj = $db->fetch_object($resql)) {
				$socnames[(int) $obj->rowid] = $obj->nom;
			}
			$db->free($resql);
		}
	}
	$whnames = array();
	if (count($whids) > 0) {
		$sql = "SELECT rowid, ref, label FROM ".MAIN_DB_PREFIX."entrepot WHERE rowid IN (".implode(',', $whids).")";
		$resql = $db->query($sql);
		if ($resql) {
			while ($obj = $db->fetch_object($resql)) {
				$whnames[(int) $obj->rowid] = $obj->ref;
			}
			$db->free($resql);
		}
	}
	foreach ($rows as $r) {
		$r->socname = isset($socnames[(int) $r->fk_soc]) ? $socnames[(int) $r->fk_soc] : '';
		$r->suppliername = isset($socnames[(int) $r->fk_supplier]) ? $socnames[(int) $r->fk_supplier] : '';
		$r->warehousename = isset($whnames[(int) $r->fk_warehouse]) ? $whnames[(int) $r->fk_warehouse] : '';
	}
} else {
	$rows = array();
}

/* Views */

$config = array(
	'object' => $object,
	'active_section' => 'listes_spareparts',
	'title_key' => 'PwaListesSparepartsTitle',
	'subtitle_key' => 'PwaListesSparepartsSubtitle',
	'card_url' => '/listes/spareparts_card.php',
	'gradient' => array('#fc466b', '#3f5efb'),
	'icon' => 'fa-cogs',
	'rows' => $rows,
	'card_fields' => array(
		array('label', 'fa-bookmark'),
		array('ref_supplier', 'fa-truck'),
		array('qty', 'fa-boxes'),
		array('warehousename', 'fa-warehouse'),
		array('suppliername', 'fa-truck-loading'),
		array('socname', 'fa-building'),
	),
	'badge_field' => 'ref',
	'title_field' => 'label',
	'empty_key' => 'PwaListesSparepartsEmpty',
	'add_key' => 'PwaListesSparepartsAdd',
	'add_title_key' => 'PwaListesSparepartsAddTitle',
	'form_fields' => array('fk_sparepartproduct', 'fk_product', 'fk_supplier', 'ref_supplier', 'label', 'qty', 'fk_warehouse', 'fk_soc', 'emergency', 'description'),
	'right_subobject' => 'spareparts',
);

pwaListesRenderPage($config, $user, $create_error, $created_notice);

if (!defined('INC_FROM_CLI')) {
	$db->close();
}
