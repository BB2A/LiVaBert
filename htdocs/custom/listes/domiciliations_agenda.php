<?php
/* Copyright (C) 2017  		Laurent Destailleur 	<eldy@users.sourceforge.net>
 * Copyright (C) 2020-2025	Anthony Berton 			<anthony.berton@bb2a.fr>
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
 *  \file       domiciliations_agenda.php
 *  \ingroup    listes
 *  \brief      Page of Domiciliations events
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

require_once DOL_DOCUMENT_ROOT.'/contact/class/contact.class.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/company.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/functions2.lib.php';
dol_include_once('/listes/class/domiciliations.class.php');
//Load translation files required by the page
dol_include_once('/listes/lib/listes_domiciliations.lib.php');
//Get parameters
$langs->loadLangs(array("listes@listes","other"));
$id			= GETPOST('id', 'int');
$ref        = GETPOST('ref', 'alpha');
$action		= GETPOST('action', 'alpha');
$cancel     = GETPOST('cancel', 'aZ09');
$backtopage = GETPOST('backtopage', 'alpha');
$mode = GETPOST('mode', 'alpha');

if (GETPOST('actioncode', 'array')) {
	$actioncode=GETPOST('actioncode', 'array', 3);
	if (! count($actioncode)) $actioncode='0';
} else {
	$actioncode=GETPOST("actioncode", "alpha", 3)?GETPOST("actioncode", "alpha", 3):(GETPOST("actioncode")=='0'?'0':(empty($conf->global->AGENDA_DEFAULT_FILTER_TYPE_FOR_OBJECT)?'':$conf->global->AGENDA_DEFAULT_FILTER_TYPE_FOR_OBJECT));
}
$search_rowid = GETPOST('search_rowid');
$search_agenda_label=GETPOST('search_agenda_label');

//Security check - Protection if external user
$permissiontoread = $user->rights->listes->read;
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
if (!$permissiontoread) accessforbidden();

$limit = GETPOST('limit', 'int')?GETPOST('limit', 'int'):$conf->liste_limit;
$sortfield = GETPOST("sortfield", 'alpha');
$sortorder = GETPOST("sortorder", 'alpha');
$page = GETPOST("page", 'int');
//If $page is not defined, or '' or -1
if (empty($page) || $page == -1) { $page = 0; }
$offset = $limit * $page;
$pageprev = $page - 1;
$pagenext = $page + 1;
if (! $sortfield) $sortfield='a.datep,a.id';
//Initialize technical objects
if (! $sortorder) $sortorder='DESC';
$object=new Domiciliations($db);
$extrafields = new ExtraFields($db);
$diroutputmassaction=$conf->listes->dir_output . '/temp/massgeneration/'.$user->id;
//Note that conf->hooks_modules contains array
$hookmanager->initHooks(array('domiciliationsagenda','globalcard'));
// Fetch optionals attributes and labels
//Load object
$extralabels = $extrafields->fetch_name_optionals_label('domiciliations');
// Must be include, not include_once. Include fetch and fetch_thirdparty but not fetch_optionals
//Must be include, not include_once
include DOL_DOCUMENT_ROOT.'/core/actions_fetchobject.inc.php';
if ($id > 0 || !empty($ref)) {
	$upload_dir = $conf->listes->multidir_output[!empty($object->entity) ? $object->entity : $conf->entity]."/".$object->id;
}


/*
 *	Actions
 */

$parameters = array('id'=>$id);
//Note that $action and $object may have been modified by some hooks
$reshook=$hookmanager->executeHooks('doActions', $parameters, $object, $action);
if ($reshook < 0) setEventMessages($hookmanager->error, $hookmanager->errors, 'errors');

//Cancel
if (empty($reshook)) {
	if (GETPOST('cancel', 'alpha') && ! empty($backtopage)) {
		header("Location: ".$backtopage);
		exit;
		//Purge search criteria
	}
	//All tests are required to be compatible with all browsers
	if (GETPOST('button_removefilter_x', 'alpha') || GETPOST('button_removefilter.x', 'alpha') || GETPOST('button_removefilter', 'alpha')) {
		$actioncode='';
		$search_agenda_label='';
	}
}



/*
 *	View
 */

$contactstatic = new Contact($db);

$form = new Form($db);

