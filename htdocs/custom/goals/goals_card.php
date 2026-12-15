<?php
/* Copyright (C) 2017		Laurent Destailleur	<eldy@users.sourceforge.net>
 * Copyright (C) 2023-2025	Anthony BERTON 		<anthony.berton@bb2a.fr>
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
 *   	\file       goals_card.php
 *		\ingroup    goals
 *		\brief      Page to create/edit/view goals
 */

//if (! defined('NOREQUIREDB'))              define('NOREQUIREDB', '1');				// Do not create database handler $db
//if (! defined('NOREQUIREUSER'))            define('NOREQUIREUSER', '1');				// Do not load object $user
//if (! defined('NOREQUIRESOC'))             define('NOREQUIRESOC', '1');				// Do not load object $mysoc
//if (! defined('NOREQUIRETRAN'))            define('NOREQUIRETRAN', '1');				// Do not load object $langs
//if (! defined('NOSCANGETFORINJECTION'))    define('NOSCANGETFORINJECTION', '1');		// Do not check injection attack on GET parameters
//if (! defined('NOSCANPOSTFORINJECTION'))   define('NOSCANPOSTFORINJECTION', '1');		// Do not check injection attack on POST parameters
//if (! defined('NOTOKENRENEWAL'))           define('NOTOKENRENEWAL', '1');				// Do not roll the Anti CSRF token (used if MAIN_SECURITY_CSRF_WITH_TOKEN is on)
//if (! defined('NOSTYLECHECK'))             define('NOSTYLECHECK', '1');				// Do not check style html tag into posted data
//if (! defined('NOREQUIREMENU'))            define('NOREQUIREMENU', '1');				// If there is no need to load and show top and left menu
//if (! defined('NOREQUIREHTML'))            define('NOREQUIREHTML', '1');				// If we don't need to load the html.form.class.php
//if (! defined('NOREQUIREAJAX'))            define('NOREQUIREAJAX', '1');       	  	// Do not load ajax.lib.php library
//if (! defined("NOLOGIN"))                  define("NOLOGIN", '1');					// If this page is public (can be called outside logged session). This include the NOIPCHECK too.
//if (! defined('NOIPCHECK'))                define('NOIPCHECK', '1');					// Do not check IP defined into conf $dolibarr_main_restrict_ip
//if (! defined("MAIN_LANG_DEFAULT"))        define('MAIN_LANG_DEFAULT', 'auto');					// Force lang to a particular value
//if (! defined("MAIN_AUTHENTICATION_MODE")) define('MAIN_AUTHENTICATION_MODE', 'aloginmodule');	// Force authentication handler
//if (! defined("MAIN_SECURITY_FORCECSP"))   define('MAIN_SECURITY_FORCECSP', 'none');	// Disable all Content Security Policies
//if (! defined('CSRFCHECK_WITH_TOKEN'))     define('CSRFCHECK_WITH_TOKEN', '1');		// Force use of CSRF protection with tokens even for GET
//if (! defined('NOBROWSERNOTIF'))     		 define('NOBROWSERNOTIF', '1');				// Disable browser notification
//if (! defined('NOSESSION'))     		     define('NOSESSION', '1');				    // Disable session

