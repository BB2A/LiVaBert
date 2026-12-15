<?php
/* Copyright (C) 2007-2017	Laurent Destailleur			<eldy@users.sourceforge.net>
 * Copyright (C) 2020-2026	Anthony Berton				<anthony.berton@bb2a.fr>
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
 *   	\file       identifiants_list.php
 *		\ingroup    listes
 *		\brief      List page for identifiants
// Do not create database handler $db
//if (! defined('NOREQUIREDB'))              define('NOREQUIREDB','1');
 */
//Do not load object $user
//if (! defined('NOREQUIREUSER'))            define('NOREQUIREUSER','1');
//Do not load object $mysoc
//if (! defined('NOREQUIRESOC'))             define('NOREQUIRESOC','1');
//Do not load object $langs
//if (! defined('NOREQUIRETRAN'))            define('NOREQUIRETRAN','1');
//Do not check injection attack on GET parameters
//if (! defined('NOSCANGETFORINJECTION'))    define('NOSCANGETFORINJECTION','1');
//Do not check injection attack on POST parameters
//if (! defined('NOSCANPOSTFORINJECTION'))   define('NOSCANPOSTFORINJECTION','1');
//Do not check CSRF attack (test on referer + on token if option MAIN_SECURITY_CSRF_WITH_TOKEN is on).
//if (! defined('NOCSRFCHECK'))              define('NOCSRFCHECK','1');
//Do not roll the Anti CSRF token (used if MAIN_SECURITY_CSRF_WITH_TOKEN is on)
//if (! defined('NOTOKENRENEWAL'))           define('NOTOKENRENEWAL','1');
//Do not check style html tag into posted data
//if (! defined('NOSTYLECHECK'))             define('NOSTYLECHECK','1');
//Do not check IP defined into conf $dolibarr_main_restrict_ip
//if (! defined('NOIPCHECK'))                define('NOIPCHECK','1');
//If there is no need to load and show top and left menu
//if (! defined('NOREQUIREMENU'))            define('NOREQUIREMENU','1');
//If we don't need to load the html.form.class.php
//if (! defined('NOREQUIREHTML'))            define('NOREQUIREHTML','1');
//Do not load ajax.lib.php library
//if (! defined('NOREQUIREAJAX'))            define('NOREQUIREAJAX','1');
//If this page is public (can be called outside logged session)
//if (! defined("NOLOGIN"))                  define("NOLOGIN",'1');
//Force lang to a particular value
//if (! defined("MAIN_LANG_DEFAULT"))        define('MAIN_LANG_DEFAULT','auto');
//Force authentication handler
//if (! defined("MAIN_AUTHENTICATION_MODE")) define('MAIN_AUTHENTICATION_MODE','aloginmodule');
//The main.inc.php does not make a redirect if not logged, instead show simple error message
//if (! defined("NOREDIRECTBYMAINTOLOGIN"))  define('NOREDIRECTBYMAINTOLOGIN',1);
//Do not add the HTTP header 'X-Frame-Options: SAMEORIGIN' but 'X-Frame-Options: ALLOWALL'
//if (! defined("XFRAMEOPTIONS_ALLOWALL"))   define('XFRAMEOPTIONS_ALLOWALL',1);

// Load Dolibarr environment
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

require_once DOL_DOCUMENT_ROOT.'/core/class/html.formcompany.class.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/date.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/company.lib.php';
//load listes libraries
require_once DOL_DOCUMENT_ROOT.'/societe/class/societe.class.php';
//Load translation files required by the page
require_once __DIR__ . '/class/identifiants.class.php';
$langs->loadLangs(array("listes@listes","other"));

//The action 'add', 'create', 'edit', 'update', 'view', ...
$action     = GETPOST('action', 'aZ09')?GETPOST('action', 'aZ09'):'view';
//The bulk action (combo box choice into lists)
$massaction = GETPOST('massaction', 'alpha');
//Show files area generated by bulk actions ?
$show_files = GETPOST('show_files', 'int');
//Result of a confirmation
$confirm    = GETPOST('confirm', 'alpha');
//We click on a Cancel button
$cancel     = GETPOST('cancel', 'alpha');
//Array of ids of elements selected into a list
$toselect   = GETPOST('toselect', 'array');
//To manage different context of search
$contextpage= GETPOST('contextpage', 'aZ')?GETPOST('contextpage', 'aZ'):'identifiantslist';
//Go back to a dedicated page
$backtopage = GETPOST('backtopage', 'alpha');
//Option for the css output (always '' except when 'print')
$optioncss  = GETPOST('optioncss', 'aZ');

$id			= GETPOST('id', 'int');

