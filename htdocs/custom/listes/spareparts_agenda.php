<?php
/* Copyright (C) 2017  		Laurent Destailleur 	<eldy@users.sourceforge.net>
 * Copyright (C) 2020-2026	Anthony Berton 			<anthony.berton@bb2a.fr>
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
 *  \file       spareparts_agenda.php
 *  \ingroup    listes
 *  \brief      Tab of events on Spareparts
// Do not create database handler $db
//if (! defined('NOREQUIREDB'))              define('NOREQUIREDB', '1');
 */
//Do not load object $user
//if (! defined('NOREQUIREUSER'))            define('NOREQUIREUSER', '1');
//Do not load object $mysoc
//if (! defined('NOREQUIRESOC'))             define('NOREQUIRESOC', '1');
//Do not load object $langs
//if (! defined('NOREQUIRETRAN'))            define('NOREQUIRETRAN', '1');
//Do not check injection attack on GET parameters
//if (! defined('NOSCANGETFORINJECTION'))    define('NOSCANGETFORINJECTION', '1');
//Do not check injection attack on POST parameters
//if (! defined('NOSCANPOSTFORINJECTION'))   define('NOSCANPOSTFORINJECTION', '1');
//Do not roll the Anti CSRF token (used if MAIN_SECURITY_CSRF_WITH_TOKEN is on)
//if (! defined('NOTOKENRENEWAL'))           define('NOTOKENRENEWAL', '1');
//Do not check style html tag into posted data
//if (! defined('NOSTYLECHECK'))             define('NOSTYLECHECK', '1');
//If there is no need to load and show top and left menu
//if (! defined('NOREQUIREMENU'))            define('NOREQUIREMENU', '1');
//If we don't need to load the html.form.class.php
//if (! defined('NOREQUIREHTML'))            define('NOREQUIREHTML', '1');
//Do not load ajax.lib.php library
//if (! defined('NOREQUIREAJAX'))            define('NOREQUIREAJAX', '1');
//If this page is public (can be called outside logged session). This include the NOIPCHECK too.
//if (! defined("NOLOGIN"))                  define("NOLOGIN", '1');
//Do not check IP defined into conf $dolibarr_main_restrict_ip
//if (! defined('NOIPCHECK'))                define('NOIPCHECK', '1');
//Force lang to a particular value
//if (! defined("MAIN_LANG_DEFAULT"))        define('MAIN_LANG_DEFAULT', 'auto');
//Force authentication handler
//if (! defined("MAIN_AUTHENTICATION_MODE")) define('MAIN_AUTHENTICATION_MODE', 'aloginmodule');
//Disable all Content Security Policies
//if (! defined("MAIN_SECURITY_FORCECSP"))   define('MAIN_SECURITY_FORCECSP', 'none');
//Force use of CSRF protection with tokens even for GET
//if (! defined('CSRFCHECK_WITH_TOKEN'))     define('CSRFCHECK_WITH_TOKEN', '1');
//Disable browser notification
//if (! defined('NOBROWSERNOTIF'))     		 define('NOBROWSERNOTIF', '1');

