<?php
/* Copyright (C) 2021 BERTON Anthony <a.berton@gest-mag.com>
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
 * \file    core/triggers/interface_99_modListes_ListesTriggers.class.php
 * \ingroup listes
 * \brief   Example trigger.
 *
 * Put detailed description here.
 *
 * \remarks You can create other triggers by copying this one.
 * - File name should be either:
 *      - interface_99_modListes_MyTrigger.class.php
 *      - interface_99_all_MyTrigger.class.php
 * - The file must stay in core/triggers
 * - The class name must be InterfaceMytrigger
 * - The constructor method must be named InterfaceMytrigger
 * - The name property name must be MyTrigger
 */

require_once DOL_DOCUMENT_ROOT.'/core/triggers/dolibarrtriggers.class.php';


/**
 *  Class of triggers for Listes module
 */
class InterfaceListesTriggers extends DolibarrTriggers
{
	/**
	 * Constructor
	 *
	 * @param DoliDB $db Database handler
	 */
	public function __construct($db)
	{
		$this->db = $db;

		$this->name = preg_replace('/^Interface/i', '', get_class($this));
		$this->family = "BB2A";
		//'development', 'experimental', 'dolibarr' or version
		$this->description = "Listes triggers.";
		$this->version = self::VERSION_DOLIBARR;
		$this->picto = 'listes@listes';
	}

	/**
	 * Trigger name
	 *
	 * @return string Name of trigger file
	 */
	public function getName()
	{
		return $this->name;
	}

	/**
	 * Trigger description
	 *
	 * @return string Description of trigger file
	 */
	public function getDesc()
	{
		return $this->description;
	}


