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
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \file    bb2a/class/actions_bb2a.class.php
 * \ingroup bb2a
 * \brief   Example hook overload.
 *
 * Put detailed description here.
 */

/**
 * Class ActionsBB2A
 */
class ActionsBB2A
{
	/**
	 * @var DoliDB Database handler.
	 */
	public $db;

	/**
	 * @var string Error code (or message)
	 */
	public $error = '';

	/**
	 * @var array Errors
	 */
	public $errors = array();


	/**
	 * @var array Hook results. Propagated to $hookmanager->resArray for later reuse
	 */
	public $results = array();

	/**
	 * @var string String displayed by executeHook() immediately after return
	 */
	public $resprints;


	/**
	 * Constructor
	 *
	 *  @param		DoliDB		$db      Database handler
	 */
	public function __construct($db)
	{
		$this->db = $db;
	}


	/**
	 * Execute action
	 *
	 * @param	array			$parameters		Array of parameters
	 * @param	CommonObject    $object         The object to process (an invoice if you are in invoice module, a propale in propale's module, etc...)
	 * @param	string			$action      	'add', 'update', 'view'
	 * @return	int         					<0 if KO,
	 *                           				=0 if OK but we want to process standard actions too,
	 *                            				>0 if OK and we want to replace standard actions.
	 */
	public function getNomUrl($parameters, &$object, &$action)
	{
		global $db, $langs, $conf, $user;
		$this->resprints = '';
		return 0;
	}

	/**
	 * Overloading the addMoreActionsButtons function : replacing the parent's function with the one below
	 *
	 * @param   array           $parameters     Hook metadatas (context, etc...)
	 * @param   Object			$object		   	Object output on PDF
	 * @param   string          $action         Current action (if set). Generally create or edit or null
	 * @return  int 		      			  	array,
	 *
	 */
	public function addMoreActionsButtons($parameters, &$object, &$action)
	{
		global $langs, $conf, $user, $usercansend;
		$contexts = explode(':', $parameters['context']);

		if (in_array($parameters['currentcontext'], array('propalcard', 'ordercard')) && $object->status >= $object::STATUS_VALIDATED) {
			if (getDolGlobalInt('BB2A_RECEIPT_DEPOSIT') && array_key_exists('options_receiptdeposit', $object->array_options) && !empty($user->rights->bb2a->receiptdeposit)) {
				if (empty($user->socid)) {
					print dolGetButtonAction('', $langs->trans('Deposit'), 'default', $_SERVER["PHP_SELF"].'?action=PreReceiptdeposit&token='.newToken().'&id='.$object->id, '');
				}
				if (getDolGlobalInt('BB2A_ADD_ACTION_TURNOVER') && (!empty($user->rights->commande->creer) || !empty($user->rights->propal->creer))) {		// do something only for the context 'somecontext1' or 'somecontext2'
					if (empty($object->array_options["options_turnover"]) && array_key_exists('options_turnover', $object->array_options)) {
						print dolGetButtonAction('', $langs->trans('turnover'), 'default', $_SERVER["PHP_SELF"].'?action=turnover&turnover=on&token='.newToken().'&id='.$object->id, '');
					} else {
						print dolGetButtonAction('', $langs->trans('turnoverno'), 'default', $_SERVER["PHP_SELF"].'?action=turnover&turnover=off&token='.newToken().'&id='.$object->id, '');
					}
				}
			}
			if (in_array($parameters['currentcontext'], array('propalcard'))) {
				if (getDolGlobalInt('BB2A_PROPAL_ADD_ACTIONBTN_SENDPROPALREPAIR') && $usercansend) {
					// Send
					if (empty($user->socid)) {
						if ($usercansend) {
							print dolGetButtonAction('', $langs->trans('SendPropalRepair'), 'default', $_SERVER["PHP_SELF"].'?action=sendPropalRepair&token='.newToken().'&id='.$object->id, '');
						}
					}
				}
			}
		}

		if (in_array($parameters['currentcontext'], array('ordercard')) && $object->status >= $object::STATUS_VALIDATED) {
			if (getDolGlobalInt('BB2A_ORDER_ADD_ACTIONBTN_DATEDELIVERY') && !empty($user->rights->bb2a->datedelivery)) {		// do something only for the context 'somecontext1' or 'somecontext2'
				print dolGetButtonAction('', $langs->trans('DateDelivery'), 'default', $_SERVER["PHP_SELF"].'?action=DateDelivery&amp;token='.newToken().'&amp;id='.$object->id, '');
			}
			if (getDolGlobalInt('BB2A_ORDER_ADD_ACTIONBTN_PROGRESS') && !empty($user->rights->bb2a->orderprogress)) {		// do something only for the context 'somecontext1' or 'somecontext2'
				print dolGetButtonAction('', $langs->trans('Progress'), 'default', $_SERVER["PHP_SELF"].'?action=Progress&amp;token='.newToken().'&amp;id='.$object->id, '');
			}
			if (getDolGlobalInt('BB2A_ORDER_ADD_ACTIONBTN_SENDORDER') && array_key_exists('options_sendorder', $object->array_options) && $usercansend) {
				// Send
				if (empty($user->socid)) {
					if ($usercansend) {
						print dolGetButtonAction('', $langs->trans('SendOrder'), 'default', $_SERVER["PHP_SELF"].'?action=sendOrder&token='.newToken().'&id='.$object->id, '');
					}
				}
			}
			if (getDolGlobalInt('BB2A_ORDER_ADD_ACTIONBTN_SENDINVOICE') && array_key_exists('options_sendforinvoice', $object->array_options) && $usercansend) {
				// Send
				if (empty($user->socid)) {
					if ($usercansend) {
						print dolGetButtonAction('', $langs->trans('SendInvoice'), 'default', $_SERVER["PHP_SELF"].'?action=sendInvoice&token='.newToken().'&id='.$object->id, '');
					}
				}
			}
		}
		print '<br>';
		if (empty($error)) {
			return 0; // or return 1 to replace standard code
		} else {
			$this->errors[] = 'Error message';
			return -1;
		}
	}

	/**
	 * Overloading the formConfirm function : replacing the parent's function with the one below
	 *
	 * @param   array           $parameters     Hook metadatas (context, etc...)
	 * @param   CommonObject    $object         The object to process (an invoice if you are in invoice module, a propale in propale's module, etc...)
	 * @param   string          $action         Current action (if set). Generally create or edit or null
	 * @param   HookManager     $hookmanager    Hook manager propagated to allow calling another hook
	 * @return  int                             < 0 on error, 0 on success, 1 to replace standard code
	 */
	public function formConfirm($parameters, &$object, &$action, $hookmanager)
	{
		global $conf, $user, $langs, $db;

		$formconfirm = ''; // PHP8
		$text = ''; // PHP8
		$error = 0; // Error counter

		if (in_array($parameters['currentcontext'], array('ordercard', 'invoicecard'))) {
		}
		if (in_array($parameters['currentcontext'], array('propalcard', 'ordercard')) && $object->status >= $object::STATUS_VALIDATED) {	    // do something only for the context 'somecontext1' or 'somecontext2'
			$form = new Form($db);
			if ($action == 'PreReceiptdeposit') {
				$deposit = $object->array_options["options_acompte"] > 0 ? $object->array_options["options_acompte"] : $object->total_ttc * $object->deposit_percent / 100;
				$formquestion = array(
					array('type' => 'text', 'name' => 'deposit', 'label' => '<span class="fieldrequired">'.$langs->trans("Value").'</span>', 'value' => price($deposit)),
					array('type' => 'checkbox', 'name' => 'receiptdeposit', 'label' => '<span class="fieldrequired">'.$langs->trans("Receive").'</span>', 'value' => $object->array_options["options_receiptdeposit"]),
				);
				$formconfirm = $form->formconfirm($_SERVER["PHP_SELF"].'?id='.$object->id, $langs->trans('Deposit'), $text, 'setReceiptdeposit', $formquestion, 0, 1, 220, 500, 1);
			}
		}
		if (in_array($parameters['currentcontext'], array('ordercard')) && $object->status >= $object::STATUS_VALIDATED) {	    // do something only for the context 'somecontext1' or 'somecontext2'
			$form = new Form($db);

			if ($action == 'DateDelivery') {
				if (getDolGlobalInt('BB2A_ORDER_DATE_PREPA_DELIVRY') && array_key_exists('options_date_prepadelivery', $object->array_options)) {
					$formquestion = array(
						array('type' => 'date', 'name' => 'dateprepadelivery', 'label' => '<span class="fieldrequired">'.$langs->trans("DatePrepaDelivery").'</span>', 'value' => $object->array_options["options_date_prepadelivery"], 'datenow' => 2),
						array('type' => 'datetime', 'name' => 'datedelivery', 'label' => '<span class="fieldrequired">'.$langs->trans("DateDelivery").'</span>', 'value' => $object->delivery_date, 'datenow' => 1),
						// array('type' => 'datetime', 'name' => 'datedeliveryto', 'label' => '<span class="fieldrequired"></span>', 'value' => $object->array_options["options_date_deliveryto"], 'datenow' => 1),
						// array('type' => 'datetime', 'name' => 'datetraining', 'label' => '<span class="fieldrequired">'.$langs->trans("DateTraining").'</span>', 'value' => $object->array_options["options_date_training"], 'datenow' => 1),
					);
				} else {
					$formquestion = array(
						array('type' => 'datetime', 'name' => 'datedelivery', 'label' => '<span class="fieldrequired">'.$langs->trans("DateDelivery").'</span>', 'value' => $object->delivery_date, 'datenow' => 1),
					);
				}
				if (getDolGlobalInt('BB2A_ORDER_ADD_ACTION_DELIVERYCONFIRMED') && array_key_exists('options_datedeliveryconfirmed', $object->array_options)) {
					array_push($formquestion, array('type' => 'checkbox', 'name' => 'datedeliveryconfirmed', 'label' => '<span class="fieldrequired">'.$langs->trans("dateDeliveryConfirmed").'</span>', 'value' => $object->array_options["options_datedeliveryconfirmed"]));
					// array_push($formquestion, array('type' => 'checkbox', 'name' => 'sendmailforconfirmed', 'label' => '<span class="fieldrequired">'.$langs->trans("sendMailForConfirmed").'</span>', 'value' => $object->array_options["options_sendmailforconfirmed"]));
				}
				$formconfirm = $form->formconfirm($_SERVER["PHP_SELF"].'?id='.$object->id, $langs->trans('Dates'), $text, 'setdateLivPrep', $formquestion, 0, 1, 'auto');
			}
			if ($action == 'Progress') {
				require_once DOL_DOCUMENT_ROOT.'/core/class/extrafields.class.php';
				$extrafields = new extrafields($db);
				$extrafields->fetch_name_optionals_label($object->table_element, true);
				$label=$extrafields->showOutputField('status_progress', $object->array_options["options_status_progress"], '', $object->table_element);
				//$selectprogress=$extrafields->showInputField('status_progress', '$object->array_options["options_status_progress"]', '', '', '', 'minwidth200', 0, $object->table_element, 1);
				$value = $extrafields->attributes[$object->table_element]['param']['status_progress']['options'];

				$formquestion = array(
					//array('type' => 'other', 'name' => 'statusProgress', 'label' => $langs->trans("Progress"), 'value' => $selectprogress, 'morecss' => 'minwidth200'),
					array('type' => 'select', 'name' => 'statusProgress', 'label' => $langs->trans("Progress"), 'values' => $value, 'default' => $object->array_options["options_status_progress"], 'morecss' => 'minwidth200', 'select_translate' => 'bb2a@bb2a'),

				);
				$formconfirm = $form->formconfirm($_SERVER["PHP_SELF"].'?id='.$object->id, $langs->trans('Progress'), $text, 'setProgress', $formquestion, 0, 1, 220);
			}

			/*
			 * Invoice date selection to classify billed
			 * Order to default date select. 1->invoice_date extrafile if not empty, 2->delivry_date in object if not empty, 3->now
			*/

			if ($action == 'classifybilled' && getDolGlobalInt('BB2A_ORDER_SENTINVOICEDATE') && !isModEnabled('invoice')) {
				$invoicedate = '';
				if (isset($object->array_options["options_invoice_date"]) && !empty($object->array_options["options_invoice_date"])) {
					$invoicedate = $object->array_options["options_invoice_date"];
				} else {
					$invoicedate = $object->delivery_date;
					// If version is down to 18
					if (version_compare(DOL_VERSION, '18.0.0') == -1) {
						$invoicedate = $object->date_livraison;
					}
				}
				$formquestion = array(
					array('type' => 'date', 'name' => 'invoice_date', 'label' => '<span class="fieldrequired">'.$langs->trans("InvoiceDate").'</span>', 'value' => $invoicedate, 'datenow' => 2),
				);
				$formconfirm = $form->formconfirm($_SERVER["PHP_SELF"].'?id='.$object->id, $langs->trans('ConfirmInvoiceDate'), $text, 'setinvoice_date', $formquestion, 0, 1, 220);
			}
		}

		if (!$error) {
			// $this->results = array('myreturn' => 999);
			$this->results = $formconfirm;
			$this->resprints = $formconfirm;
			return 0; // or return 1 to replace standard code
		} else {
			$this->errors[] = 'Error message';
			return -1;
		}
	}

