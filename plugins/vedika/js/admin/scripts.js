/* Shared action modal for all Vedika list pages. */
(function ($) {
  'use strict';

  if (!$) return;

  // Surface the backend billing lock instead of showing a generic AJAX error.
  $(document).on('ajaxError.billingLock', function (event, xhr) {
    if (xhr.status !== 409) return;
    var response = xhr.responseJSON;
    if (!response && xhr.responseText) {
      try { response = JSON.parse(xhr.responseText); } catch (ignore) { return; }
    }
    if (response && response.billing_locked) bootbox.alert(response.message);
  });

  var configs = [
    { kind: 'ralan', modal: '#tindakanRalanModal', trigger: '.js-tindakan-ralan', prefix: 'rr', searchUrl: 'tindakanlayananralan', saveUrl: 'savetindakanralan', tablePrefix: 'rawat_jl' },
    { kind: 'ranap', modal: '#tindakanRanapModal', trigger: '.js-tindakan-ranap', prefix: 'tr', searchUrl: 'tindakanlayanan', saveUrl: 'savetindakanranap', tablePrefix: 'rawat_inap' }
  ];

  var esc = function (value) {
    return $('<div>').text(value == null ? '' : value).html();
  };

  var formatNoRawat = function (value) {
    value = String(value || '');
    return /^\d{14}$/.test(value) ? value.substr(0, 4) + '/' + value.substr(4, 2) + '/' + value.substr(6, 2) + '/' + value.substr(8, 6) : value;
  };

  var modalHtml = function (c) {
    var p = c.prefix;
    var provider = c.tablePrefix;
    return '<div class="modal-header"><button class="close" data-dismiss="modal">&times;</button>' +
      '<h4 class="modal-title">Tambah Tindakan ' + (c.kind === 'ralan' ? 'Rawat Jalan' : 'Rawat Inap') + '</h4></div>' +
      '<div class="modal-body"><div class="alert alert-info vedika-shared-patient" role="status"></div>' +
      '<div class="row"><div class="col-sm-6"><label>Tanggal</label><input id="' + p + 'Tanggal" class="form-control" type="text"></div>' +
      '<div class="col-sm-6"><label>Jam</label><input id="' + p + 'Jam" class="form-control" type="text"></div></div>' +
      '<div class="form-group"><label>Cari tindakan</label><input id="' + p + 'Cari" class="form-control" placeholder="Ketik nama tindakan"><div id="' + p + 'Hasil"></div></div>' +
      '<div class="panel panel-default"><div class="panel-heading"><strong>Tindakan yang dipilih</strong></div><div class="panel-body" id="' + p + 'Dipilih"><div class="text-muted">Belum ada tindakan yang dipilih.</div></div></div>' +
      '<div class="form-group vedika-shared-provider-fields" style="display:none"><label>Jenis Provider</label><select id="' + p + 'Provider" class="form-control"><option value="">Pilih provider</option>' +
      '<option value="' + provider + '_dr">Dokter</option><option value="' + provider + '_pr">Perawat</option><option value="' + provider + '_drpr">Dokter &amp; Perawat</option></select></div>' +
      '<div class="row vedika-shared-provider-fields" style="display:none"><div class="col-sm-6" id="' + p + 'DokterGroup" style="display:none"><label>Nama Dokter</label><input id="' + p + 'Dokter" class="form-control" placeholder="Cari nama dokter"><input type="hidden" id="' + p + 'DokterCode"><div class="vedika-provider-results"></div></div>' +
      '<div class="col-sm-6" id="' + p + 'PerawatGroup" style="display:none"><label>Nama Perawat</label><input id="' + p + 'Nip" class="form-control" placeholder="Cari nama perawat"><input type="hidden" id="' + p + 'NipCode"><div class="vedika-provider-results"></div></div></div>' +
      '<button id="' + p + 'Simpan" type="button" class="btn btn-primary m-t-md">Simpan Tindakan</button><div id="' + p + 'Msg" class="m-t-md"></div>' +
      '<div class="panel panel-default m-t-md"><div class="panel-heading"><button type="button" class="btn btn-link btn-block text-left" data-toggle="collapse" data-target="#' + p + 'TersimpanWrap" aria-expanded="false"><strong>Tindakan yang sudah tersimpan</strong> <span class="caret pull-right"></span></button></div><div id="' + p + 'TersimpanWrap" class="panel-collapse collapse"><div class="panel-body" id="' + p + 'Tersimpan"><div class="text-muted">Belum ada tindakan tersimpan.</div></div></div></div></div>';
  };

  var initCppt = function () {
    var $modal = $('#cpptModal');
    if (!$modal.length) return;
    var base = mlite.url + '/' + mlite.admin + '/vedika/';
    var escText = esc;
    var render = function (noRawat) {
      var url = base + 'cppt/Ranap/' + encodeURIComponent(noRawat) + '?t=' + encodeURIComponent(mlite.token);
      $('#cpptBody').html('<div class="text-center"><i class="fa fa-spinner fa-spin"></i> Memuat CPPT...</div>');
      $.getJSON(url, function (response) {
        if (!response.ok) { $('#cpptBody').html('<div class="alert alert-danger">' + escText(response.message || 'Gagal memuat CPPT') + '</div>'); return; }
        var html = '<div class="table-responsive"><table class="table table-bordered table-condensed"><thead><tr><th style="width:155px">Tanggal / Jam</th><th style="width:180px">Pembuat</th><th style="width:235px">Pemeriksaan</th><th>SOAP</th><th style="width:260px">Instruksi</th><th style="width:85px">Aksi</th></tr></thead><tbody>';
        $.each(response.data || [], function (i, row) {
          html += '<tr data-tgl-perawatan="' + escText(row.tgl_perawatan) + '" data-jam-rawat="' + escText(row.jam_rawat) + '"><td>' + escText(row.tgl_perawatan) + '<br>' + escText(row.jam_rawat) + '</td><td>' + escText(row.nama || row.nik) + '</td><td>' +
            '<table class="table table-condensed table-bordered" style="margin:0"><tbody>' +
            '<tr><th>Suhu</th><td><input class="form-control input-sm cppt-shared-field" data-field="suhu_tubuh" value="' + escText(row.suhu_tubuh) + '"></td></tr>' +
            '<tr><th>Tensi</th><td><input class="form-control input-sm cppt-shared-field" data-field="tensi" value="' + escText(row.tensi) + '"></td></tr>' +
            '<tr><th>Nadi</th><td><input class="form-control input-sm cppt-shared-field" data-field="nadi" value="' + escText(row.nadi) + '"></td></tr>' +
            '<tr><th>Respirasi</th><td><input class="form-control input-sm cppt-shared-field" data-field="respirasi" value="' + escText(row.respirasi) + '"></td></tr>' +
            '</tbody></table></td><td>' +
            '<div><b>S:</b><textarea class="form-control input-sm cppt-shared-field" data-field="keluhan">' + escText(row.keluhan) + '</textarea></div>' +
            '<div><b>O:</b><textarea class="form-control input-sm cppt-shared-field" data-field="pemeriksaan">' + escText(row.pemeriksaan) + '</textarea></div>' +
            '<div><b>A:</b><textarea class="form-control input-sm cppt-shared-field" data-field="penilaian">' + escText(row.penilaian) + '</textarea></div>' +
            '<div><b>P:</b><textarea class="form-control input-sm cppt-shared-field" data-field="rtl">' + escText(row.rtl) + '</textarea></div></td><td>' +
            '<table class="table table-condensed table-bordered" style="margin:0"><tbody><tr><th>Instruksi</th></tr><tr><td><textarea class="form-control input-sm cppt-shared-field" data-field="instruksi">' + escText(row.instruksi) + '</textarea></td></tr></tbody></table></td>' +
            '<td><button type="button" class="btn btn-primary btn-xs cppt-shared-save">Simpan</button><div class="cppt-shared-save-msg small"></div></td></tr>';
        });
        html += '</tbody></table></div>';
        $('#cpptBody').html(html + ((response.data || []).length ? '' : '<div class="alert alert-info">Belum ada CPPT.</div>'));
      }).fail(function () { $('#cpptBody').html('<div class="alert alert-danger">Gagal menghubungi server CPPT.</div>'); });
    };

    // Remove the page-specific CPPT handlers; this controller is shared by all three pages.
    $(document).off('.cppt', '.js-cppt').off('.saveCppt', '.js-save-cppt');
    $modal.off('.cppt');
    $(document).off('click.vedikaSharedCppt', '.js-cppt').on('click.vedikaSharedCppt', '.js-cppt', function (event) {
      event.preventDefault();
      event.stopImmediatePropagation();
      var noRawat = $(this).attr('data-no-rawat') || '';
      $modal.data('no-rawat', noRawat).modal('show');
      render(noRawat);
    });
    $modal.off('click.vedikaSharedCppt', '.cppt-shared-save').on('click.vedikaSharedCppt', '.cppt-shared-save', function () {
      var $button = $(this), $row = $button.closest('tr'), payload = {
        no_rawat: $modal.data('no-rawat'),
        tgl_perawatan: $row.attr('data-tgl-perawatan'),
        jam_rawat: $row.attr('data-jam-rawat')
      };
      $row.find('.cppt-shared-field').each(function () { payload[$(this).attr('data-field')] = $(this).val(); });
      $button.prop('disabled', true);
      $.post(base + 'updatecppt?t=' + encodeURIComponent(mlite.token), payload, function (response) {
        var ok = response && (response.ok === true || response.ok === 'true');
        $row.find('.cppt-shared-save-msg').text(ok ? 'Tersimpan' : (response.message || 'Gagal menyimpan')).toggleClass('text-success', ok).toggleClass('text-danger', !ok);
      }, 'json').fail(function () { $row.find('.cppt-shared-save-msg').text('Gagal menyimpan').addClass('text-danger'); }).always(function () { $button.prop('disabled', false); });
    });
  };

  var shared = function () {
    var base = mlite.url + '/' + mlite.admin + '/vedika/';
    $.each(configs, function (_, c) {
      var $modal = $(c.modal);
      if (!$modal.length) return;
      // Remove the legacy page-specific handlers before installing the shared controller.
      // This prevents duplicate search/provider results when the old inline script is still present.
      $modal.off('.vedikaAction');
      $(document).off('.vedikaEarly', c.trigger).off('.vedikaAction', c.trigger)
        .off('.vedikaAction', '#' + c.prefix + 'Cari')
        .off('.vedikaAction', '#' + c.prefix + 'Provider')
        .off('.vedikaAction', '#' + c.prefix + 'Dokter')
        .off('.vedikaAction', '#' + c.prefix + 'Nip')
        .off('.vedikaAction', '#' + c.prefix + 'Simpan');
      $modal.find('.modal-content').html(modalHtml(c));
      var p = c.prefix;
      var $search = $('#' + p + 'Cari'), $provider = $('#' + p + 'Provider');
      var $doctor = $('#' + p + 'Dokter'), $nurse = $('#' + p + 'Nip');
      var $providerFields = $modal.find('.vedika-shared-provider-fields');
      var shownEvent = 'shown' + '.bs.modal';

      $(document).off('click.vedikaAction', c.trigger).off('click.vedikaShared', c.trigger)
        .on('click.vedikaShared', c.trigger, function (event) {
          event.preventDefault();
          var $trigger = $(this), noRawat = $trigger.attr('data-no-rawat') || '';
          $modal.data({ noRawat: noRawat, items: [] });
          $modal.find('.vedika-shared-patient').html('<strong>Pasien:</strong> ' + esc($trigger.closest('tr').find('table tr').filter(function () { return $.trim($(this).children('td:first').text()).indexOf('Nama Pasien') === 0; }).children('td').eq(1).text().replace(/^:\s*/, '')) + ' &nbsp; <strong>No. Rawat:</strong> ' + esc(formatNoRawat(noRawat)));
          $('#' + p + 'Tanggal').val(moment().format('YYYY-MM-DD'));
          $('#' + p + 'Jam').val(moment().format('HH:mm:ss'));
          $search.val('').trigger('change'); $('#' + p + 'Hasil').empty(); $provider.val('');
          $doctor.val(''); $nurse.val(''); $('#' + p + 'DokterCode,#' + p + 'NipCode').val('');
          $('#' + p + 'DokterGroup,#' + p + 'PerawatGroup').hide(); $providerFields.hide(); $('#' + p + 'Msg').empty();
          renderSelected(c); loadSaved(c); $modal.modal('show');
        });

      $modal.off('shown.vedikaShared').on('shown.vedikaShared', function () {
        if ($.fn.datetimepicker && !$('#' + p + 'Jam').data('DateTimePicker')) $('#' + p + 'Jam').datetimepicker({ format: 'HH:mm:ss', useCurrent: false, showClear: true, showClose: true });
      });

      function renderSelected(config) {
        var list = $modal.data('items') || [], html = '';
        if (!list.length) { $('#' + p + 'Dipilih').html('<div class="text-muted">Belum ada tindakan yang dipilih.</div>'); $providerFields.hide(); return; }
        $.each(list, function (i, x) { html += '<div class="well well-sm" style="margin:4px 0"><strong>' + esc(x.nama) + '</strong> <small>(' + esc(x.kode) + ' | Rp. ' + esc(x.tarif) + ')</small><button type="button" class="close vedika-shared-remove" data-index="' + i + '">&times;</button></div>'; });
        $('#' + p + 'Dipilih').html(html); $providerFields.show().css('display', '');
      }

      function loadSaved(config) {
        $.post(base + 'tindakanriwayat?t=' + encodeURIComponent(mlite.token), { no_rawat: $modal.data('noRawat'), jenis: config.kind }, function (response) {
          var rows = response.data || [], html = '';
          if (!rows.length) { $('#' + p + 'Tersimpan').html('<div class="text-muted">Belum ada tindakan tersimpan.</div>'); return; }
          $.each(rows, function (i, row) {
            html += '<div class="well well-sm vedika-saved-item" style="margin:4px 0"><strong>' + esc(row.nm_perawatan) + '</strong><br><small>' + esc(row.tgl_perawatan + ' ' + row.jam_rawat + ' | ' + row.provider_nama + ' | Rp. ' + row.biaya_rawat) + '</small>' +
              '<button type="button" class="btn btn-xs btn-danger pull-right vedika-shared-delete"' +
              ' data-no-rawat="' + esc(row.no_rawat) + '" data-provider="' + esc(row.provider) + '"' +
              ' data-kd-jenis-prw="' + esc(row.kd_jenis_prw) + '" data-tgl-perawatan="' + esc(row.tgl_perawatan) + '"' +
              ' data-jam-rawat="' + esc(row.jam_rawat) + '" data-kd-dokter="' + esc(row.kd_dokter) + '" data-nip="' + esc(row.nip) + '"' +
              ' data-nm-perawatan="' + esc(row.nm_perawatan) + '"><i class="fa fa-trash"></i> Hapus</button></div>';
          });
          $('#' + p + 'Tersimpan').html(html);
        }, 'json');
      }

      $search.off('keyup.vedikaShared').on('keyup.vedikaShared', function () {
        var query = $.trim(this.value); if (query.length < 2) { $('#' + p + 'Hasil').empty(); return; }
        $.post(base + c.searchUrl + '?t=' + encodeURIComponent(mlite.token), { query: query }, function (response) {
          var html = '<div class="panel panel-default" style="margin-top:4px"><table class="table table-condensed table-hover" style="margin:0"><thead><tr><th>ID Tindakan</th><th>Nama Tindakan</th><th>Tarif</th></tr></thead><tbody>';
          $.each(response.data || [], function (i, x) { html += '<tr class="vedika-shared-action" tabindex="0" data-kode="' + esc(x.kd_jenis_prw) + '" data-nama="' + esc(x.nm_perawatan) + '" data-tarif="' + esc(x.total_byrdrpr || 0) + '"><td>' + esc(x.kd_jenis_prw) + '</td><td>' + esc(x.nm_perawatan) + '</td><td>Rp. ' + esc(x.total_byrdrpr || 0) + '</td></tr>'; });
          $('#' + p + 'Hasil').html(html + '</tbody></table></div>');
        }, 'json');
      });

      $modal.off('click.vedikaShared', '.vedika-shared-action').on('click.vedikaShared', '.vedika-shared-action', function () {
        var list = $modal.data('items') || [], item = { kode: $(this).data('kode'), nama: $(this).data('nama'), tarif: $(this).data('tarif') };
        if (!list.some(function (x) { return x.kode === item.kode; })) list.push(item);
        $modal.data('items', list); renderSelected(c); $search.val('').focus(); $('#' + p + 'Hasil').empty();
      });
      $modal.off('click.vedikaShared', '.vedika-shared-remove').on('click.vedikaShared', '.vedika-shared-remove', function () { var list = $modal.data('items') || []; list.splice(parseInt($(this).data('index'), 10), 1); $modal.data('items', list); renderSelected(c); });
      $modal.off('change.vedikaShared', '#' + p + 'Provider').on('change.vedikaShared', '#' + p + 'Provider', function () { var value = this.value, doctor = value === c.tablePrefix + '_dr' || value === c.tablePrefix + '_drpr', nurse = value === c.tablePrefix + '_pr' || value === c.tablePrefix + '_drpr'; $('#' + p + 'DokterGroup').toggle(doctor); $('#' + p + 'PerawatGroup').toggle(nurse); if (!doctor) $doctor.val(''); if (!nurse) $nurse.val(''); });

      function providerSearch($input, type) {
        var inputSelector = '#' + p + (type === 'doctor' ? 'Dokter' : 'Nip');
        $modal.off('keyup.vedikaShared', inputSelector).on('keyup.vedikaShared', inputSelector, function () {
          var $current = $(this), query = $.trim($current.val()), $box = $current.closest('.col-sm-6').find('.vedika-provider-results');
          $box.empty();
          if (query.length < 2) return;
          $.post(base + 'tindakanprovider?t=' + encodeURIComponent(mlite.token), { query: query }, function (response) {
            var list = type === 'doctor' ? (response.dokter || []) : (response.petugas || []);
            $.each(list, function (i, row) {
              var code = type === 'doctor' ? row.kd_dokter : row.nip, name = type === 'doctor' ? row.nm_dokter : row.nama;
              $('<button type="button" class="btn btn-default btn-block text-left"></button>').text(name).attr('data-code', code).appendTo($box);
            });
          }, 'json');
        });
        $modal.off('click.vedikaShared', inputSelector + ' ~ .vedika-provider-results button').on('click.vedikaShared', inputSelector + ' ~ .vedika-provider-results button', function () {
          var $current = $(this).closest('.col-sm-6').find(inputSelector);
          $current.val($(this).text());
          $('#' + p + (type === 'doctor' ? 'DokterCode' : 'NipCode')).val($(this).attr('data-code'));
          $(this).closest('.vedika-provider-results').empty();
        });
      }
      providerSearch($doctor, 'doctor'); providerSearch($nurse, 'nurse');

      $modal.off('click.vedikaShared', '.vedika-shared-delete').on('click.vedikaShared', '.vedika-shared-delete', function (event) {
        event.preventDefault();
        var $button = $(this), row = {
          no_rawat: $button.attr('data-no-rawat') || '', provider: $button.attr('data-provider') || '',
          kd_jenis_prw: $button.attr('data-kd-jenis-prw') || '', tgl_perawatan: $button.attr('data-tgl-perawatan') || '',
          jam_rawat: $button.attr('data-jam-rawat') || '', kd_dokter: $button.attr('data-kd-dokter') || '', nip: $button.attr('data-nip') || '',
          nm_perawatan: $button.attr('data-nm-perawatan') || ''
        };
        var remove = function () { $.post(base + 'hapustindakan?t=' + encodeURIComponent(mlite.token), row, function (response) { if (response && response.ok && response.deleted) { loadSaved(c); } else { $('#' + p + 'Msg').html('<div class="alert alert-warning">Tindakan tidak ditemukan atau sudah dihapus.</div>'); } }, 'json').fail(function () { $('#' + p + 'Msg').html('<div class="alert alert-danger">Gagal menghapus tindakan.</div>'); }); };
        if (window.bootbox) bootbox.confirm('Hapus tindakan ' + (row.nm_perawatan || '') + '?', function (ok) { if (ok) remove(); }); else if (window.confirm('Hapus tindakan ini?')) remove();
      });

      $('#' + p + 'Simpan').off('click.vedikaShared').on('click.vedikaShared', function () {
        var list = $modal.data('items') || [], provider = $provider.val(), payload = { no_rawat: $modal.data('noRawat'), items: JSON.stringify(list), provider: provider, kd_dokter: $('#' + p + 'DokterCode').val() || $doctor.val(), nip: $('#' + p + 'NipCode').val() || $nurse.val(), tgl_perawatan: $('#' + p + 'Tanggal').val(), jam_rawat: $('#' + p + 'Jam').val() };
        if (!list.length || !provider) { $('#' + p + 'Msg').html('<div class="alert alert-warning">Pilih minimal satu tindakan dan provider.</div>'); return; }
        if ((provider === c.tablePrefix + '_dr' || provider === c.tablePrefix + '_drpr') && !payload.kd_dokter) { $('#' + p + 'Msg').html('<div class="alert alert-warning">Pilih nama dokter.</div>'); return; }
        if ((provider === c.tablePrefix + '_pr' || provider === c.tablePrefix + '_drpr') && !payload.nip) { $('#' + p + 'Msg').html('<div class="alert alert-warning">Pilih nama perawat.</div>'); return; }
        $.post(base + c.saveUrl + '?t=' + encodeURIComponent(mlite.token), payload, function (response) { $('#' + p + 'Msg').html(response.ok ? '<div class="alert alert-success">Tindakan berhasil disimpan.</div>' : '<div class="alert alert-danger">' + esc(response.message || 'Gagal menyimpan tindakan.') + '</div>'); if (response.ok) { $modal.data('items', []); renderSelected(c); loadSaved(c); } }, 'json');
      });
    });
  };

  $(function () { setTimeout(function () { shared(); initCppt(); }, 0); });
}(window.jQuery));

