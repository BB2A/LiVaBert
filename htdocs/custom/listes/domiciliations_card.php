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
 *   	\file       domiciliations_card.php
 *		\ingroup    listes
 *		\brief      Page to create/edit/view domiciliations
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
//If there is no need to load and show top and left menu
//if (! defined('NOREQUIREMENU'))            define('NOREQUIREMENU','1');
//If we don't need to load the html.form.class.php
//if (! defined('NOREQUIREHTML'))            define('NOREQUIREHTML','1');
//Do not load ajax.lib.php library
//if (! defined('NOREQUIREAJAX'))            define('NOREQUIREAJAX','1');
//If this page is public (can be called outside logged session). This include the NOIPCHECK too.
//if (! defined("NOLOGIN"))                  define("NOLOGIN",'1');
//Do not check IP defined into conf $dolibarr_main_restrict_ip
//if (! defined('NOIPCHECK'))                define('NOIPCHECK','1');
//Force lang to a particular value
//if (! defined("MAIN_LANG_DEFAULT"))        define('MAIN_LANG_DEFAULT','auto');
//Force authentication handler
//if (! defined("MAIN_AUTHENTICATION_MODE")) define('MAIN_AUTHENTICATION_MODE','aloginmodule');
//The main.inc.php does not make a redirect if not logged, instead show simple error message
//if (! defined("NOREDIRECTBYMAINTOLOGIN"))  define('NOREDIRECTBYMAINTOLOGIN',1);
//Disable all Content Security Policies
//if (! defined("FORCECSP"))                 define('FORCECSP','none');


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
require_once DOL_DOCUMENT_ROOT.'/core/class/html.formfile.class.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/company.lib.php';
require_once DOL_DOCUMENT_ROOT.'/societe/class/societe.class.php';

dol_include_once('/listes/class/domiciliations.class.php');
//Load translation files required by the page
dol_include_once('/listes/lib/listes_domiciliations.lib.php');
//Get parameters
$langs->loadLangs(array("listes@listes","other"));
$id			= GETPOST('id', 'int');
$ref        = GETPOST('ref', 'alpha');
$action		= GETPOST('action', 'aZ09');
$confirm    = GETPOST('confirm', 'alpha');
$cancel     = GETPOST('cancel', 'aZ09');
//To manage different context of search
$contextpage= GETPOST('contextpage', 'aZ')?GETPOST('contextpage', 'aZ'):'domiciliationscard';
$backtopage = GETPOST('backtopage', 'alpha');
$socid      = GETPOST('socid', 'int');
//Initialize technical objects
$lineid   	= GETPOST('lineid', 'int');
$object=new Domiciliations($db);
$extrafields = new ExtraFields($db);
$diroutputmassaction=$conf->listes->dir_output . '/temp/massgeneration/'.$user->id;
//Note that conf->hooks_modules contains array
$hookmanager->initHooks(array('domiciliationscard','globalcard'));
// Fetch optionals attributes and labels
$extralabels = $extrafields->fetch_name_optionals_label($object->table_element);
//Initialize array of search criterias
$search_array_options=$extrafields->getOptionalsFromPost($object->table_element, '', 'search_');
$search_all=trim(GETPOST("search_all", 'alpha'));
$search=array();
foreach ($object->fields as $key => $val) {
	if (GETPOST('search_'.$key, 'alpha')) $search[$key]=GETPOST('search_'.$key, 'alpha');
}

//Load object
if (empty($action) && empty($id) && empty($ref)) $action='view';
//Must be include, not include_once.
include DOL_DOCUMENT_ROOT.'/core/actions_fetchobject.inc.php';

// Security check - Protection if external user
//if ($user->societe_id > 0) $socid = $user->societe_id;
if ($user->socid > 0) access_forbidden();
//$result = restrictedArea($user, 'listes', $object->id, '', '', 'fk_soc', 'rowid', $isdraft);
//$isdraft = (($object->statut == Domiciliations::STATUS_DRAFT) ? 1 : 0);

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
if (!$permissiontoread) accessforbidden();

