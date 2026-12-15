<?php
/* Copyright (C) 2017       Laurent Destailleur      	<eldy@users.sourceforge.net>
 * Copyright (C) 2023-2024  Frédéric France          	<frederic.france@free.fr>
 * Copyright (C) 2024		MDW                      	<mdeweerd@users.noreply.github.com>
 * Copyright (C) 2020-2025	Anthony Berton				<anthony.berton@bb2a.fr>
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
 * \file        class/spareparts.class.php
 * \ingroup     listes
 * \brief       This file is a CRUD class file for spareparts (Create/Read/Update/Delete)
 //Put here all includes required by your class file
 */
//require_once DOL_DOCUMENT_ROOT . '/product/class/product.class.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/commonobject.class.php';

/**
 * Class for spareparts
 */
class spareparts extends CommonObject
{
	/**
	 * @var string 	ID of module.
	 */
	public $module = 'listes';

	/**
	 * @var string 	ID to identify managed object.
	 */
	public $element = 'spareparts';

	/**
	 * @var string 	Name of table without prefix where object is stored. This is also the key used for extrafields management (so extrafields know the link to the parent table).
	 */
	public $table_element = 'listes_spareparts';

	/**
	 * @var string 	If permission must be checkec with hasRight('listes', 'read') and not hasright('mymodyle', 'spareparts', 'read'), you can uncomment this line
	 //public $element_for_permission = 'listes';
	 */

	/**
	 * @var string 	String with name of icon for spareparts. Must be a 'fa-xxx' fontawesome code (or 'fa-xxx_fa_color_size') or 'spareparts@listes' if picto is file 'img/object_spareparts.png'.
	 */
	public $picto = 'fa-hammer';


	const STATUS_DRAFT = 0;
	const STATUS_VALIDATED = 1;
	const STATUS_INORDER = 2;
	const STATUS_AVIABLE = 3;
	const STATUS_UNAVIABLE = 4;
	const STATUS_SHIPPING = 5;
	const STATUS_RECEIVED = 6;
	const STATUS_CLOSED = 8;
	const STATUS_CANCELED = 9;

