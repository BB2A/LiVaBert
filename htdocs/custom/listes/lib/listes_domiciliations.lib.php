<?php
/* Copyright (C) 2017       Laurent Destailleur      	<eldy@users.sourceforge.net>
 * Copyright (C) 2020-2025	Anthony Berton				<anthony.berton@bb2a.fr>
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
 * \file    lib/listes_domiciliations.lib.php
 * \ingroup listes
 * \brief   Library files with common functions for Domiciliations
 */

/**
 * Prepare array of tabs for Domiciliations
 *
 * @param	Domiciliations	$object		Domiciliations
 * @return 	array					Array of tabs
 */
function domiciliationsPrepareHead($object)
{
	global $db, $langs, $conf;

	$langs->load("listes@listes");

	$h = 0;
	$head = array();

	$head[$h][0] = dol_buildpath("/listes/domiciliations_card.php", 1).'?id='.$object->id;
	$head[$h][1] = $langs->trans("Card");
	$head[$h][2] = 'card';
	$h++;

	if (isset($object->fields['note_public']) || isset($object->fields['note_private'])) {
		$nbNote = 0;
		if (!empty($object->note_private)) $nbNote++;
		if (!empty($object->note_public)) $nbNote++;
		$head[$h][0] = dol_buildpath('/listes/domiciliations_note.php', 1).'?id='.$object->id;
		$head[$h][1] = $langs->trans('Notes');
		if ($nbNote > 0) $head[$h][1].= ' <span class="badge">'.$nbNote.'</span>';
		$head[$h][2] = 'note';
		$h++;
	}

	require_once DOL_DOCUMENT_ROOT.'/core/lib/files.lib.php';
	require_once DOL_DOCUMENT_ROOT.'/core/class/link.class.php';
	$upload_dir = $conf->listes->dir_output . "/domiciliations/" . dol_sanitizeFileName($object->ref);
	$nbFiles = count(dol_dir_list($upload_dir, 'files', 0, '', '(\.meta|_preview.*\.png)$'));
	$nbLinks=Link::count($db, $object->element, $object->id);
	$head[$h][0] = dol_buildpath("/listes/domiciliations_document.php", 1).'?id='.$object->id;
	$head[$h][1] = $langs->trans('Documents');
	if (($nbFiles+$nbLinks) > 0) $head[$h][1].= ' <span class="badge">'.($nbFiles+$nbLinks).'</span>';
	$head[$h][2] = 'document';
	$h++;

	$mode = 'list';
	if (version_compare(DOL_VERSION, '22.0.0', '>=')) {
		$mode = 'messaging';
	}
	$head[$h][0] = dol_buildpath("/listes/domiciliations_agenda.php", 1).'?id='.$object->id.'&mode='.$mode;
	$head[$h][1] = $langs->trans("Events");
	$head[$h][2] = 'agenda';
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
	complete_head_from_modules($conf, $langs, $object, $head, $h, 'domiciliations@listes');

	return $head;
}