/*
 * Actions
 *
 * Put here all code to do according to value of "action" parameter
 */

$parameters=array();
//Note that $action and $object may have been modified by some hooks
$reshook=$hookmanager->executeHooks('doActions', $parameters, $object, $action);
if ($reshook < 0) setEventMessages($hookmanager->error, $hookmanager->errors, 'errors');

if (empty($reshook)) {
	$error=0;

	$permissiontodelete = $user->rights->listes->delete || ($permissiontoadd && $object->status == 0);
	$backurlforlist = dol_buildpath('/listes/domiciliations_list.php', 1);
	if (empty($backtopage)) {
		if (empty($id)) $backtopage = $backurlforlist;
		else $backtopage = dol_buildpath('/listes/domiciliations_card.php', 1).'?id='.($id > 0 ? $id : '__ID__');
	}
	//Name of trigger action code to execute when we modify record
	$triggermodname = 'DOMICILIATIONS_MODIFY';

	// Actions cancel, add, update, delete or clone
	//Actions when linking object each other
	include DOL_DOCUMENT_ROOT.'/core/actions_addupdatedelete.inc.php';
	//Actions when printing a doc from card
	include DOL_DOCUMENT_ROOT.'/core/actions_dellink.inc.php';
	//Actions to send emails
	include DOL_DOCUMENT_ROOT.'/core/actions_printing.inc.php';
	$trigger_name='DOMICILIATIONS_SENTBYMAIL';
	$autocopy='MAIN_MAIL_AUTOCOPY_DOMICILIATIONS_TO';
	$trackid='domiciliations'.$object->id;
	include DOL_DOCUMENT_ROOT.'/core/actions_sendmails.inc.php';
}




/*
 * View
 *
 * Put here all code to build page
 */

$form=new Form($db);
$formfile=new FormFile($db);

$title = $langs->trans("Domiciliation");
if ($object->id > 0) {
	$title .= " ".$object->ref;
}
$help_url = 'EN:Module_Domiciliations_En|FR:Module_Domiciliations_Fr';
//BB2A: Create the tabs
llxHeader('', $title, $help_url, '', 0, 0, '', '', '', 'mod-listes page-card');