	/**
	 *  'type' field format:
	 *  	'integer', 'integer:ObjectClass:PathToClass[:AddCreateButtonOrNot[:Filter[:Sortfield]]]',
	 *  	'select' (list of values are in 'options'. for integer list of values are in 'arrayofkeyval'),
	 *  	'sellist:TableName:LabelFieldName[:KeyFieldName[:KeyFieldParent[:Filter[:CategoryIdType[:CategoryIdList[:SortField]]]]]]',
	 *  	'chkbxlst:...',
	 *  	'varchar(x)',
	 *  	'text', 'text:none', 'html',
	 *   	'double(24,8)', 'real', 'price', 'stock',
	 *  	'date', 'datetime', 'timestamp', 'duration',
	 *  	'boolean', 'checkbox', 'radio', 'array',
	 *  	'mail', 'phone', 'url', 'password', 'ip'
	 *		Note: Filter must be a Dolibarr Universal Filter syntax string. Example: "(t.ref:like:'SO-%') or (t.date_creation:<:'20160101') or (t.status:!=:0) or (t.nature:is:NULL)"
	 *  'label' the translation key.
	 *  'alias' the alias used into some old hard coded SQL requests
	 *  'picto' is code of a picto to show before value in forms
	 *  'enabled' is a condition when the field must be managed (Example: 1 or 'getDolGlobalInt("MY_SETUP_PARAM")' or 'isModEnabled("multicurrency")' ...)
	 *  'position' is the sort order of field.
	 *  'notnull' is set to 1 if not null in database. Set to -1 if we must set data to null if empty ('' or 0).
	 *  'visible' says if field is visible in list (Examples: 0=Not visible, 1=Visible on list and create/update/view forms, 2=Visible on list only, 3=Visible on create/update/view form only (not list), 4=Visible on list and update/view form only (not create). 5=Visible on list and view only (not create/not update). Using a negative value means field is not shown by default on list but can be selected for viewing)
	 *  'noteditable' says if field is not editable (1 or 0)
	 *  'alwayseditable' says if field can be modified also when status is not draft ('1' or '0')
	 *  'default' is a default value for creation (can still be overwrote by the Setup of Default Values if field is editable in creation form). Note: If default is set to '(PROV)' and field is 'ref', the default value will be set to '(PROVid)' where id is rowid when a new record is created.
	 *  'index' if we want an index in database.
	 *  'foreignkey'=>'tablename.field' if the field is a foreign key (it is recommended to name the field fk_...).
	 *  'searchall' is 1 if we want to search in this field when making a search from the quick search button.
	 *  'isameasure' must be set to 1 or 2 if field can be used for measure. Field type must be summable like integer or double(24,8). Use 1 in most cases, or 2 if you don't want to see the column total into list (for example for percentage)
	 *  'css' and 'cssview' and 'csslist' is the CSS style to use on field. 'css' is used in creation and update. 'cssview' is used in view mode. 'csslist' is used for columns in lists. For example: 'css'=>'minwidth300 maxwidth500 widthcentpercentminusx', 'cssview'=>'wordbreak', 'csslist'=>'tdoverflowmax200'
	 *  'help' and 'helplist' is a 'TranslationString' to use to show a tooltip on field. You can also use 'TranslationString:keyfortooltiponlick' for a tooltip on click.
	 *  'showoncombobox' if value of the field must be visible into the label of the combobox that list record
	 *  'disabled' is 1 if we want to have the field locked by a 'disabled' attribute. In most cases, this is never set into the definition of $fields into class, but is set dynamically by some part of code.
	 *  'arrayofkeyval' to set a list of values if type is a list of predefined values. For example: array("0"=>"Draft","1"=>"Active","-1"=>"Cancel"). Note that type can be 'integer' or 'varchar'
	 *  'autofocusoncreate' to have field having the focus on a create form. Only 1 field should have this property set to 1.
	 *  'comment' is not used. You can store here any text of your choice. It is not used by application.
	 *	'validate' is 1 if you need to validate the field with $this->validateField(). Need MAIN_ACTIVATE_VALIDATION_RESULT.
	 *  'copytoclipboard' is 1 or 2 to allow to add a picto to copy value into clipboard (1=picto after label, 2=picto after value)
	 *
	 *  Note: To have value dynamic, you can set value to 0 in definition and edit the value on the fly into the constructor.
	 //BEGIN MODULEBUILDER PROPERTIES
	 */
	/**
	 * @var array  Array with all fields and their property. Do not use it as a static var. It may be modified by constructor.
	 */
	public $fields=array(
		"rowid" => array("type"=>"integer", "label"=>"TechnicalID", "enabled"=>"1", 'position'=>1, 'notnull'=>1, "visible"=>"0", "noteditable"=>"1", "index"=>"1", "css"=>"left", "comment"=>"Id"),
		'entity' => array('type' => 'integer', 'label' => 'entity', 'enabled' => 1, 'visible' => 0, 'default' => '1', 'notnull' => 1, 'index' => 1, 'position' => 15),
		"ref" => array("type"=>"varchar(128)", "label"=>"Ref", "picto"=>"reff", "enabled"=>"1", 'position'=>20, 'notnull'=>1, "visible"=>"2", 'default' => '', "index"=>"1", "searchall"=>"1", "showoncombobox"=>"1", "validate"=>"1", "comment"=>"Reference of object"),
		"fk_sparepartproduct" => array("type"=>"integer:product:product/class/product.class.php:fk_sparepartproduc:((fk_product_type:=:0) AND (entity:IN:__SHARED_ENTITIES__))", "label"=>"Sparepart", "picto"=>"product", "enabled"=>"isModEnabled('product')", 'position'=>30, 'notnull'=>-1, "visible"=>"1", "index"=>"1", "css"=>"maxwidth500 widthcentpercentminusxx", "csslist"=>"tdoverflowmax150", "help"=>"Product",),
		"fk_supplier" => array("type"=>"integer:Societe:societe/class/societe.class.php:1:((status:=:1) AND (entity:IN:__SHARED_ENTITIES__) AND (fournisseur:=:1))", "label"=>"Supplier", "picto"=>"supplier", "enabled"=>"isModEnabled('societe')", 'position'=>39, 'notnull'=>1, "visible"=>"1", "index"=>"1", "css"=>"maxwidth500 widthcentpercentminusxx", "csslist"=>"tdoverflowmax150", "validate"=>"1",),
		"ref_supplier" => array("type"=>"varchar(128)", "label"=>"RefSupp", "picto"=>"ref", "enabled"=>"1", 'position'=>40, 'notnull'=>0, "visible"=>"1", "alwayseditable"=>"0", "searchall"=>"1", "css"=>"minwidth300", "cssview"=>"wordbreak", "help"=>"HelpRefSupp", "showoncombobox"=>"2", "validate"=>"1",),
		"label" => array("type"=>"varchar(255)", "label"=>"Label", "picto"=>"label", "enabled"=>"1", 'position'=>40, 'notnull'=>0, "visible"=>"1", "alwayseditable"=>"0", "searchall"=>"1", "css"=>"minwidth300", "cssview"=>"wordbreak", "showoncombobox"=>"2", "validate"=>"1",),
		"description" => array("type"=>"html", "label"=>"Description", "enabled"=>"1", 'position'=>50, 'notnull'=>0, "visible"=>"3", "validate"=>"1",),
		"qty" => array("type"=>"real", "label"=>"Qty", "picto"=>"qty", "enabled"=>"1", 'position'=>60, 'notnull'=>1, "visible"=>"1", 'default' => '1', "isameasure"=>"1", "css"=>"maxwidth75imp", "validate"=>"1",),
		"qty_delivry" => array("type"=>"real", "label"=>"QtyDelivry", "picto"=>"qty", "enabled"=>"1", 'position'=>61, 'notnull'=>0, "visible"=>"1", "listeditable"=>"1", 'default' => '', "isameasure"=>"1", "css"=>"editval_numeric qtydelivry maxwidth75imp", "validate"=>"1",),
		"qty_total" => array("type"=>"real", "label"=>"QtyTotal", "picto"=>"qty", "enabled"=>"1", 'position'=>62, 'notnull'=>0, "visible"=>"1", "noteditable"=>"1", 'default' => '', "isameasure"=>"1", "css"=>"maxwidth75imp", "validate"=>"1",),
		"fk_warehouse" => array("type"=>"integer:entrepot:\product\stock\class_entrepot.class.php:0:((statut:=:1))", "label"=>"Warehouse", "picto"=>"stock", "enabled"=>"isModEnabled('stock')", 'position'=>100, 'notnull'=>1, "visible"=>"1", "index"=>"1", "css"=>"maxwidth500 widthcentpercentminusxx", "csslist"=>"tdoverflowmax150", "help"=>"HelpWarehouse",),
		"fk_soc" => array("type"=>"integer:Societe:societe/class/societe.class.php:1:((status:=:1) AND (entity:IN:__SHARED_ENTITIES__))", "label"=>"ThirdParty", "picto"=>"company", "enabled"=>"1", 'position'=>50, 'notnull'=>0, "visible"=>"-1", "alwayseditable"=>0, "index"=>"1", "css"=>"maxwidth500 widthcentpercentminusxx", "csslist"=>"tdoverflowmax150", "help"=>"Help_linkToOrganization", "validate"=>"1",),
		"fk_product" => array("type"=>"integer:product:product/class/product.class.php:1:((fk_product_type:=:0) AND (entity:IN:__SHARED_ENTITIES__))", "label"=>"RelatedProduct", "picto"=>"product", "enabled"=>"isModEnabled('product')", 'position'=>151, 'notnull'=>-1, "visible"=>"1", "index"=>"1", "css"=>"maxwidth500 widthcentpercentminusxx", "csslist"=>"tdoverflowmax150", "help"=>"HelpRelatedProduct",),
		"product_AssetNumber" => array("type"=>"varchar(255)", "label"=>"AssetNumber", "picto"=>"barcode", "enabled"=>"1", 'position'=>152, 'notnull'=>0, "visible"=>"1", "alwayseditable"=>"0", "searchall"=>"1", "css"=>"minwidth300", "cssview"=>"wordbreak", "showoncombobox"=>"2", "help"=>"HelpRelatedProductAssetNumber", "validate"=>"1",),
		"emergency" => array("type"=>"boolean", "label"=>"Emergency", "picto"=>"warning", "enabled"=>"1", 'position'=>152, 'notnull'=>-1, "visible"=>"1", "index"=>"1", "css"=>"", "csslist"=>"", "help"=>"HelpEmergency",),
		"note_public" => array("type"=>"html", "label"=>"NotePublic", "enabled"=>"1", 'position'=>61, 'notnull'=>0, "visible"=>"0", "cssview"=>"wordbreak", "validate"=>"1",),
		"note_private" => array("type"=>"html", "label"=>"NotePrivate", "enabled"=>"1", 'position'=>62, 'notnull'=>0, "visible"=>"0", "cssview"=>"wordbreak", "validate"=>"1",),
		"date_creation" => array("type"=>"datetime", "label"=>"DateCreation", "enabled"=>"1", 'position'=>500, 'notnull'=>1, "visible"=>"-2",),
		"tms" => array("type"=>"timestamp", "label"=>"DateModification", "enabled"=>"1", 'position'=>501, 'notnull'=>0, "visible"=>"-2",),
		"fk_user_creat" => array("type"=>"integer:User:user/class/user.class.php", "label"=>"UserAuthor", "picto"=>"user", "enabled"=>"1", 'position'=>510, 'notnull'=>1, "visible"=>"-2", "csslist"=>"tdoverflowmax150",),
		"fk_user_modif" => array("type"=>"integer:User:user/class/user.class.php", "label"=>"UserModif", "picto"=>"user", "enabled"=>"1", 'position'=>511, 'notnull'=>-1, "visible"=>"-2", "csslist"=>"tdoverflowmax150",),
		"last_main_doc" => array("type"=>"varchar(255)", "label"=>"LastMainDoc", "enabled"=>"1", 'position'=>600, 'notnull'=>0, "visible"=>"0",),
		"import_key" => array("type"=>"varchar(14)", "label"=>"ImportId", "enabled"=>"1", 'position'=>1000, 'notnull'=>-1, "visible"=>"-2",),
		"model_pdf" => array("type"=>"varchar(255)", "label"=>"Model pdf", "enabled"=>"1", 'position'=>1010, 'notnull'=>-1, "visible"=>"0",),
		"status" => array("type"=>"integer", "label"=>"Status", "picto"=>"status", "enabled"=>"1", 'position'=>2000, 'notnull'=>1, "visible"=>"2", "index"=>"1", "arrayofkeyval"=>array("0" => "Brouillon", "1" => "Valid&eacute;", "2" => "InOrder", "3" => "Aviable", "4" => "UnAviable", "5" => "Shipping", "6" => "Received", "8" => "Closed", "9" => "Annul&eacute;"), "validate"=>"1",),
	);
	public $rowid;
	public $ref;
	public $fk_sparepartproduct;
	public $ref_supp;
	public $label;
	public $qty;
	public $description;
	public $warehouse;
	public $fk_soc;
	public $fk_product;
	public $note_public;
	public $note_private;
	public $date_creation;
	public $tms;
	public $fk_user_creat;
	public $fk_user_modif;
	public $last_main_doc;
	public $import_key;
	public $model_pdf;
	//END MODULEBUILDER PROPERTIES
	public $status;


	///**
	// If this object has a subtable with lines
	//*/
	//  * @var string    Name of subtable line
	///**
	// public $table_element_line = 'listes_sparepartsline';
	//*/
	//  * @var string    Field with ID of parent key if this object has a parent
	///**
	// public $fk_element = 'fk_spareparts';
	//*/
	//  * @var string    Name of subtable class that manage subtable lines
	///**
	// public $class_element_line = 'sparepartsline';
	//*/
	//  * @var array	List of child tables. To test if we can delete object.
	///**
	// protected $childtables = array('mychildtable' => array('name'=>'spareparts', 'fk_element'=>'fk_spareparts'));
	//*               If name matches '@ClassNAme:FilePathClass;ParentFkFieldName' it will
	//  * @var array    List of child tables. To know object to delete on cascade.
	//*/
	//  *               call method deleteByParentField(parentId, ParentFkFieldName) to fetch and delete child object
	///**
	// protected $childtablesoncascade = array('listes_sparepartsdet');
	//*/
	//  * @var sparepartsLine[]     Array of subtable lines
	// public $lines = array();



