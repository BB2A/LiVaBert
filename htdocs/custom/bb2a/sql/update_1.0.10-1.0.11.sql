--
-- Script run to make a migration of module version 1.0.10 to module version 1.0.11
-- Rename the propal extrafield 'detaille' into 'pdf_propal_detaille' (keeps values and field configuration)
-- Note: only for upgrades of an existing installation. On a fresh install, the field is directly created as 'pdf_propal_detaille'.
--

UPDATE `llx_extrafields` SET `name` = 'pdf_propal_detaille' WHERE `name` = 'detaille' AND `elementtype` = 'propal';

ALTER TABLE `llx_propal_extrafields` CHANGE `detaille` `pdf_propal_detaille` varchar(255) NULL DEFAULT '1';