/* Shared radiology-history attachment modal for every Vedika list page. */
(function ($) {
  'use strict';
  if (!$) return;

  var modalId = 'radiologyHistoryModal';
  var $lastTrigger = $();

  function ensureModal() {
    if (!document.getElementById(modalId)) {
      $('<div>', {
        id: modalId,
        'class': 'modal fade',
        tabindex: '-1',
        role: 'dialog',
        'aria-label': 'Lampirkan riwayat radiologi'
      }).html('<div class="modal-dialog modal-lg" role="document"><div class="modal-content"></div></div>')
        .appendTo(document.body)
        .on('hidden.bs.modal', function () {
          $(this).find('.modal-content').empty();
          if ($lastTrigger.length) $lastTrigger.trigger('focus');
        });
    }
    return $('#' + modalId);
  }

  $(document).off('click.vedikaRadiologyHistory', '.js-radiology-history')
    .on('click.vedikaRadiologyHistory', '.js-radiology-history', function (event) {
      event.preventDefault();
      var $trigger = $(this);
      var $modal = ensureModal();
      var url = $trigger.attr('href');
      $lastTrigger = $trigger;
      $modal.find('.modal-content').html(
        '<div class="modal-body text-center" aria-live="polite">' +
        '<i class="fa fa-spinner fa-spin" aria-hidden="true"></i> Memuat riwayat radiologi...</div>'
      );
      $modal.modal('show');
      $modal.find('.modal-content').load(url, function (response, status) {
        if (status === 'error') {
          $(this).html(
            '<div class="modal-header"><button type="button" class="close" data-dismiss="modal">&times;</button>' +
            '<h4 class="modal-title">Riwayat Radiologi</h4></div>' +
            '<div class="modal-body"><div class="alert alert-danger">Riwayat radiologi gagal dimuat. Silakan coba kembali.</div></div>'
          );
        }
      });
    });
}(window.jQuery));

