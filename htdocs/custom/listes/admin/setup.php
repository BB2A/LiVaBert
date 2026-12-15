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
 * \file    listes/admin/setup.php
 * \ingroup listes
 * \brief   Listes setup page.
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
if (! $res) die("Include of main fails");

//Libraries
global $langs, $user;
require_once DOL_DOCUMENT_ROOT . "/core/lib/admin.lib.php";
require_once DOL_DOCUMENT_ROOT.'/core/class/html.formcompany.class.php';
require_once '../lib/listes.lib.php';
dol_include_once('/listes/class/identifiants.class.php');
dol_include_once('/listes/class/domiciliations.class.php');
dol_include_once('/listes/class/logiciels.class.php');
//Translations
dol_include_once('/listes/class/spareparts.class.php');
//Access control
$langs->loadLangs(array("admin", "listes@listes"));
//Parameters
if (! $user->admin) accessforbidden();
$action = GETPOST('action', 'alpha');
$backtopage = GETPOST('backtopage', 'alpha');

isset($conf->global->LISTS_IDENTIFIERS_ENABLE) ? $conf->global->LISTS_IDENTIFIERS_ENABLE : $conf->global->LISTS_IDENTIFIERS_ENABLE = '';
isset($conf->global->LISTS_DEFAULT_IDENTIFIERS_TYPE) ? $conf->global->LISTS_DEFAULT_IDENTIFIERS_TYPE : $conf->global->LISTS_DEFAULT_IDENTIFIERS_TYPE = '';
isset($conf->global->LISTS_DEFAULT_IDENTIFIERS_TYPE_MAT) ? $conf->global->LISTS_DEFAULT_IDENTIFIERS_TYPE_MAT : $conf->global->LISTS_DEFAULT_IDENTIFIERS_TYPE_MAT = '';
isset($conf->global->LISTS_SPAREPARTS_IDENTIFIERS_MASK) ? $conf->global->LISTS_IDENTIFIERS_STANDARD_MASK : $conf->global->LISTS_IDENTIFIERS_STANDARD_MASK = '';
isset($conf->global->LISTS_SPAREPARTS_IDENTIFIERS_MASK) ? $conf->global->LISTS_IDENTIFIERS_ADVANCED_MASK : $conf->global->LISTS_IDENTIFIERS_ADVANCED_MASK = '';

isset($conf->global->LISTS_DOMICILIATIONS_ENABLE) ? $conf->global->LISTS_DOMICILIATIONS_ENABLE : $conf->global->LISTS_DOMICILIATIONS_ENABLE = '';
isset($conf->global->LISTS_DEFAULT_DOMICILIATIONS_TYPE) ? $conf->global->LISTS_DEFAULT_DOMICILIATIONS_TYPE : $conf->global->LISTS_DEFAULT_DOMICILIATIONS_TYPE = '';
isset($conf->global->LISTS_DEFAULT_DOMICILIATIONS_BANQUE) ? $conf->global->LISTS_DEFAULT_DOMICILIATIONS_BANQUE : $conf->global->LISTS_DEFAULT_DOMICILIATIONS_BANQUE = '';
isset($conf->global->LISTS_DEFAULT_NUMBER_LOGIC) ? $conf->global->LISTS_DEFAULT_NUMBER_LOGIC : $conf->global->LISTS_DEFAULT_NUMBER_LOGIC = '';
isset($conf->global->LISTS_DOMICILIATIONS_STANDARD_MASK) ? $conf->global->LISTS_DOMICILIATIONS_STANDARD_MASK : $conf->global->LISTS_DOMICILIATIONS_STANDARD_MASK = '';
isset($conf->global->LISTS_DOMICILIATIONS_ADVANCED_MASK) ? $conf->global->LISTS_DOMICILIATIONS_ADVANCED_MASK : $conf->global->LISTS_DOMICILIATIONS_ADVANCED_MASK = '';

