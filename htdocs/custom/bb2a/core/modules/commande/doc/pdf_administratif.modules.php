<?php
/* Copyright (C) 2004-2014  Laurent Destailleur <eldy@users.sourceforge.net>
 * Copyright (C) 2005-2012  Regis Houssin		<regis.houssin@inodbox.com>
 * Copyright (C) 2008       Raphael Bertrand	<raphael.bertrand@resultic.fr>
 * Copyright (C) 2010-2013	Juanjo Menent		<jmenent@2byte.es>
 * Copyright (C) 2012      	Christophe Battarel <christophe.battarel@altairis.fr>
 * Copyright (C) 2012       Cedric Salvador     <csalvador@gpcsolutions.fr>
 * Copyright (C) 2015       Marcos García       <marcosgdf@gmail.com>
 * Copyright (C) 2017-2018  Ferran Marcet       <fmarcet@2byte.es>
 * Copyright (C) 2018       Frédéric France     <frederic.france@netlogic.fr>
 * Copyright (C) 2023       Anthony Berton		<anthony.berton@bb2a.fr>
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
 * or see http://www.gnu.org/
 */

/**
 *	\file       htdocs/core/modules/commande/doc/pdf_einstein.modules.php
 *	\ingroup    commande
 *	\brief      File of Class to generate PDF orders with template Einstein
 */

require_once DOL_DOCUMENT_ROOT.'/core/modules/commande/modules_commande.php';
require_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/company.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/functions2.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/pdf.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/extrafields.class.php'; //GM_Chargement des champs suplementaire
require_once DOL_DOCUMENT_ROOT.'/core/lib/categories.lib.php';
require_once DOL_DOCUMENT_ROOT.'/categories/class/categorie.class.php';
require_once DOL_DOCUMENT_ROOT.'/custom/bb2a/lib/bb2a.lib.php';


/**
 *	Class to generate PDF orders with template Einstein
 */
class pdf_administratif extends ModelePDFCommandes
{
	/**
	 * @var DoliDb Database handler
	 */
	public $db;

	/**
	 * @var string model name
	 */
	public $name;

	/**
	 * @var string model description (short text)
	 */
	public $description;

	/**
	 * @var int 	Save the name of generated file as the main doc when generating a doc with this template
	 */
	public $update_main_doc_field;

	/**
	 * @var string document type
	 */
	public $type;

	/**
	 * @var array Minimum version of PHP required by module.
	 * e.g.: PHP ≥ 5.5 = array(5, 5)
	 */
	public $phpmin = array(5, 5);

	/**
	 * Dolibarr version of the loaded document
	 * @var string
	 */
	public $version = 'dolibarr';

	/**
	 * @var int page_largeur
	 */
	public $page_largeur;

	/**
	 * @var int page_hauteur
	 */
	public $page_hauteur;

	/**
	 * @var array format
	 */
	public $format;

	/**
	 * @var int marge_gauche
	 */
	public $marge_gauche;

	/**
	 * @var int marge_droite
	 */
	public $marge_droite;

	/**
	 * @var int marge_haute
	 */
	public $marge_haute;

	/**
	 * @var int marge_basse
	 */
	public $marge_basse;

	/**
	 * Issuer
	 * @var Societe    object that emits
	 */
	public $emetteur;


	/**
	 *	Constructor
	 *
	 *  @param		DoliDB		$db      Database handler
	 */
	public function __construct($db)
	{
		global $conf,$langs,$mysoc;

		// Translations
		$langs->loadLangs(array("main", "bills", "products", "orders", "bb2a@bb2a"));

		$this->db = $db;
		$this->name = "2- Bons pour facturation";
		$this->description = "Bon de commande avec bon de commission et fiche client";
		$this->update_main_doc_field = 1;		// Save the name of generated file as the main doc when generating a doc with this template

		// Dimension page
		$this->type = 'pdf';
		$formatarray=pdf_getFormat();
		$this->page_largeur = $formatarray['width'];
		$this->page_hauteur = $formatarray['height'];
		$this->format = array($this->page_largeur,$this->page_hauteur);
		$this->marge_gauche=isset($conf->global->MAIN_PDF_MARGIN_LEFT)?$conf->global->MAIN_PDF_MARGIN_LEFT:10;
		$this->marge_droite=isset($conf->global->MAIN_PDF_MARGIN_RIGHT)?$conf->global->MAIN_PDF_MARGIN_RIGHT:10;
		$this->marge_haute =isset($conf->global->MAIN_PDF_MARGIN_TOP)?$conf->global->MAIN_PDF_MARGIN_TOP:10;
		$this->marge_basse =isset($conf->global->MAIN_PDF_MARGIN_BOTTOM)?$conf->global->MAIN_PDF_MARGIN_BOTTOM:10;

		$this->option_logo = 1;                    // Display logo
		$this->option_tva = 1;                     // Manage the vat option FACTURE_TVAOPTION
		$this->option_modereg = 1;                 // Display payment mode
		$this->option_condreg = 1;                 // Display payment terms
		$this->option_codeproduitservice = 1;      // Display product-service code
		$this->option_multilang = 1;               // Available in several languages
		$this->option_escompte = 0;                // Displays if there has been a discount
		$this->option_credit_note = 0;             // Support credit notes
		$this->option_freetext = 1;				   // Support add of a personalised text
		$this->option_draft_watermark = 1;		   // Support add of a watermark on drafts

		$this->franchise=!$mysoc->tva_assuj;

		// Get source company
		$this->emetteur=$mysoc;
		if (empty($this->emetteur->country_code)) $this->emetteur->country_code=substr($langs->defaultlang, -2);    // By default, if was not defined

		// Define position of columns
		$this->posxref=$this->marge_gauche+1;
		if (!empty($conf->global->PRODUCT_USE_UNITS)) {
			$this->posxtva=101;
			$this->posxdesc=20;
			$this->posxup=118;
			$this->posxqty=135;
			$this->posxunit=151;
		} else {
			$this->posxtva=110;
			$this->posxdesc=28;
			$this->posxup=126;
			$this->posxqty=145;
			$this->posxunit=162;
		}
		$this->posxdiscount=162;
		$this->postotalht=174;
		if (! empty($conf->global->MAIN_GENERATE_DOCUMENTS_WITHOUT_VAT) || ! empty($conf->global->MAIN_GENERATE_DOCUMENTS_WITHOUT_VAT_COLUMN)) $this->posxtva=$this->posxup;
		$this->posxpicture=$this->posxtva - (empty($conf->global->MAIN_DOCUMENTS_WITH_PICTURE_WIDTH)?20:$conf->global->MAIN_DOCUMENTS_WITH_PICTURE_WIDTH);	// width of images
		if ($this->page_largeur < 210) { // To work with US executive format
			$this->posxpicture-=20;
			$this->posxtva-=20;
			$this->posxdesc-=20;
			$this->posxup-=20;
			$this->posxqty-=20;
			$this->posxunit-=20;
			$this->posxdiscount-=20;
			$this->postotalht-=20;
		}

		$this->tva=array();
		$this->localtax1=array();
		$this->localtax2=array();
		$this->atleastoneratenotnull=0;
		$this->atleastonediscount=0;

		if (!empty($conf->global->MAIN_PDF_TITLE_BACKGROUND_COLOR)) {
			$this->titelbackgroundcolor = explode(',', $conf->global->MAIN_PDF_TITLE_BACKGROUND_COLOR);
		} else {
			$this->titelbackgroundcolor = explode(',', "0,0,0");
		}

		if (!empty($conf->global->MAIN_PDF_TITLE_TEXT_COLOR)) {
			$this->titeltextcolor = explode(',', $conf->global->MAIN_PDF_TITLE_TEXT_COLOR);
		} else {
			$this->titeltextcolor = explode(',', "255,255,255");
		}
	}