	/**
	 * Overloading the doActions function : replacing the parent's function with the one below
	 *
	 * @param   array           $parameters     Hook metadatas (context, etc...)
	 * @param   CommonObject    $object         The object to process (an invoice if you are in invoice module, a propale in propale's module, etc...)
	 * @param   string          $action         Current action (if set). Generally create or edit or null
	 * @param   HookManager     $hookmanager    Hook manager propagated to allow calling another hook
	 * @return  int                             < 0 on error, 0 on success, 1 to replace standard code
	 */
	public function doActions($parameters, &$object, &$action, $hookmanager)
	{
		global $conf, $user, $langs, $db;
		global $outputlangs, $hidedetails, $hidedesc, $hideref;
		$langs->load('bb2a@bb2a');

		$id = ''; //PHP8
		$notrigger = '';
		$error = 0; // Error counter

		require_once DOL_DOCUMENT_ROOT.'/core/class/extrafields.class.php';
		$extrafields = new extrafields($db);

		if (in_array($parameters['currentcontext'], array('propalcard', 'ordercard')) && $object->status >= $object::STATUS_VALIDATED) {	    // do something only for the context 'somecontext1' or 'somecontext2'
			if ($action == 'setReceiptdeposit' && array_key_exists('options_receiptdeposit', $object->array_options)) {
				$deposit = GETPOST('deposit');
				$receiptdeposit = GETPOST('receiptdeposit');

				$object->array_options["options_acompte"] = $deposit;
				$object->array_options["options_receiptdeposit"] = $receiptdeposit == 'on' ? 1 :0;

				// Fill array 'array_options' with data from update form
				$retdeposit = $extrafields->setOptionalsFromPost(null, $object, $deposit);
				$retreceiptdeposit = $extrafields->setOptionalsFromPost(null, $object, $receiptdeposit);
				if ($retdeposit < 0 || $retreceiptdeposit < 0) {
					$error++;
				}
				if (!$error) {
					$resultdeposit = $object->updateExtraField('acompte', 'BB2A_RECEIPT_DEPOSIT', $user);
					$resultreceiptdeposit = $object->updateExtraField('receiptdeposit', 'BB2A_RECEIPT_DEPOSIT', $user);
					if ($resultdeposit < 0 || $resultreceiptdeposit < 0) {
						setEventMessages($object->error, $object->errors, 'errors');
						$error++;
					}
				}
				if (!$notrigger && empty($error)) {
					$result = $object->call_trigger('BB2A_BB2A_RECEIPT_DEPOSIT', $user);
					if ($result < 0) {
						$error++;
					}
					// End call triggers
				}
				if ($error) {
					$action = 'edit_extras';
				}
			}
			if ($action == 'turnover' && array_key_exists('options_turnover', $object->array_options)) {
				$turnover = GETPOST('turnover');

				$object->array_options["options_turnover"] = $turnover == 'on' ? 1 :0;

				// Fill array 'array_options' with data from update form
				$retturnover = $extrafields->setOptionalsFromPost(null, $object, $turnover);
				if ($retturnover < 0) {
					$error++;
				}
				if (!$error) {
					$resulturnover = $object->updateExtraField('turnover', 'BB2A_TURNOVER', $user);
					if ($resulturnover < 0) {
						setEventMessages($object->error, $object->errors, 'errors');
						$error++;
					}
					if (!$notrigger && empty($error)) {
						$result = $object->call_trigger('BB2A_TURNOVER', $user);
						if ($result < 0) {
							$error++;
						}
						// End call triggers
					}
					if (in_array($parameters['currentcontext'], array('ordercard'))) {
						$object->generateDocument('commande', $langs, $hidedetails, $hidedesc, $hideref, null);
					} else {
						$object->generateDocument($object->model_pdf, $langs, $hidedetails, $hidedesc, $hideref, null);
					}
				}
				if ($error) {
					$action = 'edit_extras';
				}
			}
		}
		if (in_array($parameters['currentcontext'], array('propalcard')) && $object->status >= $object::STATUS_VALIDATED) {	    // do something only for the context 'somecontext1' or 'somecontext2'
			if ($action == 'sendPropalRepair') {
				$error = '';
				$result = 0;
				// Repair category
				$categoriesrepair = getDolGlobalString('BB2A_CATEGORY_PROPAL_REPAIR');
				if (!empty($categoriesrepair)) {
					$result = $object->setCategoriesCommon($categoriesrepair, $object->element);
				}
				if ($result < 0) {
					$object->error = $langs->trans('NotAddCategory');
					setEventMessages($object->error, $object->errors, 'errors');
				}


				if (empty($error)) {
					$object->generateDocument('propale', $langs, $hidedetails, $hidedesc, $hideref, null);
					header("Location: ".$_SERVER["PHP_SELF"].'?action=presend&modelmailselected='.getDolGlobalInt('BB2A_MAIL_TEMPLATE_PROPALREPAIR').'&token='.newToken().'&id='.$object->id.'&mode=init#formmailbeforetitle'); /* Browser redirect */
					/* Make sure the rest of the code is not executed after the redirect. */
					exit;
				}
			}
		}
		if (in_array($parameters['currentcontext'], array('ordercard')) && $object->status >= $object::STATUS_VALIDATED) {	    // do something only for the context 'somecontext1' or 'somecontext2'
			// Do what you want here...
			// You can for example call global vars like $fieldstosearchall to overwrite them, or update database depending on $action and $_POST values.
			// require_once DOL_DOCUMENT_ROOT.'/core/class/html.formfile.class.php';
			if ($action == 'setdateLivPrep') {
				// Update date delivery
				// The DateDelivery formconfirm field is a datetime, rendered by Form::selectDate(),
				// so the value is submitted as separate components (datedeliveryday, datedeliverymonth, ...)
				// and not as an aggregated datedelivery string.
				$delivery_date = dol_mktime(
					GETPOST('datedeliveryhour', 'int', 3),
					GETPOST('datedeliverymin', 'int', 3),
					0,
					GETPOST('datedeliverymonth', 'int', 3),
					GETPOST('datedeliveryday', 'int', 3),
					GETPOST('datedeliveryyear', 'int', 3)
				);

				// Update date delivery $object->date_livraison for retrocompatibility and $object->delivery_date for new field
				if ((isset($object->date_livraison) && $object->date_livraison != $delivery_date) || (isset($object->delivery_date) && $object->delivery_date != $delivery_date)) {
					$object->fetch($id);
					$error = 0;

					// Not use $object->setDeliveryDate() because it is user not perms $user->hasRight('commande', 'creer')

					$object->db->begin();

					$sql = "UPDATE ".MAIN_DB_PREFIX.$object->table_element;
					$sql .= " SET date_livraison = ".($delivery_date ? "'".$object->db->idate($delivery_date)."'" : 'null');
					$sql .= " WHERE rowid = ".((int) $object->id);

					dol_syslog(__METHOD__, LOG_DEBUG);
					$resql = $object->db->query($sql);
					if (!$resql) {
						$object->errors[] = $object->db->error();
						setEventMessages($object->error, $object->errors, 'errors');
						$error++;
					}

					if (!$notrigger && empty($error)) {
						// Call trigger
						// For trigger other module
						$result = $object->call_trigger('ORDER_MODIFY', $user);
						$result = $object->call_trigger('BB2A_ORDER_MODIFY_DATEDELIVERY', $user);
						if ($result < 0) {
							$error++;
						}
						// End call triggers
					}

					if ($error) {
						$object->db->rollback();
					} else {
						$object->db->commit();
					}
				}
				// Update date prepa
				// The date_prepadelivery extrafield is a datetime but the formconfirm field is a date
				// (without time), rendered by Form::selectDate(), so the value is submitted as
				// separate components (dateprepadeliveryday, dateprepadeliverymonth, ...) with no hour.
				// Dolibarr stores datetime extrafields as GMT (idate/tzserver) and displays them with
				// tzuserrel. showOutputField('datetime') uses dol_print_date(value, 'dayhour',
				// 'tzuserrel'), whose timezone is dol_tz_string when the user set one, and UTC otherwise.
				// To always show 00:00 we must build midnight in that exact same timezone. Note
				// dol_mktime('tzuser') falls back to the PHP server timezone when dol_tz_string is
				// empty (not UTC), which is NOT the same as the display fallback and causes a shift.
				$date_prepa_gm = empty($_SESSION['dol_tz_string']) ? 'gmt' : 'tzuser';
				$date_prepadelivery = dol_mktime(
					0,
					0,
					0,
					GETPOST('dateprepadeliverymonth', 'int', 3),
					GETPOST('dateprepadeliveryday', 'int', 3),
					GETPOST('dateprepadeliveryyear', 'int', 3),
					$date_prepa_gm
				);
				if ($object->array_options["options_date_prepadelivery"] != $date_prepadelivery) {
					$object->array_options["options_date_prepadelivery"] = $date_prepadelivery;

					if (!$error) {
						$result = $object->updateExtraField('date_prepadelivery', 'BB2A_ORDER_MODIFY_DATEPREPADELIVERY', $user);
						if ($result < 0) {
							setEventMessages($object->error, $object->errors, 'errors');
							$error++;
						}
					}
				}
				// Update date delivery confirmed
				$datedeliveryconfirmed = GETPOST('datedeliveryconfirmed', 'restricthtml');
				if ($datedeliveryconfirmed == 'on') {
					$datedeliveryconfirmed = 1;
				} else {
					$datedeliveryconfirmed = 0;
				}
				if ($object->array_options["options_datedeliveryconfirmed"] != $datedeliveryconfirmed) {
					$object->array_options["options_datedeliveryconfirmed"] = $datedeliveryconfirmed;
					// Fill array 'array_options' with data from update form
					$ret = $extrafields->setOptionalsFromPost(null, $object, $datedeliveryconfirmed);
					if ($ret < 0) {
						$error++;
					}
					if (!$error) {
						$result = $object->updateExtraField('datedeliveryconfirmed', 'BB2A_ORDER_MODIFY_DATEDELIVERYCONFIRMED', $user);
						if ($result < 0) {
							setEventMessages($object->error, $object->errors, 'errors');
							$error++;
						}
					}
				}


				if ($error) {
					$action = 'edit_extras';
				} else {
					// Generate document
					if (empty($conf->global->MAIN_DISABLE_PDF_AUTOUPDATE)) {
						$ret = $object->fetch($object->id); // Reload to get new records
						$object->generateDocument('commande', $langs, $hidedetails, $hidedesc, $hideref);
					}
				}
			}
			if ($action == 'setProgress' && array_key_exists('options_status_progress', $object->array_options)) {
				/*
				* Update status progress
				*/
				$statusProgress = GETPOST('statusProgress', 'restricthtml');

				$object->array_options["options_status_progress"] = $statusProgress;

				// Fill array 'array_options' with data from update form
				$ret = $extrafields->setOptionalsFromPost(null, $object, $statusProgress);
				if ($ret < 0) {
					$error++;
				}
				if (!$error) {
					$result = $object->updateExtraField('status_progress', 'BB2A_ORDER_MODIFY_STATUSPROGRESS', $user);
					if ($result < 0) {
						setEventMessages($object->error, $object->errors, 'errors');
						$error++;
					}
				}
				if ($error) {
					$action = 'edit_extras';
				}
			}

			/*
			 * Set invoce dat in extrafile
			*/
			if ($action == 'classifybilled') {
				// return -1;
			}
			if ($action == 'setinvoice_date' && getDolGlobalInt('BB2A_ORDER_SENTINVOICEDATE') && !isModEnabled('invoice')) {
				/*
				 * Update invoice date
				*/
				$invoice_date = GETPOST('invoice_date');
				if (!empty($invoice_date)) {
					$invoice_date = strtotime(str_replace('/', '-', $invoice_date));
				}

				$object->array_options["options_invoice_date"] = $invoice_date;

				// Fill array 'array_options' with data from update form
				$ret = $extrafields->setOptionalsFromPost(null, $object, $invoice_date);
				if ($ret < 0) {
					$error++;
				}
				if (!$error) {
					$result = $object->updateExtraField('invoice_date', 'BB2A_ORDER_INVOICE_DATE', $user);
					if ($result < 0) {
						$this->error = $object->error;
						$this->errors = $object->errors;
						$error++;
						setEventMessages($langs->trans("ErrorInvoiceDateNotSave"), null, 'errors');
					}
					// Call the original sendInvoice action after saving the date
				}
				if ($error) {
					$action = 'edit_extras';
				}
			}
			if ($action == 'sendOrder' && getDolGlobalInt('BB2A_ORDER_ADD_ACTIONBTN_SENDORDER') && array_key_exists('options_sendorder', $object->array_options)) {
				$error = '';
				// Funding
				if (isModEnabled('funding')) {
					if ($object->mode_reglement_code == $conf->global->FUNDING_CODE_REGLEMENT) {
						dol_include_once('/funding/class/funding.class.php');
						$funding = new funding($this->db);
						$langs->load("funding");
						$funding->fetchForDoc('order', $object->id);
						$maintenance = $funding->amount_maint;
						if (!empty($maintenance)) {
							setEventMessages($langs->trans("ErrorMontMaintInFund"), null, 'errors');
							$error++;
						}
					}
				}
				if (empty($error)) {
					$object->generateDocument('commande', $langs, $hidedetails, $hidedesc, $hideref, null);
					header("Location: ".$_SERVER["PHP_SELF"].'?action=presend&modelmailselected='.getDolGlobalInt('BB2A_MAIL_TEMPLATE_ORDER').'&sendto='.getDolGlobalString('BB2A_USER_SEND_ORDER').'&token='.newToken().'&id='.$object->id.'&mode=init#formmailbeforetitle'); /* Browser redirect */
					/* Make sure the rest of the code is not executed after the redirect. */
					exit;
				}
			}
			if ($action == 'sendInvoice' && getDolGlobalInt('BB2A_ORDER_ADD_ACTIONBTN_SENDINVOICE') && array_key_exists('options_sendforinvoice', $object->array_options)) {
				$error = '';
				// Funding
				if (isModEnabled('funding')) {
					if ($object->mode_reglement_code == $conf->global->FUNDING_CODE_REGLEMENT) {
						dol_include_once('/funding/class/funding.class.php');
						$funding = new funding($this->db);
						$langs->load("funding");
						$funding->fetchForDoc('order', $object->id);
						$maintenance = $funding->amount_maint;
						if (!empty($maintenance)) {
							setEventMessages($langs->trans("ErrorMontMaintInFund"), null, 'errors');
							$error++;
						}
					}
				}
				if (empty($error)) {
					$result = $object->generateDocument('administratif', $langs, $hidedetails, $hidedesc, $hideref, null);
					header("Location: ".$_SERVER["PHP_SELF"].'?action=presend&modelmailselected='.getDolGlobalInt('BB2A_MAIL_TEMPLATE_INVOICE').'&sendto='.getDolGlobalString('BB2A_USER_SEND_INVOICE').'&token='.newToken().'&id='.$object->id.'&mode=init#formmailbeforetitle'); /* Browser redirect */
					/* Make sure the rest of the code is not executed after the redirect. */
					exit;
				}
			}
		}

		if (!$error) {
			$this->results = array('myreturn' => 999);
			$this->resprints = 'A text to show';
			return 0; // or return 1 to replace standard code
		} else {
			$this->errors[] = 'Error message';
			setEventMessages($this->error, $this->errors, 'errors');
			return -1;
		}
	}