isset($conf->global->LISTS_SOFTWARES_ENABLE) ? $conf->global->LISTS_SOFTWARES_ENABLE : $conf->global->LISTS_SOFTWARES_ENABLE = '';
isset($conf->global->LISTS_DEFAULT_SOFTWARES_TYPE) ? $conf->global->LISTS_DEFAULT_SOFTWARES_TYPE : $conf->global->LISTS_DEFAULT_SOFTWARES_TYPE = '';
isset($conf->global->LISTS_SOFTWARES_STANDARD_MASK) ? $conf->global->LISTS_SOFTWARES_STANDARD_MASK : $conf->global->LISTS_SOFTWARES_STANDARD_MASK = '';
isset($conf->global->LISTS_SOFTWARES_ADVANCED_MASK) ? $conf->global->LISTS_SOFTWARES_ADVANCED_MASK : $conf->global->LISTS_SOFTWARES_ADVANCED_MASK = '';

isset($conf->global->LISTS_SPAREPARTS_ENABLE) ? $conf->global->LISTS_SPAREPARTS_ENABLE : $conf->global->LISTS_SPAREPARTS_ENABLE = '';
isset($conf->global->LISTS_SPAREPARTS_ADDON) ? $conf->global->LISTS_SPAREPARTS_ADDON : $conf->global->LISTS_SPAREPARTS_ADDON = '';
isset($conf->global->LISTS_SPAREPARTS_STANDARD_MASK) ? $conf->global->LISTS_SPAREPARTS_STANDARD_MASK : $conf->global->LISTS_SPAREPARTS_STANDARD_MASK = '';
isset($conf->global->LISTS_SPAREPARTS_ADVANCED_MASK) ? $conf->global->LISTS_SPAREPARTS_ADVANCED_MASK : $conf->global->LISTS_SPAREPARTS_ADVANCED_MASK = '';

