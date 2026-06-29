CREATE TABLE llx_pointage (
    rowid integer AUTO_INCREMENT PRIMARY KEY,
    fk_user integer NOT NULL,
    date_pointage date NOT NULL,
    horaire_arrivee varchar(5),
    horaire_depart varchar(5),
    temps_travail varchar(10),
    statut varchar(2) DEFAULT ''
) ENGINE=innodb;