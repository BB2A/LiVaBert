<?php
/* Copyright (C) 2004-2017 Laurent Destailleur  <eldy@users.sourceforge.net>
 * Copyright (C) 2019 SuperAdmin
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
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 */

/**
 * \file    listes/admin/about.php
 * \ingroup listes
 * \brief   About page of module Listes.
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
if (! $res && file_exists("../../main.inc.php")) $res=@include "../../main.inc.php";
if (! $res && file_exists("../../../main.inc.php")) $res=@include "../../../main.inc.php";
//Libraries
if (! $res) die("Include of main fails");
require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/functions2.lib.php';
//Translations
require_once '../lib/listes.lib.php';
//Access control
$langs->loadLangs(array("errors","admin","listes@listes"));
//Parameters
if (! $user->admin) accessforbidden();
$action = GETPOST('action', 'alpha');
$backtopage = GETPOST('backtopage', 'alpha');


/*
 * Actions
 //None
 */


/*
 * View
 */

$form = new Form($db);

$page_name = "ListesChangelog";
//Subheader
llxHeader('', $langs->trans($page_name));
$linkback = '<a href="'.($backtopage?$backtopage:DOL_URL_ROOT.'/admin/modules.php?restore_lastsearch_values=1').'">'.$langs->trans("BackToModuleList").'</a>';

//Configuration header
print load_fiche_titre($langs->trans($page_name), $linkback, 'object_listes@listes');
$head = listesAdminPrepareHead();
dol_fiche_head($head, 'changelog', '', 0, 'listes@listes');

dol_include_once('/listes/core/modules/modListes.class.php');
$tmpmodule = new modListes($db);

include_once DOL_DOCUMENT_ROOT . '/core/lib/files.lib.php';
include_once DOL_DOCUMENT_ROOT . '/core/lib/geturl.lib.php';
include_once DOL_DOCUMENT_ROOT . '/core/lib/parsemd.lib.php';

$filefound = false;
$moduleName = $tmpmodule->name;
$modulePath = dol_buildpath('/listes', 0);
$pathoffile = $modulePath . '/ChangeLog.md';

if (dol_is_file($pathoffile)) {
	$filefound = true;
}
if ($filefound) {
	$moduleUrlPath = dol_buildpath('/' . strtolower($moduleName), 1);
	$content = file_get_contents($pathoffile);
}
$changelog  = dolMd2Html($content, 'parsedown', array('doc/' => $moduleUrlPath . '/doc/'));
//Page end
print (!empty($changelog) ? $changelog : $langs->trans("NotAvailable"));
dol_fiche_end();
llxFooter();
$db->close();