$arrayofparameters=array(
	//Enable identifier list on third parties.
	'LISTS_IDENTIFIERS'=>array('label'=>'ListIdentifier', 'picto'=>'fa-key', 'default'=>'', 'type'=>'title', 'help'=>''),
	'LISTS_IDENTIFIERS_ENABLE'=>array('label'=>'LISTS_IDENTIFIERS_ENABLE', 'css'=>'minwidth200', 'enabled'=>1, 'default'=>'', 'type'=>'integer', 'help'=>''),
	//
	'LISTS_IDENTIFIERS_ADDON'=>array('label'=>'LISTS_IDENTIFIERS_ADDON', 'MASK'=>'ADDON', 'css'=>'minwidth200', 'enabled'=>1, 'default'=>'', 'type'=>'', 'help'=>'GenericMaskCodes'),
	//
	'LISTS_IDENTIFIERS_STANDARD_MASK'=>array('label'=>'LISTS_IDENTIFIERS_STANDARD_MASK', 'MASK'=>'mod_spareparts_standard','css'=>'minwidth200', 'enabled'=>1, 'default'=>'', 'type'=>'', 'help'=>'GenericMaskCodes'),
	//
	'LISTS_IDENTIFIERS_ADVANCED_MASK'=>array('label'=>'LISTS_IDENTIFIERS_ADVANCED_MASK', 'MASK'=>'mod_spareparts_advanced','css'=>'minwidth200', 'enabled'=>1, 'default'=>'', 'type'=>'', 'help'=>'GenericMaskCodes'),
	// Defines default type when creating an identifier. Enter the type code as a parameter.
	//Defines default equipment type when creating an identifier. Enter the type code as a parameter.
	'LISTS_DEFAULT_IDENTIFIERS_TYPE'=>array('label'=>'LISTS_DEFAULT_IDENTIFIERS_TYPE', 'css'=>'minwidth200', 'enabled'=>1, 'default'=>'', 'type'=>'', 'help'=>''),
	'LISTS_DEFAULT_IDENTIFIERS_TYPE_MAT'=>array('label'=>'LISTS_DEFAULT_IDENTIFIERS_TYPE_MAT', 'css'=>'minwidth200', 'enabled'=>1, 'default'=>'', 'type'=>'', 'help'=>''),
	//Enable domiciliation list on third parties.
	'LISTS_DOMICILIATIONS'=>array('label'=>'ListDomiciliation', 'picto'=>'fa-credit-card', 'default'=>'', 'type'=>'title', 'help'=>''),
	'LISTS_DOMICILIATIONS_ENABLE'=>array('label'=>'LISTS_DOMICILIATIONS_ENABLE', 'css'=>'minwidth200', 'enabled'=>1, 'default'=>'', 'type'=>'integer', 'help'=>''),
	//
	'LISTS_DOMICILIATIONS_ADDON'=>array('label'=>'LISTS_DOMICILIATIONS_ADDON', 'MASK'=>'ADDON', 'css'=>'minwidth200', 'enabled'=>1, 'default'=>'', 'type'=>'', 'help'=>'GenericMaskCodes'),
	//
	'LISTS_DOMICILIATIONS_STANDARD_MASK'=>array('label'=>'LISTS_DOMICILIATIONS_STANDARD_MASK', 'MASK'=>'mod_spareparts_standard','css'=>'minwidth200', 'enabled'=>1, 'default'=>'', 'type'=>'', 'help'=>'GenericMaskCodes'),
	//
	'LISTS_DOMICILIATIONS_ADVANCED_MASK'=>array('label'=>'LISTS_DOMICILIATIONS_ADVANCED_MASK', 'MASK'=>'mod_spareparts_advanced','css'=>'minwidth200', 'enabled'=>1, 'default'=>'', 'type'=>'', 'help'=>'GenericMaskCodes'),
	// Defines default type when creating a domiciliation. Enter the type code as a parameter.
	//Defines third party type to display in the bank field. Enter the third party type code as a parameter.
	'LISTS_DEFAULT_DOMICILIATIONS_TYPE'=>array('label'=>'LISTS_DEFAULT_DOMICILIATIONS_TYPE', 'css'=>'minwidth200', 'enabled'=>1, 'default'=>'', 'type'=>'', 'help'=>''),
	'LISTS_DEFAULT_DOMICILIATIONS_BANQUE'=>array('label'=>'LISTS_DEFAULT_DOMICILIATIONS_BANQUE', 'css'=>'minwidth200','enabled'=>1, 'default'=>'', 'type'=>'', 'help'=>''),
	'LISTS_DEFAULT_NUMBER_LOGIC'=>array('label'=>'LISTS_DEFAULT_NUMBER_LOGIC', 'css'=>'minwidth200', 'enabled'=>1, 'default'=>'', 'type'=>'', 'help'=>''),
	//Enable software list on third parties.
	'LISTS_SOFTWARES'=>array('label'=>'ListSoftware', 'picto'=>'fa-compact-disc', 'default'=>'', 'type'=>'title', 'help'=>''),
	'LISTS_SOFTWARES_ENABLE'=>array('label'=>'LISTS_SOFTWARES_ENABLE', 'css'=>'minwidth200', 'enabled'=>1, 'default'=>'', 'type'=>'integer', 'help'=>''),
	'LISTS_SOFTWARES_ADDON'=>array('label'=>'LISTS_SOFTWARES_ADDON', 'MASK'=>'ADDON', 'css'=>'minwidth200', 'enabled'=>1, 'default'=>'', 'type'=>'', 'help'=>'GenericMaskCodes'),
	'LISTS_SOFTWARES_STANDARD_MASK'=>array('label'=>'LISTS_SOFTWARES_STANDARD_MASK', 'MASK'=>'mod_spareparts_standard','css'=>'minwidth200', 'enabled'=>1, 'default'=>'', 'type'=>'', 'help'=>'GenericMaskCodes'),
	//Defines default type when creating a software. Enter the type code as a parameter.
	'LISTS_SOFTWARES_ADVANCED_MASK'=>array('label'=>'LISTS_SOFTWARES_ADVANCED_MASK', 'MASK'=>'mod_spareparts_advanced','css'=>'minwidth200', 'enabled'=>1, 'default'=>'', 'type'=>'', 'help'=>'GenericMaskCodes'),
	'LISTS_DEFAULT_SOFTWARES_TYPE'=>array('label'=>'LISTS_DEFAULT_SOFTWARES_TYPE', 'css'=>'minwidth200', 'enabled'=>1, 'default'=>'', 'type'=>'', 'help'=>''),
	//Enable spare parts list on third parties.
	'LISTS_SPAREPARTS'=>array('label'=>'ListSparepart', 'picto'=>'fa-hammer', 'default'=>'', 'type'=>'title', 'help'=>''),
	'LISTS_SPAREPARTS_ENABLE'=>array('label'=>'LISTS_SPAREPARTS_ENABLE', 'css'=>'minwidth200', 'enabled'=>1, 'default'=>'', 'type'=>'integer', 'help'=>''),
	'LISTS_SPAREPARTS_ADDON'=>array('label'=>'LISTS_SPAREPARTS_ADDON', 'MASK'=>'ADDON', 'css'=>'minwidth200', 'enabled'=>1, 'default'=>'', 'type'=>'', 'help'=>'GenericMaskCodes'),
	'LISTS_SPAREPARTS_STANDARD_MASK'=>array('label'=>'LISTS_SPAREPARTS_STANDARD_MASK', 'MASK'=>'mod_spareparts_standard','css'=>'minwidth200', 'enabled'=>1, 'default'=>'', 'type'=>'', 'help'=>'GenericMaskCodes'),
	//Color of urgent lines in the spare parts list.
	'LISTS_SPAREPARTS_ADVANCED_MASK'=>array('label'=>'LISTS_SPAREPARTS_ADVANCED_MASK', 'MASK'=>'mod_spareparts_advanced','css'=>'minwidth200', 'enabled'=>1, 'default'=>'', 'type'=>'', 'help'=>'GenericMaskCodes'),
	//Email address used to send spare parts alerts.
	'LISTS_SPAREPARTS_EMERGENCY_LINE_COLOR'=>array('label'=>'LISTS_SPAREPARTS_EMERGENCY_LINE_COLOR', 'css'=>'minwidth200', 'enabled'=>1, 'default'=>'', 'type'=>'color', 'help'=>''),
	'LISTS_SPAREPARTS_MAIL'=>array('label'=>'LISTS_SPAREPARTS_MAIL', 'css'=>'minwidth200', 'enabled'=>1, 'default'=>'', 'type'=>'', 'help'=>'HelpSparepartsMails'),
);
if (isModEnabled('stock')) {
	$sql  = "SELECT rowid, ref";
	$sql .= " FROM ".$db->prefix()."entrepot";
	//$sql .= " WHERE entity IN (".getEntity('stock').")";
	$sql .= " WHERE 1=1 ";
	$sql .= " ORDER BY rowid ASC";
	$resql = $db->query($sql);
	if ($resql) {
		$num = $db->num_rows($resql);
		$i = 0;
		while ($i < $num) {
			//Email address used to send spare parts alerts by warehouse.
			$obj = $db->fetch_object($resql);
			$arrayofparameters['LISTS_SPAREPARTS_MAIL_WAREHOUSE_'.$obj->rowid]=array('label'=>$langs->trans('LISTS_SPAREPARTS_MAIL_WAREHOUSE', $obj->ref), 'css'=>'minwidth200', 'enabled'=>1, 'default'=>'', 'type'=>'', 'help'=>'HelpSparepartsMails');
			$i++;
		}
	}
}