	/**
	 * Function called when a Dolibarrr business event is done.
	 * All functions "runTrigger" are triggered if file
	 * is inside directory core/triggers
	 *
	 * @param string 		$action 	Event action code
	 * @param CommonObject 	$object 	Object
	 * @param User 			$user 		Object user
	 * @param Translate 	$langs 		Object langs
	 * @param Conf 			$conf 		Object conf
	 * @return int              		<0 if KO, 0 if no triggered ran, >0 if OK
	 */
	public function runTrigger($action, $object, User $user, Translate $langs, Conf $conf)
	{
		//If module is not enabled, we do nothing
		if (empty($conf->listes->enabled)) return 0;
		global $db, $langs;
		//Put here code you want to execute when a Dolibarr business events occurs.
		$langs->load("listes@listes");
		//You can isolate code for each action in a separate method: this method should be named like the trigger in camelCase.
		// Data and type of action are stored into $object and $action
		// For example : COMPANY_CREATE => public function companyCreate($action, $object, User $user, Translate $langs, Conf $conf)
		$methodName = lcfirst(str_replace(' ', '', ucwords(str_replace('_', ' ', strtolower($action)))));
		$callback = array($this, $methodName);
		if (is_callable($callback)) {
			dol_syslog(
				"Trigger '".$this->name."' for action '$action' launched by ".__FILE__.". id=".$object->id
			);

			return call_user_func($callback, $action, $object, $user, $langs, $conf);
			//Or you can execute some code here
		};
		//Users
		switch ($action) {
			//case 'USER_MODIFY':
			//case 'USER_CREATE':
			//case 'USER_ENABLEDISABLE':
			//case 'USER_NEW_PASSWORD':
			//case 'USER_SETINGROUP':
			//case 'USER_DELETE':
			//Actions
			//case 'USER_REMOVEFROMGROUP':
			//case 'ACTION_CREATE':
			//case 'ACTION_MODIFY':
			//Groups
			//case 'ACTION_DELETE':
			//case 'USERGROUP_MODIFY':
			//case 'USERGROUP_CREATE':
			//Companies
			//case 'USERGROUP_DELETE':
			//case 'COMPANY_MODIFY':
			//case 'COMPANY_CREATE':
			//Delete identifiers
			case 'COMPANY_DELETE':
				$sql = "SELECT i.rowid, i.fk_soc";
				$sql.= " FROM ".MAIN_DB_PREFIX."listes_identifiants as i" ;
				$sql.= " WHERE i.fk_soc = ".$object->id;
				$resql = $db->query($sql);
				if ($resql) {
					dol_include_once('/listes/class/identifiants.class.php');
					$identifiantobject = new Identifiants($this->db);
					foreach ($resql as $ident => $val) {
						$identifiantobject->fetch($val['rowid']);
						$identifiantobject->delete($user);
					}
				} else {
					$errors = 'Error '.$this->db->lasterror();
					dol_syslog(__METHOD__.' '.join(',', $this->errors), LOG_ERR);
					setEventMessages($errors, null, 'errors');
					$result = -1;
					//Delete direct debits
				}
				if (empty($errors)) {
					$sql = "SELECT d.rowid, d.fk_soc";
					$sql.= " FROM ".MAIN_DB_PREFIX."listes_domiciliations as d" ;
					$sql.= " WHERE d.fk_soc = ".$object->id;
					$resql = $db->query($sql);
					if ($resql) {
						dol_include_once('/listes/class/domiciliations.class.php');
						$domiciliationobject = new Domiciliations($this->db);
						foreach ($resql as $ident => $val) {
							$domiciliationobject->fetch($val['rowid']);
							$domiciliationobject->delete($user);
						}
						$result = 0;
					} else {
						$errors = 'Error '.$this->db->lasterror();
						dol_syslog(__METHOD__.' '.join(',', $this->errors), LOG_ERR);
						setEventMessages($errors, null, 'errors');
						$result = -1;
					}
					//Supp logiciels
				}
				if (empty($errors)) {
					$sql = "SELECT l.rowid, l.fk_soc";
					$sql.= " FROM ".MAIN_DB_PREFIX."listes_logiciels as l" ;
					$sql.= " WHERE l.fk_soc = ".$object->id;
					$resql = $db->query($sql);
					if ($resql) {
						dol_include_once('/listes/class/logiciels.class.php');
						$logicielobject = new Logiciels($this->db);
						foreach ($resql as $ident => $val) {
							$logicielobject->fetch($val['rowid']);
							$logicielobject->delete($user);
						}
						$result = 0;
					} else {
						$errors = 'Error '.$this->db->lasterror();
						dol_syslog(__METHOD__.' '.join(',', $this->errors), LOG_ERR);
						setEventMessages($errors, null, 'errors');
						$result = -1;
					}
				}
				//Contacts
			return $result;
			//case 'CONTACT_MODIFY':
			//case 'CONTACT_CREATE':
			//case 'CONTACT_ENABLEDISABLE':
			//case 'CONTACT_DELETE':

			//case 'PRODUCT_CREATE':
			// Products
			//case 'PRODUCT_DELETE':
			//case 'PRODUCT_MODIFY':
			//case 'PRODUCT_SET_MULTILANGS':
			//case 'PRODUCT_PRICE_MODIFY':
			//Stock mouvement
			//case 'PRODUCT_DEL_MULTILANGS':
			//MYECMDIR
			//case 'STOCK_MOVEMENT':
			//case 'MYECMDIR_MODIFY':
			//case 'MYECMDIR_CREATE':
			//Customer orders
			//case 'MYECMDIR_DELETE':
			//case 'ORDER_MODIFY':
			//case 'ORDER_CREATE':
			//case 'ORDER_DELETE':
			//case 'ORDER_VALIDATE':
			//case 'ORDER_SENTBYMAIL':
			//case 'ORDER_CANCEL':
			//case 'ORDER_SETDRAFT':
			//case 'ORDER_CLASSIFY_BILLED':
			//case 'LINEORDER_UPDATE':
			//case 'LINEORDER_INSERT':
			//Supplier orders
			//case 'LINEORDER_DELETE':
			//case 'ORDER_SUPPLIER_MODIFY':
			//case 'ORDER_SUPPLIER_CREATE':
			//case 'ORDER_SUPPLIER_DELETE':
			//case 'ORDER_SUPPLIER_VALIDATE':
			//case 'ORDER_SUPPLIER_REFUSE':
			//case 'ORDER_SUPPLIER_APPROVE':
			//case 'ORDER_SUPPLIER_SENTBYMAIL':
			//case 'ORDER_SUPPLIER_CANCEL':
			//case 'LINEORDER_SUPPLIER_DISPATCH':
			//case 'ORDER_SUPPLIER_DISPATCH':
			//case 'LINEORDER_SUPPLIER_UPDATE':
			//case 'LINEORDER_SUPPLIER_CREATE':
			//Proposals
			//case 'LINEORDER_SUPPLIER_DELETE':
			//case 'PROPAL_MODIFY':
			//case 'PROPAL_CREATE':
			//case 'PROPAL_SENTBYMAIL':
			//case 'PROPAL_VALIDATE':
			//case 'PROPAL_CLOSE_REFUSED':
			//case 'PROPAL_CLOSE_SIGNED':
			//case 'LINEPROPAL_INSERT':
			//case 'PROPAL_DELETE':
			//case 'LINEPROPAL_DELETE':
			//case 'LINEPROPAL_UPDATE':

			//case 'SUPPLIER_PROPOSAL_CREATE':
			// SupplierProposal
			//case 'SUPPLIER_PROPOSAL_VALIDATE':
			//case 'SUPPLIER_PROPOSAL_MODIFY':
			//case 'SUPPLIER_PROPOSAL_CLOSE_SIGNED':
			//case 'SUPPLIER_PROPOSAL_SENTBYMAIL':
			//case 'SUPPLIER_PROPOSAL_DELETE':
			//case 'SUPPLIER_PROPOSAL_CLOSE_REFUSED':
			//case 'LINESUPPLIER_PROPOSAL_UPDATE':
			//case 'LINESUPPLIER_PROPOSAL_INSERT':
			//Contracts
			//case 'LINESUPPLIER_PROPOSAL_DELETE':
			//case 'CONTRACT_MODIFY':
			//case 'CONTRACT_CREATE':
			//case 'CONTRACT_CANCEL':
			//case 'CONTRACT_ACTIVATE':
			//case 'CONTRACT_DELETE':
			//case 'CONTRACT_CLOSE':
			//case 'LINECONTRACT_UPDATE':
			//case 'LINECONTRACT_INSERT':
			//Bills
			//case 'LINECONTRACT_DELETE':
			//case 'BILL_MODIFY':
			//case 'BILL_CREATE':
			//case 'BILL_UNVALIDATE':
			//case 'BILL_VALIDATE':
			//case 'BILL_CANCEL':
			//case 'BILL_SENTBYMAIL':
			//case 'BILL_PAYED':
			//case 'BILL_DELETE':
			//case 'LINEBILL_UPDATE':
			//case 'LINEBILL_INSERT':
			//Supplier Bill
			//case 'LINEBILL_DELETE':
			//case 'BILL_SUPPLIER_UPDATE':
			//case 'BILL_SUPPLIER_CREATE':
			//case 'BILL_SUPPLIER_PAYED':
			//case 'BILL_SUPPLIER_DELETE':
			//case 'BILL_SUPPLIER_VALIDATE':
			//case 'BILL_SUPPLIER_UNPAYED':
			//case 'LINEBILL_SUPPLIER_CREATE':
			//case 'BILL_SUPPLIER_UNVALIDATE':
			//case 'LINEBILL_SUPPLIER_DELETE':
			//case 'LINEBILL_SUPPLIER_UPDATE':

			//case 'PAYMENT_CUSTOMER_CREATE':
			// Payments
			//case 'PAYMENT_ADD_TO_BANK':
			//case 'PAYMENT_SUPPLIER_CREATE':
			//Online
			//case 'PAYMENT_DELETE':
			//case 'PAYMENT_PAYPAL_OK':
			//case 'PAYMENT_PAYBOX_OK':
			//Donation
			//case 'PAYMENT_STRIPE_OK':
			//case 'DON_UPDATE':
			//case 'DON_CREATE':
			//Interventions
			//case 'DON_DELETE':
			//case 'FICHINTER_MODIFY':
			//case 'FICHINTER_CREATE':
			//case 'FICHINTER_DELETE':
			//case 'FICHINTER_VALIDATE':
			//case 'LINEFICHINTER_UPDATE':
			//case 'LINEFICHINTER_CREATE':
			//Members
			//case 'LINEFICHINTER_DELETE':
			//case 'MEMBER_VALIDATE':
			//case 'MEMBER_CREATE':
			//case 'MEMBER_MODIFY':
			//case 'MEMBER_SUBSCRIPTION':
			//case 'MEMBER_RESILIATE':
			//case 'MEMBER_NEW_PASSWORD':
			//Categories
			//case 'MEMBER_DELETE':
			//case 'CATEGORY_MODIFY':
			//case 'CATEGORY_CREATE':
			//case 'CATEGORY_SET_MULTILANGS':
			//case 'CATEGORY_DELETE':

			//case 'PROJECT_CREATE':
			// Projects
			//case 'PROJECT_DELETE':
			//case 'PROJECT_MODIFY':

			//case 'TASK_CREATE':
			// Project tasks
			//case 'TASK_DELETE':
			//case 'TASK_MODIFY':

			//case 'TASK_TIMESPENT_CREATE':
			// Task time spent
			//case 'TASK_TIMESPENT_DELETE':
			//case 'TASK_TIMESPENT_MODIFY':
			//case 'PROJECT_DELETE_CONTACT':
			//case 'PROJECT_ADD_CONTACT':
			//Shipping
			//case 'PROJECT_DELETE_RESOURCE':
			//case 'SHIPPING_MODIFY':
			//case 'SHIPPING_CREATE':
			//case 'SHIPPING_SENTBYMAIL':
			//case 'SHIPPING_VALIDATE':
			//case 'SHIPPING_CLOSED':
			//case 'SHIPPING_BILLED':
			//case 'SHIPPING_DELETE':
			//case 'SHIPPING_REOPEN':

			// and more...

			default:
				dol_syslog("Trigger '".$this->name."' for action '$action' launched by ".__FILE__.". id=".$object->id);
				break;
		}

		return 0;
	}
}