$socid      = GETPOST('socid', 'int');
//Load variable for pagination
$userid     = GETPOST('userid', 'int');
$limit = GETPOST('limit', 'int')?GETPOST('limit', 'int'):$conf->liste_limit;
$sortfield = GETPOST('sortfield', 'alpha');
$sortorder = GETPOST('sortorder', 'alpha');
$page = GETPOST('page', 'int');
//If $page is not defined, or '' or -1 or if we click on clear filters or if we select empty mass action
if (empty($page) || $page == -1 || GETPOST('button_search', 'alpha') || GETPOST('button_removefilter', 'alpha') || (empty($toselect) && $massaction === '0')) { $page = 0; }
$offset = $limit * $page;
$pageprev = $page - 1;
//Initialize technical objects
$pagenext = $page + 1;
$object = new Identifiants($db);
$extrafields = new ExtraFields($db);
$diroutputmassaction = $conf->listes->dir_output . '/temp/massgeneration/'.$user->id;
//Note that conf->hooks_modules contains array
$hookmanager->initHooks(array('identifiantslist'));
// Fetch optionals attributes and labels
//Load $extrafields->attributes['identifiants']
$extralabels = $extrafields->fetch_name_optionals_label('identifiants');
//Default sort order (if not yet defined by previous GETPOST)
$search_array_options = $extrafields->getOptionalsFromPost($object->table_element, '', 'search_');
if (!$sortfield) {
	//Reset is required to avoid key() to return null.
	reset($object->fields);
	//Set here default search field. By default 1st field in definition.
	$sortfield = "t.".key($object->fields);
}
if (!$sortorder) {
	$sortorder = "DESC";
}

$permissiontoread = $user->rights->listes->read;
//Used by the include of actions_setnotes.inc.php
$permissionnote=$user->rights->listes->write;
//Used by the include of actions_dellink.inc.php
$permissiondellink=$user->rights->listes->write;
//Used by the include of actions_lineupdown.inc.php
$permissiontoedit=$user->rights->listes->write;
//Used by the include of actions_addupdatedelete.inc.php
$permissiontoadd=$user->rights->listes->write;

// Security check - Protection if external user
if (isset($user->socid) && $user->socid > 0) {
	$action = '';
	$socid = $user->socid;
}
if ($user->socid > 0) {
	accessforbidden();
	//if ($user->socid > 0) $socid = $user->socid;
}
//$result = restrictedArea($user, 'funding', $object->id, '', '', 'fk_soc', 'rowid', $isdraft);
//$isdraft = (($object->statut == $object::STATUS_DRAFT) ? 1 : 0);
if (!isModEnabled("listes")) {
	accessforbidden();
}

if (!$permissiontoread) {
	accessforbidden();
}
if ($action == 'showpassword') {
	if (!$user->hasRight('listes', 'identifiants', 'read')) {
		accessforbidden();
	}
	if (function_exists('checkToken')) {
		checkToken();
	} elseif (GETPOST('token', 'alpha') != $_SESSION['newtoken']) {
		accessforbidden('ErrorTokenNotValid');
	}
}
//Initialize array of search criterias
$search_all=trim(GETPOST("search_all", 'alpha'));
$search=array();
foreach ($object->fields as $key => $val) {
	if (GETPOST('search_'.$key, 'alpha')) $search[$key]=GETPOST('search_'.$key, 'alpha');
	//List of fields to search into when doing a "search in all"
}
$fieldstosearchall = array();
foreach ($object->fields as $key => $val) {
	if (!empty($val['searchall'])) $fieldstosearchall['t.'.$key]=$val['label'];
	//Definition of fields for list
}
$arrayfields=array();
//If $val['visible']==0, then we never show the field
foreach ($object->fields as $key => $val) {
	if (! empty($val['visible'])) $arrayfields['t.'.$key]=array('label'=>$val['label'], 'checked'=>(($val['visible']<0)?0:1), 'enabled'=>($val['enabled'] && ($val['visible'] != 3)), 'position'=>$val['position']);
	//Extra fields
}
if (isset($extrafields->attributes[$object->table_element]['label'])) {
	if (is_array($extrafields->attributes[$object->table_element]['label']) && count($extrafields->attributes[$object->table_element]['label']) > 0) {
		foreach ($extrafields->attributes[$object->table_element]['label'] as $key => $val) {
			if (! empty($extrafields->attributes[$object->table_element]['list'][$key]))
				$arrayfields["ef.".$key]=array('label'=>$extrafields->attributes[$object->table_element]['label'][$key], 'checked'=>(($extrafields->attributes[$object->table_element]['list'][$key]<0)?0:1), 'position'=>$extrafields->attributes[$object->table_element]['pos'][$key], 'enabled'=>(abs($extrafields->attributes[$object->table_element]['list'][$key])!=3 && $extrafields->attributes[$object->table_element]['perms'][$key]));
		}
	}
}
$object->fields = dol_sort_array($object->fields, 'position');
$arrayfields = dol_sort_array($arrayfields, 'position');



/*
 * Actions
 */

if (GETPOST('cancel', 'alpha')) { $action='list'; $massaction=''; }
if (! GETPOST('confirmmassaction', 'alpha') && $massaction != 'presend' && $massaction != 'confirm_presend') { $massaction=''; }

$parameters=array();
//Note that $action and $object may have been modified by some hooks
$reshook=$hookmanager->executeHooks('doActions', $parameters, $object, $action);
if ($reshook < 0) setEventMessages($hookmanager->error, $hookmanager->errors, 'errors');

