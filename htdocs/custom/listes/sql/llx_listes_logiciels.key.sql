-- Copyright (C) ---Put here your own copyright and developer email---
--
-- This program is free software: you can redistribute it and/or modify
-- it under the terms of the GNU General Public License as published by
-- the Free Software Foundation, either version 3 of the License, or
-- (at your option) any later version.
--
-- This program is distributed in the hope that it will be useful,
-- but WITHOUT ANY WARRANTY; without even the implied warranty of
-- MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
-- GNU General Public License for more details.
--
-- You should have received a copy of the GNU General Public License
-- along with this program.  If not, see http://www.gnu.org/licenses/.


-- BEGIN MODULEBUILDER INDEXES
ALTER TABLE llx_listes_logiciels ADD INDEX idx_listes_logiciels_rowid (rowid);
ALTER TABLE llx_listes_logiciels ADD INDEX idx_listes_logiciels_ref (ref);
ALTER TABLE llx_listes_logiciels ADD CONSTRAINT llx_listes_logiciels_fk_type FOREIGN KEY (fk_type) REFERENCES llx_c_type_logiciels(rowid);
ALTER TABLE llx_listes_logiciels ADD CONSTRAINT llx_listes_logiciels_fk_type_mat FOREIGN KEY (fk_type_mat) REFERENCES llx_c_type_mat(rowid);
ALTER TABLE llx_listes_logiciels ADD CONSTRAINT llx_listes_logiciels_label FOREIGN KEY (label) REFERENCES llx_listes_pram_logiciel(rowid);
ALTER TABLE llx_listes_logiciels ADD CONSTRAINT llx_listes_logiciels_fk_install_par FOREIGN KEY (fk_install_par) REFERENCES llx_user(rowid);
ALTER TABLE llx_listes_logiciels ADD INDEX idx_listes_logiciels_fk_soc (fk_soc);
ALTER TABLE llx_listes_logiciels ADD CONSTRAINT llx_listes_logiciels_fk_soc FOREIGN KEY (fk_soc) REFERENCES llx_societe(rowid);
ALTER TABLE llx_listes_logiciels ADD CONSTRAINT llx_listes_logiciels_fk_user_creat FOREIGN KEY (fk_user_creat) REFERENCES llx_user(rowid);
ALTER TABLE llx_listes_logiciels ADD INDEX idx_listes_logiciels_status (status);
-- END MODULEBUILDER INDEXES

--ALTER TABLE llx_listes_logiciels ADD UNIQUE INDEX uk_listes_logiciels_fieldxy(fieldx, fieldy);

--ALTER TABLE llx_listes_logiciels ADD CONSTRAINT llx_listes_logiciels_fk_field FOREIGN KEY (fk_field) REFERENCES llx_listes_myotherobject(rowid);
ALTER TABLE llx_listes_logiciels ADD INDEX idx_listes_logiciels_fk_type FOREIGN KEY (fk_type) REFERENCES llx_c_type_logiciel(rowid);

