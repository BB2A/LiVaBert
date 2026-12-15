<?php
/* Copyright (C) 2020-2024 	Anthony Berton 			<anthony.berton@bb2a.fr>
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
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 */

/**
 * \file    listes/lib/listes.lib.php
 * \ingroup listes
 * \brief   Library files with common functions for Listes
 */

/**
 * Prepare admin pages header
 *
 * @return array
 */
function listesAdminPrepareHead()
{
	global $langs, $conf;

	$langs->load("listes@listes");

	$h = 0;
	$head = array();

	$head[$h][0] = dol_buildpath("/listes/admin/setup.php", 1);
	$head[$h][1] = $langs->trans("Settings");
	$head[$h][2] = 'settings';
	$h++;

	$head[$h][0] = dol_buildpath("/listes/admin/about.php", 1);
	$head[$h][1] = $langs->trans("About");
	$head[$h][2] = 'about';
	$h++;

	$head[$h][0] = dol_buildpath("/listes/admin/changelog.php", 1);
	$head[$h][1] = $langs->trans("Changelog");
	$head[$h][2] = 'changelog';
	//Show more tabs from modules
	$h++;
	//$this->tabs = array(
	// Entries must be declared in modules descriptor with line
	// to add new tab
	//);
	//	'entity:+tabname:Title:@listes:/listes/mypage.php?id=__ID__'
	//'entity:-tabname:Title:@listes:/listes/mypage.php?id=__ID__'
	//$this->tabs = array(
	//to remove a tab
	//);
	complete_head_from_modules($conf, $langs, null, $head, $h, 'listes');

	return $head;
}
