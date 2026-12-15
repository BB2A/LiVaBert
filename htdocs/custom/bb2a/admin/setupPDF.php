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

isset($conf->global->MAIN_DOCUMENTS_WITH_PICTURE_WIDTH) ? $conf->global->MAIN_DOCUMENTS_WITH_PICTURE_WIDTH : $conf->global->MAIN_DOCUMENTS_WITH_PICTURE_WIDTH = '' ;
isset($conf->global->MAIN_ADD_PDF_BACKGROUND) ? $conf->global->MAIN_ADD_PDF_BACKGROUND : $conf->global->MAIN_ADD_PDF_BACKGROUND = '' ;
$arrayofparameters = array(
	'MAIN_DOCUMENTS_WITH_PICTURE_WIDTH'=>array('type'=>'', 'default'=>'', 'css'=>'minwidth200', 'enabled'=>1),
	'MAIN_ADD_PDF_BACKGROUND'=>array('type'=>'', 'default'=>'', 'css'=>'minwidth200', 'enabled'=>1),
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

$dirmodels = array_merge(array('/'), (array) $conf->modules_parts['models']);

$page_name = "BB2ASetupPDF";
llxHeader('', $langs->trans($page_name));

// Subheader
$linkback = '<a href="'.($backtopage ? $backtopage : DOL_URL_ROOT.'/admin/modules.php?restore_lastsearch_values=1').'">'.$langs->trans("BackToModuleList").'</a>';

print load_fiche_titre($langs->trans($page_name), $linkback, 'object_bb2a@bb2a');

// Configuration header
$head = bb2aAdminPrepareHead();
print dol_get_fiche_head($head, 'settingsPDF', '', -1, "bb2a@bb2a");

// Setup page goes here
echo '<span class="opacitymedium">'.$langs->trans("BB2ASetupPage").'</span><br><br>';


print '<form method="POST" action="'.$_SERVER["PHP_SELF"].'">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="action" value="update">';

print load_fiche_titre($langs->trans("PDFOptions"), '', '');

print '<table class="noborder centpercent">';
print '<tr class="liste_titre"><td class="titlefield">'.$langs->trans("Parameter").'</td><td align="center" width="20">&nbsp</td><td align="center" width="100">'.$langs->trans("Value").'</td></tr>';

print '<tr class="oddeven"><td>'.$langs->trans("MAIN_PDF_HIDE_SENDER_NAME").'</td><td align="center" width="20">&nbsp</td><td align="right" width="100">';
if ($conf->use_javascript_ajax) {
	print ajax_constantonoff('MAIN_PDF_HIDE_SENDER_NAME');
} else {
	print $form->selectyesno('MAIN_PDF_HIDE_SENDER_NAME', (!empty($conf->global->MAIN_PDF_HIDE_SENDER_NAME)) ? $conf->global->MAIN_PDF_HIDE_SENDER_NAME : 0, 1);
}
print '</td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans("BB2A_PDF_OPTION").'</td><td align="center" width="20">&nbsp</td><td align="right" width="100">';
if ($conf->use_javascript_ajax) {
	print ajax_constantonoff('BB2A_PDF_OPTION');
} else {
	print $form->selectyesno('BB2A_PDF_OPTION', (!empty($conf->global->BB2A_PDF_OPTION)) ? $conf->global->BB2A_PDF_OPTION : 0, 1);
}
print '</td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans("BB2A_PDF_PROPAL_NO_DETAIL_PRICE").'</td><td align="center" width="20">&nbsp</td><td align="right" width="100">';
if ($conf->use_javascript_ajax) {
	print ajax_constantonoff('BB2A_PDF_PROPAL_NO_DETAIL_PRICE');
} else {
	print $form->selectyesno('BB2A_PDF_PROPAL_NO_DETAIL_PRICE', (!empty($conf->global->BB2A_PDF_PROPAL_NO_DETAIL_PRICE)) ? $conf->global->BB2A_PDF_PROPAL_NO_DETAIL_PRICE : 0, 1);
}
print '</td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans("MAIN_PDF_DATE_TEXT").'</td><td align="center" width="20">&nbsp</td><td align="right" width="100">';
if ($conf->use_javascript_ajax) {
	print ajax_constantonoff('MAIN_PDF_DATE_TEXT');
} else {
	print $form->selectyesno('MAIN_PDF_DATE_TEXT', (!empty($conf->global->MAIN_PDF_DATE_TEXT)) ? $conf->global->MAIN_PDF_DATE_TEXT : 0, 1);
}
print '</td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans("DOC_SHOW_FIRST_SALES_REP").'</td><td align="center" width="20">&nbsp</td><td align="right" width="100">';
if ($conf->use_javascript_ajax) {
	print ajax_constantonoff('DOC_SHOW_FIRST_SALES_REP');
} else {
	print $form->selectyesno('DOC_SHOW_FIRST_SALES_REP', (!empty($conf->global->DOC_SHOW_FIRST_SALES_REP)) ? $conf->global->DOC_SHOW_FIRST_SALES_REP : 0, 1);
}
print '</td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans("DOC_SHOW_WAREHOUSE").'</td><td align="center" width="20">&nbsp</td><td align="right" width="100">';
if ($conf->use_javascript_ajax) {
	print ajax_constantonoff('DOC_SHOW_WAREHOUSE');
} else {
	print $form->selectyesno('DOC_SHOW_WAREHOUSE', (!empty($conf->global->DOC_SHOW_WAREHOUSE)) ? $conf->global->DOC_SHOW_WAREHOUSE : 0, 1);
}
print '</td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans("DOC_SHOW_DELIVRY_ADDRESS").'</td><td align="center" width="20">&nbsp</td><td align="right" width="100">';
if ($conf->use_javascript_ajax) {
	print ajax_constantonoff('DOC_SHOW_DELIVRY_ADDRESS');
} else {
	print $form->selectyesno('DOC_SHOW_DELIVRY_ADDRESS', (!empty($conf->global->DOC_SHOW_DELIVRY_ADDRESS)) ? $conf->global->DOC_SHOW_DELIVRY_ADDRESS : 0, 1);
}
print '</td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans("MAIN_PDF_DONOTREPEAT_HEAD").'</td><td align="center" width="20">&nbsp</td><td align="right" width="100">';
if ($conf->use_javascript_ajax) {
	print ajax_constantonoff('MAIN_PDF_DONOTREPEAT_HEAD');
} else {
	print $form->selectyesno('MAIN_PDF_DONOTREPEAT_HEAD', (!empty($conf->global->MAIN_PDF_DONOTREPEAT_HEAD)) ? $conf->global->MAIN_PDF_DONOTREPEAT_HEAD : 0, 1);
}
print '</td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans("MAIN_GENERATE_DOCUMENTS_WITHOUT_VAT_COLUMN").'</td><td align="center" width="20">&nbsp</td><td align="right" width="100">';
if ($conf->use_javascript_ajax) {
	print ajax_constantonoff('MAIN_GENERATE_DOCUMENTS_WITHOUT_VAT_COLUMN');
} else {
	print $form->selectyesno('MAIN_GENERATE_DOCUMENTS_WITHOUT_VAT_COLUMN', (!empty($conf->global->MAIN_GENERATE_DOCUMENTS_WITHOUT_VAT_COLUMN)) ? $conf->global->MAIN_GENERATE_DOCUMENTS_WITHOUT_VAT_COLUMN : 0, 1);
}
print '</td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans("MAIN_NO_CONCAT_DESCRIPTION").'</td><td align="center" width="20">&nbsp</td><td align="right" width="100">';
if ($conf->use_javascript_ajax) {
	print ajax_constantonoff('MAIN_NO_CONCAT_DESCRIPTION');
} else {
	print $form->selectyesno('MAIN_NO_CONCAT_DESCRIPTION', (!empty($conf->global->MAIN_NO_CONCAT_DESCRIPTION)) ? $conf->global->MAIN_NO_CONCAT_DESCRIPTION : 0, 1);
}
print '</td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans("MAIN_PDF_PROPAL_USE_ELECTRONIC_SIGNING").'</td><td align="center" width="20">&nbsp</td><td align="right" width="100">';
if ($conf->use_javascript_ajax) {
	print ajax_constantonoff('MAIN_PDF_PROPAL_USE_ELECTRONIC_SIGNING');
} else {
	print $form->selectyesno('MAIN_PDF_PROPAL_USE_ELECTRONIC_SIGNING', (!empty($conf->global->MAIN_PDF_PROPAL_USE_ELECTRONIC_SIGNING)) ? $conf->global->MAIN_PDF_PROPAL_USE_ELECTRONIC_SIGNING : 0, 1);
}
print '</td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans("PDF_INCLUDE_ALIAS_IN_THIRDPARTY_NAME").'</td><td align="center" width="20">&nbsp</td><td align="right" width="100">';
if ($conf->use_javascript_ajax) {
	print ajax_constantonoff('PDF_INCLUDE_ALIAS_IN_THIRDPARTY_NAME');
} else {
	print $form->selectyesno('PDF_INCLUDE_ALIAS_IN_THIRDPARTY_NAME', (!empty($conf->global->PDF_INCLUDE_ALIAS_IN_THIRDPARTY_NAME)) ? $conf->global->PDF_INCLUDE_ALIAS_IN_THIRDPARTY_NAME : 0, 1);
}
print '</td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans("PRODUIT_PDF_MERGE_PROPAL").'</td><td align="center" width="20">&nbsp</td><td align="right" width="100">';
if ($conf->use_javascript_ajax) {
	print ajax_constantonoff('PRODUIT_PDF_MERGE_PROPAL');
} else {
	print $form->selectyesno('PRODUIT_PDF_MERGE_PROPAL', (!empty($conf->global->PRODUIT_PDF_MERGE_PROPAL)) ? $conf->global->PRODUIT_PDF_MERGE_PROPAL : 0, 1);
}
print '</td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans("MAIN_PDF_HIDE_CGV").'</td><td align="center" width="20">&nbsp</td><td align="right" width="100">';
if ($conf->use_javascript_ajax) {
	print ajax_constantonoff('MAIN_PDF_HIDE_CGV');
} else {
	print $form->selectyesno('MAIN_PDF_HIDE_CGV', (!empty($conf->global->MAIN_PDF_HIDE_CGV)) ? $conf->global->MAIN_PDF_HIDE_CGV : 0, 1);
}
print '</td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans("MAIN_DOCUMENTS_WITH_PICTURE_WIDTH").'</td><td align="center" width="20">&nbsp</td>';
print '<td align="right" width="100"><input name="MAIN_DOCUMENTS_WITH_PICTURE_WIDTH"  class="flat minwidth200"value="'.$conf->global->MAIN_DOCUMENTS_WITH_PICTURE_WIDTH.'"></td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans("MAIN_ADD_PDF_BACKGROUND").'</td><td align="center" width="20">&nbsp</td>';
print '<td align="right" width="100"><input name="MAIN_ADD_PDF_BACKGROUND"  class="flat minwidth200"value="'.$conf->global->MAIN_ADD_PDF_BACKGROUND.'"></td></tr>';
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
