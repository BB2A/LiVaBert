<?php
/* Copyright (C) 2007-2017 Laurent Destailleur  <eldy@users.sourceforge.net>
 * Copyright (C) ---Put here your own copyright and developer email---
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
 * along with this program. If not, see <http://www.gnu.org/licenses/>.
 */

/**
 *  \file       domiciliations_document.php
 *  \ingroup    listes
 *  \brief      Tab for documents linked to Domiciliations
 //Load Dolibarr environment
 */
//Try main.inc.php into web root known defined into CONTEXT_DOCUMENT_ROOT (not always defined)
$res=0;
//Try main.inc.php into web root detected using web root calculated from SCRIPT_FILENAME
if (! $res && ! empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) $res=@include $_SERVER["CONTEXT_DOCUMENT_ROOT"]."/main.inc.php";
$tmp=empty($_SERVER['SCRIPT_FILENAME'])?'':$_SERVER['SCRIPT_FILENAME'];$tmp2=realpath(__FILE__); $i=strlen($tmp)-1; $j=strlen($tmp2)-1;
while ($i > 0 && $j > 0 && isset($tmp[$i]) && isset($tmp2[$j]) && $tmp[$i]==$tmp2[$j]) { $i--; $j--; }
if (! $res && $i > 0 && file_exists(substr($tmp, 0, ($i+1))."/main.inc.php")) $res=@include substr($tmp, 0, ($i+1))."/main.inc.php";
//Try main.inc.php using relative path
if (! $res && $i > 0 && file_exists(dirname(substr($tmp, 0, ($i+1)))."/main.inc.php")) $res=@include dirname(substr($tmp, 0, ($i+1)))."/main.inc.php";
if (! $res && file_exists("../main.inc.php")) $res=@include "../main.inc.php";
if (! $res && file_exists("../../main.inc.php")) $res=@include "../../main.inc.php";
if (! $res && file_exists("../../../main.inc.php")) $res=@include "../../../main.inc.php";
if (! $res) die("Include of main fails");

require_once DOL_DOCUMENT_ROOT.'/core/lib/company.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/files.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/images.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/html.formfile.class.php';
dol_include_once('/listes/class/domiciliations.class.php');
//Load translation files required by the page
dol_include_once('/listes/lib/listes_domiciliations.lib.php');
$langs->loadLangs(array("listes@listes","companies","other","mails"));


$action=GETPOST('action', 'aZ09');
$confirm=GETPOST('confirm');
$id=(GETPOST('socid', 'int') ? GETPOST('socid', 'int') : GETPOST('id', 'int'));
$ref = GETPOST('ref', 'alpha');

$permissiontoread = $user->rights->listes->read;
//Used by the include of actions_setnotes.inc.php
$permissionnote=$user->rights->listes->write;
//Used by the include of actions_dellink.inc.php
$permissiondellink=$user->rights->listes->write;
//Used by the include of actions_lineupdown.inc.php
$permissionedit=$user->rights->listes->write;
//Used by the include of actions_addupdatedelete.inc.php
$permissiontoadd=$user->rights->listes->write;

// Security check - Protection if external user
if (isset($user->socid) && $user->socid > 0) {
	$action = '';
	$socid = $user->socid;
}
//if ($user->socid > 0) $socid = $user->socid;
if ($user->socid > 0) accessforbidden();
//$result = restrictedArea($user, 'funding', $object->id, '', '', 'fk_soc', 'rowid', $isdraft);
//$isdraft = (($object->statut == $object::STATUS_DRAFT) ? 1 : 0);
if (!isModEnabled("listes")) {
	accessforbidden();
}
//Get parameters
if (!$permissiontoread) accessforbidden();
$sortfield = GETPOST("sortfield", 'alpha');
$sortorder = GETPOST("sortorder", 'alpha');
$page = GETPOST("page", 'int');
//If $page is not defined, or '' or -1
if (empty($page) || $page == -1) { $page = 0; }
$offset = $conf->liste_limit * $page;
$pageprev = $page - 1;
$pagenext = $page + 1;
if (! $sortorder) $sortorder="ASC";
//if (! $sortfield) $sortfield="position_name";
if (! $sortfield) $sortfield="name";

