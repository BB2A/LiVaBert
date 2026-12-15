<?php
/* Copyright (C) 2017  		Laurent Destailleur 	<eldy@users.sourceforge.net>
 * Copyright (C) 2020-2026	Anthony Berton 			<anthony.berton@bb2a.fr>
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
 * \file        class/domiciliations.class.php
 * \ingroup     listes
 * \brief       This file is a CRUD class file for Domiciliations (Create/Read/Update/Delete)
 //Put here all includes required by your class file
 */
//require_once DOL_DOCUMENT_ROOT . '/societe/class/societe.class.php';
require_once DOL_DOCUMENT_ROOT . '/core/class/commonobject.class.php';
//require_once DOL_DOCUMENT_ROOT . '/product/class/product.class.php';

/**
 * Class for Domiciliations
 */
class Domiciliations extends CommonObject
{
	/**
	 * @var string ID of module.
	 */
	public $module = 'listes';

	/**
	 * @var string ID to identify managed object
	 */
	public $element = 'domiciliations';

	/**
	 * @var string Name of table without prefix where object is stored
	 */
	public $table_element = 'listes_domiciliations';

	/**
	 * @var int  Does domiciliations support multicompany module ? 0=No test on entity, 1=Test with field entity, 2=Test with link by societe
	 */
	public $ismultientitymanaged = 0;

	/**
	 * @var int  Does domiciliations support extrafields ? 0=No, 1=Yes
	 */
	public $isextrafieldmanaged = 1;

	/**
	 * @var string String with name of icon for domiciliations. Must be the part after the 'object_' into object_domiciliations.png
	 */
	public $picto = 'fa-credit-card';


	const STATUS_DRAFT = 0;
	const STATUS_VALIDATED = 4;
	const STATUS_CANCELED = 9;


