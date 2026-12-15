<?php
/* Copyright (C) 2004-2014 Laurent Destailleur  <eldy@users.sourceforge.net>
 * Copyright (C) 2005-2012 Regis Houssin        <regis.houssin@inodbox.com>
 * Copyright (C) 2008      Raphael Bertrand     <raphael.bertrand@resultic.fr>
 * Copyright (C) 2010-2015 Juanjo Menent        <jmenent@2byte.es>
 * Copyright (C) 2012      Christophe Battarel  <christophe.battarel@altairis.fr>
 * Copyright (C) 2012      Cedric Salvador      <csalvador@gpcsolutions.fr>
 * Copyright (C) 2015      Marcos García        <marcosgdf@gmail.com>
 * Copyright (C) 2017-2018 Ferran Marcet        <fmarcet@2byte.es>
 * Copyright (C) 2018      Frédéric France      <frederic.france@netlogic.fr>
 * Copyright (C) 2019      Pierre Ardoin      	<mapiolca@me.com>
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
 * or see https://www.gnu.org/
 */

/**
 *	\file       htdocs/core/modules/propale/doc/pdf_azur.modules.php
 *	\ingroup    propale
 *	\brief      File of Class to generate PDF proposal with Azur template
 */
require_once DOL_DOCUMENT_ROOT.'/core/modules/propale/modules_propale.php';
require_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/company.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/functions2.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/pdf.lib.php';
include_once DOL_DOCUMENT_ROOT.'/custom/bb2a/lib/bb2a.lib.php';


/**
 *	Class to generate PDF proposal Azur
 */
