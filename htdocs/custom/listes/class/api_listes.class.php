<?php
/* Copyright (C) 2015		Jean-François Ferry		<jfefe@aternatik.fr>
 * Copyright (C) 2024-2025  Frédéric France			<frederic.france@free.fr>
 * Copyright (C) ---Replace with your own copyright and developer email---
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

use Luracast\Restler\RestException;

dol_include_once('/listes/class/domiciliations.class.php');
dol_include_once('/listes/class/identifiants.class.php');
dol_include_once('/listes/class/logiciels.class.php');
dol_include_once('/listes/class/spareparts.class.php');



/**
 * \file    htdocs/modulebuilder/template/class/api_mymodule.class.php
 * \ingroup mymodule
 * \brief   File for API management of myobject.
 */

/**
 * API class for mymodule myobject
 *
 * @access protected
 * @class  DolibarrApiAccess {@requires user,external}
 */
class MyModuleApi extends DolibarrApi
{
	/**
	 * @var MyObject {@type MyObject}
	 */
	/*
	 * @var mixed TODO: set type
	 */
	public $domiciliations;
	/*
	 * @var mixed TODO: set type
	 */
	public $identifiants;
	/*
	 * @var mixed TODO: set type
	 */
	public $logiciels;
	/*
	 * @var mixed TODO: set type
	 */
	public $spareparts;

	/**
	 * Constructor
	 *
	 * @url     GET /
	 */
	public function __construct()
	{
		global $db;
		$this->db = $db;
		$this->domiciliations = new Domiciliations($this->db);
		$this->identifiants = new Identifiants($this->db);
		$this->logiciels = new Logiciels($this->db);
		$this->spareparts = new spareparts($this->db);
	}


	/* BEGIN MODULEBUILDER API DOMICILIATIONS */
	/**
	 * Get properties of a domiciliations object
	 *
	 * Return an array with domiciliations information
	 *
	 * @param	int		$id				ID of domiciliations
	 * @return  Object					Object with cleaned properties
	 * @phan-return	Domiciliations			Object with cleaned properties
	 * @phpstan-return	Domiciliations			Object with cleaned properties
	 *
	 * @phan-return  Domiciliations
	 *
	 * @url	GET domiciliationss/{id}
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 */
	public function getDomiciliation($id)
	{
		if (!DolibarrApiAccess::$user->hasRight('listes', 'domiciliations', 'read')) {
			throw new RestException(403);
		}
		if (!DolibarrApi::_checkAccessToResource('domiciliations', $id, 'listes_domiciliations')) {
			throw new RestException(403, 'Access to instance id='.$id.' of object not allowed for login '.DolibarrApiAccess::$user->login);
		}

		$result = $this->domiciliations->fetch($id);
		if (!$result) {
			throw new RestException(404, 'Domiciliations not found');
		}

		return $this->_cleanObjectDatas($this->domiciliations);
	}


	/**
	 * List domiciliationss
	 *
	 * Get a list of domiciliationss
	 *
	 * @param 	string		   $sortfield			Sort field
	 * @param 	string		   $sortorder			Sort order
	 * @param 	int			   $limit				Limit for list
	 * @param 	int			   $page				Page number
	 * @param 	string         $sqlfilters          Other criteria to filter answers separated by a comma. Syntax example "(t.ref:like:'SO-%') and (t.date_creation:<:'20160101')"
	 * @param 	string		   $properties			Restrict the data returned to these properties. Ignored if empty. Comma separated list of properties names
	 * @return  array                               Array of Domiciliations objects
	 * @phan-return array<int,Domiciliations>
	 * @phpstan-return array<int,Domiciliations>
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 503 System error
	 *
	 * @url	GET /domiciliationss/
	 */
	public function indexDomiciliation($sortfield = "t.rowid", $sortorder = 'ASC', $limit = 100, $page = 0, $sqlfilters = '', $properties = '')
	{
		global $hookmanager;

		$obj_ret = array();
		$tmpobject = new Domiciliations($this->db);

		if (!DolibarrApiAccess::$user->hasRight('listes', 'domiciliations', 'read')) {
			throw new RestException(403);
		}

		$socid = DolibarrApiAccess::$user->socid ?: 0;

		//Set to 1 if there is a field socid in table of object
		$restrictonsocid = 0;

		// If the internal user must only see his customers, force searching by him
		$search_sale = 0;
		if ($restrictonsocid && !DolibarrApiAccess::$user->hasRight('societe', 'client', 'voir') && !$socid) {
			$search_sale = DolibarrApiAccess::$user->id;
		}
		if (!isModEnabled('societe')) {
			//If module thirdparty not enabled, sale representative is something that does not exists
			$search_sale = 0;
		}

		$sql = "SELECT t.rowid";
		$sql .= " FROM ".$this->db->prefix().$tmpobject->table_element." AS t";
		if (!empty($tmpobject->isextrafieldmanaged) && (int) $tmpobject->isextrafieldmanaged == 1) {
			//Modification VMR Global Solutions to include extrafields as search parameters in the API GET call, so we will be able to filter on extrafields
			$sql .= " LEFT JOIN ".$this->db->prefix().$tmpobject->table_element."_extrafields AS ef ON (ef.fk_object = t.rowid)";
		}
		if (!empty($tmpobject->ismultientitymanaged) && (int) $tmpobject->ismultientitymanaged == 1) {
			$sql .= " WHERE t.entity IN (".getEntity($tmpobject->element).")";
		} elseif (preg_match('/^\w+@\w+$/', (string) $tmpobject->ismultientitymanaged)) {
			$tmparray = explode('@', (string) $tmpobject->ismultientitymanaged);
			$sql .= " LEFT JOIN ".$this->db->prefix().$tmparray[1]." as pt ON t.".$tmparray[0]." = pt.rowid";
			$sql .= " WHERE pt.entity IN (".getEntity($tmpobject->element).")";
		} else {
			$sql .= " WHERE 1 = 1";
		}
		if ($restrictonsocid && $socid) {
			$sql .= " AND t.fk_soc = ".((int) $socid);
			//Search on sale representative
		}
		if ($search_sale && $search_sale != '-1') {
			if ($search_sale == -2) {
				$sql .= " AND NOT EXISTS (SELECT sc.fk_soc FROM ".$this->db->prefix()."societe_commerciaux as sc WHERE sc.fk_soc = t.fk_soc)";
			} elseif ($search_sale > 0) {
				$sql .= " AND EXISTS (SELECT sc.fk_soc FROM ".$this->db->prefix()."societe_commerciaux as sc WHERE sc.fk_soc = t.fk_soc AND sc.fk_user = ".((int) $search_sale).")";
			}
			//Add where from hooks and sqlfilters
		}
		$parameters = array('sqlfilters' => $sqlfilters, 'apiroute' => 'domiciliations', 'apimethod' => __METHOD__);
		$action = 'list';
		//Note that $action and $object may have been modified by hook
		$reshook = $hookmanager->executeHooks('printFieldListWhere', $parameters, $tmpobject, $action);
		if ($reshook > 0) {
			$sql = $hookmanager->resPrint;
		} elseif ($reshook == 0) {
			$sql .= $hookmanager->resPrint;
		}

		if ($sqlfilters) {
			$errormessage = '';
			$sql .= forgeSQLFromUniversalSearchCriteria($sqlfilters, $errormessage);
			if ($errormessage) {
				throw new RestException(400, 'Error when validating parameter sqlfilters -> '.$errormessage);
			}
		}

		$sql .= $this->db->order($sortfield, $sortorder);
		if ($limit) {
			if ($page < 0) {
				$page = 0;
			}
			$offset = $limit * $page;

			$sql .= $this->db->plimit($limit + 1, $offset);
		}

		$result = $this->db->query($sql);
		$i = 0;
		if ($result) {
			$num = $this->db->num_rows($result);
			$min = min($num, ($limit <= 0 ? $num : $limit));
			while ($i < $min) {
				$obj = $this->db->fetch_object($result);
				$tmp_object = new Domiciliations($this->db);
				if ($tmp_object->fetch($obj->rowid)) {
					$obj_ret[] = $this->_filterObjectProperties($this->_cleanObjectDatas($tmp_object), $properties);
				}
				$i++;
			}
		} else {
			throw new RestException(503, 'Error when retrieving domiciliations list: '.$this->db->lasterror());
		}

		return $obj_ret;
	}