    // phpcs:disable PEAR.NamingConventions.ValidFunctionName.ScopeNotCamelCaps
	/**
	 *  Function to build pdf onto disk
	 *
	 *  @param		Object		$object				Object to generate
	 *  @param		Translate	$outputlangs		Lang output object
	 *  @param		string		$srctemplatepath	Full path of source filename for generator using a template file
	 *  @param		int			$hidedetails		Do not show line details
	 *  @param		int			$hidedesc			Do not show desc
	 *  @param		int			$hideref			Do not show ref
	 *  @return     int             			    1=OK, 0=KO
	 */
	public function write_file($object, $outputlangs, $srctemplatepath = '', $hidedetails = 0, $hidedesc = 0, $hideref = 0)
	{
        // phpcs:enable
		global $user, $langs, $conf, $mysoc, $db, $hookmanager, $nblignes;

		if (! is_object($outputlangs)) $outputlangs=$langs;
		// For backward compatibility with FPDF, force output charset to ISO, because FPDF expect text to be encoded in ISO
		if (! empty($conf->global->MAIN_USE_FPDF)) $outputlangs->charset_output='ISO-8859-1';

		// Load translation files required by the page
		$outputlangs->loadLangs(array("main", "dict", "companies", "bills", "products", "orders", "deliveries"));

		$nblignes = count($object->lines);

		if ($conf->commande->multidir_output[$object->entity]) {
			$object->fetch_thirdparty();

			$deja_regle = 0;

			// Definition of $dir and $file
			if ($object->specimen) {
				$dir = $conf->commande->multidir_output[$object->entity];
				$file = $dir . "/SPECIMEN.pdf";
			} else {
				$objectref = dol_sanitizeFileName($object->ref);
				$dir = $conf->commande->multidir_output[$object->entity]."/".$objectref;
				$file = $dir ."/".$objectref."-Bon facturation.pdf";
			}

			if (! file_exists($dir)) {
				if (dol_mkdir($dir) < 0) {
					$this->error=$langs->transnoentities("ErrorCanNotCreateDir", $dir);
					return 0;
				}
			}

			if (file_exists($dir)) {
				// Add pdfgeneration hook
				if (! is_object($hookmanager)) {
					include_once DOL_DOCUMENT_ROOT.'/core/class/hookmanager.class.php';
					$hookmanager=new HookManager($this->db);
				}
				$hookmanager->initHooks(array('pdfgeneration'));
				$parameters=array('file'=>$file,'object'=>$object,'outputlangs'=>$outputlangs);
				global $action;
				$reshook=$hookmanager->executeHooks('beforePDFCreation', $parameters, $object, $action);    // Note that $action and $object may have been modified by some hooks

				// Create pdf instance
				$pdf=pdf_getInstance($this->format);
				$default_font_size = pdf_getPDFFontSize($outputlangs);	// Must be after pdf_getInstance
				$pdf->SetAutoPageBreak(1, 0);

				$heightforinfotot = 40;	// Height reserved to output the info and total part
				$heightforfreetext= (isset($conf->global->MAIN_PDF_FREETEXT_HEIGHT)?$conf->global->MAIN_PDF_FREETEXT_HEIGHT:0);	// Height reserved to output the free text on last page
				$heightforfooter = $this->marge_basse + 8;	// Height reserved to output the footer (value include bottom margin)
				if ($conf->global->MAIN_GENERATE_DOCUMENTS_SHOW_FOOT_DETAILS >0) $heightforfooter+= 6;

				if (class_exists('TCPDF')) {
					$pdf->setPrintHeader(false);
					$pdf->setPrintFooter(false);
				}
				$pdf->SetFont(pdf_getPDFFont($outputlangs));

				$pdf->Open();
				$pagenb=0;
				$pdf->SetDrawColor(128, 128, 128);

				$pdf->SetTitle($outputlangs->convToOutputCharset($object->ref."-Bon facturation"));
				$pdf->SetSubject($outputlangs->transnoentities("PdfOrderTitle"));
				$pdf->SetCreator("Dolibarr ".DOL_VERSION);
				$pdf->SetAuthor($outputlangs->convToOutputCharset($user->getFullName($outputlangs)));
				$pdf->SetKeyWords($outputlangs->convToOutputCharset($object->ref)." ".$outputlangs->transnoentities("PdfOrderTitle")." ".$outputlangs->convToOutputCharset($object->thirdparty->name));
				if (! empty($conf->global->MAIN_DISABLE_PDF_COMPRESSION)) $pdf->SetCompression(false);

				$pdf->SetMargins($this->marge_gauche, $this->marge_haute, $this->marge_droite);   // Left, Top, Right

				/*
				// Récupére commercial
				*/
				$idcommercial=$object->getIdContact('internal', 'SALESREPFOLL');

				if ($idcommercial) {
					$idcommercial = $idcommercial[0];
				} else {
					$sql = "SELECT * FROM ".MAIN_DB_PREFIX."societe_commerciaux";
					$sql.= " WHERE fk_soc = ".$object->thirdparty->id;
					$sql.= " ORDER BY rowid";
					$resql = $this->db->query($sql);
					$row = $this->db->fetch_row($resql);
					$idcommercial = $row[2];
				}

				/*
				// Récupére activitée
				*/
				$sql = "SELECT * FROM ".MAIN_DB_PREFIX."categorie_societe";
				$sql.= " WHERE fk_soc = ".$object->thirdparty->id." and (fk_categorie=16 or fk_categorie=17 or fk_categorie=18)";
				$resql = $this->db->query($sql);
				$row = $this->db->fetch_row($resql);
				$idcategorie = !empty($row[0])?$row[0]:'';
				if (empty($idcategorie)) {
					$sql = "SELECT * FROM ".MAIN_DB_PREFIX."categorie_societe";
					$sql.= " WHERE fk_soc = ".$object->thirdparty->id;
					$resql = $this->db->query($sql);
					$row = $this->db->fetch_row($resql);
					$idcategorie = !empty($row[0])?$row[0]:'';
				}

				// Positionne $this->atleastonediscount si on a au moins une remise
				for ($i = 0 ; $i < $nblignes ; $i++) {
					if ($object->lines[$i]->remise_percent) {
						$this->atleastonediscount++;
					}
				}
				if (empty($this->atleastonediscount)) {
					$delta = ($this->postotalht - $this->posxdiscount);
					$this->posxpicture+=$delta;
					$this->posxtva+=$delta;
					$this->posxup+=$delta;
					$this->posxqty+=$delta;
					$this->posxunit+=$delta;
					$this->posxdiscount+=$delta;
					// post of fields after are not modified, stay at same position
				}

				// New page
				$pdf->AddPage();
				if (! empty($tplidx)) $pdf->useTemplate($tplidx);
				$pagenb++;
				$top_shift = $this->_pagehead($pdf, $object, 1, $outputlangs);
				$pdf->SetFont('', '', $default_font_size - 1);
				$pdf->MultiCell(0, 3, '');		// Set interline to 3
				$pdf->SetTextColor(0, 0, 0);

				$posyForTabTop = $pdf->gety();
				if ($posyForTabTop < 100)$posyForTabTop=100;
				$tab_top = $posyForTabTop + $top_shift;
				$tab_top_newpage = (empty($conf->global->MAIN_PDF_DONOTREPEAT_HEAD)?30+$top_shift:10);

				// Incoterm
				if (!empty($conf->incoterm->enabled)) {
					$desc_incoterms = $object->getIncotermsForPDF();
					if ($desc_incoterms) {
						$tab_top -= 2;

						$pdf->SetFont('', '', $default_font_size - 1);
						$pdf->writeHTMLCell(190, 3, $this->posxdesc-1, $tab_top-1, dol_htmlentitiesbr($desc_incoterms), 0, 1);
						$nexY = $pdf->GetY();
						$height_incoterms=$nexY-$tab_top;

						// Rect prend une longueur en 3eme param
						$pdf->SetDrawColor(192, 192, 192);
						$pdf->Rect($this->marge_gauche, $tab_top-1, $this->page_largeur-$this->marge_gauche-$this->marge_droite, $height_incoterms+1);

						$tab_top = $nexY+6;
					}
				}

				// Affiche notes
				$notetoshow=empty($object->note_public)?'':$object->note_public;
				if (! empty($conf->global->MAIN_ADD_SALE_REP_SIGNATURE_IN_NOTE)) {
					// Get first sale rep
					if (is_object($object->thirdparty)) {
						$salereparray=$object->thirdparty->getSalesRepresentatives($user);
						$salerepobj=new User($this->db);
						$salerepobj->fetch($salereparray[0]['id']);
						if (! empty($salerepobj->signature)) $notetoshow=dol_concatdesc($notetoshow, $salerepobj->signature);
					}
				}
				if ($notetoshow) {
					$tab_top -= 2;

					$substitutionarray=pdf_getSubstitutionArray($outputlangs, null, $object);
					complete_substitutions_array($substitutionarray, $outputlangs, $object);
					$notetoshow = make_substitutions($notetoshow, $substitutionarray, $outputlangs);
					$notetoshow = convertBackOfficeMediasLinksToPublicLinks($notetoshow);

					$pdf->SetFont('', '', $default_font_size - 1);
					$pdf->writeHTMLCell(190, 3, $this->posxdesc-1, $tab_top-1, dol_htmlentitiesbr($notetoshow), 0, 1);
					$nexY = $pdf->GetY();
					$height_note=$nexY-$tab_top;

					// Rect prend une longueur en 3eme param
					$pdf->SetDrawColor(192, 192, 192);
					$pdf->Rect($this->marge_gauche, $tab_top-1, $this->page_largeur-$this->marge_gauche-$this->marge_droite, $height_note+1);

					$tab_top = $nexY+6;
				}

				// Affiche les contacts
				$tab_top += $this->getContact($pdf, $object, $outputlangs);
				$tab_top = $pdf->gety();

				$iniY = $tab_top + 7;
				$curY = $tab_top + 7;
				$nexY = $tab_top + 7;

				// Loop on each lines
				for ($i = 0 ; $i < $nblignes ; $i++) {
					$curY = $nexY;
					$pdf->SetFont('', '', $default_font_size - 1);   // Into loop to work with multipage
					$pdf->SetTextColor(0, 0, 0);

					$pdf->setTopMargin($tab_top_newpage + 8);
					$pdf->setPageOrientation('', 1, $heightforfooter+$heightforfreetext+$heightforinfotot);	// The only function to edit the bottom margin of current page to set it.
					$pageposbefore=$pdf->getPage();

					// Description of product line
					$curX = $this->posxdesc-1;

					$showpricebeforepagebreak=1;

					$pdf->startTransaction();
					pdf_writelinedesc($pdf, $object, $i, $outputlangs, $this->posxqty-$curX, 3, $curX, $curY, $hideref, $hidedesc);
					$pageposafter=$pdf->getPage();
					if ($pageposafter > $pageposbefore) {	// There is a pagebreak
						$pdf->rollbackTransaction(true);
						$pageposafter=$pageposbefore;
						//print $pageposafter.'-'.$pageposbefore;exit;
						$pdf->setPageOrientation('', 1, $heightforfooter);	// The only function to edit the bottom margin of current page to set it.
						pdf_writelinedesc($pdf, $object, $i, $outputlangs, $this->posxqty-$curX, 4, $curX, $curY, $hideref, $hidedesc);
						$pageposafter=$pdf->getPage();
						$posyafter=$pdf->GetY();
						if ($posyafter > ($this->page_hauteur - ($heightforfooter+$heightforfreetext+$heightforinfotot))) {	// There is no space left for total+free text
							if ($i == ($nblignes-1)) {	// No more lines, and no space left to show total, so we create a new page
								$pdf->AddPage('', '', true);
								if (! empty($tplidx)) $pdf->useTemplate($tplidx);
								if (empty($conf->global->MAIN_PDF_DONOTREPEAT_HEAD)) $top_shift = $this->_pagehead($pdf, $object, 0, $outputlangs);
								$pdf->setPage($pageposafter+1);
							}
						} else {
							// We found a page break
							$showpricebeforepagebreak=0;
						}
					} else // No pagebreak
					{
						$pdf->commitTransaction();
					}
					$posYAfterDescription=$pdf->GetY();

					$nexY = $pdf->GetY();
					$pageposafter=$pdf->getPage();

					$pdf->setPage($pageposbefore);
					$pdf->setTopMargin($this->marge_haute);
					$pdf->setPageOrientation('', 1, 0);	// The only function to edit the bottom margin of current page to set it.

					// We suppose that a too long description is moved completely on next page
					if ($pageposafter > $pageposbefore && empty($showpricebeforepagebreak)) {
						$pdf->setPage($pageposafter); $curY = $tab_top_newpage + 8;
					}

					$pdf->SetFont('', '', $default_font_size - 1);   // On repositionne la police par defaut

					// VAT Rate
					if (empty($conf->global->MAIN_GENERATE_DOCUMENTS_WITHOUT_VAT) && empty($conf->global->MAIN_GENERATE_DOCUMENTS_WITHOUT_VAT_COLUMN)) {
						$vat_rate = pdf_getlinevatrate($object, $i, $outputlangs, $hidedetails);
						$pdf->SetXY($this->posxtva-5, $curY);
						$pdf->MultiCell($this->posxup-$this->posxtva+4, 3, $vat_rate, 0, 'R');
					}

					// Product ref
					$up_excl_ref = pdf_getlineref($object, $i, $outputlangs);
					$pdf->SetXY($this->posxref, $curY);
					$pdf->MultiCell($this->posxdesc-$this->posxref-1, 3, $up_excl_ref, 0, 'C', 0);

					// Unit price before discount
					$up_excl_tax = pdf_getlineupexcltax($object, $i, $outputlangs, $hidedetails);
					$pdf->SetXY($this->posxup, $curY);
					$pdf->MultiCell($this->posxqty-$this->posxup-0.8, 3, $up_excl_tax, 0, 'R', 0);

					// Quantity
					$qty = pdf_getlineqty($object, $i, $outputlangs, $hidedetails);
					$pdf->SetXY($this->posxqty, $curY);
					$pdf->MultiCell($this->posxunit-$this->posxqty-0.8, 4, $qty, 0, 'C');  // Enough for 6 chars

					// Unit
					if (!empty($conf->global->PRODUCT_USE_UNITS)) {
						$unit = pdf_getlineunit($object, $i, $outputlangs, $hidedetails, $hookmanager);
						$pdf->SetXY($this->posxunit, $curY);
						$pdf->MultiCell($this->posxdiscount-$this->posxunit-0.8, 4, $unit, 0, 'L');
					}

					// Discount on line
					$pdf->SetXY($this->posxdiscount, $curY);
					if ($object->lines[$i]->remise_percent) {
						$pdf->SetXY($this->posxdiscount-2, $curY);
						$remise_percent = pdf_getlineremisepercent($object, $i, $outputlangs, $hidedetails);
						$pdf->MultiCell($this->postotalht-$this->posxdiscount+2, 3, $remise_percent, 0, 'R');
					}

					// Total HT line
					$total_excl_tax = pdf_getlinetotalexcltax($object, $i, $outputlangs, $hidedetails);
					$pdf->SetXY($this->postotalht, $curY);
					$pdf->MultiCell($this->page_largeur-$this->marge_droite-$this->postotalht, 3, $total_excl_tax, 0, 'R', 0);

					// Collecte des totaux par valeur de tva dans $this->tva["taux"]=total_tva
					if (!empty($conf->multicurrency->enabled) && $object->multicurrency_tx != 1) $tvaligne=$object->lines[$i]->multicurrency_total_tva;
					else $tvaligne=$object->lines[$i]->total_tva;

					$localtax1ligne=$object->lines[$i]->total_localtax1;
					$localtax2ligne=$object->lines[$i]->total_localtax2;
					$localtax1_rate=$object->lines[$i]->localtax1_tx;
					$localtax2_rate=$object->lines[$i]->localtax2_tx;
					$localtax1_type=$object->lines[$i]->localtax1_type;
					$localtax2_type=$object->lines[$i]->localtax2_type;

					if ($object->remise_percent) $tvaligne-=($tvaligne*$object->remise_percent)/100;
					if ($object->remise_percent) $localtax1ligne-=($localtax1ligne*$object->remise_percent)/100;
					if ($object->remise_percent) $localtax2ligne-=($localtax2ligne*$object->remise_percent)/100;

					$vatrate=(string) $object->lines[$i]->tva_tx;

					// Retrieve type from database for backward compatibility with old records
					if ((! isset($localtax1_type) || $localtax1_type=='' || ! isset($localtax2_type) || $localtax2_type=='') // if tax type not defined
					&& (! empty($localtax1_rate) || ! empty($localtax2_rate))) { // and there is local tax
						$localtaxtmp_array=getLocalTaxesFromRate($vatrate, 0, $object->thirdparty, $mysoc);
						$localtax1_type = $localtaxtmp_array[0];
						$localtax2_type = $localtaxtmp_array[2];
					}

					// retrieve global local tax
					if ($localtax1_type && $localtax1ligne != 0)
						$this->localtax1[$localtax1_type][$localtax1_rate]+=$localtax1ligne;
					if ($localtax2_type && $localtax2ligne != 0)
						$this->localtax2[$localtax2_type][$localtax2_rate]+=$localtax2ligne;

					if (($object->lines[$i]->info_bits & 0x01) == 0x01) $vatrate.='*';
					if (! isset($this->tva[$vatrate])) 				$this->tva[$vatrate]=0;
					$this->tva[$vatrate] += $tvaligne;

					// Add line
					if (! empty($conf->global->MAIN_PDF_DASH_BETWEEN_LINES) && $i < ($nblignes - 1)) {
						$pdf->setPage($pageposafter);
						$pdf->SetLineStyle(array('dash'=>'1,1','color'=>array(80,80,80)));
						//$pdf->SetDrawColor(190,190,200);
						$pdf->line($this->marge_gauche, $nexY+1, $this->page_largeur - $this->marge_droite, $nexY+1);
						$pdf->SetLineStyle(array('dash'=>0));
					}

					$nexY+=2;    // Passe espace entre les lignes

					// Detect if some page were added automatically and output _tableau for past pages
					while ($pagenb < $pageposafter) {
						$pdf->setPage($pagenb);
						if ($pagenb == 1) {
							$this->_tableau($pdf, $tab_top, $this->page_hauteur - $tab_top - $heightforfooter, 0, $outputlangs, 0, 1, $object->multicurrency_code);
						} else {
							$this->_tableau($pdf, $tab_top_newpage, $this->page_hauteur - $tab_top_newpage - $heightforfooter, 0, $outputlangs, 0, 1, $object->multicurrency_code);
						}
						$this->_pagefoot($pdf, $object, $outputlangs, 1);
						$pagenb++;
						$pdf->setPage($pagenb);
						$pdf->setPageOrientation('', 1, 0);	// The only function to edit the bottom margin of current page to set it.
						if (empty($conf->global->MAIN_PDF_DONOTREPEAT_HEAD)) $top_shift = $this->_pagehead($pdf, $object, 0, $outputlangs);
					}
					if (isset($object->lines[$i+1]->pagebreak) && $object->lines[$i+1]->pagebreak) {
						if ($pagenb == 1) {
							$this->_tableau($pdf, $tab_top, $this->page_hauteur - $tab_top - $heightforfooter, 0, $outputlangs, 0, 1, $object->multicurrency_code);
						} else {
							$this->_tableau($pdf, $tab_top_newpage, $this->page_hauteur - $tab_top_newpage - $heightforfooter, 0, $outputlangs, 0, 1, $object->multicurrency_code);
						}
						$this->_pagefoot($pdf, $object, $outputlangs, 1);
						// New page
						$pdf->AddPage();
						if (! empty($tplidx)) $pdf->useTemplate($tplidx);
						$pagenb++;
						if (empty($conf->global->MAIN_PDF_DONOTREPEAT_HEAD)) $top_shift = $this->_pagehead($pdf, $object, 0, $outputlangs);
					}
				}

				// Show square
				if ($pagenb == 1)
					$this->_tableau($pdf, $tab_top, $this->page_hauteur - $tab_top - $heightforinfotot - $heightforfreetext - $heightforfooter, 0, $outputlangs, 0, 0, $object->multicurrency_code);
				else $this->_tableau($pdf, $tab_top_newpage, $this->page_hauteur - $tab_top_newpage - $heightforinfotot - $heightforfreetext - $heightforfooter, 0, $outputlangs, 0, 0, $object->multicurrency_code);
				$bottomlasttab=$this->page_hauteur - $heightforinfotot - $heightforfreetext - $heightforfooter + 1;

				// Affiche zone infos
				//$posy=$this->_tableau_info($pdf, $object, $bottomlasttab, $outputlangs);

				// Affiche zone totaux
				$posy=$this->_tableau_tot($pdf, $object, $deja_regle, $bottomlasttab, $outputlangs);

				// Affiche zone versements
				/*
				if ($deja_regle)
				{
					$posy=$this->_tableau_versements($pdf, $object, $posy, $outputlangs);
				}
				*/

				// Pied de page
				$this->_pagefoot($pdf, $object, $outputlangs);
				if (method_exists($pdf, 'AliasNbPages')) $pdf->AliasNbPages();

				// New page
				$formatarray = pdf_getFormat();
				$this->page_largeur = $formatarray['height'];
				$this->page_hauteur = $formatarray['width'];
				$this->format = array($this->page_hauteur,$this->page_largeur);
				$pdf->AddPage('L');
				if (! empty($tplidx)) $pdf->useTemplate($tplidx);
				$pagenb++;

				$top_shift = $this->_pageheadTabComm($pdf, $object, 1, $outputlangs, $idcommercial);

				$tab_top = 50 + $top_shift;

				//Affiche tableau des commissions
				$this->tableauComm($pdf, $object, $outputlangs, $tab_top, $idcategorie);

				// Pied de page
				$this->_pagefoot($pdf, $object, $outputlangs);
				if (method_exists($pdf, 'AliasNbPages')) $pdf->AliasNbPages();


				// New page
				$formatarray = pdf_getFormat();
				$this->page_largeur = $formatarray['width'];
				$this->page_hauteur = $formatarray['height'];
				$this->format = array($this->page_hauteur,$this->page_largeur);
				$pdf->AddPage('P');
				if (! empty($tplidx)) $pdf->useTemplate($tplidx);
				$pagenb++;

				// Fiche contact
				$this->fiche($pdf, $object, $outputlangs, $posy=5, $idcommercial, $idcategorie);

				// Affiche les contacts
				$tab_top += $this->getContact($pdf, $object, $outputlangs);

				$pdf->Close();

				$pdf->Output($file, 'F');

				// Add pdfgeneration hook
				$hookmanager->initHooks(array('pdfgeneration'));
				$parameters=array('file'=>$file, 'object'=>$object, 'outputlangs'=>$outputlangs);
				global $action;
				$reshook=$hookmanager->executeHooks('afterPDFCreation', $parameters, $this, $action);    // Note that $action and $object may have been modified by some hooks
				if ($reshook < 0) {
					$this->error = $hookmanager->error;
					$this->errors = $hookmanager->errors;
				}

				if (! empty($conf->global->MAIN_UMASK))
					@chmod($file, octdec($conf->global->MAIN_UMASK));

				$this->result = array('fullpath'=>$file);

				return 1;   // Pas d'erreur
			} else {
				$this->error=$langs->transnoentities("ErrorCanNotCreateDir", $dir);
				return 0;
			}
		} else {
			$this->error=$langs->transnoentities("ErrorConstantNotDefined", "COMMANDE_OUTPUTDIR");
			return 0;
		}
	}

