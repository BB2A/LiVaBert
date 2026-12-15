<?php
/* Copyright (C) 2017		Laurent Destailleur 	<eldy@users.sourceforge.net>
 * Copyright (C) 2020-2025	Anthony Berton 			<anthony.berton@bb2a.fr>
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
 * \file        class/logiciels.class.php
 * \ingroup     listes
 * \brief       This file is a CRUD class file for Logiciels (Create/Read/Update/Delete)
 //Put here all includes required by your class file
 */
//require_once DOL_DOCUMENT_ROOT . '/societe/class/societe.class.php';
require_once DOL_DOCUMENT_ROOT . '/core/class/commonobject.class.php';
//require_once DOL_DOCUMENT_ROOT . '/product/class/product.class.php';

/**
 * Class for Logiciels
 */
class Logiciels extends CommonObject
{
	/**
	 * @var string ID of module.
	 */
	public $module = 'listes';

	/**
	 * @var string ID to identify managed object
	 */
	public $element = 'logiciels';

	/**
	 * @var string Name of table without prefix where object is stored
	 */
	public $table_element = 'listes_logiciels';

	/**
	 * @var int  Does logiciels support multicompany module ? 0=No test on entity, 1=Test with field entity, 2=Test with link by societe
	 */
	public $ismultientitymanaged = 0;

	/**
	 * @var int  Does logiciels support extrafields ? 0=No, 1=Yes
	 */
	public $isextrafieldmanaged = 1;

	/**
	 * @var string String with name of icon for logiciels. Must be the part after the 'object_' into object_logiciels.png
	 */
	public $picto = 'fa-compact-disc';

	const STATUS_DRAFT = 0;
	const STATUS_VALIDATED = 4;
	const STATUS_CANCELED = 9;


