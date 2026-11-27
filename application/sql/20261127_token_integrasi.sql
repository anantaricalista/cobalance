CREATE TABLE token_integrasi (
    id_token BIGINT NOT NULL AUTO_INCREMENT,
    id_perusahaan INT NOT NULL,
    nama VARCHAR(100) NOT NULL,
    token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    izin VARCHAR(50) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT 'koneksi',
    dibuat_oleh INT NOT NULL,
    dibuat_pada DATETIME NOT NULL,
    digunakan_pada DATETIME DEFAULT NULL,
    dicabut_pada DATETIME DEFAULT NULL,
    dicabut_oleh INT DEFAULT NULL,
    PRIMARY KEY (id_token),
    UNIQUE KEY uq_token_integrasi_hash (token_hash),
    KEY idx_token_integrasi_perusahaan (id_perusahaan, dicabut_pada),
    CONSTRAINT fk_token_integrasi_perusahaan FOREIGN KEY (id_perusahaan) REFERENCES perusahaan (id_perusahaan)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