	/**
	 * Create domiciliations object
	 *
	 * @param array $request_data   Request data
	 * @phan-param ?array<string,mixed> $request_data
	 * @phpstan-param ?array<string,mixed> $request_data
	 * @return int  				ID of domiciliations
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 500 System error
	 *
	 * @url	POST domiciliationss/
	 */
	public function postDomiciliation($request_data = null)
	{
		if (!DolibarrApiAccess::$user->hasRight('listes', 'domiciliations', 'write')) {
			throw new RestException(403);
			//Check mandatory fields
		}
		$result = $this->validateDomiciliation($request_data);

		foreach ($request_data as $field => $value) {
			//Add a mention of caller so on trigger called after action, we can filter to avoid a loop if we try to sync back again with the caller @phan-suppress-next-line PhanTypeInvalidDimOffset
			if ($field === 'caller') {
				$this->domiciliations->context['caller'] = sanitizeVal((string) $request_data['caller'], 'aZ09');
				continue;
			}

			if ($field == 'array_options' && is_array($value)) {
				foreach ($value as $index => $val) {
					$this->domiciliations->array_options[$index] = $this->_checkValForAPI('extrafields', $val, $this->domiciliations);
				}
				continue;
			}

			$this->domiciliations->$field = $this->_checkValForAPI((string) $field, $value, $this->domiciliations);
			//Clean data
		}
		// $this->domiciliations->abc = sanitizeVal($this->domiciliations->abc, 'alphanohtml');

		if ($this->domiciliations->create(DolibarrApiAccess::$user) < 0) {
			throw new RestException(500, "Error creating Domiciliations", array_merge(array($this->domiciliations->error), $this->domiciliations->errors));
		}
		return $this->domiciliations->id;
	}

	/**
	 * Update domiciliations
	 *
	 * @param 	int   		$id             Id of domiciliations to update
	 * @param 	array 		$request_data   Data
	 * @phan-param ?array<string,mixed>	$request_data
	 * @phpstan-param ?array<string,mixed>	$request_data
	 * @return 	Object						Object after update
	 * @phan-return Domiciliations
	 * @phpstan-return Domiciliations
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 * @throws RestException 500 System error
	 *
	 * @url	PUT domiciliationss/{id}
	 */
	public function putDomiciliation($id, $request_data = null)
	{
		if (!DolibarrApiAccess::$user->hasRight('listes', 'domiciliations', 'write')) {
			throw new RestException(403);
		}
		if (!DolibarrApi::_checkAccessToResource('domiciliations', $id, 'listes_domiciliations')) {
			throw new RestException(403, 'Access to instance id='.$this->domiciliations->id.' of object not allowed for login '.DolibarrApiAccess::$user->login);
		}

		$result = $this->domiciliations->fetch($id);
		if (!$result) {
			throw new RestException(404, 'Domiciliations not found');
		}

		foreach ($request_data as $field => $value) {
			if ($field == 'id') {
				continue;
			}
			//Add a mention of caller so on trigger called after action, we can filter to avoid a loop if we try to sync back again with the caller
			if ($field === 'caller') {
				$this->domiciliations->context['caller'] = sanitizeVal($request_data['caller'], 'aZ09');
				continue;
			}

			if ($field == 'array_options' && is_array($value)) {
				foreach ($value as $index => $val) {
					$this->domiciliations->array_options[$index] = $this->_checkValForAPI('extrafields', $val, $this->domiciliations);
				}
				continue;
			}

			if ($field == 'array_options' && is_array($value)) {
				foreach ($value as $index => $val) {
					$this->domiciliations->array_options[$index] = $this->_checkValForAPI($field, $val, $this->domiciliations);
				}
				continue;
			}

			$this->domiciliations->$field = $this->_checkValForAPI($field, $value, $this->domiciliations);
			//Clean data
		}
		// $this->domiciliations->abc = sanitizeVal($this->domiciliations->abc, 'alphanohtml');

		if ($this->domiciliations->update(DolibarrApiAccess::$user, 0) > 0) {
			return $this->get($id);
		} else {
			throw new RestException(500, $this->domiciliations->error);
		}
	}

	/**
	 * Delete domiciliations
	 *
	 * @param   int     $id   Domiciliations ID
	 * @return  array
	 * @phan-return array<string,array{code:int,message:string}>
	 * @phpstan-return array<string,array{code:int,message:string}>
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 * @throws RestException 409 Nothing to do
	 * @throws RestException 500 System error
	 *
	 * @url	DELETE domiciliationss/{id}
	 */
	public function deleteDomiciliation($id)
	{
		if (!DolibarrApiAccess::$user->hasRight('listes', 'domiciliations', 'delete')) {
			throw new RestException(403);
		}
		if (!DolibarrApi::_checkAccessToResource('domiciliations', $id, 'listes_domiciliations')) {
			throw new RestException(403, 'Access to instance id='.$this->domiciliations->id.' of object not allowed for login '.DolibarrApiAccess::$user->login);
		}

		$result = $this->domiciliations->fetch($id);
		if (!$result) {
			throw new RestException(404, 'Domiciliations not found');
		}

		if ($this->domiciliations->delete(DolibarrApiAccess::$user) == 0) {
			throw new RestException(409, 'Error when deleting Domiciliations : '.$this->domiciliations->error);
		} elseif ($this->domiciliations->delete(DolibarrApiAccess::$user) < 0) {
			throw new RestException(500, 'Error when deleting Domiciliations : '.$this->domiciliations->error);
		}

		return array(
			'success' => array(
				'code' => 200,
				'message' => 'Domiciliations deleted'
			)
		);
	}


