<div class="module-title">
    <h3>Beban Penjualan Jasa</h3>
</div>
<div class="module-intro">
    <p>Catat biaya langsung dari setiap penjualan jasa yang sudah diposting. Gunakan aksi pada baris untuk mengisi beban; draft dapat ditinjau sebelum diposting.</p>
    <p>Nominal dicatat tanpa rincian pajak. Gunakan koma untuk desimal, misalnya <strong>1.000,50</strong>. Beban kredit menjadi tagihan pada modul Pembayaran Utang.</p>
</div>

<div id="service-expense-message" role="alert" aria-live="polite"></div>

<h4 class="module-section-title">Penjualan jasa terposting</h4>
<p>Selisih adalah pendapatan sebelum pajak setelah retur terposting dikurangi beban langsung yang sudah diposting di modul ini; bukan laba bersih perusahaan.</p>
<div class="table-responsive">
    <table id="service-sales-table" class="table table-striped table-bordered table-hover" cellspacing="0" width="100%">
        <thead>
            <tr>
                <th>Penjualan</th>
                <th>Pelanggan</th>
                <th>Rincian jasa</th>
                <th>Pendapatan sebelum pajak</th>
                <th>Retur sebelum pajak</th>
                <th>Beban langsung terposting</th>
                <th>Selisih</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($sales as $sale): ?>
            <?php $difference = kurangi_nominal(kurangi_nominal($sale->nilai_sebelum_pajak, $sale->retur), $sale->beban); ?>
            <tr>
                <td data-order="<?= html_escape($sale->tanggal . '-' . $sale->id_transaksi) ?>">
                    <strong><?= html_escape($sale->nomor_transaksi) ?></strong><br>
                    <span class="text-muted"><?= html_escape(format_tanggal_indonesia($sale->tanggal)) ?></span>
                </td>
                <td><?= html_escape($sale->nama_pelanggan ?: '-') ?></td>
                <td>
                    <?= html_escape($sale->deskripsi) ?><br>
                    <span class="text-muted">Rincian #<?= (int) $sale->id_detail_transaksi ?></span>
                </td>
                <td data-order="<?= html_escape($sale->nilai_sebelum_pajak) ?>">Rp <?= html_escape(format_nominal($sale->nilai_sebelum_pajak)) ?></td>
                <td data-order="<?= html_escape($sale->retur) ?>">Rp <?= html_escape(format_nominal($sale->retur)) ?></td>
                <td data-order="<?= html_escape($sale->beban) ?>">Rp <?= html_escape(format_nominal($sale->beban)) ?></td>
                <td data-order="<?= html_escape($difference) ?>">Rp <?= html_escape(format_nominal($difference)) ?></td>
                <td>
                    <button type="button" class="btn btn-primary btn-sm expense-add"
                        data-detail="<?= (int) $sale->id_detail_transaksi ?>">
                        <i class="glyphicon glyphicon-plus" aria-hidden="true"></i> Catat beban
                    </button>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<h4 class="module-section-title">Riwayat beban penjualan jasa</h4>
