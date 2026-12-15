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
 *    \file       spareparts_card.php
 *    \ingroup    listes
 *    \brief      Page to create/edit/view spareparts
 //General defined Options
 */
//Force use of CSRF protection with tokens even for GET
//if (! defined('CSRFCHECK_WITH_TOKEN'))     define('CSRFCHECK_WITH_TOKEN', '1');
//Force authentication handler
//if (! defined('MAIN_AUTHENTICATION_MODE')) define('MAIN_AUTHENTICATION_MODE', 'aloginmodule');
//Force LANG (language) to a particular value
//if (! defined('MAIN_LANG_DEFAULT'))        define('MAIN_LANG_DEFAULT', 'auto');
//Disable all Content Security Policies
//if (! defined('MAIN_SECURITY_FORCECSP'))   define('MAIN_SECURITY_FORCECSP', 'none');
//Disable browser notification
//if (! defined('NOBROWSERNOTIF'))     		 define('NOBROWSERNOTIF', '1');
//Do not check IP defined into conf $dolibarr_main_restrict_ip
//if (! defined('NOIPCHECK'))                define('NOIPCHECK', '1');
//Do not use login - if this page is public (can be called outside logged session). This includes the NOIPCHECK too.
//if (! defined('NOLOGIN'))                  define('NOLOGIN', '1');
//Do not load ajax.lib.php library
//if (! defined('NOREQUIREAJAX'))            define('NOREQUIREAJAX', '1');
//Do not create database handler $db
//if (! defined('NOREQUIREDB'))              define('NOREQUIREDB', '1');
//Do not load html.form.class.php
//if (! defined('NOREQUIREHTML'))            define('NOREQUIREHTML', '1');
//Do not load and show top and left menu
//if (! defined('NOREQUIREMENU'))            define('NOREQUIREMENU', '1');
//Do not load object $mysoc
//if (! defined('NOREQUIRESOC'))             define('NOREQUIRESOC', '1');
//Do not load object $langs
//if (! defined('NOREQUIRETRAN'))            define('NOREQUIRETRAN', '1');
//Do not load object $user
//if (! defined('NOREQUIREUSER'))            define('NOREQUIREUSER', '1');
//Do not check injection attack on GET parameters
//if (! defined('NOSCANGETFORINJECTION'))    define('NOSCANGETFORINJECTION', '1');
//Do not check injection attack on POST parameters
//if (! defined('NOSCANPOSTFORINJECTION'))   define('NOSCANPOSTFORINJECTION', '1');
//On CLI mode, no need to use web sessions
//if (! defined('NOSESSION'))                define('NOSESSION', '1');
//Do not check style html tag into posted data
//if (! defined('NOSTYLECHECK'))             define('NOSTYLECHECK', '1');
//Do not roll the Anti CSRF token (used if MAIN_SECURITY_CSRF_WITH_TOKEN is on)
//if (! defined('NOTOKENRENEWAL'))           define('NOTOKENRENEWAL', '1');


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

require_once DOL_DOCUMENT_ROOT.'/core/class/html.formcompany.class.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/html.formfile.class.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/html.formprojet.class.php';
dol_include_once('/listes/class/spareparts.class.php');
//Load translation files required by the page
dol_include_once('/listes/lib/listes_spareparts.lib.php');
//Get parameters
$langs->loadLangs(array("listes@listes", "other"));
$id = GETPOSTINT('id');
$ref = GETPOST('ref', 'alpha');
$lineid   = GETPOSTINT('lineid');

$action = GETPOST('action', 'aZ09');
$confirm = GETPOST('confirm', 'alpha');
$cancel = GETPOST('cancel', 'aZ09');
//To manage different context of search
$contextpage = GETPOST('contextpage', 'aZ') ? GETPOST('contextpage', 'aZ') : str_replace('_', '', basename(dirname(__FILE__)).basename(__FILE__, '.php'));
//if not set, a default page will be used
$backtopage = GETPOST('backtopage', 'alpha');
//if not set, $backtopage will be used
$backtopageforcancel = GETPOST('backtopageforcancel', 'alpha');
$backtopagejsfields = GETPOST('backtopagejsfields', 'alpha');
//Option for the css output (always '' except when 'print')
$optioncss = GETPOST('optioncss', 'aZ');
$dol_openinpopup = GETPOST('dol_openinpopup', 'aZ09');