//Selection of new fields
if (empty($reshook)) {
	//Purge search criteria
	include DOL_DOCUMENT_ROOT.'/core/actions_changeselectedfields.inc.php';
	//All tests are required to be compatible with all browsers
	if (GETPOST('button_removefilter_x', 'alpha') || GETPOST('button_removefilter.x', 'alpha') ||GETPOST('button_removefilter', 'alpha')) {
		foreach ($object->fields as $key => $val) {
			$search[$key]='';
		}
		$toselect='';
		$search_array_options=array();
	}
	if (GETPOST('button_removefilter_x', 'alpha') || GETPOST('button_removefilter.x', 'alpha') || GETPOST('button_removefilter', 'alpha')
		|| GETPOST('button_search_x', 'alpha') || GETPOST('button_search.x', 'alpha') || GETPOST('button_search', 'alpha')) {
		//Protection to avoid mass action if we force a new search during a mass action confirmation
		$massaction='';
		//Mass actions
	}
	$objectclass='Identifiants';
	$objectlabel='Identifiants';
	$uploaddir = $conf->listes->dir_output;
	include DOL_DOCUMENT_ROOT.'/core/actions_massactions.inc.php';
}



/*
 * View
 */

$form=new Form($db);

//$help_url="EN:Module_Identifiants|FR:Module_Identifiants_FR|ES:Módulo_Identifiants";
$now=dol_now();
$help_url='';
//Build and execute select
$title = $langs->trans($langs->transnoentitiesnoconv("ListIdentifiersList"));
// --------------------------------------------------------------------
$sql = 'SELECT ';
foreach ($object->fields as $key => $val) {
	$sql.='t.'.$key.', ';
	//Add fields from extrafields
}
if (! empty($extrafields->attributes[$object->table_element]['label']))
	foreach ($extrafields->attributes[$object->table_element]['label'] as $key => $val) $sql.=($extrafields->attributes[$object->table_element]['type'][$key] != 'separate' ? "ef.".$key.' as options_'.$key.', ' : '');
//Add fields from hooks
$sql.= " tident.rowid as tidentid, tident.label as tidentlab";
$parameters=array();
//Note that $action and $object may have been modified by hook
$reshook=$hookmanager->executeHooks('printFieldListSelect', $parameters, $object);
$sql.=preg_replace('/^,/', '', $hookmanager->resPrint);
$sql =preg_replace('/,\s*$/', '', $sql);
$sql.= " FROM ".MAIN_DB_PREFIX.$object->table_element." as t";
if (isset($extrafields->attributes[$object->table_element]['label'])) {
	if (is_array($extrafields->attributes[$object->table_element]['label']) && count($extrafields->attributes[$object->table_element]['label'])) $sql.= " LEFT JOIN ".MAIN_DB_PREFIX.$object->table_element."_extrafields as ef on (t.rowid = ef.fk_object)";
}
$sql.= " LEFT JOIN ".MAIN_DB_PREFIX."c_listes_identifiants as tident ON t.fk_type = tident.rowid";
if ($object->ismultientitymanaged == 1) $sql.= " WHERE t.entity IN (".getEntity($object->element).")";
//BB2A: Filter when a third party is selected
else $sql.=" WHERE 1 = 1";
if ($socid > 0) $sql.= " AND t.fk_soc = ".$socid;


foreach ($search as $key => $val) {
	if ($key == 'status' && $search[$key] == -1) continue;
	$mode_search=(($object->isInt($object->fields[$key]) || $object->isFloat($object->fields[$key])) ? 1 : 0);
	if ($search[$key] == '-1') $search[$key] = '';
	if (strpos($object->fields[$key]['type'], 'integer:') === 0) {
		if ($search[$key] == '-1') $search[$key] = '';
		$mode_search = 2;
	}
	if ($search[$key] != '') $sql.=natural_search($key, $search[$key], (($key == 'status')?2:$mode_search));
}
//Add where from extra fields
if ($search_all) $sql.= natural_search(array_keys($fieldstosearchall), $search_all);
//Add where from hooks
include DOL_DOCUMENT_ROOT.'/core/tpl/extrafields_list_search_sql.tpl.php';
$parameters=array();
//Note that $action and $object may have been modified by hook
$reshook=$hookmanager->executeHooks('printFieldListWhere', $parameters, $object);
$sql.=$hookmanager->resPrint;

/* If a group by is required
$sql.= " GROUP BY "
foreach($object->fields as $key => $val)
{
	$sql.='t.'.$key.', ';
//Add fields from extrafields
}
if (! empty($extrafields->attributes[$object->table_element]['label'])) {
	//Add where from hooks
	foreach ($extrafields->attributes[$object->table_element]['label'] as $key => $val) $sql.=($extrafields->attributes[$object->table_element]['type'][$key] != 'separate' ? "ef.".$key.', ' : '');
$parameters=array();
//Note that $action and $object may have been modified by hook
$reshook=$hookmanager->executeHooks('printFieldListGroupBy',$parameters);
$sql.=$hookmanager->resPrint;
$sql=preg_replace('/, $/','', $sql);
*/