	/**
	 *  'type' if the field format ('integer', 'integer:Class:pathtoclass', 'varchar(x)', 'double(24,8)', 'text', 'html', 'datetime', 'timestamp', 'float')
	 *  'label' the translation key.
	 *  'enabled' is a condition when the field must be managed.
	 *  'visible' says if field is visible in list (Examples: 0=Not visible, 1=Visible on list and create/update/view forms, 2=Visible on list only, 3=Visible on create/update/view form only (not list), 4=Visible on list and update/view form only (not create). Using a negative value means field is not shown by default on list but can be selected for viewing)
	 *  'noteditable' says if field is not editable (1 or 0)
	 *  'notnull' is set to 1 if not null in database. Set to -1 if we must set data to null if empty ('' or 0).
	 *  'default' is a default value for creation (can still be replaced by the global setup of default values)
	 *  'index' if we want an index in database.
	 *  'foreignkey'=>'tablename.field' if the field is a foreign key (it is recommanded to name the field fk_...).
	 *  'position' is the sort order of field.
	 *  'searchall' is 1 if we want to search in this field when making a search from the quick search button.
	 *  'isameasure' must be set to 1 if you want to have a total on list for this field. Field type must be summable like integer or double(24,8).
	 *  'css' is the CSS style to use on field. For example: 'maxwidth200'
	 *  'help' is a string visible as a tooltip on field
	 *  'comment' is not used. You can store here any text of your choice. It is not used by application.
	 *  'showoncombobox' if value of the field must be visible into the label of the combobox that list record
	 *  'arraykeyval' to set list of value if type is a list of predefined values. For example: array("0"=>"Draft","1"=>"Active","-1"=>"Cancel")
	 //BEGIN MODULEBUILDER PROPERTIES
	 */
	/**
	 * @var array  Array with all fields and their property. Do not use it as a static var. It may be modified by constructor.
	 */
	public $fields=array(
		'rowid' => array('type'=>'integer', 'label'=>'TechnicalID', 'enabled'=>1, 'position'=>1, 'notnull'=>1, 'visible'=>-1, 'index'=>1, 'comment'=>"Id"),
		"entity" => array("type"=>"integer", "label"=>"entity", "enabled"=>"1", 'position'=>15, 'notnull'=>1, "visible"=>"0", "default"=>"1", "index"=>"1",),
		'ref' => array('type'=>'varchar(128)', 'label'=>'Ref', 'enabled'=>1, 'position'=>10, 'notnull'=>1, 'visible'=>-2, 'noteditable'=>'1', 'default'=>'LOGI-', 'index'=>1, 'searchall'=>1, 'showoncombobox'=>'1', 'comment'=>"Reference of object"),
		'fk_type' => array('type'=>'integer', 'label'=>'Type', 'enabled'=>1, 'position'=>15, 'notnull'=>1, 'visible'=>-1, 'default'=>'1', 'foreignkey'=>'c_listes_logiciels.rowid', 'arrayofkeyval'=>array(),),
		'fk_type_mat' => array('type'=>'integer', 'label'=>'Type matériel', 'enabled'=>1, 'position'=>20, 'notnull'=>1, 'visible'=>-1, 'default'=>'1', 'foreignkey'=>'c_listes_materiels.rowid', 'arrayofkeyval'=>array('1'=>'AUCUN', '2'=>'Ordinateur 1'),),
		'label' => array('type'=>'varchar(255)', 'label'=>'Label', 'enabled'=>1, 'position'=>30, 'notnull'=>-1, 'visible'=>1, 'foreignkey'=>'listes_pram_logiciel.rowid', 'searchall'=>1,),
		'type_licence' => array('type'=>'varchar(255)', 'label'=>'Type de licence', 'enabled'=>1, 'position'=>40, 'notnull'=>-1, 'visible'=>1,),
		'num_licence' => array('type'=>'varchar(128)', 'label'=>'Numéro de licence', 'enabled'=>1, 'position'=>45, 'notnull'=>-1, 'visible'=>1,),
		'version' => array('type'=>'varchar(128)', 'label'=>'Version', 'enabled'=>1, 'position'=>45, 'notnull'=>-1, 'visible'=>1,),
		'log_tiers' => array('type'=>'varchar(255)', 'label'=>'Logiciel tiers', 'enabled'=>1, 'position'=>45, 'notnull'=>-1, 'visible'=>1,),
		'log_tiers_version' => array('type'=>'varchar(128)', 'label'=>'Version tiers', 'enabled'=>1, 'position'=>45, 'notnull'=>-1, 'visible'=>1,),
		'fk_install_par' => array('type'=>'integer:User:user/class/user.class.php', 'label'=>'Installer par', 'enabled'=>1, 'position'=>45, 'notnull'=>-1, 'visible'=>1, 'foreignkey'=>'user.rowid',),
		'install_date' => array('type'=>'date', 'label'=>'Installation date', 'enabled'=>1, 'position'=>45, 'notnull'=>-1, 'visible'=>1,),
		"fk_soc" => array("type"=>"integer:Societe:societe/class/societe.class.php:1:((status:=:1) AND (entity:IN:__SHARED_ENTITIES__))", "label"=>"ThirdParty", "picto"=>"company", "enabled"=>"1", 'position'=>50, 'notnull'=>1, "visible"=>"-1", "alwayseditable"=>0, "index"=>"1", "css"=>"maxwidth500 widthcentpercentminusxx", "csslist"=>"tdoverflowmax150", "help"=>"Help_linkToOrganization", "validate"=>"1",),
		'port' => array('type'=>'varchar(19)', 'label'=>'Port', "picto"=>"door-open", 'enabled'=>1, 'position'=>55, 'notnull'=>-1, 'visible'=>1, 'searchall'=>1, 'help'=>"Séparer les ports par des virgules s'il y en a plusieurs.", 'showoncombobox'=>'1',),
		'description' => array('type'=>'html', 'label'=>'Description', 'enabled'=>1, 'position'=>60, 'notnull'=>-1, 'visible'=>3,),
		'date_creation' => array('type'=>'datetime', 'label'=>'DateCreation', 'enabled'=>1, 'position'=>500, 'notnull'=>1, 'visible'=>-2,),
		'tms' => array('type'=>'timestamp', 'label'=>'DateModification', 'enabled'=>1, 'position'=>501, 'notnull'=>0, 'visible'=>-2,),
		'fk_user_creat' => array('type'=>'integer:User:user/class/user.class.php', 'label'=>'UserAuthor', 'enabled'=>1, 'position'=>510, 'notnull'=>1, 'visible'=>-2, 'foreignkey'=>'user.rowid',),
		'fk_user_modif' => array('type'=>'integer:User:user/class/user.class.php', 'label'=>'UserModif', 'enabled'=>1, 'position'=>511, 'notnull'=>-1, 'visible'=>-2,),
		'import_key' => array('type'=>'varchar(14)', 'label'=>'ImportId', 'enabled'=>1, 'position'=>1000, 'notnull'=>-1, 'visible'=>-1,),
		'status' => array('type'=>'integer', 'label'=>'Status', 'enabled'=>1, 'position'=>1000, 'notnull'=>1, 'visible'=>1, 'default'=>'4', 'index'=>1, 'arrayofkeyval'=>array('0'=>'Brouillon', '4'=>'Actif', '5'=>'Désactivé', '9'=>'Annul&eacute;'),),
	);
	public $rowid;
	public $ref;
	public $fk_type;
	public $fk_type_mat;
	public $label;
	public $type_licence;
	public $num_licence;
	public $version;
	public $log_tiers;
	public $log_tiers_version;
	public $fk_install_par;
	public $install_date;
	public $fk_soc;
	public $port;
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
	 //public $table_element_line = 'listes_logicielsline';
	 */

