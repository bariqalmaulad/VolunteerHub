-- Skema VolunteerHub sesuai ERD pada SRS 4.14. Dapat diimpor lewat phpMyAdmin (MySQL/MariaDB).
-- Tidak ada tabel Notifikasi: pemberitahuan status memakai atribut status pada tiap tabel (SRS 1.4).

CREATE TABLE IF NOT EXISTS `user` (
  user_id        INT AUTO_INCREMENT PRIMARY KEY,
  nama           VARCHAR(120) NOT NULL,
  email          VARCHAR(160) NOT NULL UNIQUE,
  password_hash  VARCHAR(255) NOT NULL,
  role           VARCHAR(12)  NOT NULL,              -- volunteer / organisasi / admin
  created_at     DATETIME     NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS volunteer (
  user_id   INT PRIMARY KEY,
  domisili  VARCHAR(120) NOT NULL DEFAULT '',
  skill     VARCHAR(255) NOT NULL DEFAULT '',
  minat     VARCHAR(255) NOT NULL DEFAULT '',
  bio       TEXT,
  FOREIGN KEY (user_id) REFERENCES `user`(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS organisasi (
  user_id            INT PRIMARY KEY,
  nama_organisasi    VARCHAR(160) NOT NULL,
  deskripsi          TEXT,
  alamat             VARCHAR(255) NOT NULL DEFAULT '',
  status_verifikasi  VARCHAR(16)  NOT NULL DEFAULT 'Menunggu',   -- Menunggu / Terverifikasi / Ditolak
  alasan_penolakan   VARCHAR(255) NOT NULL DEFAULT '',            -- alasan admin saat menolak (SRS 4.7)
  FOREIGN KEY (user_id) REFERENCES `user`(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS kegiatan (
  kegiatan_id           INT AUTO_INCREMENT PRIMARY KEY,
  organisasi_id         INT NOT NULL,
  nama_kegiatan         VARCHAR(200) NOT NULL,
  kategori              VARCHAR(40)  NOT NULL,
  lokasi                VARCHAR(200) NOT NULL,
  tanggal               DATETIME     NOT NULL,        -- waktu mulai
  durasi_jam            INT NOT NULL,
  kuota                 INT NOT NULL,
  deadline_pendaftaran  DATETIME     NOT NULL,
  persyaratan           VARCHAR(255) NOT NULL DEFAULT '',
  deskripsi             TEXT,
  kode_qr               VARCHAR(40)  NOT NULL UNIQUE,
  status                VARCHAR(20)  NOT NULL DEFAULT 'Menunggu Moderasi',  -- Menunggu Moderasi / Dipublikasikan / Ditolak / Nonaktif / Selesai
  alasan_moderasi       VARCHAR(255) NOT NULL DEFAULT '',                    -- alasan admin saat menolak/menonaktifkan (SRS 4.11)
  FOREIGN KEY (organisasi_id) REFERENCES organisasi(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS pendaftaran (
  pendaftaran_id  INT AUTO_INCREMENT PRIMARY KEY,
  volunteer_id    INT NOT NULL,
  kegiatan_id     INT NOT NULL,
  tanggal_daftar  DATETIME NOT NULL,
  status          VARCHAR(20) NOT NULL DEFAULT 'Menunggu Verifikasi',  -- Menunggu Verifikasi / Diterima / Ditolak
  UNIQUE (volunteer_id, kegiatan_id),
  FOREIGN KEY (volunteer_id) REFERENCES volunteer(user_id) ON DELETE CASCADE,
  FOREIGN KEY (kegiatan_id)  REFERENCES kegiatan(kegiatan_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS absensi (
  absensi_id        INT AUTO_INCREMENT PRIMARY KEY,
  pendaftaran_id    INT NOT NULL UNIQUE,
  waktu_check_in    DATETIME NOT NULL,
  status_kehadiran  VARCHAR(12) NOT NULL DEFAULT 'Hadir',
  FOREIGN KEY (pendaftaran_id) REFERENCES pendaftaran(pendaftaran_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sertifikat (
  sertifikat_id     INT AUTO_INCREMENT PRIMARY KEY,
  pendaftaran_id    INT NOT NULL UNIQUE,
  nomor_sertifikat  VARCHAR(40) NOT NULL UNIQUE,
  tanggal_terbit    DATETIME NOT NULL,
  FOREIGN KEY (pendaftaran_id) REFERENCES pendaftaran(pendaftaran_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS riwayat_kontribusi (
  volunteer_id       INT PRIMARY KEY,
  jumlah_kegiatan    INT NOT NULL DEFAULT 0,
  total_jam          INT NOT NULL DEFAULT 0,
  jumlah_sertifikat  INT NOT NULL DEFAULT 0,
  FOREIGN KEY (volunteer_id) REFERENCES volunteer(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
