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
ALTER TABLE llx_listes_identifiants ADD INDEX idx_listes_identifiants_rowid (rowid);
ALTER TABLE llx_listes_identifiants ADD INDEX idx_listes_identifiants_ref (ref);
ALTER TABLE llx_listes_identifiants ADD CONSTRAINT llx_listes_identifiants_fk_type FOREIGN KEY (fk_type) REFERENCES llx_c_listes_identifiants(rowid);
ALTER TABLE llx_listes_identifiants ADD CONSTRAINT llx_listes_identifiants_fk_type_mat FOREIGN KEY (fk_type_mat) REFERENCES llx_c_listes_materiels(rowid);
ALTER TABLE llx_listes_identifiants ADD INDEX idx_listes_identifiants_fk_soc (fk_soc);
ALTER TABLE llx_listes_identifiants ADD CONSTRAINT llx_listes_identifiants_fk_user_creat FOREIGN KEY (fk_user_creat) REFERENCES llx_user(rowid);
ALTER TABLE llx_listes_identifiants ADD INDEX idx_listes_identifiants_status (status);
ALTER TABLE llx_listes_identifiants ADD INDEX idx_listes_identifiants_entity (entity);
-- END MODULEBUILDER INDEXES

--ALTER TABLE llx_listes_identifiants ADD UNIQUE INDEX uk_listes_identifiants_fieldxy(fieldx, fieldy);

--ALTER TABLE llx_listes_identifiants ADD CONSTRAINT llx_listes_identifiants_fk_field FOREIGN KEY (fk_field) REFERENCES llx_listes_myotherobject(rowid);