	/**
	 * Overloading the createFrom function : replacing the parent's function with the one below
	 *
	 * @param   array           $parameters     Hook metadatas (context, etc...)
	 * @param   CommonObject    $object         The object to process (an invoice if you are in invoice module, a propale in propale's module, etc...)
	 * @param   string          $action         Current action (if set). Generally create or edit or null
	 * @param   HookManager     $hookmanager    Hook manager propagated to allow calling another hook
	 * @return  int                             < 0 on error, 0 on success, 1 to replace standard code
	 */
	public function createFrom($parameters, &$object, &$action, $hookmanager)
	{
		$optionvalue = 0;

		// Create with clone reinitializes extrafields information
		if (in_array($parameters['currentcontext'], array('propalcard', 'ordercard')) && isset($object->context['createfromclone']) && $object->context['createfromclone'] == "createfromclone") {
			if (in_array($parameters['currentcontext'], array('propalcard'))) {
				// Proposal information sent
				$object->array_options["options_propalsend"] = $optionvalue;
				$option = 'propalsend';
				$this->updateExtrafilds($object, $option, $optionvalue);
			}
			if (in_array($parameters['currentcontext'], array('ordercard'))) {
				// Order information sent
				$object->array_options["options_sendorder"] = $optionvalue;
				$option = 'sendorder';
				$this->updateExtrafilds($object, $option, $optionvalue);
				// Order information sent for invoicing
				$object->array_options["options_sendforinvoice"] = $optionvalue;
				$option = 'sendforinvoice';
				$this->updateExtrafilds($object, $option, $optionvalue);
			}
			// Received deposit information
			$object->array_options["options_receiptdeposit"] = $optionvalue;
			$option = 'receiptdeposit';
			$this->updateExtrafilds($object, $option, $optionvalue);
		}
	}