	// phpcs:disable PEAR.NamingConventions.ValidFunctionName.PublicUnderscore
    // phpcs:disable PEAR.NamingConventions.ValidFunctionName.ScopeNotCamelCaps
	/**
	 *  Show payments table
	 *
	 *  @param	TCPDF		$pdf     		Object PDF
	 *  @param  Object		$object			Object order
	 *	@param	int			$posy			Position y in PDF
	 *	@param	Translate	$outputlangs	Object langs for output
	 *	@return int							<0 if KO, >0 if OK
	 */
	protected function _tableau_versements(&$pdf, $object, $posy, $outputlangs)
	{
        // phpcs:enable
	}

	// phpcs:disable PEAR.NamingConventions.ValidFunctionName.PublicUnderscore
    // phpcs:disable PEAR.NamingConventions.ValidFunctionName.ScopeNotCamelCaps
	/**
	 *   Show miscellaneous information (payment mode, payment term, ...)
	 *
	 *   @param		TCPDF		$pdf     		Object PDF
	 *   @param		Object		$object			Object to show
	 *   @param		int			$posy			Y
	 *   @param		Translate	$outputlangs	Langs object
	 *   @return	void
	 */
	protected function _tableau_info(&$pdf, $object, $posy, $outputlangs)
	{
        // phpcs:enable
		global $conf;
		$default_font_size = pdf_getPDFFontSize($outputlangs);
		$default_font = pdf_getPDFFont($outputlangs);
		$pdf->SetFont($default_font, '', $default_font_size);

		$pdf->SetXY($this->marge_gauche, $posy);

		// Affiche notes
		$notetoshow=empty($object->note_private)?'':$object->note_private;

		if ($notetoshow) {
			$tab_top = $posy+3;

			$substitutionarray=pdf_getSubstitutionArray($outputlangs, null, $object);
			complete_substitutions_array($substitutionarray, $outputlangs, $object);
			$notetoshow = make_substitutions($notetoshow, $substitutionarray, $outputlangs);
			$notetoshow = convertBackOfficeMediasLinksToPublicLinks($notetoshow);


			$pdf->writeHTMLCell($this->page_largeur-$this->marge_gauche-$this->marge_droite, 3, $this->marge_gauche+1, $tab_top, dol_htmlentitiesbr($notetoshow), 0, 1);
			$nexY = $pdf->GetY();
			$height_note=$nexY-$tab_top;

			// Rect prend une longueur en 3eme param
			$pdf->SetDrawColor(192, 192, 192);
			$pdf->Rect($this->marge_gauche, $tab_top-1, $this->page_largeur-$this->marge_gauche-$this->marge_droite, $height_note+1);
		}

		return $posy;
	}

	// phpcs:disable PEAR.NamingConventions.ValidFunctionName.PublicUnderscore
    // phpcs:disable PEAR.NamingConventions.ValidFunctionName.ScopeNotCamelCaps
	/**
	 *	Show total to pay
	 *
	 *	@param	TCPDF		$pdf            Object PDF
	 *	@param  Facture		$object         Object invoice
	 *	@param  int			$deja_regle     Montant deja regle
	 *	@param	int			$posy			Position depart
	 *	@param	Translate	$outputlangs	Objet langs
	 *	@return int							Position pour suite
	 */
	protected function _tableau_tot(&$pdf, $object, $deja_regle, $posy, $outputlangs)
	{
        // phpcs:enable
		global $conf,$mysoc;

		$default_font_size = pdf_getPDFFontSize($outputlangs);

		$tab2_top = $posy;
		$tab2_hl = 4;
		$pdf->SetFont('', '', $default_font_size - 1);

		// Tableau total
		$col1x = 120; $col2x = 170;
		if ($this->page_largeur < 210) { // To work with US executive format
			$col2x-=20;
		}
		$largcol2 = ($this->page_largeur - $this->marge_droite - $col2x);

		$useborder=0;
		$index = 0;

		// Total HT
		$pdf->SetFillColor(255, 255, 255);
		$pdf->SetXY($col1x, $tab2_top + 0);
		$pdf->MultiCell($col2x-$col1x, $tab2_hl, $outputlangs->transnoentities("TotalHT"), 0, 'L', 1);

		$total_ht = ((!empty($conf->multicurrency->enabled) && isset($object->multicurrency_tx) && $object->multicurrency_tx != 1) ? $object->multicurrency_total_ht : $object->total_ht);
		$pdf->SetXY($col2x, $tab2_top + 0);
		$pdf->MultiCell($largcol2, $tab2_hl, price($total_ht + (! empty($object->remise)?$object->remise:0), 0, $outputlangs), 0, 'R', 1);

		// Show VAT by rates and total
		$pdf->SetFillColor(248, 248, 248);

		$total_ttc = (!empty($conf->multicurrency->enabled) && $object->multicurrency_tx != 1) ? $object->multicurrency_total_ttc : $object->total_ttc;

		$this->atleastoneratenotnull=0;
		if (empty($conf->global->MAIN_GENERATE_DOCUMENTS_WITHOUT_VAT)) {
			$tvaisnull=((! empty($this->tva) && count($this->tva) == 1 && isset($this->tva['0.000']) && is_float($this->tva['0.000'])) ? true : false);
			if (! empty($conf->global->MAIN_GENERATE_DOCUMENTS_WITHOUT_VAT_IFNULL) && $tvaisnull) {
				// Nothing to do
			} else {
				//Local tax 1 before VAT
				//if (! empty($conf->global->FACTURE_LOCAL_TAX1_OPTION) && $conf->global->FACTURE_LOCAL_TAX1_OPTION=='localtax1on')
				//{
				foreach ($this->localtax1 as $localtax_type => $localtax_rate) {
					if (in_array((string) $localtax_type, array('1','3','5'))) continue;
					foreach ($localtax_rate as $tvakey => $tvaval) {
						if ($tvakey!=0) {    // On affiche pas taux 0
							//$this->atleastoneratenotnull++;

							$index++;
							$pdf->SetXY($col1x, $tab2_top + $tab2_hl * $index);

							$tvacompl='';
							if (preg_match('/\*/', $tvakey)) {
								$tvakey=str_replace('*', '', $tvakey);
								$tvacompl = " (".$outputlangs->transnoentities("NonPercuRecuperable").")";
							}
							$totalvat = $outputlangs->transcountrynoentities("TotalLT1", $mysoc->country_code).' ';
							$totalvat.=vatrate(abs($tvakey), 1).$tvacompl;
							$pdf->MultiCell($col2x-$col1x, $tab2_hl, $totalvat, 0, 'L', 1);

							$pdf->SetXY($col2x, $tab2_top + $tab2_hl * $index);
							$pdf->MultiCell($largcol2, $tab2_hl, price($tvaval, 0, $outputlangs), 0, 'R', 1);
						}
					}
				}
				//}
				//Local tax 2 before VAT
				//if (! empty($conf->global->FACTURE_LOCAL_TAX2_OPTION) && $conf->global->FACTURE_LOCAL_TAX2_OPTION=='localtax2on')
				//{
				foreach ($this->localtax2 as $localtax_type => $localtax_rate) {
					if (in_array((string) $localtax_type, array('1','3','5'))) continue;
					foreach ($localtax_rate as $tvakey => $tvaval) {
						if ($tvakey!=0) {    // On affiche pas taux 0
							//$this->atleastoneratenotnull++;



							$index++;
							$pdf->SetXY($col1x, $tab2_top + $tab2_hl * $index);

							$tvacompl='';
							if (preg_match('/\*/', $tvakey)) {
								$tvakey=str_replace('*', '', $tvakey);
								$tvacompl = " (".$outputlangs->transnoentities("NonPercuRecuperable").")";
							}
							$totalvat = $outputlangs->transcountrynoentities("TotalLT2", $mysoc->country_code).' ';
							$totalvat.=vatrate(abs($tvakey), 1).$tvacompl;
							$pdf->MultiCell($col2x-$col1x, $tab2_hl, $totalvat, 0, 'L', 1);

							$pdf->SetXY($col2x, $tab2_top + $tab2_hl * $index);
							$pdf->MultiCell($largcol2, $tab2_hl, price($tvaval, 0, $outputlangs), 0, 'R', 1);
						}
					}
				}
				//}
				// VAT
				foreach ($this->tva as $tvakey => $tvaval) {
					if ($tvakey != 0) {    // On affiche pas taux 0
						$this->atleastoneratenotnull++;

						$index++;
						$pdf->SetXY($col1x, $tab2_top + $tab2_hl * $index);

						$tvacompl='';
						if (preg_match('/\*/', $tvakey)) {
							$tvakey=str_replace('*', '', $tvakey);
							$tvacompl = " (".$outputlangs->transnoentities("NonPercuRecuperable").")";
						}
						$totalvat =$outputlangs->transcountrynoentities("TotalVAT", $mysoc->country_code).' ';
						$totalvat.=vatrate($tvakey, 1).$tvacompl;
						$pdf->MultiCell($col2x-$col1x, $tab2_hl, $totalvat, 0, 'L', 1);

						$pdf->SetXY($col2x, $tab2_top + $tab2_hl * $index);
						$pdf->MultiCell($largcol2, $tab2_hl, price($tvaval, 0, $outputlangs), 0, 'R', 1);
					}
				}

				//Local tax 1 after VAT
				//if (! empty($conf->global->FACTURE_LOCAL_TAX1_OPTION) && $conf->global->FACTURE_LOCAL_TAX1_OPTION=='localtax1on')
				//{
				foreach ($this->localtax1 as $localtax_type => $localtax_rate) {
					if (in_array((string) $localtax_type, array('2','4','6'))) continue;

					foreach ($localtax_rate as $tvakey => $tvaval) {
						if ($tvakey != 0) {    // On affiche pas taux 0
							//$this->atleastoneratenotnull++;

							$index++;
							$pdf->SetXY($col1x, $tab2_top + $tab2_hl * $index);

							$tvacompl='';
							if (preg_match('/\*/', $tvakey)) {
								$tvakey=str_replace('*', '', $tvakey);
								$tvacompl = " (".$outputlangs->transnoentities("NonPercuRecuperable").")";
							}
							$totalvat = $outputlangs->transcountrynoentities("TotalLT1", $mysoc->country_code).' ';

							$totalvat.=vatrate(abs($tvakey), 1).$tvacompl;
							$pdf->MultiCell($col2x-$col1x, $tab2_hl, $totalvat, 0, 'L', 1);
							$pdf->SetXY($col2x, $tab2_top + $tab2_hl * $index);
							$pdf->MultiCell($largcol2, $tab2_hl, price($tvaval, 0, $outputlangs), 0, 'R', 1);
						}
					}
				}
				//}
				//Local tax 2 after VAT
				//if (! empty($conf->global->FACTURE_LOCAL_TAX2_OPTION) && $conf->global->FACTURE_LOCAL_TAX2_OPTION=='localtax2on')
				//{
				foreach ($this->localtax2 as $localtax_type => $localtax_rate) {
					if (in_array((string) $localtax_type, array('2','4','6'))) continue;

					foreach ($localtax_rate as $tvakey => $tvaval) {
						if ($tvakey != 0) {    // On affiche pas taux 0
							//$this->atleastoneratenotnull++;

							$index++;
							$pdf->SetXY($col1x, $tab2_top + $tab2_hl * $index);

							$tvacompl='';
							if (preg_match('/\*/', $tvakey)) {
								$tvakey=str_replace('*', '', $tvakey);
								$tvacompl = " (".$outputlangs->transnoentities("NonPercuRecuperable").")";
							}
							$totalvat = $outputlangs->transcountrynoentities("TotalLT2", $mysoc->country_code).' ';

							$totalvat.=vatrate(abs($tvakey), 1).$tvacompl;
							$pdf->MultiCell($col2x-$col1x, $tab2_hl, $totalvat, 0, 'L', 1);

							$pdf->SetXY($col2x, $tab2_top + $tab2_hl * $index);
							$pdf->MultiCell($largcol2, $tab2_hl, price($tvaval, 0, $outputlangs), 0, 'R', 1);
						}
					}
				}
				//}

				// Total TTC
				$index++;
				$pdf->SetXY($col1x, $tab2_top + $tab2_hl * $index);
				$pdf->SetTextColor(0, 0, 60);
				$pdf->SetFillColor(224, 224, 224);
				$pdf->MultiCell($col2x-$col1x, $tab2_hl, $outputlangs->transnoentities("TotalTTC"), $useborder, 'L', 1);

				$pdf->SetXY($col2x, $tab2_top + $tab2_hl * $index);
				$pdf->MultiCell($largcol2, $tab2_hl, price($total_ttc, 0, $outputlangs), $useborder, 'R', 1);
			}
		}

		$pdf->SetTextColor(0, 0, 0);

		$creditnoteamount=0;
		$depositsamount=0;
		//$creditnoteamount=$object->getSumCreditNotesUsed();
		//$depositsamount=$object->getSumDepositsUsed();
		//print "x".$creditnoteamount."-".$depositsamount;exit;
		$resteapayer = price2num($total_ttc - $deja_regle - $creditnoteamount - $depositsamount, 'MT');
		if (!empty($object->paye)) $resteapayer=0;

		if ($deja_regle > 0) {
			// Already paid + Deposits
			$index++;

			$pdf->SetXY($col1x, $tab2_top + $tab2_hl * $index);
			$pdf->MultiCell($col2x-$col1x, $tab2_hl, $outputlangs->transnoentities("AlreadyPaid"), 0, 'L', 0);
			$pdf->SetXY($col2x, $tab2_top + $tab2_hl * $index);
			$pdf->MultiCell($largcol2, $tab2_hl, price($deja_regle, 0, $outputlangs), 0, 'R', 0);

			$index++;
			$pdf->SetTextColor(0, 0, 60);
			$pdf->SetFillColor(224, 224, 224);
			$pdf->SetXY($col1x, $tab2_top + $tab2_hl * $index);
			$pdf->MultiCell($col2x-$col1x, $tab2_hl, $outputlangs->transnoentities("RemainderToPay"), $useborder, 'L', 1);

			$pdf->SetXY($col2x, $tab2_top + $tab2_hl * $index);
			$pdf->MultiCell($largcol2, $tab2_hl, price($resteapayer, 0, $outputlangs), $useborder, 'R', 1);

			$pdf->SetFont('', '', $default_font_size - 1);
			$pdf->SetTextColor(0, 0, 0);
		}

		$index++;
		return ($tab2_top + ($tab2_hl * $index));
	}

