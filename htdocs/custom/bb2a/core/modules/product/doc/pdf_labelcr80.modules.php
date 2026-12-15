<?php
/* Copyright (C) 2017 		Laurent Destailleur		<eldy@products.sourceforge.net>
 * Copyright (C) 2023-2025 	Anthony Berton			<anthony.berton@bb2a.fr>
 * Copyright (C) 2024-2025	MDW						<mdeweerd@users.noreply.github.com>
 * Copyright (C) 2024		Frédéric France			<frederic.france@free.fr>
 * Copyright (C) 2024		Nick Fragoulis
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
 *	\file       htdocs/core/modules/product/doc/pdf_standard.modules.php
 *	\ingroup    societe
 *	\brief      File of class to build PDF documents for products/services
 */

require_once DOL_DOCUMENT_ROOT.'/core/modules/product/modules_product.class.php';
require_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';
require_once DOL_DOCUMENT_ROOT.'/categories/class/categorie.class.php';
require_once DOL_DOCUMENT_ROOT.'/fourn/class/fournisseur.product.class.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/company.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/functions2.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/files.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/pdf.lib.php';


/**
 *	Class to generate PDF user BB2A
 */
class pdf_labelcr80 extends ModelePDFProduct
{
	/**
	 * @var DoliDB Database handler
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
	 * @var string document type
	 */
	public $type;

	/**
	 * Dolibarr version of the loaded document
	 * @var string Version, possible values are: 'development', 'experimental', 'dolibarr', 'dolibarr_deprecated' or a version string like 'x.y.z'''|'development'|'dolibarr'|'experimental'
	 */
	public $version = 'dolibarr';