	/**
	 *  'type' field format:
	 *  	'integer', 'integer:ObjectClass:PathToClass[:AddCreateButtonOrNot[:Filter[:Sortfield]]]',
	 *  	'select' (list of values are in 'options'),
	 *  	'sellist:TableName:LabelFieldName[:KeyFieldName[:KeyFieldParent[:Filter[:Sortfield]]]]',
	 *  	'chkbxlst:...',
	 *  	'varchar(x)',
	 *  	'text', 'text:none', 'html',
	 *  	'double(24,8)', 'real', 'price',
	 *  	'date', 'datetime', 'timestamp', 'duration',
	 *  	'boolean', 'checkbox', 'radio', 'array',
	 *  	'mail', 'phone', 'url', 'password', 'ip'
	 *  	Note: Filter must be a Dolibarr Universal Filter syntax string. Example: "(t.ref:like:'SO-%') or (t.date_creation:<:'20160101') or (t.status:!=:0) or (t.nature:is:NULL)"
	 *  'label' the translation key.
	 *  'picto' is code of a picto to show before value in forms
	 *  'enabled' is a condition when the field must be managed (Example: 1 or '$conf->global->MY_SETUP_PARAM' or 'isModEnabled("multicurrency")' ...)
	 *  'position' is the sort order of field.
	 *  'notnull' is set to 1 if not null in database. Set to -1 if we must set data to null if empty ('' or 0).
	 *  'visible' says if field is visible in list (Examples: 0=Not visible, 1=Visible on list and create/update/view forms, 2=Visible on list only, 3=Visible on create/update/view form only (not list), 4=Visible on list and update/view form only (not create). 5=Visible on list and view only (not create/not update). Using a negative value means field is not shown by default on list but can be selected for viewing)
	 *  'noteditable' says if field is not editable (1 or 0)
	 *  'alwayseditable' says if field can be modified also when status is not draft ('1' or '0')
	 *  'default' is a default value for creation (can still be overwrote by the Setup of Default Values if field is editable in creation form). Note: If default is set to '(PROV)' and field is 'ref', the default value will be set to '(PROVid)' where id is rowid when a new record is created.
	 *  'index' if we want an index in database.
	 *  'foreignkey'=>'tablename.field' if the field is a foreign key (it is recommanded to name the field fk_...).
	 *  'searchall' is 1 if we want to search in this field when making a search from the quick search button.
	 *  'isameasure' must be set to 1 or 2 if field can be used for measure. Field type must be summable like integer or double(24,8). Use 1 in most cases, or 2 if you don't want to see the column total into list (for example for percentage)
	 *  'css' and 'cssview' and 'csslist' is the CSS style to use on field. 'css' is used in creation and update. 'cssview' is used in view mode. 'csslist' is used for columns in lists. For example: 'css'=>'minwidth300 maxwidth500 widthcentpercentminusx', 'cssview'=>'wordbreak', 'csslist'=>'tdoverflowmax200'
	 *  'help' and 'helplist' is a 'TranslationString' to use to show a tooltip on field. You can also use 'TranslationString:keyfortooltiponlick' for a tooltip on click.
	 *  'showoncombobox' if value of the field must be visible into the label of the combobox that list record
	 *  'disabled' is 1 if we want to have the field locked by a 'disabled' attribute. In most cases, this is never set into the definition of $fields into class, but is set dynamically by some part of code.
	 *  'arrayofkeyval' to set a list of values if type is a list of predefined values. For example: array("0"=>"Draft","1"=>"Active","-1"=>"Cancel"). Note that type can be 'integer' or 'varchar'
	 *  'autofocusoncreate' to have field having the focus on a create form. Only 1 field should have this property set to 1.
	 *  'comment' is not used. You can store here any text of your choice. It is not used by application.
	 *	'validate' is 1 if need to validate with $this->validateField()
	 *  'copytoclipboard' is 1 or 2 to allow to add a picto to copy value into clipboard (1=picto after label, 2=picto after value)
	 *
	 *  Note: To have value dynamic, you can set value to 0 in definition and edit the value on the fly into the constructor.
	 //BEGIN MODULEBUILDER PROPERTIES
	 */
	/**
	 * @var array  Array with all fields and their property. Do not use it as a static var. It may be modified by constructor.
	 */
	public $fields=array(
		"rowid" => array("type"=>"integer", "label"=>"TechnicalID", "enabled"=>"1", 'position'=>1, 'notnull'=>1, "visible"=>"0", "index"=>"1", "comment"=>"Id"),
		"entity" => array("type"=>"integer", "label"=>"entity", "enabled"=>"1", 'position'=>15, 'notnull'=>1, "visible"=>"0", "default"=>"1", "index"=>"1",),
		"ref" => array("type"=>"varchar(128)", "label"=>"Ref", "enabled"=>"1", 'position'=>10, 'notnull'=>1, "visible"=>"4", "noteditable"=>"1", "default"=>"DOM-", "index"=>"1", "searchall"=>"1", "showoncombobox"=>"1", "comment"=>"Reference of object"),
		"fk_type" => array("type"=>"integer", "label"=>"Type", "enabled"=>"1", 'position'=>15, 'notnull'=>1, "visible"=>"-1", "arrayofkeyval"=>array("5" => "AMEX", "1" => "AUCUN", "2" => "CBEMV", "6" => "CHEQUE", "3" => "CLESS (sans contact)", "9" => "Sans contact", "4" => "VAD"),),
		"fk_banque" => array("type"=>"integer:Societe:societe/class/societe.class.php::((status:=:1) AND (entity:IN:__SHARED_ENTITIES__)) AND (fk_typent:=:236) AND (fk_typent:=:236) AND (fk_typent:=:236) AND (fk_typent:=:236) AND (fk_typent:=:236) AND (fk_typent:=:236) AND (fk_typent:=:236)", "label"=>"Banque", "enabled"=>"1", 'position'=>30, 'notnull'=>-1, "visible"=>"1", "index"=>"1", "searchall"=>"1", "help"=>"Banque du client", "showoncombobox"=>"1",),
		"domiciliation" => array("type"=>"varchar(10)", "label"=>"Domiciliation", "enabled"=>"1", 'position'=>30, 'notnull'=>-1, "visible"=>"1", "searchall"=>"1", "help"=>"7 caracteres", "showoncombobox"=>"1", 'copytoclipboard'=>2,),
		"code_banque" => array("type"=>"varchar(5)", "label"=>"Code banque", "enabled"=>"1", 'position'=>30, 'notnull'=>-1, "visible"=>"1", "searchall"=>"1", "help"=>"Identifiant de la banque 5 caractères", "showoncombobox"=>"1", 'copytoclipboard'=>2,),
		"pad" => array("type"=>"varchar(20)", "label"=>"PAD Téléparam", "enabled"=>"1", 'position'=>30, 'notnull'=>-1, "visible"=>"1", "searchall"=>"1", "help"=>"10 caractères", "showoncombobox"=>"1", 'copytoclipboard'=>2,),
		"rac" => array("type"=>"varchar(20)", "label"=>"Adresse raccordement", "enabled"=>"1", 'position'=>30, 'notnull'=>-1, "visible"=>"1", "searchall"=>"1", "help"=>"9 caractères", "showoncombobox"=>"1", 'copytoclipboard'=>2,),
		"bin" => array("type"=>"varchar(6)", "label"=>"BIN", "enabled"=>"1", 'position'=>35, 'notnull'=>-1, "visible"=>"1", "searchall"=>"1", "help"=>"5 caractères", "showoncombobox"=>"1", 'copytoclipboard'=>2,),
		"logic" => array("type"=>"varchar(3)", "label"=>"N° Logique", "enabled"=>"1", 'position'=>40, 'notnull'=>-1, "visible"=>"1", "searchall"=>"1", "help"=>"3 caractères", "showoncombobox"=>"1", 'copytoclipboard'=>2,),
		"fk_soc" => array("type"=>"integer:Societe:societe/class/societe.class.php:1:((status:=:1) AND (entity:IN:__SHARED_ENTITIES__))", "label"=>"ThirdParty", "picto"=>"company", "enabled"=>"1", 'position'=>50, 'notnull'=>1, "visible"=>"-1", "alwayseditable"=>0, "index"=>"1", "css"=>"maxwidth500 widthcentpercentminusxx", "csslist"=>"tdoverflowmax150", "help"=>"Help_linkToOrganization", "validate"=>"1",),
		"description" => array("type"=>"html", "label"=>"Description", "enabled"=>"1", 'position'=>60, 'notnull'=>-1, "visible"=>"3",),
		"date_creation" => array("type"=>"datetime", "label"=>"DateCreation", "enabled"=>"1", 'position'=>500, 'notnull'=>1, "visible"=>"-2",),
		"tms" => array("type"=>"timestamp", "label"=>"DateModification", "enabled"=>"1", 'position'=>501, 'notnull'=>0, "visible"=>"-2",),
		"fk_user_creat" => array("type"=>"integer:User:user/class/user.class.php", "label"=>"UserAuthor", "enabled"=>"1", 'position'=>510, 'notnull'=>1, "visible"=>"-2",),
		"fk_user_modif" => array("type"=>"integer:User:user/class/user.class.php", "label"=>"UserModif", "enabled"=>"1", 'position'=>511, 'notnull'=>-1, "visible"=>"-2",),
		"import_key" => array("type"=>"varchar(14)", "label"=>"ImportId", "enabled"=>"1", 'position'=>1000, 'notnull'=>-1, "visible"=>"-2",),
		"status" => array("type"=>"integer", "label"=>"Status", "enabled"=>"1", 'position'=>1000, 'notnull'=>1, "visible"=>"1", "default"=>"4", "index"=>"1", "arrayofkeyval"=>array("0" => "Brouillon", "4" => "Actif", "5" => "Désactivé", "9" => "Annul&eacute;"),),
	);
	public $rowid;
	public $ref;
	public $fk_type;
	public $fk_banque;
	public $domiciliation;
	public $code_banque;
	public $pad;
	public $rac;
	public $bin;
	public $logic;
	public $fk_soc;
	public $description;
	public $date_creation;
	public $tms;
	public $fk_user_creat;
	public $fk_user_modif;
	public $import_key;
	//END MODULEBUILDER PROPERTIES
	public $status;


