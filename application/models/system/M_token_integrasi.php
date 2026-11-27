<?php
defined('BASEPATH') or exit('No direct script access allowed');

class M_token_integrasi extends CI_Model
{
    public function daftar()
    {
        return $this->query('SELECT t.id_token, t.id_perusahaan, t.nama, t.izin, t.dibuat_pada,
            t.digunakan_pada, t.dicabut_pada, p.nama_perusahaan
            FROM token_integrasi t JOIN perusahaan p ON p.id_perusahaan=t.id_perusahaan
            ORDER BY t.id_token DESC')->result();
    }

    public function buat($company, $name, $hash, $admin)
    {
        $result = $this->query('INSERT INTO token_integrasi
            (id_perusahaan, nama, token_hash, izin, dibuat_oleh, dibuat_pada)
            SELECT id_perusahaan, ?, ?, ?, ?, NOW() FROM perusahaan WHERE id_perusahaan=?',
            array($name, $hash, 'koneksi', $admin, $company));
        if ($this->db->affected_rows() !== 1) {
            throw new DomainException('Perusahaan tidak ditemukan.');
        }
    }

    public function cabut($id, $admin)
    {
        $this->query('UPDATE token_integrasi SET dicabut_pada=NOW(), dicabut_oleh=?
            WHERE id_token=? AND dicabut_pada IS NULL', array($admin, $id));
        if ($this->db->affected_rows() !== 1) {
            throw new DomainException('Token tidak ditemukan atau sudah dicabut.');
        }
    }

    public function autentikasi($hash)
    {
        $token = $this->query('SELECT id_token, id_perusahaan, izin FROM token_integrasi
            WHERE token_hash=? AND dicabut_pada IS NULL LIMIT 1', array($hash))->row();
        if (!$token) {
            return null;
        }
        $this->query('UPDATE token_integrasi SET digunakan_pada=NOW()
            WHERE id_token=? AND dicabut_pada IS NULL', array($token->id_token));
        return $token;
    }

    private function query($sql, $params = array())
    {
        $debug = $this->db->db_debug;
        $this->db->db_debug = false;
        try {
            $result = $this->db->query($sql, $params);
            if (!$result) {
                $error = $this->db->error();
                throw new RuntimeException('Operasi token integrasi gagal (kode ' . (int) $error['code'] . ').');
            }
            return $result;
        } finally {
            $this->db->db_debug = $debug;
        }
    }
}
