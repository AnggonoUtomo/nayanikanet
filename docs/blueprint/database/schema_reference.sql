-- HANYA REFERENSI. Migrasi menjadi acuan utama dan wajib ditulis sesuai VS yang disetujui.
CREATE TABLE operators (
  id char(26) PRIMARY KEY,
  code varchar(50) NOT NULL UNIQUE,
  name varchar(200) NOT NULL,
  status varchar(32) NOT NULL,
  timezone varchar(64) NOT NULL DEFAULT 'Asia/Jakarta',
  activated_at timestamptz NULL,
  created_at timestamptz NOT NULL,
  updated_at timestamptz NOT NULL
);

CREATE TABLE operator_memberships (
  id char(26) PRIMARY KEY,
  operator_id char(26) NOT NULL REFERENCES operators(id),
  user_id char(26) NOT NULL,
  role_key varchar(32) NOT NULL,
  status varchar(32) NOT NULL,
  UNIQUE(operator_id,user_id),
  CHECK (role_key IN ('owner','admin','cashier','network-admin'))
);

-- Tabel tenant lainnya wajib memuat operator_id dan batasan yang memastikan operator tetap sesuai.
-- Jangan jalankan file referensi ini sebagai migrasi produksi.