	/**
	 * Validate fields before creating or updating object
	 *
	 * @param	array		$data   Array of data to validate
	 * @phan-param		?array<string,null|int|float|string> $data
	 * @phpstan-param	?array<string,null|int|float|string> $data
	 * @return	array
	 * @phan-return		array<string,null|int|float|string>|array{}
	 * @phpstan-return	array<string,null|int|float|string>|array{}
	 *
	 * @throws	RestException
	 */
	private function validateDomiciliation($data)
	{
		if (!is_array($data)) {
			$data = array();
		}
		$domiciliations = array();
		foreach ($this->domiciliations->fields as $field => $propfield) {
			if (in_array($field, array('rowid', 'entity', 'date_creation', 'tms', 'fk_user_creat')) || $propfield['notnull'] != 1) {
				//Not a mandatory field
				continue;
			}
			if (!isset($data[$field])) {
				throw new RestException(400, "$field field missing");
			}
			$domiciliations[$field] = $data[$field];
		}
		return $domiciliations;
	}

	/* END MODULEBUILDER API DOMICILIATIONS */


	/* BEGIN MODULEBUILDER API IDENTIFIANTS */
	/**
	 * Get properties of a identifiants object
	 *
	 * Return an array with identifiants information
	 *
	 * @param	int		$id				ID of identifiants
	 * @return  Object					Object with cleaned properties
	 * @phan-return	Identifiants			Object with cleaned properties
	 * @phpstan-return	Identifiants			Object with cleaned properties
	 *
	 * @phan-return  Identifiants
	 *
	 * @url	GET identifiantss/{id}
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 */
	public function getIdentifiant($id)
	{
		if (!DolibarrApiAccess::$user->hasRight('listes', 'identifiants', 'read')) {
			throw new RestException(403);
		}
		if (!DolibarrApi::_checkAccessToResource('identifiants', $id, 'listes_identifiants')) {
			throw new RestException(403, 'Access to instance id='.$id.' of object not allowed for login '.DolibarrApiAccess::$user->login);
		}

		$result = $this->identifiants->fetch($id);
		if (!$result) {
			throw new RestException(404, 'Identifiants not found');
		}

		return $this->_cleanObjectDatas($this->identifiants);
	}


	/**
	 * List identifiantss
	 *
	 * Get a list of identifiantss
	 *
	 * @param 	string		   $sortfield			Sort field
	 * @param 	string		   $sortorder			Sort order
	 * @param 	int			   $limit				Limit for list
	 * @param 	int			   $page				Page number
	 * @param 	string         $sqlfilters          Other criteria to filter answers separated by a comma. Syntax example "(t.ref:like:'SO-%') and (t.date_creation:<:'20160101')"
	 * @param 	string		   $properties			Restrict the data returned to these properties. Ignored if empty. Comma separated list of properties names
	 * @return  array                               Array of Identifiants objects
	 * @phan-return array<int,Identifiants>
	 * @phpstan-return array<int,Identifiants>
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 503 System error
	 *
	 * @url	GET /identifiantss/
	 */
	public function indexIdentifiant($sortfield = "t.rowid", $sortorder = 'ASC', $limit = 100, $page = 0, $sqlfilters = '', $properties = '')
	{
		global $hookmanager;

		$obj_ret = array();
		$tmpobject = new Identifiants($this->db);

		if (!DolibarrApiAccess::$user->hasRight('listes', 'identifiants', 'read')) {
			throw new RestException(403);
		}

		$socid = DolibarrApiAccess::$user->socid ?: 0;

		//Set to 1 if there is a field socid in table of object
		$restrictonsocid = 0;

		// If the internal user must only see his customers, force searching by him
		$search_sale = 0;
		if ($restrictonsocid && !DolibarrApiAccess::$user->hasRight('societe', 'client', 'voir') && !$socid) {
			$search_sale = DolibarrApiAccess::$user->id;
		}
		if (!isModEnabled('societe')) {
			//If module thirdparty not enabled, sale representative is something that does not exists
			$search_sale = 0;
		}

		$sql = "SELECT t.rowid";
		$sql .= " FROM ".$this->db->prefix().$tmpobject->table_element." AS t";
		if (!empty($tmpobject->isextrafieldmanaged) && (int) $tmpobject->isextrafieldmanaged == 1) {
			//Modification VMR Global Solutions to include extrafields as search parameters in the API GET call, so we will be able to filter on extrafields
			$sql .= " LEFT JOIN ".$this->db->prefix().$tmpobject->table_element."_extrafields AS ef ON (ef.fk_object = t.rowid)";
		}
		if (!empty($tmpobject->ismultientitymanaged) && (int) $tmpobject->ismultientitymanaged == 1) {
			$sql .= " WHERE t.entity IN (".getEntity($tmpobject->element).")";
		} elseif (preg_match('/^\w+@\w+$/', (string) $tmpobject->ismultientitymanaged)) {
			$tmparray = explode('@', (string) $tmpobject->ismultientitymanaged);
			$sql .= " LEFT JOIN ".$this->db->prefix().$tmparray[1]." as pt ON t.".$tmparray[0]." = pt.rowid";
			$sql .= " WHERE pt.entity IN (".getEntity($tmpobject->element).")";
		} else {
			$sql .= " WHERE 1 = 1";
		}
		if ($restrictonsocid && $socid) {
			$sql .= " AND t.fk_soc = ".((int) $socid);
			//Search on sale representative
		}
		if ($search_sale && $search_sale != '-1') {
			if ($search_sale == -2) {
				$sql .= " AND NOT EXISTS (SELECT sc.fk_soc FROM ".$this->db->prefix()."societe_commerciaux as sc WHERE sc.fk_soc = t.fk_soc)";
			} elseif ($search_sale > 0) {
				$sql .= " AND EXISTS (SELECT sc.fk_soc FROM ".$this->db->prefix()."societe_commerciaux as sc WHERE sc.fk_soc = t.fk_soc AND sc.fk_user = ".((int) $search_sale).")";
			}
			//Add where from hooks and sqlfilters
		}
		$parameters = array('sqlfilters' => $sqlfilters, 'apiroute' => 'identifiants', 'apimethod' => __METHOD__);
		$action = 'list';
		//Note that $action and $object may have been modified by hook
		$reshook = $hookmanager->executeHooks('printFieldListWhere', $parameters, $tmpobject, $action);
		if ($reshook > 0) {
			$sql = $hookmanager->resPrint;
		} elseif ($reshook == 0) {
			$sql .= $hookmanager->resPrint;
		}

		if ($sqlfilters) {
			$errormessage = '';
			$sql .= forgeSQLFromUniversalSearchCriteria($sqlfilters, $errormessage);
			if ($errormessage) {
				throw new RestException(400, 'Error when validating parameter sqlfilters -> '.$errormessage);
			}
		}

		$sql .= $this->db->order($sortfield, $sortorder);
		if ($limit) {
			if ($page < 0) {
				$page = 0;
			}
			$offset = $limit * $page;

			$sql .= $this->db->plimit($limit + 1, $offset);
		}

		$result = $this->db->query($sql);
		$i = 0;
		if ($result) {
			$num = $this->db->num_rows($result);
			$min = min($num, ($limit <= 0 ? $num : $limit));
			while ($i < $min) {
				$obj = $this->db->fetch_object($result);
				$tmp_object = new Identifiants($this->db);
				if ($tmp_object->fetch($obj->rowid)) {
					$obj_ret[] = $this->_filterObjectProperties($this->_cleanObjectDatas($tmp_object), $properties);
				}
				$i++;
			}
		} else {
			throw new RestException(503, 'Error when retrieving identifiants list: '.$this->db->lasterror());
		}

		return $obj_ret;
	}