	/**
	 * @var int    Field with ID of parent key if this field has a parent
	 //public $fk_element = 'fk_logiciels';
	 */

	/**
	 * @var int    Name of subtable class that manage subtable lines
	 //public $class_element_line = 'Logicielsline';
	 */

	/**
	 * @var array	List of child tables. To test if we can delete object.
	 //protected $childtables=array();
	 */

	/**
	 * @var array	List of child tables. To know object to delete on cascade.
	 //protected $childtablesoncascade=array('listes_logicielsdet');
	 */

	/**
	 * @var LogicielsLine[]     Array of subtable lines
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

		// Backward compatibility
		$this->db = $db;
		if (DOL_VERSION < '17.0.0') {
			$this->fields['fk_soc']['type'] = 'integer:Societe:societe/class/societe.class.php:1:status=1 AND entity IN (__SHARED_ENTITIES__)';
		}
		if (empty($conf->global->MAIN_SHOW_TECHNICAL_ID) && isset($this->fields['rowid'])) $this->fields['rowid']['visible']=0;
		// Use the configured default software type
		if (empty($conf->multicompany->enabled) && isset($this->fields['entity'])) $this->fields['entity']['enabled']=0;
		if (!empty($conf->global->LISTS_DEFAULT_SOFTWARES_TYPE)) {
			$sql = 'SELECT c.rowid, c.code';
			$sql.= ' FROM '.MAIN_DB_PREFIX.'c_listes_identifiants as c';
			$sql.= ' WHERE c.active = 1 AND c.code="'.$conf->global->LISTS_DEFAULT_SOFTWARES_TYPE.'"';

			$resql = $db->query($sql);

			if ($resql) {
				$obj = $db->fetch_object($resql);
				$this->fields['fk_type']['default'] = isset($obj->rowid) ? $obj->rowid : '';

				$db->free($resql);
			} else {
				dol_print_error($db);
			}
			// Use the configured default equipment type
		}
		if (!empty($conf->global->LISTS_DEFAULT_SOFTWARES_TYPE_MAT)) {
			$sql = 'SELECT c.rowid, c.code';
			$sql.= ' FROM '.MAIN_DB_PREFIX.'c_listes_materiels as c';
			$sql.= ' WHERE c.active = 1 AND c.code="'.$conf->global->LISTS_DEFAULT_IDENTIFIANT_TYPE_MAT.'"';

			$resql = $db->query($sql);

			if ($resql) {
				$obj = $db->fetch_object($resql);
				$this->fields['fk_type_mat']['default'] = $obj->rowid;

				$db->free($resql);
			} else {
				dol_print_error($db);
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
			//Chagement du dictionnaire type logiciels
		}
		$sql = 'SELECT c.rowid, c.code, c.label, c.active';
		$sql.= ' FROM '.MAIN_DB_PREFIX.'c_listes_logiciels as c';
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
			//Chagement du dictionnaire type mat
		}
		$sql = 'SELECT c.rowid, c.code, c.label, c.active';
		$sql.= ' FROM '.MAIN_DB_PREFIX.'c_listes_materiels as c';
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
				$this->fields['fk_type_mat']['arrayofkeyval'] = $arrayofkeyval;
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
	 * Check whether the object reference is available
	 *
	 * @param	$ref		Ref object
	 * @param	$soc		Third-Party id
	 * @return 0 = ok or -1 = nok
	 */
	public function verifDispo($ref, $soc)
	//phpcs:enable
	{
		$sql = "SELECT rowid FROM ".MAIN_DB_PREFIX."listes_logiciels";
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
	 * @param   User 	$user      	User that modifies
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

		$label = '<u>' . $langs->trans("Logiciels") . '</u>';
		$label.= '<br>';
		$label.= '<b>' . $langs->trans('Ref') . ':</b> ' . $this->ref;

		$url = dol_buildpath('/listes/logiciels_card.php', 1).'?id='.$this->id;

		//Add param to save lastsearch_values or not
		if ($option != 'nolink') {
			$add_save_lastsearch_values=($save_lastsearch_value == 1 ? 1 : 0);
			if ($save_lastsearch_value == -1 && preg_match('/list\.php/', $_SERVER["PHP_SELF"])) $add_save_lastsearch_values=1;
			if ($add_save_lastsearch_values) $url.='&save_lastsearch_values=1';
		}

		$linkclose='';
		if (empty($notooltip)) {
			if (! empty($conf->global->MAIN_OPTIMIZEFORTEXTBROWSER)) {
				$label=$langs->trans("ShowLogiciels");
				$linkclose.=' alt="'.dol_escape_htmltag($label, 1).'"';
			}
			$linkclose.=' title="'.dol_escape_htmltag($label, 1).'"';
			$linkclose.=' class="classfortooltip'.($morecss?' '.$morecss:'').'"';

			/*
			 $hookmanager->initHooks(array('logicielsdao'));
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
		$hookmanager->initHooks(array('logicielsdao'));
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

		$objectline = new LogicielsLine($this->db);
		$result = $objectline->fetchAll('ASC', 'position', 0, 0, array('customsql'=>'fk_logiciels = '.$this->id));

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


		if (!getDolGlobalString('LISTS_LOGICIELS_ADDON')) {
			$conf->global->LISTS_LOGICIELS_ADDON = 'mod_logiciels_standard';
		}

		if (getDolGlobalString('LISTS_LOGICIELS_ADDON')) {
			$mybool = false;

			$file = getDolGlobalString('LISTS_LOGICIELS_ADDON').".php";
			//Include file with class
			$classname = getDolGlobalString('LISTS_LOGICIELS_ADDON');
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
			} elseif (! empty($conf->global->SOFTWARES_ADDON_PDF)) {
				$modele = $conf->global->SOFTWARES_ADDON_PDF;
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

		$sql = "SELECT rowid, fk_soc FROM ".MAIN_DB_PREFIX.$obj->table_element;
		$sql .= " WHERE fk_soc = ".$id;
		$resql = $this->db->query($sql);
		if ($resql) {
			$nb = $this->db->num_rows($resql);
		} else {
			dol_print_error($this->db);
		}
		return $nb;
	}
}
