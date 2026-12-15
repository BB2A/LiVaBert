<?php
/* Copyright (C) 2004-2017 Laurent Destailleur  <eldy@users.sourceforge.net>
 * Copyright (C) 2021-2026 Anthony Berton <anthony.berton@bb2a.fr>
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

isset($conf->global->BB2A_USER_SEND_ORDER) ? $conf->global->BB2A_USER_SEND_ORDER : $conf->global->BB2A_USER_SEND_ORDER = '' ;
isset($conf->global->BB2A_USER_SEND_INVOICE) ? $conf->global->BB2A_USER_SEND_INVOICE : $conf->global->BB2A_USER_SEND_INVOICE = '' ;
isset($conf->global->BB2A_MAIL_TEMPLATE_ORDER) ? $conf->global->BB2A_MAIL_TEMPLATE_ORDER : $conf->global->BB2A_MAIL_TEMPLATE_ORDER = '' ;
isset($conf->global->BB2A_MAIL_TEMPLATE_INVOICE) ? $conf->global->BB2A_MAIL_TEMPLATE_INVOICE : $conf->global->BB2A_MAIL_TEMPLATE_INVOICE = '' ;

$arrayofparameters = array(
	'BB2A_ADD_ACTIONBTN_DATEDELIVERY'=>array('css'=>'minwidth200', 'enabled'=>1, 'default'=>'', 'type'=>''),
	'WORKFLOW_DISABLE_CLASSIFY_BILLED_FROM_ORDER'=>array('css'=>'minwidth500', 'enabled'=>1, 'default'=>'', 'type'=>''),
	'BB2A_RECEIPT_DEPOSIT'=>array('css'=>'minwidth500', 'enabled'=>1, 'default'=>'', 'type'=>''),
	'BB2A_USER_SEND_ORDER'=>array('css'=>'minwidth200', 'enabled'=>1, 'default'=>'', 'type'=>''),
	'BB2A_USER_SEND_INVOICE'=>array('css'=>'minwidth200', 'enabled'=>1, 'default'=>'', 'type'=>''),
	'BB2A_MAIL_TEMPLATE_ORDER'=>array('css'=>'minwidth200', 'enabled'=>1, 'default'=>'', 'type'=>''),
	'BB2A_MAIL_TEMPLATE_INVOICE'=>array('css'=>'minwidth200', 'enabled'=>1, 'default'=>'', 'type'=>'')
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

$page_name = "BB2ASetupOrders";
llxHeader('', $langs->trans($page_name));

// Subheader
$linkback = '<a href="'.($backtopage ? $backtopage : DOL_URL_ROOT.'/admin/modules.php?restore_lastsearch_values=1').'">'.$langs->trans("BackToModuleList").'</a>';

print load_fiche_titre($langs->trans($page_name), $linkback, 'object_bb2a@bb2a');

// Configuration header
$head = bb2aAdminPrepareHead();
print dol_get_fiche_head($head, 'settingsOrders', '', -1, "bb2a@bb2a");

// Setup page goes here
echo '<span class="opacitymedium">'.$langs->trans("BB2ASetupPage").'</span><br><br>';


print '<form method="POST" action="'.$_SERVER["PHP_SELF"].'">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="action" value="update">';

print load_fiche_titre($langs->trans("OrdersOptions"), '', '');

print '<table class="noborder centpercent">';
print '<tr class="liste_titre"><td class="titlefield">'.$langs->trans("Parameter").'</td><td align="center" width="20">&nbsp</td><td align="center" width="100">'.$langs->trans("Value").'</td></tr>';

print '<tr class="oddeven"><td>'.$langs->trans("BB2A_ORDER_ADD_ACTIONBTN_DATEDELIVERY").'</td><td align="center" width="20">&nbsp</td><td align="right" width="100">';
if ($conf->use_javascript_ajax) {
	print ajax_constantonoff('BB2A_ORDER_ADD_ACTIONBTN_DATEDELIVERY');
} else {
	print $form->selectyesno('BB2A_ORDER_ADD_ACTIONBTN_DATEDELIVERY', (!empty($conf->global->BB2A_ORDER_ADD_ACTIONBTN_DATEDELIVERY)) ? $conf->global->BB2A_ORDER_ADD_ACTIONBTN_DATEDELIVERY : 0, 1);
}
print '</td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans("BB2A_ORDER_DATE_PREPA_DELIVRY").'</td><td align="center" width="20">&nbsp</td><td align="right" width="100">';
if ($conf->use_javascript_ajax) {
	print ajax_constantonoff('BB2A_ORDER_DATE_PREPA_DELIVRY');
} else {
	print $form->selectyesno('BB2A_ORDER_DATE_PREPA_DELIVRY', (!empty($conf->global->BB2A_ORDER_DATE_PREPA_DELIVRY)) ? $conf->global->BB2A_ORDER_DATE_PREPA_DELIVRY : 0, 1);
}
print '</td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans("BB2A_ORDER_ADD_ACTION_DELIVERYCONFIRMED").'</td><td align="center" width="20">&nbsp</td><td align="right" width="100">';
if ($conf->use_javascript_ajax) {
	print ajax_constantonoff('BB2A_ORDER_ADD_ACTION_DELIVERYCONFIRMED');
} else {
	print $form->selectyesno('BB2A_ORDER_ADD_ACTION_DELIVERYCONFIRMED', (!empty($conf->global->BB2A_ORDER_ADD_ACTION_DELIVERYCONFIRMED)) ? $conf->global->BB2A_ORDER_ADD_ACTION_DELIVERYCONFIRMED : 0, 1);
}
print '</td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans("BB2A_ORDER_ADD_ACTIONBTN_PROGRESS").'</td><td align="center" width="20">&nbsp</td><td align="right" width="100">';
if ($conf->use_javascript_ajax) {
	print ajax_constantonoff('BB2A_ORDER_ADD_ACTIONBTN_PROGRESS');
} else {
	print $form->selectyesno('BB2A_ORDER_ADD_ACTIONBTN_PROGRESS', (!empty($conf->global->BB2A_ORDER_ADD_ACTIONBTN_PROGRESS)) ? $conf->global->BB2A_ORDER_ADD_ACTIONBTN_PROGRESS : 0, 1);
}
print '</td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans("BB2A_ORDER_STATUS_PROGRESS").'</td><td align="center" width="20">&nbsp</td><td align="right" width="100">';
if ($conf->use_javascript_ajax) {
	print ajax_constantonoff('BB2A_ORDER_STATUS_PROGRESS');
} else {
	print $form->selectyesno('BB2A_ORDER_STATUS_PROGRESS', (!empty($conf->global->BB2A_ORDER_STATUS_PROGRESS)) ? $conf->global->BB2A_ORDER_STATUS_PROGRESS : 0, 1);
}
print '</td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans("WORKFLOW_DISABLE_CLASSIFY_BILLED_FROM_ORDER").'</td><td align="center" width="20">&nbsp</td><td align="right" width="100">';
if ($conf->use_javascript_ajax) {
	print ajax_constantonoff('WORKFLOW_DISABLE_CLASSIFY_BILLED_FROM_ORDER');
} else {
	print $form->selectyesno('WORKFLOW_DISABLE_CLASSIFY_BILLED_FROM_ORDER', (!empty($conf->global->WORKFLOW_DISABLE_CLASSIFY_BILLED_FROM_ORDER)) ? $conf->global->WORKFLOW_DISABLE_CLASSIFY_BILLED_FROM_ORDER : 0, 1);
}
print '</td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans("BB2A_RECEIPT_DEPOSIT").'</td><td align="center" width="20">&nbsp</td><td align="right" width="100">';
if ($conf->use_javascript_ajax) {
	print ajax_constantonoff('BB2A_RECEIPT_DEPOSIT');
} else {
	print $form->selectyesno('BB2A_RECEIPT_DEPOSIT', (!empty($conf->global->BB2A_RECEIPT_DEPOSIT)) ? $conf->global->BB2A_RECEIPT_DEPOSIT : 0, 1);
}
print '</td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans("BB2A_ORDER_SENTINVOICEDATE").'</td><td align="center" width="20">&nbsp</td><td align="right" width="100">';
if ($conf->use_javascript_ajax) {
	print ajax_constantonoff('BB2A_ORDER_SENTINVOICEDATE');
} else {
	print $form->selectyesno('BB2A_ORDER_SENTINVOICEDATE', (!empty($conf->global->BB2A_ORDER_SENTINVOICEDATE)) ? $conf->global->BB2A_ORDER_SENTINVOICEDATE : 0, 1);
}
print '</td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans("BB2A_ORDER_ADD_ACTIONBTN_SENDORDER").'</td><td align="center" width="20">&nbsp</td><td align="right" width="100">';
if ($conf->use_javascript_ajax) {
	print ajax_constantonoff('BB2A_ORDER_ADD_ACTIONBTN_SENDORDER');
} else {
	print $form->selectyesno('BB2A_ORDER_ADD_ACTIONBTN_SENDORDER', (!empty($conf->global->BB2A_ORDER_ADD_ACTIONBTN_SENDORDER)) ? $conf->global->BB2A_ORDER_ADD_ACTIONBTN_SENDORDER : 0, 1);
}
print '</td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans("BB2A_USER_SEND_ORDER").'</td><td align="center" width="20">&nbsp</td>';
print '<td align="right" width="100"><input name="BB2A_USER_SEND_ORDER"  class="flat minwidth200"value="'.$conf->global->BB2A_USER_SEND_ORDER.'"></td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans("BB2A_MAIL_TEMPLATE_ORDER").'</td><td align="center" width="20">&nbsp</td>';
print '<td align="right" width="100"><input name="BB2A_MAIL_TEMPLATE_ORDER"  class="flat minwidth200"value="'.$conf->global->BB2A_MAIL_TEMPLATE_ORDER.'"></td></tr>';

print '<tr class="oddeven"><td>'.$langs->trans("BB2A_ORDER_ADD_ACTIONBTN_SENDINVOICE").'</td><td align="center" width="20">&nbsp</td><td align="right" width="100">';
if ($conf->use_javascript_ajax) {
	print ajax_constantonoff('BB2A_ORDER_ADD_ACTIONBTN_SENDINVOICE');
} else {
	print $form->selectyesno('BB2A_ORDER_ADD_ACTIONBTN_SENDINVOICE', (!empty($conf->global->BB2A_ORDER_ADD_ACTIONBTN_SENDINVOICE)) ? $conf->global->BB2A_ORDER_ADD_ACTIONBTN_SENDINVOICE : 0, 1);
}
print '</td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans("BB2A_USER_SEND_INVOICE").'</td><td align="center" width="20">&nbsp</td>';
print '<td align="right" width="100"><input name="BB2A_USER_SEND_INVOICE"  class="flat minwidth200"value="'.$conf->global->BB2A_USER_SEND_INVOICE.'"></td></tr>';

print '<tr class="oddeven"><td>'.$langs->trans("BB2A_MAIL_TEMPLATE_INVOICE").'</td><td align="center" width="20">&nbsp</td>';
print '<td align="right" width="100"><input name="BB2A_MAIL_TEMPLATE_INVOICE"  class="flat minwidth200"value="'.$conf->global->BB2A_MAIL_TEMPLATE_INVOICE.'"></td></tr>';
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