	// phpcs:disable PEAR.NamingConventions.ValidFunctionName.PublicUnderscore
	/**
	 *   Show table for lines
	 *
	 *   @param		TCPDF		$pdf     		Object PDF
	 *   @param		string		$tab_top		Top position of table
	 *   @param		string		$tab_height		Height of table (rectangle)
	 *   @param		int			$nexY			Y (not used)
	 *   @param		Translate	$outputlangs	Langs object
	 *   @param		int			$hidetop		1=Hide top bar of array and title, 0=Hide nothing, -1=Hide only title
	 *   @param		int			$hidebottom		Hide bottom bar of array
	 *   @param		string		$currency		Currency code
	 *   @return	void
	 */
	protected function _tableau(&$pdf, $tab_top, $tab_height, $nexY, $outputlangs, $hidetop = 0, $hidebottom = 0, $currency = '')
	{
		global $conf;

		// Force to disable hidetop and hidebottom
		$hidebottom=0;
		if ($hidetop) $hidetop=-1;

		$currency = !empty($currency) ? $currency : $conf->currency;
		$default_font_size = pdf_getPDFFontSize($outputlangs);
		$default_font = pdf_getPDFFont($outputlangs);

		// Amount in (at tab_top - 1)
		$pdf->SetTextColor(0, 0, 0);
		$pdf->SetFont('', 'B', $default_font_size);

		if (empty($hidetop)) {
			$titre = $outputlangs->transnoentities("AmountInCurrency", $outputlangs->transnoentitiesnoconv("Currency".$currency));
			$pdf->SetXY($this->page_largeur - $this->marge_droite - ($pdf->GetStringWidth($titre) + 3), $tab_top-4);
			$pdf->SetDrawColor($this->titelbackgroundcolor[0], $this->titelbackgroundcolor[1], $this->titelbackgroundcolor[2]);
			$pdf->SetFillColor($this->titelbackgroundcolor[0], $this->titelbackgroundcolor[1], $this->titelbackgroundcolor[2]);
			$pdf->SetTextColor($this->titeltextcolor[0], $this->titeltextcolor[1], $this->titeltextcolor[2]);
			$pdf->Rect($this->marge_gauche, $tab_top, $this->page_largeur-$this->marge_droite-$this->marge_gauche, 5, 'F', null);
		}


		if (empty($hidetop)) {
			$pdf->SetXY($this->posxdesc-1, $tab_top+1);
			$pdf->MultiCell(108, 2, $outputlangs->transnoentities("Designation"), '', 'C');
		}

		if (empty($conf->global->MAIN_GENERATE_DOCUMENTS_WITHOUT_VAT) && empty($conf->global->MAIN_GENERATE_DOCUMENTS_WITHOUT_VAT_COLUMN)) {
			if (empty($hidetop)) {
				$pdf->SetXY($this->posxtva-3, $tab_top+1);
				$pdf->MultiCell($this->posxup-$this->posxtva+3, 2, $outputlangs->transnoentities("VAT"), '', 'C');
			}
		}
		if (empty($hidetop)) {
			$pdf->SetXY($this->posxup-1, $tab_top+1);
			$pdf->MultiCell($this->posxqty-$this->posxup-1, 2, $outputlangs->transnoentities("PriceUHT"), '', 'C');
		}

		if (empty($hidetop)) {
			$pdf->SetXY($this->posxref-1, $tab_top+1);
			$pdf->MultiCell($this->posxdesc-$this->posxref-1, 2, $outputlangs->transnoentities("Ref"), '', 'C');
		}
		if (empty($hidetop)) {
			$pdf->SetXY($this->posxqty-1, $tab_top+1);
			$pdf->MultiCell($this->posxunit-$this->posxqty-1, 2, $outputlangs->transnoentities("Qty"), '', 'C');
		}

		if (!empty($conf->global->PRODUCT_USE_UNITS)) {
			if (empty($hidetop)) {
				$pdf->SetXY($this->posxunit - 1, $tab_top + 1);
				$pdf->MultiCell($this->posxdiscount - $this->posxunit - 1, 2, $outputlangs->transnoentities("Unit"), '', 'C');
			}
		}
		if (empty($hidetop)) {
			if ($this->atleastonediscount) {
				$pdf->SetXY($this->posxdiscount-1, $tab_top+1);
				$pdf->MultiCell($this->postotalht-$this->posxdiscount+1, 2, $outputlangs->transnoentities("ReductionShort"), '', 'C');
			}
		}
		if (empty($hidetop)) {
			$pdf->SetXY($this->postotalht-1, $tab_top+1);
			$pdf->MultiCell(30, 2, $outputlangs->transnoentities("TotalHT"), '', 'C');
		}

		$posx = $this->marge_gauche;
		$posy = $pdf->gety();
		$pdf->SetXY($posx, $posy);
		$pdf->SetFillColor(255, 255, 255);
		$pdf->SetTextColor(0, 0, 0);
	}