$ident = new identifiants($db);
$dom = new domiciliations($db);
$log = new logiciels($db);
$spare = new spareparts($db);
$formcompany = new FormCompany($db);
require_once DOL_DOCUMENT_ROOT.'/core/class/html.formother.class.php';
$formother = new FormOther($db);


/*
 * Actions
 */

if ((float) DOL_VERSION >= 6) {
	include DOL_DOCUMENT_ROOT.'/core/actions_setmoduleoptions.inc.php';
}
if ($action == 'setcryptpassword') {
	$ident->setCryptPassWord();
}


/*
 * View
 */


$page_name = "ListesSetup";
//Subheader
llxHeader('', $langs->trans($page_name));
$linkback = '<a href="'.($backtopage?$backtopage:DOL_URL_ROOT.'/admin/modules.php?restore_lastsearch_values=1').'">'.$langs->trans("BackToModuleList").'</a>';

//Configuration header
print load_fiche_titre($langs->trans($page_name), $linkback, 'fa-list infobox-contrat valignmiddle widthpictotitle pictotitle');
$head = listesAdminPrepareHead();
//Setup page goes here
dol_fiche_head($head, 'settings', '', -1, "listes@listes");
echo '<span class="opacitymedium">'.$langs->trans("ListesSetupPage").'</span><br><br>';


