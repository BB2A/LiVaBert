<?php
/* Copyright (C) 2017  		Laurent Destailleur 	<eldy@users.sourceforge.net>
 * Copyright (C) 2020-2026	Anthony Berton 			<anthony.berton@bb2a.fr>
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
 * \file    listes/css/listes.css.php
 * \ingroup listes
 * \brief   CSS file for module Listes.
 */

//if (! defined('NOREQUIREUSER')) define('NOREQUIREUSER','1');	// Not disabled because need to load personalized language
//if (! defined('NOREQUIREDB'))   define('NOREQUIREDB','1');	// Not disabled. Language code is found on url.
if (! defined('NOREQUIRESOC'))    define('NOREQUIRESOC', '1');
//if (! defined('NOREQUIRETRAN')) define('NOREQUIRETRAN','1');	// Not disabled because need to do translations
if (! defined('NOCSRFCHECK'))     define('NOCSRFCHECK', 1);
if (! defined('NOTOKENRENEWAL'))  define('NOTOKENRENEWAL', 1);
if (! defined('NOLOGIN'))         define('NOLOGIN', 1);          // File must be accessed by logon page so without login
//if (! defined('NOREQUIREMENU'))   define('NOREQUIREMENU',1);  // We need top menu content
if (! defined('NOREQUIREHTML'))   define('NOREQUIREHTML', 1);
if (! defined('NOREQUIREAJAX'))   define('NOREQUIREAJAX', '1');

// Load Dolibarr environment
$res=0;
// Try main.inc.php into web root known defined into CONTEXT_DOCUMENT_ROOT (not always defined)
if (! $res && ! empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) $res=@include $_SERVER["CONTEXT_DOCUMENT_ROOT"]."/main.inc.php";
// Try main.inc.php into web root detected using web root calculated from SCRIPT_FILENAME
$tmp=empty($_SERVER['SCRIPT_FILENAME'])?'':$_SERVER['SCRIPT_FILENAME'];$tmp2=realpath(__FILE__); $i=strlen($tmp)-1; $j=strlen($tmp2)-1;
while ($i > 0 && $j > 0 && isset($tmp[$i]) && isset($tmp2[$j]) && $tmp[$i]==$tmp2[$j]) { $i--; $j--; }
if (! $res && $i > 0 && file_exists(substr($tmp, 0, ($i+1))."/main.inc.php")) $res=@include substr($tmp, 0, ($i+1))."/main.inc.php";
if (! $res && $i > 0 && file_exists(substr($tmp, 0, ($i+1))."/../main.inc.php")) $res=@include substr($tmp, 0, ($i+1))."/../main.inc.php";
// Try main.inc.php using relative path
if (! $res && file_exists("../../main.inc.php")) $res=@include "../../main.inc.php";
if (! $res && file_exists("../../../main.inc.php")) $res=@include "../../../main.inc.php";
if (! $res) die("Include of main fails");

require_once DOL_DOCUMENT_ROOT.'/core/lib/functions2.lib.php';

session_cache_limiter('public');
// false or '' = keep cache instruction added by server
// 'public'  = remove cache instruction added by server and if no cache-control added later, a default cache delay (10800) will be added by PHP.

// Load user to have $user->conf loaded (not done by default here because of NOLOGIN constant defined) and load permission if we need to use them in CSS
/*if (empty($user->id) && ! empty($_SESSION['dol_login']))
{
	$user->fetch('',$_SESSION['dol_login']);
	$user->getrights();
}*/


// Define css type
header('Content-type: text/css');
// Important: Following code is to cache this file to avoid page request by browser at each Dolibarr page access.
// You can use CTRL+F5 to refresh your browser cache.
if (empty($dolibarr_nocache)) header('Cache-Control: max-age=10800, public, must-revalidate');
else header('Cache-Control: no-cache');
if (getdolglobalint('BB2A_NOCCS')) {
	exit;
}
?>
/* IDE Hack <style type="text/css"> */

body{

}

/*Largeur menu verticale*/
.vmenu, div.menu_titre, .menu_contenu, .vmenusearchselectcombo{
	width: 120px;
	margin-left: 2px;
	padding: 0px !important;
}

/*boutons action*/
.butAction{
	border-radius: 5px !important;
	border: solid 2px #0B2735 !important;
}
.butActionDelete{
	border-radius: 5px !important;
	border: solid 2px rgb(140, 75, 75) !important;
}
a.btnTitle{
	border: none !important;
}
.imgforviewmode{
	color: var(--butactionbg);
}

/*Tableau de connexion*/
.login_table{
	border-radius: 10px;
	background-color: var(--colorbacktitle1) !important;
}

/*Redimensionne l'image du code de sécurité*/
#img_securitycode{
	height: 50px;
	width: 150px;
	border: none;
}
.button:not(.bordertransp):not(.buttonpayment){
	background-color: var(--butactionbg);
	background-image: none;
	color: var(--textbutaction);
	border: none;
}

/*Ombre et bordure sur les tableau*/
/*.div-table-responsive-no-min */
.div-table-responsive, .liste_titre_bydiv{
	border-radius: 10px;
	box-shadow: 0 0 0.10rem #797979 !important;
}

/*Décalage dans la partie filtre*/
.liste_titre {
	margin-bottom: 20px;
}
div.fiche{
	margin-left: 10px;
	margin-right: 15px;
}

.cssDragDropArea
{

}

div.tabBar{
	background-color: #fff !important;
	margin: 0px 0px 10px 0px !important;
	padding: 0px 0px 0px 0px !important;
	border-radius: 0px 10px 10px 10px;
	box-shadow: 0 0 0.10rem #797979 !important;
	border-color: transparent !important;
}
.underbanner{
	border: none;
}