	/**
	 *	Constructor
	 *
	 *  @param		DoliDB		$db      Database handler
	 */
	public function __construct($db)
	{
		global $conf, $langs, $mysoc;

		// Translations
		$langs->loadLangs(array("main", "companies", "bb2a@bb2a"));

		$this->db = $db;
		$this->name = $langs->trans('LabelCR80');
		$this->description = $langs->trans('DocModelLabelCR80Description');
		$this->update_main_doc_field = 1;		// Save the name of generated file as the main doc when generating a doc with this template

		// Dimension page
		$this->type = 'pdf';
		$this->page_largeur = '86';
		$this->page_hauteur = '54';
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

		if ($conf->product->multidir_output[$conf->entity]) {
			// Definition of $dir and $file
			if ($object->specimen) {
				$dir = $conf->product->multidir_output[$conf->entity];
				$file = $dir . "/SPECIMEN.pdf";
			} else {
				$dir = $conf->product->multidir_output[$conf->entity]."/".$object->ref;
				$file = $dir .'/'.$object->ref.'_'.$this->name.'.pdf';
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
				$default_font_size = pdf_getPDFFontSize($outputlangs) + 3;	// Must be after pdf_getInstance
				$default_font = pdf_getPDFFont($outputlangs);	// Must be after pdf_getInstance
				$pdf->SetAutoPageBreak(1, 0);

				if (class_exists('TCPDF')) {
					$pdf->setPrintHeader(false);
					$pdf->setPrintFooter(false);
				}
				$pdf->SetFont($default_font);
				$pdf->Open();
				$pagenb=0;
				$conf->global->MAIN_PDF_DISABLESOURCEDETAILS = 1;

				$pdf->SetTitle($outputlangs->convToOutputCharset($object->ref.'_'.$langs->trans('LabelCR80')));
				$pdf->SetSubject($outputlangs->convToOutputCharset($object->label));
				$pdf->SetCreator("Dolibarr ".DOL_VERSION);
				$pdf->SetAuthor($outputlangs->convToOutputCharset($user->getFullName($outputlangs)));
				if (! empty($conf->global->MAIN_DISABLE_PDF_COMPRESSION)) $pdf->SetCompression(false);

				$pdf->SetMargins($this->marge_gauche, $this->marge_haute, $this->marge_droite);   // Left, Top, Right

				// New page
				$pdf->AddPage('L');
				if (! empty($tplidx)) $pdf->useTemplate($tplidx);
				$pagenb++;

				$posx = $this->marge_gauche;
				$posy = $this->marge_haute;

				$widthrecbox = $this->page_largeur-$this->marge_droite-$this->marge_gauche;

				// Logo
				if (empty($conf->global->PDF_DISABLE_MYCOMPANY_LOGO)) {
					if ($this->emetteur->logo_squarred) {
						$logodir = $conf->mycompany->dir_output;
						if (!empty($conf->mycompany->multidir_output[$object->entity])) {
							$logodir = $conf->mycompany->multidir_output[$object->entity];
						}
						if (empty($conf->global->MAIN_PDF_USE_LARGE_LOGO)) {
							$logo = $logodir.'/logos/thumbs/'.$this->emetteur->logo_squarred_mini;
						} else {
							$logo = $logodir.'/logos/'.$this->emetteur->logo__squarred;
						}
						if (is_readable($logo)) {
							$height = pdf_getHeightForLogo($logo);
							$pdf->Image($logo, $this->marge_gauche, $posy, 0, $height / 2); // width=0 (auto)
						} else {
							$pdf->SetTextColor(200, 0, 0);
							$pdf->SetFont('', 'B', $default_font_size);
							$pdf->MultiCell(100, 3, $outputlangs->transnoentities("ErrorLogoFileNotFound", $logo), 0, 'L');
							$pdf->MultiCell(100, 3, $outputlangs->transnoentities("ErrorGoToGlobalSetup"), 0, 'L');
						}
					} else {
						$text = $this->emetteur->name;
						$pdf->MultiCell(100, 4, $outputlangs->convToOutputCharset($text), 0, 'C');
					}
				}

				// Show ref
				$pdf->SetFont($default_font, '', $default_font_size);
				$pdf->SetXY($posx, $posy);
				$pdf->MultiCell($widthrecbox, 4, $object->ref, 0, 'C');

				$category = new Categorie($this->db);
				$listcategory = $category->containing($object->id, $object->element);
				$childCategories = array();
				foreach ($listcategory as $cat) {
					if (!empty($cat->fk_parent)) {
						$result = $category->fetch($cat->fk_parent);
						if ($result > 0 && $category->label == 'Marque') {
							$result = $category->fetch($cat->id);
							// Get image of category
							$upload_dir = $conf->categorie->dir_output;
							$pdir = get_exdir($category->id, 2, 0, 0, $category, 'category').$category->id."/photos/";
							$dir = $upload_dir.'/'.$pdir;
							$listofphoto = $category->liste_photos($dir);
							$cat->imgPath = '';
							foreach ($listofphoto as $picture) {
								$picture = $dir.$picture['photo_vignette'];
								if (is_readable($picture)) {
									$cat->imgPath = $picture;
									break; // first found image
								}
							}
							$childCategories[] = $cat;
						}
					}
				}

				// Show category
				$pictureMaxWidth  = 15; // mm
				$PictureMaxHeight = 15; // mm
				$pdf->SetFont($default_font, '', $default_font_size - 2);
				$posx = $this->page_largeur - $this->marge_droite - $pictureMaxWidth;
				$posy = 0;
				$pdf->SetXY($posx, $posy);
				$labels = array();
				foreach ($childCategories as $cat) {
					$labels[] = $cat->label;
				}
				if (!empty($cat->imgPath)) {
					$pdf->Image($cat->imgPath, $posx, $posy, $pictureMaxWidth, 0);
					$pdf->Ln($PictureMaxHeight);
				} else {
					$pdf->MultiCell($widthrecbox, 4, implode(',', $labels), 0, 'R');
				}


				// Show label
				$posx = $this->marge_gauche;
				$posy = $posy + 10;
				$pdf->SetXY($posx, $posy);
				$pdf->SetFont($default_font, 'B', $default_font_size + 4);
				$heightrecbox = $this->page_hauteur - 35;
				$pdf->MultiCell($widthrecbox, $heightrecbox, $object->label, 0, 'C', 0, 1, '', '', true, 0, false, true, $heightrecbox, 'M', true);


				/*
				 * Afficher le code-barres du produit
				 * Fichier de la fonction write1DBarcode C:\Apache24\htdocs\dolibarr\htdocs\includes\tecnickcom\tcpdf\tcpdf.php
				*/
				$style = array(
						'border' => false,
						'padding' => 'Auto',
						'vpadding' => 'Auto',
						'hpadding' => 'Auto',
						'fgcolor' => array(0,0,0),
						'bgcolor' => false,
						'text' => true,
						'label' => '',
						'font' => 'helvetica',
						'fontsize' => 6,
						'stretchtext' => 4,
						'position' => '',
						'align' => 'C',
						'stretch' => false,
						'fitwidth' => true,
						'cellfitalign' => '',
					);
					$posx = 5; // Coordonnée X du coin supérieur gauche du code barres
					$posy = 40; // Coordonnée Y du coin supérieur gauche du code barres
					$w = 84.5; // Largeur code barres 0 = automatique
					$h = 10; // Hauteur code barres 0 = automatique
					$cx = $posx + ($w / 2);
					$cy = $posy + ($h / 2);
				if (!empty($object->ref)) {
					// $pdf->StartTransform();
					// $pdf->Rotate(90, $cx, $cy); // 90 = rotation CCW de 90°
					// Dessin du code-barres (comme avant)
					$pdf->write1DBarcode($object->ref, 'C128', $posx, $posy, $w, $h, '', $style, 'N');
					// $pdf->SetXY($x, $y);
					// $pdf->MultiCell(54, 13, "", 1);
					// $pdf->StopTransform();
				}
				if (!empty($object->barcode)) {
					// $pdf->StartTransform();
					// $pdf->Rotate(90, $cx, $cy); // 90 = rotation CCW de 90°
					// Dessin du code-barres (comme avant)
					if (!empty($object->barcode)) {
						$posy = $posy-$h;
					}
					$pdf->write1DBarcode($object->barcode, 'C128', $posx, $posy, $w, $h, '', $style, 'N');
					// $pdf->SetXY($x, $y);
					// $pdf->MultiCell(54, 13, "", 1);
					// $pdf->StopTransform();
				}

				if (getDolGlobalInt('BB2A_PDF_OPTION')) {
					// Show down arrow
					$posx = $this->page_largeur-$this->marge_gauche-15;
					$posy = 35;
					$pdf->SetXY($posx, $posy);
					switch ($object->array_options["options_pdf_".$object->element]) {
						case 1: // Fléche up
							$pdf->Image(DOL_DOCUMENT_ROOT."/custom/bb2a/img/up.jpg", $posx, $posy, 15);
						break;
						case 2: // Fléche down
							$pdf->Image(DOL_DOCUMENT_ROOT."/custom/bb2a/img/down.jpg", $posx, $posy, 15);
						break;
						default:
							dol_syslog("Trigger '".$this->name."' for action '$action' launched by ".__FILE__.". id=".$object->id);
					break;
					}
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
			$this->error=$langs->trans("ErrorConstantNotDefined", "THIRD_OUTPUTDIR");
			return 0;
		}
	}
}