	/**
	 * Overloading the addMoreMassActions function : replacing the parent's function with the one below
	 *
	 * @param   array           $parameters     Hook metadatas (context, etc...)
	 * @param   CommonObject    $object         The object to process (an invoice if you are in invoice module, a propale in propale's module, etc...)
	 * @param   string          $action         Current action (if set). Generally create or edit or null
	 * @param   HookManager     $hookmanager    Hook manager propagated to allow calling another hook
	 * @return  int                             < 0 on error, 0 on success, 1 to replace standard code
	 */
	public function addMoreMassActions($parameters, &$object, &$action, $hookmanager)
	{
		global $conf, $user, $langs;

		$error = 0; // Error counter
		$disabled = 1;
		$this->resprints = '';

		if (in_array($parameters['currentcontext'], array('propallist', 'orderlist'))) {		// do something only for the context 'somecontext1' or 'somecontext2'
			if (getDolGlobalInt('BB2A_RECEIPT_DEPOSIT') && !empty($user->rights->bb2a->receiptdeposit)) {
				$this->resprints .= img_picto('check', 'check', 'class="pictofixedwidth"').'<option value="CheckDeposit">'.$langs->trans("CheckDeposit").'</option>';
				$this->resprints .= img_picto('check', 'check', 'class="pictofixedwidth"').'<option value="UnCheckDeposit">'.$langs->trans("UncheckDeposit").'</option>';
			}
		}
		if (in_array($parameters['currentcontext'], array('orderlist'))) {		// do something only for the context 'somecontext1' or 'somecontext2'
			if (empty($user->socid)) {
				if (!empty($conf->global->BB2A_ORDER_ADD_ACTIONBTN_PROGRESS) && !empty($user->rights->bb2a->orderprogress)) {		// do something only for the context 'somecontext1' or 'somecontext2'
					$this->resprints .= img_picto('', 'check', 'class="pictofixedwidth"').'<option value="preprogress">'.$langs->trans("Progress").'</option>';
				}
				if (!empty($user->rights->bb2a->datedelivery)) {		// do something only for the context 'somecontext1' or 'somecontext2'
					$this->resprints .= img_picto('', 'check', 'class="pictofixedwidth"').'<option value="datedeliveryconfirmed">'.$langs->trans("dateDeliveryConfirmed").'</option>';
				}
			}
		}

			// 		if (array_key_exists('options_datedeliveryconfirmed', $object->array_options)) {
			// 	$check .= $extrafields->showOutputField('datedeliveryconfirmed', $object->array_options["options_datedeliveryconfirmed"], '', $object->table_element).' <b>'.$langs->trans('dateDeliveryConfirmed').'</b>';
			// 	$check .= '&ensp;';
			// }
		if (!$error) {
			return 0; // or return 1 to replace standard code
		} else {
			$this->errors[] = 'Error message';
			return -1;
		}
	}

	/**
	 * Overloading the doMassActions function : replacing the parent's function with the one below
	 *
	 * @param   array           $parameters     Hook metadatas (context, etc...)
	 * @param   CommonObject    $object         The object to process (an invoice if you are in invoice module, a propale in propale's module, etc...)
	 * @param   string          $action         Current action (if set). Generally create or edit or null
	 * @param   HookManager     $hookmanager    Hook manager propagated to allow calling another hook
	 * @return  int                             < 0 on error, 0 on success, 1 to replace standard code
	 */
	public function doPreMassActions($parameters, &$object, &$action, $hookmanager)
	{
		global $conf, $user, $langs, $db;
		$resprints = '';
		$error = '';
		$toselect = $parameters['toselect'];
		if (in_array($parameters['currentcontext'], array('orderlist'))) {		// do something only for the context 'somecontext1' or 'somecontext2'
			if ($parameters['massaction'] == 'preprogress') {
				$form = new Form($db);
				require_once DOL_DOCUMENT_ROOT.'/core/class/extrafields.class.php';
				$extrafields = new extrafields($db);
				$extrafields->fetch_name_optionals_label($object->table_element, true);

				$value = $extrafields->attributes[$object->table_element]['param']['status_progress']['options'];
				$formquestion = array(
					array('type' => 'select', 'name' => 'statusProgress', 'label' => $langs->trans("ConfirmProgressUpdate"), 'values' => $value, 'morecss' => 'minwidth200', 'select_translate' => 'bb2a@bb2a'),
				);
				$resprints = $form->formconfirm($_SERVER["PHP_SELF"].'?id='.$object->id, $langs->trans('Progress'), $langs->trans("Confirm", count($toselect)), 'setMassProgress', $formquestion, 'yes', 0, 200, 500, 1);
			}
			if ($parameters['massaction'] == 'CheckDeposit') {
				// $form = new Form($db);
				// $resprints = $form->formconfirm($_SERVER["PHP_SELF"], $langs->trans("ConfirmMassCheckDeposit"), $langs->trans("ConfirmMassCheckDepositQuestion", count($toselect)), "setCheckReceiptdeposit", null, 'yes', 0, 200, 500, 1);
			}
			if ($parameters['massaction'] == 'UnCheckDeposit') {
				// $form = new Form($db);
				// $resprints = $form->formconfirm($_SERVER["PHP_SELF"], $langs->trans("ConfirmMassUnCheckDeposit"), $langs->trans("ConfirmMassUnCheckDepositQuestion", count($toselect)), "setUnCheckReceiptdeposit", null, 'yes', 0, 200, 500, 1);
			}
		}

		if (!$error) {
			$this->results = array('myreturn' => 999);
			$this->resprints = $resprints;
			return 1; // or return 1 to replace standard code
		} else {
			$this->errors[] = 'Error message';
			return -1;
		}
	}