form#addproduct{
	padding: 0px;
}

div.fichehalfleft{
	margin: 0px;
}

div.tabsAction{
	margin: 0px;
}

/*Diminue la hauteur des lignes horizontale dans la partie haute des documents*/
.border tbody tr, .bordernooddeven tbody tr, .border tbody tr td, .bordernooddeven tbody tr td, div.tabBar table.border tr, div.tabBar table.border tr td, div.tabBar div.border .table-border-row, div.tabBar div.border .table-key-border-col, div.tabBar div.border .table-val-border-col, .box_titre td table td, .bordernooddeven tr td{
	height: auto;
}

/*Supprime les lignes horizontale dans la partie haute des documents*/
div.tabBar .fichecenter table.border > tbody > tr > td, div.tabBar .fichecenter div.border div div.tagtd, div.tabBar div.border div div.tagtd{
	border:none !important;
}

table.liste{
	margin: 0px;
}

/*Supprime les lignes(paire) horizontale dans la partie detail des documents*/
.noborder > tbody > tr:nth-child(2n+1):not(:last-child) td:not(.liste_titre), .liste > tbody > tr:nth-child(2n+1):not(:last-child) td:not(.liste_titre), .noborder .oddeven.tagtr:nth-child(2n+1):not(:last-child) .tagtd:not(.liste_titre){
	border: none;
}

/*Supprime les lignes(impaire) horizontale dans la partie detail des documents*/
.noborder > tbody > tr:nth-child(2n):not(:last-of-type) td:not(.liste_titre), .liste > tbody > tr:nth-child(2n):not(:last-of-type) td:not(.liste_titre), .noborder .oddeven.tagtr:nth-child(2n):not(:last-of-type) .tagtd:not(.liste_titre){
	border: none;
}

input, .liste_titre input:not(#search_component_params_input):not(.select2-search__field), .liste_titre select {
	border: solid 1px #666 !important;
}
.select2-container span.selection span.select2-selection:not(.noborderfocus):not(.massactionselect) {
	border: solid 1px #666 !important;
}

/* Bloc Création tiers module siren*/
#sirene_search_content{
	background-color: var(--colorbacktitle1) !important;
	border: none;
	border-radius: 10px;
	filter: drop-shadow(0 0 0.10rem #797979);
	margin-bottom: 50px;
}

#sirene_search_content>table.noborder, #sirene_search_content>table.noborder, #sirene_search_content>table.noborder>tr.displaygridonsmartphone{
	background-color: var(--colorbacktitle1) !important;
	background: var(--colorbacktitle1) !important;
	border-radius: 10px;
	border: none;
}

#sirene_search_content>table.noborder>tr.sirene_warning_company_close{
	background-color: red !important;
}

table.noborder, table.listwithfilterbefore {
	overflow: hidden;
	margin: 0px;
	border-bottom: none !important;
}

/* Titre page*/
table.table-fiche-title {
	background-color: var(--colorbacktitle1) !important;
	border-radius: 10px;
	filter: drop-shadow(0 0 0.10rem #797979);
	text-align: center;
	width: 100%;
}
div.fiche > table.table-fiche-title:first-of-type div{
	font-size: 1.5em;
	font-weight: bold;
}
.print-barre-liste{
	font-size: 1.5em;
	font-weight: bold;
}

/* Picto titre page*/
td.nobordernopadding.widthpictotitle.col-picto{
	padding-left: 10px;
}

.boxstats{
	background-color: var(--colorbacklineimpair2) !important;
}

/* Onglets fiche */
.tabunactive, a.tab#unactive {
  border-right: 1px solid #CCC;
  border-left: 1px solid #CCC;
  border-top: 1px solid #CCC;
  border-bottom: 3px solid #CCC !important;
  background: #e4ebee;
  border-radius: 10PX 10PX 0px 0px;
}
.tabactive, a.tab#active {
  border-right: 1px solid var(--colorbackhmenu1) !important;
  border-left: 1px solid var(--colorbackhmenu1) !important;
  border-top: 1px solid var(--colorbackhmenu1) !important;
  border-bottom: 3px solid var(--colorbackhmenu1) !important;
  background: var(--colorbacktitle1) !important;
  border-radius: 10PX 10PX 0px 0px;
}

.table-list-of-attached-files, .table-list-of-links {
	margin-bottom: 12px !important;
}

/* Status ajouter*/
ul.bb2amorehtmlstatus {
	list-style: none;
	padding-left: 0px;
	margin: 0px;
}

ul.bb2amorehtmlstatus li{
	text-align: left;
	display: inline;
}

div.statusref {
	margin-right: 12px;
}

.badge.badge-info.bb2a{
	padding: 5px;
	margin-top: 5px;
	font-size: 16px;
}

/*Picto color*/
.editfielda span.fa-pencil-alt, .editfielda span.fa-pencil-ruler, .editfielda span.fa-trash, .editfielda span.fa-crop, .editfielda span.fa-eye, .editfielda span.fa-magic, .editfieldlang
{
	color: var(--butactionbg) !important;
}
.bb2apictotrue{
	color: rgb(0, 121, 34) !important;
	margin: 5px;
	font-size: 18pt;
}
.bb2apictofalse{
	color: rgb(140, 75, 75) !important;
	margin: 5px;
	font-size: 18pt;
}

/*Agenda*/
.maxscreenheightless300{
	max-height: none;
}

/**/
.infonewemployees{
	width: 98% !important;
}