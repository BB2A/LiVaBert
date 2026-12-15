<?php
/* Copyright (C) 2021 BERTON Anthony <a.berton@gest-mag.com>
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
 * \file    bb2a/lib/bb2a.lib.php
 * \ingroup bb2a
 * \brief   Library files with common functions for BB2A
 */

/**
 * Prepare admin pages header
 *
 * @return array
 */
function bb2aAdminPrepareHead()
{
	global $langs, $conf;

	$langs->load("bb2a@bb2a");

	$h = 0;
	$head = array();

	$head[$h][0] = dol_buildpath("/bb2a/admin/setup.php", 1);
	$head[$h][1] = $langs->trans("Settings");
	$head[$h][2] = 'settings';
	$h++;

	if (!empty($conf->product->enabled)) {
		$head[$h][0] = dol_buildpath("/bb2a/admin/setupProduct.php", 1);
		$head[$h][1] = $langs->trans("SettingsProducts");
		$head[$h][2] = 'settingsProducts';
		$h++;
	}

	if (!empty($conf->propal->enabled)) {
		$head[$h][0] = dol_buildpath("/bb2a/admin/setupPropal.php", 1);
		$head[$h][1] = $langs->trans("SettingsPropals");
		$head[$h][2] = 'settingsPropals';
		$h++;
	}

	if (!empty($conf->commande->enabled)) {
		$head[$h][0] = dol_buildpath("/bb2a/admin/setupOrder.php", 1);
		$head[$h][1] = $langs->trans("SettingsOrders");
		$head[$h][2] = 'settingsOrders';
		$h++;
	}

	$head[$h][0] = dol_buildpath("/bb2a/admin/setupPDF.php", 1);
	$head[$h][1] = $langs->trans("SettingsPDF");
	$head[$h][2] = 'settingsPDF';
	$h++;

	/*
	$head[$h][0] = dol_buildpath("/bb2a/admin/myobject_extrafields.php", 1);
	$head[$h][1] = $langs->trans("ExtraFields");
	$head[$h][2] = 'myobject_extrafields';
	$h++;
	*/

	$head[$h][0] = dol_buildpath("/bb2a/admin/about.php", 1);
	$head[$h][1] = $langs->trans("About");
	$head[$h][2] = 'about';
	$h++;

	$head[$h][0] = dol_buildpath("/bb2a/admin/changelog.php", 1);
	$head[$h][1] = $langs->trans("Changelog");
	$head[$h][2] = 'changelog';
	$h++;

	// Show more tabs from modules
	// Entries must be declared in modules descriptor with line
	//$this->tabs = array(
	//	'entity:+tabname:Title:@bb2a:/bb2a/mypage.php?id=__ID__'
	//); // to add new tab
	//$this->tabs = array(
	//	'entity:-tabname:Title:@bb2a:/bb2a/mypage.php?id=__ID__'
	//); // to remove a tab
	complete_head_from_modules($conf, $langs, null, $head, $h, 'bb2a');

	return $head;
}

/**
 * Format phone number
 *
 * @param   string          $phone        Phone number format
 *
 * @return phone number
 */
function BB2A_Phone($phone)
{
	$phoneform = '';

	if (dol_strlen($phone) > 10) {
		$phoneform = $phone;
	} elseif (!empty($phone)) {
		$phoneform.= $phone[0].$phone[1];
		$phoneform.= ' ';
		$phoneform.= $phone[2].$phone[3];
		$phoneform.= ' ';
		$phoneform.= $phone[4].$phone[5];
		$phoneform.= ' ';
		$phoneform.= $phone[6].$phone[7];
		$phoneform.= ' ';
		$phoneform.= $phone[8].$phone[9];
	}
	return $phoneform;
}