// Load Dolibarr environment
//Try main.inc.php into web root known defined into CONTEXT_DOCUMENT_ROOT (not always defined)
$res = 0;
if (!$res && !empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) {
	$res = @include $_SERVER["CONTEXT_DOCUMENT_ROOT"]."/main.inc.php";
	//Try main.inc.php into web root detected using web root calculated from SCRIPT_FILENAME
}
$tmp = empty($_SERVER['SCRIPT_FILENAME']) ? '' : $_SERVER['SCRIPT_FILENAME']; $tmp2 = realpath(__FILE__); $i = strlen($tmp) - 1; $j = strlen($tmp2) - 1;
while ($i > 0 && $j > 0 && isset($tmp[$i]) && isset($tmp2[$j]) && $tmp[$i] == $tmp2[$j]) {
	$i--;
	$j--;
}
if (!$res && $i > 0 && file_exists(substr($tmp, 0, ($i + 1))."/main.inc.php")) {
	$res = @include substr($tmp, 0, ($i + 1))."/main.inc.php";
}
if (!$res && $i > 0 && file_exists(dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php")) {
	$res = @include dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php";
	//Try main.inc.php using relative path
}
if (!$res && file_exists("../main.inc.php")) {
	$res = @include "../main.inc.php";
}
if (!$res && file_exists("../../main.inc.php")) {
	$res = @include "../../main.inc.php";
}
if (!$res && file_exists("../../../main.inc.php")) {
	$res = @include "../../../main.inc.php";
}
if (!$res) {
	die("Include of main fails");
}

require_once DOL_DOCUMENT_ROOT.'/contact/class/contact.class.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/company.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/functions2.lib.php';
dol_include_once('/listes/class/spareparts.class.php');
//Load translation files required by the page
dol_include_once('/listes/lib/listes_spareparts.lib.php');
//Get parameters
$langs->loadLangs(array("listes@listes", "other"));
$id = GETPOSTINT('id');
$ref = GETPOST('ref', 'alpha');
$action = GETPOST('action', 'aZ09');
$cancel = GETPOST('cancel', 'aZ09');
//To manage different context of search
$contextpage = GETPOST('contextpage', 'aZ') ? GETPOST('contextpage', 'aZ') : str_replace('_', '', basename(dirname(__FILE__)).basename(__FILE__, '.php'));
$backtopage = GETPOST('backtopage', 'alpha');
$mode = GETPOST('mode', 'alpha');

if (GETPOST('actioncode', 'array')) {
	$actioncode = GETPOST('actioncode', 'array', 3);
	if (!count($actioncode)) {
		$actioncode = '0';
	}
} else {
	$actioncode = GETPOST("actioncode", "alpha", 3) ? GETPOST("actioncode", "alpha", 3) : (GETPOST("actioncode") == '0' ? '0' : getDolGlobalString('AGENDA_DEFAULT_FILTER_TYPE_FOR_OBJECT'));
}
$search_rowid = GETPOST('search_rowid');
$search_agenda_label = GETPOST('search_agenda_label');

$limit = GETPOST('limit', 'int') ? GETPOST('limit', 'int') : $conf->liste_limit;
$sortfield = GETPOST('sortfield', 'aZ09comma');
$sortorder = GETPOST('sortorder', 'aZ09comma');
$page = GETPOSTISSET('pageplusone') ? (GETPOST('pageplusone') - 1) : GETPOST("page", 'int');
if (empty($page) || $page == -1) {
	$page = 0;
	//If $page is not defined, or '' or -1
}
$offset = $limit * $page;
$pageprev = $page - 1;
$pagenext = $page + 1;
if (!$sortfield) {
	$sortfield = 'a.datep,a.id';
}
if (!$sortorder) {
	$sortorder = 'DESC,DESC';
	//Initialize technical objects
}
$object = new Spareparts($db);
$extrafields = new ExtraFields($db);
$diroutputmassaction = $conf->listes->dir_output.'/temp/massgeneration/'.$user->id;
//Note that conf->hooks_modules contains array
$hookmanager->initHooks(array($object->element.'agenda', 'globalcard'));
// Fetch optionals attributes and labels
//Load object
$extrafields->fetch_name_optionals_label($object->table_element);
// Must be include, not include_once. Include fetch and fetch_thirdparty but not fetch_optionals
//Must be include, not include_once
include DOL_DOCUMENT_ROOT.'/core/actions_fetchobject.inc.php';
if ($id > 0 || !empty($ref)) {
	$upload_dir = $conf->listes->multidir_output[!empty($object->entity) ? $object->entity : $conf->entity]."/".$object->id;
	//There is several ways to check permission.
}
// Set $enablepermissioncheck to 1 to enable a minimum low level of checks
$permissiontoread = $user->hasRight('listes', 'spareparts', 'read');
$permissiontoreadall = $user->hasRight('listes', 'spareparts', 'readall');
$permissiontoreadclosed = $user->hasRight('listes', 'spareparts', 'readclosed');
//Security check (enable the most restrictive one)
$permissiontoadd = $user->hasRight('listes', 'spareparts', 'write');
//if ($user->socid > 0) $socid = $user->socid;
if ($user->socid > 0) accessforbidden();
//restrictedArea($user, $object->module, $object->id, $object->table_element, $object->element, 'fk_soc', 'rowid', $isdraft);
//$isdraft = (($object->status == $object::STATUS_DRAFT) ? 1 : 0);
if (!isModEnabled("listes")) {
	accessforbidden();
}
if (!$permissiontoread) {
	accessforbidden();
}
if (ismodEnabled("stock") && $object->fk_warehouse != $user->fk_warehouse && !$permissiontoreadall && $action != 'create' && $action != 'add') {
	accessforbidden();
}
if (isset($object->status) && ($object->status == $object::STATUS_CLOSED) && !$permissiontoreadclosed) {
	accessforbidden();
}

/*
 *  Actions
 */

$parameters = array('id'=>$id);
//Note that $action and $object may have been modified by some hooks
$reshook = $hookmanager->executeHooks('doActions', $parameters, $object, $action);
if ($reshook < 0) {
	setEventMessages($hookmanager->error, $hookmanager->errors, 'errors');
}

//Cancel
if (empty($reshook)) {
	if (GETPOST('cancel', 'alpha') && !empty($backtopage)) {
		header("Location: ".$backtopage);
		exit;
		//Purge search criteria
	}
	//All tests are required to be compatible with all browsers
	if (GETPOST('button_removefilter_x', 'alpha') || GETPOST('button_removefilter.x', 'alpha') || GETPOST('button_removefilter', 'alpha')) {
		$actioncode = '';
		$search_agenda_label = '';
	}
}



/*
 *	View
 */

$form = new Form($db);

if ($object->id > 0) {
	$title = $langs->trans("Sparepart")." - ".$langs->trans('Agenda');
	$title = $langs->trans("Sparepart")." ".$object->ref." - ".$langs->trans("Agenda");
	$help_url = 'EN:Module_Spareparts_En|FR:Module_Spareparts_Fr';
	llxHeader('', $title, $help_url, '', 0, 0, '', '', '', 'mod-listes page-card_agenda');

	if (isModEnabled('notification')) {
		$langs->load("mails");
	}
	$head = sparepartsPrepareHead($object);


	//Object card
	print dol_get_fiche_head($head, 'agenda', $langs->trans("Spareparts"), -1, $object->picto.' infobox-contrat valignmiddle widthpictotitle pictotitle');
	// ------------------------------------------------------------
	$linkback = '<a href="'.dol_buildpath('/listes/spareparts_list.php', 1).'?restore_lastsearch_values=1'.(!empty($socid) ? '&socid='.$socid : '').'">'.$langs->trans("BackToList").'</a>';

	$morehtmlref = '<div class="refidno">';
	//Ref customer
	/*
	$morehtmlref.=$form->editfieldkey("RefCustomer", 'ref_client', $object->ref_client, $object, 0, 'string', '', 0, 1);
	//Thirdparty
	$morehtmlref.=$form->editfieldval("RefCustomer", 'ref_client', $object->ref_client, $object, 0, 'string', '', null, null, '', 1);
	//Project
	$morehtmlref.='<br>'.$langs->trans('ThirdParty') . ' : ' . (is_object($object->thirdparty) ? $object->thirdparty->getNomUrl(1) : '');
	if (isModEnabled('project')) {
		$langs->load("projects");
		$morehtmlref.='<br>'.$langs->trans('Project') . ' ';
		if ($permissiontoadd) {
			//$morehtmlref.='<a class="editfielda" href="' . $_SERVER['PHP_SELF'] . '?action=classify&token='.newToken().'&id=' . $object->id . '">' . img_edit($langs->transnoentitiesnoconv('SetProject')) . '</a> : ';
			if ($action != 'classify') {
			}
			$morehtmlref.=' : ';
			//$morehtmlref.=$form->form_project($_SERVER['PHP_SELF'] . '?id=' . $object->id, $object->socid, $object->fk_project, 'projectid', 0, 0, 1, 1);
			if ($action == 'classify') {
				$morehtmlref.='<form method="post" action="'.$_SERVER['PHP_SELF'].'?id='.$object->id.'">';
				$morehtmlref.='<input type="hidden" name="action" value="classin">';
				$morehtmlref.='<input type="hidden" name="token" value="'.newToken().'">';
				$morehtmlref.=$formproject->select_projects($object->socid, $object->fk_project, 'projectid', $maxlength, 0, 1, 0, 1, 0, 0, '', 1);
				$morehtmlref.='<input type="submit" class="button valignmiddle" value="'.$langs->trans("Modify").'">';
				$morehtmlref.='</form>';
			} else {
				$morehtmlref.=$form->form_project($_SERVER['PHP_SELF'] . '?id=' . $object->id, $object->socid, $object->fk_project, 'none', 0, 0, 0, 1);
			}
		} else {
			if (!empty($object->fk_project)) {
				$proj = new Project($db);
				$proj->fetch($object->fk_project);
				$morehtmlref .= ': '.$proj->getNomUrl();
			} else {
				$morehtmlref .= '';
			}
		}
	}*/
	$morehtmlref .= '</div>';


	dol_banner_tab($object, 'ref', $linkback, 1, 'ref', 'ref', $morehtmlref);

	print '<div class="fichecenter">';
	print '<div class="underbanner clearboth"></div>';

	$object->info($object->id);
	dol_print_object_info($object, 1);

	print '</div>';

	//Actions buttons
	print dol_get_fiche_end();

	$objthirdparty = $object;
	$objcon = new stdClass();

	$out = '&origin='.urlencode($object->element.(property_exists($object, 'module') ? '@'.$object->module : '')).'&originid='.urlencode($object->id);
	$urlbacktopage = $_SERVER['PHP_SELF'].'?id='.$object->id;
	$out .= '&backtopage='.urlencode($urlbacktopage);
	$permok = $user->hasRight('agenda', 'myactions', 'create');
	//$out.='<a href="'.DOL_URL_ROOT.'/comm/action/card.php?action=create';
	if ((!empty($objthirdparty->id) || !empty($objcon->id)) && $permok) {
		if (get_class($objthirdparty) == 'Societe') {
			$out .= '&socid='.urlencode($objthirdparty->id);
		}
		//$out.=$langs->trans("AddAnAction").' ';
		$out .= (!empty($objcon->id) ? '&contactid='.urlencode($objcon->id) : '');
		//$out.="</a>";
		//$out.=img_picto($langs->trans("AddAnAction"),'filenew');
	}

	print '<div class="tabsAction">';
	$morehtmlright = '';
	if (version_compare(DOL_VERSION, '22.0.0', '>=')) {
		$messagingUrl = dol_buildpath("/listes/spareparts_agenda.php", 1).'?id='.$object->id;
		if ($mode != 'messaging') {
			$messagingUrl .= '&mode=messaging';
			$valbtnmessaging = 2;
			$valbtnlist = 1;
		} else {
			$messagingUrl .= '&mode=list';
			$valbtnmessaging = 1;
			$valbtnlist = 2;
		}
		$morehtmlright .= dolGetButtonTitle($langs->trans('ShowAsConversation'), '', 'fa fa-comments imgforviewmode', $messagingUrl, '', $valbtnmessaging);
		$morehtmlright .= dolGetButtonTitle($langs->trans('MessageListViewType'), '', 'fa fa-bars imgforviewmode', $messagingUrl, '', $valbtnlist);
	}

	if (isModEnabled('agenda')) {
		if ($user->hasRight('agenda', 'myactions', 'create') || $user->hasRight('agenda', 'allactions', 'create')) {
			$morehtmlright .= dolGetButtonTitle($langs->trans('AddAction'), '', 'fa fa-plus-circle', DOL_URL_ROOT.'/comm/action/card.php?action=create'.$out);
		} else {
			$morehtmlright .= dolGetButtonTitle($langs->trans('AddAction'), '', 'fa fa-plus-circle', DOL_URL_ROOT.'/comm/action/card.php?action=create'.$out, '', 0);
		}
	}
	print '</div>';


	if (isModEnabled('agenda') && ($user->hasRight('agenda', 'myactions', 'read') || $user->hasRight('agenda', 'allactions', 'read'))) {
		print '<br>';

		$param = '&id='.$object->id.(!empty($socid) ? '&socid='.$socid : '');
		if (!empty($contextpage) && $contextpage != $_SERVER["PHP_SELF"]) {
			$param .= '&contextpage='.urlencode($contextpage);
		}
		if ($limit > 0 && $limit != $conf->liste_limit) {
			$param .= '&limit='.((int) $limit);
			//Try to know count of actioncomm from cache
		}
		//require_once DOL_DOCUMENT_ROOT.'/core/lib/memory.lib.php';
		$nbEvent = 0;
		//$nbEvent = dol_getcache($cachekey);
		//$cachekey = 'count_events_spareparts_'.$object->id;
		$titlelist = $langs->trans("Actions").(is_numeric($nbEvent) ? '<span class="opacitymedium colorblack paddingleft">('.$nbEvent.')</span>' : '');

		//List of all actions
		print_barre_liste($titlelist, 0, $_SERVER["PHP_SELF"], '', $sortfield, $sortorder, '', 0, -1, '', 0, $morehtmlright, '', 0, 1, 0);
		$filters = array();
		$filters['search_agenda_label'] = $search_agenda_label;
		//TODO Replace this with same code than into list.php
		$filters['search_rowid'] = $search_rowid;
		if ($mode == 'messaging') {
			show_actions_messaging($conf, $langs, $db, $object, null, 0, $actioncode, '', $filters, $sortfield, $sortorder, property_exists($object, 'module') ? $object->module : '');
		} else {
			show_actions_done($conf, $langs, $db, $object, null, 0, $actioncode, '', $filters, $sortfield, $sortorder, property_exists($object, 'module') ? $object->module : '');
		}
	}
	//End of page
}
llxFooter();
$db->close();