	// phpcs:disable PEAR.NamingConventions.ValidFunctionName.ScopeNotCamelCaps
	// phpcs:disable PEAR.NamingConventions.ValidFunctionName.PublicUnderscore
	/**
	 *  Show top header of page.
	 *
	 *  @param	TCPDF		$pdf     		Object PDF
	 *  @param  Object		$object     	Object to show
	 *  @param  int	    	$showaddress    0=no, 1=yes
	 *  @param  Translate	$outputlangs	Object lang for output
	 *  @param	string		$titlekey		Translation key to show as title of document
	 *  @return	int                         Return topshift value
	 */
	protected function _pagehead(&$pdf, $object, $showaddress, $outputlangs, $titlekey = "PdfOrderTitle")
	{
		// phpcs:enable
		global $conf,$langs,$hookmanager,$db;
		$height = 0;
		$top_shift = 0;

		// Load traductions files requiredby by page
		$outputlangs->loadLangs(array("main", "bills", "propal", "orders", "companies"));

		$default_font_size = pdf_getPDFFontSize($outputlangs);
		$default_font = pdf_getPDFFont($outputlangs);

		pdf_pagehead($pdf, $outputlangs, $this->page_hauteur);

		// Show Draft Watermark
		if ($object->statut==0 && (! empty($conf->global->COMMANDE_DRAFT_WATERMARK)) ) {
			pdf_watermark($pdf, $outputlangs, $this->page_hauteur, $this->page_largeur, 'mm', $conf->global->COMMANDE_DRAFT_WATERMARK);
		}

		//$pdf->SetTextColor(0, 0, 60);
		$pdf->SetFont('', 'B', $default_font_size + 3);

		$posy=$this->marge_haute;
		$posx=$this->page_largeur-$this->marge_droite-100;

		$pdf->SetXY($this->marge_gauche, $posy);

		// Logo
		if (empty($conf->global->PDF_DISABLE_MYCOMPANY_LOGO)) {
			$logo=$conf->mycompany->dir_output.'/logos/'.$this->emetteur->logo;
			if ($this->emetteur->logo) {
				$logodir = $conf->mycompany->dir_output;
				if (!empty($conf->mycompany->multidir_output[$object->entity])) {
					$logodir = $conf->mycompany->multidir_output[$object->entity];
				}
				if (empty($conf->global->MAIN_PDF_USE_LARGE_LOGO)) {
					$logo = $logodir.'/logos/thumbs/'.$this->emetteur->logo_small;
				} else {
					$logo = $logodir.'/logos/'.$this->emetteur->logo;
				}
				if (is_readable($logo)) {
						$height = pdf_getHeightForLogo($logo) / 1.5;
						$pdf->Image($logo, $this->marge_gauche, $posy, 0, $height);	// width=0 (auto)
						//GM_Ligne rouge
					$pdf->SetDrawColor(167, 35, 36);
					$pdf->line($this->marge_gauche/2, $height + 5, $this->marge_gauche/2, $this->page_hauteur - $this->marge_basse-5);	// line prend une position y en 2eme param et 4eme param
				} else {
					//$pdf->SetTextColor(200, 0, 0);
					$pdf->SetFont('', 'B', $default_font_size -2);
					$pdf->MultiCell(100, 3, $outputlangs->transnoentities("ErrorLogoFileNotFound", $logo), 0, 'L');
					$pdf->MultiCell(100, 3, $outputlangs->transnoentities("ErrorGoToGlobalSetup"), 0, 'L');
				}
			} else {
				$text=$this->emetteur->name;
				$pdf->MultiCell(100, 4, $outputlangs->convToOutputCharset($text), 0, 'L');
			}
		}


		$pdf->SetFont('', 'B', $default_font_size + 3);
		$pdf->SetXY($posx, $posy);
		//$pdf->SetTextColor(0, 0, 60);

		$title = $outputlangs->transnoentities($titlekey) . ' ' . $outputlangs->convToOutputCharset($object->ref);
		if (!empty($object->ref_client)) {
			$title .= " - " . $outputlangs->convToOutputCharset($object->ref_client);
		}
		$title .= " du " . dol_print_date($object->date, "day", false, $outputlangs, true);

		$pdf->MultiCell(100, 3, $title, '', 'C');

		/*
		* Afficher le code-barres ref de la commande
		* Fichier de la fonction write1DBarcode C:\Apache24\htdocs\dolibarr\htdocs\includes\tecnickcom\tcpdf\tcpdf.php
		*/
		if (!empty($object->ref)) {
			$style = array(
				'border' => false,
				'padding' => 'Auto',
				'vpadding' => '0.5',
				'hpadding' => '0.5',
				'fgcolor' => array(0,0,0),
				'bgcolor' => array(255,255,255),
				'text' => false,
				'label' => '',
				'font' => 'calibri',
				'fontsize' => 6,
				'stretchtext' => 4,
				'position' => '',
				'align' => 'C',
				'stretch' => false,
				'fitwidth' => true,
				'cellfitalign' => '',
			);
			$page_middle = $this->page_largeur / 2; // Milieu de la page
			$posx = $page_middle +  $page_middle / 2 - 15; // Coordonnée X du coin supérieur gauche du code barres
			$posy = $posy + 8; // Coordonnée Y du coin supérieur gauche du code barres
			$w = 30; // Largeur code barres 0 = automatique
			$h = 5; // Hauteur code barres 0 = automatique
			$cx = $posx + ($w / 2);
			$cy = $posy + ($h / 2);
			$pdf->write1DBarcode($object->ref, 'C128', $posx, $posy, $w, $h, '', $style, 'N');
		}
		/*
			* Afficher le Qrcode lien vers la commande
			* Fichier de la fonction write1DBarcode C:\Apache24\htdocs\dolibarr\htdocs\includes\tecnickcom\tcpdf\tcpdf.php
		*/
		if (1==1) {
			$url = dol_buildpath('/commande/card.php?id='.$object->id, 2);
			$w = 15; // Largeur Qrcode
			$h = 15; // Hauteur Qrcode
			$posx = $this->page_largeur / 2 - $w; // Coordonnée X du coin supérieur gauche du code barres	
			$posy = $this->marge_haute; // Coordonnée Y du coin supérieur gauche du code barres
			$pdf->write2DBarcode($url, 'QRCODE,H', $posx, $posy, $w, $h, array('border' => 1, ), 'N');
		}
		$pdf->SetFont($default_font, '', $default_font_size);
		$pdf->SetTextColor(0, 0, 0);

		$posy=$this->marge_haute+$height;
		$posx=$this->marge_gauche;

		$posy+=5;
		$pdf->SetXY($posx, $posy);

			// Get contact commercial
		if ($showaddress) {
			if (!empty($conf->global->DOC_SHOW_FIRST_SALES_REP)) {
				$arrayidcontact = 0;
				$arrayidcontact=$object->getIdContact('internal', 'SALESREPFOLL');


				if (!empty($arrayidcontact)) {
					$arrayidcontact = $arrayidcontact[0];
				} else {
					$sql = "SELECT * FROM ".MAIN_DB_PREFIX."societe_commerciaux";
					$sql.= " WHERE fk_soc = ".$object->thirdparty->id;
					$sql.= " ORDER BY rowid";
					$resql = $this->db->query($sql);
					$row = $this->db->fetch_row($resql);
					$arrayidcontact = $row[2];
				}
				if (!empty($arrayidcontact)) {
					$usertmp = new User($this->db);
					$usertmp->fetch($arrayidcontact);
					$posy+=8;
					$pdf->SetXY($posx, $posy);
					//$pdf->SetFont('','B', $default_font_size);
					$pdf->MultiCell(45, 3, $langs->trans("SalesRepresentative")." :", '', 'L');
					$pdf->SetFont('', '', $default_font_size);
					$pdf->SetXY($posx+45, $posy);
					$pdf->MultiCell(40, 3, $usertmp->getFullName($langs), '', 'L');
				}
			}

			// GM Show payments conditions
			if ($object->cond_reglement_code || $object->cond_reglement) {
				$posy+=8;
				$pdf->SetXY($posx, $posy);
				$lib_condition_paiement=$outputlangs->transnoentities("PaymentCondition".$object->cond_reglement_code)!=('PaymentCondition'.$object->cond_reglement_code)?$outputlangs->transnoentities("PaymentCondition".$object->cond_reglement_code):$outputlangs->convToOutputCharset($object->cond_reglement_doc);
				$lib_condition_paiement=str_replace('\n', "\n", $lib_condition_paiement);

				$pdf->MultiCell(45, 3, $outputlangs->transnoentities("PaymentConditions").': ', 0, 'L');
				$pdf->SetXY($posx+45, $posy);
				$pdf->MultiCell(40, 3, $lib_condition_paiement, 0, 'L');
			}

			// GM Show payment mode
			if (!empty($object->mode_reglement_code)) {
					$posy+=8;
					$pdf->SetXY($posx, $posy);
					$lib_mode_reg=$outputlangs->transnoentities("PaymentType".$object->mode_reglement_code)!=('PaymentType'.$object->mode_reglement_code)?$outputlangs->transnoentities("PaymentType".$object->mode_reglement_code):$outputlangs->convToOutputCharset($object->mode_reglement);
					$pdf->MultiCell(45, 3, $outputlangs->transnoentities("PaymentMode").': ', 0, 'L');
					$pdf->SetXY($posx+45, $posy);
					$pdf->MultiCell(40, 3, $lib_mode_reg, 0, 'L');
			}

			// Funding
			if (isModEnabled('funding')) {
				if ($object->mode_reglement_code == $conf->global->FUNDING_CODE_REGLEMENT) {
					dol_include_once('/funding/class/funding.class.php');
					$outputlangs->load("funding");
					$funding = new funding($this->db);
					$funding->fetchForDoc('order', $object->id);
					if (!empty($funding) && is_object($funding)) {
						$posy+=8;
						$pdf->SetXY($posx, $posy);
						$pdf->MultiCell(45, 3, $outputlangs->transnoentities("RetentionMount").': ', 0, 'L');
						$pdf->SetXY($posx+45, $posy);
						$pdf->MultiCell(40, 3, price($funding->retention_mount), 0, 'L');

						$posy+=8;
						$pdf->SetXY($posx, $posy);
						$pdf->MultiCell(45, 3, $outputlangs->transnoentities("AmountTotal").': ', 0, 'L');
						$pdf->SetXY($posx+45, $posy);
						$pdf->MultiCell(40, 3, price($funding->amount_total), 0, 'L');

						$posy+=8;
						$pdf->SetXY($posx, $posy);
						$pdf->MultiCell(45, 3, $outputlangs->transnoentities("Rent").': ', 0, 'L');
						$pdf->SetXY($posx+45, $posy);
						$pdf->MultiCell(40, 3, price($funding->amount_rent), 0, 'L');

						$posy+=8;
						$pdf->SetXY($posx, $posy);
						$pdf->MultiCell(45, 3, $outputlangs->transnoentities("Duration").': ', 0, 'L');
						$pdf->SetXY($posx+45, $posy);
						$pdf->MultiCell(40, 3, $funding->fetchDuration($funding->fk_duration)->label, 0, 'L');
					}else{
						$posy+=8;
						$pdf->SetXY($posx, $posy);
						$pdf->SetTextColor(255, 0, 0);
						$pdf->MultiCell(45, 3, $outputlangs->transnoentities("NoFolderFunding"), 0, 'L');
						$pdf->SetTextColor(0, 0, 0);
					}
				}
			}

			// GM Show planed date of delivery
			if (!empty($object->date_livraison)) {
					$posy+=8;
					$pdf->SetXY($posx, $posy);
				$dlp=dol_print_date($object->date_livraison, "daytext", false, $outputlangs, true);
				$pdf->MultiCell(45, 3, $outputlangs->transnoentities("DateDeliveryPlanned").': ', 0, 'L');
				$pdf->SetXY($posx+45, $posy);
				$pdf->MultiCell(40, 3, $dlp, 0, 'L');
			} elseif ($object->availability_code || $object->availability) {    // Show availability conditions
				$posy+=8;
				$pdf->SetXY($posx, $posy);
				$lib_availability=$outputlangs->transnoentities("AvailabilityType".$object->availability_code)!=('AvailabilityType'.$object->availability_code)?$outputlangs->transnoentities("AvailabilityType".$object->availability_code):$outputlangs->convToOutputCharset(isset($object->availability)?$object->availability:'');
				$lib_availability=str_replace('\n', "\n", $lib_availability);
				$pdf->MultiCell(45, 3, $outputlangs->transnoentities("AvailabilityPeriod").': ', 0, 'L');
				$pdf->SetXY($posx+45, $posy);
				$pdf->MultiCell(40, 3, $lib_availability, 0, 'L');
			}

			// Deposit
			isset($object->array_options ['options_acompte'])?$deposit = $object->array_options ['options_acompte']:$deposit=0;
			$depositregexlude = array();
			!empty($conf->global->BB2A_DEPOSIT_REG_EXLUDE)?$depositregexlude = explode(',', $conf->global->BB2A_DEPOSIT_REG_EXLUDE):'';
			isModEnabled('funding') ? array_push($depositregexlude, $conf->global->FUNDING_CODE_REGLEMENT) : '';
			$total_ttc = (!empty($conf->multicurrency->enabled) && $object->multicurrency_tx != 1) ? $object->multicurrency_total_ttc : $object->total_ttc;

			if (empty($deposit) && isset($object->deposit_percent) && !empty($object->deposit_percent)) {
				$deposit = $total_ttc*$object->deposit_percent/100;
			}
			/*elseif (empty($deposit)){
				$deposit = $total_ttc*30/100;
			}*/
			!in_array($object->mode_reglement_code, $depositregexlude) ? $deposit = round($deposit, 0, PHP_ROUND_HALF_DOWN) : $deposit = 0;
			$deposit = $outputlangs->convToOutputCharset($deposit);

			if ($deposit>0) {
				$posy+=8;
				$pdf->SetXY($posx, $posy);
				$pdf->MultiCell(45, 3, "Acompte: ", 0, 'L');
				$pdf->SetXY($posx+45, $posy);
				$pdf->MultiCell(40, 3, price($deposit, 0, $outputlangs), 0, 'L');
			}
			$posycol1 = $pdf->gety() + 10;
			$posy+=2;
			$arrayidcontact = 0;
			$usecontact=false;
			if (count($object->getIdContact('external', 'CUSTOMER')) > 0) {
				$arrayidcontact = $object->getIdContact('external', 'CUSTOMER');
			} elseif (count($object->getIdContact('external', 'BILLING')) > 0) {
					$arrayidcontact = $object->getIdContact('external', 'BILLING');
			}
			if (!empty($arrayidcontact)) {
				$usecontact = true;
				$result=$object->fetch_Contact($arrayidcontact[0]);
			}
			// Recipient name
			if ($usecontact && isset($object->contact->socid) && ($object->contact->socid != $object->thirdparty->id && (!isset($conf->global->MAIN_USE_COMPANY_NAME_OF_CONTACT) || !empty($conf->global->MAIN_USE_COMPANY_NAME_OF_CONTACT)))) {
				$thirdparty = $object->contact;
			} else {
				$thirdparty = $object->thirdparty;
			}
			$carac_client_name=pdfBuildThirdpartyName($thirdparty, $outputlangs);
			$carac_client=pdf_build_address($outputlangs, $this->emetteur, $object->thirdparty, ($usecontact?$object->contact:''), $usecontact, 'target', $object);

			// Show recipient
			$widthrecbox=100;
			$hautcadre = 35;
			if ($this->page_largeur < 210) $widthrecbox=84;	// To work with US executive format
			$posy=35+$top_shift;
			$posx=$this->page_largeur/2;
			if (! empty($conf->global->MAIN_INVERT_SENDER_RECIPIENT)) $posx=$this->marge_gauche;

			// Show recipient frame
			$pdf->SetTextColor(0, 0, 0);
			$pdf->SetFont('', '', $default_font_size - 2);
			$pdf->SetXY($posx+2, $posy-5);
			$pdf->SetFillColor(238, 237, 237);
			$pdf->MultiCell($widthrecbox, 5, $outputlangs->transnoentities("BillTo").":", 0, 'L');
			$pdf->Rect($posx, $posy, $widthrecbox, $hautcadre, 'F');

			// Show recipient name
			$pdf->SetXY($posx+2, $posy+3);
			$pdf->SetFont('', 'B', $default_font_size+1);
			$pdf->MultiCell($widthrecbox, 4, $carac_client_name, 0, 'L');

			$posy = $pdf->getY();

			// Show recipient information
			$pdf->SetXY($posx+2, $posy);
			$pdf->SetFont('', '', $default_font_size);
			$pdf->MultiCell($widthrecbox, 4, $carac_client, 0, 'L');

			// Show shipping address
			if (!empty($conf->global->DOC_SHOW_DELIVRY_ADDRESS)) {
				$idaddressshipping = $object->getIdContact('external', 'SHIPPING');
				if (!empty($idaddressshipping)) {
					$contactshipping = $object->fetch_Contact($idaddressshipping[0]);
					$companystatic = new Societe($db);
					$companystatic->fetch($object->contact->fk_soc);
					$carac_client_name_shipping=pdfBuildThirdpartyName($object->contact, $outputlangs);
					$carac_client_shipping = pdf_build_address($outputlangs, $this->emetteur, $companystatic, $object->contact, $usecontact, 'target', $object);
				} else {
					$carac_client_name_shipping=pdfBuildThirdpartyName($object->thirdparty, $outputlangs);
					$carac_client_shipping=pdf_build_address($outputlangs, $this->emetteur, $object->thirdparty, '', 0, 'target', $object);
				}
				if (!empty($carac_client_shipping) && isset($object->contact->socid)) {
					$posybeforshowboxsupp = $posy + $hautcadre;
					$posy = $posybeforshowboxsupp;
					$pdf->SetXY($posx + 2, $posy - 5);
					$pdf->SetFont($default_font, '', $default_font_size-2);
					$pdf->MultiCell($widthrecbox, '', $langs->trans('DeliveryAddress'), 0, 'L', 0);
					$pdf->SetXY($posx+2, $posy);
					$pdf->SetFillColor(238, 237, 237);
					$pdf->Rect($posx, $posy, $widthrecbox, $hautcadre, 'F');
					$posy = $pdf->getY() + 2;
					$pdf->SetXY($posx+2, $posy);
					$pdf->SetFont($default_font, 'B', $default_font_size+1);
					$pdf->MultiCell($widthrecbox, 0, $carac_client_name_shipping, '', 'L');
					$posy = $pdf->getY();
					$pdf->SetXY($posx+2, $posy);
					$pdf->SetFont($default_font, '', $default_font_size);
					$pdf->MultiCell($widthrecbox, 0, $carac_client_shipping, '', 'L');
				}
			}
			$posy = $posycol1;
			$posycol2 = $pdf->gety() + 10;
			if ($posycol1 < $posycol2)$posy = $posycol2;
		}
		$pdf->SetXY($posx, $posy);
		$pdf->SetFont($default_font, '', $default_font_size);
		$pdf->SetTextColor(0, 0, 0);
		return $top_shift;
	}