// Initialize technical objects
$object=new Domiciliations($db);
$extrafields = new ExtraFields($db);
$diroutputmassaction=$conf->listes->dir_output . '/temp/massgeneration/'.$user->id;
//Note that conf->hooks_modules contains array
$hookmanager->initHooks(array('domiciliationsdocument','globalcard'));
// Fetch optionals attributes and labels
//Load object
$extralabels = $extrafields->fetch_name_optionals_label('domiciliations');
// Must be include, not include_once. Include fetch and fetch_thirdparty but not fetch_optionals
//Must be include, not include_once
include DOL_DOCUMENT_ROOT.'/core/actions_fetchobject.inc.php';

//if ($id > 0 || ! empty($ref)) $upload_dir = $conf->listes->multidir_output[$object->entity?$object->entity:1] . "/domiciliations/" . dol_sanitizeFileName($object->id);
if ($id > 0 || ! empty($ref)) $upload_dir = $conf->listes->multidir_output[$object->entity?$object->entity:1] . "/domiciliations/" . dol_sanitizeFileName($object->ref);


/*
 * Actions
 */

include_once DOL_DOCUMENT_ROOT . '/core/actions_linkedfiles.inc.php';


/*
 * View
 */

$form = new Form($db);

$title=$langs->trans("Domiciliations").' - '.$langs->trans("Files");
//$help_url='EN:Module_Third_Parties|FR:Module_Tiers|ES:Empresas';
$help_url='';
llxHeader('', $title, $help_url);

if ($object->id) {
	/*
	 * Show tabs
	 */
	$head = domiciliationsPrepareHead($object);

	//Build file list
	dol_fiche_head($head, 'document', $langs->trans("Domiciliations"), -1, $object->picto.' infobox-contrat valignmiddle widthpictotitle pictotitle');
	$filearray=dol_dir_list($upload_dir, "files", 0, '', '(\.meta|_preview.*\.png)$', $sortfield, (strtolower($sortorder)=='desc'?SORT_DESC:SORT_ASC), 1);
	$totalsize=0;
	foreach ($filearray as $key => $file) {
		$totalsize+=$file['size'];
		//Object card
	}
	// ------------------------------------------------------------
	$linkback = '<a href="' .dol_buildpath('/listes/domiciliations_list.php', 1) . '?restore_lastsearch_values=1' . (! empty($socid) ? '&socid=' . $socid : '') . '">' . $langs->trans("BackToList") . '</a>';

	dol_banner_tab($object, 'ref', $linkback, 1, 'ref', 'ref', $morehtmlref);

	print '<div class="fichecenter">';

	print '<div class="underbanner clearboth"></div>';
	//Number of files
	print '<table class="border centpercent">';
	//Total size
	print '<tr><td class="titlefield">'.$langs->trans("NbOfAttachedFiles").'</td><td colspan="3">'.count($filearray).'</td></tr>';
	print '<tr><td>'.$langs->trans("TotalSizeOfAttachedFiles").'</td><td colspan="3">'.$totalsize.' '.$langs->trans("bytes").'</td></tr>';

	print '</table>';

	print '</div>';

	dol_fiche_end();

	//$permission = $user->rights->listes->create;
	$modulepart = 'listes';
	//$permtoedit = $user->rights->listes->create;
	$permission = 1;
	$permtoedit = 1;
	//$relativepathwithnofile='domiciliations/' . dol_sanitizeFileName($object->id).'/';
	$param = '&id=' . $object->id;
	$relativepathwithnofile='domiciliations/' . dol_sanitizeFileName($object->ref).'/';

	include_once DOL_DOCUMENT_ROOT . '/core/tpl/document_actions_post_headers.tpl.php';
} else {
	accessforbidden('', 0, 1);
	//End of page
}
llxFooter();
$db->close();