	/**
	 * Overloading the doMassActions function : replacing the parent's function with the one below
	 *
	 * @param   array           $parameters     Hook metadatas (context, etc...)
	 * @param   CommonObject    $object         The object to process (an invoice if you are in invoice module, a propale in propale's module, etc...)
	 * @param   string          $action         Current action (if set). Generally create or edit or null
	 * @param   HookManager     $hookmanager    Hook manager propagated to allow calling another hook
	 * @return  int                             < 0 on error, 0 on success, 1 to replace standard code
	 */
	public function doMassActions($parameters, &$object, &$action, $hookmanager)
	{
		global $conf, $user, $langs, $db;
		global $outputlangs, $hidedetails, $hidedesc, $hideref;

		$formconfirm = ''; // PHP8
		$error = 0; // Error counter

		if (in_array($parameters['currentcontext'], array('propallist', 'orderlist'))) {		// do something only for the context 'somecontext1' or 'somecontext2'
			// Update extrafild receiptdeposit
			if ($parameters['massaction'] == 'CheckDeposit' || $parameters['massaction'] == 'UnCheckDeposit') {
				$objectclass = $object->element;
				require_once DOL_DOCUMENT_ROOT.'/core/class/extrafields.class.php';
				$extrafields = new extrafields($db);

				if ($parameters['massaction'] == 'CheckDeposit') {
					$receiptdeposit = 1;
				} else {
					$receiptdeposit = 0;
				}

				foreach ($parameters['toselect'] as $toselectid) {
					$objecttmp = new $objectclass($db); // we must create new instance because instance is saved into $listofobjectref array for future use
					$result = $objecttmp->fetch($toselectid);
					if ($result > 0 && array_key_exists('options_receiptdeposit', $objecttmp->array_options) && $objecttmp->status >= $objecttmp::STATUS_VALIDATED) {
						$objecttmp->array_options["options_receiptdeposit"] = $receiptdeposit;
						// Fill array 'array_options' with data from update form
						$ret = $extrafields->setOptionalsFromPost(null, $objecttmp, $receiptdeposit);
						if ($ret < 0) {
							setEventMessages($objecttmp->error, $objecttmp->errors, 'errors');
							$error++;
						} else {
							$result = $objecttmp->updateExtraField('receiptdeposit', 'BB2A_RECEIPT_DEPOSIT', $user);
							// Generate document
							if (empty($conf->global->MAIN_DISABLE_PDF_AUTOUPDATE)) {
								$ret = $objecttmp->fetch($objecttmp->id); // Reload to get new records
								// $objecttmp->generateDocument($objecttmp->model_pdf, $langs, $hidedetails, $hidedesc, $hideref);
							}
							if ($result < 0) {
								setEventMessages($objecttmp->error, $objecttmp->errors, 'errors');
								$error++;
							}
						}
					} else {
						if ($objecttmp->status < $objecttmp::STATUS_VALIDATED) {
							$this->error = $langs->trans('notvalidate');
							array_push($this->errors, $objecttmp->ref);
						}
					}
				}
			}
			// Update extrafild datedeliveryconfirmed
			if ($parameters['massaction'] == 'datedeliveryconfirmed') {
				$objectclass = $object->element;
				require_once DOL_DOCUMENT_ROOT.'/core/class/extrafields.class.php';
				$extrafields = new extrafields($db);

				foreach ($parameters['toselect'] as $toselectid) {
					$objecttmp = new $objectclass($db); // we must create new instance because instance is saved into $listofobjectref array for future use
					$result = $objecttmp->fetch($toselectid);
					if ($result > 0 && array_key_exists('options_datedeliveryconfirmed', $objecttmp->array_options) && $objecttmp->status >= $objecttmp::STATUS_VALIDATED) {
						$datedeliveryconfirmed = 1;
						if ($objecttmp->array_options["options_datedeliveryconfirmed"] == $datedeliveryconfirmed) {
							$datedeliveryconfirmed = 0;
						}
						$objecttmp->array_options["options_datedeliveryconfirmed"] = $datedeliveryconfirmed;
						$ret = $extrafields->setOptionalsFromPost(null, $objecttmp, $datedeliveryconfirmed);
						if ($ret < 0) {
							setEventMessages($objecttmp->error, $objecttmp->errors, 'errors');
							$error++;
						} else {
							$result = $objecttmp->updateExtraField('datedeliveryconfirmed', 'BB2A_ORDER_MODIFY_DATEDELIVERYCONFIRMED', $user);
							if ($result < 0) {
								setEventMessages($objecttmp->error, $objecttmp->errors, 'errors');
								$error++;
							}
						}
					} else {
						if ($objecttmp->status < $objecttmp::STATUS_VALIDATED) {
							$this->error = $langs->trans('notvalidate');
							array_push($this->errors, $objecttmp->ref);
						}
					}
				}
			}
		}

		if (in_array($parameters['currentcontext'], array('orderlist'))) {		// do something only for the context 'somecontext1' or 'somecontext2'
			// Update extrafild status_progress
			if ($action == "setMassProgress") {
				$statusprogress = GETPOST('statusProgress', 'int');
				$objectclass = 'Commande';
				require_once DOL_DOCUMENT_ROOT.'/core/class/extrafields.class.php';
				$extrafields = new extrafields($db);

				foreach ($parameters['toselect'] as $toselectid) {
					$objecttmp = new $objectclass($db); // we must create new instance because instance is saved into $listofobjectref array for future use
					$result = $objecttmp->fetch($toselectid);
					if ($result > 0 && array_key_exists('options_status_progress', $objecttmp->array_options) && $objecttmp->status >= $objecttmp::STATUS_VALIDATED) {
						$objecttmp->array_options["options_status_progress"] = $statusprogress;
						// Fill array 'array_options' with data from update form
						$ret = $extrafields->setOptionalsFromPost(null, $objecttmp, $statusprogress);
						if ($ret < 0) {
							setEventMessages($objecttmp->error, $objecttmp->errors, 'errors');
							$error++;
						} else {
							$result = $objecttmp->updateExtraField('status_progress', 'BB2A_ORDER_MODIFY_STATUSPROGRESS', $user);
							// Generate document
							if (empty($conf->global->MAIN_DISABLE_PDF_AUTOUPDATE)) {
								$ret = $objecttmp->fetch($objecttmp->id); // Reload to get new records
								// $objecttmp->generateDocument($objecttmp->model_pdf, $langs, $hidedetails, $hidedesc, $hideref);
							}
							if ($result < 0) {
								setEventMessages($objecttmp->error, $objecttmp->errors, 'errors');
								$error++;
							}
							if (empty($conf->global->MAIN_DISABLE_PDF_AUTOUPDATE)) {
								$ret = $objecttmp->fetch($objecttmp->id); // Reload to get new records
								// $objecttmp->generateDocument($objecttmp->model_pdf, $langs, $hidedetails, $hidedesc, $hideref);
							}
						}
					} else {
						if ($objecttmp->status < $objecttmp::STATUS_VALIDATED) {
							$this->error = $langs->trans('notvalidate');
							array_push($this->errors, $objecttmp->ref);
						}
					}
				}
			}
			if ($action == "setMassDatedeliveryconfirmed") {
				$datedeliveryconfirmed = GETPOST('datedeliveryconfirmed', 'int');
				$objectclass = 'Commande';
				require_once DOL_DOCUMENT_ROOT.'/core/class/extrafields.class.php';
				$extrafields = new extrafields($db);

				foreach ($parameters['toselect'] as $toselectid) {
					$objecttmp = new $objectclass($db); // we must create new instance because instance is saved into $listofobjectref array for future use
					$result = $objecttmp->fetch($toselectid);
					if ($result > 0 && array_key_exists('options_datedeliveryconfirmed', $objecttmp->array_options) && $objecttmp->status >= $objecttmp::STATUS_VALIDATED) {
						$objecttmp->array_options["options_datedeliveryconfirmed"] = $datedeliveryconfirmed;
						// Fill array 'array_options' with data from update form
						$ret = $extrafields->setOptionalsFromPost(null, $objecttmp, $datedeliveryconfirmed);
						if ($ret < 0) {
							setEventMessages($objecttmp->error, $objecttmp->errors, 'errors');
							$error++;
						} else {
							$result = $objecttmp->updateExtraField('datedeliveryconfirmed', 'BB2A_ORDER_MODIFY_DATEDELIVERYCONFIRMED', $user);
							// Generate document
							if (empty($conf->global->MAIN_DISABLE_PDF_AUTOUPDATE)) {
								$ret = $objecttmp->fetch($objecttmp->id); // Reload to get new records
								// $objecttmp->generateDocument($objecttmp->model_pdf, $langs, $hidedetails, $hidedesc, $hideref);
							}
							if ($result < 0) {
								setEventMessages($objecttmp->error, $objecttmp->errors, 'errors');
								$error++;
							}
							if (empty($conf->global->MAIN_DISABLE_PDF_AUTOUPDATE)) {
								$ret = $objecttmp->fetch($objecttmp->id); // Reload to get new records
								// $objecttmp->generateDocument($objecttmp->model_pdf, $langs, $hidedetails, $hidedesc, $hideref);
							}
						}
					} else {
						if ($objecttmp->status < $objecttmp::STATUS_VALIDATED) {
							$this->error = $langs->trans('notvalidate');
							array_push($this->errors, $objecttmp->ref);
						}
					}
				}
			}
		}
		if (!$error) {
			$this->results = array();
			$this->resprints = '';
			return 1; // or return 1 to replace standard code
		} else {
			$this->errors[] = $errmsg;
			return -1;
		}
	}

	/**
	 * Overloading the restrictedArea function : add option for pdf
	 *
	 * @param   array           $parameters     Hook metadatas (context, etc...)
	 * @param   string          $action         Current action (if set). Generally create or edit or null
	 * @param   HookManager     $hookmanager    Hook manager propagated to allow calling another hook
	 * @return  html
	 */
	public function formBuilddocOptions($parameters, &$action, $hookmanager)
	{
		global $user, $conf, $langs, $object, $db;

		$langs->loadLangs(array("bb2a@bb2a"));
		$out = '';
		//Necessary for display options PDF on page build doc
		require_once DOL_DOCUMENT_ROOT.'/core/class/extrafields.class.php';
		$extrafields = new extrafields($db);
		if (!empty(getdolglobalint('BB2A_PDF_PROPAL_NO_DETAIL_PRICE')) && in_array($parameters['currentcontext'], array('propalcard'))) {	    // do something only for the context 'somecontext1' or 'somecontext2'
			if (isset($object->array_options['options_pdf_'.$object->element.'_detaille'])) {
				$extrafields->fetch_name_optionals_label($object->table_element, true);
				$extrafields->attributes[$object->table_element]['list']['pdf_'.$object->element.'_detaille'] = 1; // Force visibility for display select in builddoc form
				$select=$extrafields->showInputField('pdf_'.$object->element.'_detaille', $object->array_options['options_pdf_'.$object->element.'_detaille'], '', '', '', 'minwidth200', 0, $object->table_element, 0);
				$out= '<tr class="oddeven"><td colspan="5" align="right"><label>'.$langs->trans('detaille').'</label>'.$select.'</td></tr>';
			}
		}
		if (!empty(getdolglobalint('BB2A_PDF_OPTION')) && in_array($parameters['currentcontext'], array('globalcard'))) {	    // do something only for the context 'somecontext1' or 'somecontext2'
			if (isset($object->array_options['options_pdf_'.$object->element])) {
				$extrafields->fetch_name_optionals_label($object->table_element, true);
				$extrafields->attributes[$object->table_element]['list']['pdf_'.$object->element] = 1; // Force visibility for display select in builddoc form
				$select=$extrafields->showInputField('pdf_'.$object->element, $object->array_options['options_pdf_'.$object->element], '', '', '', 'minwidth200', 0, $object->table_element, 0);
				$out= '<tr class="oddeven"><td colspan="5" align="right"><label>'.$langs->trans('options').'</label>'.$select.'</td></tr>';
			}
		}
		$this->resprints = $out;
		return 1;
	}

