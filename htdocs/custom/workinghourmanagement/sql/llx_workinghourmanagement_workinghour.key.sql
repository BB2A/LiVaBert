-- Copyright (C) 2026		Anthony BERTON				<anthony.berton@bb2a.fr>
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
-- along with this program.  If not, see https://www.gnu.org/licenses/.


-- BEGIN MODULEBUILDER INDEXES
ALTER TABLE llx_workinghourmanagement_workinghour ADD INDEX idx_workinghourmanagement_workinghour_rowid (rowid);
ALTER TABLE llx_workinghourmanagement_workinghour ADD UNIQUE INDEX uk_workinghourmanagement_workinghour_ref (ref);
ALTER TABLE llx_workinghourmanagement_workinghour ADD INDEX idx_workinghourmanagement_workinghour_fk_soc (fk_soc);
ALTER TABLE llx_workinghourmanagement_workinghour ADD INDEX idx_workinghourmanagement_workinghour_fk_project (fk_project);
ALTER TABLE llx_workinghourmanagement_workinghour ADD INDEX idx_workinghourmanagement_workinghour_status (status);
-- END MODULEBUILDER INDEXES

--ALTER TABLE llx_workinghourmanagement_workinghour ADD UNIQUE INDEX uk_workinghourmanagement_workinghour_fieldxy(fieldx, fieldy);

--ALTER TABLE llx_workinghourmanagement_workinghour ADD CONSTRAINT llx_workinghourmanagement_workinghour_fk_field FOREIGN KEY (fk_field) REFERENCES llx_workinghourmanagement_myotherobject(rowid);