	/**
	 * Constructor
	 *
	 * @param DoliDB $db Database handler
	 */
	public function __construct(DoliDB $db)
	{
		global $langs, $user;

		$this->db = $db;
		$this->ismultientitymanaged = 0;
		$this->isextrafieldmanaged = 1;

		if (!getDolGlobalInt('MAIN_SHOW_TECHNICAL_ID') && isset($this->fields['rowid']) && !empty($this->fields['ref'])) {
			$this->fields['rowid']['visible'] = 0;
		}
		if (!isModEnabled('multicompany') && isset($this->fields['entity'])) {
			$this->fields['entity']['enabled'] = 0;
		}

		//$status = $this->fields['status']['arrayofkeyval'];
		if (!$user->hasRight('listes', 'spareparts', 'readclosed')) {
			//$this->fields['status']['arrayofkeyval'] = $status;
			unset($this->fields['status']['arrayofkeyval'][self::STATUS_CLOSED]);
			//Example to show how to set values of fields definition dynamically
		}
		/*if ($user->hasRight('listes', 'spareparts', 'read')) {
			$this->fields['myfield']['visible'] = 1;
			$this->fields['myfield']['noteditable'] = 0;
		//Unset fields that are disabled
		}*/
		foreach ($this->fields as $key => $val) {
			if (isset($val['enabled']) && empty($val['enabled'])) {
				unset($this->fields[$key]);
			}
			//Translate some data of arrayofkeyval
		}
		if (is_object($langs)) {
			foreach ($this->fields as $key => $val) {
				if (!empty($val['arrayofkeyval']) && is_array($val['arrayofkeyval'])) {
					foreach ($val['arrayofkeyval'] as $key2 => $val2) {
						$this->fields[$key]['arrayofkeyval'][$key2] = $langs->trans($val2);
					}
				}
			}
		}
	}

	/**
	 * Create object into database
	 *
	 * @param  User $user      User that creates
	 * @param  int 	$notrigger 0=launch triggers after, 1=disable triggers
	 * @return int             Return integer <0 if KO, Id of created object if OK
	 */
	public function create(User $user, $notrigger = 0)
	{
		global $db, $langs;

		$this->ref = $this->getNextNumRef();
		if (empty($this->emergency)) {
			$this->emergency = null;
		}

		$this->qty_total = $this->qty;
		if (!empty($this->qty_delivry)) {
			$this->qty_total = $this->qty - $this->qty_delivry;
			//Check whether a product or label has been selected
		}
		if (empty($this->label) && empty($this->fk_sparepartproduct)) {
			setEventMessages($langs->trans('Errorsparepartproductorlabel'), null, 'errors');
			return -1;
			//Retrieve the product name
		}
		require_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';
		$sparepartproduct = new product($db);

		$result = $sparepartproduct->fetch($this->fk_sparepartproduct);
		if ($result > 0) {
			!empty($this->label) ? $this->label = $sparepartproduct->label . " - " . $this->label : $this->label = $sparepartproduct->label;
			$this->description = $sparepartproduct->description . " <br/> " . $this->description;
		}
		$this->status = self::STATUS_VALIDATED;

		$result = $this->createCommon($user, $notrigger);


		return $result;
	}

	/**
	 * Clone an object into another one
	 *
	 * @param  	User 	$user      	User that creates
	 * @param  	int 	$fromid     Id of object to clone
	 * @return 	mixed 				New object created, <0 if KO
	 */
	public function createFromClone(User $user, $fromid)
	{
		global $langs, $extrafields;
		$error = 0;

		dol_syslog(__METHOD__, LOG_DEBUG);

		$object = new self($this->db);

		//Load source object
		$this->db->begin();
		$result = $object->fetchCommon($fromid);
		if ($result > 0 && !empty($object->table_element_line)) {
			$object->fetchLines();
			//get lines so they will be clone
		}
		//$line->fetch_optionals();
		//foreach($this->lines as $line)

		// Reset some properties
		unset($object->id);
		unset($object->fk_user_creat);
		//Clear fields
		unset($object->import_key);
		if (property_exists($object, 'ref')) {
			//$object->ref = empty($this->fields['ref']['default']) ? "Copy_Of_".$object->ref : $this->fields['ref']['default'];
			$object->ref = $this->getNextNumRef();
			//if (property_exists($object, 'label')) {
		}
		//}
		// 	$object->label = empty($this->fields['label']['default']) ? $langs->trans("CopyOf")." ".$object->label : $this->fields['label']['default'];
		if (property_exists($object, 'status')) {
			$object->status = self::STATUS_VALIDATED;
		}
		if (property_exists($object, 'date_creation')) {
			$object->date_creation = dol_now();
		}
		if (property_exists($object, 'date_modification')) {
			$object->date_modification = null;
			//...
		}
		// Clear extrafields that are unique
		if (is_array($object->array_options) && count($object->array_options) > 0) {
			$extrafields->fetch_name_optionals_label($this->table_element);
			foreach ($object->array_options as $key => $option) {
				$shortkey = preg_replace('/options_/', '', $key);
				//var_dump($key);
				if (!empty($extrafields->attributes[$this->table_element]['unique'][$shortkey])) {
					//var_dump($clonedObj->array_options[$key]); exit;
					unset($object->array_options[$key]);
				}
			}
			//Create clone
		}
		$object->context['createfromclone'] = 'createfromclone';
		$result = $object->createCommon($user);

		if ($result < 0) {
			$error++;
			$this->setErrorsFromObject($object);
		}

		//copy internal contacts
		if (!$error) {
			if ($this->copy_linked_contact($object, 'internal') < 0) {
				$error++;
			}
		}

		//copy external contacts if same company
		if (!$error) {
			if (!empty($object->socid) && property_exists($this, 'fk_soc') && $this->fk_soc == $object->socid) {
				if ($this->copy_linked_contact($object, 'external') < 0) {
					$error++;
				}
			}
		}

		//End
		unset($object->context['createfromclone']);
		if (!$error) {
			$this->db->commit();
			return $object;
		} else {
			$this->db->rollback();
			return -1;
		}
	}

	/**
	 * Load object in memory from the database
	 *
	 * @param 	int    	$id   			Id object
	 * @param 	string 	$ref  			Ref
	 * @param	int		$noextrafields	0=Default to load extrafields, 1=No extrafields
	 * @param	int		$nolines		0=Default to load extrafields, 1=No extrafields
	 * @return 	int     				Return integer <0 if KO, 0 if not found, >0 if OK
	 */
	public function fetch($id, $ref = null, $noextrafields = 0, $nolines = 0)
	{
		$result = $this->fetchCommon($id, $ref, '', $noextrafields);
		if ($result > 0 && !empty($this->table_element_line) && empty($nolines)) {
			$this->fetchLines($noextrafields);
		}
		return $result;
	}

	/**
	 * Load object lines in memory from the database
	 *
	 * @param	int		$noextrafields	0=Default to load extrafields, 1=No extrafields
	 * @return 	int         			Return integer <0 if KO, 0 if not found, >0 if OK
	 */
	public function fetchLines($noextrafields = 0)
	{
		$this->lines = array();

		$result = $this->fetchLinesCommon('', $noextrafields);
		return $result;
	}