	/**
	 * Create identifiants object
	 *
	 * @param array $request_data   Request data
	 * @phan-param ?array<string,mixed> $request_data
	 * @phpstan-param ?array<string,mixed> $request_data
	 * @return int  				ID of identifiants
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 500 System error
	 *
	 * @url	POST identifiantss/
	 */
	public function postIdentifiant($request_data = null)
	{
		if (!DolibarrApiAccess::$user->hasRight('listes', 'identifiants', 'write')) {
			throw new RestException(403);
			//Check mandatory fields
		}
		$result = $this->validateIdentifiant($request_data);

		foreach ($request_data as $field => $value) {
			//Add a mention of caller so on trigger called after action, we can filter to avoid a loop if we try to sync back again with the caller @phan-suppress-next-line PhanTypeInvalidDimOffset
			if ($field === 'caller') {
				$this->identifiants->context['caller'] = sanitizeVal((string) $request_data['caller'], 'aZ09');
				continue;
			}

			if ($field == 'array_options' && is_array($value)) {
				foreach ($value as $index => $val) {
					$this->identifiants->array_options[$index] = $this->_checkValForAPI('extrafields', $val, $this->identifiants);
				}
				continue;
			}

			$this->identifiants->$field = $this->_checkValForAPI((string) $field, $value, $this->identifiants);
			//Clean data
		}
		// $this->identifiants->abc = sanitizeVal($this->identifiants->abc, 'alphanohtml');

		if ($this->identifiants->create(DolibarrApiAccess::$user) < 0) {
			throw new RestException(500, "Error creating Identifiants", array_merge(array($this->identifiants->error), $this->identifiants->errors));
		}
		return $this->identifiants->id;
	}

	/**
	 * Update identifiants
	 *
	 * @param 	int   		$id             Id of identifiants to update
	 * @param 	array 		$request_data   Data
	 * @phan-param ?array<string,mixed>	$request_data
	 * @phpstan-param ?array<string,mixed>	$request_data
	 * @return 	Object						Object after update
	 * @phan-return Identifiants
	 * @phpstan-return Identifiants
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 * @throws RestException 500 System error
	 *
	 * @url	PUT identifiantss/{id}
	 */
	public function putIdentifiant($id, $request_data = null)
	{
		if (!DolibarrApiAccess::$user->hasRight('listes', 'identifiants', 'write')) {
			throw new RestException(403);
		}
		if (!DolibarrApi::_checkAccessToResource('identifiants', $id, 'listes_identifiants')) {
			throw new RestException(403, 'Access to instance id='.$this->identifiants->id.' of object not allowed for login '.DolibarrApiAccess::$user->login);
		}

		$result = $this->identifiants->fetch($id);
		if (!$result) {
			throw new RestException(404, 'Identifiants not found');
		}

		foreach ($request_data as $field => $value) {
			if ($field == 'id') {
				continue;
			}
			//Add a mention of caller so on trigger called after action, we can filter to avoid a loop if we try to sync back again with the caller
			if ($field === 'caller') {
				$this->identifiants->context['caller'] = sanitizeVal($request_data['caller'], 'aZ09');
				continue;
			}

			if ($field == 'array_options' && is_array($value)) {
				foreach ($value as $index => $val) {
					$this->identifiants->array_options[$index] = $this->_checkValForAPI('extrafields', $val, $this->identifiants);
				}
				continue;
			}

			if ($field == 'array_options' && is_array($value)) {
				foreach ($value as $index => $val) {
					$this->identifiants->array_options[$index] = $this->_checkValForAPI($field, $val, $this->identifiants);
				}
				continue;
			}

			$this->identifiants->$field = $this->_checkValForAPI($field, $value, $this->identifiants);
			//Clean data
		}
		// $this->identifiants->abc = sanitizeVal($this->identifiants->abc, 'alphanohtml');

		if ($this->identifiants->update(DolibarrApiAccess::$user, 0) > 0) {
			return $this->get($id);
		} else {
			throw new RestException(500, $this->identifiants->error);
		}
	}

	/**
	 * Delete identifiants
	 *
	 * @param   int     $id   Identifiants ID
	 * @return  array
	 * @phan-return array<string,array{code:int,message:string}>
	 * @phpstan-return array<string,array{code:int,message:string}>
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 * @throws RestException 409 Nothing to do
	 * @throws RestException 500 System error
	 *
	 * @url	DELETE identifiantss/{id}
	 */
	public function deleteIdentifiant($id)
	{
		if (!DolibarrApiAccess::$user->hasRight('listes', 'identifiants', 'delete')) {
			throw new RestException(403);
		}
		if (!DolibarrApi::_checkAccessToResource('identifiants', $id, 'listes_identifiants')) {
			throw new RestException(403, 'Access to instance id='.$this->identifiants->id.' of object not allowed for login '.DolibarrApiAccess::$user->login);
		}

		$result = $this->identifiants->fetch($id);
		if (!$result) {
			throw new RestException(404, 'Identifiants not found');
		}

		if ($this->identifiants->delete(DolibarrApiAccess::$user) == 0) {
			throw new RestException(409, 'Error when deleting Identifiants : '.$this->identifiants->error);
		} elseif ($this->identifiants->delete(DolibarrApiAccess::$user) < 0) {
			throw new RestException(500, 'Error when deleting Identifiants : '.$this->identifiants->error);
		}

		return array(
			'success' => array(
				'code' => 200,
				'message' => 'Identifiants deleted'
			)
		);
	}


	/**
	 * Validate fields before creating or updating object
	 *
	 * @param	array		$data   Array of data to validate
	 * @phan-param		?array<string,null|int|float|string> $data
	 * @phpstan-param	?array<string,null|int|float|string> $data
	 * @return	array
	 * @phan-return		array<string,null|int|float|string>|array{}
	 * @phpstan-return	array<string,null|int|float|string>|array{}
	 *
	 * @throws	RestException
	 */
	private function validateIdentifiant($data)
	{
		if (!is_array($data)) {
			$data = array();
		}
		$identifiants = array();
		foreach ($this->identifiants->fields as $field => $propfield) {
			if (in_array($field, array('rowid', 'entity', 'date_creation', 'tms', 'fk_user_creat')) || $propfield['notnull'] != 1) {
				//Not a mandatory field
				continue;
			}
			if (!isset($data[$field])) {
				throw new RestException(400, "$field field missing");
			}
			$identifiants[$field] = $data[$field];
		}
		return $identifiants;
	}

