
CREATE TABLE llx_c_bb2a_vehicle (
    rowid     integer AUTO_INCREMENT PRIMARY KEY,
    make      varchar(255) NOT NULL,
    model     varchar(255) NOT NULL,
    active    tinyint DEFAULT 1 NOT NULL
)ENGINE=innodb;