// Load Dolibarr environment
$res = 0;
// Try main.inc.php into web root known defined into CONTEXT_DOCUMENT_ROOT (not always defined)
if (!$res && !empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) {
	$res = @include $_SERVER["CONTEXT_DOCUMENT_ROOT"]."/main.inc.php";
}
// Try main.inc.php into web root detected using web root calculated from SCRIPT_FILENAME
$tmp = empty($_SERVER['SCRIPT_FILENAME']) ? '' : $_SERVER['SCRIPT_FILENAME']; $tmp2 = realpath(__FILE__); $i = strlen($tmp) - 1; $j = strlen($tmp2) - 1;
while ($i > 0 && $j > 0 && isset($tmp[$i]) && isset($tmp2[$j]) && $tmp[$i] == $tmp2[$j]) {
	$i--; $j--;
}
if (!$res && $i > 0 && file_exists(substr($tmp, 0, ($i + 1))."/main.inc.php")) {
	$res = @include substr($tmp, 0, ($i + 1))."/main.inc.php";
}
if (!$res && $i > 0 && file_exists(dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php")) {
	$res = @include dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php";
}
// Try main.inc.php using relative path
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
require_once DOL_DOCUMENT_ROOT.'/core/lib/usergroups.lib.php';
dol_include_once('/goals/class/goals.class.php');
dol_include_once('/goals/lib/goals_goals.lib.php');

// Load translation files required by the page
$langs->loadLangs(array("goals@goals", "other"));

// Get parameters
$id = GETPOST('id', 'int');
$userid = GETPOST('userid', 'int');
$ref = GETPOST('ref', 'alpha');
$lineid   = GETPOST('lineid', 'int');

$action = GETPOST('action', 'aZ09');
$confirm = GETPOST('confirm', 'alpha');
$cancel = GETPOST('cancel', 'aZ09');
$contextpage = GETPOST('contextpage', 'aZ') ? GETPOST('contextpage', 'aZ') : str_replace('_', '', basename(dirname(__FILE__)).basename(__FILE__, '.php')); // To manage different context of search
$backtopage = GETPOST('backtopage', 'alpha');					// if not set, a default page will be used
$backtopageforcancel = GETPOST('backtopageforcancel', 'alpha');	// if not set, $backtopage will be used
$backtopagejsfields = GETPOST('backtopagejsfields', 'alpha');
$dol_openinpopup = GETPOST('dol_openinpopup', 'aZ09');

if (!empty($backtopagejsfields)) {
	$tmpbacktopagejsfields = explode(':', $backtopagejsfields);
	$dol_openinpopup = $tmpbacktopagejsfields[0];
}

// Initialize technical objects
$object = new Goals($db);
$extrafields = new ExtraFields($db);
$diroutputmassaction = $conf->goals->dir_output.'/temp/massgeneration/'.$user->id;
$hookmanager->initHooks(array('goalscard', 'globalcard')); // Note that conf->hooks_modules contains array

// Fetch optionals attributes and labels
$extrafields->fetch_name_optionals_label($object->table_element);

$search_array_options = $extrafields->getOptionalsFromPost($object->table_element, '', 'search_');

// Initialize array of search criterias
$search_all = GETPOST("search_all", 'alpha');
$search = array();
foreach ($object->fields as $key => $val) {
	if (GETPOST('search_'.$key, 'alpha')) {
		$search[$key] = GETPOST('search_'.$key, 'alpha');
	}
}

//BB2A Affichage de la fiche sur l'utilisateur
if (!empty($userid)) {
	$sql = 'SELECT *';
	$sql .= " FROM ".MAIN_DB_PREFIX.$object->table_element." as t";
	if ($object->ismultientitymanaged == 1) {
		$sql .= " WHERE t.entity IN (".getEntity($object->element).")";
		$sql.= " AND t.fk_user_comm = ".$userid;
	} else {
		$sql .= " WHERE t.fk_user_comm = ".$userid;
	}
	$sql.= " AND t.status = ".$object::STATUS_VALIDATED;
	$resql = $db->query($sql);
	if ($resql) {
		$num = $db->num_rows($resql);
		if ($num > 0) {
			$obj = $db->fetch_object($resql);
			$id = $obj->rowid;
		} else {
			$action = 'create';
		}
	} else {
		dol_print_error($db);
	}
}

if (empty($action) && empty($id) && empty($ref)) {
	$action = 'view';
}

// Load object
include DOL_DOCUMENT_ROOT.'/core/actions_fetchobject.inc.php'; // Must be include, not include_once.

// There is several ways to check permission.
// Set $enablepermissioncheck to 1 to enable a minimum low level of checks
$enablepermissioncheck = 1;
if ($enablepermissioncheck) {
	$permissiontoread = $user->hasRight('goals', 'read');
	$permissiontoadd = $user->hasRight('goals', 'write'); // Used by the include of actions_addupdatedelete.inc.php and actions_lineupdown.inc.php
	$permissiontodelete = $user->hasRight('goals', 'delete') || ($permissiontoadd && isset($object->status) && $object->status == $object::STATUS_DRAFT);
	$permissiontoclose = $user->hasRight('goals', 'close');
	$permissiontomanage = $user->hasRight('goals', 'manage');
	$permissionnote = $user->hasRight('goals', 'write'); // Used by the include of actions_setnotes.inc.php
	$permissiondellink = $user->hasRight('goals', 'write'); // Used by the include of actions_dellink.inc.php
} else {
	$permissiontoread = 1;
	$permissiontoadd = 1; // Used by the include of actions_addupdatedelete.inc.php and actions_lineupdown.inc.php
	$permissiontodelete = 1;
	$permissiontoclose = 1;
	$permissiontomanage = 1;
	$permissionnote = 1;
	$permissiondellink = 1;
}

$upload_dir = $conf->goals->multidir_output[isset($object->entity) ? $object->entity : 1].'/goals';

// Security check (enable the most restrictive one)
// Security check - Protection if external user
if ($user->socid > 0) accessforbidden();
if (!$permissiontoread) accessforbidden();

//if ($user->socid > 0) $socid = $user->socid;
//$isdraft = (isset($object->status) && ($object->status == $object::STATUS_DRAFT) ? 1 : 0);
//restrictedArea($user, $object->module, $object->id, $object->table_element, $object->element, 'fk_soc', 'rowid', $isdraft);
if (!isModEnabled("goals")) {
	accessforbidden();
}

// Calcule amount
if ($permissiontoread) {
	$sortfield = 'c.date_livraison';
	$sortorder = 'DESC';
	$date_start = isset($object->date_start)?$object->date_start:'';
	$date_end = isset($object->date_end)?$object->date_end:'';
	require_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';
	$objectroduct = new Product($db);
	// Fetch optionals attributes and labels
	$extrafields->fetch_name_optionals_label($objectroduct->table_element);

	//BB2A Select
	$sql2 = 'SELECT DISTINCT';

	$sql2 .= ' s.rowid as socid,';
	// Infos order
	$sql2 .= 'c.fk_soc, c.rowid as c_rowid, c.fk_user_author,';
	$sql2 .= ' c.date_commande, c.date_creation as date_creation, c.date_livraison as date_delivery, c.date_cloture as date_cloture,';
	$sql2 .= ' c.facture as billed, c.fk_statut,';
	// Détail order
	// $sql2 .= ', cdet.total_ht as cdet_total ';
	$sql2 .= ' cdet.rowid, cdet.fk_product, cdet.total_ht as cdet_total, ';
	// $sql2 .= ' pr.rowid as product_rowid';
	$sql2 .= ' pr.rowid as product_rowid,';
		// Infos User
	$sql2 .= ' u.rowid,';
	$sql2 .= ' sc.fk_soc, sc.fk_user';

	// Add fields from extrafields
	if (!empty($extrafields->attributes[$objectroduct->table_element]['label'])) {
		foreach ($extrafields->attributes[$objectroduct->table_element]['label'] as $key => $val) {
			$sql2 .= ($extrafields->attributes[$objectroduct->table_element]['type'][$key] != 'separate' ? ", ef.".$key." as options_".$key : '');
			$sql3 = ($extrafields->attributes[$objectroduct->table_element]['type'][$key] != 'separate' ? ", ef.".$key." as options_".$key : '');
		}
	}

	$sql2 .= ' FROM '.MAIN_DB_PREFIX.'societe as s';

	// Détail commande
	$sql2 .= ', '.MAIN_DB_PREFIX.'commandedet as cdet';
	$sql2 .= ' LEFT JOIN '.MAIN_DB_PREFIX.'commande as c ON cdet.fk_commande=c.rowid';
	$sql2 .= ' LEFT JOIN '.MAIN_DB_PREFIX.'product as pr ON pr.rowid=cdet.fk_product';

	$sql2 .= ' LEFT JOIN '.MAIN_DB_PREFIX.'user as u ON c.fk_user_author = u.rowid';
	if (!empty($extrafields->attributes[$objectroduct->table_element]['label']) && is_array($extrafields->attributes[$objectroduct->table_element]['label']) && count($extrafields->attributes[$objectroduct->table_element]['label'])) {
		$sql2 .= " LEFT JOIN ".MAIN_DB_PREFIX."product_extrafields as ef on (pr.rowid = ef.fk_object)";
	}
	// We'll need this table joined to the select in order to filter by sale
	$sql2 .= ", ".MAIN_DB_PREFIX."societe_commerciaux as sc";

	$sql2 .= ' WHERE c.fk_soc = s.rowid';
	$sql2 .= ' AND c.entity IN ('.getEntity('commande').')';
	// $sql2 .= ' AND cdet.product_type <> 9';
	$sql2 .= " AND s.rowid = sc.fk_soc AND sc.fk_user = ".((int) $object->fk_user_comm);
	$sql2 .= " AND (c.date_livraison >= '" . $db->idate($date_start) ."' AND c.date_livraison <= '" . $db->idate($date_end)."')";
	// Commandes livrées
	// $sql2 .= " AND c.fk_statut >= '" . Commande::STATUS_CLOSED;
	$sql2 .= $db->order($sortfield, $sortorder);

	$resql2 = $db->query($sql2);

	$nbtotalofrecords = $db->num_rows($resql2);

	if ($nbtotalofrecords > 0) {
		$i = 0;
		$j = 1;
		$total = 0;
		$total_period1 = 0; // Value for year
		$total_period2[1] = $total_period2[2] = 0; // Value for semestre
		$total_period3[1] = $total_period3[2] = $total_period3[3] = $total_period3[4] = 0; // Value for trimestre
		while ($j <= 12) {
			$total_period4[$j] = 0; // Value for month
			$j++;
		}
		while ($i < $nbtotalofrecords) {
			$objord = $db->fetch_object($resql2);
			$total_period1 += $objord->cdet_total;
			// $date = date_create($objord->date_delivery);
			// echo $date->format('m');
			$date = date_parse($objord->date_delivery);
			$day = $date['day'];
			$month = $date['month'];
			$year = $date['year'];
			$cdet_total = $objord->cdet_total;
			if ($objord->options_goals_product_exclude_goals == 1) {
				$cdet_total = 0;
			}
			if ($month >= 1 && $month <= 3) {
				$total_period2[1] += $cdet_total;
				$total_period3[1] += $cdet_total;
			}
			if ($month >= 4 && $month <= 6) {
				$total_period2[1] += $cdet_total;
				$total_period3[2] += $cdet_total;
			}
			if ($month >= 7 && $month <= 9) {
				$total_period2[2] += $cdet_total;
				$total_period3[3] += $cdet_total;
			}
			if ($month >= 7 && $month <= 9) {
				$total_period2[2] += $cdet_total;
				$total_period3[4] += $cdet_total;
			}

			$total_period4[$month] += $cdet_total;
			$i++;
		}
	}
	// $sql2 .= ' AND c.entity IN ('.getEntity('commande').')';
	/*if ($search_billed != '' && $search_billed >= 0) {
		$sql2 .= ' AND c.facture = '.((int) $search_billed);
	}
	if ($search_status <> '') {
		if ($search_status <= 3 && $search_status >= -1) {	// status from -1 to 3 are real status (other are virtual combination)
			if ($search_status == 1 && !isModEnabled('expedition')) {
				$sql2 .= ' AND c.fk_statut IN (1,2)'; // If module expedition disabled, we include order with status 'sending in process' into 'validated'
			} else {
				$sql2 .= ' AND c.fk_statut = '.((int) $search_status); // brouillon, validee, en cours, annulee
			}
		}
		if ($search_status == -2) {	// To process
			//$sql.= ' AND c.fk_statut IN (1,2,3) AND c.facture = 0';
			$sql2 .= " AND ((c.fk_statut IN (1,2)) OR (c.fk_statut = 3 AND c.facture = 0))"; // If status is 2 and facture=1, it must be selected
		}
		if ($search_status == -3) {	// To bill
			//$sql.= ' AND c.fk_statut in (1,2,3)';
			//$sql.= ' AND c.facture = 0'; // invoice not created
			$sql2 .= ' AND ((c.fk_statut IN (1,2)) OR (c.fk_statut = 3 AND c.facture = 0))'; // validated, in process or closed but not billed
		}
		if ($search_status == -4) {	//  "validate and in progress"
			$sql2 .= ' AND (c.fk_statut IN (1,2))'; // validated, in process
		}
	}
	if ($search_datecloture_start) {
		$sql2 .= " AND c.date_cloture >= '".$db->idate($search_datecloture_start)."'";
	}
	if ($search_datecloture_end) {
		$sql2 .= " AND c.date_cloture <= '".$db->idate($search_datecloture_end)."'";
	}
	if ($search_dateorder_start) {
		$sql2 .= " AND c.date_commande >= '".$db->idate($search_dateorder_start)."'";
	}
	if ($search_dateorder_end) {
		$sql2 .= " AND c.date_commande <= '".$db->idate($search_dateorder_end)."'";
	}
	if ($search_datedelivery_start) {
		$sql2 .= " AND c.date_livraison >= '".$db->idate($search_datedelivery_start)."'";
	}
	if ($search_datedelivery_end) {
		$sql2 .= " AND c.date_livraison <= '".$db->idate($search_datedelivery_end)."'";
	}
	if ($search_user > 0) {
		$sql2 .= " AND ec.fk_c_type_contact = tc.rowid AND tc.element='commande' AND tc.source='internal' AND ec.element_id = c.rowid AND ec.fk_socpeople = ".((int) $search_user);
	}
	if ($search_login) {
		$sql2 .= natural_search(array("u.login", "u.firstname", "u.lastname"), $search_login);
	}*/
}

/*
 * Actions
 */

$parameters = array();
$reshook = $hookmanager->executeHooks('doActions', $parameters, $object, $action); // Note that $action and $object may have been modified by some hooks
if ($reshook < 0) {
	setEventMessages($hookmanager->error, $hookmanager->errors, 'errors');
}

if (empty($reshook)) {
	$error = 0;

	$backurlforlist = dol_buildpath('/goals/goals_list.php?userid='.$userid, 1);

	if (empty($backtopage) || ($cancel && empty($id))) {
		if (empty($backtopage) || ($cancel && strpos($backtopage, '__ID__'))) {
			if (empty($id) && (($action != 'add' && $action != 'create') || $cancel)) {
				$backtopage = $backurlforlist;
			} else {
				$backtopage = dol_buildpath('/goals/goals_card.php', 1).'?id='.((!empty($id) && $id > 0) ? $id : '__ID__').'&userid='.$userid;
				$backtopageforcancel = $backurlforlist;
			}
		}
	}

	$triggermodname = 'GOALS_MODIFY'; // Name of trigger action code to execute when we modify record

	// Actions cancel, add, update, update_extras, confirm_validate, confirm_delete, confirm_deleteline, confirm_clone, confirm_close, confirm_setdraft, confirm_reopen
	include DOL_DOCUMENT_ROOT.'/core/actions_addupdatedelete.inc.php';

	// Actions when linking object each other
	include DOL_DOCUMENT_ROOT.'/core/actions_dellink.inc.php';

	// Actions when printing a doc from card
	include DOL_DOCUMENT_ROOT.'/core/actions_printing.inc.php';

	// Action to move up and down lines of object
	//include DOL_DOCUMENT_ROOT.'/core/actions_lineupdown.inc.php';

	// Action to build doc
	include DOL_DOCUMENT_ROOT.'/core/actions_builddoc.inc.php';

	if ($action == 'set_thirdparty' && $permissiontoadd) {
		$object->setValueFrom('fk_soc', GETPOST('fk_soc', 'int'), '', '', 'date', '', $user, $triggermodname);
	}
	if ($action == 'classin' && $permissiontoadd) {
		$object->setProject(GETPOST('projectid', 'int'));
	}

	// Close
	if ($action == 'close') {
		$result = ($object->cancel($user));
		if ($result > 0) {
			header("Location: ".$_SERVER["PHP_SELF"].'?userid='.$userid);
		}
	}

	// Actions to send emails
	$triggersendname = 'GOALS_SENTBYMAIL';
	$autocopy = 'MAIN_MAIL_AUTOCOPY_TO';
	$trackid = 'goals'.$object->id;
	include DOL_DOCUMENT_ROOT.'/core/actions_sendmails.inc.php';
}


/*
 * View
 */

$form = new Form($db);
$formfile = new FormFile($db);
$formproject = new FormProjets($db);

$title = $langs->trans("Goal");
$help_url = '';
llxHeader('', $title, $help_url);
if (empty($userid) && !empty($object->fk_user_comm)) {
	$userid = $object->fk_user_comm;
}
if (!empty($userid)) {
	$usercomm = new User($db);
	$usercomm->fetch($userid);
}

// Example : Adding jquery code
// print '<script type="text/javascript">
// jQuery(document).ready(function() {
// 	function init_myfunc()
// 	{
// 		jQuery("#myid").removeAttr(\'disabled\');
// 		jQuery("#myid").attr(\'disabled\',\'disabled\');
// 	}
// 	init_myfunc();
// 	jQuery("#mybutton").click(function() {
// 		init_myfunc();
// 	});
// });
// </script>';

// BB2A Vérification si on est dans une fiche utilisateur pour afficher entête
if (!empty($userid) && ($user->hasRight("user", "user", "read") || $user->admin)) {
	$linkback = '<a href="'.DOL_URL_ROOT.'/user/list.php?restore_lastsearch_values=1">'.$langs->trans("BackToList").'</a>';
	$head = user_prepare_head($usercomm);
	dol_fiche_head($head, 'goals', $title, -1, 'user');

	$morehtmlref = '<a href="'.DOL_URL_ROOT.'/user/vcard.php?id='.$object->id.'&output=file&file='.urlencode(dol_sanitizeFileName($usercomm->getFullName($langs).'.vcf')).'" class="refid" rel="noopener" rel="noopener">';
	$morehtmlref .= img_picto($langs->trans("Download").' '.$langs->trans("VCard").' ('.$langs->trans("AddToContacts").')', 'vcard.png', 'class="valignmiddle marginleftonly paddingrightonly"');
	$morehtmlref .= '</a>';

	$urltovirtualcard = '/user/virtualcard.php?id='.((int) $object->id);
	$morehtmlref .= dolButtonToOpenUrlInDialogPopup('publicvirtualcard', $langs->trans("PublicVirtualCardUrl").' - '.$usercomm->getFullName($langs), img_picto($langs->trans("PublicVirtualCardUrl"), 'card', 'class="valignmiddle marginleftonly paddingrightonly"'), $urltovirtualcard, '', 'nohover');

	print dol_banner_tab($usercomm, 'userid', $linkback, $user->hasRight("user", "user", "read") || $user->admin, 'rowid', 'ref', $morehtmlref);
	print dol_get_fiche_end();
}

// Part to create
if ($action == 'create') {
	if (empty($permissiontoadd) || ($userid != $user->id && !$permissiontomanage)) {
		accessforbidden('NotEnoughPermissions', 0, 1);
	}

	print load_fiche_titre($langs->trans("NewObject", $langs->transnoentitiesnoconv("Goal")), '', 'object_'.$object->picto);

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

	// Set some default values
	if (! GETPOSTISSET('amount')) $_POST['amount'] = '30000';
	if (! GETPOSTISSET('date_start')) $_POST['date_start'] = '01/01/2023';
	if (! GETPOSTISSET('date_end')) $_POST['date_end'] = dol_print_date(dol_now(), 'dayinputnoreduce');
	if (! GETPOSTISSET('fk_user_comm')) $_POST['fk_user_comm'] = $userid;
		// $datestart = date_parse(dol_print_date(dol_now(),'day'));
		// $dateend = date_parse(dol_print_date(dol_now(),'day'));
		// $datestart = dol_print_date(dol_now(),'day');
		// $dateend = dol_print_date(dol_now(),'day');
		// $this->fields['amount']['default'] = 30000;
		// $this->fields['date_end']['default'] = '20230101';

	print '<table class="border centpercent tableforfieldcreate">'."\n";

	// Common attributes
	include DOL_DOCUMENT_ROOT.'/core/tpl/commonfields_add.tpl.php';

	// Other attributes
	include DOL_DOCUMENT_ROOT.'/core/tpl/extrafields_add.tpl.php';

	print '</table>'."\n";

	print dol_get_fiche_end();

	print $form->buttonsSaveCancel("Create");

	print '</form>';

	//dol_set_focus('input[name="ref"]');
}

// Part to edit record
if (($id || $ref) && $action == 'edit') {
	if (empty($permissiontoadd) || ($userid != $user->id && !$permissiontomanage)) {
		accessforbidden('NotEnoughPermissions', 0, 1);
	}
	print load_fiche_titre($langs->trans("Goals"), '', 'object_'.$object->picto);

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

	print '<table class="border centpercent tableforfieldedit">'."\n";

	// Common attributes
	include DOL_DOCUMENT_ROOT.'/core/tpl/commonfields_edit.tpl.php';

	// Other attributes
	include DOL_DOCUMENT_ROOT.'/core/tpl/extrafields_edit.tpl.php';

	print '</table>';

	print dol_get_fiche_end();

	print $form->buttonsSaveCancel();

	print '</form>';
}

// Part to show record
if ($object->id > 0 && (empty($action) || ($action != 'edit' && $action != 'create'))) {
	if (empty($permissiontoadd) || ($userid != $user->id && !$permissiontomanage)) {
		accessforbidden('NotEnoughPermissions', 0, 1);
	}

	$head = goalsPrepareHead($object, $userid);

	print dol_get_fiche_head($head, 'card', $langs->trans("Goals"), -1, $object->picto, 0, '', '', 0, '', 1);

	$formconfirm = '';

	// Confirmation to delete
	if ($action == 'delete') {
		$formconfirm = $form->formconfirm($_SERVER["PHP_SELF"].'?id='.$object->id.'&userid='.$userid.'&backtopage='.$backtopage, $langs->trans('DeleteGoals'), $langs->trans('ConfirmDeleteObject'), 'confirm_delete', '', 0, 1);
	}
	// Confirmation to delete line
	if ($action == 'deleteline') {
		$formconfirm = $form->formconfirm($_SERVER["PHP_SELF"].'?id='.$object->id.'&userid='.$userid.'&lineid='.$lineid, $langs->trans('DeleteLine'), $langs->trans('ConfirmDeleteLine'), 'confirm_deleteline', '', 0, 1);
	}

	// Clone confirmation
	if ($action == 'clone') {
		// Create an array for form
		$formquestion = array();
		$formconfirm = $form->formconfirm($_SERVER["PHP_SELF"].'?id='.$object->id.'&userid='.$userid, $langs->trans('ToClone'), $langs->trans('ConfirmCloneAsk', $object->ref), 'confirm_clone', $formquestion, 'yes', 1);
	}


	// Confirmation of action xxxx (You can use it for xxx = 'close', xxx = 'reopen', ...)
	if ($action == 'xxx') {
		$text = $langs->trans('ConfirmActionGoals', $object->ref);
		/*if (isModEnabled('notification'))
		{
			require_once DOL_DOCUMENT_ROOT . '/core/class/notify.class.php';
			$notify = new Notify($db);
			$text .= '<br>';
			$text .= $notify->confirmMessage('GOALS_CLOSE', $object->socid, $object);
		}*/

		$formquestion = array();

		/*
		$forcecombo=0;
		if ($conf->browser->name == 'ie') $forcecombo = 1;	// There is a bug in IE10 that make combo inside popup crazy
		$formquestion = array(
			// 'text' => $langs->trans("ConfirmClone"),
			// array('type' => 'checkbox', 'name' => 'clone_content', 'label' => $langs->trans("CloneMainAttributes"), 'value' => 1),
			// array('type' => 'checkbox', 'name' => 'update_prices', 'label' => $langs->trans("PuttingPricesUpToDate"), 'value' => 1),
			// array('type' => 'other',    'name' => 'idwarehouse',   'label' => $langs->trans("SelectWarehouseForStockDecrease"), 'value' => $formproduct->selectWarehouses(GETPOST('idwarehouse')?GETPOST('idwarehouse'):'ifone', 'idwarehouse', '', 1, 0, 0, '', 0, $forcecombo))
		);
		*/
		$formconfirm = $form->formconfirm($_SERVER["PHP_SELF"].'?id='.$object->id, $langs->trans('XXX'), $text, 'confirm_xxx', $formquestion, 0, 1, 220);
	}

	// Call Hook formConfirm
	$parameters = array('formConfirm' => $formconfirm, 'lineid' => $lineid);
	$reshook = $hookmanager->executeHooks('formConfirm', $parameters, $object, $action); // Note that $action and $object may have been modified by hook
	if (empty($reshook)) {
		$formconfirm .= $hookmanager->resPrint;
	} elseif ($reshook > 0) {
		$formconfirm = $hookmanager->resPrint;
	}

	// Print form confirm
	print $formconfirm;


	// Object card
	// ------------------------------------------------------------
	$linkback = '<a href="'.dol_buildpath('/goals/goals_list.php', 1).'?restore_lastsearch_values=1'.(!empty($socid) ? '&socid='.$socid : '').'">'.$langs->trans("BackToList").'</a>';

	$morehtmlref = '<div class="refidno">';
	// Ref customer
	// $morehtmlref .= $form->editfieldkey("DateStart", 'date_start', $object->date_start, $object, 1, 'datetime', '', 0, 1);
	// $morehtmlref .= $form->editfieldval("DateStart", 'date_start', $object->date_start, $object, 1, 'datetime', '', null, null, '', 1);
	// $morehtmlref .= ' ';
	// $morehtmlref .= $form->editfieldkey("DateEnd", 'date_End', $object->date_end, $object, 1, 'datetime', '', 0, 1);
	// $morehtmlref .= $form->editfieldval("DateEnd", 'date_End', $object->date_end, $object, 1, 'datetime', '', null, null, '', 1);
	$morehtmlref .= img_picto($langs->trans("DateStart").'/'.$langs->trans("DateStart"), 'calendar', 'class="pictofixedwidth"');
	$morehtmlref .= ' '.$langs->trans("Of").' '.dol_print_date($object->date_start);
	$morehtmlref .= ' '.$langs->trans("to").' '.dol_print_date($object->date_end);

	$morehtmlref .= '<br/>';
	$morehtmlref .= img_picto($langs->trans("Amount"), 'bank', 'class="pictofixedwidth"') . ' <span class="amount">'.price($object->amount)."</span>";
	// Thirdparty
	/*$morehtmlref .= '<br>'.$object->thirdparty->getNomUrl(1, 'customer');
	if (empty($conf->global->MAIN_DISABLE_OTHER_LINK) && $object->thirdparty->id > 0) {
		$morehtmlref .= ' (<a href="'.DOL_URL_ROOT.'/commande/list.php?socid='.$object->thirdparty->id.'&search_societe='.urlencode($object->thirdparty->name).'">'.$langs->trans("OtherOrders").'</a>)';
	}*/
	// Project
	/*if (isModEnabled('project')) {
		$langs->load("projects");
		$morehtmlref .= '<br>';
		if ($permissiontoadd) {
			$morehtmlref .= img_picto($langs->trans("Project"), 'project', 'class="pictofixedwidth"');
			if ($action != 'classify') {
				$morehtmlref .= '<a class="editfielda" href="'.$_SERVER['PHP_SELF'].'?action=classify&token='.newToken().'&id='.$object->id.'">'.img_edit($langs->transnoentitiesnoconv('SetProject')).'</a> ';
			}
			$morehtmlref .= $form->form_project($_SERVER['PHP_SELF'].'?id='.$object->id, $object->socid, $object->fk_project, ($action == 'classify' ? 'projectid' : 'none'), 0, 0, 0, 1, '', 'maxwidth300');
		} else {
			if (!empty($object->fk_project)) {
				$proj = new Project($db);
				$proj->fetch($object->fk_project);
				$morehtmlref .= $proj->getNomUrl(1);
				if ($proj->title) {
					$morehtmlref .= '<span class="opacitymedium"> - '.dol_escape_htmltag($proj->title).'</span>';
				}
			}
		}
	}*/
	$morehtmlref .= '</div>';

	dol_banner_tab($object, 'ref', $linkback, 1, 'ref', 'ref', $morehtmlref);


	print '<div class="fichecenter">';
	// print '<div class="fichehalfleft">';
	// print '<div class="underbanner clearboth"></div>';
	// print '<table class="border centpercent tableforfield">'."\n";

	// // Common attributes
	// //$keyforbreak='fieldkeytoswitchonsecondcolumn';	// We change column just before this field
	// //unset($object->fields['fk_project']);				// Hide field already shown in banner
	// //unset($object->fields['fk_soc']);					// Hide field already shown in banner
	// include DOL_DOCUMENT_ROOT.'/core/tpl/commonfields_view.tpl.php';

	// // Other attributes. Fields from hook formObjectOptions and Extrafields.
	// include DOL_DOCUMENT_ROOT.'/core/tpl/extrafields_view.tpl.php';
	$amount_period1 = $object->amount;
	$amount_period2 = $object->amount/2;
	$amount_period3 = $object->amount/4;
	$amount_period4 = $object->amount/12;

	// print '</table>';
	print '<div class="div-table-responsive-no-min">';
	print '<table class="liste centpercent">';
	print '<tr class="liste_titre">';
	print '<td colspan="2" align="center">'.$langs->trans("period4").' ('.price($amount_period4).')</td>';
	print '<td colspan="2" align="center">'.$langs->trans("period3").' ('.price($amount_period3).')</td>';
	print '<td colspan="2" align="center">'.$langs->trans("period2").' ('.price($amount_period2).')</td>';
	print '<td colspan="2" align="center">'.$langs->trans("period1").' ('.price($amount_period1).')</td>';
	print '</tr>';
	$i=1;
	while ($i<=12) {
		$classmount = 'amount';
		print '<tr class="">';
		print '<td>'.$langs->trans(date("F", mktime(0, 0, 0, $i, 10))).'</td>';
		print '<td class="right nowrap"><span class="amount">'.price(isset($total_period4[$i])?$total_period4[$i]:0).'</span></td>';
		if ($i <= 4) {
			print '<td>'.$langs->trans("period3").' '.$i.'</td>';
			print '<td class="right nowrap"><span class="amount">'.price(isset($total_period3[$i])?$total_period3[$i]:0).'</span></td>';
		} else {
			print '<td></td><td></td>';
		}
		if ($i <= 2) {
			print '<td>'.$langs->trans("period2").' '.$i.'</td>';
			print '<td class="right nowrap"><span class="amount">'.price(isset($total_period2[$i])?$total_period2[$i]:0).'</span></td>';
		} else {
			print '<td></td><td></td>';
		}
		if ($i == 1) {
			print '<td>'.$langs->trans("period1").'</td>';
			print '<td class="right nowrap"><span class='.$classmount.'>'.price(isset($total_period1)?$total_period1:0).'</span></td>';
		} else {
			print '<td></td><td></td>';
		}
		print '</tr>';
		$i++;
	}
	print '</table>';

	// print '</div>';
	print '</div>';

	print '<div class="clearboth"></div>';

	print dol_get_fiche_end();


	/*
	 * Lines
	 */

	if (!empty($object->table_element_line)) {
		// Show object lines
		$result = $object->getLinesArray();

		print '	<form name="addproduct" id="addproduct" action="'.$_SERVER["PHP_SELF"].'?id='.$object->id.(($action != 'editline') ? '' : '#line_'.GETPOST('lineid', 'int')).'" method="POST">
		<input type="hidden" name="token" value="' . newToken().'">
		<input type="hidden" name="action" value="' . (($action != 'editline') ? 'addline' : 'updateline').'">
		<input type="hidden" name="mode" value="">
		<input type="hidden" name="page_y" value="">
		<input type="hidden" name="id" value="' . $object->id.'">
		';

		if (!empty($conf->use_javascript_ajax) && $object->status == 0) {
			include DOL_DOCUMENT_ROOT.'/core/tpl/ajaxrow.tpl.php';
		}

		print '<div class="div-table-responsive-no-min">';
		if (!empty($object->lines) || ($object->status == $object::STATUS_DRAFT && $permissiontoadd && $action != 'selectlines' && $action != 'editline')) {
			print '<table id="tablelines" class="noborder noshadow" width="100%">';
		}

		if (!empty($object->lines)) {
			$object->printObjectLines($action, $mysoc, null, GETPOST('lineid', 'int'), 1);
		}

		// Form to add new line
		if ($object->status == 0 && $permissiontoadd && $action != 'selectlines') {
			if ($action != 'editline') {
				// Add products/services form

				$parameters = array();
				$reshook = $hookmanager->executeHooks('formAddObjectLine', $parameters, $object, $action); // Note that $action and $object may have been modified by hook
				if ($reshook < 0) setEventMessages($hookmanager->error, $hookmanager->errors, 'errors');
				if (empty($reshook))
					$object->formAddObjectLine(1, $mysoc, $soc);
			}
		}

		if (!empty($object->lines) || ($object->status == $object::STATUS_DRAFT && $permissiontoadd && $action != 'selectlines' && $action != 'editline')) {
			print '</table>';
		}
		print '</div>';

		print "</form>\n";
	}


	// Buttons for actions

	if ($action != 'presend' && $action != 'editline') {
		print '<div class="tabsAction">'."\n";
		$parameters = array();
		$reshook = $hookmanager->executeHooks('addMoreActionsButtons', $parameters, $object, $action); // Note that $action and $object may have been modified by hook
		if ($reshook < 0) {
			setEventMessages($hookmanager->error, $hookmanager->errors, 'errors');
		}

		if (empty($reshook)) {
			// Send
			// if (empty($user->socid)) {
			// 	print dolGetButtonAction('', $langs->trans('SendMail'), 'default', $_SERVER["PHP_SELF"].'?id='.$object->id.'&userid'.$userid.'&action=presend&token='.newToken().'&mode=init#formmailbeforetitle');
			// }

			// Back to draft
			// if ($object->status == $object::STATUS_VALIDATED) {
			// 	print dolGetButtonAction('', $langs->trans('SetToDraft'), 'default', $_SERVER["PHP_SELF"].'?id='.$object->id.'&userid='.$userid.'&action=confirm_setdraft&confirm=yes&token='.newToken(), '', $permissiontoadd);
			// }

			print dolGetButtonAction('', $langs->trans('Modify'), 'default', $_SERVER["PHP_SELF"].'?id='.$object->id.'&userid='.$userid.'&action=edit&token='.newToken(), '', $permissiontoadd);

			// Validate
			// if ($object->status == $object::STATUS_DRAFT) {
			// 	if (empty($object->table_element_line) || (is_array($object->lines) && count($object->lines) > 0)) {
			// 		print dolGetButtonAction('', $langs->trans('Validate'), 'default', $_SERVER['PHP_SELF'].'?id='.$object->id.'&userid='.$userid.'&action=confirm_validate&confirm=yes&token='.newToken(), '', $permissiontoadd);
			// 	} else {
			// 		$langs->load("errors");
			// 		print dolGetButtonAction($langs->trans("ErrorAddAtLeastOneLineFirst"), $langs->trans("Validate"), 'default', '#', '', 0);
			// 	}
			// }

			// // Clone
			// if ($permissiontoadd) {
			// 	print dolGetButtonAction('', $langs->trans('ToClone'), 'default', $_SERVER['PHP_SELF'].'?id='.$object->id.(!empty($object->socid)?'&socid='.$object->socid:'').'&userid='.$userid.'&action=clone&token='.newToken(), '', $permissiontoadd);
			// }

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
			*/
			// Close
			$params = array();
			print dolGetButtonAction('', $langs->trans("Close"), 'close', $_SERVER["PHP_SELF"].'?id='.$object->id.'&userid='.$userid.'&action=close&token='.newToken(), 'close', $permissiontoclose, $params);

			// Delete
			$params = array();
			print dolGetButtonAction('', $langs->trans("Delete"), 'delete', $_SERVER["PHP_SELF"].'?id='.$object->id.'&userid='.$userid.'&action=delete&token='.newToken(), 'delete', $permissiontodelete, $params);
		}
		print '</div>'."\n";
	}


	// Select mail models is same action as presend
	if (GETPOST('modelselected')) {
		$action = 'presend';
	}

	if ($action != 'presend') {
		print '<div class="fichecenter"><div class="fichehalfleft">';
		print '<a name="builddoc"></a>'; // ancre

		$includedocgeneration = 1;

		// Documents
		if ($includedocgeneration) {
			$objref = dol_sanitizeFileName($object->ref);
			$relativepath = $objref.'/'.$objref.'.pdf';
			$filedir = $conf->goals->dir_output.'/'.$object->element.'/'.$objref;
			$urlsource = $_SERVER["PHP_SELF"]."?id=".$object->id;
			$genallowed = $permissiontoread; // If you can read, you can build the PDF to read content
			$delallowed = $permissiontoadd; // If you can create/edit, you can remove a file on card
			print $formfile->showdocuments('goals:Goals', $object->element.'/'.$objref, $filedir, $urlsource, $genallowed, $delallowed, $object->model_pdf, 1, 0, 0, 28, 0, '', '', '', $langs->defaultlang);
		}

		// Show links to link elements
		$linktoelem = $form->showLinkToObjectBlock($object, null, array('goals'));
		$somethingshown = $form->showLinkedObjectBlock($object, $linktoelem);


		print '</div><div class="fichehalfright">';

		$MAXEVENT = 10;

		$morehtmlcenter = dolGetButtonTitle($langs->trans('SeeAll'), '', 'fa fa-bars imgforviewmode', dol_buildpath('/goals/goals_agenda.php', 1).'?id='.$object->id);

		// List of actions on element
		include_once DOL_DOCUMENT_ROOT.'/core/class/html.formactions.class.php';
		$formactions = new FormActions($db);
		$somethingshown = $formactions->showactions($object, $object->element.'@'.$object->module, (is_object($object->thirdparty) ? $object->thirdparty->id : 0), 1, '', $MAXEVENT, '', $morehtmlcenter);

		print '</div></div>';
	}

	//Select mail models is same action as presend
	if (GETPOST('modelselected')) {
		$action = 'presend';
	}

	// Presend form
	$modelmail = 'goals';
	$defaulttopic = 'InformationMessage';
	$diroutput = $conf->goals->dir_output;
	$trackid = 'goals'.$object->id;

	include DOL_DOCUMENT_ROOT.'/core/tpl/card_presend.tpl.php';
}

// End of page
llxFooter();
$db->close();