/* Shared read-only APS / informed-consent TTE viewer. */
(function ($) {
  'use strict';

  if (!$) return;

  var modalId = 'vedikaTteDocumentModal';
  var styleId = 'vedikaTteDocumentStyles';
  var $lastTrigger = $();

  function ensureUi() {
    if (!document.getElementById(styleId)) {
      $('<style>', { id: styleId }).text(
        '.js-tte-document{display:inline-block;padding:5px 8px;font-size:12px;line-height:1.25;white-space:normal;text-align:left}' +
        '.js-tte-document:focus{outline:3px solid #1f6fba;outline-offset:2px}' +
        '#'+modalId+' .modal-dialog{width:94%;max-width:1120px;margin:18px auto}' +
        '#'+modalId+' .modal-content{border:0;border-radius:12px;overflow:hidden;box-shadow:0 18px 52px rgba(20,45,75,.28)}' +
        '#'+modalId+' .vedika-tte-header{background:#1f5f9f;color:#fff;padding:17px 21px;border:0}' +
        '#'+modalId+' .vedika-tte-header .close{color:#fff;opacity:1;text-shadow:none;font-size:29px;min-width:44px;min-height:44px;margin-top:-10px}' +
        '#'+modalId+' .vedika-tte-body{background:#eef3f8;max-height:calc(100vh - 155px);overflow-y:auto;padding:18px;font-size:15px;line-height:1.55}' +
        '#'+modalId+' .vedika-tte-document{background:#fff;border:1px solid #d7e1eb;border-radius:10px;margin:0 0 18px;overflow:hidden}' +
        '#'+modalId+' .vedika-tte-document:last-child{margin-bottom:0}' +
        '#'+modalId+' .vedika-tte-document-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:18px;padding:18px 20px;border-bottom:1px solid #dfe7ef}' +
        '#'+modalId+' .vedika-tte-document-heading h3{font-size:20px;margin:9px 0 0;color:#18334f}' +
        '#'+modalId+' .vedika-tte-meta{display:grid;grid-template-columns:max-content minmax(130px,1fr);gap:4px 10px;margin:0}' +
        '#'+modalId+' .vedika-tte-meta dt,#'+modalId+' .vedika-tte-grid dt{color:#52677d;font-weight:600}' +
        '#'+modalId+' .vedika-tte-meta dd,#'+modalId+' .vedika-tte-grid dd{margin:0;color:#172f49;overflow-wrap:anywhere}' +
        '#'+modalId+' .vedika-tte-section{padding:17px 20px;border-bottom:1px solid #e1e8ef}' +
        '#'+modalId+' .vedika-tte-section h4{font-size:16px;color:#194f84;margin:0 0 13px;font-weight:700}' +
        '#'+modalId+' .vedika-tte-grid{display:grid;grid-template-columns:160px minmax(0,1fr) 160px minmax(0,1fr);gap:9px 14px;margin:0}' +
        '#'+modalId+' .vedika-tte-grid-single{grid-template-columns:160px minmax(0,1fr)}' +
        '#'+modalId+' .vedika-tte-full-label{grid-column:1}' +
        '#'+modalId+' .vedika-tte-full-value{grid-column:2/-1;white-space:pre-wrap}' +
        '#'+modalId+' .vedika-tte-clinical dd{white-space:pre-wrap}' +
        '#'+modalId+' .vedika-tte-callout{padding:13px 15px;border-radius:7px;margin-bottom:14px}' +
        '#'+modalId+' .vedika-tte-callout-warning{background:#fff7df;border-left:4px solid #d99400;color:#624600}' +
        '#'+modalId+' .vedika-tte-decision{display:flex;gap:12px;flex-wrap:wrap;align-items:center;background:#edf7ee;border:1px solid #b9ddbe;border-radius:7px;padding:12px 14px;margin-bottom:14px}' +
        '#'+modalId+' .vedika-tte-decision strong{color:#1d6728}' +
        '#'+modalId+' .vedika-tte-signature{margin:20px auto;padding:18px;width:min(420px,calc(100% - 40px));text-align:center;border:1px dashed #8ca5bd;border-radius:8px;background:#f9fbfd}' +
        '#'+modalId+' .vedika-tte-signature span,#'+modalId+' .vedika-tte-signature small{display:block;color:#5a6f84}' +
        '#'+modalId+' .vedika-tte-signature strong{display:block;font-size:18px;margin:8px 0;color:#18334f}' +
        '#'+modalId+' .modal-footer .btn{min-height:44px;min-width:96px}' +
        '@media(max-width:767px){#'+modalId+' .modal-dialog{width:100%;margin:0;min-height:100vh}#'+modalId+' .modal-content{min-height:100vh;border-radius:0}#'+modalId+' .vedika-tte-body{max-height:calc(100vh - 142px);padding:10px;font-size:16px}#'+modalId+' .vedika-tte-document-heading{display:block;padding:15px}#'+modalId+' .vedika-tte-meta{margin-top:14px}#'+modalId+' .vedika-tte-section{padding:15px}#'+modalId+' .vedika-tte-grid,#'+modalId+' .vedika-tte-grid-single{grid-template-columns:1fr}#'+modalId+' .vedika-tte-grid dt{margin-top:7px}#'+modalId+' .vedika-tte-full-label,#'+modalId+' .vedika-tte-full-value{grid-column:auto}}'
      ).appendTo(document.head);
    }

    if (!document.getElementById(modalId)) {
      $('<div>', {
        id: modalId,
        'class': 'modal fade',
        tabindex: '-1',
        role: 'dialog',
        'aria-labelledby': modalId + 'Title'
      }).html('<div class="modal-dialog" role="document"><div class="modal-content"></div></div>').appendTo(document.body)
        .on('hidden.bs.modal', function () {
          $(this).find('.modal-content').empty();
          if ($lastTrigger.length) $lastTrigger.trigger('focus');
        });
    }
    return $('#' + modalId);
  }

  $(document).off('click.vedikaTteDocument', '.js-tte-document')
    .on('click.vedikaTteDocument', '.js-tte-document', function (event) {
      event.preventDefault();
      var $trigger = $(this), $modal = ensureUi(), url = $trigger.attr('href');
      $lastTrigger = $trigger;
      $modal.find('.modal-content').html(
        '<div class="modal-header vedika-tte-header"><button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>' +
        '<h4 class="modal-title" id="' + modalId + 'Title">Dokumen TTE</h4></div>' +
        '<div class="modal-body text-center" aria-live="polite"><i class="fa fa-spinner fa-spin" aria-hidden="true"></i> Memuat dokumen...</div>'
      );
      $modal.modal('show');
      $modal.find('.modal-content').load(url + (url.indexOf('?') >= 0 ? '&' : '?') + 't=' + encodeURIComponent(mlite.token), function (response, status) {
        if (status === 'error') {
          $(this).html('<div class="modal-header vedika-tte-header"><button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button><h4 class="modal-title">Dokumen TTE</h4></div><div class="modal-body"><div class="alert alert-danger">Dokumen TTE gagal dimuat. Silakan coba kembali.</div></div>');
        }
      });
    });
}(window.jQuery));