<div class="table-responsive">
    <table id="service-expense-history" class="table table-striped table-bordered table-hover" cellspacing="0" width="100%">
        <thead>
            <tr><th>Tanggal</th><th>Nomor</th><th>Penjualan</th><th>Keterangan</th><th>Akun beban</th><th>Pembayaran</th><th>Jumlah</th><th>Status</th><th>Aksi</th></tr>
        </thead>
        <tbody>
        <?php foreach ($transactions as $item): ?>
            <tr>
                <td data-order="<?= html_escape($item->tanggal) ?>"><?= html_escape(format_tanggal_indonesia($item->tanggal)) ?></td>
                <td><?= html_escape($item->nomor_transaksi) ?></td>
                <td><?= html_escape($item->nomor_penjualan . ' - ' . $item->jasa . ' (rincian #' . $item->id_detail_asal . ')') ?></td>
                <td><?= html_escape($item->rincian) ?></td>
                <td><?= html_escape($item->kode_akun . ' - ' . $item->nama_akun) ?></td>
                <td>
                    <?= html_escape(ucfirst($item->cara_pembayaran)) ?><br>
                    <?php if ($item->cara_pembayaran === 'tunai'): ?>
                        <?= html_escape($item->kode_kas . ' - ' . $item->nama_kas) ?>
                    <?php else: ?>
                        <?= html_escape($item->nama_pemasok) ?> (jatuh tempo <?= html_escape(format_tanggal_indonesia($item->jatuh_tempo)) ?>)
                    <?php endif; ?>
                </td>
                <td data-order="<?= html_escape($item->total) ?>">Rp <?= html_escape(format_nominal($item->total)) ?></td>
                <td><?= html_escape($item->status) ?></td>
                <td>
                    <?php if ($item->status === 'draft'): ?>
                        <button type="button" class="btn btn-default btn-sm expense-edit" data-id="<?= (int) $item->id_transaksi ?>">
                            <i class="glyphicon glyphicon-pencil" aria-hidden="true"></i> Edit
                        </button>
                        <?php if ($this->can_post_transactions): ?>
                            <button type="button" class="btn btn-success btn-sm expense-post" data-id="<?= (int) $item->id_transaksi ?>">Posting</button>
                        <?php endif; ?>
                    <?php elseif ($item->status === 'diposting' && $this->can_post_transactions): ?>
                        <button type="button" class="btn btn-danger btn-sm expense-cancel" data-id="<?= (int) $item->id_transaksi ?>">Batalkan</button>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="modal fade" id="service-expense-modal" tabindex="-1" role="dialog" aria-labelledby="expense-modal-title">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form id="service-expense-form">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title" id="expense-modal-title">Beban baru</h4>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger" id="expense-modal-message" role="alert" style="display:none"></div>
                    <input type="hidden" id="expense-id">
                    <div class="row">
                        <div class="form-group col-sm-8">
                            <label for="expense-sale">Rincian jasa terjual</label>
                            <select id="expense-sale" class="form-control" required>
                                <option value="">-- Pilih jasa terjual --</option>
                                <?php foreach ($sales as $sale): ?>
                                    <option value="<?= (int) $sale->id_detail_transaksi ?>"><?= html_escape($sale->nomor_transaksi . ' - ' . format_tanggal_indonesia($sale->tanggal) . ' - ' . $sale->deskripsi . ' (rincian #' . $sale->id_detail_transaksi . ') - ' . $sale->nama_pelanggan) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group col-sm-4">
                            <label for="expense-date">Tanggal beban</label>
                            <input id="expense-date" type="date" class="form-control" required value="<?= date('Y-m-d') ?>">
                        </div>
                    </div>
                    <div class="row">
                        <div class="form-group col-sm-6">
                            <label for="expense-account">Akun beban</label>
                            <select id="expense-account" class="form-control account-search" required>
                                <option value="">-- Pilih akun beban --</option>
                                <?php foreach ($expense_accounts as $account): ?>
                                    <option value="<?= (int) $account->id_akun ?>" <?= $account->selectable ? '' : 'disabled' ?>><?= html_escape(str_repeat('- ', $account->depth) . $account->kode_akun . ' - ' . $account->nama_akun) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group col-sm-3">
                            <label for="expense-amount">Jumlah</label>
                            <input id="expense-amount" type="text" inputmode="decimal" class="form-control" autocomplete="off" required>
                        </div>
                        <div class="form-group col-sm-3">
                            <label for="expense-payment">Cara pembayaran</label>
                            <select id="expense-payment" class="form-control"><option value="tunai">Tunai</option><option value="kredit">Kredit</option></select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="form-group col-sm-6" id="expense-cash-group">
                            <label for="expense-cash">Akun kas/bank</label>
                            <select id="expense-cash" class="form-control account-search">
                                <option value="">-- Pilih akun kas/bank --</option>
                                <?php foreach ($cash_accounts as $account): ?>
                                    <option value="<?= (int) $account->id_akun ?>" <?= $account->selectable ? '' : 'disabled' ?>><?= html_escape(str_repeat('- ', $account->depth) . $account->kode_akun . ' - ' . $account->nama_akun) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group col-sm-6 expense-credit-group">
                            <label for="expense-supplier">Pemasok</label>
                            <select id="expense-supplier" class="form-control"><option value="">-- Pilih pemasok --</option>
                                <?php foreach ($suppliers as $supplier): ?>
                                    <option value="<?= (int) $supplier->id_pemasok ?>"><?= html_escape($supplier->nama_pemasok) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group col-sm-3 expense-credit-group">
                            <label for="expense-due">Jatuh tempo</label>
                            <input id="expense-due" type="date" class="form-control">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="expense-description">Keterangan biaya</label>
                        <input id="expense-description" class="form-control" maxlength="255" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-primary" type="submit" id="expense-save">Simpan draft</button>
                    <button class="btn btn-default" type="button" data-dismiss="modal">Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if ($this->can_post_transactions): ?>
