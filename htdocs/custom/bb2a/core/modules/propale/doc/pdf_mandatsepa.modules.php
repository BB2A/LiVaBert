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
 * Copyright (C) 2019-2026 Anthony Berton       <anthony.berton@bb2a.fr>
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

require_once DOL_DOCUMENT_ROOT.'/core/modules/propale/modules_propale.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/company.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/functions2.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/pdf.lib.php';



/**
 *	Class to generate PDF proposal GEST-MAG
 */
class pdf_mandatsepa extends ModelePDFPropales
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
		$langs->loadLangs(array("main", "bills", "bb2a@bb2a"));

		$this->db = $db;
		$this->name = "Mandat SEPA";
		$this->description = $langs->trans('DocModelMandatSepaDescription');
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
				$file = $dir."/".$objectref."-Mandat SEPA.pdf";
			}

			if (!file_exists($dir)) {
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

				$pdf->SetTitle($outputlangs->convToOutputCharset($object->ref."-Sepa"));
				$pdf->SetSubject($outputlangs->transnoentities("PdfCommercialProposalTitle"));
				$pdf->SetCreator("Dolibarr ".DOL_VERSION);
				$pdf->SetAuthor($outputlangs->convToOutputCharset($user->getFullName($outputlangs)));
				$pdf->SetKeyWords($outputlangs->convToOutputCharset($object->ref)." ".$outputlangs->transnoentities("PdfCommercialProposalTitle")." ".$outputlangs->convToOutputCharset($object->thirdparty->name));
				if (! empty($conf->global->MAIN_DISABLE_PDF_COMPRESSION)) $pdf->SetCompression(false);

				$pdf->SetMargins($this->marge_gauche, $this->marge_haute, $this->marge_droite);   // Left, Top, Right

				// New page
				$pdf->AddPage();
				if (! empty($tplidx)) $pdf->useTemplate($tplidx);
				$pagenb++;

				$heightforinfotot = 30;	// Height reserved to output the info and total part
				$heightforfooter = $this->marge_basse + 20;	// Height reserved to output the footer (value include bottom margin)
				if ($conf->global->MAIN_GENERATE_DOCUMENTS_SHOW_FOOT_DETAILS >0) $heightforfooter+= 6;

				$top_shift = $this->pagehead($pdf, $object, 1, $outputlangs);
				$pdf->SetFont('', '', $default_font_size - 1);
				$pdf->MultiCell(0, 3, '');		// Set interline to 3
				$pdf->SetTextColor(0, 0, 0);


				// Mandat
				$this->mandat($pdf, $object, $outputlangs, $top_shift);

				// Pied de page
				$this->pagefoot($pdf, $object, $outputlangs);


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


	/**
	 *  Show top header of page.
	 *
	 *  @param	PDF			$pdf     		Object PDF
	 *  @param  Object		$object     	Object to show
	 *  @param  int	    	$showaddress    0=no, 1=yes
	 *  @param  Translate	$outputlangs	Object lang for output
	 *  @return	void
	 */
	public function pagehead(&$pdf, $object, $showaddress, $outputlangs)
	{
		global $conf,$langs;

		// Load traductions files requiredby by page
		$outputlangs->loadLangs(array("main", "propal", "companies", "bills"));

		$default_font_size = pdf_getPDFFontSize($outputlangs);

		pdf_pagehead($pdf, $outputlangs, $this->page_hauteur);

		//  Show Draft Watermark
		if ($object->statut==0 && (! empty($conf->global->PROPALE_DRAFT_WATERMARK)) ) {
			pdf_watermark($pdf, $outputlangs, $this->page_hauteur, $this->page_largeur, 'mm', $conf->global->PROPALE_DRAFT_WATERMARK);
		}

		$pdf->SetTextColor(0, 0, 60);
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
					//GM_Logo
						$pdf->Image($logo, $this->marge_gauche + 1, $posy, 70, 0);
						/*//GM_Ligne rouge
					$pdf->SetDrawColor(167,35,36);
					$pdf->line($this->marge_gauche/2 , $this->marge_haute+25, $this->marge_gauche/2, $this->page_hauteur - $this->marge_basse-20);	// line prend une position y en 2eme param et 4eme param*/
				} else {
					$pdf->SetTextColor(200, 0, 0);
					$pdf->SetFont('', 'B', $default_font_size - 2);
					$pdf->MultiCell(100, 3, $outputlangs->transnoentities("ErrorLogoFileNotFound", $logo), 0, 'L');
					$pdf->MultiCell(100, 3, $outputlangs->transnoentities("ErrorGoToGlobalSetup"), 0, 'L');
				}
			} else {
				$text=$this->emetteur->name;
				$pdf->MultiCell(100, 4, $outputlangs->convToOutputCharset($text), 0, 'L');
			}
		}

		//Titre
		$posx=$this->page_largeur/2;
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell(100, 4, "MANDAT DE PRELEVEMENT SEPA", 0, 'L');
		$posy=$posy+10;
		$pdf->SetXY($posx, $posy);
		$pdf->SetFont('', '', $default_font_size -1);
		$pdf->MultiCell(100, 4, "Référence Unique du Mandat :", 0, 'L');

		/*
		// Show list of linked objects
		$current_y = $pdf->getY();
		$posy = pdf_writeLinkedObjects($pdf, $object, $outputlangs, $posx, $posy, 100, 3, 'R', $default_font_size);
		if ($current_y < $pdf->getY())
		{
			$top_shift = $pdf->getY() - $current_y;
		}
		if ($showaddress)
		{
			// Sender properties
			$carac_emetteur='';
			 $carac_emetteur .= pdf_build_address($outputlangs, $this->emetteur, $object->thirdparty, '', 0, 'source', $object);

			// Show sender GM_Adresse
			$posy=30+$top_shift; //GM_Hauteur Adresse emetteur
			$pdf->SetFont('','', $default_font_size + 5);
			 $posx=$this->marge_gauche;
			if (! empty($conf->global->MAIN_INVERT_SENDER_RECIPIENT)) $posx=$this->page_largeur-$this->marge_droite-80;
			$hautcadre=40;

			// Show sender frame
			$pdf->SetFont('','', $default_font_size - 2);
			$pdf->SetXY($posx,$posy);
			$pdf->SetFillColor(255,255,255);
			$pdf->MultiCell(82, $hautcadre, "", 0, 'R', 1);
			$pdf->SetTextColor(0,0,0);

			//Show sender information
			$pdf->SetXY($posx+2,$posy);
			$pdf->SetFont('','B', $default_font_size - 1);
			$pdf->MultiCell(80, 4, $carac_emetteur, 0, 'L');


			$pdf->SetFont('','', $default_font_size);
		}*/
		$top_shift = $posy + 20;
		return $top_shift;
	}

	/**
	 *  Mandat
	 *
	 *	@param	PDF			$pdf     		Object PDF
	 *  @param  Object		$object     	Object to show
	 *  @param  Translate	$outputlangs	Object lang for output
	 *  @param	int			$posy			Posy
	 *  @return				$pdf
	 */
	public function mandat(&$pdf, $object, $outputlangs, $posy)
	{
		$largeur = $this->page_largeur-$this->marge_gauche-$this->marge_droite;
		$posx=$this->marge_gauche;
		$posy=$posy;
		$pdf->SetXY($posx, $posy);

		//Récupération des information bancaire
		$idtiers=$object->socid;
		/*if (count($idtiers) > 0)
		{
			$ibantmp=new societe_rib($this->db);
			$ibantmp->fetch($idtiers ->fk_soc);
			$bic=$ibantmp->bic;
		}*/

		$pdf->SetFont('', '', 7);
		$pdf->MultiCell($largeur, 15, "En signant ce formulaire de mandat, vous autorisez (A) GEST-MAG à envoyer des instructions à votre banque pour débiter votre compte, et (B) votre banque à débiter votre compte conformément aux instructions de GEST-MAG.\nVous bénéficiez du droit d’être remboursé par votre banque selon les conditions décrites dans la convention que vous avez passée avec elle. Une demande de remboursement doit être présentée :", 0, 'L');

		$posy=$posy+16;
		$posx=$this->marge_gauche+10;
		$pdf->SetXY($posx, $posy);

		$pdf->SetFont('', '', 7);
		$pdf->MultiCell($largeur-10, 15, "-	dans les 8 semaines suivant la date de débit de votre compte pour un prélèvement autorisé,\n-	sans tarder et au plus tard dans les 13 mois en cas de prélèvement non autorisé.\nVos droits concernant le présent mandat sont expliqués dans un document que vous pouvez obtenir auprès de votre banque.", 0, 'L');

		//Ligne avant info client
		$posy=$posy+17;
		$posx=$this->marge_gauche;
		$pdf->SetXY($posx, $posy);
		$pdf->line($this->marge_gauche, $posy, $this->page_largeur-$this->marge_gauche, $posy);	// line prend une position y en 2eme param et 4eme param*/

		$posy=$posy+5;
		$posx=$this->marge_gauche;
		$pdf->SetXY($posx, $posy);

		$pdf->SetFont('', '', 7);
		$pdf->MultiCell($largeur-10, 15, "Veuillez compléter les champs marqués *", 0, 'L');

		//Titre info client
		$posy=$posy+10;
		$posx=$this->marge_gauche;
		$pdf->SetXY($posx, $posy);

		$pdf->SetFont('', '', 10);
		$pdf->MultiCell(60, 30, "Votre nom :\n\nVotre adresse :\n\n\nLes coordonnées de votre compte * :\n", 0, 'L');

		//Info client
		$posy=$posy;
		$posx=$this->marge_gauche+60;
		$pdf->SetXY($posx, $posy);

		$pdf->SetFont('', '', 10);
		$pdf->MultiCell($largeur-60, 30, $object->thirdparty->nom."\n\n".$object->thirdparty->address." ".$object->thirdparty->zip." ".$object->thirdparty->town, 0, 'L');

		//Iban
		$posy=$posy+30;
		$posx=$this->marge_gauche;
		$pdf->SetXY($posx, $posy);
		$pdf->Image(DOL_DOCUMENT_ROOT."/custom/bb2a/img/iban.jpg", $this->marge_gauche, $posy, $largeur);

		//Ligne apres iban
		$posy=$posy+30;
		$posx=$this->marge_gauche;
		$pdf->SetXY($posx, $posy);
		$pdf->line($this->marge_gauche, $posy, $this->page_largeur-$this->marge_gauche, $posy);	// line prend une position y en 2eme param et 4eme param*/

		//Titre emetteur
		$posy=$posy+5;
		$posx=$this->marge_gauche;
		$pdf->SetXY($posx, $posy);

		$pdf->SetFont('', '', 10);
		$pdf->MultiCell(40, 5, "Nom du créancier :\n\nI. C. S :\n\nAdresse du créancier :\n\nCode postal : \n\nPays :\n\nType de paiement :\n\nSigné à * :\n\nSignature(s) * :", 0, 'L');

		//Info emetteur
		$posy=$posy;
		$posx=$this->marge_gauche+40;
		$pdf->SetXY($posx, $posy);

		$pdf->SetFont('', 'B', 10);
		$pdf->MultiCell(60, 5, $this->emetteur->nom."\n\n".$this->emetteur->idprof7."\n\n".$this->emetteur->address."\n\n".$this->emetteur->zip."\n\nFRANCE\n\nPaiement récurrent / répétitif\n\n".$object->thirdparty->town, 0, 'L');

		//Ville
		$posy=$posy;
		$posx=$this->marge_gauche+100;
		$pdf->SetXY($posx, $posy);

		$pdf->SetFont('', '', 10);
		$pdf->writeHTML('Ville: '.$this->emetteur->town);

		//Date
		$posy=$posy+25;
		$posx=$this->marge_gauche+100;
		$pdf->SetXY($posx, $posy);
		$pdf->SetFont('', '', 10);
		$pdf->writeHTML('Le '.date("j / m / Y").' (JJ/MM/AAAA) *');

		//$pdf->MultiCell($largeur-40, 5, "\n\n\n\n\n\nVille:   ".$this->emetteur->town."\n\n\n\n\n\n\n\nLe:    ".date("j / m / Y") , 0, 'L');

		//Cadre signature
		$posy=$posy+40;
		$posx=$this->marge_gauche+40;
		$pdf->SetXY($posx, $posy);
		$pdf->MultiCell(60, 20, "", 1, 'L');

		//Expedition
		$posy=$posy+30;
		$posx=$this->marge_gauche;
		$pdf->SetXY($posx, $posy);
		$pdf->SetFont('', '', 10);
		$pdf->MultiCell(60, 5, "Merci de retourner cet imprimé à : ", 0, 'L');

		$posy=$posy;
		$posx=$this->marge_gauche+60;
		$pdf->SetXY($posx, $posy);
		$pdf->SetFont('', 'B', 10);
		$pdf->MultiCell(100, 10, $this->emetteur->nom."\n".$this->emetteur->address." - ".$this->emetteur->zip.$this->emetteur->town, 0, 'L');


		$posy=$this->marge_basse-45;
		$posx=$this->marge_gauche;
		$pdf->SetXY($posx, $posy);

		$pdf->SetFont('', '', 7);
		$pdf->MultiCell($largeur, 5, "Note : Vos droits concernant le présent mandat sont expliqués dans un document que vous pouvez obtenir auprès de votre banque.", 0, 'L');

		$posy=$posy+5;
		$posx=$this->marge_gauche;
		$pdf->SetXY($posx, $posy);

		$pdf->SetFont('', '', 7);
		$pdf->MultiCell($largeur, 10, "Les informations contenues dans le présent mandat, qui doit être complété, sont destinées à n’être utilisées par le créancier que pour la gestion de sa relation avec son client. Elles pourront donner lieu à l’exercice, par ce dernier, de ses droits d’oppositions, d’accès et de rectification tels que prévus aux articles 38 et suivants de la loi n°78-17 du 6 janvier 1978 relative à l’informatique, aux fichiers et aux libertés.", 0, 'C');
	}

	/**
	 *   	Show footer of page. Need this->emetteur object
	 *
	 * @param	PDF			$pdf     			PDF
	 * @param	Object		$object				Object to show
	 * @param	Translate	$outputlangs		Object lang for output
	 * @param	int			$hidefreetext		1=Hide free text
	 * @return				$pdf
	 */
	public function pagefoot(&$pdf, $object, $outputlangs, $hidefreetext = 0)
	{
		$pdf->SetXY($this->marge_gauche, $this->page_hauteur-$this->marge_basse-16);
	}
}