	/* END MODULEBUILDER API IDENTIFIANTS */


	/* BEGIN MODULEBUILDER API LOGICIELS */
	/**
	 * Get properties of a logiciels object
	 *
	 * Return an array with logiciels information
	 *
	 * @param	int		$id				ID of logiciels
	 * @return  Object					Object with cleaned properties
	 * @phan-return	Logiciels			Object with cleaned properties
	 * @phpstan-return	Logiciels			Object with cleaned properties
	 *
	 * @phan-return  Logiciels
	 *
	 * @url	GET logicielss/{id}
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 */
	public function getLogiciel($id)
	{
		if (!DolibarrApiAccess::$user->hasRight('listes', 'logiciels', 'read')) {
			throw new RestException(403);
		}
		if (!DolibarrApi::_checkAccessToResource('logiciels', $id, 'listes_logiciels')) {
			throw new RestException(403, 'Access to instance id='.$id.' of object not allowed for login '.DolibarrApiAccess::$user->login);
		}

		$result = $this->logiciels->fetch($id);
		if (!$result) {
			throw new RestException(404, 'Logiciels not found');
		}

		return $this->_cleanObjectDatas($this->logiciels);
	}


	/**
	 * List logicielss
	 *
	 * Get a list of logicielss
	 *
	 * @param 	string		   $sortfield			Sort field
	 * @param 	string		   $sortorder			Sort order
	 * @param 	int			   $limit				Limit for list
	 * @param 	int			   $page				Page number
	 * @param 	string         $sqlfilters          Other criteria to filter answers separated by a comma. Syntax example "(t.ref:like:'SO-%') and (t.date_creation:<:'20160101')"
	 * @param 	string		   $properties			Restrict the data returned to these properties. Ignored if empty. Comma separated list of properties names
	 * @return  array                               Array of Logiciels objects
	 * @phan-return array<int,Logiciels>
	 * @phpstan-return array<int,Logiciels>
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 503 System error
	 *
	 * @url	GET /logicielss/
	 */
	public function indexLogiciel($sortfield = "t.rowid", $sortorder = 'ASC', $limit = 100, $page = 0, $sqlfilters = '', $properties = '')
	{
		global $hookmanager;

		$obj_ret = array();
		$tmpobject = new Logiciels($this->db);

		if (!DolibarrApiAccess::$user->hasRight('listes', 'logiciels', 'read')) {
			throw new RestException(403);
		}

		$socid = DolibarrApiAccess::$user->socid ?: 0;

		//Set to 1 if there is a field socid in table of object
		$restrictonsocid = 0;

		// If the internal user must only see his customers, force searching by him
		$search_sale = 0;
		if ($restrictonsocid && !DolibarrApiAccess::$user->hasRight('societe', 'client', 'voir') && !$socid) {
			$search_sale = DolibarrApiAccess::$user->id;
		}
		if (!isModEnabled('societe')) {
			//If module thirdparty not enabled, sale representative is something that does not exists
			$search_sale = 0;
		}

		$sql = "SELECT t.rowid";
		$sql .= " FROM ".$this->db->prefix().$tmpobject->table_element." AS t";
		if (!empty($tmpobject->isextrafieldmanaged) && (int) $tmpobject->isextrafieldmanaged == 1) {
			//Modification VMR Global Solutions to include extrafields as search parameters in the API GET call, so we will be able to filter on extrafields
			$sql .= " LEFT JOIN ".$this->db->prefix().$tmpobject->table_element."_extrafields AS ef ON (ef.fk_object = t.rowid)";
		}
		if (!empty($tmpobject->ismultientitymanaged) && (int) $tmpobject->ismultientitymanaged == 1) {
			$sql .= " WHERE t.entity IN (".getEntity($tmpobject->element).")";
		} elseif (preg_match('/^\w+@\w+$/', (string) $tmpobject->ismultientitymanaged)) {
			$tmparray = explode('@', (string) $tmpobject->ismultientitymanaged);
			$sql .= " LEFT JOIN ".$this->db->prefix().$tmparray[1]." as pt ON t.".$tmparray[0]." = pt.rowid";
			$sql .= " WHERE pt.entity IN (".getEntity($tmpobject->element).")";
		} else {
			$sql .= " WHERE 1 = 1";
		}
		if ($restrictonsocid && $socid) {
			$sql .= " AND t.fk_soc = ".((int) $socid);
			//Search on sale representative
		}
		if ($search_sale && $search_sale != '-1') {
			if ($search_sale == -2) {
				$sql .= " AND NOT EXISTS (SELECT sc.fk_soc FROM ".$this->db->prefix()."societe_commerciaux as sc WHERE sc.fk_soc = t.fk_soc)";
			} elseif ($search_sale > 0) {
				$sql .= " AND EXISTS (SELECT sc.fk_soc FROM ".$this->db->prefix()."societe_commerciaux as sc WHERE sc.fk_soc = t.fk_soc AND sc.fk_user = ".((int) $search_sale).")";
			}
			//Add where from hooks and sqlfilters
		}
		$parameters = array('sqlfilters' => $sqlfilters, 'apiroute' => 'logiciels', 'apimethod' => __METHOD__);
		$action = 'list';
		//Note that $action and $object may have been modified by hook
		$reshook = $hookmanager->executeHooks('printFieldListWhere', $parameters, $tmpobject, $action);
		if ($reshook > 0) {
			$sql = $hookmanager->resPrint;
		} elseif ($reshook == 0) {
			$sql .= $hookmanager->resPrint;
		}

		if ($sqlfilters) {
			$errormessage = '';
			$sql .= forgeSQLFromUniversalSearchCriteria($sqlfilters, $errormessage);
			if ($errormessage) {
				throw new RestException(400, 'Error when validating parameter sqlfilters -> '.$errormessage);
			}
		}

		$sql .= $this->db->order($sortfield, $sortorder);
		if ($limit) {
			if ($page < 0) {
				$page = 0;
			}
			$offset = $limit * $page;

			$sql .= $this->db->plimit($limit + 1, $offset);
		}

		$result = $this->db->query($sql);
		$i = 0;
		if ($result) {
			$num = $this->db->num_rows($result);
			$min = min($num, ($limit <= 0 ? $num : $limit));
			while ($i < $min) {
				$obj = $this->db->fetch_object($result);
				$tmp_object = new Logiciels($this->db);
				if ($tmp_object->fetch($obj->rowid)) {
					$obj_ret[] = $this->_filterObjectProperties($this->_cleanObjectDatas($tmp_object), $properties);
				}
				$i++;
			}
		} else {
			throw new RestException(503, 'Error when retrieving logiciels list: '.$this->db->lasterror());
		}

		return $obj_ret;
	}