	/**
	 * Execute action
	 *
	 * @param	array	$parameters     Array of parameters
	 * @param   Object	$object		   	Object output on PDF
	 * @param   string	$action     	'add', 'update', 'view'
	 * @return  int 		        	<0 if KO,
	 *                          		=0 if OK but we want to process standard actions too,
	 *  	                            >0 if OK and we want to replace standard actions.
	 */
	public function beforePDFCreation($parameters, &$object, &$action)
	{
		global $conf, $user, $langs, $db;
		global $hookmanager;

		$outputlangs = $langs;
		$error = '';

		$ret = 0;
		$deltemp = array();
		dol_syslog(get_class($this).'::executeHooks action='.$action);

		//Necessary for save options PDF in extra fields
		require_once DOL_DOCUMENT_ROOT.'/core/class/extrafields.class.php';
		$extrafields = new extrafields($db);

		// Options PDF propal no detail price
		// do something only for the context 'somecontext1' or 'somecontext2'
		if (in_array($parameters['currentcontext'], array('propalcard'))) {
			if (getdolglobalint('BB2A_PDF_PROPAL_NO_DETAIL_PRICE') && isset($object->array_options["options_pdf_".$object->element."_detaille"])) {
				// Update detail price
				$detail = GETPOST('options_pdf_'.$object->element.'_detaille', 'int');
				// If not change options_pdf_<element>_detaille read on $object->array_options["options_pdf_".$object->element."_detaille"]
				if (!empty($detail)) {
					$object->array_options["options_pdf_".$object->element."_detaille"] = $detail;
				} elseif (!empty($object->array_options["options_pdf_".$object->element."_detaille"])) {
					$detail = $object->array_options["options_pdf_".$object->element."_detaille"];
				}
				// Fill array 'array_options' with data from update form
				$ret = $extrafields->setOptionalsFromPost(null, $object, $detail);
				if ($ret < 0) {
					$error++;
				}
				if (!$error) {
					$result = $object->updateExtraField('pdf_'.$object->element.'_detaille', '', $user);
					if ($result < 0) {
						setEventMessages($object->error, $object->errors, 'errors');
						$error++;
					}
				}
			}
			if ($error) {
				$action = 'bb2a_edit_extras_pdf_propal_card';
			}
		}
		// Options PDF for all
		if (in_array($parameters['currentcontext'], array('globalcard'))) {
			if (!empty(getdolglobalint('BB2A_PDF_OPTION')) && isset($object->array_options["options_pdf_".$object->element])) {	    // do something only for the context 'somecontext1' or 'somecontext2'
				// Update option
				$option = GETPOST('options_pdf_'.$object->element, 'int');
				$object->array_options["options_pdf_".$object->element] = $option;
				$ret = $extrafields->setOptionalsFromPost(null, $object, $option);
				if ($ret < 0) {
					$error++;
				}
				if (!$error) {
					$result = $object->updateExtraField('pdf_'.$object->element, '', $user);
					if ($result < 0) {
						setEventMessages($object->error, $object->errors, 'errors');
						$error++;
					}
				}
			}
			if ($error) {
				$action = 'bb2a_edit_extras_pdf_option';
			}
		}
		return 1;
	}

	/**
	 * Execute action
	 *
	 * @param	array	$parameters     Array of parameters
	 * @param   Object	$pdfhandler     PDF builder handler
	 * @param   string	$action         'add', 'update', 'view'
	 * @return  int 		            <0 if KO,
	 *                                  =0 if OK but we want to process standard actions too,
	 *                                  >0 if OK and we want to replace standard actions.
	 */
	public function afterPDFCreation($parameters, &$pdfhandler, &$action)
	{
		global $conf, $user, $langs;
		global $hookmanager;

		$outputlangs = $langs;

		$ret = 0; $deltemp = array();
		dol_syslog(get_class($this).'::executeHooks action='.$action);

		/* print_r($parameters); print_r($object); echo "action: " . $action; */
		if (in_array($parameters['currentcontext'], array('somecontext1', 'somecontext2'))) {		// do something only for the context 'somecontext1' or 'somecontext2'
		}

		return $ret;
	}

	/**
	 * Execute action
	 *
	 * @param	array	$parameters     Array of parameters
	 * @param   Object	$pdfhandler     PDF builder handler
	 * @param   string	$action         'add', 'update', 'view'
	 * @return  int 		            <0 if KO,
	 *                                  =0 if OK but we want to process standard actions too,
	 *                                  >0 if OK and we want to replace standard actions.
	 */
	public function commonGenerateDocument($parameters, &$pdfhandler, &$action)
	{
		global $conf, $user, $langs;
		global $hookmanager;

		$outputlangs = $langs;

		$ret = 0; $deltemp = array();
		dol_syslog(get_class($this).'::executeHooks action='.$action);

		/* print_r($parameters); print_r($object); echo "action: " . $action; */
		if (in_array($parameters['currentcontext'], array('somecontext1', 'somecontext2'))) {		// do something only for the context 'somecontext1' or 'somecontext2'
		}

		return $ret;
	}

	/**
	 * Overloading the loadDataForCustomReports function : returns data to complete the customreport tool
	 *
	 * @param   array           $parameters     Hook metadatas (context, etc...)
	 * @param   string          $action         Current action (if set). Generally create or edit or null
	 * @param   HookManager     $hookmanager    Hook manager propagated to allow calling another hook
	 * @return  int                             < 0 on error, 0 on success, 1 to replace standard code
	 */
	public function loadDataForCustomReports($parameters, &$action, $hookmanager)
	{
		global $conf, $user, $langs;

		$langs->load("bb2a@bb2a");

		$this->results = array();

		$head = array();
		$h = 0;

		if ($parameters['tabfamily'] == 'bb2a') {
			$head[$h][0] = dol_buildpath('/module/index.php', 1);
			$head[$h][1] = $langs->trans("Home");
			$head[$h][2] = 'home';
			$h++;

			$this->results['title'] = $langs->trans("BB2A");
			$this->results['picto'] = 'bb2a@bb2a';
		}

		$head[$h][0] = 'customreports.php?objecttype='.$parameters['objecttype'].(empty($parameters['tabfamily']) ? '' : '&tabfamily='.$parameters['tabfamily']);
		$head[$h][1] = $langs->trans("CustomReports");
		$head[$h][2] = 'customreports';

		$this->results['head'] = $head;

		return 1;
	}

	/**
	 * Overloading the restrictedArea function : check permission on an object
	 *
	 * @param   array           $parameters     Hook metadatas (context, etc...)
	 * @param   string          $action         Current action (if set). Generally create or edit or null
	 * @param   HookManager     $hookmanager    Hook manager propagated to allow calling another hook
	 * @return  int 		      			  	<0 if KO,
	 *                          				=0 if OK but we want to process standard actions too,
	 *  	                            		>0 if OK and we want to replace standard actions.
	 */
	public function restrictedArea($parameters, &$action, $hookmanager)
	{
		global $user, $db;
		if (!$user->admin) {
			// Read orders assigned to me
			if (in_array($parameters['currentcontext'], array('ordercard')) && !empty($user->rights->bb2a->readmyorders)) {		// do something only for the context 'somecontext1' or 'somecontext2'
				require_once DOL_DOCUMENT_ROOT.'/commande/class/commande.class.php';
				require_once DOL_DOCUMENT_ROOT.'/societe/class/societe.class.php';

				// Get list of contacts linked to order
				$idcontact = array();
				// Load order
				$order = new commande($db);
				$order->fetch($parameters['objectid']);

				if (is_object($order)) {
					$idcontact = $order->getIdContact('internal', '');
					// Get list of sales representatives linked to thirdparty
					$thisdparty = new societe($db);
					$thisdparty->fetch($order->fetch_thirdparty());
					$salesrep = $thisdparty->getSalesRepresentatives($user, 1, null, null);
					$idcontact = array_merge($idcontact, $salesrep);
				}
				// Check if user is in contact list
				if (in_array($user->id, $idcontact) == false ) {
					accessforbidden();
				}
			}
		}
		return 0;
	}

	/**
	 * Overloading the restrictedArea function : read order if user is an contact From
	 *
	 * @param   array           $parameters     Hook metadatas (context, etc...)
	 * @param   string          $action         Current action (if set). Generally create or edit or null
	 * @param   HookManager     $hookmanager    Hook manager propagated to allow calling another hook
	 * @return  html
	 */
	public function printFieldListFrom($parameters, &$action, $hookmanager)
	{
		global $user;
		$result = '';
		if (!$user->admin) {
			if ($parameters['currentcontext'] == 'orderlist' && GETPOST('search_user', 'int') < 1 && !empty($user->rights->bb2a->readmyorders)) {
				// Method 1 Causes crashes with funding
				// $result = ", ".MAIN_DB_PREFIX."element_contact as ec";
				// $result .= ", ".MAIN_DB_PREFIX."c_type_contact as tc";

				// Method 3
				$result = " INNER JOIN ".MAIN_DB_PREFIX."element_contact as ec";
				$result .= " ON  ec.element_id = c.rowid AND ec.fk_socpeople = ".((int) $user->id);
				$result .= " INNER JOIN  ".MAIN_DB_PREFIX."c_type_contact as tc";
				$result .= " ON ec.fk_c_type_contact = tc.rowid AND tc.element='commande' AND tc.source='internal'";

				$this->resprints = $result;
			}
		}
		return 0;
	}

	/**
	 * Overloading the restrictedArea function : read order if user is an contact Where
	 *
	 * @param   array           $parameters     Hook metadatas (context, etc...)
	 * @param   string          $action         Current action (if set). Generally create or edit or null
	 * @param   HookManager     $hookmanager    Hook manager propagated to allow calling another hook
	 * @return  html
	 */
	public function printFieldListWhere($parameters, &$action, $hookmanager)
	{
		global $user;
		$result = '';
		if (!$user->admin) {
			if ($parameters['currentcontext'] == 'orderlist' && !empty($user->rights->bb2a->readmyorders)) {
				// Method 1 Causes crashes with funding
				// $result = " AND ec.fk_c_type_contact = tc.rowid AND tc.element='commande' AND tc.source='internal' AND ec.element_id = c.rowid";
				// $result .= " AND ec.fk_socpeople = ".((int) $user->id);


				// Method 2 no restriction search other seller or contact
				// Search on user
				// $result = " AND EXISTS (";
				// $result .= " SELECT ec.fk_c_type_contact, ec.element_id, ec.fk_socpeople";
				// $result .= " FROM llx_element_contact as ec";
				// $result .= " INNER JOIN  llx_c_type_contact as tc";
				// $result .= " ON ec.fk_c_type_contact = tc.rowid AND tc.element='commande' AND tc.source='internal'";
				// $result .= " WHERE ec.element_id = c.rowid AND ec.fk_socpeople = ".((int) $user->id).")";

				$this->resprints = $result;
			}
		}
		return 0;
	}

