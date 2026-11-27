<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Koneksi extends CI_Controller
{
    public function index()
    {
        $this->output->set_header('Cache-Control: no-store');
        if ($this->input->method() !== 'get') {
            $this->output->set_header('Allow: GET');
            $this->respond(405, array('status' => false, 'message' => 'Metode tidak diizinkan.'));
            return;
        }
        $authorization = $this->input->get_request_header('Authorization');
        if ($authorization === null && isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
            $authorization = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
        }
        if (!is_string($authorization) || !preg_match('/\ABearer (cbt_[0-9a-f]{64})\z/iD', $authorization, $matches)) {
            $this->unauthorized();
            return;
        }
        $this->load->model('system/M_token_integrasi', 'integration_token');
        try {
            $token = $this->integration_token->autentikasi(hash('sha256', $matches[1]));
        } catch (RuntimeException $e) {
            log_message('error', 'Autentikasi integrasi gagal: ' . $e->getMessage());
            $this->respond(503, array('status' => false, 'message' => 'Layanan integrasi belum tersedia.'));
            return;
        }
        if (!$token) {
            $this->unauthorized();
            return;
        }
        if ($token->izin !== 'koneksi') {
            $this->respond(403, array('status' => false, 'message' => 'Token tidak memiliki izin.'));
            return;
        }
        $this->respond(200, array('status' => true, 'message' => 'Koneksi berhasil.',
            'id_perusahaan' => (int) $token->id_perusahaan, 'izin' => $token->izin));
    }

    private function unauthorized()
    {
        $this->output->set_header('WWW-Authenticate: Bearer');
        $this->respond(401, array('status' => false, 'message' => 'Token tidak valid atau telah dicabut.'));
    }

    private function respond($status, $data)
    {
        $this->output->set_status_header($status)->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($data));
    }
}