	/**
	 * Create logiciels object
	 *
	 * @param array $request_data   Request data
	 * @phan-param ?array<string,mixed> $request_data
	 * @phpstan-param ?array<string,mixed> $request_data
	 * @return int  				ID of logiciels
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 500 System error
	 *
	 * @url	POST logicielss/
	 */
	public function postLogiciel($request_data = null)
	{
		if (!DolibarrApiAccess::$user->hasRight('listes', 'logiciels', 'write')) {
			throw new RestException(403);
			//Check mandatory fields
		}
		$result = $this->validateLogiciel($request_data);

		foreach ($request_data as $field => $value) {
			//Add a mention of caller so on trigger called after action, we can filter to avoid a loop if we try to sync back again with the caller @phan-suppress-next-line PhanTypeInvalidDimOffset
			if ($field === 'caller') {
				$this->logiciels->context['caller'] = sanitizeVal((string) $request_data['caller'], 'aZ09');
				continue;
			}

			if ($field == 'array_options' && is_array($value)) {
				foreach ($value as $index => $val) {
					$this->logiciels->array_options[$index] = $this->_checkValForAPI('extrafields', $val, $this->logiciels);
				}
				continue;
			}

			$this->logiciels->$field = $this->_checkValForAPI((string) $field, $value, $this->logiciels);
			//Clean data
		}
		// $this->logiciels->abc = sanitizeVal($this->logiciels->abc, 'alphanohtml');

		if ($this->logiciels->create(DolibarrApiAccess::$user) < 0) {
			throw new RestException(500, "Error creating Logiciels", array_merge(array($this->logiciels->error), $this->logiciels->errors));
		}
		return $this->logiciels->id;
	}

	/**
	 * Update logiciels
	 *
	 * @param 	int   		$id             Id of logiciels to update
	 * @param 	array 		$request_data   Data
	 * @phan-param ?array<string,mixed>	$request_data
	 * @phpstan-param ?array<string,mixed>	$request_data
	 * @return 	Object						Object after update
	 * @phan-return Logiciels
	 * @phpstan-return Logiciels
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 * @throws RestException 500 System error
	 *
	 * @url	PUT logicielss/{id}
	 */
	public function putLogiciel($id, $request_data = null)
	{
		if (!DolibarrApiAccess::$user->hasRight('listes', 'logiciels', 'write')) {
			throw new RestException(403);
		}
		if (!DolibarrApi::_checkAccessToResource('logiciels', $id, 'listes_logiciels')) {
			throw new RestException(403, 'Access to instance id='.$this->logiciels->id.' of object not allowed for login '.DolibarrApiAccess::$user->login);
		}

		$result = $this->logiciels->fetch($id);
		if (!$result) {
			throw new RestException(404, 'Logiciels not found');
		}

		foreach ($request_data as $field => $value) {
			if ($field == 'id') {
				continue;
			}
			//Add a mention of caller so on trigger called after action, we can filter to avoid a loop if we try to sync back again with the caller
			if ($field === 'caller') {
				$this->logiciels->context['caller'] = sanitizeVal($request_data['caller'], 'aZ09');
				continue;
			}

			if ($field == 'array_options' && is_array($value)) {
				foreach ($value as $index => $val) {
					$this->logiciels->array_options[$index] = $this->_checkValForAPI('extrafields', $val, $this->logiciels);
				}
				continue;
			}

			if ($field == 'array_options' && is_array($value)) {
				foreach ($value as $index => $val) {
					$this->logiciels->array_options[$index] = $this->_checkValForAPI($field, $val, $this->logiciels);
				}
				continue;
			}

			$this->logiciels->$field = $this->_checkValForAPI($field, $value, $this->logiciels);
			//Clean data
		}
		// $this->logiciels->abc = sanitizeVal($this->logiciels->abc, 'alphanohtml');

		if ($this->logiciels->update(DolibarrApiAccess::$user, 0) > 0) {
			return $this->get($id);
		} else {
			throw new RestException(500, $this->logiciels->error);
		}
	}

	/**
	 * Delete logiciels
	 *
	 * @param   int     $id   Logiciels ID
	 * @return  array
	 * @phan-return array<string,array{code:int,message:string}>
	 * @phpstan-return array<string,array{code:int,message:string}>
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 * @throws RestException 409 Nothing to do
	 * @throws RestException 500 System error
	 *
	 * @url	DELETE logicielss/{id}
	 */
	public function deleteLogiciel($id)
	{
		if (!DolibarrApiAccess::$user->hasRight('listes', 'logiciels', 'delete')) {
			throw new RestException(403);
		}
		if (!DolibarrApi::_checkAccessToResource('logiciels', $id, 'listes_logiciels')) {
			throw new RestException(403, 'Access to instance id='.$this->logiciels->id.' of object not allowed for login '.DolibarrApiAccess::$user->login);
		}

		$result = $this->logiciels->fetch($id);
		if (!$result) {
			throw new RestException(404, 'Logiciels not found');
		}

		if ($this->logiciels->delete(DolibarrApiAccess::$user) == 0) {
			throw new RestException(409, 'Error when deleting Logiciels : '.$this->logiciels->error);
		} elseif ($this->logiciels->delete(DolibarrApiAccess::$user) < 0) {
			throw new RestException(500, 'Error when deleting Logiciels : '.$this->logiciels->error);
		}

		return array(
			'success' => array(
				'code' => 200,
				'message' => 'Logiciels deleted'
			)
		);
	}


	/**
	 * Validate fields before creating or updating object
	 *
	 * @param	array		$data   Array of data to validate
	 * @phan-param		?array<string,null|int|float|string> $data
	 * @phpstan-param	?array<string,null|int|float|string> $data
	 * @return	array
	 * @phan-return		array<string,null|int|float|string>|array{}
	 * @phpstan-return	array<string,null|int|float|string>|array{}
	 *
	 * @throws	RestException
	 */
	private function validateLogiciel($data)
	{
		if (!is_array($data)) {
			$data = array();
		}
		$logiciels = array();
		foreach ($this->logiciels->fields as $field => $propfield) {
			if (in_array($field, array('rowid', 'entity', 'date_creation', 'tms', 'fk_user_creat')) || $propfield['notnull'] != 1) {
				//Not a mandatory field
				continue;
			}
			if (!isset($data[$field])) {
				throw new RestException(400, "$field field missing");
			}
			$logiciels[$field] = $data[$field];
		}
		return $logiciels;
	}

	/* END MODULEBUILDER API LOGICIELS */


