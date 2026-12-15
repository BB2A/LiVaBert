<?php
/* Copyright (C) 2004-2017 Laurent Destailleur  <eldy@users.sourceforge.net>
 * Copyright (C) 2021 BERTON Anthony <a.berton@gest-mag.com>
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
 * \file    bb2a/admin/setup.php
 * \ingroup bb2a
 * \brief   BB2A setup page.
 */

// Load Dolibarr environment
$res = 0;
// Try main.inc.php into web root known defined into CONTEXT_DOCUMENT_ROOT (not always defined)
if (!$res && !empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) $res = @include $_SERVER["CONTEXT_DOCUMENT_ROOT"]."/main.inc.php";
// Try main.inc.php into web root detected using web root calculated from SCRIPT_FILENAME
$tmp = empty($_SERVER['SCRIPT_FILENAME']) ? '' : $_SERVER['SCRIPT_FILENAME']; $tmp2 = realpath(__FILE__); $i = strlen($tmp) - 1; $j = strlen($tmp2) - 1;
while ($i > 0 && $j > 0 && isset($tmp[$i]) && isset($tmp2[$j]) && $tmp[$i] == $tmp2[$j]) { $i--; $j--; }
if (!$res && $i > 0 && file_exists(substr($tmp, 0, ($i + 1))."/main.inc.php")) $res = @include substr($tmp, 0, ($i + 1))."/main.inc.php";
if (!$res && $i > 0 && file_exists(dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php")) $res = @include dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php";
// Try main.inc.php using relative path
if (!$res && file_exists("../../main.inc.php")) $res = @include "../../main.inc.php";
if (!$res && file_exists("../../../main.inc.php")) $res = @include "../../../main.inc.php";
if (!$res) die("Include of main fails");

global $langs, $user;

// Libraries
require_once DOL_DOCUMENT_ROOT."/core/lib/admin.lib.php";
require_once '../lib/bb2a.lib.php';
require_once DOL_DOCUMENT_ROOT."/categories/class/categorie.class.php";
require_once DOL_DOCUMENT_ROOT . '/core/class/html.formother.class.php';
//require_once "../class/myclass.class.php";

// Translations
$langs->loadLangs(array("admin", "bb2a@bb2a"));

// Access control
if (!$user->admin) accessforbidden();

// Parameters
$action = GETPOST('action', 'aZ09');
$backtopage = GETPOST('backtopage', 'alpha');

$value = GETPOST('value', 'alpha');
$label = GETPOST('label', 'alpha');
$scandir = GETPOST('scan_dir', 'alpha');
$type = 'myobject';

$arrayofparameters = array(
	'BB2A_PDF_PROPAL_DETAIL_PRICE'=>array('type'=>'', 'default'=>'', 'css'=>'minwidth200', 'enabled'=>1),
	'BB2A_RECEIPT_DEPOSIT'=>array('type'=>'', 'default'=>'', 'css'=>'minwidth500', 'enabled'=>1),
	'WORKFLOW_PROPAL_NEED_INVOICE_TO_BE_CLASSIFIED_BILLED'=>array('type'=>'', 'default'=>'', 'css'=>'minwidth500', 'enabled'=>1),
	'BB2A_PROPAL_ADD_ACTIONBTN_SENDPROPALREPAIR'=>array('type'=>'', 'default'=>'', 'css'=>'minwidth500', 'enabled'=>1),
	'BB2A_MAIL_TEMPLATE_PROPALREPAIR'=>array('type'=>'', 'default'=>'', 'css'=>'minwidth500', 'enabled'=>1),
	'BB2A_CATEGORY_PROPAL_REPAIR'=>array('type'=>'', 'default'=>'', 'css'=>'minwidth500', 'enabled'=>1),
	'PROPAL_SIGNATURE_ON_ALL_PAGES'=>array('type'=>'', 'default'=>'', 'css'=>'minwidth500', 'enabled'=>1),
	'PROPAL_SIGNATURE_ON_SPECIFIC_PAGE'=>array('type'=>'', 'default'=>'', 'css'=>'minwidth500', 'enabled'=>1),
	'PROPAL_SIGNATURE_XFORIMGSTART'=>array('type'=>'', 'default'=>'', 'css'=>'minwidth500', 'enabled'=>1),
	'PROPAL_SIGNATURE_YFORIMGSTART'=>array('type'=>'', 'default'=>'', 'css'=>'minwidth500', 'enabled'=>1),
	'PROPAL_SIGNATURE_WFORIMG'=>array('type'=>'', 'default'=>'', 'css'=>'minwidth500', 'enabled'=>1)

);

$error = 0;
$setupnotempty = 0;


/*
 * Actions
 */

if ((float) DOL_VERSION >= 6) {
	include DOL_DOCUMENT_ROOT.'/core/actions_setmoduleoptions.inc.php';
}



/*
 * View
 */

$form = new Form($db);
$formother = new FormOther($db);

$dirmodels = array_merge(array('/'), (array) $conf->modules_parts['models']);

$page_name = "BB2ASetupPropals";
llxHeader('', $langs->trans($page_name));

// Subheader
$linkback = '<a href="'.($backtopage ? $backtopage : DOL_URL_ROOT.'/admin/modules.php?restore_lastsearch_values=1').'">'.$langs->trans("BackToModuleList").'</a>';

print load_fiche_titre($langs->trans($page_name), $linkback, 'object_bb2a@bb2a');

// Configuration header
$head = bb2aAdminPrepareHead();
print dol_get_fiche_head($head, 'settingsPropals', '', -1, "bb2a@bb2a");

// Setup page goes here
echo '<span class="opacitymedium">'.$langs->trans("BB2ASetupPage").'</span><br><br>';


print '<form method="POST" action="'.$_SERVER["PHP_SELF"].'">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="action" value="update">';

print load_fiche_titre($langs->trans("PropalsOptions"), '', '');

print '<table class="noborder centpercent">';
print '<tr class="liste_titre"><td class="titlefield">'.$langs->trans("Parameter").'</td><td align="center" width="20">&nbsp</td><td align="center" width="100">'.$langs->trans("Value").'</td></tr>';

print '<tr class="oddeven"><td>'.$langs->trans("BB2A_PDF_PROPAL_DETAIL_PRICE").'</td><td align="center" width="20">&nbsp</td><td align="right" width="100">';
if ($conf->use_javascript_ajax) {
	print ajax_constantonoff('BB2A_PDF_PROPAL_DETAIL_PRICE');
} else {
	print $form->selectyesno('BB2A_PDF_PROPAL_DETAIL_PRICE', (!empty($conf->global->BB2A_PDF_PROPAL_DETAIL_PRICE)) ? $conf->global->BB2A_PDF_PROPAL_DETAIL_PRICE : 0, 1);
}
print '</td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans("BB2A_RECEIPT_DEPOSIT").'</td><td align="center" width="20">&nbsp</td><td align="right" width="100">';
if ($conf->use_javascript_ajax) {
	print ajax_constantonoff('BB2A_RECEIPT_DEPOSIT');
} else {
	print $form->selectyesno('BB2A_RECEIPT_DEPOSIT', (!empty($conf->global->BB2A_RECEIPT_DEPOSIT)) ? $conf->global->BB2A_RECEIPT_DEPOSIT : 0, 1);
}
print '<tr class="oddeven"><td>'.$langs->trans("WORKFLOW_PROPAL_NEED_INVOICE_TO_BE_CLASSIFIED_BILLED").'</td><td align="center" width="20">&nbsp</td><td align="right" width="100">';
if ($conf->use_javascript_ajax) {
	print ajax_constantonoff('WORKFLOW_PROPAL_NEED_INVOICE_TO_BE_CLASSIFIED_BILLED');
} else {
	print $form->selectyesno('WORKFLOW_PROPAL_NEED_INVOICE_TO_BE_CLASSIFIED_BILLED', (!empty($conf->global->WORKFLOW_PROPAL_NEED_INVOICE_TO_BE_CLASSIFIED_BILLED)) ? $conf->global->WORKFLOW_PROPAL_NEED_INVOICE_TO_BE_CLASSIFIED_BILLED : 0, 1);
}
print '</td></tr>';
if (version_compare(DOL_VERSION, '23.0', '>=') || !empty($conf->global->BB2A_PROPAL_ADD_ACTIONBTN_SENDPROPALREPAIR)) {
	print '<tr class="oddeven"><td>'.$langs->trans("BB2A_PROPAL_ADD_ACTIONBTN_SENDPROPALREPAIR").'</td><td align="center" width="20">&nbsp</td><td align="right" width="100">';
	if ($conf->use_javascript_ajax) {
		print ajax_constantonoff('BB2A_PROPAL_ADD_ACTIONBTN_SENDPROPALREPAIR');
	} else {
		print $form->selectyesno('BB2A_PROPAL_ADD_ACTIONBTN_SENDPROPALREPAIR', (!empty($conf->global->BB2A_PROPAL_ADD_ACTIONBTN_SENDPROPALREPAIR)) ? $conf->global->BB2A_PROPAL_ADD_ACTIONBTN_SENDPROPALREPAIR : 0, 1);
	}
	print '</td></tr>';
	print '<tr class="oddeven"><td>'.$langs->trans("BB2A_MAIL_TEMPLATE_PROPALREPAIR").'</td><td align="center" width="20">&nbsp</td>';
	print '<td align="right" width="100"><input name="BB2A_MAIL_TEMPLATE_PROPALREPAIR"  class="flat minwidth200"value="'.getDolGlobalInt('BB2A_MAIL_TEMPLATE_PROPALREPAIR').'"></td></tr>';
	print '</td></tr>';
	// print '<tr class="oddeven"><td>'.$langs->trans("BB2A_CATEGORY_PROPAL_REPAIR").'</td><td align="center" width="20">&nbsp</td>';
	// print '<td align="right" width="100"><input name="BB2A_CATEGORY_PROPAL_REPAIR"  class="flat minwidth200"value="'.getDolGlobalString('BB2A_CATEGORY_PROPAL_REPAIR').'"></td></tr>';
	print '<tr class="oddeven"><td>'.$langs->trans("BB2A_CATEGORY_PROPAL_REPAIR").'</td><td align="center" width="20">&nbsp</td><td align="right" width="100">';
	print $formother->select_categories('propal', (!empty($conf->global->BB2A_CATEGORY_PROPAL_REPAIR) ? $conf->global->BB2A_CATEGORY_PROPAL_REPAIR : ''), 'BB2A_CATEGORY_PROPAL_REPAIR', 1);
	print '</td></tr>';
	print '</td></tr>';
}
print '<tr class="oddeven"><td>'.$langs->trans("PROPAL_SIGNATURE_ON_ALL_PAGES").'</td><td align="center" width="20">&nbsp</td><td align="right" width="100">';
if ($conf->use_javascript_ajax) {
	print ajax_constantonoff('PROPAL_SIGNATURE_ON_ALL_PAGES');
} else {
	print $form->selectyesno('PROPAL_SIGNATURE_ON_ALL_PAGES', (!empty($conf->global->PROPAL_SIGNATURE_ON_ALL_PAGES)) ? $conf->global->PROPAL_SIGNATURE_ON_ALL_PAGES : 0, 1);
}
print '</td></tr>';
print '</td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans("PROPAL_SIGNATURE_ON_SPECIFIC_PAGE").'</td><td align="center" width="20">&nbsp</td>';
print '<td align="right" width="100"><input name="PROPAL_SIGNATURE_ON_SPECIFIC_PAGE"  class="flat minwidth200" value="'.((!empty($conf->global->PROPAL_SIGNATURE_ON_SPECIFIC_PAGE)) ? $conf->global->PROPAL_SIGNATURE_ON_SPECIFIC_PAGE : "").'"></td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans("PROPAL_SIGNATURE_XFORIMGSTART").'</td><td align="center" width="20">&nbsp</td>';
print '<td align="right" width="100"><input name="PROPAL_SIGNATURE_XFORIMGSTART"  class="flat minwidth200" value="'.((!empty($conf->global->PROPAL_SIGNATURE_XFORIMGSTART)) ? $conf->global->PROPAL_SIGNATURE_XFORIMGSTART : "").'"></td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans("PROPAL_SIGNATURE_YFORIMGSTART").'</td><td align="center" width="20">&nbsp</td>';
print '<td align="right" width="100"><input name="PROPAL_SIGNATURE_YFORIMGSTART"  class="flat minwidth200" value="'.((!empty($conf->global->PROPAL_SIGNATURE_YFORIMGSTART)) ? $conf->global->PROPAL_SIGNATURE_YFORIMGSTART : "").'"></td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans("PROPAL_SIGNATURE_WFORIMG").'</td><td align="center" width="20">&nbsp</td>';
print '<td align="right" width="100"><input name="PROPAL_SIGNATURE_WFORIMG"  class="flat minwidth200" value="'.((!empty($conf->global->PROPAL_SIGNATURE_WFORIMG)) ? $conf->global->PROPAL_SIGNATURE_WFORIMG : "").'"></td></tr>';
print '</table>';
print '<br><div class="center">';
print '<input class="button button-save" type="submit" value="'.$langs->trans("Save").'">';
print '</div>';

print '</form>';
print '<br>';

// Page end
print dol_get_fiche_end();

llxFooter();
$db->close();