//Count total nb of records
$sql.=$db->order($sortfield, $sortorder);
$nbtotalofrecords = '';
if (empty($conf->global->MAIN_DISABLE_FULL_SCANLIST)) {
	$resql = $db->query($sql);
	$nbtotalofrecords = $db->num_rows($resql);
	//if total of record found is smaller than page * limit, goto and load page 0
	if (($page * $limit) > $nbtotalofrecords) {
		$page = 0;
		$offset = 0;
	}
	//if total of record found is smaller than limit, no need to do paging and to restart another select with limits set.
}
if (is_numeric($nbtotalofrecords) && $limit > $nbtotalofrecords) {
	$num = $nbtotalofrecords;
} else {
	$sql.= $db->plimit($limit+1, $offset);

	$resql=$db->query($sql);
	if (! $resql) {
		dol_print_error($db);
		exit;
	}

	$num = $db->num_rows($resql);
	//Direct jump if only one record found
}
if ($num == 1 && ! empty($conf->global->MAIN_SEARCH_DIRECT_OPEN_IF_ONLY_ONE) && $search_all) {
	$obj = $db->fetch_object($resql);
	$id = $obj->rowid;
	header("Location: ".dol_buildpath('/listes/identifiants_card.php', 1).'?id='.$id);
	exit;
	//Output page
}
// --------------------------------------------------------------------

//BB2A: Create the tabs
llxHeader('', $title, $help_url);

//BB2A: Retrieve the third-party table
if (!empty($socid)) {
	$soc = new Societe($db);
	if ($socid > 0 || ! empty($ref)) {
		$result = $soc->fetch($socid);
	}

	$head = societe_prepare_head($soc);
	//BB2A: Display the third-party banner
	dol_fiche_head($head, 'Identifiants', $langs->trans("ThirdParty"), 0, 'company');

	$linkback = '<a href="'.DOL_URL_ROOT.'/societe/list.php?restore_lastsearch_values=1">'.$langs->trans("BackToList").'</a>';

	dol_banner_tab($soc, 'socid', $linkback, (!empty($user->societe_id) ? 0 : 1), 'rowid', 'nom');

	$cssclass='titlefield';

	print '<div class="fichecenter">';

	print '<div class="underbanner clearboth"></div>';
	print '<table class="border centpercent tableforfield">';

	//Old not used prefix field
	if (! empty($conf->global->SOCIETE_USEPREFIX)) {
		print '<tr><td class="'.$cssclass.'">'.$langs->trans('Prefix').'</td><td colspan="3">'.$soc->prefix_comm.'</td></tr>';
	}

	if ($soc->client) {
		print '<tr><td class="'.$cssclass.'">';
			print $langs->trans('CustomerCode').'</td><td colspan="3">';
			print $soc->code_client;
			if ($soc->check_codeclient() <> 0) print ' <font class="error">('.$langs->trans("WrongCustomerCode").')</font>';
			print '</td></tr>';
	}

	if ($soc->fournisseur) {
			print '<tr><td class="'.$cssclass.'">';
			print $langs->trans('SupplierCode').'</td><td colspan="3">';
			print $soc->code_fournisseur;
			if ($soc->check_codefournisseur() <> 0) print ' <font class="error">('.$langs->trans("WrongSupplierCode").')</font>';
			print '</td></tr>';
	}

	print '</table></div></div>';
	//Example : Adding jquery code
}
//jQuery(document).ready(function() {
// print '<script type="text/javascript" language="javascript">
//{
// 	function init_myfunc()
//jQuery("#myid").attr(\'disabled\',\'disabled\');
// 		jQuery("#myid").removeAttr(\'disabled\');
//init_myfunc();
// 	}
//init_myfunc();
// 	jQuery("#mybutton").click(function() {
//});
// 	});
// </script>';

$arrayofselected=is_array($toselect)?$toselect:array();

$param='';
if (! empty($contextpage) && $contextpage != $_SERVER["PHP_SELF"]) $param.='&contextpage='.urlencode($contextpage);
if ($limit > 0 && $limit != $conf->liste_limit) $param.='&limit='.urlencode($limit);
foreach ($search as $key => $val) {
	if (is_array($search[$key]) && count($search[$key])) foreach ($search[$key] as $skey) $param.='&search_'.$key.'[]='.urlencode($skey);
	else $param.= '&search_'.$key.'='.urlencode($search[$key]);
}
if ($optioncss != '')     $param.='&optioncss='.urlencode($optioncss);
if (!empty($socid)) {
	$param = '&socid='.urlencode($socid);
	//Add $param from extra fields
}
//List of mass actions available
include DOL_DOCUMENT_ROOT.'/core/tpl/extrafields_list_search_param.tpl.php';
//'validate'=>$langs->trans("Validate"),
$arrayofmassactions =  array(
	//'builddoc'=>$langs->trans("PDFMerge"),
	//'generate_doc'=>$langs->trans("ReGeneratePDF"),
	//'presend'=>$langs->trans("SendByMail"),
);
if ($user->rights->listes->delete) $arrayofmassactions['predelete']='<span class="fa fa-trash paddingrightonly"></span>'.$langs->trans("Delete");
if (GETPOST('nomassaction', 'int') || in_array($massaction, array('presend','predelete'))) $arrayofmassactions=array();
$massactionbutton = $form->selectMassAction('', $arrayofmassactions);