if (!empty($backtopagejsfields)) {
	$tmpbacktopagejsfields = explode(':', $backtopagejsfields);
	$dol_openinpopup = preg_replace('/[^a-z0-9_]/i', '', $tmpbacktopagejsfields[0]);
	//Initialize technical objects
}
$object = new Spareparts($db);
$extrafields = new ExtraFields($db);
$diroutputmassaction = $conf->listes->dir_output.'/temp/massgeneration/'.$user->id;
//Note that conf->hooks_modules contains array
$hookmanager->initHooks(array($object->element.'card', 'globalcard'));

// Fetch optionals attributes and labels
$extrafields->fetch_name_optionals_label($object->table_element);

//Initialize array of search criteria
$search_array_options = $extrafields->getOptionalsFromPost($object->table_element, '', 'search_');
$search_all = trim(GETPOST("search_all", 'alpha'));
$search = array();
foreach ($object->fields as $key => $val) {
	if (GETPOST('search_'.$key, 'alpha')) {
		$search[$key] = GETPOST('search_'.$key, 'alpha');
	}
}


if (empty($action) && empty($id) && empty($ref)) {
	$action = 'view';
	//Load object
}
//Must be include, not include_once.
include DOL_DOCUMENT_ROOT.'/core/actions_fetchobject.inc.php';

// There is several ways to check permission.
$permissiontoread = $user->hasRight('listes', 'spareparts', 'read');
$permissiontoreadall = $user->hasRight('listes', 'spareparts', 'readall');
$permissiontoreadclosed = $user->hasRight('listes', 'spareparts', 'readclosed');
//Used by the include of actions_addupdatedelete.inc.php and actions_lineupdown.inc.php
$permissiontoadd = $user->hasRight('listes', 'spareparts', 'write');
$permissiontodelete = $user->hasRight('listes', 'spareparts', 'delete') || ($permissiontoadd && isset($object->status) && $object->status == $object::STATUS_DRAFT);
//Used by the include of actions_setnotes.inc.php
$permissionnote = $user->hasRight('listes', 'spareparts', 'write');
//Used by the include of actions_dellink.inc.php
$permissiondellink = $user->hasRight('listes', 'spareparts', 'write');
//Used by the include of actions_sendmails.inc.php
$permissiontosend = $user->hasRight('listes', 'spareparts', 'send');

//$action = 'edit';
// if (empty($action) && !empty($permissiontoadd)) {
// }

//Security check (enable the most restrictive one)
$upload_dir = $conf->listes->multidir_output[isset($object->entity) ? $object->entity : 1].'/spareparts';
//if ($user->socid > 0) $socid = $user->socid;
if ($user->socid > 0) accessforbidden();
//restrictedArea($user, $object->module, $object, $object->table_element, $object->element, 'fk_soc', 'rowid', $isdraft);
//$isdraft = (isset($object->status) && ($object->status == $object::STATUS_DRAFT) ? 1 : 0);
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

$error = 0;


/*
 * Actions
 */

$parameters = array();
//Note that $action and $object may have been modified by some hooks
$reshook = $hookmanager->executeHooks('doActions', $parameters, $object, $action);
if ($reshook < 0) {
	setEventMessages($hookmanager->error, $hookmanager->errors, 'errors');
}