		/**
	 *  Show top header of page.
	 *
	 *  @param	TCPDF		$pdf     		Object PDF
	 *  @param  Object		$object     	Object to show
	 *  @param  Translate	$outputlangs	Object lang for output
	 *  @return	int                         Return topshift value
	 */
	protected function getContact(&$pdf, $object, $outputlangs)
	{
		// phpcs:enable
		global $db, $langs;

		$top_shift = 0;
		$default_font_size = pdf_getPDFFontSize($outputlangs);
		$widthpage = $this->page_largeur - $this->marge_gauche - $this->marge_droite;
		$height = 4;

		// Line 1
		$widthname = $widthpage / 3;
		$posname = $this->marge_gauche;
		$widththird = $widthpage / 3;
		$posthird = $posname + $widthname;
		$widthtype = $widthpage / 3;
		$postype = $posthird + $widththird;

		// Line 2
		$widthphone = 30;
		$widthmail = $widthpage - $widthphone * 3;
		$posmail = $this->marge_gauche + 5;
		$posphone1 = $posmail + $widthmail;
		$posphone2 = $posphone1 + $widthphone;
		$posphone3 = $posphone2 + $widthphone;

		$posy = $pdf->gety()+5;
		// $top_shift = 5;
		$posx = $this->marge_gauche;
		$pdf->SetXY($posx, $posy);
		$pdf->SetFont('', 'B', $default_font_size);
		$pdf->MultiCell($widthpage, $height, $langs->transnoentitiesnoconv('ListOfContacts'), 0, 'C');


		// Title
		$posy += $height;
		// $top_shift += $height;
		$pdf->SetDrawColor(0, 0, 0);
		$pdf->SetFillColor($this->titelbackgroundcolor[0], $this->titelbackgroundcolor[1], $this->titelbackgroundcolor[2]);
		$pdf->SetTextColor($this->titeltextcolor[0], $this->titeltextcolor[1], $this->titeltextcolor[2]);
		$pdf->SetFont('', 'B', $default_font_size);
		$pdf->Rect($posx, $posy, $widthpage, $height * 2, 'F');
		$pdf->SetXY($posname, $posy);
		$pdf->MultiCell($widthname, $height, $langs->transnoentitiesnoconv('Name'), 0, 'L');
		$pdf->SetXY($posthird, $posy);
		$pdf->MultiCell($widththird, $height, $langs->transnoentitiesnoconv('ThirdParty'), 0, 'L');
		$pdf->SetXY($postype, $posy);
		$pdf->MultiCell($widthtype, $height, $langs->transnoentitiesnoconv('ContactType'), 0, 'L');

		$posy += $height;
		// $top_shift += $height;
		$pdf->SetXY($posmail, $posy);
		$pdf->MultiCell($widthmail, $height, $langs->transnoentitiesnoconv('Emails'), 0, 'L');
		$pdf->SetXY($posphone1, $posy);
		$pdf->MultiCell($widthphone, $height, $langs->transnoentitiesnoconv('PhonePro'), 0, 'L');
		$pdf->SetXY($posphone2, $posy);
		$pdf->MultiCell($widthphone, $height, $langs->transnoentitiesnoconv('PhonePerso'), 0, 'L');
		$pdf->SetXY($posphone3, $posy);
		$pdf->MultiCell($widthphone, $height, $langs->transnoentitiesnoconv('PhoneMobile'), 0, 'L');

		$pdf->SetFont('', '', $default_font_size);
		$pdf->SetFillColor(255, 255, 255);
		$pdf->SetTextColor(0, 0, 0);

		$contactlist = $object->liste_contact(-1, 'external');
		require_once DOL_DOCUMENT_ROOT.'/contact/class/contact.class.php';
		$contactstatic = new Contact($db);
		$companystatic = new Societe($db);
		foreach ($contactlist as $contact) {
			if ($contact['source'] == 'external') {
				$contactstatic->fetch($contact['id']);
			}
			if ($contact['socid'] > 0) {
				$companystatic->fetch($contact['socid']);
			}

			$posy += $height + 2;
			// $top_shift += $height;
			$pdf->SetXY($posname, $posy);
			$pdf->SetFont('', 'B', $default_font_size);
			$pdf->MultiCell($widthname, $height, $contactstatic->civility_code." ".$contactstatic->getFullName($outputlangs), 0, 'L');

			$pdf->SetFont('', '', $default_font_size);

			// ThirdParty
			$pdf->SetXY($posthird, $posy);
			$pdf->MultiCell($widththird, $height, $companystatic->getFullName($outputlangs), 0, 'L');

			// Type contact
			$pdf->SetXY($postype, $posy);
			$pdf->MultiCell($widthtype, $height, $contact['libelle'], 0, 'L');

			$posy += $height;
			// $top_shift += $height;
			// Mail contact
			$pdf->SetXY($posmail, $posy);
			$pdf->MultiCell($widthmail, $height, $contactstatic->email, 0, 'L');
			// Phone1 contact
			$pdf->SetXY($posphone1, $posy);
			$pdf->MultiCell($widthphone, $height, BB2A_Phone(!empty($contactstatic->phone_pro)?$contactstatic->phone_pro:''), 0, 'L');
			// Phone2 contact
			$pdf->SetXY($posphone2, $posy);
			$pdf->MultiCell($widthphone, $height, BB2A_Phone(!empty($contactstatic->phone_perso)?$contactstatic->phone_perso:''), 0, 'L');
			// Phone3 contact
			$pdf->SetXY($posphone3, $posy);
			$pdf->MultiCell($widthphone, $height, BB2A_Phone(!empty($contactstatic->phone_mobile)?$contactstatic->phone_mobile:''), 0, 'L');

			$pdf->SetLineStyle(array('dash'=>'1,1','color'=>array(80,80,80)));
			$pdf->line($this->marge_gauche, $posy + $height, $this->page_largeur - $this->marge_droite, $posy + $height);

			// $top_shift += $height;
		}

		$posy = $pdf->gety() + 10;
		$pdf->SetXY($posx, $posy);

		return $top_shift;
	}

	// phpcs:disable PEAR.NamingConventions.ValidFunctionName.ScopeNotCamelCaps
	// phpcs:disable PEAR.NamingConventions.ValidFunctionName.PublicUnderscore
	/**
	 *   	Show footer of page. Need this->emetteur object
	 *
	 *   	@param	TCPDF		$pdf     			PDF
	 * 		@param	Object		$object				Object to show
	 *      @param	Translate	$outputlangs		Object lang for output
	 *      @param	int			$hidefreetext		1=Hide free text
	 *      @return	int								Return height of bottom margin including footer text
	 */
	protected function _pagefoot(&$pdf, $object, $outputlangs, $hidefreetext = 0)
	{
		// phpcs:enable
		global $conf;
		$showdetails=$conf->global->MAIN_GENERATE_DOCUMENTS_SHOW_FOOT_DETAILS;
		return pdf_pagefoot($pdf, $outputlangs, 'ORDER_FREE_TEXT', $this->emetteur, $this->marge_basse, $this->marge_gauche, $this->page_hauteur, $object, $showdetails, $hidefreetext);
	}

	// phpcs:disable PEAR.NamingConventions.ValidFunctionName.ScopeNotCamelCaps
	// phpcs:disable PEAR.NamingConventions.ValidFunctionName.PublicUnderscore
	/**
	 *  Show top header of page.
	 *
	 *  @param	TCPDF		$pdf     		Object PDF
	 *  @param  Object		$object     	Object to show
	 *  @param  int	    	$showaddress    0=no, 1=yes
	 *  @param  Translate	$outputlangs	Object lang for output
	 *  @param  int	    	$idcommercial	Id to sale
	 *  @param	string		$titlekey		Translation key to show as title of document
	 *  @return	int                         Return topshift value
	 */
	protected function _pageheadTabComm(&$pdf, $object, $showaddress, $outputlangs, $idcommercial, $titlekey = "PdfOrderTitle")
	{
		// phpcs:enable
		global $conf, $langs, $hookmanager;
		$height = 0;

		$default_font_size = pdf_getPDFFontSize($outputlangs);
		$default_font = pdf_getPDFFont($outputlangs);

		pdf_pagehead($pdf, $outputlangs, $this->page_hauteur);

		// Show Draft Watermark
		if ($object->statut==0 && (! empty($conf->global->COMMANDE_DRAFT_WATERMARK)) ) {
			pdf_watermark($pdf, $outputlangs, $this->page_hauteur, $this->page_largeur, 'mm', $conf->global->COMMANDE_DRAFT_WATERMARK);
		}

		$pdf->SetFont('', 'B', $default_font_size + 3);

		$posy=$this->marge_haute;
		$posx=$this->marge_gauche;

		$pdf->SetXY($posx, $posy);

		// Logo
		if (empty($conf->global->PDF_DISABLE_MYCOMPANY_LOGO)) {
			$logo=$conf->mycompany->dir_output.'/logos/'.$this->emetteur->logo;
			if ($this->emetteur->logo) {
				$logodir = $conf->mycompany->dir_output;
				if (!empty($conf->mycompany->multidir_output[$object->entity])) {
					$logodir = $conf->mycompany->multidir_output[$object->entity];
				}
				if (empty($conf->global->MAIN_PDF_USE_LARGE_LOGO)) {
					$logo = $logodir.'/logos/thumbs/'.$this->emetteur->logo_small;
				} else {
					$logo = $logodir.'/logos/'.$this->emetteur->logo;
				}
				if (is_readable($logo)) {
					$height=pdf_getHeightForLogo($logo) / 1.5;
					$pdf->Image($logo, $this->marge_gauche, $posy, 0, $height);	// width=0 (auto)
					//GM_Ligne rouge
					$pdf->SetDrawColor(167, 35, 36);
					$pdf->line($this->marge_gauche/2, $height + 5, $this->marge_gauche/2, $this->page_hauteur - $this->marge_basse-5);	// line prend une position y en 2eme param et 4eme param
					$pdf->SetDrawColor(0, 0, 0);
				} else {
					//$pdf->SetTextColor(200, 0, 0);
					$pdf->SetFont('', 'B', $default_font_size -2);
					$pdf->MultiCell(100, 3, $outputlangs->transnoentities("ErrorLogoFileNotFound", $logo), 0, 'L');
					$pdf->MultiCell(100, 3, $outputlangs->transnoentities("ErrorGoToGlobalSetup"), 0, 'L');
				}
			} else {
				$text=$this->emetteur->name;
				$pdf->MultiCell(100, 4, $outputlangs->convToOutputCharset($text), 0, 'L');
			}
		}
		if ($showaddress) {
			$pdf->SetFont('', 'B', $default_font_size + 3);
			$pdf->SetXY($posx, $posy);
			/*
			$title=$outputlangs->transnoentities($titlekey);

			if ($object->ref_client)
			{
			$title = $title . " " . $outputlangs->convToOutputCharset($object->ref_client) . " du " . dol_print_date($object->date, "day", false, $outputlangs, true);
			}

			$pdf->MultiCell(100, 3, $title, '', 'C');
			*/
			$pdf->SetFont($default_font, '', $default_font_size);

			$posy+=5;
			$pdf->SetXY($posx, $posy);

			$posy=$this->marge_haute+$height;
			$posx=$this->marge_gauche;
			$pdf->SetXY($posx, $posy);

			// GM_Affichage du commercial et technicien

			// Get contact commercial
			if (!empty($conf->global->DOC_SHOW_FIRST_SALES_REP)) {
				if ($idcommercial > 0) {
					$usertmp=new User($this->db);
					$usertmp->fetch($idcommercial);
					$idvendeur = $outputlangs->convToOutputCharset($usertmp->array_options ['options_idvendeur']);
					$posy+=3;
					$pdf->SetXY($posx, $posy);
					$pdf->SetFont('', 'B', $default_font_size);
					$pdf->MultiCell(45, 3, $langs->trans("SalesRepresentative")." :", '', 'L');
					$pdf->SetFont('', '', $default_font_size);
					$pdf->SetXY($posx+45, $posy);
					$pdf->MultiCell(50, 3, $usertmp->getFullName($langs) . " ( " . $idvendeur . " )", '', 'L');
				}
			}

			// Get contact technicien
			$arrayidcontact = 0;
			$arrayidcontact=$object->getIdContact('internal', 'TECH');

			if (count($arrayidcontact) > 0) {
				$usertmptech=new User($this->db);
				$usertmptech->fetch($arrayidcontact[0]);

				$posy += 8;
				$pdf->SetXY($posx, $posy);
				$pdf->SetFont('', 'B', $default_font_size);
				$pdf->MultiCell(45, 3, "Technicien: ", '', 'L');
				$pdf->SetFont('', '', $default_font_size);
				$pdf->SetXY($posx+45, $posy);
				$pdf->MultiCell(50, 3, $usertmptech->getFullName($langs), '', 'L');
			}

			//GM Affichage ref commande
			$posy+=8;
			$pdf->SetXY($posx, $posy);
			$pdf->SetFont('', 'B', $default_font_size);
			$pdf->MultiCell(45, 3, $outputlangs->transnoentities($titlekey).':', 0, 'L');
			$pdf->SetFont('', '', $default_font_size);
			$pdf->SetXY($posx+45, $posy);
			$title = $outputlangs->convToOutputCharset($object->ref);
			if (!empty($object->ref_client)) {
				$title .= " - " . $outputlangs->convToOutputCharset($object->ref_client);
			}
			$pdf->MultiCell(50, 3, $title, 0, 'L');

			//GM Affichage Total commande
			$total_ht = $object->total_ht;
			$posy+=8;
			$pdf->SetXY($posx, $posy);
			$pdf->SetFont('', 'B', $default_font_size);
			$pdf->MultiCell(45, 3, "Total commande: ", 0, 'L');
			$pdf->SetFont('', '', $default_font_size);
			$pdf->SetXY($posx+45, $posy);
			$pdf->MultiCell(40, 3, price($total_ht, 0, $outputlangs), 0, 'L');

			/*
			/*  GEST-MAG
			/*  Colone 2 informations client
			/*
			*/
			$posy=$this->marge_haute+$height;
			$posx=$this->page_largeur / 2;
			$pdf->SetXY($posx, $posy);
			$col3 = 40;
			$col4 = $this->page_largeur/2-$this->marge_gauche-$this->marge_droite-$col3;

			//GM Affichage nom societe
			//$posy += 5;
			$pdf->SetXY($posx, $posy);
			$pdf->SetFont('', 'B', $default_font_size);
			$pdf->MultiCell($col3, 3, "Client: ", 0, 'R');
			$pdf->SetFont('', '', $default_font_size);
			$pdf->SetXY($posx+$col3, $posy);
			$nomsoc = $object->thirdparty->nom . " ID: " . $object->thirdparty->id;
			if (!empty($object->thirdparty->name_alias))($nomsoc = $object->thirdparty->nom . " ( " . $object->thirdparty->name_alias ." ) ID: " . $object->thirdparty->id);
			$pdf->MultiCell($col4, 3, $nomsoc, 0, 'L');

			//GM Affichage cp ville
			$posy += 8;
			$pdf->SetXY($posx, $posy);
			$pdf->SetFont('', '', $default_font_size);
			$pdf->SetXY($posx+$col3, $posy);
			$pdf->MultiCell($col4, 3, $object->thirdparty->zip." ".$object->thirdparty->town, 0, 'L');

			//GM Date de commande
			$posy += 8;
			$pdf->SetXY($posx, $posy);
			$pdf->SetFont('', 'B', $default_font_size);
			$pdf->MultiCell($col3, 3, "Date de commande: ", 0, 'R');
			$pdf->SetFont('', '', $default_font_size);
			$pdf->SetXY($posx+$col3, $posy);
			$pdf->MultiCell($col4, 3, dol_print_date($object->date, "day", false, $outputlangs, true), 0, 'L');

			$posy += 8;
			$pdf->SetXY($posx, $posy);
			$pdf->SetFont('', 'B', $default_font_size);
			$pdf->MultiCell($col3, 3, "Numéro de facture: ", 0, 'R');


			$top_shift = 0;
		}
		$pdf->SetFont($default_font, '', $default_font_size);
		$pdf->SetTextColor(0, 0, 0);
		return $top_shift;
	}