print '<form method="POST" id="searchFormList" action="'.$_SERVER["PHP_SELF"].'?socid='.$socid.'">';
if ($optioncss != '') print '<input type="hidden" name="optioncss" value="'.$optioncss.'">';
print '<input type="hidden" name="token" value="'.$_SESSION['newtoken'].'">';
print '<input type="hidden" name="formfilteraction" id="formfilteraction" value="list">';
print '<input type="hidden" name="action" value="list">';
print '<input type="hidden" name="sortfield" value="'.$sortfield.'">';
print '<input type="hidden" name="sortorder" value="'.$sortorder.'">';
print '<input type="hidden" name="page" value="'.$page.'">';
print '<input type="hidden" name="contextpage" value="'.$contextpage.'">';

$newcardbutton = dolGetButtonTitle($langs->trans('New'), '', 'fa fa-plus-circle', DOL_URL_ROOT.'/custom/listes/identifiants_card.php?socid='.$socid.'&action=create&backtopage='.urlencode($_SERVER['REQUEST_URI']), '', $user->hasRight('listes', 'identifiants', 'write'));
if (function_exists('dolDecrypt')) {
	if ($action != 'showpassword') {
		$newcardbutton .= dolGetButtonTitle($langs->trans('ShowPassWord'), '', 'fa fa-eye', DOL_URL_ROOT.'/custom/listes/identifiants_list.php?socid='.$socid.'&action=showpassword&token='.newToken().'&backtopage='.urlencode($_SERVER['REQUEST_URI']), '', $user->hasRight('listes', 'identifiants', 'write'));
	} elseif ($action == 'showpassword') {
		$newcardbutton .= dolGetButtonTitle($langs->trans('ShowPassWord'), '', 'fa fa-eye-slash', DOL_URL_ROOT.'/custom/listes/identifiants_list.php?socid='.$socid.'&token='.newToken().'&backtopage='.urlencode($_SERVER['REQUEST_URI']), '', $user->hasRight('listes', 'identifiants', 'write'));
	}
}

//Add code for pre mass action (confirmation or email presend form)
print_barre_liste($title, $page, $_SERVER["PHP_SELF"], $param, $sortfield, $sortorder, $massactionbutton, $num, $nbtotalofrecords, 'object_'.$object->picto.' infobox-contrat valignmiddle widthpictotitle pictotitle', 0, $newcardbutton, '', $limit);
$topicmail="SendIdentifiantsRef";
$modelmail="identifiants";
$objecttmp=new Identifiants($db);
$trackid='xxxx'.$object->id;
include DOL_DOCUMENT_ROOT.'/core/tpl/massactions_pre.tpl.php';

if ($search_all) {
	foreach ($fieldstosearchall as $key => $val) $fieldstosearchall[$key]=$langs->trans($val);
	print '<div class="divsearchfieldfilter">'.$langs->trans("FilterOnInto", $search_all) . join(', ', $fieldstosearchall).'</div>';
}

$moreforfilter = '';
/*$moreforfilter.='<div class="divsearchfield">';
$moreforfilter.= $langs->trans('MyFilter') . ': <input type="text" name="search_myfield" value="'.dol_escape_htmltag($search_myfield).'">';
$moreforfilter.= '</div>';*/

$parameters=array();
//Note that $action and $object may have been modified by hook
$reshook=$hookmanager->executeHooks('printFieldPreListTitle', $parameters, $object);
if (empty($reshook)) $moreforfilter .= $hookmanager->resPrint;
else $moreforfilter = $hookmanager->resPrint;

if (! empty($moreforfilter)) {
	print '<div class="liste_titre liste_titre_bydiv centpercent">';
	print $moreforfilter;
	print '</div>';
}

$varpage=empty($contextpage)?$_SERVER["PHP_SELF"]:$contextpage;
//This also change content of $arrayfields
$selectedfields = $form->multiSelectArrayWithCheckbox('selectedfields', $arrayfields, $varpage, getDolGlobalString('MAIN_CHECKBOX_LEFT_COLUMN', ''));
$selectedfields.=(count($arrayofmassactions) ? $form->showCheckAddButtons('checkforselect', 1) : '');

//You can use div-table-responsive-no-min if you dont need reserved height for your table
print '<div class="div-table-responsive">';
//Fields title search
print '<table class="tagtable liste'.($moreforfilter?" listwithfilterbefore":"").'">'."\n";
// --------------------------------------------------------------------