	// If this object has a subtable with lines

	/**
	 * @var int    Name of subtable line
	 //public $table_element_line = 'listes_domiciliationsline';
	 */

	/**
	 * @var int    Field with ID of parent key if this field has a parent
	 //public $fk_element = 'fk_domiciliations';
	 */

	/**
	 * @var int    Name of subtable class that manage subtable lines
	 //public $class_element_line = 'Domiciliationsline';
	 */

	/**
	 * @var array	List of child tables. To test if we can delete object.
	 //protected $childtables=array();
	 */

	/**
	 * @var array	List of child tables. To know object to delete on cascade.
	 //protected $childtablesoncascade=array('listes_domiciliationsdet');
	 */

	/**
	 * @var DomiciliationsLine[]     Array of subtable lines
	 //public $lines = array();
	 */



	/**
	 * Constructor
	 *
	 * @param DoliDb $db Database handler
	 */
	public function __construct(DoliDB $db)
	{
		global $conf, $langs;

		//Backward compatibility
		$this->db = $db;
		if (DOL_VERSION < '17.0.0') {
			$this->fields['fk_banque']['type'] = 'integer:Societe:societe/class/societe.class.php:1:status=1 AND entity IN (__SHARED_ENTITIES__)';
			$this->fields['fk_soc']['type'] = 'integer:Societe:societe/class/societe.class.php:1:status=1 AND entity IN (__SHARED_ENTITIES__)';
		}
		if (empty($conf->global->MAIN_SHOW_TECHNICAL_ID) && isset($this->fields['rowid'])) $this->fields['rowid']['visible']=0;
		if (empty($conf->multicompany->enabled) && isset($this->fields['entity'])) $this->fields['entity']['enabled']=0;
		//Domiciliation type initialized from the default type
		if (!empty($conf->global->LISTS_DEFAULT_NUMBER_LOGIC) && isset($this->fields['logic'])) $this->fields['logic']['default']=$conf->global->LISTS_DEFAULT_NUMBER_LOGIC;
		if (!empty($conf->global->LISTS_DEFAULT_DOMICILIATIONS_TYPE)) {
			$sql = 'SELECT c.rowid, c.code';
			$sql.= ' FROM '.MAIN_DB_PREFIX.'c_listes_domiciliations as c';
			$sql.= ' WHERE c.active = 1 AND c.code="'.$conf->global->LISTS_DEFAULT_DOMICILIATIONS_TYPE.'"';

			$resql = $db->query($sql);

			if ($resql) {
				$obj = $db->fetch_object($resql);
				$this->fields['fk_type']['default'] = isset($obj->rowid) ? $obj->rowid : '';

				$db->free($resql);
			} else {
				dol_print_error($db);
			}
			//Initialize the third parties to display in the bank field as defined by default
		}
		if (!empty($conf->global->LISTS_DEFAULT_DOMICILIATIONS_BANQUE) && $conf->global->LISTS_DEFAULT_DOMICILIATIONS_BANQUE > 0 && isset($this->fields['fk_banque'])) {
			if (DOL_VERSION < '17.0.0') {
				$this->fields['fk_banque']['type'] .= "AND fk_typent=".$conf->global->LISTS_DEFAULT_DOMICILIATIONS_BANQUE;
			} else {
				$this->fields['fk_banque']['type'] .= " AND (fk_typent:=:".$conf->global->LISTS_DEFAULT_DOMICILIATIONS_BANQUE.")";
			}
			//Unset fields that are disabled
		}
		foreach ($this->fields as $key => $val) {
			if (isset($val['enabled']) && empty($val['enabled'])) {
				unset($this->fields[$key]);
			}
			//Translate some data of arrayofkeyval
		}
		foreach ($this->fields as $key => $val) {
			if (is_array(isset($val['arrayofkeyval']) ? $val['arrayofkeyval'] : '')) {
				foreach ($val['arrayofkeyval'] as $key2 => $val2) {
					$this->fields[$key]['arrayofkeyval'][$key2]=$langs->trans($val2);
				}
			}
			//Load the domiciliation type dictionary
		}
		$sql = 'SELECT c.rowid, c.code, c.label, c.active';
		$sql.= ' FROM '.MAIN_DB_PREFIX.'c_listes_domiciliations as c';
		$sql.= ' WHERE c.active = 1';
		$sql.= ' ORDER BY c.label ASC';

		$resql = $db->query($sql);

		if ($resql) {
			$num = $db->num_rows($resql);
			if ($num > 0) {
				$arrayofkeyval = array();
				$i = 0;
				while ($i < $num) {
					$obj = $db->fetch_object($resql);
					$arrayofkeyval[$obj->rowid] = $obj->label;
					$i = $i +1;
				}
				$this->fields['fk_type']['arrayofkeyval'] = $arrayofkeyval;
			}
			$db->free($resql);
		} else {
			dol_print_error($db);
		}
	}