	/**
	 * Load list of objects in memory from the database.
	 * Using a fetchAll() with limit = 0 is a very bad practice. Instead try to forge yourself an optimized SQL request with
	 * your own loop with start and stop pagination.
	 *
	 * @param  string      	$sortorder    	Sort Order
	 * @param  string      	$sortfield    	Sort field
	 * @param  int         	$limit        	Limit the number of lines returned
	 * @param  int         	$offset       	Offset
	 * @param  string		$filter       	Filter as an Universal Search string.
	 * 										Example: '((client:=:1) OR ((client:>=:2) AND (client:<=:3))) AND (client:!=:8) AND (nom:like:'a%')'
	 * @param  string      	$filtermode   	No more used
	 * @return array|int                 	int <0 if KO, array of pages if OK
	 */
	public function fetchAll($sortorder = '', $sortfield = '', $limit = 1000, $offset = 0, string $filter = '', $filtermode = 'AND')
	{
		dol_syslog(__METHOD__, LOG_DEBUG);

		$records = array();

		$sql = "SELECT ";
		$sql .= $this->getFieldList('t');
		$sql .= " FROM ".$this->db->prefix().$this->table_element." as t";
		if (isset($this->isextrafieldmanaged) && $this->isextrafieldmanaged == 1) {
			$sql .= " LEFT JOIN ".$this->db->prefix().$this->table_element."_extrafields as te ON te.fk_object = t.rowid";
		}
		if (isset($this->ismultientitymanaged) && $this->ismultientitymanaged == 1) {
			$sql .= " WHERE t.entity IN (".getEntity($this->element).")";
		} else {
			$sql .= " WHERE 1 = 1";
			//Manage filter
		}
		$errormessage = '';
		$sql .= forgeSQLFromUniversalSearchCriteria($filter, $errormessage);
		if ($errormessage) {
			$this->errors[] = $errormessage;
			dol_syslog(__METHOD__.' '.implode(',', $this->errors), LOG_ERR);
			return -1;
		}

		if (!empty($sortfield)) {
			$sql .= $this->db->order($sortfield, $sortorder);
		}
		if (!empty($limit)) {
			$sql .= $this->db->plimit($limit, $offset);
		}

		$resql = $this->db->query($sql);
		if ($resql) {
			$num = $this->db->num_rows($resql);
			$i = 0;
			while ($i < ($limit ? min($limit, $num) : $num)) {
				$obj = $this->db->fetch_object($resql);

				$record = new self($this->db);
				$record->setVarsFromFetchObj($obj);

				if (!empty($record->isextrafieldmanaged)) {
					$record->fetch_optionals();
				}

				$records[$record->id] = $record;

				$i++;
			}
			$this->db->free($resql);

			return $records;
		} else {
			$this->errors[] = 'Error '.$this->db->lasterror();
			dol_syslog(__METHOD__.' '.implode(',', $this->errors), LOG_ERR);

			return -1;
		}
	}

	/**
	 * Update object into database
	 *
	 * @param  User $user      User that modifies
	 * @param  int 	$notrigger 0=launch triggers after, 1=disable triggers
	 * @return int             Return integer <0 if KO, >0 if OK
	 */
	public function update(User $user, $notrigger = 0)
	{
		global $db;

		$this->qty_total = $this->qty;
		if (!empty($this->qty_delivry)) {
			$this->qty_total = $this->qty - $this->qty_delivry;
			//Check whether a product or label has been selected
		}
		if (empty($this->label) && empty($this->fk_sparepartproduct)) {
			setEventMessages($langs->trans('Errorsparepartproductorlabel'), null, 'errors');
			return -1;
			//Retrieve the product name
		}
		require_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';
		$sparepartproduct = new product($db);

		$result = $sparepartproduct->fetch($this->fk_sparepartproduct);
		if ($result > 0) {
			empty($this->label) ? $this->label = $sparepartproduct->label : '';
			empty($this->description) ? $this->description = $sparepartproduct->description : '';
		}
		return $this->updateCommon($user, $notrigger);
	}

	/**
	 * Delete object in database
	 *
	 * @param User $user       	User that deletes
	 * @param int 	$notrigger  0=launch triggers, 1=disable triggers
	 * @return int             	Return integer <0 if KO, >0 if OK
	 */
	public function delete(User $user, $notrigger = 0)
	{
		//return $this->deleteCommon($user, $notrigger, 1);
		return $this->deleteCommon($user, $notrigger);
	}

	/**
	 *  Delete a line of object in database
	 *
	 *	@param  User	$user       User that delete
	 *  @param	int		$idline		Id of line to delete
	 *  @param 	int 	$notrigger  0=launch triggers after, 1=disable triggers
	 *  @return int         		>0 if OK, <0 if KO
	 */
	public function deleteLine(User $user, $idline, $notrigger = 0)
	{
		if ($this->status < 0) {
			$this->error = 'ErrorDeleteLineNotAllowedByObjectStatus';
			return -2;
		}

		return $this->deleteLineCommon($user, $idline, $notrigger);
	}


	/**
	 *	Validate object
	 *
	 *	@param		User	$user     		User making status change
	 *  @param		int		$notrigger		1=Does not execute triggers, 0= execute triggers
	 *	@return  	int						Return integer <=0 if OK, 0=Nothing done, >0 if KO
	 */
	public function validate($user, $notrigger = 0)
	{
		global $conf;

		require_once DOL_DOCUMENT_ROOT.'/core/lib/files.lib.php';

		//Protection
		$error = 0;
		if ($this->status == self::STATUS_VALIDATED) {
			dol_syslog(get_class($this)."::validate action abandoned: already validated", LOG_WARNING);
			return 0;
		}

		/* if (! ((!getDolGlobalInt('MAIN_USE_ADVANCED_PERMS') && $user->hasRight('listes', 'spareparts', 'write'))
		 || (getDolGlobalInt('MAIN_USE_ADVANCED_PERMS') && $user->hasRight('listes', 'spareparts_advance', 'validate')))
		 {
		 $this->error='NotEnoughPermissions';
		 dol_syslog(get_class($this)."::valid ".$this->error, LOG_ERR);
		 return -1;
		 }*/

		$now = dol_now();

		//Define new ref
		$this->db->begin();
		//empty should not happened, but when it occurs, the test save life
		if (!$error && (preg_match('/^[\(]?PROV/i', $this->ref) || empty($this->ref))) {
			$num = $this->getNextNumRef();
		} else {
			$num = $this->ref;
		}
		$this->newref = $num;

		//Validate
		if (!empty($num)) {
			$sql = "UPDATE ".MAIN_DB_PREFIX.$this->table_element;
			$sql .= " SET ";
			if (!empty($this->fields['ref'])) {
				$sql .= " ref = '".$this->db->escape($num)."',";
			}
			$sql .= " status = ".self::STATUS_VALIDATED;
			if (!empty($this->fields['date_validation'])) {
				$sql .= ", date_validation = '".$this->db->idate($now)."'";
			}
			if (!empty($this->fields['fk_user_valid'])) {
				$sql .= ", fk_user_valid = ".((int) $user->id);
			}
			$sql .= " WHERE rowid = ".((int) $this->id);

			dol_syslog(get_class($this)."::validate()", LOG_DEBUG);
			$resql = $this->db->query($sql);
			if (!$resql) {
				dol_print_error($this->db);
				$this->error = $this->db->lasterror();
				$error++;
			}

			//Call trigger
			if (!$error && !$notrigger) {
				$result = $this->call_trigger('SPARPARTS_VALIDATE', $user);
				if ($result < 0) {
					$error++;
					//End call triggers
				}
			}
		}

		if (!$error) {
			//Rename directory if dir was a temporary ref
			$this->oldref = $this->ref;
			//Now we rename also files into index
			if (preg_match('/^[\(]?PROV/i', $this->ref)) {
				$sql = 'UPDATE '.MAIN_DB_PREFIX."ecm_files set filename = CONCAT('".$this->db->escape($this->newref)."', SUBSTR(filename, ".(strlen($this->ref) + 1).")), filepath = 'spareparts/".$this->db->escape($this->newref)."'";
				$sql .= " WHERE filename LIKE '".$this->db->escape($this->ref)."%' AND filepath = 'spareparts/".$this->db->escape($this->ref)."' and entity = ".$conf->entity;
				$resql = $this->db->query($sql);
				if (!$resql) {
					$error++;
					$this->error = $this->db->lasterror();
				}
				$sql = 'UPDATE '.MAIN_DB_PREFIX."ecm_files set filepath = 'spareparts/".$this->db->escape($this->newref)."'";
				$sql .= " WHERE filepath = 'spareparts/".$this->db->escape($this->ref)."' and entity = ".$conf->entity;
				$resql = $this->db->query($sql);
				if (!$resql) {
					$error++;
					$this->error = $this->db->lasterror();
					//We rename directory ($this->ref = old ref, $num = new ref) in order not to lose the attachments
				}
				$oldref = dol_sanitizeFileName($this->ref);
				$newref = dol_sanitizeFileName($num);
				$dirsource = $conf->listes->dir_output.'/spareparts/'.$oldref;
				$dirdest = $conf->listes->dir_output.'/spareparts/'.$newref;
				if (!$error && file_exists($dirsource)) {
					dol_syslog(get_class($this)."::validate() rename dir ".$dirsource." into ".$dirdest);

					if (@rename($dirsource, $dirdest)) {
						//Rename docs starting with $oldref with $newref
						dol_syslog("Rename ok");
						$listoffiles = dol_dir_list($conf->listes->dir_output.'/spareparts/'.$newref, 'files', 1, '^'.preg_quote($oldref, '/'));
						foreach ($listoffiles as $fileentry) {
							$dirsource = $fileentry['name'];
							$dirdest = preg_replace('/^'.preg_quote($oldref, '/').'/', $newref, $dirsource);
							$dirsource = $fileentry['path'].'/'.$dirsource;
							$dirdest = $fileentry['path'].'/'.$dirdest;
							@rename($dirsource, $dirdest);
						}
					}
				}
			}
			//Set new ref and current status
		}
		if (!$error) {
			$this->ref = $num;
			$this->status = self::STATUS_VALIDATED;
		}

		if (!$error) {
			$this->db->commit();
			return 1;
		} else {
			$this->db->rollback();
			return -1;
		}
	}