if (!($socid)) {
	//Action column (Show the massaction button only when this page is not opend from the Extended POS)
	print '<tr class="liste_titre">';
	if (!empty($conf->global->MAIN_CHECKBOX_LEFT_COLUMN)) {
		print '<td class="liste_titre maxwidthsearch">';
		$searchpicto = $form->showFilterButtons('left');
		print $searchpicto;
		print '</td>';
	}
	foreach ($object->fields as $key => $val) {
		$cssforfield = (empty($val['csslist']) ? (empty($val['css']) ? '' : $val['css']) : $val['csslist']);
		if ($key == 'status') {
			$cssforfield .= ($cssforfield ? ' ' : '').'center';
		} elseif (in_array($val['type'], array('date', 'datetime', 'timestamp'))) {
			$cssforfield .= ($cssforfield ? ' ' : '').'center';
		} elseif (in_array($val['type'], array('timestamp'))) {
			$cssforfield .= ($cssforfield ? ' ' : '').'nowrap';
		} elseif (in_array($val['type'], array('double(24,8)', 'double(6,3)', 'integer', 'real', 'price')) && $val['label'] != 'TechnicalID' && empty($val['arrayofkeyval'])) {
			$cssforfield .= ($cssforfield ? ' ' : '').'right';
		}
		if (!empty($arrayfields['t.'.$key]['checked'])) {
			print '<td class="liste_titre'.($cssforfield ? ' '.$cssforfield : '').'">';
			if (!empty($val['arrayofkeyval']) && is_array($val['arrayofkeyval'])) {
				print $form->selectarray('search_'.$key, $val['arrayofkeyval'], isset($search[$key]) ? $search[$key] : '', $val['notnull'], 0, 0, '', 1, 0, 0, '', 'maxwidth100', 1);
			} elseif ((strpos($val['type'], 'integer:') === 0) || (strpos($val['type'], 'sellist:')=== 0)) {
				print $object->showInputField($val, $key, isset($search[$key]) ? $search[$key] : '', '', '', 'search_', 'maxwidth125', 1);
			} elseif (!preg_match('/^(date|timestamp|datetime)/', $val['type'])) {
				print '<input type="text" class="flat maxwidth75" name="search_'.$key.'" value="'.dol_escape_htmltag(isset($search[$key]) ? $search[$key] : '').'">';
			} elseif (preg_match('/^(date|timestamp|datetime)/', $val['type'])) {
				print '<div class="nowrap">';
				print $form->selectDate(!empty($search[$key.'_dtstart']) ? $search[$key.'_dtstart'] : '', "search_".$key."_dtstart", 0, 0, 1, '', 1, 0, 0, '', '', '', '', 1, '', $langs->trans('From'));
				print '</div>';
				print '<div class="nowrap">';
				print $form->selectDate(!empty($search[$key.'_dtend']) ? $search[$key.'_dtend'] : '', "search_".$key."_dtend", 0, 0, 1, '', 1, 0, 0, '', '', '', '', 1, '', $langs->trans('to'));
				print '</div>';
			}
			print '</td>';
		}
		//Extra fields
	}
	//Fields from hook
	include DOL_DOCUMENT_ROOT.'/core/tpl/extrafields_list_search_input.tpl.php';
	$parameters=array('arrayfields'=>$arrayfields);
	//Note that $action and $object may have been modified by hook
	$reshook=$hookmanager->executeHooks('printFieldListOption', $parameters, $object);
	//Action column (Show the massaction button only when this page is not opend from the Extended POS)
	print $hookmanager->resPrint;
	if (empty($conf->global->MAIN_CHECKBOX_LEFT_COLUMN)) {
		print '<td class="liste_titre maxwidthsearch">';
		$searchpicto = $form->showFilterButtons();
		print $searchpicto;
		print '</td>';
	}
	print '</tr>'."\n";
	//Fields title label
}
// --------------------------------------------------------------------
//Action column (Show the massaction button only when this page is not opend from the Extended POS)
print '<tr class="liste_titre">';
if (!empty($conf->global->MAIN_CHECKBOX_LEFT_COLUMN)) {
	print_liste_field_titre($selectedfields, $_SERVER["PHP_SELF"], "", '', '', '', $sortfield, $sortorder, 'center maxwidthsearch actioncolumn ');
}
foreach ($object->fields as $key => $val) {
	$cssforfield=(empty($val['css'])?'':$val['css']);
	if ($key == 'status') $cssforfield.=($cssforfield?' ':'').'center';
	elseif (in_array($val['type'], array('date','datetime','timestamp'))) $cssforfield.=($cssforfield?' ':'').'center';
	elseif (in_array($val['type'], array('timestamp'))) $cssforfield.=($cssforfield?' ':'').'nowrap';
	elseif (in_array($val['type'], array('double(24,8)', 'double(6,3)', 'integer', 'real', 'price')) && $key != ('status' && 'fk_type' && 'fk_type_mat')) $cssforfield.=($cssforfield?' ':'').'right';
	if (! empty($arrayfields['t.'.$key]['checked'])) {
		print getTitleFieldOfList($arrayfields['t.'.$key]['label'], 0, $_SERVER['PHP_SELF'], 't.'.$key, '', $param, ($cssforfield?'class="'.$cssforfield.'"':''), $sortfield, $sortorder, ($cssforfield?$cssforfield.' ':''))."\n";
	}
	//Extra fields
}
//Hook fields
include DOL_DOCUMENT_ROOT.'/core/tpl/extrafields_list_search_title.tpl.php';
$parameters=array('arrayfields'=>$arrayfields,'param'=>$param,'sortfield'=>$sortfield,'sortorder'=>$sortorder);
//Note that $action and $object may have been modified by hook
$reshook=$hookmanager->executeHooks('printFieldListTitle', $parameters, $object);
//Action column (Show the massaction button only when this page is not opend from the Extended POS)
print $hookmanager->resPrint;
if (empty($conf->global->MAIN_CHECKBOX_LEFT_COLUMN)) {
	print getTitleFieldOfList($selectedfields, 0, $_SERVER["PHP_SELF"], '', '', '', '', $sortfield, $sortorder, 'center maxwidthsearch ')."\n";
}
//Detect if we need a fetch on each output line
print '</tr>'."\n";
$needToFetchEachLine=0;
if (isset($extrafields->attributes[$object->table_element]['computed']) && is_array($extrafields->attributes[$object->table_element]['computed']) && count($extrafields->attributes[$object->table_element]['computed']) > 0) {
	foreach ($extrafields->attributes[$object->table_element]['computed'] as $key => $val) {
		//There is at least one compute field that use $object
		if (preg_match('/\$object/', $val)) $needToFetchEachLine++;
	}
	//Loop on record
}
// --------------------------------------------------------------------
$i=0;
$totalarray=array();
$totalarray['nbfield'] = 0;
while ($i < min($num, $limit)) {
	$obj = $db->fetch_object($resql);
	//Should not happen
	if (empty($obj)) break;

	// Store properties in $object
	$object->id = $obj->rowid;
	foreach ($object->fields as $key => $val) {
		if (property_exists($obj, $key)) $object->$key = $obj->$key;
		//Show here line of result
	}
	//Action column (Show the massaction button only when this page is not opend from the Extended POS)
	print '<tr class="oddeven">';
	if (!empty($conf->global->MAIN_CHECKBOX_LEFT_COLUMN)) {
		print '<td class="nowrap center actioncolumn">';
		print $object->constructConnectLink('small');
		//If we are in select mode (massactionbutton defined) or if we have already selected and sent an action ($massaction) defined
		if (($massactionbutton || $massaction) && $contextpage != 'poslist') {
			if ($permissiontoedit) {
				if (version_compare(DOL_VERSION, '22.0.0') >= 0 && 1==2) {
					$htmlname = 'identifiants'.$object->id;
					//Add html code to add the edit button and go back
					$urltoopen = '/custom/listes/identifiants_card.php?id='.$obj->rowid.'&action=edit';
					$jsonclose = 'location.reload();';
					print dolButtonToOpenUrlInDialogPopup($htmlname, $langs->transnoentitiesnoconv("Identifiant"), img_picto('', 'edit', 'class="pictofixedwidth"'), $urltoopen, '', '', '', $jsonclose);
				} else {
					$url = dol_buildpath('/listes/identifiants_card.php', 1).'?id='.$object->id.'&action=edit&backtopage='.urlencode($_SERVER['PHP_SELF'].'?'.$param);
					print '<a href="'.$url.'">'.img_picto('', 'edit', 'class="pictofixedwidth"').'</a>';
				}
			}
			$selected = 0;
			if (in_array($obj->rowid, $arrayofselected)) {
				$selected = 1;
			}
			print '<input id="cb'.$obj->rowid.'" class="flat checkforselect" type="checkbox" name="toselect[]" value="'.$obj->rowid.'"'.($selected ? ' checked="checked"' : '').'>';
		}
		print '</td>';
		if (!$i) {
			$totalarray['nbfield']++;
		}
	}
	foreach ($object->fields as $key => $val) {
		$cssforfield=(empty($val['css'])?'':$val['css']);

		if (in_array($val['type'], array('date','datetime','timestamp'))) $cssforfield.=($cssforfield?' ':'').'center';
		elseif ($key == 'status') $cssforfield.=($cssforfield?' ':'').'center';

		if (in_array($val['type'], array('timestamp'))) $cssforfield.=($cssforfield?' ':'').'nowrap';
		elseif ($key == 'ref') $cssforfield.=($cssforfield?' ':'').'nowrap';

		if (in_array($val['type'], array('double(24,8)', 'double(6,3)', 'integer', 'real', 'price')) && $key != ('status' && 'fk_type' && 'fk_type_mat')) $cssforfield.=($cssforfield?' ':'').'right';

		if (! empty($arrayfields['t.'.$key]['checked'])) {
			print '<td'.($cssforfield ? ' class="'.$cssforfield.'"' : '').'>';
			if (!empty($val['copytoclipboard']) && !empty($obj->$key) && $val['copytoclipboard'] == 1) {
				print showValueWithClipboardCPButton(dol_escape_htmltag($obj->$key), 0, 'none');
			}
			if ($key == 'status') print $object->getLibStatut(5);
			//Lien hypertext de l'url
			elseif (in_array($val['type'], array('date','datetime','timestamp'))) print $object->showOutputField($val, $key, $db->jdate($obj->$key), '');
			elseif ($key == 'lien') {
				if (preg_match('/^(https?:\/\/|ftp:\/\/)/i', (string) $obj->$key)) {
					print '<a href="'.dol_escape_htmltag($obj->$key, 1, 1).'" target="_blank" rel="noopener noreferrer">'.dol_escape_htmltag($obj->$key).'</a>';
				} else {
					print dol_escape_htmltag($obj->$key);
				}
			} elseif ($action =='showpassword' && $key == 'password' && function_exists('dolDecrypt') && !empty($obj->password)) {
				print $object->showOutputField($val, $key, dolDecrypt($obj->$key), '');
			} else print $object->showOutputField($val, $key, $obj->$key, '');
			if (!empty($val['copytoclipboard']) && !empty($obj->$key) && $val['copytoclipboard'] == 2) {
				print showValueWithClipboardCPButton(dol_escape_htmltag($obj->$key), 0, 'none');
			}
			print '</td>';
			if (! $i) $totalarray['nbfield']++;
			if (! empty($val['isameasure'])) {
				if (! $i) {
					$totalarray['pos'][$totalarray['nbfield']]='t.'.$key;
				}
				if (!isset($totalarray['type']['t.'.$key])) {
					$totalarray['type'][$totalarray['nbfield']] = $val['type'];
				}
				if (!isset($totalarray['val'])) {
					$totalarray['val'] = array();
				}
				if (!isset($totalarray['val']['t.'.$key])) {
					$totalarray['val']['t.'.$key] = 0;
				}
				$totalarray['val']['t.'.$key] += $obj->$key;
			}
		}
		//Extra fields
	}
	//Fields from hook
	include DOL_DOCUMENT_ROOT.'/core/tpl/extrafields_list_print_fields.tpl.php';
	$parameters=array('arrayfields'=>$arrayfields, 'obj'=>$obj);
	//Note that $action and $object may have been modified by hook
	$reshook=$hookmanager->executeHooks('printFieldListValue', $parameters, $object);
	//Action column (Show the massaction button only when this page is not opend from the Extended POS)
	print $hookmanager->resPrint;
	if (empty($conf->global->MAIN_CHECKBOX_LEFT_COLUMN)) {
		print '<td class="nowrap center">';
		//If we are in select mode (massactionbutton defined) or if we have already selected and sent an action ($massaction) defined
		if ($massactionbutton || $massaction) {
			print $object->constructConnectLink('small');
			$selected = 0;
			if (in_array($object->id, $arrayofselected)) {
				$selected = 1;
			}
			if ($permissiontoedit) {
				if (version_compare(DOL_VERSION, '22.0.0') >= 0 && 1==2) {
					$htmlname = 'identifiants'.$object->id;
					//Add html code to add the edit button and go back
					$urltoopen = '/custom/listes/identifiants_card.php?id='.$obj->rowid.'&action=edit';
					$jsonclose = 'location.reload();';
					print dolButtonToOpenUrlInDialogPopup($htmlname, $langs->transnoentitiesnoconv("Identifiant"), img_picto('', 'edit', 'class="pictofixedwidth"'), $urltoopen, '', '', '', $jsonclose);
				} else {
					$url = dol_buildpath('/listes/identifiants_card.php', 1).'?id='.$object->id.'&action=edit&backtopage='.urlencode($_SERVER['PHP_SELF'].'?'.$param);
					print '<a href="'.$url.'">'.img_picto('', 'edit', 'class="pictofixedwidth"').'</a>';
				}
			}
			print '<input id="cb'.$object->id.'" class="flat checkforselect" type="checkbox" name="toselect[]" value="'.$object->id.'"'.($selected ? ' checked="checked"' : '').'>';
		}
		print '</td>';
		if (!$i) $totalarray['nbfield']++;
	}

	print '</tr>';

	$i++;
	//Show total line
}
if (isset($totalarray['pos'])) {
	print '<tr class="liste_total">';
	$i=0;
	while ($i < $totalarray['nbfield']) {
		$i++;
		if (! empty($totalarray['pos'][$i]))  print '<td class="right">'.price($totalarray['val'][$totalarray['pos'][$i]]).'</td>';
		else {
			if ($i == 1) {
				if ($num < $limit) print '<td class="left">'.$langs->trans("Total").'</td>';
				else print '<td class="left">'.$langs->trans("Totalforthispage").'</td>';
			} else print '<td></td>';
		}
	}
	print '</tr>';
	//If no record found
}
if ($num == 0) {
	$colspan=1;
	foreach ($arrayfields as $key => $val) { if (! empty($val['checked'])) $colspan++; }
	print '<tr><td colspan="'.$colspan.'" class="opacitymedium">'.$langs->trans("NoRecordFound").'</td></tr>';
}