	/**
	 * Create object into database
	 *
	 * @param  User $user      User that creates
	 * @param  bool $notrigger false=launch triggers after, true=disable triggers
	 * @return int             <0 if KO, Id of created object if OK
	 */
	public function create(User $user, $notrigger = false)
	{
		$ref = $this->getNextNumRef();

		if ($ref) {
			$this->ref = $ref;
			return $this->createCommon($user, $notrigger);
		}
	}

	/**
	 * Check object reference availability
	 *
	 * @param	$ref		Object ref
	 * @param	$soc		Third-party id
	 * @return 0 = ok or -1 = nok
	 */
	public function verifDispo($ref, $soc)
	//phpcs:enable
	{
		$sql = "SELECT rowid FROM ".MAIN_DB_PREFIX."listes_domiciliations";
		$sql .= " WHERE ref = '".$ref."'";

		$resql = $this->db->query($sql);
		if ($resql) {
			if ($this->db->num_rows($resql) == 0) {
				return 0;
			} else {
				return -1;
			}
		} else {
			return -2;
		}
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
		//get lines so they will be clone
		if ($result > 0 && ! empty($object->table_element_line)) $object->fetchLines();
		//$line->fetch_optionals();
		//foreach($this->lines as $line)

		// Reset some properties
		unset($object->id);
		unset($object->fk_user_creat);
		//Clear fields
		unset($object->import_key);
		$object->ref = $this->getNextNumRef();
		//...
		$object->title = $langs->trans("CopyOf")." ".$object->title;
		// Clear extrafields that are unique
		if (is_array($object->array_options) && count($object->array_options) > 0) {
			$extrafields->fetch_name_optionals_label($this->element);
			foreach ($object->array_options as $key => $option) {
				$shortkey = preg_replace('/options_/', '', $key);
				//var_dump($key); var_dump($clonedObj->array_options[$key]); exit;
				if (! empty($extrafields->attributes[$this->element]['unique'][$shortkey])) {
					unset($object->array_options[$key]);
				}
			}
			//Create clone
		}
		$object->context['createfromclone'] = 'createfromclone';
		$result = $object->createCommon($user);
		if ($result < 0) {
			$error++;
			$this->error = $object->error;
			$this->errors = $object->errors;
		}

		//copy internal contacts
		if (! $error) {
			if ($this->copy_linked_contact($object, 'internal') < 0) {
				$error++;
			}
		}

		//copy external contacts if same company
		if (! $error) {
			if (property_exists($this, 'socid') && $this->socid == $object->socid) {
				if ($this->copy_linked_contact($object, 'external') < 0)
					$error++;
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
	 * @param int    $id   Id object
	 * @param string $ref  Ref
	 * @return int         <0 if KO, 0 if not found, >0 if OK
	 */
	public function fetch($id, $ref = null)
	{
		$result = $this->fetchCommon($id, $ref);
		if ($result > 0 && ! empty($this->table_element_line)) $this->fetchLines();
		return $result;
	}

	/**
	 * Load object lines in memory from the database
	 *
	 * @return int         <0 if KO, 0 if not found, >0 if OK
	 */
	public function fetchLines()
	{
		$this->lines=array();

		$result = $this->fetchLinesCommon();
		return $result;
	}


	/**
	 * Load list of objects in memory from the database.
	 *
	 * @param  string      $sortorder    Sort Order
	 * @param  string      $sortfield    Sort field
	 * @param  int         $limit        limit
	 * @param  int         $offset       Offset
	 * @param  array       $filter       Filter array. Example array('field'=>'valueforlike', 'customurl'=>...)
	 * @param  string      $filtermode   Filter mode (AND or OR)
	 * @return array|int                 int <0 if KO, array of pages if OK
	 */
	public function fetchAll($sortorder = '', $sortfield = '', $limit = 0, $offset = 0, array $filter = array(), $filtermode = 'AND')
	{
		global $conf;

		dol_syslog(__METHOD__, LOG_DEBUG);

		$records=array();

		$sql = 'SELECT ';
		$sql .= $this->getFieldList();
		$sql .= ' FROM ' . MAIN_DB_PREFIX . $this->table_element. ' as t';
		if (isset($this->ismultientitymanaged) && $this->ismultientitymanaged == 1) $sql .= ' WHERE t.entity IN ('.getEntity($this->table_element).')';
		//Manage filter
		else $sql .= ' WHERE 1 = 1';
		$sqlwhere = array();
		if (count($filter) > 0) {
			foreach ($filter as $key => $value) {
				if ($key=='t.rowid') {
					$sqlwhere[] = $key . '='. $value;
				} elseif (strpos($key, 'date') !== false) {
					$sqlwhere[] = $key.' = \''.$this->db->idate($value).'\'';
				} elseif ($key=='customsql') {
					$sqlwhere[] = $value;
				} else {
					$sqlwhere[] = $key . ' LIKE \'%' . $this->db->escape($value) . '%\'';
				}
			}
		}
		if (count($sqlwhere) > 0) {
			$sql .= ' AND (' . implode(' '.$filtermode.' ', $sqlwhere).')';
		}

		if (!empty($sortfield)) {
			$sql .= $this->db->order($sortfield, $sortorder);
		}
		if (!empty($limit)) {
			$sql .=  ' ' . $this->db->plimit($limit, $offset);
		}

		$resql = $this->db->query($sql);
		if ($resql) {
			$num = $this->db->num_rows($resql);
			$i = 0;
			while ($i < min($limit, $num)) {
				$obj = $this->db->fetch_object($resql);

				$record = new self($this->db);
				$record->setVarsFromFetchObj($obj);

				$records[$record->id] = $record;

				$i++;
			}
			$this->db->free($resql);

			return $records;
		} else {
			$this->errors[] = 'Error ' . $this->db->lasterror();
			dol_syslog(__METHOD__ . ' ' . join(',', $this->errors), LOG_ERR);

			return -1;
		}
	}

	/**
	 * Update object into database
	 *
	 * @param  User $user      User that modifies
	 * @param  bool $notrigger false=launch triggers after, true=disable triggers
	 * @return int             <0 if KO, >0 if OK
	 */
	public function update(User $user, $notrigger = false)
	{
		return $this->updateCommon($user, $notrigger);
	}

	/**
	 * Delete object in database
	 *
	 * @param User $user       User that deletes
	 * @param bool $notrigger  false=launch triggers after, true=disable triggers
	 * @return int             <0 if KO, >0 if OK
	 */
	public function delete(User $user, $notrigger = false)
	{
		//return $this->deleteCommon($user, $notrigger, 1);
		return $this->deleteCommon($user, $notrigger);
	}

	/**
	 *  Delete a line of object in database
	 *
	 *	@param  User	$user       User that delete
	 *  @param	int		$idline		Id of line to delete
	 *  @param 	bool 	$notrigger  false=launch triggers after, true=disable triggers
	 *  @return int         		>0 if OK, <0 if KO
	 */
	public function deleteLine(User $user, $idline, $notrigger = false)
	{
		if ($this->status < 0) {
			$this->error = 'ErrorDeleteLineNotAllowedByObjectStatus';
			return -2;
		}

		return $this->deleteLineCommon($user, $idline, $notrigger);
	}

	/**
	 *  Return a link to the object card (with optionaly the picto)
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

		//Force disable tooltips
		if (! empty($conf->dol_no_mouse_hover)) $notooltip=1;

		$result = '';

		$label = '<u>' . $langs->trans("Domiciliations") . '</u>';
		$label.= '<br>';
		$label.= '<b>' . $langs->trans('Ref') . ':</b> ' . $this->ref;

		$url = dol_buildpath('/listes/domiciliations_card.php', 1).'?id='.$this->id;

		//Add param to save lastsearch_values or not
		if ($option != 'nolink') {
			$add_save_lastsearch_values=($save_lastsearch_value == 1 ? 1 : 0);
			if ($save_lastsearch_value == -1 && preg_match('/list\.php/', $_SERVER["PHP_SELF"])) $add_save_lastsearch_values=1;
			if ($add_save_lastsearch_values) $url.='&save_lastsearch_values=1';
		}

		$linkclose='';
		if (empty($notooltip)) {
			if (! empty($conf->global->MAIN_OPTIMIZEFORTEXTBROWSER)) {
				$label=$langs->trans("ShowDomiciliations");
				$linkclose.=' alt="'.dol_escape_htmltag($label, 1).'"';
			}
			$linkclose.=' title="'.dol_escape_htmltag($label, 1).'"';
			$linkclose.=' class="classfortooltip'.($morecss?' '.$morecss:'').'"';

			/*
			 $hookmanager->initHooks(array('domiciliationsdao'));
			 $parameters=array('id'=>$this->id);
			 //Note that $action and $object may have been modified by some hooks
			 $reshook=$hookmanager->executeHooks('getnomurltooltip',$parameters,$this,$action);
			 if ($reshook > 0) $linkclose = $hookmanager->resPrint;
			 */
		} else $linkclose = ($morecss?' class="'.$morecss.'"':'');

		$linkstart = '<a href="'.$url.'"';
		$linkstart.=$linkclose.'>';
		$linkend='</a>';

		$result .= $linkstart;
		if ($withpicto) $result.=img_object(($notooltip?'':$label), ($this->picto?$this->picto:'generic'), ($notooltip?(($withpicto != 2) ? 'class="paddingright"' : ''):'class="'.(($withpicto != 2) ? 'paddingright ' : '').'classfortooltip"'), 0, 0, $notooltip?0:1);
		if ($withpicto != 2) $result.= $this->ref;
		//if ($withpicto != 2) $result.=(($addlabel && $this->label) ? $sep . dol_trunc($this->label, ($addlabel > 1 ? $addlabel : 0)) : '');
		$result .= $linkend;

		global $action,$hookmanager;
		$hookmanager->initHooks(array('domiciliationsdao'));
		$parameters=array('id'=>$this->id, 'getnomurl'=>$result);
		//Note that $action and $object may have been modified by some hooks
		$reshook=$hookmanager->executeHooks('getNomUrl', $parameters, $this, $action);
		if ($reshook > 0) $result = $hookmanager->resPrint;
		else $result .= $hookmanager->resPrint;

		return $result;
	}

	/**
	 *  Return label of the status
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
	 *  Return the status
	 *
	 *  @param	int		$status        Id status
	 *  @param  int		$mode          0=long label, 1=short label, 2=Picto + short label, 3=Picto, 4=Picto + long label, 5=Short label + Picto, 6=Long label + Picto
	 *  @return string 			       Label of status
	 */
	public function LibStatut($status, $mode = 0)
	//phpcs:enable
	{
		if (is_null($status)) {
			return '';
		}


		if (empty($this->labelStatus) || empty($this->labelStatusShort)) {
			//$langs->load("listes");
			global $langs;
			$this->labelStatus[self::STATUS_DRAFT] = $langs->trans('Draft');
			$this->labelStatus[self::STATUS_VALIDATED] = $langs->trans('Enabled');
			$this->labelStatus[self::STATUS_CANCELED] = $langs->trans('Disabled');
			$this->labelStatusShort[self::STATUS_DRAFT] = $langs->transnoentitiesnoconv('Draft');
			$this->labelStatusShort[self::STATUS_VALIDATED] = $langs->transnoentitiesnoconv('Enabled');
			$this->labelStatusShort[self::STATUS_CANCELED] = $langs->transnoentitiesnoconv('Disabled');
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
		$sql = 'SELECT rowid, date_creation as datec, tms as datem,';
		$sql.= ' fk_user_creat, fk_user_modif';
		$sql.= ' FROM '.MAIN_DB_PREFIX.$this->table_element.' as t';
		$sql.= ' WHERE t.rowid = '.$id;
		$result=$this->db->query($sql);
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
	 * @return void
	 */
	public function initAsSpecimen()
	{
		$this->initAsSpecimenCommon();
	}

	/**
	 * 	Create an array of lines
	 *
	 * 	@return array|int		array of lines if OK, <0 if KO
	 */
	public function getLinesArray()
	{
		$this->lines=array();

		$objectline = new DomiciliationsLine($this->db);
		$result = $objectline->fetchAll('ASC', 'position', 0, 0, array('customsql'=>'fk_domiciliations = '.$this->id));

		if (is_numeric($result)) {
			$this->error = $this->error;
			$this->errors = $this->errors;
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

		if (!getDolGlobalString('LISTS_DOMICILIATIONS_ADDON')) {
			$conf->global->LISTS_DOMICILIATIONS_ADDON = 'mod_domiciliations_standard';
		}

		if (getDolGlobalString('LISTS_DOMICILIATIONS_ADDON')) {
			$mybool = false;

			$file = getDolGlobalString('LISTS_DOMICILIATIONS_ADDON').".php";
			//Include file with class
			$classname = getDolGlobalString('LISTS_DOMICILIATIONS_ADDON');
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
	 *  @param		Translate	$outputlangs	Language object used for translation
	 *  @param      int			$hidedetails    Hide details of lines
	 *  @param      int			$hidedesc       Hide description
	 *  @param      int			$hideref        Hide ref
	 *  @param      null|array  $moreparams     Array to provide more information
	 *  @return     int         				0 if KO, 1 if OK
	 */
	public function generateDocument($modele, $outputlangs, $hidedetails = 0, $hidedesc = 0, $hideref = 0, $moreparams = null)
	{
		global $conf,$langs;

		$langs->load("listes@listes");

		if (! dol_strlen($modele)) {
			$modele = 'standard';

			if ($this->modelpdf) {
				$modele = $this->modelpdf;
			} elseif (! empty($conf->global->DOMICILIATIONS_ADDON_PDF)) {
				$modele = $conf->global->DOMICILIATIONS_ADDON_PDF;
			}
		}

		$modelpath = "core/modules/listes/doc/";

		return $this->commonGenerateDocument($modelpath, $modele, $outputlangs, $hidedetails, $hidedesc, $hideref, $moreparams);
	}

	/**
	 * Action executed by scheduler
	 * CAN BE A CRON TASK. In such a case, parameters come from the schedule job setup field 'Parameters'
	 *
	 * @return	int			0 if OK, <>0 if KO (this function is used also by cron so only 0 is OK)
	 */
	public function doScheduledJob()
	{
		//$conf->global->SYSLOG_FILE = 'DOL_DATA_ROOT/dolibarr_mydedicatedlofile.log';
		global $conf, $langs;

		$error = 0;
		$this->output = '';
		$this->error='';

		dol_syslog(__METHOD__, LOG_DEBUG);

		$now = dol_now();

		//...
		$this->db->begin();

		$this->db->commit();

		return $error;
	}

	/**
	 *  Create badge number label tab Tird-Party
	 *
	 * @param  int     $id       Id of object
	 * @param  object  $obj      object
	 *
	 * @return $nbfunding      	Nb funding
	 */
	public function getcountForThird($id, $obj)
	{
		global $db;

		$nb = 0;

		$sql = "SELECT rowid, fk_soc, fk_banque FROM ".MAIN_DB_PREFIX.$obj->table_element;
		$sql .= " WHERE fk_soc = ".$id." OR fk_banque = ".$id;
		$resql = $this->db->query($sql);
		if ($resql) {
			$nb = $this->db->num_rows($resql);
		} else {
			dol_print_error($this->db);
		}

		return $nb;
	}
}
