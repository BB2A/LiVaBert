--
-- Script run when an upgrade of Dolibarr is done. Upgrade Dolibarr version 18.0.0 to 19.0.0.
--
update llx_actioncomm set elementtype = 'identifiants@listes' where elementtype = 'identifiants';
update llx_actioncomm set elementtype = 'domiciliations@listes' where elementtype = 'domiciliations';
update llx_actioncomm set elementtype = 'logiciels@listes' where elementtype = 'logiciels';
update llx_actioncomm set elementtype = 'spareparts@listes' where elementtype = 'spareparts';