	/**
	 * Show footer of page. Need this->emetteur object
	 *
	 * @param	TCPDF		$pdf     			PDF
	 * @param	Object		$object				Object to show
	 * @param	Translate	$outputlangs		Object lang for output
	 * @param	int			$posy				Init posy
	 * @param	int			$idcategorie		Id catégoie Thirdparty
	 * @param	int			$hidedesc			Show description product
	 * @param	int			$hideref			Show ref produc
	 * @return	int							Return height of bottom margin including footer text
	 */
	protected function tableauComm(&$pdf, $object, $outputlangs, $posy, $idcategorie, $hidedesc = 1, $hideref = 1)
	{
		$default_font_size = pdf_getPDFFontSize($outputlangs);
		$default_font = pdf_getPDFFont($outputlangs);
		$cacomm_tp = '';
		$cacomm_ctr  = '';
		$contactphone = '';
		$contactmobile = '';

		$posy += 10;
		$posx = 0;
		$pdf->SetXY($posx, $posy);

		$total_ht = $object->total_ht;

		$libele = (! empty($object->lines[0]->label)?$object->lines[0]->label:(! empty($object->lines[0]->product_label)?$object->lines[0]->product_label:''));//pdf_getlinedesc($object, 0, $outputlangs, 0, 0, 0);//pdf_getlinedesc($object, $i, $outputlangs, $hideref, $hidedesc, $issupplierline);

		if ($libele == '') {
			$libele = (! empty($object->lines[0]->desc)?$object->lines[0]->desc:(! empty($object->lines[0]->description)?$object->lines[0]->description:''));
		}

		$nblignes = count($object->lines);

		$cacomm = 0;
		for ($i = 0 ; $i < $nblignes ; $i++) {
			if ($object->lines[$i]->product_type == 0) {
				$cacomm += $object->lines[$i]->total_ht;//pdf_getlinetotalexcltax($object, $i, $outputlangs, $hidedetails);
			}
		}

		if (!empty($object->thirdparty->array_options ['options_centrale'])) {
			$libele_ctr=$libele;
			$libele="";
			$total_ht_ctr=$total_ht;
			$total_ht="";
			$cacomm_ctr=$cacomm;
			$cacomm="";
		} else {
			if ($idcategorie==16 || $idcategorie==17 || $idcategorie==18) {
				$libele_tp=$libele;
				$libele="";
				$total_ht_tp=//$total_ht;
				$total_ht="";
				$cacomm_tp=$cacomm;
				$cacomm="";
			}
		}

		//Positinnement des entetes

		$largeur=($this->page_largeur-$this->marge_gauche-$this->marge_droite)/7;

		$pdf->SetFont('', 'B', $default_font_size);


		$posx=$this->marge_gauche;
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($largeur*2, 3, "1) AUTRES COMMERCES", 0, 'L', 0);

		$posy+=10;

		$pdf->SetDrawColor($this->titelbackgroundcolor[0], $this->titelbackgroundcolor[1], $this->titelbackgroundcolor[2]);
		$pdf->SetFillColor($this->titelbackgroundcolor[0], $this->titelbackgroundcolor[1], $this->titelbackgroundcolor[2]);
		$pdf->SetTextColor($this->titeltextcolor[0], $this->titeltextcolor[1], $this->titeltextcolor[2]);

		$posx=$this->marge_gauche;
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($largeur*2, 5, "Matériel Vendu", 1, 'C', 1);
		$posx=$this->marge_gauche+$largeur*2;
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($largeur, 5, "Tarif*", 1, 'C', 1);
		$posx=$this->marge_gauche+$largeur*3;
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($largeur, 5, "Prix de Vente*", 1, 'C', 1);
		$posx=$this->marge_gauche+$largeur*4;
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($largeur, 5, "Reprise", 1, 'C', 1);
		$posx=$this->marge_gauche+$largeur*5;
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($largeur, 5, "CA à Commissionner", 1, 'C', 1);
		$posx=$this->marge_gauche+$largeur*6;
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($largeur, 5, "Remise > 10 %", 1, 'C', 1);

		$pdf->SetDrawColor(255, 255, 255);
		$pdf->SetFillColor(255, 255, 255);
		$pdf->SetTextColor(0, 0, 0);


		//Insertion des informations
		$posy=$pdf->GetY();
		$posx=$this->marge_gauche;
		$pdf->SetFont('', '', $default_font_size);
		$pdf->SetFillColor(255, 255, 255);
		$pdf->MultiCell($largeur*2, 10, '', 1, 'C', '', '0', '', '', true, 0, false, true, 10, 'M');
		if (!empty($libele)) pdf_writelinedesc($pdf, $object, 0, $outputlangs, $largeur*2, 3, $posx, $posy+3, $hideref, $hidedesc);
		$posx=$this->marge_gauche+$largeur*2;
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($largeur, 10, "", 1, 'C', '', '0', '', '', true, 0, false, true, 10, 'M');
		$posx=$this->marge_gauche+$largeur*3;
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($largeur, 10, price($cacomm, 0, $outputlangs), 1, 'C', '', '0', '', '', true, 0, false, true, 10, 'M');
		$posx=$this->marge_gauche+$largeur*4;
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($largeur, 10, "", 1, 'C', '', '0', '', '', true, 0, false, true, 10, 'M');
		$posx=$this->marge_gauche+$largeur*5;
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($largeur, 10, price($cacomm, 0, $outputlangs), 1, 'C', '', '0', '', '', true, 0, false, true, 10, 'M');
		$posx=$this->marge_gauche+$largeur*6;
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($largeur, 10, "", 1, 'C', '', '0', '', '', true, 0, false, true, 10, 'M');

		$posy=$pdf->GetY()+10;

		$posx=$this->marge_gauche+$largeur*5;
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($largeur, 10, "", 1, 'C', '', '0', '', '', true, 0, false, true, 10, 'M');
		$posx=$this->marge_gauche+$largeur*6;
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($largeur, 10, "", 1, 'C', '', '0', '', '', true, 0, false, true, 10, 'M');


		$pdf->SetFont('', 'B', $default_font_size);

		$posy+=20;
		$posx=$this->marge_gauche;
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($largeur*2, 3, "2) TABAC - PRESSE", 0, 'L', 0);

		$posy+=10;

		$pdf->SetDrawColor($this->titelbackgroundcolor[0], $this->titelbackgroundcolor[1], $this->titelbackgroundcolor[2]);
		$pdf->SetFillColor($this->titelbackgroundcolor[0], $this->titelbackgroundcolor[1], $this->titelbackgroundcolor[2]);
		$pdf->SetTextColor($this->titeltextcolor[0], $this->titeltextcolor[1], $this->titeltextcolor[2]);

		$posx=$this->marge_gauche;
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($largeur*2, 5, "Matériel Vendu", 1, 'C', 1);
		$posx=$this->marge_gauche+$largeur*2;
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($largeur, 5, "Prix Catalogue*", 1, 'C', 1);
		$posx=$this->marge_gauche+$largeur*3;
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($largeur, 5, "Prix de Vente*", 1, 'C', 1);
		$posx=$this->marge_gauche+$largeur*4;
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($largeur, 5, "Reprise", 1, 'C', 1);
		$posx=$this->marge_gauche+$largeur*5;
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($largeur, 5, "CA à Commissionner", 1, 'C', 1);
		$posx=$this->marge_gauche+$largeur*6;
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($largeur, 5, "Remise", 1, 'C', 1);

		$pdf->SetDrawColor(255, 255, 255);
		$pdf->SetFillColor(255, 255, 255);
		$pdf->SetTextColor(0, 0, 0);

		//Insertion des informations
		$posy=$pdf->GetY();
		$posx=$this->marge_gauche;
		$pdf->SetFont('', '', $default_font_size);
		$pdf->MultiCell($largeur*2, 10, '', 1, 'C', '', '0', '', '', true, 0, false, true, 10, 'M');
		if (!empty($libele_tp)) pdf_writelinedesc($pdf, $object, 0, $outputlangs, $largeur*2, 10, $posx, $posy+3, $hideref, $hidedesc);

		$posx=$this->marge_gauche+$largeur*2;
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($largeur, 10, "", 1, 'C', '', '0', '', '', true, 0, false, true, 10, 'M');
		$posx=$this->marge_gauche+$largeur*3;
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($largeur, 10, price($cacomm_tp, 0, $outputlangs), 1, 'C', '', '0', '', '', true, 0, false, true, 10, 'M');
		$posx=$this->marge_gauche+$largeur*4;
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($largeur, 10, "", 1, 'C', '', '0', '', '', true, 0, false, true, 10, 'M');
		$posx=$this->marge_gauche+$largeur*5;
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($largeur, 10, price($cacomm_tp, 0, $outputlangs), 1, 'C', '', '0', '', '', true, 0, false, true, 10, 'M');
		$posx=$this->marge_gauche+$largeur*6;
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($largeur, 10, "", 1, 'C', '', '0', '', '', true, 0, false, true, 10, 'M');

		$posy=$pdf->GetY()+10;

		$posx=$this->marge_gauche+$largeur*5;
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($largeur, 10, "", 1, 'C', '', '0', '', '', true, 0, false, true, 10, 'M');
		$posx=$this->marge_gauche+$largeur*6;
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($largeur, 10, "", 1, 'C', '', '0', '', '', true, 0, false, true, 10, 'M');


		$pdf->SetFont('', 'B', $default_font_size);

		$posy+=20;
		$posx=$this->marge_gauche;
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($largeur*2, 3, "3) PROXIMARCHE - DISVAL", 0, 'L', 0);

		$posy+=10;

		$pdf->SetDrawColor($this->titelbackgroundcolor[0], $this->titelbackgroundcolor[1], $this->titelbackgroundcolor[2]);
		$pdf->SetFillColor($this->titelbackgroundcolor[0], $this->titelbackgroundcolor[1], $this->titelbackgroundcolor[2]);
		$pdf->SetTextColor($this->titeltextcolor[0], $this->titeltextcolor[1], $this->titeltextcolor[2]);

		$posx=$this->marge_gauche;
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($largeur*2, 5, "Matériel Vendu", 1, 'C', 1);
		$posx=$this->marge_gauche+$largeur*2;
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($largeur, 5, "Tarif Public*", 1, 'C', 1);
		$posx=$this->marge_gauche+$largeur*3;
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($largeur, 5, "Prix de Vente*", 1, 'C', 1);
		$posx=$this->marge_gauche+$largeur*4;
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($largeur, 5, "Reprise", 1, 'C', 1);
		$posx=$this->marge_gauche+$largeur*5;
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($largeur, 5, "CA à Commissionner", 1, 'C', 1);

		$pdf->SetDrawColor(255, 255, 255);
		$pdf->SetFillColor(255, 255, 255);
		$pdf->SetTextColor(0, 0, 0);

		//Insertion des informations
		$posy=$pdf->GetY();
		$posx=$this->marge_gauche;
		$pdf->SetFont('', '', $default_font_size);
		$pdf->SetFillColor(255, 255, 255);
		$pdf->MultiCell($largeur*2, 10, '', 1, 'C', '', '0', '', '', true, 0, false, true, 10, 'M');
		if (!empty($libele_ctr)) pdf_writelinedesc($pdf, $object, 0, $outputlangs, $largeur*2, 10, $posx, $posy+3, $hideref, $hidedesc);

		$posx=$this->marge_gauche+$largeur*2;
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($largeur, 10, '', 1, 'C', '', '0', '', '', true, 0, false, true, 10, 'M');
		$posx=$this->marge_gauche+$largeur*3;
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($largeur, 10, price($cacomm_ctr, 0, $outputlangs), 1, 'C', '', '0', '', '', true, 0, false, true, 10, 'M');
		$posx=$this->marge_gauche+$largeur*4;
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($largeur, 10, "", 1, 'C', '', '0', '', '', true, 0, false, true, 10, 'M');
		$posx=$this->marge_gauche+$largeur*5;
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($largeur, 10, price($cacomm_ctr, 0, $outputlangs), 1, 'C', '', '0', '', '', true, 0, false, true, 10, 'M');

		$posy=$pdf->GetY()+10;

		$posx=$this->marge_gauche+$largeur*5;
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($largeur, 10, "", 1, 'C', '', '0', '', '', true, 0, false, true, 10, 'M');

		$posy=$pdf->GetY()+10;
		$posx = $this->page_largeur-$this->marge_droite-$largeur;

		$pdf->SetFont('', 'BU', $default_font_size+1);

		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($largeur, 10, "VISA", 0, 'C');

		$pdf->SetFont('', 'B', $default_font_size+1);

		$posx = $this->marge_gauche;

		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($largeur*2, 10, "*Hors Installation et Formation", 0, 'L');
	}