	/* BEGIN MODULEBUILDER API SPAREPARTS */
	/**
	 * Get properties of a spareparts object
	 *
	 * Return an array with spareparts information
	 *
	 * @param	int		$id				ID of spareparts
	 * @return  Object					Object with cleaned properties
	 * @phan-return	spareparts			Object with cleaned properties
	 * @phpstan-return	spareparts			Object with cleaned properties
	 *
	 * @phan-return  spareparts
	 *
	 * @url	GET sparepartss/{id}
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 */
	public function getSparepart($id)
	{
		if (!DolibarrApiAccess::$user->hasRight('listes', 'spareparts', 'read')) {
			throw new RestException(403);
		}
		if (!DolibarrApi::_checkAccessToResource('spareparts', $id, 'listes_spareparts')) {
			throw new RestException(403, 'Access to instance id='.$id.' of object not allowed for login '.DolibarrApiAccess::$user->login);
		}

		$result = $this->spareparts->fetch($id);
		if (!$result) {
			throw new RestException(404, 'spareparts not found');
		}

		return $this->_cleanObjectDatas($this->spareparts);
	}


	/**
	 * List sparepartss
	 *
	 * Get a list of sparepartss
	 *
	 * @param 	string		   $sortfield			Sort field
	 * @param 	string		   $sortorder			Sort order
	 * @param 	int			   $limit				Limit for list
	 * @param 	int			   $page				Page number
	 * @param 	string         $sqlfilters          Other criteria to filter answers separated by a comma. Syntax example "(t.ref:like:'SO-%') and (t.date_creation:<:'20160101')"
	 * @param 	string		   $properties			Restrict the data returned to these properties. Ignored if empty. Comma separated list of properties names
	 * @return  array                               Array of spareparts objects
	 * @phan-return array<int,spareparts>
	 * @phpstan-return array<int,spareparts>
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 503 System error
	 *
	 * @url	GET /sparepartss/
	 */
	public function indexSparepart($sortfield = "t.rowid", $sortorder = 'ASC', $limit = 100, $page = 0, $sqlfilters = '', $properties = '')
	{
		global $hookmanager;

		$obj_ret = array();
		$tmpobject = new spareparts($this->db);

		if (!DolibarrApiAccess::$user->hasRight('listes', 'spareparts', 'read')) {
			throw new RestException(403);
		}

		$socid = DolibarrApiAccess::$user->socid ?: 0;

		//Set to 1 if there is a field socid in table of object
		$restrictonsocid = 0;

		// If the internal user must only see his customers, force searching by him
		$search_sale = 0;
		if ($restrictonsocid && !DolibarrApiAccess::$user->hasRight('societe', 'client', 'voir') && !$socid) {
			$search_sale = DolibarrApiAccess::$user->id;
		}
		if (!isModEnabled('societe')) {
			//If module thirdparty not enabled, sale representative is something that does not exists
			$search_sale = 0;
		}

		$sql = "SELECT t.rowid";
		$sql .= " FROM ".$this->db->prefix().$tmpobject->table_element." AS t";
		if (!empty($tmpobject->isextrafieldmanaged) && (int) $tmpobject->isextrafieldmanaged == 1) {
			//Modification VMR Global Solutions to include extrafields as search parameters in the API GET call, so we will be able to filter on extrafields
			$sql .= " LEFT JOIN ".$this->db->prefix().$tmpobject->table_element."_extrafields AS ef ON (ef.fk_object = t.rowid)";
		}
		if (!empty($tmpobject->ismultientitymanaged) && (int) $tmpobject->ismultientitymanaged == 1) {
			$sql .= " WHERE t.entity IN (".getEntity($tmpobject->element).")";
		} elseif (preg_match('/^\w+@\w+$/', (string) $tmpobject->ismultientitymanaged)) {
			$tmparray = explode('@', (string) $tmpobject->ismultientitymanaged);
			$sql .= " LEFT JOIN ".$this->db->prefix().$tmparray[1]." as pt ON t.".$tmparray[0]." = pt.rowid";
			$sql .= " WHERE pt.entity IN (".getEntity($tmpobject->element).")";
		} else {
			$sql .= " WHERE 1 = 1";
		}
		if ($restrictonsocid && $socid) {
			$sql .= " AND t.fk_soc = ".((int) $socid);
			//Search on sale representative
		}
		if ($search_sale && $search_sale != '-1') {
			if ($search_sale == -2) {
				$sql .= " AND NOT EXISTS (SELECT sc.fk_soc FROM ".$this->db->prefix()."societe_commerciaux as sc WHERE sc.fk_soc = t.fk_soc)";
			} elseif ($search_sale > 0) {
				$sql .= " AND EXISTS (SELECT sc.fk_soc FROM ".$this->db->prefix()."societe_commerciaux as sc WHERE sc.fk_soc = t.fk_soc AND sc.fk_user = ".((int) $search_sale).")";
			}
			//Add where from hooks and sqlfilters
		}
		$parameters = array('sqlfilters' => $sqlfilters, 'apiroute' => 'spareparts', 'apimethod' => __METHOD__);
		$action = 'list';
		//Note that $action and $object may have been modified by hook
		$reshook = $hookmanager->executeHooks('printFieldListWhere', $parameters, $tmpobject, $action);
		if ($reshook > 0) {
			$sql = $hookmanager->resPrint;
		} elseif ($reshook == 0) {
			$sql .= $hookmanager->resPrint;
		}

		if ($sqlfilters) {
			$errormessage = '';
			$sql .= forgeSQLFromUniversalSearchCriteria($sqlfilters, $errormessage);
			if ($errormessage) {
				throw new RestException(400, 'Error when validating parameter sqlfilters -> '.$errormessage);
			}
		}

		$sql .= $this->db->order($sortfield, $sortorder);
		if ($limit) {
			if ($page < 0) {
				$page = 0;
			}
			$offset = $limit * $page;

			$sql .= $this->db->plimit($limit + 1, $offset);
		}

		$result = $this->db->query($sql);
		$i = 0;
		if ($result) {
			$num = $this->db->num_rows($result);
			$min = min($num, ($limit <= 0 ? $num : $limit));
			while ($i < $min) {
				$obj = $this->db->fetch_object($result);
				$tmp_object = new spareparts($this->db);
				if ($tmp_object->fetch($obj->rowid)) {
					$obj_ret[] = $this->_filterObjectProperties($this->_cleanObjectDatas($tmp_object), $properties);
				}
				$i++;
			}
		} else {
			throw new RestException(503, 'Error when retrieving spareparts list: '.$this->db->lasterror());
		}

		return $obj_ret;
	}

