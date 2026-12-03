<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Beban_penjualan_jasa extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('beban_penjualan_jasa_service');
        $this->load->model('M_akun', 'akun');
    }

    public function index()
    {
        $company = $this->session->userdata('id_perusahaan');
        $query = $this->db->where('id_perusahaan', $company)->where('aktif', 1)
            ->order_by('nama_pemasok')->get('pemasok');
        if (!$query) {
            log_message('error', 'Gagal membaca pemasok untuk beban penjualan jasa.');
            show_error('Gagal membaca pemasok.', 500);
            return;
        }
        $data = array(
            'suppliers' => $query->result(),
            'expense_accounts' => $this->akun->get_display_options(array('Beban')),
            'cash_accounts' => $this->akun->get_display_options(array(), array('1100'))
        );
        $this->load->view('template/header');
        $this->load->view('beban_penjualan_jasa_view', $data);
        $this->load->view('template/footer');
    }

    public function ajax_sales()
    {
        $this->datatable_response(true);
    }

    public function ajax_history()
    {
        $this->datatable_response(false);
    }

    public function ajax_edit($id)
    {
        if ($this->input->method() !== 'get' || !is_string($id) || !ctype_digit($id) || (int) $id < 1) {
            return $this->error('ID draft tidak valid.', 400);
        }
        try {
            $draft = $this->beban_penjualan_jasa_service->draft($id);
            if (!$draft) {
                return $this->error('Draft beban tidak ditemukan.', 404);
            }
            $this->output->set_content_type('application/json')
                ->set_output(json_encode(array('status' => true, 'data' => $draft)));
        } catch (Throwable $e) {
            log_message('error', 'Gagal membaca draft beban jasa: ' . $e->getMessage());
            $this->error('Draft beban gagal dibaca. Periksa log aplikasi.', 500);
        }
    }

    public function simpan()
    {
        if (!$this->post_only()) return;
        $raw = $this->input->post('data');
        $data = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE) {
            return $this->error('Data beban jasa tidak valid.', 400);
        }
        $id = $this->input->post('id');
        $tanggal = $this->input->post('tanggal');
        $this->perform(function () use ($id, $tanggal, $data) {
            $this->beban_penjualan_jasa_service->simpan($id, $tanggal, $data);
        });
    }

    public function posting()
    {
        if (!$this->post_only()) return;
        $id = $this->input->post('id');
        $this->perform(function () use ($id) {
            $this->beban_penjualan_jasa_service->posting($id);
        });
    }

    public function batalkan()
    {
        if (!$this->post_only()) return;
        $id = $this->input->post('id');
        $tanggal = $this->input->post('tanggal');
        $alasan = $this->input->post('alasan');
        $this->perform(function () use ($id, $tanggal, $alasan) {
            $this->beban_penjualan_jasa_service->batalkan($id, $tanggal, $alasan);
        });
    }

    private function post_only()
    {
        if ($this->input->method() !== 'post') {
            $this->error('Metode tidak diizinkan.', 405);
            return false;
        }
        return true;
    }

    private function perform(callable $action)
    {
        try {
            $action();
            $this->output->set_content_type('application/json')
                ->set_output(json_encode(array('status' => true)));
        } catch (DomainException $e) {
            $this->error($e->getMessage(), 400);
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage(), 400);
        } catch (Throwable $e) {
            log_message('error', 'Beban penjualan jasa: ' . $e->getMessage());
            $this->error('Beban penjualan jasa gagal diproses. Periksa log aplikasi.', 500);
        }
    }

    private function datatable_response($sales)
    {
        if ($this->input->method() !== 'post') {
            return $this->error('Metode tidak diizinkan.', 405);
        }
        $search = $this->input->post('search');
        $search = is_array($search) && isset($search['value']) && is_string($search['value'])
            ? substr(trim($search['value']), 0, 200) : '';
        $orders = $this->input->post('order');
        $order = is_array($orders) && isset($orders[0]['column']) && is_scalar($orders[0]['column'])
            && ctype_digit((string) $orders[0]['column']) ? (int) $orders[0]['column'] : 0;
        $direction = is_array($orders) && isset($orders[0]['dir']) && $orders[0]['dir'] === 'asc'
            ? 'asc' : 'desc';
        $start = $this->input->post('start');
        $start = is_scalar($start) && ctype_digit((string) $start) ? min((int) $start, 100000000) : 0;
        $length = $this->input->post('length');
        $length = is_scalar($length) && preg_match('/\A-?\d+\z/', (string) $length)
            ? (int) $length : 10;
        $length = max(1, min(100, $length === -1 ? 100 : $length));
        $draw = $this->input->post('draw');
        $draw = is_scalar($draw) && ctype_digit((string) $draw) ? (int) $draw : 0;
        try {
            $result = $sales
                ? $this->beban_penjualan_jasa_service->sales_datatable($search, $order, $direction, $start, $length)
                : $this->beban_penjualan_jasa_service->expenses_datatable($search, $order, $direction, $start, $length);
            $rows = array();
            foreach ($result['rows'] as $row) {
                $rows[] = $sales ? $this->sales_row($row)
                    : $this->expense_row($row);
            }
            $this->output->set_content_type('application/json')
                ->set_output(json_encode(array(
                    'draw' => $draw,
                    'recordsTotal' => $result['total'],
                    'recordsFiltered' => $result['filtered'],
                    'data' => $rows
                )));
        } catch (Throwable $e) {
            log_message('error', 'DataTable beban penjualan jasa gagal: ' . $e->getMessage());
            $this->error('Data beban jasa gagal dimuat. Periksa log aplikasi.', 500);
        }
    }

    private function sales_row($sale)
    {
        $detail = (int) $sale->id_detail_transaksi;
        $difference = kurangi_nominal(kurangi_nominal($sale->nilai_sebelum_pajak, $sale->retur), $sale->beban);
        return array(
            '<strong>' . html_escape($sale->nomor_transaksi) . '</strong><br><span class="text-muted">'
                . html_escape(format_tanggal_indonesia($sale->tanggal)) . '</span>',
            html_escape($sale->nama_pelanggan ?: '-'),
            html_escape($sale->deskripsi) . '<br><span class="text-muted">Rincian #' . $detail . '</span>',
            'Rp ' . html_escape(format_nominal($sale->nilai_sebelum_pajak)),
            'Rp ' . html_escape(format_nominal($sale->retur)),
            'Rp ' . html_escape(format_nominal($sale->beban)),
            'Rp ' . html_escape(format_nominal($difference)),
            '<button type="button" class="btn btn-primary btn-sm expense-add" data-detail="' . $detail . '">'
                . '<i class="glyphicon glyphicon-plus" aria-hidden="true"></i> Catat beban</button>'
        );
    }

    private function expense_row($item)
    {
        $id = (int) $item->id_transaksi;
        $payment = html_escape(ucfirst($item->cara_pembayaran));
        if ($item->cara_pembayaran === 'tunai') {
            $payment .= '<br>' . html_escape(($item->kode_kas ?: '') . ' - ' . ($item->nama_kas ?: ''));
        } else {
            $payment .= '<br>' . html_escape($item->nama_pemasok ?: '-')
                . ' (jatuh tempo ' . html_escape(format_tanggal_indonesia($item->jatuh_tempo)) . ')';
        }
        $actions = '';
        if ($item->status === 'draft') {
            $actions .= '<button type="button" class="btn btn-default btn-sm expense-edit" data-id="' . $id . '">'
                . '<i class="glyphicon glyphicon-pencil" aria-hidden="true"></i> Edit</button> ';
            if ($this->can_post_transactions) {
                $actions .= '<button type="button" class="btn btn-success btn-sm expense-post" data-id="' . $id . '">Posting</button>';
            }
        } elseif ($item->status === 'diposting' && $this->can_post_transactions) {
            $actions = '<button type="button" class="btn btn-danger btn-sm expense-cancel" data-id="' . $id . '">Batalkan</button>';
        }
        return array(
            html_escape(format_tanggal_indonesia($item->tanggal)),
            html_escape($item->nomor_transaksi),
            html_escape($item->nomor_penjualan . ' - ' . $item->jasa . ' (rincian #' . $item->id_detail_asal . ')'),
            html_escape($item->rincian),
            html_escape($item->kode_akun . ' - ' . $item->nama_akun),
            $payment,
            'Rp ' . html_escape(format_nominal($item->total)),
            html_escape($item->status),
            $actions
        );
    }

    private function error($message, $status)
    {
        $this->output->set_status_header($status)->set_content_type('application/json')
            ->set_output(json_encode(array('status' => false, 'message' => $message)));
    }
}
