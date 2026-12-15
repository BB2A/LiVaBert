<?php
/* Copyright (C) 2004-2018	Laurent Destailleur		<eldy@users.sourceforge.net>
 * Copyright (C) 2018-2019	Nicolas ZABOURI			<info@inovea-conseil.com>
 * Copyright (C) 2019		Frédéric France			<frederic.france@netlogic.fr>
 * Copyright (C) 2020-2026 	Anthony Berton 			<anthony.berton@bb2a.fr>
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
 * 	\defgroup   listes     Module Listes
 *  \brief      Listes module descriptor.
 *
 *  \file       htdocs/listes/core/modules/modListes.class.php
 *  \ingroup    listes
 *  \brief      Description and activation file for module Listes
 */
include_once DOL_DOCUMENT_ROOT .'/core/modules/DolibarrModules.class.php';

/**
 *  Description and activation class for module Listes
 */
class modListes extends DolibarrModules
{
	/**
	 * Constructor. Define names, constants, directories, boxes, permissions
	 *
	 * @param DoliDB $db Database handler
	 */
	public function __construct($db)
	{
		global $langs,$conf;
		//Id for module (must be unique).
		$this->db = $db;
		// Use here a free id (See in Home -> System information -> Dolibarr for list of used modules id).
		//183000 to 183999 for BB2A
		$this->numero = 183003;
		// Key text used to identify module (for permissions, menus, etc...)
		//Family can be 'base' (core modules),'crm','financial','hr','projects','products','ecm','technic' (transverse modules),'interface' (link with external tools),'other','...'
		$this->rights_class = 'listes';
		// It is used to group modules by family in module setup page
		//Module position in the family on 2 digits ('01', '10', '20', ...)
		$this->family = "technic";
		//Gives the possibility for the module, to provide his own family info and position of this family (Overwrite $this->family and $this->module_position. Avoid this)
		$this->module_position = '90';
		//Module label (no space allowed), used if translation string 'ModuleListesName' not found (Listes is name of module).
		//$this->familyinfo = array('myownfamily' => array('position' => '01', 'label' => $langs->trans("MyOwnFamily")));
		//Module description, used if translation string 'ModuleListesDesc' not found (Listes is name of module).
		$this->name = preg_replace('/^mod/i', '', get_class($this));
		//Used only if file README.md and README-LL.md not found.
		$this->description = "Création d'onglet avec liste en relation avec l'objet";
		$this->descriptionlong = "Listes d'identifiants, Domiciliation, Téléasistance sur les tiers";
		$this->editor_name = 'BB2A';
		//Possible values for version are: 'development', 'experimental', 'dolibarr', 'dolibarr_deprecated' or a version string like 'x.y.z'
		$this->editor_url = 'https://www.bb2a.fr';
		//Url to the file with your last numberversion of this module
		$this->version = '1.1.7';
		//$this->needUpdate = '1.0.1';
		$this->url_last_version = 'https://www.dolibarrversion.bb2a.fr/versionmoduleliste.txt';

		// Key used in llx_const table to save module status enabled/disabled (where LISTES is value of property name of module in uppercase)
		//Name of image file used for this module.
		$this->const_name = 'MAIN_MODULE_'.strtoupper($this->name);
		//If file is in module/img directory under name object_pictovalue.png, use this->picto='pictovalue@module'
		// If file is in theme/yourtheme/img directory under name object_pictovalue.png, use this->picto='pictovalue'
		//Define some features supported by module (triggers, login, substitutions, menus, css, etc...)
		$this->picto='list';
		//Set this to 1 if module has its own trigger directory (core/triggers)
		$this->module_parts = array(
			//Set this to 1 if module has its own login method file (core/login)
			'triggers' => 1,
			//Set this to 1 if module has its own substitution function file (core/substitutions)
			'login' => 0,
			//Set this to 1 if module has its own menus handler directory (core/menus)
			'substitutions' => 1,
			//Set this to 1 if module overwrite template dir (core/tpl)
			'menus' => 0,
			//Set this to 1 if module has its own barcode directory (core/modules/barcode)
			'tpl' => 0,
			//Set this to 1 if module has its own models directory (core/modules/xxx)
			'barcode' => 0,
			//Set this to 1 if module has its own theme directory (theme)
			'models' => 1,
			//Set this to relative path of css file if module has its own css file
			'theme' => 0,
			'css' => array(
				'/listes/css/listes.css.php',
			//Set this to relative path of js file if module must load a js on all pages
			),
			//'/listes/js/listes.js.php',
			'js' => array(
			//Set here all hooks context managed by module. To find available hook context, make a "grep -r '>initHooks(' *" on source code. You can also set hook context to 'all'
			),
			'hooks' => array(
				'data' => array(
				//'hookcontext2',
				'globalcard',
				'pwa_menu'
				//'entity' => '0',
				),
			//Set this to 1 if features of module are opened to external users
			),
			'moduleforexternal' => 0,
		//Data directories to create when module is enabled.
		);
		// Example: this->dirs = array("/listes/temp","/listes/subdir");
		//Config pages. Put here list of php page, stored into listes/admin directory, to use to setup module.
		$this->dirs = array("/listes/temp");
		//Dependencies
		$this->config_page_url = array("setup.php@listes");
		// A condition to hide module
		//List of module class names as string that must be enabled if this module is enabled. Example: array('always1'=>'modModuleToEnable1','always2'=>'modModuleToEnable2', 'FR1'=>'modModuleToEnableFR'...)
		$this->hidden = false;
		$this->depends = array();
		//List of module class names as string to disable if this one is disabled. Example: array('modModuleToDisable1', ...)
		$this->requiredby = array();
		//List of module class names as string this module is in conflict with. Example: array('modModuleToDisable1', ...)
		$this->conflictwith = array();
		$this->langfiles = array("listes@listes");
		//Minimum version of PHP required by module
		$this->phpmin = array(8,0);
		//Minimum version of Dolibarr required by module
		$this->need_dolibarr_version = array(18,-3);
		//Warning to show when we activate module. array('always'='text') or array('FR'='textfr','ES'='textes'...)
		$this->warnings_activation = array();
		//Warning to show when we activate an external module. array('always'='text') or array('FR'='textfr','ES'='textes'...)
		$this->warnings_activation_ext = array();
		// If true, the module cannot be disabled
		//$this->always_enabled = true;
		//$this->automatic_activation = array('FR'=>'ListesWasAutomaticallyActivatedBecauseOfYourCountryChoice');

		//List of particular constants to add when module is enabled (key, 'chaine', value, desc, visible, 'current' or 'allentities', deleteonunactive)
		// Constants
		//2 => array('LISTS_MYNEWCONST2', 'chaine', 'myvalue', 'This is another constant to add', 0, 'current', 1)
		// Example: $this->const=array(1 => array('LISTS_MYNEWCONST1', 'chaine', 'myvalue', 'This is a constant to add', 1),
		// );
		$this->const = array(
		   /* 1 => array('LISTS_IDENTIFIERS_ACTIVE', 'chaine', '1', 'Activate the list of identifiers on third parties.', 0, 1, 0),
			2 => array('LISTS_DEFAULT_IDENTIFIERS_TYPE', 'chaine', 'AUCUN', 'Define the default type when creating an identifier. Enter the code as a parameter.', 0, 1, 0),
			3 => array('LISTS_DEFAULT_IDENTIFIERS_TYPE_MAT', 'chaine', 'AUCUN', 'Define the default equipment type when creating an identifier. Enter the code as a parameter.', 0, 1, 0),
			4 => array('LISTS_NUM_IDENTIFIERS', 'chaine', '0', '', 0, 1, 0),
			5 => array('LISTS_DOMICILIATION_ACTIVE', 'chaine', '1', 'Activate the list of domiciliation records on third parties.', 0, 1, 0),
			6 => array('LISTS_DEFAULT_DOMICILIATION_TYPE', 'chaine', 'AUCUN', 'Define the default type when creating a domiciliation record. Enter the code as a parameter.', 0, 1, 0),
			7 => array('LISTS_DEFAULT_DOMICILIATION_BANQUE', 'chaine', 'TE_BANQUE', 'Define the third-party type displayed in the bank field. Enter the third-party type code as a parameter.', 0, 1, 0),
			8 => array('LISTS_NUM_DOMICILIATION', 'chaine', '0', '', 0, 1, 0),
			9 => array('LISTS_LOGICIEL_ACTIVE', 'chaine', '1', 'Activate the list of software on third parties.', 0, 1, 0),
			10 => array('LISTS_DEFAULT_LOGICIEL_TYPE', 'chaine', 'AUCUN', 'Define the default type when creating software. Enter the code as a parameter.', 0, 1, 0),
			11 => array('LISTS_NUM_LOGICIEL', 'chaine', '0', '', 0, 1, 0)*/
		//Some keys to add into the overwriting translation tables
		);
		/*$this->overwrite_translation = array(
			'en_US:ParentCompany'=>'Parent company or reseller',
			'fr_FR:ParentCompany'=>'Maison mère ou revendeur'
		)*/

		if (! isset($conf->listes) || ! isset($conf->listes->enabled)) {
			$conf->listes=new stdClass();
			$conf->listes->enabled=0;
			//Array to add new pages in new tabs
		}

		// Tabs for thirdparty
		$this->tabs = array();
		$this->tabs[0] = array('data'=>'thirdparty:+Identifiants:Identifiants,identifiants,/listes/class/identifiants.class.php,getcountForThird:mylangfile@listes:getDolGlobalInt("LISTS_IDENTIFIERS_ENABLE") && $user->hasRight("listes", "identifiants", "read"):/listes/identifiants_list.php?socid=__ID__');
		$this->tabs[2] = array('data'=>'thirdparty:+Domiciliations:Domiciliations,domiciliations,/listes/class/domiciliations.class.php,getcountForThird:mylangfile@listes:getDolGlobalInt("LISTS_DOMICILIATIONS_ENABLE") && $user->hasRight("listes", "domiciliations", "read"):/listes/domiciliations_list.php?socid=__ID__');
		$this->tabs[3] = array('data'=>'thirdparty:+Logiciels:Logiciels,logiciels,/listes/class/logiciels.class.php,getcountForThird:mylangfile@listes:getDolGlobalInt("LISTS_SOFTWARES_ENABLE") && $user->hasRight("listes", "logiciels", "read"):/listes/logiciels_list.php?socid=__ID__');

		//TO DO
		// Tabs for ticket
		// $this->tabs[4] = array('data'=>'ticket:+Identifiants:Identifiants,identifiants,/listes/class/identifiants.class.php,getcountForThird:mylangfile@listes:getDolGlobalInt("LISTS_IDENTIFIERS_ENABLE") && $user->hasRight("listes", "identifiants", "read"):/listes/identifiants_list.php?ticketid=__ID__');
		// $this->tabs[5] = array('data'=>'ticket:+Domiciliations:Domiciliations,domiciliations,/listes/class/domiciliations.class.php,getcountForThird:mylangfile@listes:getDolGlobalInt("LISTS_DOMICILIATIONS_ENABLE") && $user->hasRight("listes", "domiciliations", "read"):/listes/domiciliations_list.php?ticketid=__ID__');
		// $this->tabs[6] = array('data'=>'ticket:+Logiciels:Logiciels,logiciels,/listes/class/logiciels.class.php,getcountForThird:mylangfile@listes:getDolGlobalInt("LISTS_SOFTWARES_ENABLE") && $user->hasRight("listes", "logiciels", "read"):/listes/logiciels_list.php?ticketid=__ID__');

		//Example:
		//$this->tabs[3] = array('data'=>'user:+Identifiants:Identifiants:mylangfile@gestmag:$user->rights->listes->read:/listes/identifiants_list.php?id=__ID__');
		//To add a new tab identified by code tabname1
		// $this->tabs[] = array('data'=>'objecttype:+tabname1:Title1:mylangfile@listes:$user->rights->listes->read:/listes/mynewtab1.php?id=__ID__');
		//To add another new tab identified by code tabname2. Label will be result of calling all substitution functions on 'Title2' key.
		// $this->tabs[] = array('data'=>'objecttype:+tabname2:SUBSTITUTION_Title2:mylangfile@listes:$user->rights->othermodule->read:/listes/mynewtab2.php?id=__ID__',
		//To remove an existing tab identified by code tabname
		// $this->tabs[] = array('data'=>'objecttype:-tabname:NU:conditiontoremove');
		//Where objecttype can be
		//
		//'contact'          to add a tab in contact view
		// 'categories_x'	  to add a tab in category view (replace 'x' by type of category (0=product, 1=supplier, 2=customer, 3=member)
		//'group'            to add a tab in group view
		// 'contract'         to add a tab in contract view
		//'invoice'          to add a tab in customer invoice view
		// 'intervention'     to add a tab in intervention view
		//'member'           to add a tab in fundation member view
		// 'invoice_supplier' to add a tab in supplier invoice view
		//'order'            to add a tab in customer order view
		// 'opensurveypoll'	  to add a tab in opensurvey poll view
		//'payment'		  to add a tab in payment view
		// 'order_supplier'   to add a tab in supplier order view
		//'product'          to add a tab in product view
		// 'payment_supplier' to add a tab in supplier payment view
		//'project'          to add a tab in project view
		// 'propal'           to add a tab in propal view
		//'thirdparty'       to add a tab in third party view
		// 'stock'            to add a tab in stock view
		//Dictionaries
		// 'user'             to add a tab in user view
		$this->dictionaries=array(
			//List of tables we want to see into dictonnary editor
			'langs'=>'listes@listes',
			//Label of tables
			'tabname'=>array("c_listes_domiciliations","c_listes_logiciels","c_listes_identifiants","c_listes_materiels"),
			//Request to select fields
			'tablib'=>array("list_domiciliation","list_logiciel","list_identifiant", "list_materiel"),
			//Sort order
			'tabsql'=>array('SELECT f.rowid as rowid, f.code, f.label, f.active FROM '.MAIN_DB_PREFIX.'c_listes_domiciliations as f','SELECT f.rowid as rowid, f.code, f.label, f.active FROM '.MAIN_DB_PREFIX.'c_listes_logiciels as f','SELECT f.rowid as rowid, f.code, f.label, f.doublon, f.mat_oblig, f.identifiant_nospace, f.default_password, f.link, f.default_port, f.active FROM '.MAIN_DB_PREFIX.'c_listes_identifiants as f','SELECT f.rowid as rowid, f.code, f.label, f.active FROM '.MAIN_DB_PREFIX.'c_listes_materiels as f'),
			//List of fields (result of select to show dictionary)
			'tabsqlsort'=>array("label ASC","label ASC","label ASC","label ASC"),
			'tabfield' => array(
				"code,label",
				"code,label",
				"code,label,doublon,mat_oblig,identifiant_nospace,default_password,link,default_port",
				"code,label",
			//List of fields (list of fields to edit a record)
			),
			//List of fields (list of fields for insert)
			'tabfieldvalue' => array("code,label","code,label","code,label,doublon,mat_oblig,identifiant_nospace,default_password,link,default_port","code,label"),
			//Name of columns with primary key (try to always name it 'rowid')
			'tabfieldinsert' => array("code,label","code,label","code,label,doublon,mat_oblig,identifiant_nospace,default_password,link,default_port","code,label"),
			//Condition to show each dictionary
			'tabrowid' => array("rowid","rowid","rowid","rowid"),
			//Tooltip for every fields of dictionaries: DO NOT PUT AN EMPTY ARRAY
			'tabcond' => array($conf->listes->enabled,$conf->listes->enabled,$conf->listes->enabled,$conf->listes->enabled),
			'tabhelp' => array(
				array('code'=>$langs->trans("code"), 'label' => $langs->trans("label"), 'active' => $langs->trans("active"),),
				array('code'=>$langs->trans("code"), 'label' => $langs->trans("label"), 'active' => $langs->trans("active"),),
				array('code'=>$langs->trans("code"), 'label' => $langs->trans("label"), 'active' => $langs->trans("active"), 'link' => $langs->trans("HelpLinkDitionarie"),),
				array('code'=>$langs->trans("code"), 'label' => $langs->trans("label"), 'active' => $langs->trans("active"),)
			),
		);

		/* Example:
		$this->dictionaries=array(
			//List of tables we want to see into dictonnary editor
			'langs'=>'mylangfile@listes',
			//Label of tables
			'tabname'=>array(MAIN_DB_PREFIX."table1",MAIN_DB_PREFIX."table2",MAIN_DB_PREFIX."table3"),
			//Request to select fields
			'tablib'=>array("Table1","Table2","Table3"),
			//Sort order
			'tabsql'=>array('SELECT f.rowid as rowid, f.code, f.label, f.active FROM '.MAIN_DB_PREFIX.'table1 as f','SELECT f.rowid as rowid, f.code, f.label, f.active FROM '.MAIN_DB_PREFIX.'table2 as f','SELECT f.rowid as rowid, f.code, f.label, f.active FROM '.MAIN_DB_PREFIX.'table3 as f'),
			//List of fields (result of select to show dictionary)
			'tabsqlsort'=>array("label ASC","label ASC","label ASC"),
			//List of fields (list of fields to edit a record)
			'tabfield'=>array("code,label","code,label","code,label"),
			//List of fields (list of fields for insert)
			'tabfieldvalue'=>array("code,label","code,label","code,label"),
			//Name of columns with primary key (try to always name it 'rowid')
			'tabfieldinsert'=>array("code,label","code,label","code,label"),
			//Condition to show each dictionary
			'tabrowid'=>array("rowid","rowid","rowid"),
			'tabcond'=>array($conf->listes->enabled,$conf->listes->enabled,$conf->listes->enabled)
		);
		//Boxes/Widgets
		*/
		// Add here list of php file(s) stored in listes/core/boxes that contains a class to show a widget.
		//0 => array(
		$this->boxes = array(
			//'note' => 'Widget provided by Listes',
			//      'file' => 'listeswidget1.php@listes',
			//),
			//      'enabledbydefaulton' => 'Home',
			//  ...
		//Cronjobs (List of cron jobs entries to add when module is enabled)
		);
		// unit_frequency must be 60 for minute, 3600 for hour, 86400 for day, 604800 for week
		$this->cronjobs = array(
			0 => array(
				'entity'=>0,
				'label' => 'CronSendSpareparts',
				'jobtype' => 'method',
				'class' => '/listes/class/spareparts.class.php',
				'objectname' => 'Spareparts',
				'method' => 'cronSendSpareparts',
				'parameters' => '',
				'comment' => 'CommentCronSendSpareparts',
				'frequency' => 3,
				'unitfrequency' => 86400,
				'status' => 0,
				'test' => '$conf->listes->enabled',
				'priority' => 50,
			 ),
		//Example: $this->cronjobs=array(
		);
		//1=>array('label'=>'My label', 'jobtype'=>'command', 'command'=>'', 'parameters'=>'param1, param2', 'comment'=>'Comment', 'frequency'=>1, 'unitfrequency'=>3600*24, 'status'=>0, 'test'=>'$conf->listes->enabled', 'priority'=>50)
		//    0=>array('label'=>'My label', 'jobtype'=>'method', 'class'=>'/dir/class/file.class.php', 'objectname'=>'MyClass', 'method'=>'myMethod', 'parameters'=>'param1, param2', 'comment'=>'Comment', 'frequency'=>2, 'unitfrequency'=>3600, 'status'=>0, 'test'=>'$conf->listes->enabled', 'priority'=>50),
		//Permissions provided by this module
		// );
		$this->rights = array();
		$r=0;
		//Object number for permissions
		$o=0;
		//Subnumber for permissions
		$s=1;

		// Add here entries to declare new permissions
		//Main permissions for objects deprecated
		/* BEGIN MODULEBUILDER PERMISSIONS */
		$this->rights[$r][0] = $this->numero . sprintf('%02d', ($o * 10) + $s);
		$this->rights[$r][1] = 'RightReadList';
		$this->rights[$r][4] = 'read';
		$this->rights[$r][5] = '';
		$r++;
		$s++;
		$this->rights[$r][0] = $this->numero . sprintf('%02d', ($o * 10) + $s);
		$this->rights[$r][1] = 'RightCreateUpdateList';
		$this->rights[$r][4] = 'write';
		$this->rights[$r][5] = '';
		$r++;
		$s++;
		$this->rights[$r][0] = $this->numero . sprintf('%02d', ($o * 10) + $s);
		$this->rights[$r][1] = 'RightDeleteList';
		$this->rights[$r][4] = 'delete';
		//End Main permissions for objects deprecated
		$this->rights[$r][5] = '';
		// Rights for Identifiants
		$r++;
		$o++;
		$s=1;
		$this->rights[$r][0] = $this->numero . sprintf('%02d', ($o * 10) + $s);
		$this->rights[$r][1] = 'RightReadListIdentifiants';
		$this->rights[$r][4] = 'identifiants';
		$this->rights[$r][5] = 'read';
		$r++;
		$s++;
		$this->rights[$r][0] = $this->numero . sprintf('%02d', ($o * 10) + $s);
		$this->rights[$r][1] = 'RightCreateUpdateListIdentifiants';
		$this->rights[$r][4] = 'identifiants';
		$this->rights[$r][5] = 'write';
		$r++;
		$s++;
		$this->rights[$r][0] = $this->numero . sprintf('%02d', ($o * 10) + $s);
		$this->rights[$r][1] = 'RightDeleteListIdentifiants';
		$this->rights[$r][4] = 'identifiants';
		//Rights for Domiciliations
		$this->rights[$r][5] = 'delete';
		$r++;
		$o++;
		$s=1;
		$this->rights[$r][0] = $this->numero . sprintf('%02d', ($o * 10) + $s);
		$this->rights[$r][1] = 'RightReadListDomiciliations';
		$this->rights[$r][4] = 'domiciliations';
		$this->rights[$r][5] = 'read';
		$r++;
		$s++;
		$this->rights[$r][0] = $this->numero . sprintf('%02d', ($o * 10) + $s);
		$this->rights[$r][1] = 'RightCreateUpdateListDomiciliations';
		$this->rights[$r][4] = 'domiciliations';
		$this->rights[$r][5] = 'write';
		$r++;
		$s++;
		$this->rights[$r][0] = $this->numero . sprintf('%02d', ($o * 10) + $s);
		$this->rights[$r][1] = 'RightDeleteListDomiciliations';
		$this->rights[$r][4] = 'domiciliations';
		//Rights for softwares
		$this->rights[$r][5] = 'delete';
		$r++;
		$o++;
		$s=1;
		$this->rights[$r][0] = $this->numero . sprintf('%02d', ($o * 10) + $s);
		$this->rights[$r][1] = 'RightReadListSoftwares';
		$this->rights[$r][4] = 'softwares';
		$this->rights[$r][5] = 'read';
		$r++;
		$s++;
		$this->rights[$r][0] = $this->numero . sprintf('%02d', ($o * 10) + $s);
		$this->rights[$r][1] = 'RightCreateUpdateListSoftwares';
		$this->rights[$r][4] = 'softwares';
		$this->rights[$r][5] = 'write';
		$r++;
		$s++;
		$this->rights[$r][0] = $this->numero . sprintf('%02d', ($o * 10) + $s);
		$this->rights[$r][1] = 'RightDeleteListSoftwares';
		$this->rights[$r][4] = 'softwares';
		//Rights for Spareparts
		$this->rights[$r][5] = 'delete';
		$r++;
		$o++;
		$s=1;
		$this->rights[$r][0] = $this->numero . sprintf('%02d', ($o * 10) + $s);
		$this->rights[$r][1] = 'RightReadListSpartparts';
		$this->rights[$r][4] = 'spareparts';
		$this->rights[$r][5] = 'read';
		$r++;
		$s++;
		$this->rights[$r][0] = $this->numero . sprintf('%02d', ($o * 10) + $s);
		$this->rights[$r][1] = 'RightReadAllListSpartparts';
		$this->rights[$r][4] = 'spareparts';
		$this->rights[$r][5] = 'readall';
		$r++;
		$s++;
		$this->rights[$r][0] = $this->numero . sprintf('%02d', ($o * 10) + $s);
		$this->rights[$r][1] = 'RightReadClosedListSpartparts';
		$this->rights[$r][4] = 'spareparts';
		$this->rights[$r][5] = 'readclosed';
		$r++;
		$s++;
		$this->rights[$r][0] = $this->numero . sprintf('%02d', ($o * 10) + $s);
		$this->rights[$r][1] = 'RightCreateUpdateListSpartparts';
		$this->rights[$r][4] = 'spareparts';
		$this->rights[$r][5] = 'write';
		$r++;
		$s++;
		$this->rights[$r][0] = $this->numero . sprintf('%02d', ($o * 10) + $s);
		$this->rights[$r][1] = 'RightDeleteListSpartparts';
		$this->rights[$r][4] = 'spareparts';
		$this->rights[$r][5] = 'delete';
		$r++;
		$s++;
		$this->rights[$r][0] = $this->numero . sprintf('%02d', ($o * 10) + $s);
		$this->rights[$r][1] = 'RightSendListSpartparts';
		$this->rights[$r][4] = 'spareparts';
		$this->rights[$r][5] = 'send';

		//Main menu entries to add
		/* END MODULEBUILDER PERMISSIONS */
		$this->menu = array();
		//Add here entries to declare new menus
		$r=0;
		/* BEGIN MODULEBUILDER TOPMENU */
		/*$this->menu[$r++]=array(
			//'' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'fk_menu'=>'',
			//This is a Top menu entry
			'type'=>'top',
			'titre'=>'Appel',
			'mainmenu'=>'appel',
			'leftmenu'=>'',
			'url'=>'/listes/appels_list.php',
			//Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'langs'=>'listes@listes',
			'position'=>1000+$r,
			//Define condition to show or hide menu entry. Use '$conf->listes->enabled' if entry must be visible if module is enabled.
			'enabled'=>'$conf->listes->enabled',
			//Use 'perms'=>'$user->rights->listes->level1->level2' if you want your menu with a permission rules
			'perms'=>'7',
			'target'=>'',
			//0=Menu for internal users, 1=external users, 2=both
			'user'=>0,
		);*/
		/* END MODULEBUILDER LEFTMENU LISTES */
		/* BEGIN MODULEBUILDER LEFTMENU MYOBJECT */
		$this->menu[$r++]=array(
			//'' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'fk_menu'=>'fk_mainmenu=ticket',
			//This is a Top menu entry
			'type'=>'left',
			'titre'=>'MenuListIdentifier',
			'mainmenu'=>'ticket',
			'leftmenu'=>'ListsIdentifiers',
			'prefix' =>img_picto('', 'fa-key', 'class="infobox-contrat paddingright pictofixedwidth em092"'),
			'url'=>'/listes/listesindex.php',
			//Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'langs'=>'listes@listes',
			'position'=>1100+$r,
			//Define condition to show or hide menu entry. Use '$conf->listes->enabled' if entry must be visible if module is enabled.
			'enabled'=>'getDolGlobalInt("LISTS_IDENTIFIERS_ENABLE")',
			//Use 'perms'=>'$user->rights->listes->level1->level2' if you want your menu with a permission rules
			'perms'=>'$user->hasRight("listes", "identifiants", "read")',
			'target'=>'',
			//0=Menu for internal users, 1=external users, 2=both
			'user'=>0,);
		$this->menu[$r++]=array(
			//'' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'fk_menu'=>'fk_mainmenu=ticket,fk_leftmenu=ListsIdentifiers',
			//This is a Left menu entry
			'type'=>'left',
			'titre'=>'New',
			'mainmenu'=>'ticket',
			'leftmenu'=>'',
			'url'=>'/listes/identifiants_card.php?action=create',
			//Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'langs'=>'listes@listes',
			'position'=>1100+$r,
			//Define condition to show or hide menu entry. Use '$conf->listes->enabled' if entry must be visible if module is enabled. Use '$leftmenu==\'system\'' to show if leftmenu system is selected.
			'enabled'=>'getDolGlobalInt("LISTS_IDENTIFIERS_ENABLE")',
			//Use 'perms'=>'$user->rights->listes->level1->level2' if you want your menu with a permission rules
			'perms'=>'$user->hasRight("listes", "identifiants", "write")',
			'target'=>'',
			//0=Menu for internal users, 1=external users, 2=both
			'user'=>0);
		$this->menu[$r++]=array(
			//'' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'fk_menu'=>'fk_mainmenu=ticket,fk_leftmenu=ListsIdentifiers',
			//This is a Left menu entry
			'type'=>'left',
			'titre'=>'List',
			'mainmenu'=>'ticket',
			'leftmenu'=>'',
			'url'=>'/listes/identifiants_list.php',
			//Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'langs'=>'listes@listes',
			'position'=>1100+$r,
			//Define condition to show or hide menu entry. Use '$conf->listes->enabled' if entry must be visible if module is enabled. Use '$leftmenu==\'system\'' to show if leftmenu system is selected.
			'enabled'=>'getDolGlobalInt("LISTS_IDENTIFIERS_ENABLE")',
			//Use 'perms'=>'$user->rights->listes->level1->level2' if you want your menu with a permission rules
			'perms'=>'$user->hasRight("listes", "identifiants", "read")',
			'target'=>'',
			//0=Menu for internal users, 1=external users, 2=both
			'user'=>0);
		$this->menu[$r++]=array(
			//'' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'fk_menu'=>'fk_mainmenu=ticket',
			//This is a Top menu entry
			'type'=>'left',
			'titre'=>'MenuListDomiciliation',
			'mainmenu'=>'ticket',
			'leftmenu'=>'ListsDomiciliation',
			'prefix' =>img_picto('', 'fa-credit-card', 'class="infobox-contrat paddingright pictofixedwidth em092"'),
			'url'=>'/listes/listesindex.php',
			//Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'langs'=>'listes@listes',
			'position'=>1100+$r,
			//Define condition to show or hide menu entry. Use '$conf->listes->enabled' if entry must be visible if module is enabled.
			'enabled'=>'getDolGlobalInt("LISTS_DOMICILIATIONS_ENABLE")',
			//Use 'perms'=>'$user->rights->listes->level1->level2' if you want your menu with a permission rules
			'perms'=>'$user->hasRight("listes", "domiciliations", "read")',
			'target'=>'',
			//0=Menu for internal users, 1=external users, 2=both
			'user'=>0,);
		$this->menu[$r++]=array(
			//'' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'fk_menu'=>'fk_mainmenu=ticket,fk_leftmenu=ListsDomiciliation',
			//This is a Left menu entry
			'type'=>'left',
			'titre'=>'New',
			'mainmenu'=>'ticket',
			'leftmenu'=>'',
			'url'=>'/listes/domiciliations_card.php?action=create',
			//Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'langs'=>'listes@listes',
			'position'=>1100+$r,
			//Define condition to show or hide menu entry. Use '$conf->gestmag->enabled' if entry must be visible if module is enabled. Use '$leftmenu==\'system\'' to show if leftmenu system is selected.
			'enabled'=>'getDolGlobalInt("LISTS_DOMICILIATIONS_ENABLE")',
			//Use 'perms'=>'$user->rights->gestmag->level1->level2' if you want your menu with a permission rules
			'perms'=>'$user->hasRight("listes", "domiciliations", "write")',
			'target'=>'',
			'user'=>0);
		$this->menu[$r++]=array(
			//'' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'fk_menu'=>'fk_mainmenu=ticket,fk_leftmenu=ListsDomiciliation',
			//This is a Left menu entry
			'type'=>'left',
			'titre'=>'List',
			'mainmenu'=>'ticket',
			'leftmenu'=>'',
			'url'=>'/listes/domiciliations_list.php',
			//Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'langs'=>'listes@listes',
			'position'=>1100+$r,
			//Define condition to show or hide menu entry. Use '$conf->gestmag->enabled' if entry must be visible if module is enabled. Use '$leftmenu==\'system\'' to show if leftmenu system is selected.
			'enabled'=>'getDolGlobalInt("LISTS_DOMICILIATIONS_ENABLE")',
			//Use 'perms'=>'$user->rights->gestmag->level1->level2' if you want your menu with a permission rules
			'perms'=>'$user->hasRight("listes", "domiciliations", "read")',
			'target'=>'',
			//0=Menu for internal users, 1=external users, 2=both
			'user'=>0);
		$this->menu[$r++]=array(
			//'' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'fk_menu'=>'fk_mainmenu=ticket',
			//This is a Top menu entry
			'type'=>'left',
			'titre'=>'MenuListSoftware',
			'mainmenu'=>'ticket',
			'leftmenu'=>'ListsSoftware',
			'prefix' =>img_picto('', 'fa-compact-disc', 'class="infobox-contrat paddingright pictofixedwidth em092"'),
			'url'=>'/listes/listesindex.php',
			//Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'langs'=>'listes@listes',
			'position'=>1100+$r,
			//Define condition to show or hide menu entry. Use '$conf->listes->enabled' if entry must be visible if module is enabled.
			'enabled'=>'getDolGlobalInt("LISTS_SOFTWARES_ENABLE")',
			//Use 'perms'=>'$user->rights->listes->level1->level2' if you want your menu with a permission rules
			'perms'=>'$user->hasRight("listes", "logiciels", "read")',
			'target'=>'',
			//0=Menu for internal users, 1=external users, 2=both
			'user'=>0,);
		$this->menu[$r++]=array(
			//'' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'fk_menu'=>'fk_mainmenu=ticket,fk_leftmenu=ListsSoftware',
			//This is a Left menu entry
			'type'=>'left',
			'titre'=>'New',
			'mainmenu'=>'ticket',
			'leftmenu'=>'',
			'url'=>'/listes/logiciels_card.php?action=create',
			//Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'langs'=>'listes@listes',
			'position'=>1100+$r,
			//Define condition to show or hide menu entry. Use '$conf->listes->enabled' if entry must be visible if module is enabled. Use '$leftmenu==\'system\'' to show if leftmenu system is selected.
			'enabled'=>'getDolGlobalInt("LISTS_SOFTWARES_ENABLE")',
			//Use 'perms'=>'$user->rights->gestmag->level1->level2' if you want your menu with a permission rules
			'perms'=>'$user->hasRight("listes", "logiciels", "write")',
			'target'=>'',
			'user'=>0);
		$this->menu[$r++]=array(
			//'' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'fk_menu'=>'fk_mainmenu=ticket,fk_leftmenu=ListsSoftware',
			//This is a Left menu entry
			'type'=>'left',
			'titre'=>'List',
			'mainmenu'=>'ticket',
			'leftmenu'=>'',
			'url'=>'/listes/logiciels_list.php',
			//Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'langs'=>'listes@listes',
			'position'=>1100+$r,
			//Define condition to show or hide menu entry. Use '$conf->listes->enabled' if entry must be visible if module is enabled. Use '$leftmenu==\'system\'' to show if leftmenu system is selected.
			'enabled'=>'getDolGlobalInt("LISTS_SOFTWARES_ENABLE")',
			//Use 'perms'=>'$user->rights->gestmag->level1->level2' if you want your menu with a permission rules
			'perms'=>'$user->hasRight("listes", "logiciels", "read")',
			'target'=>'',
			//0=Menu for internal users, 1=external users, 2=both
			'user'=>0);
		$this->menu[$r++]=array(
			//'' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'fk_menu'=>'fk_mainmenu=ticket',
			//This is a Top menu entry
			'type'=>'left',
			'titre'=>'MenuListSpareparts',
			'mainmenu'=>'ticket',
			'leftmenu'=>'ListsSpareparts',
			'prefix' =>img_picto('', 'fa-hammer', 'class="infobox-contrat paddingright pictofixedwidth em092"'),
			'url'=>'/listes/listesindex.php',
			//Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'langs'=>'listes@listes',
			'position'=>1100+$r,
			//Define condition to show or hide menu entry. Use '$conf->listes->enabled' if entry must be visible if module is enabled.
			'enabled'=>'getDolGlobalInt("LISTS_SPAREPARTS_ENABLE")',
			//Use 'perms'=>'$user->rights->listes->level1->level2' if you want your menu with a permission rules
			'perms'=>'$user->hasRight("listes", "spareparts", "read")',
			'target'=>'',
			//0=Menu for internal users, 1=external users, 2=both
			'user'=>0,);
		$this->menu[$r++]=array(
			//'' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'fk_menu'=>'fk_mainmenu=ticket,fk_leftmenu=ListsSpareparts',
			//This is a Left menu entry
			'type'=>'left',
			'titre'=>'New',
			'mainmenu'=>'ticket',
			'leftmenu'=>'',
			'url'=>'/listes/spareparts_card.php?action=create',
			//Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'langs'=>'listes@listes',
			'position'=>1100+$r,
			//Define condition to show or hide menu entry. Use '$conf->listes->enabled' if entry must be visible if module is enabled. Use '$leftmenu==\'system\'' to show if leftmenu system is selected.
			'enabled'=>'getDolGlobalInt("LISTS_SPAREPARTS_ENABLE")',
			//Use 'perms'=>'$user->rights->listes->level1->level2' if you want your menu with a permission rules
			'perms'=>'$user->hasRight("listes", "spareparts", "write")',
			'target'=>'',
			'user'=>0);
		$this->menu[$r++]=array(
			//'' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'fk_menu'=>'fk_mainmenu=ticket,fk_leftmenu=ListsSpareparts',
			//This is a Left menu entry
			'type'=>'left',
			'titre'=>'List',
			'mainmenu'=>'ticket',
			'leftmenu'=>'',
			'url'=>'/listes/spareparts_list.php',
			//Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'langs'=>'listes@listes',
			'position'=>1100+$r,
			//Define condition to show or hide menu entry. Use '$conf->listes->enabled' if entry must be visible if module is enabled. Use '$leftmenu==\'system\'' to show if leftmenu system is selected.
			'enabled'=>'getDolGlobalInt("LISTS_SPAREPARTS_ENABLE")',
			//Use 'perms'=>'$user->rights->listes->level1->level2' if you want your menu with a permission rules
			'perms'=>'$user->hasRight("listes", "spareparts", "read")',
			'target'=>'',
			//0=Menu for internal users, 1=external users, 2=both
			'user'=>0);
		//Exports profiles provided by this module
		/* END MODULEBUILDER LEFTMENU MYOBJECT */
		$r=1;
		/* BEGIN MODULEBUILDER EXPORT IDENTIFIERS */
		/*
		$langs->load("listes@listes");
		$this->export_code[$r]=$this->rights_class.'_'.$r;
		//Translation key (used only if key ExportDataset_xxx_z not found)
		$this->export_label[$r]='IdentifiantsLines';
		$this->export_icon[$r]='identifiants@listes';
		$keyforclass = 'Identifiants'; $keyforclassfile='/mymobule/class/identifiants.class.php'; $keyforelement='identifiants';
		include DOL_DOCUMENT_ROOT.'/core/commonfieldsinexport.inc.php';
		$keyforselect='identifiants'; $keyforaliasextra='extra'; $keyforelement='identifiants';
		// To force activation of one or several fields when selecting dependent fields
		//$this->export_dependencies_array[$r]=array('mysubobject'=>'ts.rowid', 't.myfield'=>array('t.myfield2','t.myfield3'));
		include DOL_DOCUMENT_ROOT.'/core/extrafieldsinexport.inc.php';
		$this->export_sql_start[$r]='SELECT DISTINCT ';
		$this->export_sql_end[$r]  =' FROM '.MAIN_DB_PREFIX.'identifiants as t';
		$this->export_sql_end[$r] .=' WHERE 1 = 1';
		$this->export_sql_end[$r] .=' AND t.entity IN ('.getEntity('identifiants').')';
		$r++; */
		//Imports profiles provided by this module
		/* END MODULEBUILDER EXPORT IDENTIFIERS */
		$r=1;
		/* BEGIN MODULEBUILDER IMPORT IDENTIFIERS */
		/*
		 $langs->load("listes@listes");
		 $this->export_code[$r]=$this->rights_class.'_'.$r;
		 //Translation key (used only if key ExportDataset_xxx_z not found)
		 $this->export_label[$r]='IdentifiantsLines';
		 $this->export_icon[$r]='identifiants@listes';
		 $keyforclass = 'Identifiants'; $keyforclassfile='/mymobule/class/identifiants.class.php'; $keyforelement='identifiants';
		 include DOL_DOCUMENT_ROOT.'/core/commonfieldsinexport.inc.php';
		 $keyforselect='identifiants'; $keyforaliasextra='extra'; $keyforelement='identifiants';
			// To force activation of one or several fields when selecting dependent fields
			//$this->export_dependencies_array[$r]=array('mysubobject'=>'ts.rowid', 't.myfield'=>array('t.myfield2','t.myfield3'));
		 include DOL_DOCUMENT_ROOT.'/core/extrafieldsinexport.inc.php';
		 $this->export_sql_start[$r]='SELECT DISTINCT ';
		 $this->export_sql_end[$r]  =' FROM '.MAIN_DB_PREFIX.'identifiants as t';
		 $this->export_sql_end[$r] .=' WHERE 1 = 1';
		 $this->export_sql_end[$r] .=' AND t.entity IN ('.getEntity('identifiants').')';
		 $r++; */
		/* END MODULEBUILDER IMPORT IDENTIFIERS */
	}