	/**
	 *	Set draft status
	 *
	 *	@param	User	$user			Object user that modify
	 *  @param	int		$notrigger		1=Does not execute triggers, 0=Execute triggers
	 *	@return	int						Return integer <0 if KO, >0 if OK
	 */
	public function setDraft($user, $notrigger = 0)
	{
		if ($this->status <= self::STATUS_DRAFT) {
			return 0;
		}

		/* if (! ((!getDolGlobalInt('MAIN_USE_ADVANCED_PERMS') && $user->hasRight('listes','write'))
		 || (getDolGlobalInt('MAIN_USE_ADVANCED_PERMS') && $user->hasRight('listes','listes_advance','validate'))))
		 {
		 $this->error='Permission denied';
		 return -1;
		 }*/

		return $this->setStatusCommon($user, self::STATUS_DRAFT, $notrigger, 'LISTS_SPAREPARTS_UNVALIDATE');
	}

	/**
	 *	Set cancel status
	 *
	 *	@param	User	$user			Object user that modify
	 *  @param	int		$notrigger		1=Does not execute triggers, 0=Execute triggers
	 *	@return	int						Return integer <0 if KO, 0=Nothing done, >0 if OK
	 */
	public function cancel($user, $notrigger = 0)
	{
		if ($this->status != self::STATUS_VALIDATED) {
			return 0;
		}

		/* if (! ((!getDolGlobalInt('MAIN_USE_ADVANCED_PERMS') && $user->hasRight('listes','write'))
		 || (getDolGlobalInt('MAIN_USE_ADVANCED_PERMS') && $user->hasRight('listes','listes_advance','validate'))))
		 {
		 $this->error='Permission denied';
		 return -1;
		 }*/

		return $this->setStatusCommon($user, self::STATUS_CANCELED, $notrigger, 'LISTS_SPAREPARTS_CANCEL');
	}

	/**
	 *	Set back to validated status
	 *
	 *	@param	User	$user			Object user that modify
	 *  @param	int		$notrigger		1=Does not execute triggers, 0=Execute triggers
	 *	@return	int						Return integer <0 if KO, 0=Nothing done, >0 if OK
	 */
	public function reopen($user, $notrigger = 0)
	{
		if ($this->status == self::STATUS_VALIDATED) {
			return 0;
		}

		/*if (! ((!getDolGlobalInt('MAIN_USE_ADVANCED_PERMS') && $user->hasRight('listes','write'))
		 || (getDolGlobalInt('MAIN_USE_ADVANCED_PERMS') && $user->hasRight('listes','listes_advance','validate'))))
		 {
		 $this->error='Permission denied';
		 return -1;
		 }*/

		return $this->setStatusCommon($user, self::STATUS_VALIDATED, $notrigger, 'LISTS_SPAREPARTS_REOPEN');
	}

	/**
	 * getTooltipContentArray
	 *
	 * @param 	array 	$params 	Params to construct tooltip data
	 * @since 	v18
	 * @return 	array
	 */
	public function getTooltipContentArray($params)
	{
		global $langs;

		$datas = [];

		if (getDolGlobalInt('MAIN_OPTIMIZEFORTEXTBROWSER')) {
			return ['optimize' => $langs->trans("Showspareparts")];
		}
		$datas['picto'] = img_picto('', $this->picto).' <u>'.$langs->trans("spareparts").'</u>';
		if (isset($this->status)) {
			$datas['picto'] .= ' '.$this->getLibStatut(5);
		}
		if (property_exists($this, 'ref')) {
			$datas['ref'] = '<br><b>'.$langs->trans('Ref').':</b> '.$this->ref;
		}
		if (property_exists($this, 'label')) {
			$datas['ref'] = '<br>'.$langs->trans('Label').':</b> '.$this->label;
		}
		if (property_exists($this, 'description')) {
			$datas['ref'] = '<br>'.$langs->trans('Description').':</b><br>'.$this->description;
		}

		return $datas;
	}

	/**
	 *  Return a link to the object card (with optionally the picto)
	 *
	 *  @param  int     $withpicto                  Include picto in link (0=No picto, 1=Include picto into link, 2=Only picto)
	 *  @param  string  $option                     On what the link point to ('nolink', ...)
	 *  @param  int     $notooltip                  1=Disable tooltip
	 *  @param  string  $morecss                    Add more css on link
	 *  @param  int     $save_lastsearch_value      -1=Auto, 0=No save of lastsearch_values when clicking, 1=Save lastsearch_values whenclicking
	 *  @return	string                              String with URL
	 */
	public function getNomUrl($withpicto = 0, $option = '', $notooltip = 0, $morecss = '', $save_lastsearch_value = -1)
	{
		global $conf, $langs, $hookmanager;

		if (!empty($conf->dol_no_mouse_hover)) {
			//Force disable tooltips
			$notooltip = 1;
		}

		$result = '';
		$params = [
			'id' => $this->id,
			'objecttype' => $this->element.($this->module ? '@'.$this->module : ''),
			'option' => $option,
		];
		$classfortooltip = 'classfortooltip';
		$dataparams = '';
		if (getDolGlobalInt('MAIN_ENABLE_AJAX_TOOLTIP')) {
			$classfortooltip = 'classforajaxtooltip';
			$dataparams = ' data-params="'.dol_escape_htmltag(json_encode($params)).'"';
			$label = '';
		} else {
			$label = implode($this->getTooltipContentArray($params));
		}

		$url = dol_buildpath('/listes/spareparts_card.php', 1).'?id='.$this->id;

		//Add param to save lastsearch_values or not
		if ($option !== 'nolink') {
			$add_save_lastsearch_values = ($save_lastsearch_value == 1 ? 1 : 0);
			if ($save_lastsearch_value == -1 && isset($_SERVER["PHP_SELF"]) && preg_match('/list\.php/', $_SERVER["PHP_SELF"])) {
				$add_save_lastsearch_values = 1;
			}
			if ($url && $add_save_lastsearch_values) {
				$url .= '&save_lastsearch_values=1';
			}
		}

		$linkclose = '';
		if (empty($notooltip)) {
			if (getDolGlobalInt('MAIN_OPTIMIZEFORTEXTBROWSER')) {
				$label = $langs->trans("Showspareparts");
				$linkclose .= ' alt="'.dol_escape_htmltag($label, 1).'"';
			}
			$linkclose .= ($label ? ' title="'.dol_escape_htmltag($label, 1).'"' : ' title="tocomplete"');
			$linkclose .= $dataparams.' class="'.$classfortooltip.($morecss ? ' '.$morecss : '').'"';
		} else {
			$linkclose = ($morecss ? ' class="'.$morecss.'"' : '');
		}

		if ($option == 'nolink' || empty($url)) {
			$linkstart = '<span';
		} else {
			$linkstart = '<a href="'.$url.'"';
		}
		$linkstart .= $linkclose.'>';
		if ($option == 'nolink' || empty($url)) {
			$linkend = '</span>';
		} else {
			$linkend = '</a>';
		}

		$result .= $linkstart;

		if (empty($this->showphoto_on_popup)) {
			if ($withpicto) {
				$result .= img_object(($notooltip ? '' : $label), ($this->picto ? $this->picto : 'generic'), (($withpicto != 2) ? 'class="paddingright"' : ''), 0, 0, $notooltip ? 0 : 1);
			}
		} else {
			if ($withpicto) {
				require_once DOL_DOCUMENT_ROOT.'/core/lib/files.lib.php';

				list($class, $module) = explode('@', $this->picto);
				$upload_dir = $conf->$module->multidir_output[$conf->entity]."/$class/".dol_sanitizeFileName($this->ref);
				$filearray = dol_dir_list($upload_dir, "files");
				$filename = $filearray[0]['name'];
				if (!empty($filename)) {
					$pospoint = strpos($filearray[0]['name'], '.');

					$pathtophoto = $class.'/'.$this->ref.'/thumbs/'.substr($filename, 0, $pospoint).'_mini'.substr($filename, $pospoint);
					if (!getDolGlobalString(strtoupper($module.'_'.$class).'_FORMATLISTPHOTOSASUSERS')) {
						$result .= '<div class="floatleft inline-block valignmiddle divphotoref"><div class="photoref"><img class="photo'.$module.'" alt="No photo" border="0" src="'.DOL_URL_ROOT.'/viewimage.php?modulepart='.$module.'&entity='.$conf->entity.'&file='.urlencode($pathtophoto).'"></div></div>';
					} else {
						$result .= '<div class="floatleft inline-block valignmiddle divphotoref"><img class="photouserphoto userphoto" alt="No photo" border="0" src="'.DOL_URL_ROOT.'/viewimage.php?modulepart='.$module.'&entity='.$conf->entity.'&file='.urlencode($pathtophoto).'"></div>';
					}

					$result .= '</div>';
				} else {
					$result .= img_object(($notooltip ? '' : $label), ($this->picto ? $this->picto : 'generic'), ($notooltip ? (($withpicto != 2) ? 'class="paddingright"' : '') : 'class="'.(($withpicto != 2) ? 'paddingright ' : '').'"'), 0, 0, $notooltip ? 0 : 1);
				}
			}
		}

		if ($withpicto != 2) {
			$result .= $this->ref;
		}

		//if ($withpicto != 2) $result.=(($addlabel && $this->label) ? $sep . dol_trunc($this->label, ($addlabel > 1 ? $addlabel : 0)) : '');
		$result .= $linkend;

		global $action, $hookmanager;
		$hookmanager->initHooks(array($this->element.'dao'));
		$parameters = array('id' => $this->id, 'getnomurl' => &$result);
		//Note that $action and $object may have been modified by some hooks
		$reshook = $hookmanager->executeHooks('getNomUrl', $parameters, $this, $action);
		if ($reshook > 0) {
			$result = $hookmanager->resPrint;
		} else {
			$result .= $hookmanager->resPrint;
		}

		return $result;
	}