<div class="modal fade" id="expense-cancel-modal" tabindex="-1" role="dialog" aria-labelledby="expense-cancel-title">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="expense-cancel-form">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title" id="expense-cancel-title">Batalkan beban penjualan jasa</h4>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="expense-cancel-id">
                    <div class="form-group">
                        <label for="expense-cancel-date">Tanggal pembatalan</label>
                        <input id="expense-cancel-date" type="date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="expense-cancel-reason">Alasan pembatalan</label>
                        <input id="expense-cancel-reason" class="form-control" maxlength="255" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-danger">Batalkan beban</button>
                    <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
$(function () {
    var transactions = <?= json_encode($transactions, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    var base = <?= json_encode(site_url('beban_penjualan_jasa')) ?>;
    var csrf = <?php if ($this->config->item('csrf_protection')): ?><?= json_encode(array('name' => $this->security->get_csrf_token_name(), 'value' => $this->security->get_csrf_hash())) ?><?php else: ?>null<?php endif; ?>;
    MoneyInput.init($('#expense-amount')[0], '');

    var tableLanguage = {
        search: 'Cari:',
        lengthMenu: 'Tampilkan _MENU_ baris',
        info: 'Menampilkan _START_–_END_ dari _TOTAL_ baris',
        infoEmpty: 'Tidak ada data',
        zeroRecords: 'Data tidak ditemukan',
        emptyTable: 'Belum ada data.',
        paginate: {first: 'Awal', last: 'Akhir', next: 'Berikutnya', previous: 'Sebelumnya'}
    };
    $('#service-sales-table').DataTable({
        order: [[0, 'desc']],
        pageLength: 10,
        autoWidth: false,
        language: tableLanguage,
        columnDefs: [{targets: 7, orderable: false, searchable: false}]
    });
    $('#service-expense-history').DataTable({
        order: [[0, 'desc']],
        pageLength: 10,
        autoWidth: false,
        language: tableLanguage,
        columnDefs: [{targets: 8, orderable: false, searchable: false}]
    });

    function paymentChanged() {
        var credit = $('#expense-payment').val() === 'kredit';
        $('#expense-cash-group').toggle(!credit);
        $('#expense-cash').prop('required', !credit).prop('disabled', credit).trigger('change.select2');
        $('.expense-credit-group').toggle(credit);
        $('#expense-supplier, #expense-due').prop('required', credit).prop('disabled', !credit);
    }

    function resetForm() {
        $('#service-expense-form')[0].reset();
        $('#expense-id').val('');
        $('#expense-modal-title').text('Beban baru');
        $('#expense-modal-message').hide().empty();
        MoneyInput.set($('#expense-amount')[0], '');
        $('#expense-sale, #expense-account, #expense-cash').val('').trigger('change.select2');
        paymentChanged();
    }

    function openNewExpense(detailId) {
        resetForm();
        if (detailId) $('#expense-sale').val(String(detailId)).trigger('change.select2');
        $('#service-expense-modal').modal('show');
    }

    function request(path, fields) {
        if (csrf) fields[csrf.name] = csrf.value;
        $('#service-expense-message').empty();
        $('#expense-save, .expense-add, .expense-edit, .expense-post, .expense-cancel').prop('disabled', true);
        $.ajax({url: base + '/' + path, type: 'POST', data: fields, dataType: 'json'})
            .done(function () { location.href = base; })
            .fail(function (xhr) {
                var message = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Permintaan gagal.';
                if ($('#service-expense-modal').hasClass('in')) {
                    $('#expense-modal-message').text(message).show();
                } else {
                    $('#service-expense-message').empty().append($('<div class="alert alert-danger">').text(message));
                    window.scrollTo(0, 0);
                }
                $('#expense-save, .expense-add, .expense-edit, .expense-post, .expense-cancel').prop('disabled', false);
            });
    }

    $('#expense-payment').on('change', paymentChanged);
    paymentChanged();
    $('#service-sales-table').on('click', '.expense-add', function () {
        openNewExpense($(this).data('detail'));
    });
    $('#service-expense-form').on('submit', function (event) {
        event.preventDefault();
        request('simpan', {id: $('#expense-id').val(), tanggal: $('#expense-date').val(), data: JSON.stringify({
            id_detail_asal: $('#expense-sale').val(), id_akun: $('#expense-account').val(),
            jumlah: MoneyInput.value($('#expense-amount')[0]), cara_pembayaran: $('#expense-payment').val(),
            id_akun_kas: $('#expense-cash').val(), id_pemasok: $('#expense-supplier').val(),
            jatuh_tempo: $('#expense-due').val(), deskripsi: $('#expense-description').val()
        })});
    });
    $('#service-expense-history').on('click', '.expense-edit', function () {
        var id = String($(this).data('id'));
        var item = transactions.find(function (row) { return String(row.id_transaksi) === id; });
        if (!item) return;
        resetForm();
        $('#expense-id').val(id);
        $('#expense-modal-title').text('Edit draft ' + item.nomor_transaksi);
        $('#expense-sale').val(String(item.id_detail_asal)).trigger('change.select2');
        $('#expense-date').val(item.tanggal);
        $('#expense-account').val(String(item.id_akun)).trigger('change.select2');
        MoneyInput.set($('#expense-amount')[0], item.total);
        $('#expense-payment').val(item.cara_pembayaran);
        $('#expense-cash').val(item.id_akun_kas == null ? '' : String(item.id_akun_kas)).trigger('change.select2');
        $('#expense-supplier').val(item.id_pemasok == null ? '' : String(item.id_pemasok));
        $('#expense-due').val(item.jatuh_tempo || '');
        $('#expense-description').val(item.rincian);
        paymentChanged();
        $('#service-expense-modal').modal('show');
    });
    $('#service-expense-history').on('click', '.expense-post', function () {
        if (confirm('Posting beban jasa ini?')) request('posting', {id: $(this).data('id')});
    });
    $('#service-expense-history').on('click', '.expense-cancel', function () {
        $('#expense-cancel-id').val($(this).data('id'));
        $('#expense-cancel-modal').modal('show');
    });
    $('#expense-cancel-form').on('submit', function (event) {
        event.preventDefault();
        if (confirm('Batalkan beban jasa ini dan buat jurnal pembalik?')) {
            request('batalkan', {id: $('#expense-cancel-id').val(), tanggal: $('#expense-cancel-date').val(), alasan: $('#expense-cancel-reason').val()});
        }
    });
    $('#service-expense-modal').on('hidden.bs.modal', resetForm);
});
</script>