	/**
	 * Overloading the restrictedArea function : read order if user is an contact Where
	 *
	 * @param   array           $parameters     Hook metadatas (context, etc...)
	 * @param   string          $action         Current action (if set). Generally create or edit or null
	 * @param   HookManager     $hookmanager    Hook manager propagated to allow calling another hook
	 * @return  html
	 */
	public function moreHtmlStatus($parameters, &$action, $hookmanager)
	{
		global $user, $object, $db, $outputlangs, $langs, $extrafields;
		$check = '';
		$label = '<br/>';
		if (in_array($parameters['currentcontext'], array('propalcard', 'ordercard'))) {
			require_once DOL_DOCUMENT_ROOT.'/core/class/extrafields.class.php';
			$extrafields = new extrafields($db);
			$extrafields->fetch_name_optionals_label($object->table_element, true);
			$check .= '<ul class="bb2amorehtmlstatus">';

			if (getDolGlobalInt('BB2A_ADD_ACTION_TURNOVER') && array_key_exists('options_turnover', $object->array_options)) {
				$check .= '<li>';
				$check .= $extrafields->showOutputField('turnover', $object->array_options["options_turnover"], '', $object->table_element).' <b>'.$langs->trans('turnover').'</b>';
				$check .= '</li>';
			}
			if (in_array($parameters['currentcontext'], array('propalcard'))) {
				$check .= '<li>';
				// $check .= $extrafields->showOutputField('propalsend', $object->array_options["options_propalsend"], '', $object->table_element).' <b>'.$langs->trans('propalsend').'</b>';

				if ($object->array_options["options_propalsend"] == 1) {
					$check .= img_picto($langs->trans('propalsend'), 'fa-envelope', 'class="bb2apictotrue"');
				} else {
					$check .= img_picto($langs->trans('propalnotsend'), 'fa-envelope', 'class="bb2apictofalse"');
				}

				$check .= '</li>';
			}
			if (in_array($parameters['currentcontext'], array('ordercard', 'propalcard'))) {
				if (getDolGlobalInt('BB2A_ORDER_ADD_ACTIONBTN_PROGRESS') && array_key_exists('options_status_progress', $object->array_options)) {
					$labelstatusprogress = $extrafields->showOutputField('status_progress', $object->array_options["options_status_progress"], '', $object->table_element);
					if (empty($labelstatusprogress)) {
						$labelstatusprogress = $langs->trans('NotKnown');
					}
					$label .= '<spam class="badge badge-info bb2a">'.$labelstatusprogress.'</b> ';
					$label .= '</spam>';
				}

				if (getDolGlobalInt('BB2A_ORDER_ADD_ACTIONBTN_SENDORDER') && array_key_exists('options_sendorder', $object->array_options)) {
					$check .= '<li>';
					// $check .= $extrafields->showOutputField('sendorder', $object->array_options["options_sendorder"], '', $object->table_element).' <b>'.$langs->trans('sendorder').'</b>';
					if ($object->array_options["options_sendorder"] == 1) {
						$check .= img_picto($langs->trans('sendorder'), 'fa-envelope', 'class="bb2apictotrue"');
					} else {
						$check .= img_picto($langs->trans('notsendorder'), 'fa-envelope', 'class="bb2apictofalse"');
					}
					$check .= '</li>';
				}
				if (getDolGlobalInt('BB2A_ORDER_ADD_ACTIONBTN_SENDINVOICE') && array_key_exists('options_sendforinvoice', $object->array_options)) {
					$check .= '<li>';
					// $check .= $extrafields->showOutputField('sendforinvoice', $object->array_options["options_sendforinvoice"], '', $object->table_element).' <b>'.$langs->trans('sendforinvoice').'</b>';
					if ($object->array_options["options_sendforinvoice"] == 1) {
						$check .= img_picto($langs->trans('sendforinvoice'), 'fa-envelope', 'class="bb2apictotrue"');
					} else {
						$check .= img_picto($langs->trans('notsendforinvoice'), 'fa-envelope', 'class="bb2apictofalse"');
					}
					$check .= '</li>';
				}
				if (getDolGlobalInt('BB2A_RECEIPT_DEPOSIT') && array_key_exists('options_receiptdeposit', $object->array_options)) {
					$check .= '<li>';
					// $check .= $extrafields->showOutputField('receiptdeposit', $object->array_options["options_receiptdeposit"], '', $object->table_element).' <b>'.$langs->trans('receiptdeposit').'</b>';
					if ($object->array_options["options_receiptdeposit"] == 1) {
						$check .= img_picto($langs->trans('receiptdeposit'), 'fa-coins', 'class="bb2apictotrue"');
					} else {
						$check .= img_picto($langs->trans('notreceiptdeposit'), 'fa-coins', 'class="bb2apictofalse"');
					}
					$check .= '</li>';
				}
				if (getDolGlobalInt('BB2A_ORDER_ADD_ACTION_DELIVERYCONFIRMED') && array_key_exists('options_datedeliveryconfirmed', $object->array_options)) {
					$check .= '<li>';
					// $check .= $extrafields->showOutputField('datedeliveryconfirmed', $object->array_options["options_datedeliveryconfirmed"], '', $object->table_element).' <b>'.$langs->trans('dateDeliveryConfirmed').'</b>';
					if ($object->array_options["options_datedeliveryconfirmed"] == 1) {
						$check .= img_picto($langs->trans('dateDeliveryConfirmed'), 'fa-calendar-check', 'class="bb2apictotrue"');
					} else {
						$check .= img_picto($langs->trans('dateDeliveryNotConfirmed'), 'fa-calendar', 'class="bb2apictofalse"');
					}
					$check .= '</li>';
				}
			}
			$check .= '</ul>';
			$result = $label.$check;
			$this->resprints = $result;
		}
		return 0;
	}

	/**
	 * Overloading the moreHtmlRef function : add invoice date from extrafield
	 *
	 * @param   array           $parameters     Hook metadatas (context, etc...)
	 * @param   string          $action         Current action
	 * @param   HookManager     $hookmanager    Hook manager
	 * @return  int                             < 0 on error, 0 on success, 1 to replace standard code
	 */
	public function moreHtmlRef($parameters, &$action, $hookmanager)
	{
		global $langs, $object, $user;
		$out = '';
		if (in_array($parameters['currentcontext'], array('ordercard'))) {
			if (getDolGlobalInt('BB2A_ORDER_SENTINVOICEDATE')) {
				// Check if extrafield options_date_facture exists and has a value
				if (isset($object->array_options['options_invoice_date']) && getDolGlobalInt('BB2A_ORDER_SENTINVOICEDATE') && !isModEnabled('invoice')) {
					$invoice_date = $object->array_options['options_invoice_date'];
					require_once DOL_DOCUMENT_ROOT.'/core/class/html.form.class.php';
					$form = new Form($object->db);
					$permission = $user->hasRight('commande', 'creer') || $user->hasRight('commande', 'write');
					$out .= '<div class="refidno"><table class="nobrder info">';
					$out .= '<tr><td>';
					$out .= $form->editfieldkey('invoiceDate', 'invoice_date', $invoice_date, $object, $permission, 'day');
					$out .= '</td><td> : </td><td>';
					$out .= $form->editfieldval('invoiceDate', 'invoice_date', $invoice_date, $object, $permission, 'day');
					$out .= '</td></tr></table></div>';
				}
			}
		}
		$this->resprints = $out;
		return 0;
	}

	/**
	 * Overloading the initSendToSocid function : add email_template
	 *
	 * @param   array           $parameters     Hook metadatas (context, etc...)
	 * @param   Object			$object		   	Object output on PDF
	 * @param   string          $action         Current action (if set). Generally create or edit or null
	 * @return  int 		      			  	<0 if KO,
	 *
	 */
	public function initSendToSocid($parameters, &$object, &$action)
	{
		$contexts = explode(':', $parameters['context']);
		$option = 0;

		dol_syslog(get_class($this).'::executeHooks action='.$action);
		if (in_array($parameters['currentcontext'], array('propalcard'))) {
			$optionvalue = 1;
			$object->array_options["options_propalsend"] = $optionvalue;
			$option = 'propalsend';
			$this->updateExtrafilds($object, $option, $optionvalue);
		}
		if (GETPOST('sendto', 'alphawithlgt') == getDolGlobalString('BB2A_USER_SEND_ORDER')) {
			$optionvalue = 1;
			$object->array_options["options_sendorder"] = $optionvalue;
			$option = 'sendorder';
			$this->updateExtrafilds($object, $option, $optionvalue);
		}
		if (GETPOST('sendto', 'alphawithlgt') == getDolGlobalString('BB2A_USER_SEND_INVOICE')) {
			$optionvalue = 1;
			$object->array_options["options_sendforinvoice"] = $optionvalue;
			$option = 'sendforinvoice';
			$this->updateExtrafilds($object, $option, $optionvalue);
		}
		return 0;
	}

	/**
	 * Overloading the initSendToSocid function : add email_template
	 *
	 * @param   array           $parameters     Hook metadatas (context, etc...)
	 * @param   Object			$object		   	Object output on PDF
	 * @param   string          $action         Current action (if set). Generally create or edit or null
	 * @return  int 		      			  	<0 if KO,
	 *
	 */
	/*public function sendMail($parameters, &$object, &$action)
	{
		// global $object;
		// $moreparam = '&action=presend';
		// header('Location: '.$_SERVER["PHP_SELF"].'?'.($paramname ? $paramname : 'id').'='.(is_object($object) ? $object->id : '').$moreparam);
		// var_dump($_SERVER["PHP_SELF"]);
		// exit;

		return 0;
	}*/