	/**
	 *	Return a thumb for kanban views
	 *
	 *	@param      string	    $option                 Where point the link (0=> main card, 1,2 => shipment, 'nolink'=>No link)
	 *  @param		array		$arraydata				Array of data
	 *  @return		string								HTML Code for Kanban thumb.
	 */
	public function getKanbanView($option = '', $arraydata = null)
	{
		global $conf, $langs;

		$selected = (empty($arraydata['selected']) ? 0 : $arraydata['selected']);

		$return = '<div class="box-flex-item box-flex-grow-zero">';
		$return .= '<div class="info-box info-box-sm">';
		$return .= '<span class="info-box-icon bg-infobox-action">';
		$return .= img_picto('', $this->picto);
		$return .= '</span>';
		$return .= '<div class="info-box-content">';
		$return .= '<span class="info-box-ref inline-block tdoverflowmax150 valignmiddle">'.(method_exists($this, 'getNomUrl') ? $this->getNomUrl() : $this->ref).'</span>';
		if ($selected >= 0) {
			$return .= '<input id="cb'.$this->id.'" class="flat checkforselect fright" type="checkbox" name="toselect[]" value="'.$this->id.'"'.($selected ? ' checked="checked"' : '').'>';
		}
		if (property_exists($this, 'label')) {
			$return .= ' <div class="inline-block opacitymedium valignmiddle tdoverflowmax100">'.$this->label.'</div>';
		}
		if (property_exists($this, 'thirdparty') && is_object($this->thirdparty)) {
			$return .= '<br><div class="info-box-ref tdoverflowmax150">'.$this->thirdparty->getNomUrl(1).'</div>';
		}
		if (property_exists($this, 'amount')) {
			$return .= '<br>';
			$return .= '<span class="info-box-label amount">'.price($this->amount, 0, $langs, 1, -1, -1, $conf->currency).'</span>';
		}
		if (method_exists($this, 'getLibStatut')) {
			$return .= '<br><div class="info-box-status">'.$this->getLibStatut(3).'</div>';
		}
		$return .= '</div>';
		$return .= '</div>';
		$return .= '</div>';

		return $return;
	}

	/**
	 *  Return the label of the status
	 *
	 *  @param  int		$mode          0=long label, 1=short label, 2=Picto + short label, 3=Picto, 4=Picto + long label, 5=Short label + Picto, 6=Long label + Picto
	 *  @return	string 			       Label of status
	 */
	public function getLabelStatus($mode = 0)
	{
		return $this->LibStatut($this->status, $mode);
	}

	/**
	 *  Return the label of the status
	 *
	 *  @param  int		$mode          0=long label, 1=short label, 2=Picto + short label, 3=Picto, 4=Picto + long label, 5=Short label + Picto, 6=Long label + Picto
	 *  @return	string 			       Label of status
	 */
	public function getLibStatut($mode = 0)
	{
		return $this->LibStatut($this->status, $mode);
	//phpcs:disable PEAR.NamingConventions.ValidFunctionName.ScopeNotCamelCaps
	}
	/**
	 *  Return the label of a given status
	 *
	 *  @param	int		$status        Id status
	 *  @param  int		$mode          0=long label, 1=short label, 2=Picto + short label, 3=Picto, 4=Picto + long label, 5=Short label + Picto, 6=Long label + Picto
	 *  @return string 			       Label of status
	 */
	public function LibStatut($status, $mode = 0)
	{
		if (is_null($status)) {
			return '';
		}

		if (empty($this->labelStatus) || empty($this->labelStatusShort)) {
			//$langs->load("listes@listes");
			global $langs;
			$this->labelStatus[self::STATUS_DRAFT] = $langs->transnoentitiesnoconv('Draft');
			$this->labelStatus[self::STATUS_VALIDATED] = $langs->transnoentitiesnoconv('Validated');
			$this->labelStatus[self::STATUS_INORDER] = $langs->transnoentitiesnoconv('InOrder');
			$this->labelStatus[self::STATUS_AVIABLE] = $langs->transnoentitiesnoconv('Aviable');
			$this->labelStatus[self::STATUS_UNAVIABLE] = $langs->transnoentitiesnoconv('UnAviable');
			$this->labelStatus[self::STATUS_SHIPPING] = $langs->transnoentitiesnoconv('Shipping');
			$this->labelStatus[self::STATUS_RECEIVED] = $langs->transnoentitiesnoconv('Received');
			$this->labelStatus[self::STATUS_CLOSED] = $langs->transnoentitiesnoconv('Closed');
			$this->labelStatus[self::STATUS_CANCELED] = $langs->transnoentitiesnoconv('Canceled');
			$this->labelStatusShort[self::STATUS_DRAFT] = $langs->transnoentitiesnoconv('Draft');
			$this->labelStatusShort[self::STATUS_VALIDATED] = $langs->transnoentitiesnoconv('Validated');
			$this->labelStatusShort[self::STATUS_INORDER] = $langs->transnoentitiesnoconv('InOrder');
			$this->labelStatusShort[self::STATUS_AVIABLE] = $langs->transnoentitiesnoconv('Aviable');
			$this->labelStatusShort[self::STATUS_UNAVIABLE] = $langs->transnoentitiesnoconv('UnAviable');
			$this->labelStatusShort[self::STATUS_SHIPPING] = $langs->transnoentitiesnoconv('Shipping');
			$this->labelStatusShort[self::STATUS_RECEIVED] = $langs->transnoentitiesnoconv('Received');
			$this->labelStatusShort[self::STATUS_CLOSED] = $langs->transnoentitiesnoconv('Closed');
			$this->labelStatusShort[self::STATUS_CANCELED] = $langs->transnoentitiesnoconv('Canceled');
		}

		//if ($status == self::STATUS_VALIDATED) $statusType = 'status1';
		$statusType = 'status'.$status;
		if ($status == self::STATUS_CANCELED) {
			$statusType = 'status6';
		}

		return dolGetStatus($this->labelStatus[$status], $this->labelStatusShort[$status], '', $statusType, $mode);
	}