	/**
	 * Create spareparts object
	 *
	 * @param array $request_data   Request data
	 * @phan-param ?array<string,mixed> $request_data
	 * @phpstan-param ?array<string,mixed> $request_data
	 * @return int  				ID of spareparts
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 500 System error
	 *
	 * @url	POST sparepartss/
	 */
	public function postSparepart($request_data = null)
	{
		if (!DolibarrApiAccess::$user->hasRight('listes', 'spareparts', 'write')) {
			throw new RestException(403);
			//Check mandatory fields
		}
		$result = $this->validateSparepart($request_data);

		foreach ($request_data as $field => $value) {
			//Add a mention of caller so on trigger called after action, we can filter to avoid a loop if we try to sync back again with the caller @phan-suppress-next-line PhanTypeInvalidDimOffset
			if ($field === 'caller') {
				$this->spareparts->context['caller'] = sanitizeVal((string) $request_data['caller'], 'aZ09');
				continue;
			}

			if ($field == 'array_options' && is_array($value)) {
				foreach ($value as $index => $val) {
					$this->spareparts->array_options[$index] = $this->_checkValForAPI('extrafields', $val, $this->spareparts);
				}
				continue;
			}

			$this->spareparts->$field = $this->_checkValForAPI((string) $field, $value, $this->spareparts);
			//Clean data
		}
		// $this->spareparts->abc = sanitizeVal($this->spareparts->abc, 'alphanohtml');

		if ($this->spareparts->create(DolibarrApiAccess::$user) < 0) {
			throw new RestException(500, "Error creating spareparts", array_merge(array($this->spareparts->error), $this->spareparts->errors));
		}
		return $this->spareparts->id;
	}

	/**
	 * Update spareparts
	 *
	 * @param 	int   		$id             Id of spareparts to update
	 * @param 	array 		$request_data   Data
	 * @phan-param ?array<string,mixed>	$request_data
	 * @phpstan-param ?array<string,mixed>	$request_data
	 * @return 	Object						Object after update
	 * @phan-return spareparts
	 * @phpstan-return spareparts
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 * @throws RestException 500 System error
	 *
	 * @url	PUT sparepartss/{id}
	 */
	public function putSparepart($id, $request_data = null)
	{
		if (!DolibarrApiAccess::$user->hasRight('listes', 'spareparts', 'write')) {
			throw new RestException(403);
		}
		if (!DolibarrApi::_checkAccessToResource('spareparts', $id, 'listes_spareparts')) {
			throw new RestException(403, 'Access to instance id='.$this->spareparts->id.' of object not allowed for login '.DolibarrApiAccess::$user->login);
		}

		$result = $this->spareparts->fetch($id);
		if (!$result) {
			throw new RestException(404, 'spareparts not found');
		}

		foreach ($request_data as $field => $value) {
			if ($field == 'id') {
				continue;
			}
			//Add a mention of caller so on trigger called after action, we can filter to avoid a loop if we try to sync back again with the caller
			if ($field === 'caller') {
				$this->spareparts->context['caller'] = sanitizeVal($request_data['caller'], 'aZ09');
				continue;
			}

			if ($field == 'array_options' && is_array($value)) {
				foreach ($value as $index => $val) {
					$this->spareparts->array_options[$index] = $this->_checkValForAPI('extrafields', $val, $this->spareparts);
				}
				continue;
			}

			if ($field == 'array_options' && is_array($value)) {
				foreach ($value as $index => $val) {
					$this->spareparts->array_options[$index] = $this->_checkValForAPI($field, $val, $this->spareparts);
				}
				continue;
			}

			$this->spareparts->$field = $this->_checkValForAPI($field, $value, $this->spareparts);
			//Clean data
		}
		// $this->spareparts->abc = sanitizeVal($this->spareparts->abc, 'alphanohtml');

		if ($this->spareparts->update(DolibarrApiAccess::$user, 0) > 0) {
			return $this->get($id);
		} else {
			throw new RestException(500, $this->spareparts->error);
		}
	}

	/**
	 * Delete spareparts
	 *
	 * @param   int     $id   spareparts ID
	 * @return  array
	 * @phan-return array<string,array{code:int,message:string}>
	 * @phpstan-return array<string,array{code:int,message:string}>
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 * @throws RestException 409 Nothing to do
	 * @throws RestException 500 System error
	 *
	 * @url	DELETE sparepartss/{id}
	 */
	public function deleteSparepart($id)
	{
		if (!DolibarrApiAccess::$user->hasRight('listes', 'spareparts', 'delete')) {
			throw new RestException(403);
		}
		if (!DolibarrApi::_checkAccessToResource('spareparts', $id, 'listes_spareparts')) {
			throw new RestException(403, 'Access to instance id='.$this->spareparts->id.' of object not allowed for login '.DolibarrApiAccess::$user->login);
		}

		$result = $this->spareparts->fetch($id);
		if (!$result) {
			throw new RestException(404, 'spareparts not found');
		}

		if ($this->spareparts->delete(DolibarrApiAccess::$user) == 0) {
			throw new RestException(409, 'Error when deleting spareparts : '.$this->spareparts->error);
		} elseif ($this->spareparts->delete(DolibarrApiAccess::$user) < 0) {
			throw new RestException(500, 'Error when deleting spareparts : '.$this->spareparts->error);
		}

		return array(
			'success' => array(
				'code' => 200,
				'message' => 'spareparts deleted'
			)
		);
	}


	/**
	 * Validate fields before creating or updating object
	 *
	 * @param	array		$data   Array of data to validate
	 * @phan-param		?array<string,null|int|float|string> $data
	 * @phpstan-param	?array<string,null|int|float|string> $data
	 * @return	array
	 * @phan-return		array<string,null|int|float|string>|array{}
	 * @phpstan-return	array<string,null|int|float|string>|array{}
	 *
	 * @throws	RestException
	 */
	private function validateSparepart($data)
	{
		if (!is_array($data)) {
			$data = array();
		}
		$spareparts = array();
		foreach ($this->spareparts->fields as $field => $propfield) {
			if (in_array($field, array('rowid', 'entity', 'date_creation', 'tms', 'fk_user_creat')) || $propfield['notnull'] != 1) {
				//Not a mandatory field
				continue;
			}
			if (!isset($data[$field])) {
				throw new RestException(400, "$field field missing");
			}
			$spareparts[$field] = $data[$field];
		}
		return $spareparts;
	}

	/* END MODULEBUILDER API SPAREPARTS */


	/* BEGIN MODULEBUILDER API MYOBJECT */
	//phpcs:disable PEAR.Commenting.FunctionComment.Missing,PEAR.NamingConventions.ValidFunctionName.PublicUnderscore
	/* END MODULEBUILDER API MYOBJECT */
	/**
	 * Clean sensitive object data fields
	 * @phpstan-template T
	 *
	 * @param   Object  $object     Object to clean
	 * @return  Object              Object with cleaned properties
	 *
	 * @phpstan-param T $object
	 * @phpstan-return T
	 */
	protected function _cleanObjectDatas($object)
	{
	//phpcs:enable
		$object = parent::_cleanObjectDatas($object);

		unset($object->rowid);
		//If object has lines, remove $db property
		unset($object->canvas);
		if (isset($object->lines) && is_array($object->lines) && count($object->lines) > 0) {
			$nboflines = count($object->lines);
			for ($i = 0; $i < $nboflines; $i++) {
				$this->_cleanObjectDatas($object->lines[$i]);

				unset($object->lines[$i]->lines);
				unset($object->lines[$i]->note);
			}
		}

		return $object;
	}
}
