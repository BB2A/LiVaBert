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

$arrayofparameters = array(
	'BB2A_MYPARAM1'=>array('type'=>'', 'default'=>'', 'css'=>'minwidth200', 'enabled'=>1),
	'BB2A_MYPARAM2'=>array('type'=>'', 'default'=>'', 'css'=>'minwidth500', 'enabled'=>1)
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

$page_name = "BB2ASetupProducts";
llxHeader('', $langs->trans($page_name));

// Subheader
$linkback = '<a href="'.($backtopage ? $backtopage : DOL_URL_ROOT.'/admin/modules.php?restore_lastsearch_values=1').'">'.$langs->trans("BackToModuleList").'</a>';

print load_fiche_titre($langs->trans($page_name), $linkback, 'object_bb2a@bb2a');

// Configuration header
$head = bb2aAdminPrepareHead();
print dol_get_fiche_head($head, 'settingsProducts', '', -1, "bb2a@bb2a");

// Setup page goes here
echo '<span class="opacitymedium">'.$langs->trans("BB2ASetupPage").'</span><br><br>';


print '<form method="POST" action="'.$_SERVER["PHP_SELF"].'">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="action" value="update">';

print load_fiche_titre($langs->trans("ProductsCardOptions"), '', '');

print '<table class="noborder centpercent">';
print '<tr class="liste_titre"><td class="titlefield">'.$langs->trans("Parameter").'</td><td align="center" width="20">&nbsp</td><td align="center" width="100">'.$langs->trans("Value").'</td></tr>';

print '<tr class="oddeven"><td>'.$langs->trans("PRODUCT_DISABLE_CUSTOM_INFO").'</td><td align="center" width="20">&nbsp</td><td align="right" width="100">';
if ($conf->use_javascript_ajax) {
	print ajax_constantonoff('PRODUCT_DISABLE_CUSTOM_INFO');
} else {
	print $form->selectyesno('PRODUCT_DISABLE_CUSTOM_INFO', (!empty($conf->global->PRODUCT_DISABLE_CUSTOM_INFO)) ? $conf->global->PRODUCT_DISABLE_CUSTOM_INFO : 0, 1);
}
print '</td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans("PRODUCT_DISABLE_LENGTH").'</td><td align="center" width="20">&nbsp</td><td align="right" width="100">';
if ($conf->use_javascript_ajax) {
	print ajax_constantonoff('PRODUCT_DISABLE_LENGTH');
} else {
	print $form->selectyesno('PRODUCT_DISABLE_LENGTH', (!empty($conf->global->PRODUCT_DISABLE_LENGTH)) ? $conf->global->PRODUCT_DISABLE_LENGTH : 0, 1);
}
print '</td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans("PRODUCT_DISABLE_SIZE").'</td><td align="center" width="20">&nbsp</td><td align="right" width="100">';
if ($conf->use_javascript_ajax) {
	print ajax_constantonoff('PRODUCT_DISABLE_SIZE');
} else {
	print $form->selectyesno('PRODUCT_DISABLE_SIZE', (!empty($conf->global->PRODUCT_DISABLE_SIZE)) ? $conf->global->PRODUCT_DISABLE_SIZE : 0, 1);
}
print '</td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans("PRODUCT_DISABLE_STATE").'</td><td align="center" width="20">&nbsp</td><td align="right" width="100">';
if ($conf->use_javascript_ajax) {
	print ajax_constantonoff('PRODUCT_DISABLE_STATE');
} else {
	print $form->selectyesno('PRODUCT_DISABLE_STATE', (!empty($conf->global->PRODUCT_DISABLE_STATE)) ? $conf->global->PRODUCT_DISABLE_STATE : 0, 1);
}
print '</td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans("PRODUCT_DISABLE_SURFACE").'</td><td align="center" width="20">&nbsp</td><td align="right" width="100">';
if ($conf->use_javascript_ajax) {
	print ajax_constantonoff('PRODUCT_DISABLE_SURFACE');
} else {
	print $form->selectyesno('PRODUCT_DISABLE_SURFACE', (!empty($conf->global->PRODUCT_DISABLE_SURFACE)) ? $conf->global->PRODUCT_DISABLE_SURFACE : 0, 1);
}
print '</td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans("PRODUCT_DISABLE_VOLUME").'</td><td align="center" width="20">&nbsp</td><td align="right" width="100">';
if ($conf->use_javascript_ajax) {
	print ajax_constantonoff('PRODUCT_DISABLE_VOLUME');
} else {
	print $form->selectyesno('PRODUCT_DISABLE_VOLUME', (!empty($conf->global->PRODUCT_DISABLE_VOLUME)) ? $conf->global->PRODUCT_DISABLE_VOLUME : 0, 1);
}
print '</td></tr>';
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