	/**
	 *	Load the info information in the object
	 *
	 *	@param  int		$id       Id of object
	 *	@return	void
	 */
	public function info($id)
	{
		$sql = "SELECT rowid,";
		$sql .= " date_creation as datec, tms as datem";
		if (!empty($this->fields['date_validation'])) {
			$sql .= ", date_validation as datev";
		}
		if (!empty($this->fields['fk_user_creat'])) {
			$sql .= ", fk_user_creat";
		}
		if (!empty($this->fields['fk_user_modif'])) {
			$sql .= ", fk_user_modif";
		}
		if (!empty($this->fields['fk_user_valid'])) {
			$sql .= ", fk_user_valid";
		}
		$sql .= " FROM ".MAIN_DB_PREFIX.$this->table_element." as t";
		$sql .= " WHERE t.rowid = ".((int) $id);

		$result = $this->db->query($sql);
		if ($result) {
			if ($this->db->num_rows($result)) {
				$obj = $this->db->fetch_object($result);
				$this->id = $obj->rowid;
				if (!empty($this->fields['fk_user_creat'])) {
					$cuser = new User($this->db);
					$cuser->fetch($obj->fk_user_creat);
					$this->user_creation = $cuser;
				}

				if (!empty($this->fields['fk_user_valid'])) {
					$vuser = new User($this->db);
					$vuser->fetch($obj->fk_user_valid);
					$this->user_validation = $vuser;
				}

				if (!empty($this->fields['fk_user_cloture'])) {
					$cluser = new User($this->db);
					$cluser->fetch($obj->fk_user_cloture);
					$this->user_cloture = $cluser;
				}

				$this->date_creation     = $this->db->jdate($obj->datec);
				$this->date_modification = empty($obj->datem) ? '' : $this->db->jdate($obj->datem);
				if (!empty($obj->datev)) {
					$this->date_validation   = empty($obj->datev) ? '' : $this->db->jdate($obj->datev);
				}
			}

			$this->db->free($result);
		} else {
			dol_print_error($this->db);
		}
	}

	/**
	 * Initialise object with example values
	 * Id must be 0 if object instance is a specimen
	 *
	 * @return int
	 */
	public function initAsSpecimen()
	{
		//$this->property2 = ...
		// $this->property1 = ...

		return $this->initAsSpecimenCommon();
	}

	/**
	 * 	Create an array of lines
	 *
	 * 	@return array|int		array of lines if OK, <0 if KO
	 */
	public function getLinesArray()
	{
		$this->lines = array();

		$objectline = new sparepartsLine($this->db);
		$result = $objectline->fetchAll('ASC', 'position', 0, 0, '(fk_spareparts:=:'.((int) $this->id).')');

		if (is_numeric($result)) {
			$this->setErrorsFromObject($objectline);
			return $result;
		} else {
			$this->lines = $result;
			return $this->lines;
		}
	}

	/**
	 *  Returns the reference to the following non used object depending on the active numbering module.
	 *
	 *  @return string      		Object free reference
	 */
	public function getNextNumRef()
	{
		global $langs, $conf;
		$langs->load("listes@listes");

		if (!getDolGlobalString('LISTS_SPAREPARTS_ADDON')) {
			$conf->global->LISTS_SPAREPARTS_ADDON = 'mod_spareparts_standard';
		}

		if (getDolGlobalString('LISTS_SPAREPARTS_ADDON')) {
			$mybool = false;

			$file = getDolGlobalString('LISTS_SPAREPARTS_ADDON').".php";
			//Include file with class
			$classname = getDolGlobalString('LISTS_SPAREPARTS_ADDON');
			$dirmodels = array_merge(array('/'), (array) $conf->modules_parts['models']);
			foreach ($dirmodels as $reldir) {
				//Load file with numbering class (if found)
				$dir = dol_buildpath($reldir."core/modules/listes/");
				$mybool |= @include_once $dir.$file;
			}

			if ($mybool === false) {
				dol_print_error(null, "Failed to include file ".$file);
				return '';
			}

			if (class_exists($classname)) {
				$obj = new $classname();
				$numref = $obj->getNextValue($this);

				if ($numref != '' && $numref != '-1') {
					return $numref;
				} else {
					$this->error = $obj->error;
					dol_print_error($this->db, get_class($this)."::getNextNumRef ".$obj->error);
					return "";
				}
			} else {
				print $langs->trans("Error")." ".$langs->trans("ClassNotFound").' '.$classname;
				return "";
			}
		} else {
			print $langs->trans("ErrorNumberingModuleNotSetup", $this->element);
			return "";
		}
	}

	/**
	 *  Create a document onto disk according to template module.
	 *
	 *  @param	    string		$modele			Force template to use ('' to not force)
	 *  @param		Translate	$outputlangs	object lang a utiliser pour traduction
	 *  @param      int			$hidedetails    Hide details of lines
	 *  @param      int			$hidedesc       Hide description
	 *  @param      int			$hideref        Hide ref
	 *  @param      null|array  $moreparams     Array to provide more information
	 *  @return     int         				0 if KO, 1 if OK
	 */
	public function generateDocument($modele, $outputlangs, $hidedetails = 0, $hidedesc = 0, $hideref = 0, $moreparams = null)
	{
		global $langs;

		$result = 0;
		$includedocgeneration = 1;

		$langs->load("listes@listes");

		//$modele = 'standard_spareparts';
		if (!dol_strlen($modele)) {
			$modele = '';

			if (!empty($this->model_pdf)) {
				$modele = $this->model_pdf;
			} elseif (getDolGlobalString('SPAREPARTS_ADDON_PDF')) {
				$modele = getDolGlobalString('SPAREPARTS_ADDON_PDF');
			}
		}

		$modelpath = "core/modules/listes/doc/";

		if ($includedocgeneration && !empty($modele)) {
			$result = $this->commonGenerateDocument($modelpath, $modele, $outputlangs, $hidedetails, $hidedesc, $hideref, $moreparams);
		}

		return $result;
	}

	/**
	 * Return validation test result for a field.
	 * Need MAIN_ACTIVATE_VALIDATION_RESULT to be called.
	 *
	 * @param  array   $fields	       		Array of properties of field to show
	 * @param  string  $fieldKey            Key of attribute
	 * @param  string  $fieldValue          value of attribute
	 * @return bool 						Return false if fail, true on success, set $this->error for error message
	 */
	public function validateField($fields, $fieldKey, $fieldValue)
	{
		// ...

		return parent::validateField($fields, $fieldKey, $fieldValue);
	}

	/**
	* @param   int          $from   	from
	* @param   int          $sendto    	sender
	* @param   int          $subject    subject
	* @param   int          $message    message
	* @param   string       $filename   attachment filename
	* @return  int	0 if OK, <>0 if KO (this function is used also by cron so only 0 is OK)
	*/
	public function sendMail($from = '', $sendto = '', $subject = '', $message = '', $filename = '')
	{
		global $conf, $langs;
		//Send email to assigned user
		$langs->load("listes@listes");

		if (empty($from)) {
			$from = dol_escape_htmltag($conf->global->MAIN_MAIL_EMAIL_FROM);
		} else {
			$from = dol_escape_htmltag($from);
		}

		if (empty($sendto)) {
			$sendto = dol_escape_htmltag($conf->global->MAIN_MAIL_EMAIL_FROM);
		} else {
			$sendto = dol_escape_htmltag($sendto);
		}

		if (empty($subject)) {
			$subject = dol_escape_htmltag($langs->transnoentitiesnoconv("Spareparts"));
		} else {
			$subject = mb_encode_mimeheader($subject, 'UTF-8');
			$subject = dol_escape_htmltag($subject);
		}

		if (empty($message)) {
			$message = $langs->transnoentitiesnoconv("Spareparts");
		}

		if (empty($filename)) {
			$filename = $filename;
		}

		include_once DOL_DOCUMENT_ROOT . '/core/class/CMailFile.class.php';
		$mailfile = new CMailFile(utf8_encode($subject), $sendto, $from, $message, '', '', '', '', '', 0, 1);
		$result = $mailfile->sendfile();

		return $result;
	}