	/**
	 * Overloading the initSendToSocid function : add email_template
	 *
	 * @param   array           $parameters     Hook metadatas (context, etc...)
	 * @param   Object			$object		   	Object output on PDF
	 * @param   string          $action         Current action (if set). Generally create or edit or null
	 * @return  int 		      			  	<0 if KO,
	 *
	 */
	/*public function sendMailAfter($parameters, &$object, &$action)
	{
		// global $object;
		// $moreparam = '&action=presend';
		// header('Location: '.$_SERVER["PHP_SELF"].'?'.($paramname ? $paramname : 'id').'='.(is_object($object) ? $object->id : '').$moreparam);
		// var_dump($_SERVER["PHP_SELF"]);
		// exit;
		var_dump($object->addr_to);
		return 0;
	}*/

	/**
	 * Overloading the infoadmintop function
	 *
	 * @param   string          $action         Current action (if set). Generally create or edit or null
	 * @return  int 		      			  	<0 if KO,
	 *
	 */
	public function infoadmin($action)
	{
		global $langs;
		if (DOL_VERSION >= 17 && getDolGlobalInt('BB2A_INFOADMIN_ENABLED')) {
			$message .= info_admin(getDolGlobalString('BB2A_INFOADMIN_TITLE').' '.getDolGlobalString('BB2A_INFOADMIN_TITLE'), 0, 0, '1', 'clearboth');
			$this->resprints = $message;
		}
		return 0;
	}

	/**
	 * Overloading the printMainArea function
	 *
	 * @param   array           $parameters     Hook metadatas (context, etc...)
	 * @return  int 		      			  	<0 if KO,
	 *
	 */
	public function printMainArea($parameters)
	{
		global $conf, $langs, $db, $user, $object;

		$out = '';
		// function info_admin($text, $infoonimgalt = 0, $nodiv = 0, $admin = '1', $morecss = 'hideonsmartphone', $textfordropdown = '')
		if (!empty($conf->global->BB2A_WARNING_MESG_EVERYBODY)) {
			$out = info_admin($langs->trans($conf->global->BB2A_WARNING_MESG_EVERYBODY), 0, 0, 0, 'warning');
		}

		if (is_object($object) && isset($object->thirdparty) && in_array($parameters['currentcontext'], array('ordercard','invoicecard'))) {
			if (empty($object->thirdparty->email) && !empty($conf->global->BB2A_MESG_TIRDPARTY_NOMAIL)) {
				$out = info_admin($langs->trans($conf->global->BB2A_MESG_TIRDPARTY_NOMAIL), 0, 0, 0, 'error');
			}
			if ((empty($object->thirdparty->idprof1) || empty($object->thirdparty->idprof2)) && !empty($conf->global->BB2A_MESG_TIRDPARTY_IDPROF)) {
				$out .= info_admin($langs->trans($conf->global->BB2A_MESG_TIRDPARTY_IDPROF), 0, 0, 0, 'error');
			}
		}

		/*
		* Display new employees from previous and current month
		*/
		// Only show for logged users who are employees
		if (!empty($user->employee) && in_array($parameters['currentcontext'], array('index'))) {
			$out .= '<!-- New employees of the month -->';
			// Load language files
			$langs->loadLangs(array("users", "bb2a@bb2a"));

			// Calculate dates: from first day of previous month to last day of current month
			$now = dol_now();
			$dateNow = dol_getdate($now, true);
			$currentYear = $dateNow['year'];
			$currentMonth = $dateNow['mon'];

			// Previous month
			$prevMonth = dol_get_prev_month($currentMonth, $currentYear);
			$prevMonthYear = $prevMonth['year'];
			$prevMonthMonth = $prevMonth['month'];
			$dateStart = dol_get_first_day($prevMonthYear, $prevMonthMonth, false);

			// Current month
			$dateEnd = dol_get_last_day($currentYear, $currentMonth, false);

			$sql = "SELECT u.rowid, u.login, u.lastname, u.firstname, u.job as poste, u.dateemployment as date_embauche, u.photo, u.fk_warehouse";
			$sql .= " FROM ".MAIN_DB_PREFIX."user as u";
			$sql .= " WHERE u.dateemployment >= '" . $db->idate($dateStart) . "'";
			$sql .= " AND u.dateemployment <= '" . $db->idate($dateEnd) . "'";
			$sql .= " AND u.dateemployment IS NOT NULL";
			$sql .= " AND u.entity IN (" . getEntity('user') . ")";
			$sql .= " AND u.employee = 1";
			$sql .= " ORDER BY u.dateemployment DESC";

			$resql = $db->query($sql);
			if ($resql) {
				$num = $db->num_rows($resql);

				if ($num > 0) {
					$langs->loadLangs(array("users", "bb2a@bb2a"));
					// Section title
					$out .= '<div class="box-flex-container info infonewemployees">';
					$out .= '<span class="info-box-title"><b>' . $langs->trans("WelcomeNewEmployees", $num) . '</b></span>';

					$i = 1;
					while ($i <= $num) {
						$obj = $db->fetch_object($resql);

						// Creation of user object for using methods
						require_once DOL_DOCUMENT_ROOT . '/user/class/user.class.php';
						$userstatic = new User($db);
						$userstatic->id = $obj->rowid;
						$userstatic->login = $obj->login;
						$userstatic->lastname = $obj->lastname;
						$userstatic->firstname = $obj->firstname;
						$userstatic->photo = $obj->photo;
						$userstatic->job = $obj->poste;
						$userstatic->dateemployment = $obj->date_embauche;
						$userstatic->fk_warehouse = $obj->fk_warehouse;

						// Start of kanban card
						$out .= '<div class="box-flex-item box-flex-grow-zero ">';
						$out .= '<div class="info-box info-box-sm">';

						// Profile photo
						$out .= '<span class="info-box-icon">';
						if (!empty($obj->photo)) {
							$out .= $userstatic->getPhoto($obj->photo, 1, 1, 0, 0, 'userphoto', 'small', 0);
						} else {
							$out .= img_picto('', 'user');
						}
						$out .= '</span>';

						// Card content
						$out .= '<div class="info-box-content">';

						// Name with link
						$out .= '<span class="info-box-ref inline-block tdoverflowmax150 valignmiddle"><b>' . $userstatic->getNomUrl(0, '', 0, 0, 16) . '</b></span>';

						// Position
						if (!empty($obj->poste)) {
							$out .= '<span class="info-box-label inline-block">' . dol_escape_htmltag($obj->poste) . '</span>';
						}

						// Hiring date
						if (!empty($obj->date_embauche)) {
							$out .= '<br><span class="info-box-title inline-block ">' . img_picto('', 'calendar paddingright') . dol_print_date($obj->date_embauche, 'day') . '</span>';
						}

						// Warehouse (if stock module active)
						if (isModEnabled('stock') && !empty($obj->fk_warehouse)) {
							require_once DOL_DOCUMENT_ROOT . '/product/stock/class/entrepot.class.php';
							$entrepot = new Entrepot($db);
							if ($entrepot->fetch($obj->fk_warehouse) > 0) {
								$out .= ' <span class="info-box-label inline-block ">' . $entrepot->getNomUrl(1, '', 0, '', 1) . '</span>';
							}
						}

						$out .= '</div>';
						$out .= '</div>';
						$out .= '</div>';

						$i++;
					}

					$out .= '</div><br>';

					$db->free($resql);
				}
			} else {
				dol_print_error($db);
			}
		}
		$this->resprints = $out;
		return 0;
	}

	/**
	 * Hook for home page - Display new employees with hiring date in previous and current month
	 *
	 * @param   array           $parameters     Hook parameters
	 * @param   CommonObject    $object         Object
	 * @param   string          $action         Action
	 * @return  int                             0 or 1
	 */
	public function messageOfTheDay($parameters, &$object, &$action)
	{
		global $conf, $langs, $db, $user;

		return 0;
	}

	/**
	 * Overloading the infoadmintop function
	 *
	 * @param   array           $parameters     Hook metadatas (context, etc...)
	 * @param   string          $user         	Current user
	 * @param   string          $action         Current action (if set). Generally create or edit or null
	 * @return  int 		      			  	<0 if KO,
	 *
	 */
	public function afterLogin($parameters, $user, $action)
	{
		global $db, $langs;

		return 0;
	}

	/**
	 * Update extrafields function
	 *
	 * @param   CommonObject    $object         The object to process (an invoice if you are in invoice module, a propale in propale's module, etc...)
	 * @param   string          $option         Extrafields option name
	 * @param   string          $optionvalue    Option value foor extrafields
	 * @param   string          $trigger        Trigger value default empty
	 * @return  int                             < 0 on error, 0 on success, 1 to replace standard code
	 *
	 */
	public function updateExtrafilds($object, $option, $optionvalue, $trigger = "")
	{
		global $db, $user;
		$error = 0;
		$ret = 0;

		require_once DOL_DOCUMENT_ROOT.'/core/class/extrafields.class.php';
		$extrafields = new extrafields($db);

		// Fill array 'array_options' with data from update form
		$ret = $extrafields->setOptionalsFromPost(null, $object, $optionvalue);
		if ($ret < 0) {
			$error++;
		}
		if (!$error) {
			$result = $object->updateExtraField($option, $trigger, $user);
			if ($result < 0) {
				setEventMessages($object->error, $object->errors, 'errors');
				$error++;
			}
		}
		if ($error) {
			$action = 'edit_extras';
			return 0;
		} else {
			return -1;
		}
	}
	/* Add here any other hooked methods... */
}