if (empty($reshook)) {
	$backurlforlist = dol_buildpath('/listes/spareparts_list.php', 1);

	if (empty($backtopage) || ($cancel && empty($id))) {
		if (empty($backtopage) || ($cancel && strpos($backtopage, '__ID__'))) {
			if (empty($id) && (($action != 'add' && $action != 'create') || $cancel)) {
				$backtopage = $backurlforlist;
			} else {
				$backtopage = dol_buildpath('/listes/spareparts_card.php', 1).'?id='.((!empty($id) && $id > 0) ? $id : '__ID__');
			}
		}
	}

	//Name of trigger action code to execute when we modify record
	$triggermodname = 'LISTS_SPARTPARTS_MODIFY';


	// Actions cancel, add, update, update_extras, confirm_validate, confirm_delete, confirm_deleteline, confirm_clone, confirm_close, confirm_setdraft, confirm_reopen
	//Actions when linking object each other
	include DOL_DOCUMENT_ROOT.'/core/actions_addupdatedelete.inc.php';
	//Actions when printing a doc from card
	include DOL_DOCUMENT_ROOT.'/core/actions_dellink.inc.php';
	//Action to move up and down lines of object
	include DOL_DOCUMENT_ROOT.'/core/actions_printing.inc.php';
	//Action to build doc
	//include DOL_DOCUMENT_ROOT.'/core/actions_lineupdown.inc.php';
	include DOL_DOCUMENT_ROOT.'/core/actions_builddoc.inc.php';

	if ($action == 'set_thirdparty' && $permissiontoadd) {
		$object->setValueFrom('fk_soc', GETPOST('fk_soc', 'int'), '', '', 'date', '', $user, $triggermodname);
	}
	if ($action == 'classin' && $permissiontoadd) {
		$object->setProject(GETPOST('projectid', 'int'));
		//Actions to send emails
	}
	$triggersendname = 'LISTS_SPARTPARTS_SENTBYMAIL';
	$autocopy = 'MAIN_MAIL_AUTOCOPY_SPARTPARTS_TO';
	$trackid = 'spareparts'.$object->id;
	include DOL_DOCUMENT_ROOT.'/core/actions_sendmails.inc.php';
}

/*
 * View
 */

$form = new Form($db);
$formfile = new FormFile($db);
$formproject = new FormProjets($db);

$title = $langs->trans("Sparepart");
if ($object->id > 0) {
	$title .= " ".$object->ref;
}
$help_url = 'EN:Module_Sparepart_En|FR:Module_Sparepart_Fr';
//Example : Adding jquery code
llxHeader('', $title, $help_url, '', 0, 0, '', '', '', 'mod-listes page-card');
//jQuery(document).ready(function() {
// print '<script type="text/javascript">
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