	/**
	* Action executed by scheduler
	* CAN BE A CRON TASK. In such a case, parameters come from the schedule job setup field 'Parameters'
	* Use public function doScheduledJob($param1, $param2, ...) to get parameters
	*
	* @param   int          $sendto 			Email destinataire
	* @param   int          $warehouseid		Id entrepot
	* @return  int	0 if OK, <>0 if KO (this function is used also by cron so only 0 is OK)
	*/
	public function cronSendSpareparts($sendto = '', $warehouseid = 0)
	{
		//setDefaultLang(getDolGlobalString('MAIN_LANG_DEFAULT'));
		global $conf, $langs, $db;
		$langs->load('listes@listes');

		$warehouse = "";
		$holdwarehouse = "";
		$subject = "";
		$error = 0;
		$errormsg = '';
		$output = '';
		$outputtotal = '';
		$sendtowarehouse = '';
		$sendtototal = '';

		if (isModEnabled('stock') <= 0) {
			$warehouseid = '';
		}

		$sql = 'SELECT rowid, fk_warehouse, emergency, date_creation, status';
		$sql .= ' FROM '.MAIN_DB_PREFIX.$this->table_element.' as f';
		$sql .= ' WHERE f.status < '.self::STATUS_CLOSED;
		if (!empty($warehouseid)) {
			$sql .= ' AND f.fk_warehouse = '.$warehouseid;
		}
		//DESC
		$sql .= ' ORDER BY f.fk_warehouse ASC,f.emergency DESC, f.date_creation ASC';

		$resql = $this->db->query($sql);
		if ($resql) {
			$num = $this->db->num_rows($resql);
			if (!empty($num)) {
				$i = 1;
				$sparepart = new Spareparts($db);

				while ($i <= $num + 1) {
					if ($i < $num + 1) {
						$obj = $this->db->fetch_object($resql);
						$sparepart->fetch($obj->rowid);
						$warehouseid = $sparepart->fk_warehouse;
					}

					if ($sparepart->fk_warehouse != $holdwarehouse || ($sparepart->fk_warehouse == $holdwarehouse && $i == $num + 1)) {
						if (($sparepart->fk_warehouse != $holdwarehouse && $i > 1) || ($i == $num + 1)) {
							$output .= '</table>';
							//Send the email
							$outputtotal .= '<br/><hr/><br/>' . $output;
							if (!empty($output)) {
								if (!empty(getDolGlobalString('LISTS_SPAREPARTS_MAIL_WAREHOUSE_'.$holdwarehouse))) {
									empty($sendto) ? $sendtowarehouse = getDolGlobalString('LISTS_SPAREPARTS_MAIL_WAREHOUSE_'.$holdwarehouse) : $sendtowarehouse= $sendto.','.getDolGlobalString('LISTS_SPAREPARTS_MAIL_WAREHOUSE_'.$holdwarehouse);
								}
								$output = $langs->transnoentitiesnoconv("OutputCronSendSparepartMessWarehouse"). $output;
								$result = $sparepart->sendMail('', $sendtowarehouse, $subject, $output);
								if ($result <= 0) {
									$error++;
									$errormsg .= 'Send mail warehouse not found';
								}
							}
							$output = '';
						}
						if (empty($obj)) {
							//Should not happen
							break;
						}
						if (!empty($warehouseid)) {
							require_once DOL_DOCUMENT_ROOT.'/product/stock/class/entrepot.class.php';
							$warehouse = new entrepot($db);
							$warehouse->fetch($warehouseid);
							$warehouse = $warehouse->ref;
						}

						$subject = getDolGlobalString('MAIN_APPLICATION_TITLE'). ' - ' . $langs->transnoentitiesnoconv("CronSendSpareparts").' '.$warehouse;

						$date = dol_now('tzserver');
						$output = '<table>';
						$output .= '<tr style="border:1px solid black; text-color: black; text-align: center; font-weight: bold; background-color: #bed0ec87;">';
						$output .= '<td colspan="8" style="text-color: #000;">';
						$output .= '<a href="'.DOL_MAIN_URL_ROOT.'/custom/listes/spareparts_list.php?search_fk_warehouse='.$warehouseid.'">'.$subject.'</a>';
						$output .= '<a href="'.DOL_MAIN_URL_ROOT.'/custom/listes/spareparts_list.php"> ('.$langs->transnoentitiesnoconv("AllSpareparts").')</a>';
						$output .= '</td></tr>';
						$output .= '<tr style="border:1px solid black; font-weight: bold; background-color: #bed0ec87;">';
						$output .= '<th>'.$langs->transnoentitiesnoconv("Ref").'</th>';
						$output .= '<th>'.$langs->transnoentitiesnoconv("RefSupp").'</th>';
						$output .= '<th>'.$langs->transnoentitiesnoconv("Label").'</th>';
						$output .= '<th>'.$langs->transnoentitiesnoconv("Qty").'</th>';
						$output .= '<th>'.$langs->transnoentitiesnoconv("QtyDelivry").'</th>';
						$output .= '<th>'.$langs->transnoentitiesnoconv("QtyTotal").'</th>';
						$output .= '<th>'.$langs->transnoentitiesnoconv("Emergency").'</th>';
						$output .= '<th>'.$langs->transnoentitiesnoconv("Status").'</th>';
						$output .= '</tr>';
					}
					if (!empty($sparepart->emergency)) {
						$output .= '<tr style="background-color: #ffaaaa;">';
					} else {
						$output .= '<tr>';
					}
					$output .= '<td><a href="'.DOL_MAIN_URL_ROOT.'/custom/listes/spareparts_card.php?id='.$sparepart->id.'&action=edit">'.$sparepart->ref.'</a></td>';
					$output .= '<td>'.$sparepart->ref_supplier.'</td>';
					$output .= '<td>'.$sparepart->label.'</td>';
					$output .= '<td>'.$sparepart->qty.'</td>';
					$output .= '<td>'.$sparepart->qty_delivry.'</td>';
					$output .= '<td>'.$sparepart->qty_total.'</td>';
					if (!empty($sparepart->emergency)) {
						$output .= '<td><input type="checkbox" id="emergency" name="emergency" checked/></td>';
					} else {
						$output .= '<td><input type="checkbox" id="emergency" name="emergency" /></td>';
					}
					$output .= '<td>'.$sparepart->getLibStatut().'</td>';
					$output .= '</tr>';

					$holdwarehouse = $sparepart->fk_warehouse;
					$i++;
				}
				//Send the email
				$outputtotal .= '</table>';
				if (!empty($outputtotal)) {
					if (!empty(getDolGlobalString('LISTS_SPAREPARTS_MAIL'))) {
						empty($sendto) ? $sendtototal = getDolGlobalString('LISTS_SPAREPARTS_MAIL') : $sendtototal = $sendto.','.getDolGlobalString('LISTS_SPAREPARTS_MAIL');
					}
					$subject = getDolGlobalString('MAIN_APPLICATION_TITLE'). ' - ' .$langs->transnoentitiesnoconv("CronSendSpareparts");
					$outputtotal = $langs->transnoentitiesnoconv("OutputCronSendSparepartMessTotal"). $outputtotal;
					$result = $sparepart->sendMail('', $sendtototal, $subject, $outputtotal);
					if ($result <= 0) {
						$error++;
						$errormsg .= ' Send mail total not found';
					}
				}
			} else {
				$outputtotal = $langs->transnoentitiesnoconv("NotSpareparts");
			}
			$this->db->free($resql);
		} else {
			$error = $this->db;
		}

		dol_syslog(__METHOD__, LOG_DEBUG);

		$this->output = $outputtotal;
		$this->error = $errormsg;

		if (!empty($error)) {
			return $error;
		} else {
			return 0;
			//return $error;
		}
	}
}