class pdf_ad_contrat extends ModelePDFPropales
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
	 * @var string Save the name of generated file as the main doc when generating a doc with this template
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
	 * @var Societe object that emits
	 */
	public $emetteur;


	/**
	 *	Constructor
	 *
	 *  @param		DoliDB		$db      Database handler
	 */
	public function __construct($db)
	{
		global $conf, $langs, $mysoc;

		// Translations
		$langs->loadLangs(array("main", "bills", "bb2a@bb2a"));

		$this->db = $db;
		$this->name = "AD Contrat";
		$this->description = "Contrat ADEvents";
		$this->update_main_doc_field = 1; // Save the name of generated file as the main doc when generating a doc with this template

		// Dimension page
		$this->type = 'pdf';
		$formatarray = pdf_getFormat();
		$this->page_largeur = $formatarray['width'];
		$this->page_hauteur = $formatarray['height'];
		$this->format = array($this->page_largeur, $this->page_hauteur);
		$this->marge_gauche = isset($conf->global->MAIN_PDF_MARGIN_LEFT) ? $conf->global->MAIN_PDF_MARGIN_LEFT : 10;
		$this->marge_droite = isset($conf->global->MAIN_PDF_MARGIN_RIGHT) ? $conf->global->MAIN_PDF_MARGIN_RIGHT : 10;
		$this->marge_haute = isset($conf->global->MAIN_PDF_MARGIN_TOP) ? $conf->global->MAIN_PDF_MARGIN_TOP : 10;
		$this->marge_basse = isset($conf->global->MAIN_PDF_MARGIN_BOTTOM) ? $conf->global->MAIN_PDF_MARGIN_BOTTOM : 10;


		// Get source company
		$this->emetteur = $mysoc;
		if (empty($this->emetteur->country_code)) $this->emetteur->country_code = substr($langs->defaultlang, -2); // By default, if was not defined

		$this->atleastoneratenotnull = 0;
		$this->atleastonediscount = 0;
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
	 *  @return     int             				1=OK, 0=KO
	 */
	public function write_file($object, $outputlangs, $srctemplatepath = '', $hidedetails = 0, $hidedesc = 0, $hideref = 0)
	{
        // phpcs:enable
		global $user, $langs, $conf, $mysoc, $db, $hookmanager, $nblines;

		if (!is_object($outputlangs)) $outputlangs = $langs;
		// For backward compatibility with FPDF, force output charset to ISO, because FPDF expect text to be encoded in ISO
		if (!empty($conf->global->MAIN_USE_FPDF)) $outputlangs->charset_output = 'ISO-8859-1';

		// Load traductions files required by page
		$outputlangs->loadLangs(array("main", "dict", "companies", "bills", "propal", "products"));

		// Loop on each lines to detect if there is at least one image to show
		$realpatharray = array();

		if (count($realpatharray) == 0) $this->posxpicture = $this->posxtva;

		if ($conf->propal->multidir_output[$conf->entity]) {
			$object->fetch_thirdparty();

			$deja_regle = 0;

			// Definition of $dir and $file
			if ($object->specimen) {
				$dir = $conf->propal->multidir_output[$conf->entity];
				$file = $dir."/SPECIMEN.pdf";
			} else {
				$objectref = dol_sanitizeFileName($object->ref);
				$dir = $conf->propal->multidir_output[$object->entity]."/".$objectref;
				$file = $dir."/".$objectref."-Contrat.pdf";
			}

			if (!file_exists($dir)) {
				if (dol_mkdir($dir) < 0) {
					$this->error = $langs->transnoentities("ErrorCanNotCreateDir", $dir);
					return 0;
				}
			}

			if (file_exists($dir)) {
				// Add pdfgeneration hook
				if (!is_object($hookmanager)) {
					include_once DOL_DOCUMENT_ROOT.'/core/class/hookmanager.class.php';
					$hookmanager = new HookManager($this->db);
				}
				$hookmanager->initHooks(array('pdfgeneration'));
				$parameters = array('file'=>$file, 'object'=>$object, 'outputlangs'=>$outputlangs);
				global $action;
				$reshook = $hookmanager->executeHooks('beforePDFCreation', $parameters, $object, $action); // Note that $action and $object may have been modified by some hooks

				// Create pdf instance
				$pdf = pdf_getInstance($this->format);
				$default_font_size = pdf_getPDFFontSize($outputlangs); // Must be after pdf_getInstance
				$pdf->SetAutoPageBreak(1, 0);

				if (class_exists('TCPDF')) {
					$pdf->setPrintHeader(false);
					$pdf->setPrintFooter(false);
				}
				$pdf->SetFont(pdf_getPDFFont($outputlangs));
				// Set path to the background PDF File
				if (!empty($conf->global->MAIN_ADD_PDF_BACKGROUND)) {
					$pagecount = $pdf->setSourceFile($conf->mycompany->multidir_output[$object->entity].'/'.$conf->global->MAIN_ADD_PDF_BACKGROUND);
					$tplidx = $pdf->importPage(1);
				}

				$pdf->Open();
				$pagenb = 0;
				$pdf->SetDrawColor(128, 128, 128);

				$pdf->SetTitle($outputlangs->convToOutputCharset($object->ref)."-Contrat");
				$pdf->SetSubject($outputlangs->transnoentities("PdfCommercialProposalTitle"));
				$pdf->SetCreator("Dolibarr ".DOL_VERSION);
				$pdf->SetAuthor($outputlangs->convToOutputCharset($user->getFullName($outputlangs)));
				$pdf->SetKeyWords($outputlangs->convToOutputCharset($object->ref)." ".$outputlangs->transnoentities("PdfCommercialProposalTitle")." ".$outputlangs->convToOutputCharset($object->thirdparty->name));
				if (!empty($conf->global->MAIN_DISABLE_PDF_COMPRESSION)) $pdf->SetCompression(false);

				$pdf->SetMargins($this->marge_gauche, $this->marge_haute, $this->marge_droite); // Left, Top, Right

				// New page
				$pdf->AddPage();

				$this->_pagehead($pdf, $object, 1, $outputlangs);

				$this->_contrat($pdf, $object, 1, $outputlangs);

				$this->_signature($pdf, $object, 1, $outputlangs);

				$pdf->Close();

				$pdf->Output($file, 'F');

				//Add pdfgeneration hook
				$hookmanager->initHooks(array('pdfgeneration'));
				$parameters = array('file'=>$file, 'object'=>$object, 'outputlangs'=>$outputlangs);
				global $action;
				$reshook = $hookmanager->executeHooks('afterPDFCreation', $parameters, $this, $action); // Note that $action and $object may have been modified by some hooks
				if ($reshook < 0) {
					$this->error = $hookmanager->error;
					$this->errors = $hookmanager->errors;
				}

				if (!empty($conf->global->MAIN_UMASK))
				@chmod($file, octdec($conf->global->MAIN_UMASK));

				$this->result = array('fullpath'=>$file);

				return 1; // No error
			} else {
				$this->error = $langs->trans("ErrorCanNotCreateDir", $dir);
				return 0;
			}
		} else {
			$this->error = $langs->trans("ErrorConstantNotDefined", "PROP_OUTPUTDIR");
			return 0;
		}
	}


	// phpcs:disable PEAR.NamingConventions.ValidFunctionName.PublicUnderscore
	/**
	 *  Show top header of page.
	 *
	 *  @param	PDF			$pdf     		Object PDF
	 *  @param  Object		$object     	Object to show
	 *  @param  int	    	$showaddress    0=no, 1=yes
	 *  @param  Translate	$outputlangs	Object lang for output
	 *  @return	void
	 */
	protected function _pagehead(&$pdf, $object, $showaddress, $outputlangs)
	{
		global $conf, $langs;

		// Load traductions files required by page
		$outputlangs->loadLangs(array("main", "propal", "companies", "bills"));

		$default_font_size = pdf_getPDFFontSize($outputlangs);

		pdf_pagehead($pdf, $outputlangs, $this->page_hauteur);

		//  Show Draft Watermark
		if ($object->statut == 0 && (!empty($conf->global->PROPALE_DRAFT_WATERMARK))) {
			pdf_watermark($pdf, $outputlangs, $this->page_hauteur, $this->page_largeur, 'mm', $conf->global->PROPALE_DRAFT_WATERMARK);
		}

		$pdf->SetTextColor(0, 0, 60);
		$pdf->SetFont('', 'B', $default_font_size + 3);

		$posy = $this->marge_haute;
		$posx = $this->page_largeur - $this->marge_droite - 100;

		$pdf->SetXY($this->marge_gauche, $posy);

		// Logo
		if (empty($conf->global->PDF_DISABLE_MYCOMPANY_LOGO)) {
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
					$height = pdf_getHeightForLogo($logo);
					$tmp = dol_getImageSize($logo);
					$maxwidth = 130;
					$width = round($height * $tmp['width'] / $tmp['height']);
					if ($width > $maxwidth) {
						 $height = $height * $maxwidth / $width;
					}
					$posx = ($this->page_largeur / 2 - $width / 2);
					//$posx = $this->page_largeur / 2 - $posx;
					$pdf->Image($logo, $posx, $posy, 0, $height); // width=0 (auto)
				} else {
					$pdf->SetTextColor(200, 0, 0);
					$pdf->SetFont('', 'B', $default_font_size - 2);
					$pdf->MultiCell(100, 3, $outputlangs->transnoentities("ErrorLogoFileNotFound", $logo), 0, 'L');
					$pdf->MultiCell(100, 3, $outputlangs->transnoentities("ErrorGoToGlobalSetup"), 0, 'L');
				}
			} else {
				$text = $this->emetteur->name;
				$pdf->MultiCell(100, 4, $outputlangs->convToOutputCharset($text), 0, $ltrdirection);
			}
		}
		$posy = $pdf->getY() + 25;
		$posx = $this->marge_gauche;
		$pdf->SetFont('', 'B', $default_font_size + 8);
		$pdf->SetXY($posx, $posy);
		$pdf->SetTextColor(0, 0, 60);
		$pdf->MultiCell($this->page_largeur - $this->marge_droite - $this->marge_gauche, 4, "CONTRAT DE PRESTATION", '', 'C');

		$pdf->SetFont('', 'B', $default_font_size);
		/*
		$posy += 5;
		$pdf->SetXY($posx, $posy);
		$pdf->SetTextColor(0, 0, 60);
		$pdf->MultiCell(100, 4, $outputlangs->transnoentities("Ref")." : ".$outputlangs->convToOutputCharset($object->ref), '', 'R');

		$posy += 1;
		$pdf->SetFont('', '', $default_font_size - 2);

		if ($object->ref_client)
		{
			$posy += 4;
			$pdf->SetXY($posx, $posy);
			$pdf->SetTextColor(0, 0, 60);
			$pdf->MultiCell(100, 3, $outputlangs->transnoentities("RefCustomer")." : ".$outputlangs->convToOutputCharset($object->ref_client), '', 'R');
		}

		$posy += 4;
		$pdf->SetXY($posx, $posy);
		$pdf->SetTextColor(0, 0, 60);
		$pdf->MultiCell(100, 3, $outputlangs->transnoentities("Date")." : ".dol_print_date($object->date, "day", false, $outputlangs, true), '', 'R');

		$posy += 4;
		$pdf->SetXY($posx, $posy);
		$pdf->SetTextColor(0, 0, 60);
		$pdf->MultiCell(100, 3, $outputlangs->transnoentities("DateEndPropal")." : ".dol_print_date($object->fin_validite, "day", false, $outputlangs, true), '', 'R');

		if ($object->thirdparty->code_client)
		{
			$posy += 4;
			$pdf->SetXY($posx, $posy);
			$pdf->SetTextColor(0, 0, 60);
			$pdf->MultiCell(100, 3, $outputlangs->transnoentities("CustomerCode")." : ".$outputlangs->transnoentities($object->thirdparty->code_client), '', 'R');
		}

		$posy += 2;

		$top_shift = 0;
		// Show list of linked objects
		$current_y = $pdf->getY();
		$posy = pdf_writeLinkedObjects($pdf, $object, $outputlangs, $posx, $posy, 100, 3, 'R', $default_font_size);
		if ($current_y < $pdf->getY())
		{
			$top_shift = $pdf->getY() - $current_y;
		}
		*/
		if ($showaddress) {
			// Sender properties
			$carac_emetteur = '';
			// Add internal contact of proposal if defined
			$arrayidcontact = $object->getIdContact('internal', 'SALESREPFOLL');
			if (count($arrayidcontact) > 0) {
				$object->fetch_user($arrayidcontact[0]);
				$labelbeforecontactname = ($outputlangs->transnoentities("FromContactName") != 'FromContactName' ? $outputlangs->transnoentities("FromContactName") : $outputlangs->transnoentities("Name"));
				$carac_emetteur .= ($carac_emetteur ? "\n" : '').$labelbeforecontactname." ".$outputlangs->convToOutputCharset($object->user->getFullName($outputlangs))."\n";
			}

			$carac_emetteur .= pdf_build_address($outputlangs, $this->emetteur, $object->thirdparty, '', 0, 'source', $object);

			// Show sender
			$posy = 50 + $top_shift;
			$posx = $this->marge_gauche;
			if (!empty($conf->global->MAIN_INVERT_SENDER_RECIPIENT)) $posx = $this->page_largeur - $this->marge_droite - 80;
			$hautcadre = 40;

			// Show sender frame
			$pdf->SetTextColor(0, 0, 0);
			$pdf->SetFont('', '', $default_font_size - 2);
			$pdf->SetXY($posx, $posy - 5);
			$pdf->MultiCell(66, 5, $outputlangs->transnoentities("BillFrom").":", 0, 'L');
			$pdf->SetXY($posx, $posy);
			$pdf->SetFillColor(230, 230, 230);
			$pdf->MultiCell(82, $hautcadre, "", 0, 'R', 1);
			$pdf->SetTextColor(0, 0, 60);

			// Show sender name
			$pdf->SetXY($posx + 2, $posy + 3);
			$pdf->SetFont('', 'B', $default_font_size);
			$pdf->MultiCell(80, 4, $outputlangs->convToOutputCharset($this->emetteur->name), 0, 'L');
			$posy = $pdf->getY();

			// Show sender information
			$pdf->SetXY($posx + 2, $posy);
			$pdf->SetFont('', '', $default_font_size - 1);
			$pdf->MultiCell(80, 4, $carac_emetteur, 0, 'L');


			// If CUSTOMER contact defined, we use it
			$usecontact = false;
			$arrayidcontact = $object->getIdContact('external', 'CUSTOMER');
			if (count($arrayidcontact) > 0) {
				$usecontact = true;
				$result = $object->fetch_contact($arrayidcontact[0]);
			}

			//Recipient name
			// On peut utiliser le nom de la societe du contact
			if ($usecontact && !empty($conf->global->MAIN_USE_COMPANY_NAME_OF_CONTACT)) {
				$thirdparty = $object->contact;
			} else {
				$thirdparty = $object->thirdparty;
			}

			$carac_client_name = pdfBuildThirdpartyName($thirdparty, $outputlangs);

			$carac_client = pdf_build_address($outputlangs, $this->emetteur, $object->thirdparty, ($usecontact ? $object->contact : ''), $usecontact, 'target', $object);

			// Show recipient
			$widthrecbox = 100;
			if ($this->page_largeur < 210) $widthrecbox = 84; // To work with US executive format
			$posy = 50 + $top_shift;
			$posx = $this->page_largeur - $this->marge_droite - $widthrecbox;
			if (!empty($conf->global->MAIN_INVERT_SENDER_RECIPIENT)) $posx = $this->marge_gauche;

			// Show recipient frame
			$pdf->SetTextColor(0, 0, 0);
			$pdf->SetFont('', '', $default_font_size - 2);
			$pdf->SetXY($posx + 2, $posy - 5);
			$pdf->MultiCell($widthrecbox, 5, $outputlangs->transnoentities("BillTo").":", 0, 'L');
			$pdf->Rect($posx, $posy, $widthrecbox, $hautcadre);

			// Show recipient name
			$pdf->SetXY($posx + 2, $posy + 3);
			$pdf->SetFont('', 'B', $default_font_size);
			$pdf->MultiCell($widthrecbox, 4, $carac_client_name, 0, 'L');

			$posy = $pdf->getY();

			// Show recipient information
			$pdf->SetFont('', '', $default_font_size - 1);
			$pdf->SetXY($posx + 2, $posy);
			$pdf->MultiCell($widthrecbox, 4, $carac_client, 0, 'L');

			$posy = 92;

			// Show recipient tel and email
			$pdf->SetFont('', '', $default_font_size - 1);
			$pdf->SetXY($posx + 2, $posy);
			$pdf->MultiCell($widthrecbox, 4, "Tel: " . BB2A_Phone($object->thirdparty->phone) . " - EMail: " . $object->thirdparty->email, 0, 'C');
		}

		$pdf->SetTextColor(0, 0, 0);
		return $top_shift;
	}

	protected function _contrat(&$pdf, $object, $showaddress, $outputlangs)
	{
		global $conf, $langs;

		$default_font_size = pdf_getPDFFontSize($outputlangs);

		$widthtitre = $this->page_largeur - $this->marge_gauche - $this->marge_droite;

		$posx = $this->marge_gauche;

		$posy = 120;

		$pdf->line($this->marge_gauche, $posy, $this->page_largeur - $this->marge_droite, $posy);

		$posy += 5;


		$pdf->SetFont('', 'BU', $default_font_size + 1);
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($widthtitre, 4, "I/ OBJET DU CONTRAT", 0, 'L');

		$posy += 8;
		$idpresta = 0;
		$typepresta = "";
		$idpresta = $outputlangs->convToOutputCharset($object->array_options ['options_typresta']);
		if ($idpresta == 1) $typepresta = "Mariage";
		if ($idpresta == 2) $typepresta = "Soirée dansante";
		if ($idpresta == 3) $typepresta = "Anniversaire";
		if ($idpresta == 4) $typepresta = "Animation";

		$pdf->SetFont('', '', $default_font_size);
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($widthtitre, 4, "Type de prestation : " . $typepresta, 0, 'L');

		$posy += 8;

		$adressepresta = "";

		$arrayidcontact = $object->getIdContact('external', 'ADDPRESTA');
		if (count($arrayidcontact) > 0) {
			$usecontact=true;
			$result=$object->fetch_contact($arrayidcontact[0]);

			$adressepresta = $object->contact->address . " " . $object->contact->zip . " " . $object->contact->town;

			//$commercial_centrale="Commercial centrale: " . $object->contact->getFullName($langs) . "       " . BB2A_Phone($object->contact->phone_mobile);
		} else {
			$adressepresta = $object->thirdparty->address . " " . $object->thirdparty->zip . " " . $object->thirdparty->town;
		}

		$pdf->SetFont('', '', $default_font_size);
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($widthtitre, 4, "Lieu de la prestation : " . $adressepresta, 0, 'L');

		$posy += 8;

		$pdf->SetFont('', '', $default_font_size);
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($widthtitre, 4, "Date de l'évènement : " . dol_print_date($object->date_livraison, "daytext", false, $outputlangs, true), 0, 'L');

		$posy += 8;

		$pdf->line($this->marge_gauche, $posy, $this->page_largeur - $this->marge_droite, $posy);

		$posy += 1;

		$pdf->SetFont('', 'BU', $default_font_size + 1);
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($widthtitre, 4, "II/ HONORAIRE DE L'AGENCE", 0, 'L');

		$posy += 8;

		$pdf->SetFont('', '', $default_font_size);
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($widthtitre, 4, "La prestation sera facturée " . price($object->total_ttc) . " pour l'intervention d'un animateur sans limite horaire", 0, 'L');

		$posy += 8;

		$pdf->line($this->marge_gauche, $posy, $this->page_largeur - $this->marge_droite, $posy);

		$posy += 1;

		$pdf->SetFont('', 'BU', $default_font_size + 1);
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($widthtitre, 4, "III/ APPROBATION DES DEVIS", 0, 'L');

		$posy += 8;

		$pdf->SetFont('', '', $default_font_size);
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($widthtitre, 4,
		"Tous les travaux engagés par l'agence et entraînant une dépense aux frais du client feront l'objet de devis préalables. L'exécution des travaux n'intervient qu'après approbation du client.
		
L'accord de tout devis se fera par écrit en stipulant la mention « Bon pour accord ».
		
Dans le cas où le client déciderais de modifier, rejeter, d'annuler ou d'interrompre un travail en cours, l'agence lui indiquera les dédits et remboursement résultant de ce changement et ceci, de telle sorte que le client puisse prendre sa décision en toute connaissance de cause.L'agence ne saurait en aucun cas, encourir la moindre responsabilité pour les annulations ou changements décidé après approbation des devis.",
		 0, 'L');

		$posy = $pdf->getY() + 8;

		$pdf->line($this->marge_gauche, $posy, $this->page_largeur - $this->marge_droite, $posy);

		$posy += 1;

		$pdf->SetFont('', 'BU', $default_font_size + 1);
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($widthtitre, 4, "IV/ LES CONDITIONS DE FACTURATION ET MODALITES DE REGLEMENT", 0, 'L');

		$posy += 8;

		$pdf->SetFont('', '', $default_font_size);
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($widthtitre, 4, "Les factures seront réglées par le client avant le début de la prestation.

Après approbation des devis, une arrhes de 30% sera demandée au client. La somme totale n'étant encaissé qu'une fois la manifestation passé en complément de l'acompte.

Le non-paiement du client à bonne date, après mise en demeure, entraîne la facturation par l'agence de pénalité de retard conformément à la loi du 31 décembre 1992, c'est-à-dire d'un montant équivalent à celui qui résulte de l'application d'un taux légal de 1.5% par mois de retard.",
		 0, 'L');

		// New page
		$pdf->AddPage();

		$posy = $this->marge_haute + 10;

		$pdf->line($this->marge_gauche, $posy, $this->page_largeur - $this->marge_droite, $posy);

		$pdf->SetFont('', 'BU', $default_font_size + 1);
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($widthtitre, 4, "V/ RESILIATION DU CONTRAT", 0, 'L');

		$posy += 8;

		$pdf->SetFont('', '', $default_font_size);
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($widthtitre, 4, "La résiliation du contrat doit être notifiée dans un délai de 7 jours après signature du présent contrat. Dans le cas d'une rupture de contrat par le client au-delà de ce délai, les somme versées a l'agence par le client lui seront acquises de plein droit a titre de dédommagement.",
		 0, 'L');

		$posy = $pdf->getY() + 8;

		$pdf->line($this->marge_gauche, $posy, $this->page_largeur - $this->marge_droite, $posy);

		$posy += 1;

		$pdf->SetFont('', 'BU', $default_font_size + 1);
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($widthtitre, 4, "VI/ CONDITIONS DE PRODUCTION", 0, 'L');

		$posy += 8;

		$pdf->SetFont('', '', $default_font_size);
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($widthtitre, 4, "Le client s'engage à fournir un espace ou une scène de dimension minimum de 3 x 3 m.
Le client fournira une puissance électrique de 2 x 16 A au moyen de prises de courant situées sur le lieu de l'animation.
Repas et rafraîchissement seront à prévoir pour 1 animateur(s)",
		 0, 'L');
	}

	protected function _signature(&$pdf, $object, $showaddress, $outputlangs)
	{
		global $conf, $langs;

		$default_font_size = pdf_getPDFFontSize($outputlangs);
		$widthtitre = $this->page_largeur - $this->marge_gauche - $this->marge_droite;

		$posy = $this->page_hauteur - $this->marge_basse - 100;
		$posx = $this->marge_gauche;

		$pdf->SetFont('', '', $default_font_size + 1);
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($widthtitre, 4, "Fait en 2 exemplaires à ".$outputlangs->convToOutputCharset($this->emetteur->town).", le " . dol_print_date($object->date, "day", false, $outputlangs, true), 0, 'L');

		$posy += 25;

		$pdf->SetFont('', '', $default_font_size);
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell($widthtitre/2, 4, "A.DUBRAY \n « Bon pour accord »", 0, 'C');

		$pdf->SetFont('', '', $default_font_size);
		$pdf->SetXY($widthtitre/2, $posy);
		$pdf->MultiCell($widthtitre/2, 4, "Client \n « Bon pour accord »", 0, 'C');

		$posy += 10;
		$posx = $widthtitre/2/2;
		$sign = $conf->mycompany->dir_output.'/logos/signature.png';

		$pdf->Image($sign, $posx, $posy, 30, 20);
	}
}