//BB2A: Retrieve the third-party table
if (!empty($socid)) {
	$soc = new Societe($db);
	if ($socid > 0 || ! empty($ref)) {
		$result = $soc->fetch($socid);
	}

	$head = societe_prepare_head($soc);
	//BB2A: Display the third-party banner
	dol_fiche_head($head, 'Domiciliations', $langs->trans("ThirdParty"), 0, 'company');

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
print '<script type="text/javascript" language="javascript">
jQuery(document).ready(function() {
	function init_myfunc()
	{
		jQuery("#myid").removeAttr(\'disabled\');
		jQuery("#myid").attr(\'disabled\',\'disabled\');
	}
	init_myfunc();
	jQuery("#mybutton").click(function() {
		init_myfunc();
	});
});
</script>';

if ($object->id > 0 && (empty($action) || ($action != 'create'))) {
	print load_fiche_titre($langs->trans("Domiciliation"), '', 'object_'.$object->picto);

	$head = domiciliationsPrepareHead($object);
	dol_fiche_head($head, 'card', $langs->trans("Domiciliations"), -1, $object->picto.' infobox-contrat valignmiddle widthpictotitle pictotitle');
	$linkback = '<a href="'.dol_buildpath('/listes/domiciliations_list.php', 1).'?restore_lastsearch_values=1&socid='.(!empty($socid)?$socid:$object->fk_soc).'">'. $langs->trans("BackToList").'</a>';

	$morehtmlref='<div class="refidno">';
	$morehtmlref .= '<br/>'.$langs->trans('ThirdParty') . ' : ' . (is_object($object->thirdparty) ? $object->thirdparty->getNomUrl(1) : '');
	$morehtmlref.='</div>';

	dol_banner_tab($object, 'ref', $linkback, 1, 'ref', 'ref', $morehtmlref);
	//Part to create
}
if ($action == 'create') {
	print load_fiche_titre($langs->trans("ListDomiciliationNew"), '', 'object_'.$object->picto.' infobox-contrat valignmiddle widthpictotitle pictotitle');

	print '<form method="POST" action="'.$_SERVER["PHP_SELF"].'">';
	print '<input type="hidden" name="token" value="'.$_SESSION['newtoken'].'">';
	print '<input type="hidden" name="action" value="add">';
	print '<input type="hidden" name="backtopage" value="'.$backtopage.'">';


	//Set some default values
	dol_fiche_head(array(), '');
	//Initialise le tier par celui ou nous etions sur la fiche
	if (! GETPOSTISSET('fk_type')) $_POST['fk_type'] = $conf->global->LISTS_DEFAULT_DOMICILIATIONS_TYPE;
	if (! GETPOSTISSET('fk_soc')) $_POST['fk_soc'] = GETPOST('socid', 'int');


	//Common attributes
	print '<table class="border centpercent">'."\n";
	//Other attributes
	include DOL_DOCUMENT_ROOT . '/core/tpl/commonfields_add.tpl.php';
	include DOL_DOCUMENT_ROOT . '/core/tpl/extrafields_add.tpl.php';

	print '</table>'."\n";

	dol_fiche_end();

	print '<div class="center">';
	print '<input type="submit" class="button" name="add" value="'.dol_escape_htmltag($langs->trans("Create")).'">';
	print '&nbsp; ';
	//Cancel for create does not post form if we don't know the backtopage
	print '<input type="'.($backtopage?"submit":"button").'" class="button" name="cancel" value="'.dol_escape_htmltag($langs->trans("Cancel")).'"'.($backtopage?'':' onclick="javascript:history.go(-1)"').'>';
	print '</div>';

	print '</form>';
	//Part to edit record
}
if (($id || $ref) && $action == 'edit') {
	print '<form method="POST" action="'.$_SERVER["PHP_SELF"].'">';
	print '<input type="hidden" name="token" value="'.$_SESSION['newtoken'].'">';
	print '<input type="hidden" name="action" value="update">';
	print '<input type="hidden" name="backtopage" value="'.$backtopage.'">';
	print '<input type="hidden" name="id" value="'.$object->id.'">';

	print dol_get_fiche_head();

	//Common attributes
	print '<table class="border centpercent tableforfield">'."\n";
	//Other attributes
	include DOL_DOCUMENT_ROOT . '/core/tpl/commonfields_edit.tpl.php';
	include DOL_DOCUMENT_ROOT . '/core/tpl/extrafields_edit.tpl.php';

	print '</table>';

	dol_fiche_end();

	print '<div class="center"><input type="submit" class="button" name="save" value="'.$langs->trans("Save").'">';
	print ' &nbsp; <input type="submit" class="button" name="cancel" value="'.$langs->trans("Cancel").'">';
	print '</div>';

	print '</form>';
	//Part to show record
}
if ($object->id > 0 && (empty($action) || ($action != 'edit' && $action != 'create'))) {
	$res = $object->fetch_optionals();
	//Confirmation to delete
	$formconfirm = '';
	if ($action == 'delete') {
		$formconfirm = $form->formconfirm($_SERVER["PHP_SELF"] . '?id=' . $object->id, $langs->trans('DeleteDomiciliations'), $langs->trans('ConfirmDeleteObject'), 'confirm_delete', '', 0, 1);
		//Confirmation to delete line
	}
	if ($action == 'deleteline') {
		$formconfirm = $form->formconfirm($_SERVER["PHP_SELF"].'?id='.$object->id.'&lineid='.$lineid, $langs->trans('DeleteLine'), $langs->trans('ConfirmDeleteLine'), 'confirm_deleteline', '', 0, 1);
		//Clone confirmation
	}
	//Create an array for form
	if ($action == 'clone') {
		$formquestion = array();
		$formconfirm = $form->formconfirm($_SERVER["PHP_SELF"] . '?id=' . $object->id, $langs->trans('ToClone'), $langs->trans('ConfirmCloneDomiciliations', $object->ref), 'confirm_clone', $formquestion, 'yes', 1);
		//Confirmation of action xxxx
	}
	if ($action == 'xxx') {
		$formquestion=array();
		/*
		$forcecombo=0;
		//There is a bug in IE10 that make combo inside popup crazy
		if ($conf->browser->name == 'ie') $forcecombo = 1;
		//'text' => $langs->trans("ConfirmClone"),
		$formquestion = array(
			//array('type' => 'checkbox', 'name' => 'update_prices', 'label' => $langs->trans("PuttingPricesUpToDate"), 'value' => 1),
			// array('type' => 'checkbox', 'name' => 'clone_content', 'label' => $langs->trans("CloneMainAttributes"), 'value' => 1),
			// array('type' => 'other',    'name' => 'idwarehouse',   'label' => $langs->trans("SelectWarehouseForStockDecrease"), 'value' => $formproduct->selectWarehouses(GETPOST('idwarehouse')?GETPOST('idwarehouse'):'ifone', 'idwarehouse', '', 1, 0, 0, '', 0, $forcecombo))
		);
		*/
		$formconfirm = $form->formconfirm($_SERVER["PHP_SELF"] . '?id=' . $object->id, $langs->trans('XXX'), $text, 'confirm_xxx', $formquestion, 0, 1, 220);
		//Call Hook formConfirm
	}
	$parameters = array('lineid' => $lineid);
	//Note that $action and $object may have been modified by hook
	$reshook = $hookmanager->executeHooks('formConfirm', $parameters, $object, $action);
	if (empty($reshook)) $formconfirm.=$hookmanager->resPrint;
	//Print form confirm
	elseif ($reshook > 0) $formconfirm=$hookmanager->resPrint;
	//Object card
	print $formconfirm;
	// ------------------------------------------------------------
	print '<div class="fichecenter">';
	print '<div class="fichehalfleft">';
	print '<div class="underbanner clearboth"></div>';
	//Common attributes
	print '<table class="border centpercent tableforfield">'."\n";
	//$keyforbreak='fieldkeytoswitchonsecondcolumn';
	//Other attributes
	include DOL_DOCUMENT_ROOT . '/core/tpl/commonfields_view.tpl.php';
	include DOL_DOCUMENT_ROOT . '/core/tpl/extrafields_view.tpl.php';

	print '</table>';
	print '</div>';
	print '</div>';

	print '<div class="clearboth"></div>';

	//Buttons for actions
	print dol_get_fiche_end();

	if ($action != 'presend' && $action != 'editline') {
		print '<div class="tabsAction">'."\n";
		$parameters=array();
		//Note that $action and $object may have been modified by hook
		$reshook=$hookmanager->executeHooks('addMoreActionsButtons', $parameters, $object, $action);
		if ($reshook < 0) setEventMessages($hookmanager->error, $hookmanager->errors, 'errors');

		//Send
		if (empty($reshook)) {
			//Modify
			//print '<a class="butAction" href="' . $_SERVER["PHP_SELF"] . '?id=' . $object->id . '&action=presend&mode=init#formmailbeforetitle">' . $langs->trans('SendMail') . '</a>'."\n";
			if (! empty($user->rights->listes->write)) {
				print '<a class="butAction" href="'.$_SERVER["PHP_SELF"].'?id='.$object->id.'&amp;action=edit&token='.newToken().'">'.$langs->trans("Modify").'</a>'."\n";
			} else {
				print '<a class="butActionRefused classfortooltip" href="#" title="'.dol_escape_htmltag($langs->trans("NotEnoughPermissions")).'">'.$langs->trans('Modify').'</a>'."\n";
				//Clone
			}
			if (! empty($user->rights->listes->write)) {
				print '<div class="inline-block divButAction"><a class="butAction" href="' . $_SERVER['PHP_SELF'] . '?id=' . $object->id . '&amp;socid=' . $object->fk_soc . '&amp;action=clone&token='.newToken().'&amp;object=order">' . $langs->trans("ToClone") . '</a></div>';
			}

			/*
			if ($user->rights->listes->write)
			{
				if ($object->status == 1)
				 {
					 print '<a class="butActionDelete" href="'.$_SERVER["PHP_SELF"].'?id='.$object->id.'&amp;action=disable">'.$langs->trans("Disable").'</a>'."\n";
				 }
				 else
				 {
					 print '<a class="butAction" href="'.$_SERVER["PHP_SELF"].'?id='.$object->id.'&amp;action=enable">'.$langs->trans("Enable").'</a>'."\n";
				 }
			}
			//Delete (need delete permission, or if draft, just need create/modify permission)
			*/
			if (! empty($user->rights->listes->delete) || (! empty($object->fields['status']) && $object->status == $object::STATUS_DRAFT && ! empty($user->rights->listes->write))) {
				print '<a class="butActionDelete" href="'.$_SERVER["PHP_SELF"].'?id='.$object->id.'&amp;action=delete&token='.newToken().'">'.$langs->trans('Delete').'</a>'."\n";
			} else {
				print '<a class="butActionRefused classfortooltip" href="#" title="'.dol_escape_htmltag($langs->trans("NotEnoughPermissions")).'">'.$langs->trans('Delete').'</a>'."\n";
			}
		}
		print '</div>'."\n";
		//Select mail models is same action as presend
	}
	if (GETPOST('modelselected')) {
		$action = 'presend';
	}

	if ($action != 'presend') {
		print '<div class="fichecenter"><div class="fichehalfleft">';
		//ancre
		print '<a name="builddoc"></a>';

		// Documents
		/*$objref = dol_sanitizeFileName($object->ref);
		$relativepath = $comref . '/' . $comref . '.pdf';
		$filedir = $conf->listes->dir_output . '/' . $objref;
		$urlsource = $_SERVER["PHP_SELF"] . "?id=" . $object->id;
		//If you can read, you can build the PDF to read content
		$genallowed = $user->rights->listes->read;
		//If you can create/edit, you can remove a file on card
		$delallowed = $user->rights->listes->create;
		print $formfile->showdocuments('listes', $objref, $filedir, $urlsource, $genallowed, $delallowed, $object->modelpdf, 1, 0, 0, 28, 0, '', '', '', $soc->default_lang);
		//Show links to link elements
		*/
		$linktoelem = $form->showLinkToObjectBlock($object, null, array('domiciliations'));
		$somethingshown = $form->showLinkedObjectBlock($object, $linktoelem);


		print '</div><div class="fichehalfright"><div class="ficheaddleft">';

		$MAXEVENT = 10;

		$morehtmlright = '<a href="'.dol_buildpath('/listes/domiciliations_agenda.php', 1).'?id='.$object->id.'">';
		$morehtmlright.= $langs->trans("SeeAll");
		//List of actions on element
		$morehtmlright.= '</a>';
		include_once DOL_DOCUMENT_ROOT . '/core/class/html.formactions.class.php';
		$formactions = new FormActions($db);
		$somethingshown = $formactions->showactions($object, $object->element.'@'.$object->module, (is_object($object->thirdparty) ? $object->thirdparty->id : 0), 1, '', $MAXEVENT, '', $morehtmlright);

		print '</div></div></div>';
		//Select mail models is same action as presend
	}
	/*
	 //Presend form
	 if (GETPOST('modelselected')) $action = 'presend';
	 $modelmail='inventory';
	 $defaulttopic='InformationMessage';
	 $diroutput = $conf->product->dir_output.'/inventory';
	 $trackid = 'stockinv'.$object->id;

	 include DOL_DOCUMENT_ROOT.'/core/tpl/card_presend.tpl.php';
	 */
	//End of page
}
llxFooter();
$db->close();