if ($object->id > 0 && (empty($action) || ($action != 'create'))) {
	print load_fiche_titre($langs->trans("Sparepart"), '', 'object_'.$object->picto);
	$head = sparepartsPrepareHead($object);
	print dol_get_fiche_head($head, 'card', $langs->trans("Sparepart"), -1, $object->picto  .' infobox-contrat valignmiddle widthpictotitle pictotitle', 0, '', '', 0, '', 1);

	$linkback = '<a href="'.dol_buildpath('/listes/spareparts_list.php', 1).'?restore_lastsearch_values=1'.(!empty($socid) ? '&socid='.$socid : '').'">'.$langs->trans("BackToList").'</a>';

	$morehtmlref = '<div class="refidno">';
	$morehtmlref .= '<br/>'.$langs->trans('ThirdParty') . ' : ' . (is_object($object->thirdparty) ? $object->thirdparty->getNomUrl(1) : '');
	$morehtmlref .= '</div>';
	dol_banner_tab($object, 'ref', $linkback, 1, 'ref', 'ref', $morehtmlref);
	//Part to create
}
if ($action == 'create') {
	if (empty($permissiontoadd)) {
		accessforbidden('NotEnoughPermissions', 0, 1);
		//Warehouse default if null
	}
	if (isModEnabled('stock') && empty($object->fk_warehouse)) {
		if (getDolGlobalString('MAIN_DEFAULT_WAREHOUSE')) {
			$_POST['fk_warehouse'] = $conf->global->MAIN_DEFAULT_WAREHOUSE;
		}
		if (getDolGlobalString('MAIN_DEFAULT_WAREHOUSE_USER')) {
			$_POST['fk_warehouse'] = $user->fk_warehouse;
		}
	}

	print load_fiche_titre($langs->trans("ListSparepartNew"), '', 'object_'.$object->picto.' infobox-contrat valignmiddle widthpictotitle pictotitle');

	print '<form method="POST" action="'.$_SERVER["PHP_SELF"].'">';
	print '<input type="hidden" name="token" value="'.newToken().'">';
	print '<input type="hidden" name="action" value="add">';
	if ($backtopage) {
		print '<input type="hidden" name="backtopage" value="'.$backtopage.'">';
	}
	if ($backtopageforcancel) {
		print '<input type="hidden" name="backtopageforcancel" value="'.$backtopageforcancel.'">';
	}
	if ($backtopagejsfields) {
		print '<input type="hidden" name="backtopagejsfields" value="'.$backtopagejsfields.'">';
	}
	if ($dol_openinpopup) {
		print '<input type="hidden" name="dol_openinpopup" value="'.$dol_openinpopup.'">';
	}

	print dol_get_fiche_head(array(), '');


	//Common attributes
	print '<table class="border centpercent tableforfieldcreate">'."\n";
	//Other attributes
	include DOL_DOCUMENT_ROOT.'/core/tpl/commonfields_add.tpl.php';
	include DOL_DOCUMENT_ROOT.'/core/tpl/extrafields_add.tpl.php';

	print '</table>'."\n";

	print dol_get_fiche_end();

	print $form->buttonsSaveCancel("Create");

	//dol_set_focus('input[name="ref"]');
	print '</form>';
	//Part to edit record
}
if (($id || $ref) && $action == 'edit') {
	print '<form method="POST" action="'.$_SERVER["PHP_SELF"].'">';
	print '<input type="hidden" name="token" value="'.newToken().'">';
	print '<input type="hidden" name="action" value="update">';
	print '<input type="hidden" name="id" value="'.$object->id.'">';
	if ($backtopage) {
		print '<input type="hidden" name="backtopage" value="'.$backtopage.'">';
	}
	if ($backtopageforcancel) {
		print '<input type="hidden" name="backtopageforcancel" value="'.$backtopageforcancel.'">';
	}

	print dol_get_fiche_head();

	//Common attributes
	print '<table class="border centpercent tableforfieldedit">'."\n";
	//Other attributes
	include DOL_DOCUMENT_ROOT.'/core/tpl/commonfields_edit.tpl.php';
	include DOL_DOCUMENT_ROOT.'/core/tpl/extrafields_edit.tpl.php';

	print '</table>';

	print dol_get_fiche_end();

	print $form->buttonsSaveCancel();

	print '</form>';
	//Part to show record
}
if ($object->id > 0 && (empty($action) || ($action != 'edit' && $action != 'create'))) {
	$res = $object->fetch_optionals();
	//Confirmation to delete (using preloaded confirm popup)
	$formconfirm = '';
	if ($action == 'delete' || ($conf->use_javascript_ajax && empty($conf->dol_use_jmobile))) {
		$formconfirm = $form->formconfirm($_SERVER["PHP_SELF"].'?id='.$object->id, $langs->trans('DeleteSpareparts'), $langs->trans('ConfirmDeleteObject'), 'confirm_delete', '', 0, 'action-delete');
		//Clone confirmation
	}
	//Create an array for form
	if ($action == 'clone') {
		$formquestion = array();
		$formconfirm = $form->formconfirm($_SERVER["PHP_SELF"].'?id='.$object->id, $langs->trans('ToClone'), $langs->trans('ConfirmCloneAsk', $object->ref), 'confirm_clone', $formquestion, 'yes', 1);
		//Call Hook formConfirm
	}
	$parameters = array('formConfirm' => $formconfirm, 'lineid' => $lineid);
	//Note that $action and $object may have been modified by hook
	$reshook = $hookmanager->executeHooks('formConfirm', $parameters, $object, $action);
	if (empty($reshook)) {
		$formconfirm .= $hookmanager->resPrint;
	} elseif ($reshook > 0) {
		$formconfirm = $hookmanager->resPrint;
		//Print form confirm
	}
	//Object card
	print $formconfirm;
	// ------------------------------------------------------------

	print '<div class="fichecenter">';
	print '<div class="fichehalfleft">';
	print '<div class="underbanner clearboth"></div>';
	//Common attributes
	print '<table class="border centpercent tableforfield">'."\n";
	//We change column just before this field
	//$keyforbreak='fieldkeytoswitchonsecondcolumn';
	//Hide field already shown in banner
	//unset($object->fields['fk_project']);
	//Hide field already shown in banner
	//unset($object->fields['fk_soc']);
	//Other attributes. Fields from hook formObjectOptions and Extrafields.
	include DOL_DOCUMENT_ROOT.'/core/tpl/commonfields_view.tpl.php';
	include DOL_DOCUMENT_ROOT.'/core/tpl/extrafields_view.tpl.php';

	print '</table>';
	print '</div>';
	print '</div>';

	print '<div class="clearboth"></div>';

	//Buttons for actions
	print dol_get_fiche_end();

	if ($object->id > 0 && $action != 'edit' && $action != 'presend' && $action != 'editline') {
		print '<div class="tabsAction">'."\n";
		$parameters = array();
		//Note that $action and $object may have been modified by hook
		$reshook = $hookmanager->executeHooks('addMoreActionsButtons', $parameters, $object, $action);
		if ($reshook < 0) {
			setEventMessages($hookmanager->error, $hookmanager->errors, 'errors');
		}

		//Send
		if (empty($reshook)) {
			if (empty($user->socid) && $permissiontosend) {
				print dolGetButtonAction('', $langs->trans('SendMail'), 'default', $_SERVER["PHP_SELF"].'?id='.$object->id.'&action=presend&token='.newToken().'&mode=init#formmailbeforetitle');
				//Back to draft
			}
			if ($object->status == $object::STATUS_VALIDATED && 1==2) {
				print dolGetButtonAction('', $langs->trans('SetToDraft'), 'default', $_SERVER["PHP_SELF"].'?id='.$object->id.'&action=confirm_setdraft&confirm=yes&token='.newToken(), '', $permissiontoadd);
				//Modify
			}
			//Validate
			print dolGetButtonAction('', $langs->trans('Modify'), 'default', $_SERVER["PHP_SELF"].'?id='.$object->id.'&action=edit&token='.newToken(), '', $permissiontoadd);
			if ($object->status == $object::STATUS_DRAFT) {
				if (empty($object->table_element_line) || (is_array($object->lines) && count($object->lines) > 0)) {
					print dolGetButtonAction('', $langs->trans('Validate'), 'default', $_SERVER['PHP_SELF'].'?id='.$object->id.'&action=confirm_validate&confirm=yes&token='.newToken(), '', $permissiontoadd);
				} else {
					$langs->load("errors");
					print dolGetButtonAction($langs->trans("ErrorAddAtLeastOneLineFirst"), $langs->trans("Validate"), 'default', '#', '', 0);
				}
				//Clone
			}
			if ($permissiontoadd) {
				print dolGetButtonAction('', $langs->trans('ToClone'), 'default', $_SERVER['PHP_SELF'].'?id='.$object->id.(!empty($object->socid) ? '&socid='.$object->socid : '').'&action=clone&token='.newToken(), '', $permissiontoadd);
			}

			//Disable / Enable
			/*
			if ($permissiontoadd) {
				if ($object->status == $object::STATUS_ENABLED) {
					print dolGetButtonAction('', $langs->trans('Disable'), 'default', $_SERVER['PHP_SELF'].'?id='.$object->id.'&action=disable&token='.newToken(), '', $permissiontoadd);
				} else {
					print dolGetButtonAction('', $langs->trans('Enable'), 'default', $_SERVER['PHP_SELF'].'?id='.$object->id.'&action=enable&token='.newToken(), '', $permissiontoadd);
				}
			}
			if ($permissiontoadd) {
				if ($object->status == $object::STATUS_VALIDATED) {
					print dolGetButtonAction('', $langs->trans('Cancel'), 'default', $_SERVER['PHP_SELF'].'?id='.$object->id.'&action=close&token='.newToken(), '', $permissiontoadd);
				} else {
					print dolGetButtonAction('', $langs->trans('Re-Open'), 'default', $_SERVER['PHP_SELF'].'?id='.$object->id.'&action=reopen&token='.newToken(), '', $permissiontoadd);
				}
			}
			//Delete (with preloaded confirm popup)
			*/
			$deleteUrl = $_SERVER["PHP_SELF"].'?id='.$object->id.'&action=delete&token='.newToken();
			$buttonId = 'action-delete-no-ajax';
			//We can use preloaded confirm if not jmobile
			if ($conf->use_javascript_ajax && empty($conf->dol_use_jmobile)) {
				$deleteUrl = '';
				$buttonId = 'action-delete';
			}
			$params = array();
			print dolGetButtonAction('', $langs->trans("Delete"), 'delete', $deleteUrl, $buttonId, $permissiontodelete, $params);
		}
		print '</div>'."\n";
	}

	if ($action != 'presend') {
		print '<div class="fichecenter"><div class="fichehalfleft">';
		//anchor
		print '<a name="builddoc"></a>';

		//Documents
		$includedocgeneration = 1;
		if ($includedocgeneration) {
			$objref = dol_sanitizeFileName($object->ref);
			$relativepath = $objref.'/'.$objref.'.pdf';
			$filedir = $conf->listes->dir_output.'/'.$object->element.'/'.$objref;
			$urlsource = $_SERVER["PHP_SELF"]."?id=".$object->id;
			//If you can read, you can build the PDF to read content
			$genallowed = $permissiontoread;
			//If you can create/edit, you can remove a file on card
			$delallowed = $permissiontoadd;
			// print $formfile->showdocuments('listes:Spareparts', $object->element.'/'.$objref, $filedir, $urlsource, $genallowed, $delallowed, $object->model_pdf, 1, 0, 0, 28, 0, '', '', '', $langs->defaultlang);
			print $formfile->showdocuments('listes:Spareparts', $object->element.'/'.$objref, $filedir, $urlsource, $genallowed, $delallowed, '', 1, 0, 0, 28, 0, '', '', '', $langs->defaultlang);
			//Show links to link elements
		}
		$linktoelem = $form->showLinkToObjectBlock($object, null, array('spareparts'));
		$somethingshown = $form->showLinkedObjectBlock($object, $linktoelem);


		print '</div><div class="fichehalfright">';

		$MAXEVENT = 10;

		//List of actions on element
		$morehtmlcenter = dolGetButtonTitle($langs->trans('SeeAll'), '', 'fa fa-bars imgforviewmode', dol_buildpath('/listes/spareparts_agenda.php', 1).'?id='.$object->id);
		include_once DOL_DOCUMENT_ROOT.'/core/class/html.formactions.class.php';
		$formactions = new FormActions($db);
		$somethingshown = $formactions->showactions($object, $object->element.'@'.$object->module, (is_object($object->thirdparty) ? $object->thirdparty->id : 0), 1, '', $MAXEVENT, '', $morehtmlcenter);

		print '</div></div>';
		//Select mail models is same action as presend
	}
	if (GETPOST('modelselected')) {
		$action = 'presend';
		//Select mail models is same action as presend
	}
	if (GETPOST('modelselected')) {
		$action = 'presend';
		//Presend form
	}
	$modelmail = 'spareparts';
	$defaulttopic = 'InformationMessage';
	$diroutput = $conf->listes->dir_output;
	$trackid = 'spareparts'.$object->id;

	include DOL_DOCUMENT_ROOT.'/core/tpl/card_presend.tpl.php';
	//End of page
}
llxFooter();
$db->close();
