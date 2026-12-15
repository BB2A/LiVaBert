<?php
/* Copyright (C) 2026		Anthony BERTON				<anthony.berton@bb2a.fr>
 * Copyright (C) 2025       Frédéric France         <frederic.france@free.fr>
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
 * \file    workinghourmanagement/lib/workinghourmanagement.lib.php
 * \ingroup workinghourmanagement
 * \brief   Library files with common functions for Workinghourmanagement
 */

/**
 * Prepare admin pages header
 *
 * @return array<array{string,string,string}>
 */
function workinghourmanagementAdminPrepareHead()
{
	global $langs, $conf;

	// global $db;
	// $extrafields = new ExtraFields($db);
	// $extrafields->fetch_name_optionals_label('workinghour');

	$langs->load("workinghourmanagement@workinghourmanagement");

	$h = 0;
	$head = array();

	$head[$h][0] = dolBuildUrl(dol_buildpath("/workinghourmanagement/admin/setup.php", 1));
	$head[$h][1] = $langs->trans("Settings");
	$head[$h][2] = 'settings';
	$h++;

	/*
	$head[$h][0] = dolBuildUrl(dol_buildpath("/workinghourmanagement/admin/workinghour_extrafields.php", 1));
	$head[$h][1] = $langs->trans("ExtraFields");
	$nbExtrafields = (isset($extrafields->attributes['workinghour']['label']) && is_countable($extrafields->attributes['workinghour']['label'])) ? count($extrafields->attributes['workinghour']['label']) : 0;
	if ($nbExtrafields > 0) {
		$head[$h][1] .= '<span class="badge marginleftonlyshort">' . $nbExtrafields . '</span>';
	}
	$head[$h][2] = 'workinghour_extrafields';
	$h++;

	$head[$h][0] = dolBuildUrl(dol_buildpath("/workinghourmanagement/admin/workinghourline_extrafields.php", 1));
	$head[$h][1] = $langs->trans("ExtraFieldsLines");
	$nbExtrafields = (isset($extrafields->attributes['workinghourline']['label']) && is_countable($extrafields->attributes['workinghourline']['label'])) ? count($extrafields->attributes['workinghour']['label']) : 0;
	if ($nbExtrafields > 0) {
		$head[$h][1] .= '<span class="badge marginleftonlyshort">' . $nbExtrafields . '</span>';
	}
	$head[$h][2] = 'workinghour_extrafieldsline';
	$h++;
	*/

	$head[$h][0] = dolBuildUrl(dol_buildpath("/workinghourmanagement/admin/about.php", 1));
	$head[$h][1] = $langs->trans("About");
	$head[$h][2] = 'about';
	$h++;

	// Show more tabs from modules
	// Entries must be declared in modules descriptor with line
	//$this->tabs = array(
	//	'entity:+tabname:Title:@workinghourmanagement:/workinghourmanagement/mypage.php?id=__ID__'
	//); // to add new tab
	//$this->tabs = array(
	//	'entity:-tabname:Title:@workinghourmanagement:/workinghourmanagement/mypage.php?id=__ID__'
	//); // to remove a tab
	complete_head_from_modules($conf, $langs, null, $head, $h, 'workinghourmanagement@workinghourmanagement');

	complete_head_from_modules($conf, $langs, null, $head, $h, 'workinghourmanagement@workinghourmanagement', 'remove');

	return $head;
}