$db->free($resql);

$parameters=array('arrayfields'=>$arrayfields, 'sql'=>$sql);
//Note that $action and $object may have been modified by hook
$reshook=$hookmanager->executeHooks('printFieldListFooter', $parameters, $object);
print $hookmanager->resPrint;

print '</table>'."\n";
print '</div>'."\n";

print '</form>'."\n";

if (in_array('builddoc', $arrayofmassactions) && ($nbtotalofrecords === '' || $nbtotalofrecords)) {
	$hidegeneratedfilelistifempty=1;
	if ($massaction == 'builddoc' || $action == 'remove_file' || $show_files) $hidegeneratedfilelistifempty=0;

	require_once DOL_DOCUMENT_ROOT.'/core/class/html.formfile.class.php';
	//Show list of available documents
	$formfile = new FormFile($db);
	$urlsource=$_SERVER['PHP_SELF'].'?sortfield='.$sortfield.'&sortorder='.$sortorder;
	$urlsource.=str_replace('&amp;', '&', $param);

	$filedir=$diroutputmassaction;
	$genallowed=$user->rights->listes->read;
	$delallowed=$user->rights->listes->write;

	print $formfile->showdocuments('massfilesarea_listes', '', $filedir, $urlsource, 0, $delallowed, '', 1, 1, 0, 48, 1, $param, $title, '', '', '', null, $hidegeneratedfilelistifempty);
	//End of page
}
llxFooter();
$db->close();