print '<form method="POST" action="'.$_SERVER["PHP_SELF"].'">';
print '<input type="hidden" name="token" value="'.$_SESSION['newtoken'].'">';
//<td>'.$langs->trans("Example").'</td><td>'.$langs->trans("Status").'</td><td>'.$langs->trans("Infos").'</td>
print '<input type="hidden" name="action" value="update">';
$i=1;
foreach ($arrayofparameters as $key => $val) {
	if (!empty($conf->global->$key)) {
		$value = $conf->global->$key;
	} else {
		$value = '';
	}

	if (($val['type'] == "title" )) {
		$i != 1 ? print '</table>' : "";
		print '<table class="noborder" width="100%">';
		print '<tr class="toptitle"><td class="nobordernopadding valignmiddle col-title" colspan="2">'.img_picto('', $val['picto'], 'class="infobox-contrat paddingright pictofixedwidth em092"').$langs->trans($val['label']).'</td></tr>';
		print '<div class="titre inline-block"></div>';
		print '<tr class="liste_titre"><td class="titlefield">'.$langs->trans("Parameter").'</td><td class="titlefield">'.$langs->trans("Value").'</td></tr>';
	} elseif (!empty($val['type']) && $val['type'] == "color" ) {
		print '<tr class="oddeven"><td>';
		$tooltiphelp = isset($val['help']) ? $langs->trans($val['help']) : '';
		print $form->textwithpicto($langs->trans($val['label']), $tooltiphelp);
		print '</td><td align="right">';
		$default = '';
		print $formother->selectColor(colorArrayToHex(colorStringToArray((getDolGlobalString('LISTS_SPAREPARTS_EMERGENCY_LINE_COLOR') ? $conf->global->LISTS_SPAREPARTS_EMERGENCY_LINE_COLOR : ''), array()), ''), 'LISTS_SPAREPARTS_EMERGENCY_LINE_COLOR', '', 1, '', '', '', $default);
		print ' ';
		print '</td></tr>';
		//print '<table class="noborder" width="100%">';
	} elseif (!empty($val['MASK']) && $val['MASK']=="ADDON" ) {
		//print '<tr class="liste_titre"><td class="titlefield">'.$langs->trans("Parameter").'</td><td>'.$langs->trans("Value").'</td></tr>';
		// print '<div>'.$langs->trans("NumberingModules").'</div>';
	} elseif (substr($key, -6, 6) == "ENABLE") {
		print '<tr class="oddeven"><td>';
		$tooltiphelp = isset($val['help']) ? $langs->trans($val['help']) : '';
		print $form->textwithpicto($langs->trans($val['label']), $tooltiphelp);
		print '</td><td align="right">';
		if ($conf->use_javascript_ajax) {
			print ajax_constantonoff($key);
		} else {
			print $form->selectyesno($key, (!empty($conf->$key)) ? $value : 0, 1);
		}
		print '</td></tr>';
	} elseif ($key == 'LISTS_DEFAULT_IDENTIFIERS_TYPE') {
		print '<tr class="oddeven"><td>';
		$tooltiphelp = isset($val['help']) ? $langs->trans($val['help']) : '';
		print $form->textwithpicto($langs->trans($val['label']), $tooltiphelp);
		print '</td><td align="right">';
		print $form->selectarray($key, $ident->fields['fk_type']['arrayofkeyval'], $value, 1, 0, 0, '', 0, 0, 0);
		print '</td></tr>';
	} elseif ($key == 'LISTS_DEFAULT_IDENTIFIERS_TYPE_MAT') {
		print '<tr class="oddeven"><td>';
		$tooltiphelp = isset($val['help']) ? $langs->trans($val['help']) : '';
		print $form->textwithpicto($langs->trans($val['label']), $tooltiphelp);
		print '</td><td align="right">';
		print $form->selectarray($key, $ident->fields['fk_type_mat']['arrayofkeyval'], $value, 1, 0, 0, '', 0, 0, 0);
		print '</td></tr>';
	} elseif ($key == 'LISTS_DEFAULT_DOMICILIATIONS_TYPE') {
		print '<tr class="oddeven"><td>';
		$tooltiphelp = isset($val['help']) ? $langs->trans($val['help']) : '';
		print $form->textwithpicto($langs->trans($val['label']), $tooltiphelp);
		print '</td><td align="right">';
		print $form->selectarray($key, $dom->fields['fk_type']['arrayofkeyval'], $value, 1, 0, 0, '', 0, 0, 0);
		print '</td></tr>';
	} elseif ($key == 'LISTS_DEFAULT_DOMICILIATIONS_BANQUE') {
		print '<tr class="oddeven"><td>';
		$tooltiphelp = isset($val['help']) ? $langs->trans($val['help']) : '';
		print $form->textwithpicto($langs->trans($val['label']), $tooltiphelp);
		print '</td><td align="right">';
		print $form->selectarray($key, $formcompany->typent_array(0), $value, 1, 0, 0, '', 0, 0, 0, (empty($conf->global->SOCIETE_SORT_ON_TYPEENT) ? 'ASC' : $value), '', 1);
		print '</td></tr>';
	} elseif ($key == 'LISTS_DEFAULT_SOFTWARES_TYPE') {
		print '<tr class="oddeven"><td>';
		$tooltiphelp = isset($val['help']) ? $langs->trans($val['help']) : '';
		print $form->textwithpicto($langs->trans($val['label']), $tooltiphelp);
		print '</td><td align="right">';
		print $form->selectarray($key, $log->fields['fk_type']['arrayofkeyval'], $value, 1, 0, 0, '', 0, 0, 0);
		print '</td></tr>';
	} else {
		print '<tr class="oddeven"><td>';
		$tooltiphelp = isset($val['help']) ? $langs->trans($val['help']) : '';
		print $form->textwithpicto($langs->trans($val['label'], $obj->ref), $tooltiphelp);
		print '</td><td align="right">';
		print '<input name="'.$key.'"  class="flat '.(empty($val['css'])?'minwidth200':$val['css']).'" value="' . $value . '">';
		print '</td></tr>';
	}
	$i++;
}
print '</table>';

print '<br><div class="center">';
print '<input class="button" type="submit" value="'.$langs->trans("Save").'">';
if (function_exists('dolDecrypt')) {
	print dolGetButtonAction('fa fa-eye', $langs->trans('SetCryptPassWord'), 'default', $_SERVER["PHP_SELF"].'?action=setcryptpassword&token='.newToken());
}
print '</div>';

print '</form>';
//Page end
print '<br>';
dol_fiche_end();

llxFooter();
$db->close();