	/**
	 *  Function called when module is enabled.
	 *  The init function add constants, boxes, permissions and menus (defined in constructor) into Dolibarr database.
	 *  It also creates data directories
	 *
	 *  @param      string  $options    Options when enabling module ('', 'noboxes')
	 *  @return     int             	1 if OK, 0 if KO
	 */
	public function init($options = '')
	{
		$result=$this->_load_tables('/listes/sql/');
		//Do not activate module if error 'not allowed' returned when loading module SQL queries (the _load_table run sql with run_sql with the error allowed parameter set to 'default')
		if ($result < 0) return -1;

		//include_once DOL_DOCUMENT_ROOT.'/core/class/extrafields.class.php';
		// Create extrafields during init
		//$result1=$extrafields->addExtraField('myattr1', "New Attr 1 label", 'boolean', 1,  3, 'thirdparty',   0, 0, '', '', 1, '', 0, 0, '', '', 'listes@listes', '$conf->listes->enabled');
		//$extrafields = new ExtraFields($this->db);
		//$result3=$extrafields->addExtraField('myattr3', "New Attr 3 label", 'varchar', 1, 10, 'bank_account', 0, 0, '', '', 1, '', 0, 0, '', '', 'listes@listes', '$conf->listes->enabled');
		//$result2=$extrafields->addExtraField('myattr2', "New Attr 2 label", 'varchar', 1, 10, 'project',      0, 0, '', '', 1, '', 0, 0, '', '', 'listes@listes', '$conf->listes->enabled');
		//$result5=$extrafields->addExtraField('myattr5', "New Attr 5 label", 'text',    1, 10, 'user',         0, 0, '', '', 1, '', 0, 0, '', '', 'listes@listes', '$conf->listes->enabled');
		//$result4=$extrafields->addExtraField('myattr4', "New Attr 4 label", 'select',  1,  3, 'thirdparty',   0, 1, '', array('options'=>array('code1'=>'Val1','code2'=>'Val2','code3'=>'Val3')), 1,'', 0, 0, '', '', 'listes@listes', '$conf->listes->enabled');

		$sql = array();
		return $this->_init($sql, $options);
	}

	/**
	 *  Function called when module is disabled.
	 *  Remove from database constants, boxes and permissions from Dolibarr database.
	 *  Data directories are not deleted
	 *
	 *  @param      string	$options    Options when enabling module ('', 'noboxes')
	 *  @return     int                 1 if OK, 0 if KO
	 */
	public function remove($options = '')
	{
		$sql = array();
		return $this->_remove($sql, $options);
	}
}