	/**
	 *   	Show fiche
	 *
	 * @param	TCPDF		$pdf     			PDF
	 * @param	Object		$object				Object to show
	 * @param	Translate	$outputlangs		Object lang for output
	 * @param	int			$posy				Init posy
	 * @param	int			$idcommercial		Id sale rep
	 * @param	int			$idcategorie		ID categorie thirdparty
	 * @return	int							Return height of bottom margin including footer text
	 */
	protected function fiche(&$pdf, $object, $outputlangs, $posy, $idcommercial, $idcategorie)
	{
		global $langs, $conf;

		$default_font_size = pdf_getPDFFontSize($outputlangs);
		$default_font = pdf_getPDFFont($outputlangs);
		//Récupére les infos du contact
		$usecontact=false;
		$centrale = '';
		$contactnom = '';
		$contactphone = '';
		$contactmobile = '';
		$email = '';
		$arrayidcontact = 0;

		$contactproprfac = $object->getIdContact('external', 'CUSTOMER');
		$contactpropo = $object->getIdContact('external', 'BILLING');

		if (count($object->getIdContact('external', 'CUSTOMER')) > 0) {
			$arrayidcontact=$object->getIdContact('external', 'CUSTOMER');
		} else {
			if (count($object->getIdContact('external', 'BILLING')) > 0) {
				$arrayidcontact=$object->getIdContact('external', 'BILLING');
			}
		}
		if (!empty($arrayidcontact)) {
			$usecontact=true;
			$result=$object->fetch_contact($arrayidcontact[0]);
		}

		$largeur = $this->page_largeur - $this->marge_gauche - $this->marge_droite;
		$heuteurtitre = 15;
		$hauteurcl = 6;
		$col1 = 23;
		$col2 = $largeur/2-$col1;

		// Show deposit
		isset($object->array_options ['options_acompte'])?$deposit = $object->array_options ['options_acompte']:$deposit=0;
		$depositregexlude = array();
		!empty($conf->global->BB2A_DEPOSIT_REG_EXLUDE)?$depositregexlude = explode(',', $conf->global->BB2A_DEPOSIT_REG_EXLUDE):'';
		isModEnabled('funding') ? array_push($depositregexlude, $conf->global->FUNDING_CODE_REGLEMENT) : '';
		$total_ttc = (!empty($conf->multicurrency->enabled) && $object->multicurrency_tx != 1) ? $object->multicurrency_total_ttc : $object->total_ttc;

		if (empty($deposit) && isset($object->deposit_percent) && !empty($object->deposit_percent)) {
			$deposit = $total_ttc*$object->deposit_percent/100;
		}

		if (!in_array($object->mode_reglement_code, $depositregexlude) && $deposit > 0) {
			$deposit = round($deposit, 0, PHP_ROUND_HALF_DOWN);
		} else {
			$deposit = 0;
		}
		$deposit = $outputlangs->convToOutputCharset($deposit);


		//Récupére la centrale
		$idcentrale = 0;
		if (!empty($object->thirdparty->array_options ['options_centrale'])) {
			$idcentrale = $outputlangs->convToOutputCharset($object->thirdparty->array_options ['options_centrale']);
		}
		if ($idcentrale > 0) {
			$centraletmp=new societe($this->db);
			$centraletmp->fetch($idcentrale);
			$centrale=$centraletmp->nom;
		}

		//Récupére l'activité
		if ($idcategorie > 0) {
			$acttmp = new categorie($this->db);
			$acttmp->fetch($idcategorie);
			$activite = $acttmp->label;
		}

		//Défini mail contact si il existe si non societe
		if (!empty($arrayidcontact)) {
			if ($object->contact->email <> "") {
				$email = $object->contact->email;
			} else {
				$email = $object->thirdparty->email;
			}
			$email = utf8_encode($email);
			$contactphone = $object->contact->phone_perso;
			$contactmobile = $object->contact->phone_mobile;
			$contactnom = $object->contact->civility." ".$object->contact->getFullName($langs);
		}

		$pdf->SetDrawColor($this->titelbackgroundcolor[0], $this->titelbackgroundcolor[1], $this->titelbackgroundcolor[2]);
		$pdf->SetFillColor($this->titelbackgroundcolor[0], $this->titelbackgroundcolor[1], $this->titelbackgroundcolor[2]);
		$pdf->SetTextColor($this->titeltextcolor[0], $this->titeltextcolor[1], $this->titeltextcolor[2]);

		// Show Draft Watermark
		if ($object->statut==0 && (! empty($conf->global->COMMANDE_DRAFT_WATERMARK)) ) {
			pdf_watermark($pdf, $outputlangs, $this->page_hauteur, $this->page_largeur, 'mm', $conf->global->COMMANDE_DRAFT_WATERMARK);
		}

		// Affichage titre
		$posx=$this->marge_gauche;
		$posy = $posy + 2;
		$pdf->SetFont('', 'B', $default_font_size+2);
		$pdf->SetXY($posx, $posy);

		$title = $outputlangs->convToOutputCharset($object->ref);
		if (!empty($object->ref_client)) {
			$title .= " - " . $outputlangs->convToOutputCharset($object->ref_client);
		}

		$pdf->MultiCell($largeur, 10, "FICHE COMMANDE ".$title, 0, 'C', 1, 0, '', '', true, 0, false, true, 10, 'M');


		/*
		* Afficher le code-barres ref de la commande
		* Fichier de la fonction write1DBarcode C:\Apache24\htdocs\dolibarr\htdocs\includes\tecnickcom\tcpdf\tcpdf.php
		*/
		if (!empty($object->ref)) {
			$style = array(
				'border' => false,
				'padding' => 'Auto',
				'vpadding' => '0.5',
				'hpadding' => '0.5',
				'fgcolor' => array(0,0,0),
				'bgcolor' => array(255,255,255),
				'text' => false,
				'label' => '',
				'font' => 'calibri',
				'fontsize' => 6,
				'stretchtext' => 4,
				'position' => '',
				'align' => 'C',
				'stretch' => false,
				'fitwidth' => true,
				'cellfitalign' => '',
			);
			$wcbarre = 30; // Largeur code barres 0 = automatique
			$h = 5; // Hauteur code barres 0 = automatique
			$cx = $posx + ($wcbarre / 2);
			$cy = $posy + ($h / 2);
			$posx = $this->page_largeur - $this->marge_droite - ($wcbarre + 5); // Coordonnée X du coin supérieur gauche du code barres
			$posy = $posy + 2; // Coordonnée Y du coin supérieur gauche du code barres
			$pdf->write1DBarcode($object->ref, 'C128', $posx, $posy, $wcbarre, $h, '', $style, 'N');
		}
		/*
			* Afficher le Qrcode lien vers la commande
			* Fichier de la fonction write1DBarcode C:\Apache24\htdocs\dolibarr\htdocs\includes\tecnickcom\tcpdf\tcpdf.php
		*/
		if (1==1) {
			$url = dol_buildpath('/commande/card.php?id='.$object->id, 2);
			$w = 15; // Largeur Qrcode
			$h = 15; // Hauteur Qrcode
			$posx = $this->page_largeur - $this->marge_droite - $w; // Coordonnée X du coin supérieur gauche du code barres	
			$posy = $this->marge_haute + 20; // Coordonnée Y du coin supérieur gauche du code barres
			$pdf->write2DBarcode($url, 'QRCODE,H', $posx, $posy, $w, $h, array('border' => 1, ), 'N');
		}

		$pdf->SetFont('', '', $default_font_size, '', true);
		$pdf->SetDrawColor(255, 255, 255);
		$pdf->SetFillColor(255, 255, 255);
		$pdf->SetTextColor(0, 0, 0);

		// Affichage informations
		$pdf->SetXY($this->marge_gauche+$col1, $this->marge_haute+$heuteurtitre);
		$pdf->SetFont('', '', $default_font_size);
		$pdf->MultiCell($col2, $hauteurcl, $object->thirdparty->idprof2, 0, 'L', 1);
		$pdf->SetXY($this->marge_gauche, $this->marge_haute+$heuteurtitre);
		$pdf->SetFont('', 'B', $default_font_size);
		$pdf->MultiCell($col1, $hauteurcl, "Siret:", 0, 'L', 1);
		$posy=$pdf->gety();
		$pdf->SetXY($this->marge_gauche+$col1, $posy);
		$pdf->SetFont('', '', $default_font_size);
		$pdf->MultiCell($col2, $hauteurcl, $object->thirdparty->nom, 0, 'L', 1);
		$pdf->SetXY($this->marge_gauche, $posy);
		$pdf->SetFont('', 'B', $default_font_size);
		$pdf->MultiCell($col1, $hauteurcl, "Nom:", 0, 'L', 1);
		$posy=$pdf->gety();
		$pdf->SetXY($this->marge_gauche+$col1, $posy);
		$pdf->SetFont('', '', $default_font_size);
		$pdf->MultiCell($col2, $hauteurcl, $object->thirdparty->name_alias, 0, 'L', 1);
		$pdf->SetXY($this->marge_gauche, $posy);
		$pdf->SetFont('', 'B', $default_font_size);
		$pdf->MultiCell($col1, $hauteurcl, "Enseigne:", 0, 'L', 1);
		$posy=$pdf->gety();
		$pdf->SetXY($this->marge_gauche+$col1, $posy);
		$pdf->SetFont('', '', $default_font_size);
		$pdf->MultiCell($col2, 18, $object->thirdparty->address."\n".$object->thirdparty->zip." ".$object->thirdparty->town, 0, 'L', 1);
		$pdf->SetXY($this->marge_gauche, $posy);
		$pdf->SetFont('', 'B', $default_font_size);
		$pdf->MultiCell($col1, 18, "Adresse:", 0, 'L', 1);
		$posy=$pdf->gety();
		$pdf->SetXY($this->marge_gauche+$col1, $posy);
		$pdf->SetFont('', '', $default_font_size);
		$pdf->MultiCell($col2, $hauteurcl, !empty($activite)?$activite:'', 0, 'L', 1);
		$pdf->SetXY($this->marge_gauche, $posy);
		$pdf->SetFont('', 'B', $default_font_size);
		$pdf->MultiCell($col1, $hauteurcl, "Activité:", 0, 'L', 1);
		$posy=$pdf->gety();
		$pdf->SetXY($this->marge_gauche+$col1, $posy);
		$pdf->SetFont('', '', $default_font_size);
		$pdf->MultiCell($col2, $hauteurcl, $centrale, 0, 'L', 1);
		$pdf->SetXY($this->marge_gauche, $posy);
		$pdf->SetFont('', 'B', $default_font_size);
		$pdf->MultiCell($col1, $hauteurcl, "Centrale:", 0, 'L', 1);

		//Colone 2

		$pdf->SetXY($this->marge_gauche+$col1+$col2+$col1, $this->marge_haute+$heuteurtitre);
		$pdf->SetFont('', '', $default_font_size);
		$pdf->MultiCell($col2, $hauteurcl, "", 0, 'L', 1);
		$pdf->SetXY($this->marge_gauche+$col1+$col2, $this->marge_haute+$heuteurtitre);
		$pdf->SetFont('', 'B', $default_font_size);
		$pdf->MultiCell($col1, $hauteurcl, "Code client:", 0, 'L', 1);
		$posy=$pdf->gety();
		$pdf->SetXY($this->marge_gauche+$col1+$col2+$col1, $posy);
		$pdf->SetFont('', '', $default_font_size);
		$pdf->MultiCell($col2, $hauteurcl, $contactnom, 0, 'L', 1);
		$pdf->SetXY($this->marge_gauche+$col1+$col2, $posy);
		$pdf->SetFont('', 'B', $default_font_size);
		$pdf->MultiCell($col1, $hauteurcl, "Contact:", 0, 'L', 1);
		$posy=$pdf->gety();
		$pdf->SetXY($this->marge_gauche+$col1+$col2+$col1, $posy);
		$pdf->SetFont('', '', $default_font_size);
		$pdf->MultiCell($col2, $hauteurcl, BB2A_Phone($object->thirdparty->phone), 0, 'L', 1);
		$pdf->SetXY($this->marge_gauche+$col1+$col2, $posy);
		$pdf->SetFont('', 'B', $default_font_size);
		$pdf->MultiCell($col1, $hauteurcl, "Tél.:", 0, 'L', 1);
		$posy=$pdf->gety();
		$pdf->SetXY($this->marge_gauche+$col1+$col2+$col1, $posy);
		$pdf->SetFont('', '', $default_font_size);
		$pdf->MultiCell($col2, $hauteurcl, BB2A_Phone($contactphone), 0, 'L', 1);
		$pdf->SetXY($this->marge_gauche+$col1+$col2, $posy);
		$pdf->SetFont('', 'B', $default_font_size);
		$pdf->MultiCell($col1, $hauteurcl, "Tél.:", 0, 'L', 1);
		$posy=$pdf->gety();
		$pdf->SetXY($this->marge_gauche+$col1+$col2+$col1, $posy);
		$pdf->SetFont('', '', $default_font_size);
		$pdf->MultiCell($col2, $hauteurcl, BB2A_Phone($contactmobile), 0, 'L', 1);
		$pdf->SetXY($this->marge_gauche+$col1+$col2, $posy);
		$pdf->SetFont('', 'B', $default_font_size);
		$pdf->MultiCell($col1, $hauteurcl, "Tél P.:", 0, 'L', 1);
		$posy=$pdf->gety();
		$pdf->SetXY($this->marge_gauche+$col1+$col2+$col1, $posy);
		$pdf->SetFont('', '', $default_font_size);
		$pdf->MultiCell($col2, $hauteurcl, $email, 0, 'L', 1);
		$pdf->SetXY($this->marge_gauche+$col1+$col2, $posy);
		$pdf->SetFont('', 'B', $default_font_size);
		$pdf->MultiCell($col1, $hauteurcl, "Mail:", 0, 'L', 1);
		$posy=$pdf->gety();
		$pdf->SetXY($this->marge_gauche+$col1+$col2+$col1, $posy);
		$pdf->SetFont('', '', $default_font_size);
		$pdf->MultiCell($col2, $hauteurcl, price($deposit, 0, $outputlangs), 0, 'L', 1);
		$pdf->SetXY($this->marge_gauche+$col1+$col2, $posy);
		$pdf->SetFont('', 'B', $default_font_size);
		$pdf->MultiCell($col1, $hauteurcl, "Acompte:", 0, 'L', 1);
		$posy=$pdf->gety();
		$pdf->SetXY($this->marge_gauche+$col1+$col2+$col1, $posy);
		$pdf->SetFont('', '', $default_font_size);
		$lib_mode_reg=$outputlangs->transnoentities("PaymentType".$object->mode_reglement_code)!=('PaymentType'.$object->mode_reglement_code)?$outputlangs->transnoentities("PaymentType".$object->mode_reglement_code):$outputlangs->convToOutputCharset($object->mode_reglement);
		$pdf->MultiCell($col2, $hauteurcl, $lib_mode_reg, 0, 'L', 1);
		$pdf->SetXY($this->marge_gauche+$col1+$col2, $posy);
		$pdf->SetFont('', 'B', $default_font_size);
		$pdf->MultiCell($col1, $hauteurcl, "Réglement:", 0, 'L', 1);

		// GM_Affichage du commercial et technicien

		// Get contact technicien
		$usertech = '';
		$arrayidcontact = 0;
		$arrayidcontact=$object->getIdContact('internal', 'TECH');

		if (count($arrayidcontact) > 0) {
			$usertmptech=new User($this->db);
			$usertmptech->fetch($arrayidcontact[0]);
			$usertech = $usertmptech->getFullName($langs);
		} else {
			$usertech = '';
		}


		if ($idcommercial > 0) {
			$usertmp=new User($this->db);
			$usertmp->fetch($idcommercial);

			$idvendeur = $outputlangs->convToOutputCharset($usertmp->array_options ['options_idvendeur']);

			$posx=$this->marge_gauche;
			$posy=$pdf->gety();
			$pdf->SetXY($posx, $posy);
			$pdf->SetFillColor(255, 255, 255);
			$pdf->SetTextColor(0, 0, 0);
			$pdf->SetFont('', '', $default_font_size);
			$pdf->MultiCell($largeur, 5, 'Commercial : '.$usertmp->getFullName($langs).'  ( '.$idvendeur.' ) ID: ' . $object->thirdparty->id . ' Technicien: ' . $usertech, 1, 'L', 1, 0, '', '', true, 0, false, true, 5, 'M');
		}

		if ($object->mode_reglement_code == 'LOC') {
			$posx=$this->marge_gauche;
			$posy = $pdf->GetY()+10;
			$pdf->SetXY($posx, $posy);
			$pdf->SetFillColor(255, 255, 255);
			$pdf->SetTextColor(0, 0, 0);
			$pdf->SetFont('', '', $default_font_size);
			$pdf->MultiCell($largeur, '', "si la commande est une location financière, l'acompte devra être restitué à la facturation du dossier de location.".$usertmp->getFullName($langs), 0, 'L', 1, 0, '', '', true, 0, false, true, 5, 'M');
		}

		return $posy;
	}
}