if ($object->id > 0) {
	$title = $langs->trans("Domiciliation")." - ".$langs->trans('Agenda');
	$title = $langs->trans("Domiciliation")." ".$object->ref." - ".$langs->trans("Agenda");
	$help_url = 'EN:Module_Domiciliations_En|FR:Module_Domiciliations_Fr';
	llxHeader('', $title, $help_url, '', 0, 0, '', '', '', 'mod-listes page-card_agenda');

	if (! empty($conf->notification->enabled)) $langs->load("mails");
	$head = domiciliationsPrepareHead($object);


	//Object card
	dol_fiche_head($head, 'agenda', $langs->trans("Domiciliations"), -1, $object->picto.' infobox-contrat valignmiddle widthpictotitle pictotitle');
	// ------------------------------------------------------------
	$linkback = '<a href="' .dol_buildpath('/listes/domiciliations_list.php', 1) . '?restore_lastsearch_values=1' . (! empty($socid) ? '&socid=' . $socid : '') . '">' . $langs->trans("BackToList") . '</a>';

	$morehtmlref='<div class="refidno">';
	//Ref customer
	/*
	 $morehtmlref.=$form->editfieldkey("RefCustomer", 'ref_client', $object->ref_client, $object, 0, 'string', '', 0, 1);
	 //Thirdparty
	 $morehtmlref.=$form->editfieldval("RefCustomer", 'ref_client', $object->ref_client, $object, 0, 'string', '', null, null, '', 1);
	 //Project
	 $morehtmlref.='<br>'.$langs->trans('ThirdParty') . ' : ' . $object->thirdparty->getNomUrl(1);
	 if (! empty($conf->projet->enabled))
	 {
	 $langs->load("projects");
	 $morehtmlref.='<br>'.$langs->trans('Project') . ' ';
	 if ($user->rights->listes->creer)
	 {
	 //$morehtmlref.='<a href="' . $_SERVER['PHP_SELF'] . '?action=classify&amp;id=' . $object->id . '">' . img_edit($langs->transnoentitiesnoconv('SetProject')) . '</a> : ';
	 if ($action != 'classify')
		 $morehtmlref.=' : ';
		 //$morehtmlref.=$form->form_project($_SERVER['PHP_SELF'] . '?id=' . $object->id, $object->socid, $object->fk_project, 'projectid', 0, 0, 1, 1);
		 if ($action == 'classify') {
		 $morehtmlref.='<form method="post" action="'.$_SERVER['PHP_SELF'].'?id='.$object->id.'">';
		 $morehtmlref.='<input type="hidden" name="action" value="classin">';
		 $morehtmlref.='<input type="hidden" name="token" value="'.$_SESSION['newtoken'].'">';
		 $morehtmlref.=$formproject->select_projects($object->socid, $object->fk_project, 'projectid', $maxlength, 0, 1, 0, 1, 0, 0, '', 1);
		 $morehtmlref.='<input type="submit" class="button valignmiddle" value="'.$langs->trans("Modify").'">';
		 $morehtmlref.='</form>';
		 } else {
		 $morehtmlref.=$form->form_project($_SERVER['PHP_SELF'] . '?id=' . $object->id, $object->socid, $object->fk_project, 'none', 0, 0, 0, 1);
		 }
		 } else {
		 if (! empty($object->fk_project)) {
		 $proj = new Project($db);
		 $proj->fetch($object->fk_project);
		 $morehtmlref.='<a href="'.DOL_URL_ROOT.'/projet/card.php?id=' . $object->fk_project . '" title="' . $langs->trans('ShowProject') . '">';
		 $morehtmlref.=$proj->ref;
		 $morehtmlref.='</a>';
		 } else {
		 $morehtmlref.='';
		 }
		 }
		 }*/
	$morehtmlref.='</div>';


	dol_banner_tab($object, 'ref', $linkback, 1, 'ref', 'ref', $morehtmlref);

	print '<div class="fichecenter">';
	print '<div class="underbanner clearboth"></div>';

	$object->info($object->id);
	dol_print_object_info($object, 1);

	print '</div>';

	//Actions buttons
	dol_fiche_end();

	$objthirdparty=$object;
	$objcon=new stdClass();

	$out='&origin='.$object->element.'&originid='.$object->id;
	$permok=$user->rights->agenda->myactions->create;
	//$out.='<a href="'.DOL_URL_ROOT.'/comm/action/card.php?action=create';
	if ((! empty($objthirdparty->id) || ! empty($objcon->id)) && $permok) {
		if (get_class($objthirdparty) == 'Societe') $out.='&amp;socid='.$objthirdparty->id;
		//$out.=$langs->trans("AddAnAction").' ';
		$out.=(! empty($objcon->id)?'&amp;contactid='.$objcon->id:'').'&amp;backtopage=1&amp;percentage=-1';
		//$out.="</a>";
		//$out.=img_picto($langs->trans("AddAnAction"),'filenew');
	}


	print '<div class="tabsAction">';
	$morehtmlright = '';
	if (version_compare(DOL_VERSION, '22.0.0', '>=')) {
		$messagingUrl = dol_buildpath("/listes/domiciliations_agenda.php", 1).'?id='.$object->id;
		if ($mode != 'messaging') {
			$messagingUrl .= '&mode=messaging';
			$valbtnmessaging = 2;
			$valbtnlist = 1;
		} else {
			$messagingUrl .= '&mode=list';
			$valbtnmessaging = 1;
			$valbtnlist = 2;
		}
		$morehtmlright .= dolGetButtonTitle($langs->trans('ShowAsConversation'), '', 'fa fa-comments imgforviewmode', $messagingUrl, '', 1);
		$morehtmlright .= dolGetButtonTitle($langs->trans('MessageListViewType'), '', 'fa fa-bars imgforviewmode', $messagingUrl, '', 2);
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
