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
 * Copyright (C) 2019      Anthony Berton       <bertonanthony@gmail.com>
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
 *	\file       htdocs/core/modules/propale/doc/pdf_azur.modules.php
 *	\ingroup    propale
 *	\brief      Fichier de la classe permettant de generer les propales au modele Propale
 */
require_once DOL_DOCUMENT_ROOT.'/core/modules/commande/modules_commande.php';
require_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/company.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/functions2.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/pdf.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/extrafields.class.php'; //GM_Chargement des champs suplementaire



/**
 *	Class to generate PDF proposal GEST-MAG
 */
class pdf_labelorder extends ModelePDFCommandes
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
	 * @var array() Minimum version of PHP required by module.
	 * e.g.: PHP ≥ 5.4 = array(5, 4)
	 */
	public $phpmin = array(5, 4);

	/**
	 * Dolibarr version of the loaded document
	 * @public string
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
	 * @var Company object that emits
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
		$langs->loadLangs(array("main", "orders", "bb2a@bb2a"));

		$this->db = $db;
		$this->name = "3- Etiquette commande";
		$this->description = $langs->trans('DocModelLabelOrderDescription');
		$this->update_main_doc_field = 1;		// Save the name of generated file as the main doc when generating a doc with this template

		// Dimension page
		$this->type = 'pdf';
		$formatarray=pdf_getFormat();
		$this->page_largeur = '58';
		$this->page_hauteur = '45';
		$this->format = array($this->page_largeur,$this->page_hauteur);
		$this->marge_gauche = 3;
		$this->marge_droite = 3;
		$this->marge_haute = 3;
		$this->marge_basse = 3;

		// Get source company
		$this->emetteur=$mysoc;
		if (empty($this->emetteur->country_code)) $this->emetteur->country_code=substr($langs->defaultlang, -2);    // By default, if was not defined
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
		global $user,$langs,$conf,$mysoc,$db,$hookmanager,$nblignes;

		if (! is_object($outputlangs)) $outputlangs=$langs;
		// For backward compatibility with FPDF, force output charset to ISO, because FPDF expect text to be encoded in ISO
		if (! empty($conf->global->MAIN_USE_FPDF)) $outputlangs->charset_output='ISO-8859-1';

		if ($conf->commande->multidir_output[$object->entity]) {
			$object->fetch_thirdparty();

			$deja_regle = 0;

			// Definition of $dir and $file
			if ($object->specimen) {
				$dir = $conf->commande->multidir_output[$object->entity];
				$file = $dir."/SPECIMEN.pdf";
			} else {
				$objectref = dol_sanitizeFileName($object->ref);
				$dir = $conf->commande->multidir_output[$object->entity]."/". $objectref;
				$file = $dir."/". $objectref."-Etiquette commande.pdf";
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

				if (class_exists('TCPDF')) {
					$pdf->setPrintHeader(false);
					$pdf->setPrintFooter(false);
				}
				$pdf->SetFont(pdf_getPDFFont($outputlangs));

				$pdf->Open();
				$pagenb=0;
				$pdf->SetDrawColor(128, 128, 128);

				$pdf->SetTitle($outputlangs->convToOutputCharset($object->ref)."-Etiquette");
				$pdf->SetSubject($outputlangs->transnoentities("PdfCommercialProposalTitle"));
				$pdf->SetCreator("Dolibarr ".DOL_VERSION);
				$pdf->SetAuthor($outputlangs->convToOutputCharset($user->getFullName($outputlangs)));
				$pdf->SetKeyWords($outputlangs->convToOutputCharset($object->ref)." ".$outputlangs->transnoentities("PdfCommercialProposalTitle")." ".$outputlangs->convToOutputCharset($object->thirdparty->name));
				if (! empty($conf->global->MAIN_DISABLE_PDF_COMPRESSION)) $pdf->SetCompression(false);

				$pdf->SetMargins($this->marge_gauche, $this->marge_haute, $this->marge_droite);   // Left, Top, Right

				// New page
				$pdf->AddPage('L');
				if (! empty($tplidx)) $pdf->useTemplate($tplidx);
				$pagenb++;

				$pdf->MultiCell(0, 3, '');		// Set interline to 3
				$pdf->SetTextColor(0, 0, 0);

				// Etiquette
				$default_font_size = pdf_getPDFFontSize($outputlangs);
				$default_font = pdf_getPDFFontSize($outputlangs);
				$pdf->SetFont('', '', $default_font_size-2);

				$posx = $this->marge_gauche;
				$posy = $this->marge_droite;
				$largeure = $this->page_largeur-$this->marge_droite-$this->marge_gauche;

				$pdf->SetXY($posx, $posy);
				// Recipient name
				if (!empty($usecontact) && isset($object->contact->socid) && ($object->contact->socid != $object->thirdparty->id && (!isset($conf->global->MAIN_USE_COMPANY_NAME_OF_CONTACT) || !empty($conf->global->MAIN_USE_COMPANY_NAME_OF_CONTACT)))) {
					$thirdparty = $object->contact;
				} else {
					$thirdparty = $object->thirdparty;
				}
				$carac_client_name=pdfBuildThirdpartyName($thirdparty, $outputlangs);
				$pdf->MultiCell(65, 3, $carac_client_name, 0, 'L');

				$posx = $this->marge_gauche;
				$posy += 4;
				$pdf->SetXY($posx, $posy);
				$pdf->MultiCell($largeure, 3, $object->thirdparty->zip . " " . $object->thirdparty->town, 0, 'L');

				$posy = $pdf->GetY();
				$posy += 4;
				$pdf->SetXY($posx, $posy);
				$pdf->MultiCell(30, 3, "Commande: ", 0, 'L');
				$pdf->SetXY($posx+25, $posy);
				$pdf->MultiCell(40, 3, $object->ref, 0, 'L');

				//$posy = $pdf->GetY();

				// Get contact technicien
				$posy += 4;
				$pdf->SetXY($posx, $posy);
				$pdf->MultiCell(30, 3, "Technicien: ", 0, 'L');
				$arrayidcontact=$object->getIdContact('internal', 'TECH');

				if (count($arrayidcontact) > 0) {
					$usertmp=new User($this->db);
					$usertmp->fetch($arrayidcontact[0]);
					$pdf->SetXY($posx+25, $posy);
					$pdf->MultiCell(40, 3, $usertmp->getFullName($langs), 0, 'L');
				}

				// Get agence
				$posy+=4;
				$pdf->SetXY($posx, $posy);
				$pdf->MultiCell(30, 3, $outputlangs->transnoentities("Warehouse").': ', 0, 'L');
				if (! empty($object->warehouse_id)) {
					$warehouse=new Entrepot($this->db);
					$warehouse->fetch($object->warehouse_id);
					$warehouse = $warehouse->ref;
					$pdf->SetXY($posx+25, $posy);
					$pdf->MultiCell(40, 3, $warehouse, 0, 'L');
				}

				// GM Show planed date of delivery
				if (! empty($object->date_livraison)) {
					$posy+=4;
					$pdf->SetXY($posx, $posy);
					$dlp=dol_print_date($object->date_livraison, "daytext", false, $outputlangs, true);
					$pdf->MultiCell(30, 3, 'Livraison: ', 0, 'L');
					$pdf->SetXY($posx+25, $posy);
					$pdf->MultiCell(40, 3, $dlp, 0, 'L');
				} elseif ($object->availability_code || $object->availability) {    // Show availability conditions
					$posy+=4;
					$pdf->SetXY($posx, $posy);
					$lib_availability=$outputlangs->transnoentities("AvailabilityType".$object->availability_code)!=('AvailabilityType'.$object->availability_code)?$outputlangs->transnoentities("AvailabilityType".$object->availability_code):$outputlangs->convToOutputCharset(isset($object->availability)?$object->availability:'');
					$lib_availability=str_replace('\n', "\n", $lib_availability);
					$pdf->MultiCell(30, 3, $outputlangs->transnoentities("AvailabilityPeriod").': ', 0, 'L');
					$pdf->SetXY($posx+25, $posy);
					$pdf->MultiCell(40, 3, $lib_availability, 0, 'L');
				}

				// Show date generate
				$posy+=4;
				$posx = ($this->page_largeur - $this->marge_gauche - $this->marge_droite) /2; // Coordonnée X du coin supérieur gauche du code barres	
				$posy = $this->page_hauteur - $this->marge_basse - 5; // Coordonnée Y du coin supérieur gauche du code barres
				$pdf->SetXY($posx, $posy);
				$pdf->MultiCell($posx, 3, date("d/m/Y"), 0, 'R');


				/*
				 * Afficher le Qrcode lien vers la commande
				 * Fichier de la fonction write1DBarcode C:\Apache24\htdocs\dolibarr\htdocs\includes\tecnickcom\tcpdf\tcpdf.php
				*/
				if (1==2) {
					$url = dol_buildpath('/commande/card.php?id='.$object->id, 2);
					$w = 15; // Largeur Qrcode
					$h = 15; // Hauteur Qrcode
					$posx = $this->marge_gauche; // Coordonnée X du coin supérieur gauche du code barres	
					$posy = $this->page_hauteur - $this->marge_basse - $h; // Coordonnée Y du coin supérieur gauche du code barres
					$pdf->write2DBarcode($url, 'QRCODE,H', $posx, $posy, $w, $h, array('border' => 1), 'N');
				}

				$pdf->Close();

				$pdf->Output($file, 'F');

				//Add pdfgeneration hook
				$hookmanager->initHooks(array('pdfgeneration'));
				$parameters=array('file'=>$file,'object'=>$object,'outputlangs'=>$outputlangs);
				global $action;
				$reshook=$hookmanager->executeHooks('afterPDFCreation', $parameters, $this, $action);    // Note that $action and $object may have been modified by some hooks

				if (! empty($conf->global->MAIN_UMASK))
				@chmod($file, octdec($conf->global->MAIN_UMASK));

				$this->result = array('fullpath'=>$file);

				return 1;   // Pas d'erreur
			} else {
				$this->error=$langs->trans("ErrorCanNotCreateDir", $dir);
				return 0;
			}
		} else {
			$this->error=$langs->trans("ErrorConstantNotDefined", "PROP_OUTPUTDIR");
			return 0;
		}
	}
}
