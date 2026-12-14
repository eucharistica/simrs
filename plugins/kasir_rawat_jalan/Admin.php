<?php
namespace Plugins\Kasir_Rawat_Jalan;

use Systems\AdminModule;
use Systems\Lib\QueryWrapper;
use Systems\Lib\QRCode;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

class Admin extends AdminModule
{

    public function navigation()
    {
        return [
            'Kelola'   => 'manage',
        ];
    }

    public function anyManage()
    {
        $tgl_kunjungan = date('Y-m-d');
        $tgl_kunjungan_akhir = date('Y-m-d');
        $status_periksa = '';
        $status_bayar = '';
        $kd_poli = '';
        $kd_dokter = '';

        if(isset($_POST['periode_rawat_jalan'])) {
          $tgl_kunjungan = $_POST['periode_rawat_jalan'];
        }
        if(isset($_POST['periode_rawat_jalan_akhir'])) {
          $tgl_kunjungan_akhir = $_POST['periode_rawat_jalan_akhir'];
        }
        if(isset($_POST['status_periksa'])) {
          $status_periksa = $_POST['status_periksa'];
        }
        if(isset($_POST['status_bayar'])) {
          $status_bayar = $_POST['status_bayar'];
        }
        if(isset($_POST['kd_poli'])) {
          $kd_poli = $_POST['kd_poli'];
        }
        if(isset($_POST['kd_dokter'])) {
          $kd_dokter = $_POST['kd_dokter'];
        }
        $cek_vclaim = $this->db('mlite_modules')->where('dir', 'vclaim')->oneArray();
        $cek_laboratorium = $this->db('mlite_modules')->where('dir', 'laboratorium')->oneArray();
        $cek_radiologi = $this->db('mlite_modules')->where('dir', 'radiologi')->oneArray();
        $this->_Display($tgl_kunjungan, $tgl_kunjungan_akhir, $status_periksa, $status_bayar, $kd_poli, $kd_dokter);
        return $this->draw('manage.html', ['rawat_jalan' => $this->assign, 'cek_vclaim' => $cek_vclaim, 'cek_laboratorium' => $cek_laboratorium, 'cek_radiologi' => $cek_radiologi]);
    }

    public function anyDisplay()
    {
        $tgl_kunjungan = date('Y-m-d');
        $tgl_kunjungan_akhir = date('Y-m-d');
        $status_periksa = '';
        $status_bayar = '';
        $kd_poli = '';
        $kd_dokter = '';

        if(isset($_POST['periode_rawat_jalan'])) {
          $tgl_kunjungan = $_POST['periode_rawat_jalan'];
        }
        if(isset($_POST['periode_rawat_jalan_akhir'])) {
          $tgl_kunjungan_akhir = $_POST['periode_rawat_jalan_akhir'];
        }
        if(isset($_POST['status_periksa'])) {
          $status_periksa = $_POST['status_periksa'];
        }
        if(isset($_POST['status_bayar'])) {
          $status_bayar = $_POST['status_bayar'];
        }
        if(isset($_POST['kd_poli'])) {
          $kd_poli = $_POST['kd_poli'];
        }
        if(isset($_POST['kd_dokter'])) {
          $kd_dokter = $_POST['kd_dokter'];
        }
        $cek_vclaim = $this->db('mlite_modules')->where('dir', 'vclaim')->oneArray();
        $cek_laboratorium = $this->db('mlite_modules')->where('dir', 'laboratorium')->oneArray();
        $cek_radiologi = $this->db('mlite_modules')->where('dir', 'radiologi')->oneArray();
        $this->_Display($tgl_kunjungan, $tgl_kunjungan_akhir, $status_periksa, $status_bayar, $kd_poli, $kd_dokter);
        echo $this->draw('display.html', ['rawat_jalan' => $this->assign, 'cek_vclaim' => $cek_vclaim, 'cek_laboratorium' => $cek_laboratorium, 'cek_radiologi' => $cek_radiologi]);
        exit();
    }

    public function _Display($tgl_kunjungan, $tgl_kunjungan_akhir, $status_periksa='', $status_bayar='', $kd_poli='', $kd_dokter='')
    {
        $this->_addHeaderFiles();

        $this->assign['kd_billing'] = 'RJ.'.date('d.m.Y.H.i.s');
        $this->assign['poliklinik']     = $this->db('poliklinik')->where('status', '1')->toArray();
        $this->assign['dokter']         = $this->db('dokter')->where('status', '1')->toArray();
        $this->assign['penjab']       = $this->db('penjab')->where('status', '1')->toArray();
        $this->assign['no_rawat'] = '';
        $this->assign['no_reg']     = '';
        $this->assign['tgl_registrasi']= date('Y-m-d');
        $this->assign['jam_reg']= date('H:i:s');
        $this->assign['input_kasir'] = $this->settings('settings', 'input_kasir');
        $this->assign['filter'] = [
          'tanggal_awal' => $tgl_kunjungan,
          'tanggal_akhir' => $tgl_kunjungan_akhir,
          'status_periksa' => $status_periksa,
          'status_bayar' => $status_bayar,
          'kd_poli' => $kd_poli,
          'kd_dokter' => $kd_dokter
        ];

        $sql = "SELECT reg_periksa.*,
            pasien.*,
            dokter.*,
            poliklinik.*,
            penjab.*
          FROM reg_periksa, pasien, dokter, poliklinik, penjab
          WHERE reg_periksa.no_rkm_medis = pasien.no_rkm_medis
          AND reg_periksa.tgl_registrasi BETWEEN ? AND ?
          AND reg_periksa.kd_dokter = dokter.kd_dokter
          AND reg_periksa.kd_poli = poliklinik.kd_poli
          AND reg_periksa.kd_pj = penjab.kd_pj";
        $params = [$tgl_kunjungan, $tgl_kunjungan_akhir];

        if($status_periksa == 'belum') {
          $sql .= " AND reg_periksa.stts = 'Belum'";
        }
        if($status_periksa == 'selesai') {
          $sql .= " AND reg_periksa.stts = 'Sudah'";
        }
        if($status_bayar === 'Sudah Bayar' || $status_bayar === 'Belum Bayar') {
          $sql .= " AND reg_periksa.status_bayar = ?";
          $params[] = $status_bayar;
        } elseif($status_periksa == 'lunas') {
          // Kompatibilitas tombol/filter versi lama.
          $sql .= " AND reg_periksa.status_bayar = 'Sudah Bayar'";
        }
        if($kd_poli !== '') {
          $sql .= " AND reg_periksa.kd_poli = ?";
          $params[] = $kd_poli;
        }
        if($kd_dokter !== '') {
          $sql .= " AND reg_periksa.kd_dokter = ?";
          $params[] = $kd_dokter;
        }

        $stmt = $this->db()->pdo()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $this->assign['list'] = [];
        foreach ($rows as $row) {
          $get_billing = $this->db('mlite_billing')->where('no_rawat', $row['no_rawat'])->like('kd_billing', 'RJ%')->oneArray();
          if(empty($get_faktur)) {
            $row['kd_billing'] = 'RJ.'.date('d.m.Y.H.i.s');
            $row['tgl_billing'] = date('Y-m-d H:i');
          }
          $this->assign['list'][] = $row;
        }

    }

    public function postSaveDetail()
    {
      if($_POST['kat'] == 'tindakan') {
        $jns_perawatan = $this->db('jns_perawatan')->where('kd_jenis_prw', $_POST['kd_jenis_prw'])->oneArray();
        if($_POST['provider'] == 'rawat_jl_dr') {
          for ($i = 0; $i < $_POST['jml_tindakan']; $i++) {
            $this->db('rawat_jl_dr')->save([
              'no_rawat' => $_POST['no_rawat'],
              'kd_jenis_prw' => $_POST['kd_jenis_prw'],
              'kd_dokter' => $_POST['kode_provider'],
              'tgl_perawatan' => $_POST['tgl_perawatan'],
              'jam_rawat' => date('H:i:s', strtotime($_POST['jam_rawat']. ' +'.$i.'0 seconds')),
              'material' => $jns_perawatan['material'],
              'bhp' => $jns_perawatan['bhp'],
              'tarif_tindakandr' => $jns_perawatan['tarif_tindakandr'],
              'kso' => $jns_perawatan['kso'],
              'menejemen' => $jns_perawatan['menejemen'],
              'biaya_rawat' => $jns_perawatan['total_byrdr'],
              'stts_bayar' => 'Belum'
            ]);
          }
        }
        if($_POST['provider'] == 'rawat_jl_pr') {
          for ($i = 0; $i < $_POST['jml_tindakan']; $i++) {
            $this->db('rawat_jl_pr')->save([
              'no_rawat' => $_POST['no_rawat'],
              'kd_jenis_prw' => $_POST['kd_jenis_prw'],
              'nip' => $_POST['kode_provider2'],
              'tgl_perawatan' => $_POST['tgl_perawatan'],
              'jam_rawat' => date('H:i:s', strtotime($_POST['jam_rawat']. ' +'.$i.'0 seconds')),
              'material' => $jns_perawatan['material'],
              'bhp' => $jns_perawatan['bhp'],
              'tarif_tindakanpr' => $jns_perawatan['tarif_tindakanpr'],
              'kso' => $jns_perawatan['kso'],
              'menejemen' => $jns_perawatan['menejemen'],
              'biaya_rawat' => $jns_perawatan['total_byrpr'],
              'stts_bayar' => 'Belum'
            ]);
          }
        }
        if($_POST['provider'] == 'rawat_jl_drpr') {
          for ($i = 0; $i < $_POST['jml_tindakan']; $i++) {
            $this->db('rawat_jl_drpr')->save([
              'no_rawat' => $_POST['no_rawat'],
              'kd_jenis_prw' => $_POST['kd_jenis_prw'],
              'kd_dokter' => $_POST['kode_provider'],
              'nip' => $_POST['kode_provider2'],
              'tgl_perawatan' => $_POST['tgl_perawatan'],
              'jam_rawat' => date('H:i:s', strtotime($_POST['jam_rawat']. ' +'.$i.'0 seconds')),
              'material' => $jns_perawatan['material'],
              'bhp' => $jns_perawatan['bhp'],
              'tarif_tindakandr' => $jns_perawatan['tarif_tindakandr'],
              'tarif_tindakanpr' => $jns_perawatan['tarif_tindakanpr'],
              'kso' => $jns_perawatan['kso'],
              'menejemen' => $jns_perawatan['menejemen'],
              'biaya_rawat' => $jns_perawatan['total_byrdrpr'],
              'stts_bayar' => 'Belum'
            ]);
          }
        }
      }
      if($_POST['kat'] == 'obat') {

        $get_gudangbarang = $this->db('gudangbarang')->where('kode_brng', $_POST['kd_jenis_prw'])->where('kd_bangsal', $this->settings->get('farmasi.deporalan'))->oneArray();

        $this->db('gudangbarang')
          ->where('kode_brng', $_POST['kd_jenis_prw'])
          ->where('kd_bangsal', $this->settings->get('farmasi.deporalan'))
          ->update([
            'stok' => $get_gudangbarang['stok'] - $_POST['jml']
          ]);

        $this->db('riwayat_barang_medis')
          ->save([
            'kode_brng' => $_POST['kd_jenis_prw'],
            'stok_awal' => $get_gudangbarang['stok'],
            'masuk' => '0',
            'keluar' => $_POST['jml'],
            'stok_akhir' => $get_gudangbarang['stok'] - $_POST['jml'],
            'posisi' => 'Pemberian Obat',
            'tanggal' => $_POST['tgl_perawatan'],
            'jam' => $_POST['jam_rawat'],
            'petugas' => $this->core->getUserInfo('fullname', null, true),
            'kd_bangsal' => $this->settings->get('farmasi.deporalan'),
            'status' => 'Simpan',
            'no_batch' => $get_gudangbarang['no_batch'],
            'no_faktur' => $get_gudangbarang['no_faktur'],
            'keterangan' => $_POST['no_rawat'] . ' ' . $this->core->getRegPeriksaInfo('no_rkm_medis', $_POST['no_rawat']) . ' ' . $this->core->getPasienInfo('nm_pasien', $this->core->getRegPeriksaInfo('no_rkm_medis', $_POST['no_rawat']))
          ]);

        $this->db('detail_pemberian_obat')
          ->save([
            'tgl_perawatan' => $_POST['tgl_perawatan'],
            'jam' => $_POST['jam_rawat'],
            'no_rawat' => $_POST['no_rawat'],
            'kode_brng' => $_POST['kd_jenis_prw'],
            'h_beli' => $_POST['biaya'],
            'biaya_obat' => $_POST['biaya'],
            'jml' => $_POST['jml'],
            'embalase' => '0',
            'tuslah' => '0',
            'total' => $_POST['biaya'] * $_POST['jml'],
            'status' => 'Ralan',
            'kd_bangsal' => $this->settings->get('farmasi.deporalan'),
            'no_batch' => $get_gudangbarang['no_batch'],
            'no_faktur' => $get_gudangbarang['no_faktur']
          ]);

        $this->db('aturan_pakai')
          ->save([
            'tgl_perawatan' => $_POST['tgl_perawatan'],
            'jam' => $_POST['jam_rawat'],
            'no_rawat' => $_POST['no_rawat'],
            'kode_brng' => $_POST['kd_jenis_prw'],
            'aturan' => $_POST['aturan_pakai']
          ]);

      }

      if($_POST['kat'] == 'laboratorium') {
        $jns_perawatan = $this->db('jns_perawatan_lab')->where('kd_jenis_prw', $_POST['kd_jenis_prw'])->oneArray();
        $this->db('periksa_lab')
          ->save([
            'no_rawat' => $_POST['no_rawat'],
            'nip' => $_POST['kode_provider2'],
            'kd_jenis_prw' => $_POST['kd_jenis_prw'],
            'tgl_periksa' => $_POST['tgl_perawatan'],
            'jam' => $_POST['jam_rawat'],
            'dokter_perujuk' => $_POST['kode_provider'],
            'bagian_rs' => $jns_perawatan['bagian_rs'],
            'bhp' => $jns_perawatan['bhp'],
            'tarif_perujuk' => $jns_perawatan['tarif_perujuk'],
            'tarif_tindakan_dokter' => $jns_perawatan['tarif_tindakan_dokter'],
            'tarif_tindakan_petugas' => $jns_perawatan['tarif_tindakan_petugas'],
            'kso' => $jns_perawatan['kso'],
            'menejemen' => $jns_perawatan['menejemen'],
            'biaya' => $jns_perawatan['total_byr'],
            'kd_dokter' => $this->settings->get('settings.pj_laboratorium'),
            'status' => 'Ralan'
          ]);
      }

      if($_POST['kat'] == 'radiologi') {
        $jns_perawatan = $this->db('jns_perawatan_radiologi')->where('kd_jenis_prw', $_POST['kd_jenis_prw'])->oneArray();
        $this->db('periksa_radiologi')
          ->save([
            'no_rawat' => $_POST['no_rawat'],
            'nip' => $_POST['kode_provider2'],
            'kd_jenis_prw' => $_POST['kd_jenis_prw'],
            'tgl_periksa' => $_POST['tgl_perawatan'],
            'jam' => $_POST['jam_rawat'],
            'dokter_perujuk' => $_POST['kode_provider'],
            'bagian_rs' => $jns_perawatan['bagian_rs'],
            'bhp' => $jns_perawatan['bhp'],
            'tarif_perujuk' => $jns_perawatan['tarif_perujuk'],
            'tarif_tindakan_dokter' => $jns_perawatan['tarif_tindakan_dokter'],
            'tarif_tindakan_petugas' => $jns_perawatan['tarif_tindakan_petugas'],
            'kso' => $jns_perawatan['kso'],
            'menejemen' => $jns_perawatan['menejemen'],
            'biaya' => $jns_perawatan['total_byr'],
            'kd_dokter' => $this->settings->get('settings.pj_radiologi'),
            'status' => 'Ralan'
          ]);
      }

      exit();
    }

    public function postHapusDetail()
    {
      if($_POST['provider'] == 'rawat_jl_dr') {
        $this->db('rawat_jl_dr')
        ->where('no_rawat', $_POST['no_rawat'])
        ->where('kd_jenis_prw', $_POST['kd_jenis_prw'])
        ->where('tgl_perawatan', $_POST['tgl_perawatan'])
        ->where('jam_rawat', $_POST['jam_rawat'])
        ->delete();
      }
      if($_POST['provider'] == 'rawat_jl_pr') {
        $this->db('rawat_jl_pr')
        ->where('no_rawat', $_POST['no_rawat'])
        ->where('kd_jenis_prw', $_POST['kd_jenis_prw'])
        ->where('tgl_perawatan', $_POST['tgl_perawatan'])
        ->where('jam_rawat', $_POST['jam_rawat'])
        ->delete();
      }
      if($_POST['provider'] == 'rawat_jl_drpr') {
        $this->db('rawat_jl_drpr')
        ->where('no_rawat', $_POST['no_rawat'])
        ->where('kd_jenis_prw', $_POST['kd_jenis_prw'])
        ->where('tgl_perawatan', $_POST['tgl_perawatan'])
        ->where('jam_rawat', $_POST['jam_rawat'])
        ->delete();
      }
      exit();
    }

    public function postHapusLaboratorium()
    {
      $this->db('periksa_lab')
      ->where('no_rawat', $_POST['no_rawat'])
      ->where('kd_jenis_prw', $_POST['kd_jenis_prw'])
      ->where('tgl_periksa', $_POST['tgl_perawatan'])
      ->where('jam', $_POST['jam_rawat'])
      ->where('status', 'Ralan')
      ->delete();
      exit();
    }

    public function postHapusRadiologi()
    {
      $this->db('periksa_radiologi')
      ->where('no_rawat', $_POST['no_rawat'])
      ->where('kd_jenis_prw', $_POST['kd_jenis_prw'])
      ->where('tgl_periksa', $_POST['tgl_perawatan'])
      ->where('jam', $_POST['jam_rawat'])
      ->where('status', 'Ralan')
      ->delete();
      exit();
    }

    public function postHapusObat()
    {
      $get_gudangbarang = $this->db('gudangbarang')->where('kode_brng', $_POST['kode_brng'])->where('kd_bangsal', $this->settings->get('farmasi.deporalan'))->oneArray();

      $this->db('gudangbarang')
        ->where('kode_brng', $_POST['kode_brng'])
        ->where('kd_bangsal', $this->settings->get('farmasi.deporalan'))
        ->update([
          'stok' => $get_gudangbarang['stok'] + $_POST['jml']
        ]);

      $this->db('riwayat_barang_medis')
        ->save([
          'kode_brng' => $_POST['kode_brng'],
          'stok_awal' => $get_gudangbarang['stok'],
          'masuk' => $_POST['jml'],
          'keluar' => '0',
          'stok_akhir' => $get_gudangbarang['stok'] + $_POST['jml'],
          'posisi' => 'Pemberian Obat',
          'tanggal' => $_POST['tgl_peresepan'],
          'jam' => $_POST['jam_peresepan'],
          'petugas' => $this->core->getUserInfo('fullname', null, true),
          'kd_bangsal' => $this->settings->get('farmasi.deporalan'),
          'status' => 'Hapus',
          'no_batch' => $get_gudangbarang['no_batch'],
          'no_faktur' => $get_gudangbarang['no_faktur'],
          'keterangan' => $_POST['no_rawat'] . ' ' . $this->core->getRegPeriksaInfo('no_rkm_medis', $_POST['no_rawat']) . ' ' . $this->core->getPasienInfo('nm_pasien', $this->core->getRegPeriksaInfo('no_rkm_medis', $_POST['no_rawat']))
        ]);

      $this->db('detail_pemberian_obat')
        ->where('tgl_perawatan', $_POST['tgl_peresepan'])
        ->where('jam', $_POST['jam_peresepan'])
        ->where('no_rawat', $_POST['no_rawat'])
        ->where('kode_brng', $_POST['kode_brng'])
        ->where('jml', $_POST['jml'])
        ->where('status', 'Ralan')
        ->where('kd_bangsal', $this->settings->get('farmasi.deporalan'))
        ->delete();

      exit();
    }

    public function anyRincian()
    {

      $cek_laboratorium = $this->db('mlite_modules')->where('dir', 'laboratorium')->oneArray();
      $cek_radiologi = $this->db('mlite_modules')->where('dir', 'radiologi')->oneArray();

      $poliklinik = $this->db('poliklinik')
        ->join('reg_periksa', 'reg_periksa.kd_poli=poliklinik.kd_poli')
        ->where('no_rawat', $_POST['no_rawat'])
        ->oneArray();
      if($poliklinik['stts_daftar'] == 'Lama') {
        $poliklinik['registrasi'] = $poliklinik['registrasilama'];
      }

      $rows_rawat_jl_dr = $this->db('rawat_jl_dr')->where('no_rawat', $_POST['no_rawat'])->toArray();
      $rows_rawat_jl_pr = $this->db('rawat_jl_pr')->where('no_rawat', $_POST['no_rawat'])->toArray();
      $rows_rawat_jl_drpr = $this->db('rawat_jl_drpr')->where('no_rawat', $_POST['no_rawat'])->toArray();

      $jumlah_total = 0;
      $rawat_jl_dr = [];
      $rawat_jl_pr = [];
      $rawat_jl_drpr = [];
      $no_tindakan = 1;

      if($rows_rawat_jl_dr) {
        foreach ($rows_rawat_jl_dr as $row) {
          $jns_perawatan = $this->db('jns_perawatan')->where('kd_jenis_prw', $row['kd_jenis_prw'])->oneArray();
          $row['nm_perawatan'] = $jns_perawatan['nm_perawatan'];
          $jumlah_total = $jumlah_total + $row['biaya_rawat'];
          $row['provider'] = 'Dokter';
          $rawat_jl_dr[] = $row;
        }
      }

      if($rows_rawat_jl_pr) {
        foreach ($rows_rawat_jl_pr as $row) {
          $jns_perawatan = $this->db('jns_perawatan')->where('kd_jenis_prw', $row['kd_jenis_prw'])->oneArray();
          $row['nm_perawatan'] = $jns_perawatan['nm_perawatan'];
          $jumlah_total = $jumlah_total + $row['biaya_rawat'];
          $row['provider'] = 'Perawat';
          $rawat_jl_pr[] = $row;
        }
      }

      if($rows_rawat_jl_drpr) {
        foreach ($rows_rawat_jl_drpr as $row) {
          $jns_perawatan = $this->db('jns_perawatan')->where('kd_jenis_prw', $row['kd_jenis_prw'])->oneArray();
          $row['nm_perawatan'] = $jns_perawatan['nm_perawatan'];
          $jumlah_total = $jumlah_total + $row['biaya_rawat'];
          $row['provider'] = 'Dokter & Perawat';
          $rawat_jl_drpr[] = $row;
        }
      }

      $merge_tindakan = array_merge($rawat_jl_dr, $rawat_jl_pr, $rawat_jl_drpr);
      $tindakan = [];
      foreach ($merge_tindakan as $row) {
        $row['nomor'] = $no_tindakan++;
        $tindakan[] = $row;
      }

      $rows_pemberian_obat = $this->db('detail_pemberian_obat')
      ->where('detail_pemberian_obat.no_rawat', $_POST['no_rawat'])
      ->where('detail_pemberian_obat.status', 'Ralan')
      ->toArray();

      $detail_pemberian_obat = [];
      $jumlah_total_obat = 0;
      $no_obat = 1;
      foreach ($rows_pemberian_obat as $row) {
        $row['nomor'] = $no_obat++;
        $databarang = $this->db('databarang')->where('kode_brng', $row['kode_brng'])->oneArray();
        $row['nama_brng'] = $databarang['nama_brng'];
        $jumlah_total_obat += floatval($row['total']);
        $detail_pemberian_obat[] = $row;
      }

      $rows_periksa_lab = $this->db('periksa_lab')
      ->join('jns_perawatan_lab', 'jns_perawatan_lab.kd_jenis_prw=periksa_lab.kd_jenis_prw')
      ->where('no_rawat', $_POST['no_rawat'])
      ->where('periksa_lab.status', 'Ralan')
      ->toArray();

      $periksa_lab = [];
      $jumlah_total_lab = 0;
      $no_lab = 1;
      foreach ($rows_periksa_lab as $row) {
        $jumlah_total_lab += $row['biaya'];
        $row['nomor'] = $no_lab++;
        $periksa_lab[] = $row;
      }

      $rows_periksa_radiologi = $this->db('periksa_radiologi')
      ->join('jns_perawatan_radiologi', 'jns_perawatan_radiologi.kd_jenis_prw=periksa_radiologi.kd_jenis_prw')
      ->where('no_rawat', $_POST['no_rawat'])
      ->where('periksa_radiologi.status', 'Ralan')
      ->toArray();

      $periksa_radiologi = [];
      $jumlah_total_radiologi = 0;
      $no_rad = 1;
      foreach ($rows_periksa_radiologi as $row) {
        $jumlah_total_radiologi += $row['biaya'];
        $row['nomor'] = $no_rad++;
        $periksa_radiologi[] = $row;
      }

      $jumlah_total_operasi = 0;
      $operasis = $this->db('operasi')->where('no_rawat', $_POST['no_rawat'])->where('status', 'Ralan')->toArray();
      foreach ($operasis as $operasi) {
        $operasi['jumlah'] = $operasi['biayaoperator1']+$operasi['biayaoperator2']+$operasi['biayaoperator3']+$operasi['biayaasisten_operator1']+$operasi['biayaasisten_operator2']+$operasi['biayadokter_anak']+$operasi['biayaperawaat_resusitas']+$operasi['biayadokter_anestesi']+$operasi['biayaasisten_anestesi']+$operasi['biayabidan']+$operasi['biayaperawat_luar'];
        $jumlah_total_operasi += $operasi['jumlah'];
      }
      $jumlah_total_obat_operasi = 0;
      $obat_operasis = $this->db('beri_obat_operasi')->where('no_rawat', $_POST['no_rawat'])->toArray();
      foreach ($obat_operasis as $obat_operasi) {
        $obat_operasi['harga'] = $obat_operasi['hargasatuan'] * $obat_operasi['jumlah'];
        $jumlah_total_obat_operasi += $obat_operasi['harga'];
      }

      echo $this->draw('rincian.html', [
        'rawat_jl_dr' => $rawat_jl_dr,
        'rawat_jl_pr' => $rawat_jl_pr,
        'rawat_jl_drpr' => $rawat_jl_drpr,
        'tindakan' => $tindakan,
        'jumlah_total' => $jumlah_total,
        'jumlah_total_obat' => $jumlah_total_obat,
        'poliklinik' => $poliklinik,
        'biaya_registrasi' => $poliklinik['registrasi'],
        'detail_pemberian_obat' => $detail_pemberian_obat,
        'periksa_lab' => $periksa_lab,
        'jumlah_total_lab' => $jumlah_total_lab,
        'periksa_radiologi' => $periksa_radiologi,
        'jumlah_total_radiologi' => $jumlah_total_radiologi,
        'jumlah_total_operasi' => $jumlah_total_operasi,
        'jumlah_total_obat_operasi' => $jumlah_total_obat_operasi,
        'is_bpjs' => $poliklinik['kd_pj'] === 'BPJ',
        'billing_saved' => $poliklinik['status_bayar'] === 'Sudah Bayar',
        'no_rawat' => $_POST['no_rawat']
      ]);
      exit();
    }

    public function anyLayanan()
    {
      $layanan = $this->db('jns_perawatan')
        ->where('status', '1')
        ->like('nm_perawatan', '%'.$_POST['layanan'].'%')
        ->limit(10)
        ->toArray();
      echo $this->draw('layanan.html', ['layanan' => $layanan]);
      exit();
    }

    public function anyObat()
    {
      $obat = $this->db('databarang')
        ->join('gudangbarang', 'gudangbarang.kode_brng=databarang.kode_brng')
        ->where('kd_bangsal', $this->settings->get('farmasi.deporalan'))
        ->where('status', '1')
        ->like('databarang.nama_brng', '%'.$_POST['obat'].'%')
        ->limit(10)
        ->toArray();
      echo $this->draw('obat.html', ['obat' => $obat]);
      exit();
    }

    public function anyLaboratorium()
    {
      $laboratorium = $this->db('jns_perawatan_lab')
        ->where('status', '1')
        ->like('nm_perawatan', '%'.$_POST['laboratorium'].'%')
        ->limit(10)
        ->toArray();
      echo $this->draw('laboratorium.html', ['laboratorium' => $laboratorium]);
      exit();
    }

    public function anyRadiologi()
    {
      $radiologi = $this->db('jns_perawatan_radiologi')
        ->where('status', '1')
        ->like('nm_perawatan', '%'.$_POST['radiologi'].'%')
        ->limit(10)
        ->toArray();
      echo $this->draw('radiologi.html', ['radiologi' => $radiologi]);
      exit();
    }

    public function postAturanPakai()
    {

      if(isset($_POST["query"])){
        $output = '';
        $key = "%".$_POST["query"]."%";
        $rows = $this->db('master_aturan_pakai')->like('aturan', $key)->limit(10)->toArray();
        $output = '';
        if(count($rows)){
          foreach ($rows as $row) {
            $output .= '<li class="list-group-item link-class">'.$row["aturan"].'</li>';
          }
        }
        echo $output;
      }

      exit();

    }

    public function postProviderList()
    {

      if(isset($_POST["query"])){
        $output = '';
        $key = "%".$_POST["query"]."%";
        $rows = $this->db('dokter')->like('nm_dokter', $key)->where('status', '1')->limit(10)->toArray();
        $output = '';
        if(count($rows)){
          foreach ($rows as $row) {
            $output .= '<li class="list-group-item link-class">'.$row["kd_dokter"].': '.$row["nm_dokter"].'</li>';
          }
        }
        echo $output;
      }

      exit();

    }

    public function postProviderList2()
    {

      if(isset($_POST["query"])){
        $output = '';
        $key = "%".$_POST["query"]."%";
        $rows = $this->db('petugas')->like('nama', $key)->limit(10)->toArray();
        $output = '';
        if(count($rows)){
          foreach ($rows as $row) {
            $output .= '<li class="list-group-item link-class">'.$row["nip"].': '.$row["nama"].'</li>';
          }
        }
        echo $output;
      }

      exit();

    }

    /**
     * Menambahkan pemeriksaan dasar BPJS sebelum komponen billing dihitung.
     *
     * Method ini wajib dipanggil setelah reg_periksa dikunci FOR UPDATE dan
     * di dalam transaksi billing yang sama agar tidak menghasilkan duplikat.
     */
    private function ensureBpjsConsultationProcedureForBilling(\PDO $pdo, array $visit)
    {
      if ((string) ($visit['kd_pj'] ?? '') !== 'BPJ'
          || (string) ($visit['status_lanjut'] ?? '') !== 'Ralan') {
        return;
      }

      $specialistPolyclinics = [
        'U0025', 'U0046', 'U0034', 'U0057', 'U0027', 'U0059',
        'U0028', 'U0013', 'U0024', 'U0045', 'U0026', 'U0040'
      ];
      $polyclinicCode = (string) ($visit['kd_poli'] ?? '');
      $isIgd = $polyclinicCode === 'IGDK';
      if (!$isIgd && !in_array($polyclinicCode, $specialistPolyclinics, true)) {
        return;
      }

      $procedureCode = $isIgd
        ? 'CON-1118'
        : ($polyclinicCode === 'U0057' ? 'CON-11119' : 'CON-1119');
      $destinationTable = $isIgd ? 'rawat_jl_drpr' : 'rawat_jl_dr';
      $acceptedProcedureCodes = (!$isIgd && $polyclinicCode !== 'U0057')
        ? ['CON-1119', 'CON-11119']
        : [$procedureCode];

      $existsStatement = $pdo->prepare(
        "SELECT 1 FROM {$destinationTable}
          WHERE no_rawat=? AND kd_jenis_prw IN (".
          implode(',', array_fill(0, count($acceptedProcedureCodes), '?')).")
          LIMIT 1"
      );
      $existsStatement->execute(array_merge([$visit['no_rawat']], $acceptedProcedureCodes));
      if ($existsStatement->fetchColumn()) {
        return;
      }

      $procedureStatement = $pdo->prepare(
        "SELECT material, bhp, tarif_tindakandr, tarif_tindakanpr, kso, menejemen,
                total_byrdr, total_byrdrpr
           FROM jns_perawatan
          WHERE kd_jenis_prw=? AND status='1'
          LIMIT 1"
      );
      $procedureStatement->execute([$procedureCode]);
      $procedure = $procedureStatement->fetch(\PDO::FETCH_ASSOC);
      if (!$procedure) {
        throw new \RuntimeException('Master tindakan '.$procedureCode.' tidak tersedia atau tidak aktif.');
      }

      if ($isIgd) {
        $insertStatement = $pdo->prepare(
          "INSERT INTO rawat_jl_drpr
           (no_rawat,kd_jenis_prw,kd_dokter,nip,tgl_perawatan,jam_rawat,
            material,bhp,tarif_tindakandr,tarif_tindakanpr,kso,menejemen,
            biaya_rawat,stts_bayar)
           VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
        );
        $insertStatement->execute([
          $visit['no_rawat'],
          $procedureCode,
          $visit['kd_dokter'],
          '7116-085',
          $visit['tgl_registrasi'],
          $visit['jam_reg'],
          $procedure['material'],
          $procedure['bhp'],
          $procedure['tarif_tindakandr'],
          $procedure['tarif_tindakanpr'],
          $procedure['kso'],
          $procedure['menejemen'],
          $procedure['total_byrdrpr'],
          'Belum'
        ]);
        return;
      }

      $insertStatement = $pdo->prepare(
        "INSERT INTO rawat_jl_dr
         (no_rawat,kd_jenis_prw,kd_dokter,tgl_perawatan,jam_rawat,
          material,bhp,tarif_tindakandr,kso,menejemen,biaya_rawat,stts_bayar)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?)"
      );
      $insertStatement->execute([
        $visit['no_rawat'],
        $procedureCode,
        $visit['kd_dokter'],
        $visit['tgl_registrasi'],
        $visit['jam_reg'],
        $procedure['material'],
        $procedure['bhp'],
        $procedure['tarif_tindakandr'],
        $procedure['kso'],
        $procedure['menejemen'],
        $procedure['total_byrdr'],
        'Belum'
      ]);
    }

    /**
     * Menyimpan billing pasien BPJS sebagai piutang dengan struktur native Khanza.
     * Seluruh perubahan dibungkus satu transaksi agar status bayar tidak berubah
     * apabila nota, billing, piutang, atau jurnal gagal disimpan.
     */
    private function saveBpjsReceivableBilling($noRawat)
    {
      $pdo = QueryWrapper::pdo();
      $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);

      try {
        $pdo->beginTransaction();

        $visitStatement = $pdo->prepare(
          "SELECT rp.no_rawat, rp.no_rkm_medis, rp.kd_pj, rp.status_lanjut,
                  rp.status_bayar, rp.stts_daftar, rp.kd_poli,
                  rp.kd_dokter, rp.tgl_registrasi, rp.jam_reg, rp.almt_pj,
                  p.registrasi, p.registrasilama, p.nm_poli,
                  ps.nm_pasien, ps.alamat, d.nm_dokter
             FROM reg_periksa rp
             JOIN poliklinik p ON p.kd_poli = rp.kd_poli
             JOIN pasien ps ON ps.no_rkm_medis = rp.no_rkm_medis
             LEFT JOIN dokter d ON d.kd_dokter = rp.kd_dokter
            WHERE rp.no_rawat = ? FOR UPDATE"
        );
        $visitStatement->execute([$noRawat]);
        $visit = $visitStatement->fetch(\PDO::FETCH_ASSOC);

        if (!$visit) {
          throw new \RuntimeException('Kunjungan pasien tidak ditemukan.');
        }
        if ($visit['kd_pj'] !== 'BPJ') {
          throw new \RuntimeException('Cara bayar kunjungan bukan BPJS.');
        }
        if ($visit['status_lanjut'] !== 'Ralan') {
          throw new \RuntimeException('Kunjungan bukan rawat jalan.');
        }
        if ($visit['status_bayar'] === 'Sudah Bayar') {
          throw new \RuntimeException('Billing kunjungan ini sudah pernah disimpan.');
        }

        // Tabel Khanza adalah sumber kebenaran status billing. mlite_billing
        // dapat tertinggal bila nota dibuka kembali melalui aplikasi Khanza,
        // karena aplikasi desktop tidak mengenal tabel khusus mLITE tersebut.
        foreach (['nota_jalan', 'billing', 'piutang_pasien', 'detail_piutang_pasien'] as $table) {
          $duplicate = $pdo->prepare("SELECT 1 FROM {$table} WHERE no_rawat = ? LIMIT 1");
          $duplicate->execute([$noRawat]);
          if ($duplicate->fetchColumn()) {
            throw new \RuntimeException('Data billing/piutang Khanza masih tersedia pada tabel '.$table.'.');
          }
        }

        $this->ensureBpjsConsultationProcedureForBilling($pdo, $visit);

        $registration = $visit['stts_daftar'] === 'Lama'
          ? (float) $visit['registrasilama']
          : (float) $visit['registrasi'];

        $sum = function ($sql) use ($pdo, $noRawat) {
          $statement = $pdo->prepare($sql);
          $statement->execute(array_fill(0, substr_count($sql, '?'), $noRawat));
          return (float) $statement->fetchColumn();
        };

        $components = [
          'Registrasi' => [
            'amount' => $registration,
            'account_column' => 'Registrasi_Ralan',
            'status' => 'Registrasi'
          ],
          'Tindakan Rawat Jalan' => [
            'amount' => $sum("SELECT COALESCE(SUM(biaya_rawat),0) FROM (SELECT biaya_rawat FROM rawat_jl_dr WHERE no_rawat=? UNION ALL SELECT biaya_rawat FROM rawat_jl_pr WHERE no_rawat=? UNION ALL SELECT biaya_rawat FROM rawat_jl_drpr WHERE no_rawat=?) x"),
            'account_column' => 'Suspen_Piutang_Tindakan_Ralan',
            'status' => 'Ralan Dokter Paramedis'
          ],
          'Obat dan BHP' => [
            'amount' => $sum("SELECT COALESCE(SUM(total),0) FROM detail_pemberian_obat WHERE no_rawat=? AND status='Ralan'"),
            'account_column' => 'Suspen_Piutang_Obat_Ralan',
            'status' => 'Obat'
          ],
          'Laboratorium' => [
            'amount' => $sum("SELECT COALESCE(SUM(biaya),0) FROM periksa_lab WHERE no_rawat=? AND status='Ralan'"),
            'account_column' => 'Suspen_Piutang_Laborat_Ralan',
            'status' => 'Laborat'
          ],
          'Radiologi' => [
            'amount' => $sum("SELECT COALESCE(SUM(biaya),0) FROM periksa_radiologi WHERE no_rawat=? AND status='Ralan'"),
            'account_column' => 'Suspen_Piutang_Radiologi_Ralan',
            'status' => 'Radiologi'
          ],
          'Operasi' => [
            'amount' => $sum("SELECT COALESCE(SUM(biayaoperator1+biayaoperator2+biayaoperator3+biayaasisten_operator1+biayaasisten_operator2+biayadokter_anak+biayaperawaat_resusitas+biayadokter_anestesi+biayaasisten_anestesi+biayabidan+biayaperawat_luar),0) FROM operasi WHERE no_rawat=? AND status='Ralan'")
              + $sum("SELECT COALESCE(SUM(hargasatuan*jumlah),0) FROM beri_obat_operasi WHERE no_rawat=?"),
            'account_column' => 'Suspen_Piutang_Operasi_Ralan',
            'status' => 'Operasi'
          ]
        ];

        $total = 0.0;
        foreach ($components as $component) {
          $total += $component['amount'];
        }
        if ($total <= 0) {
          throw new \RuntimeException('Total tagihan BPJS tidak boleh nol.');
        }

        $billingDate = date('Y-m-d');
        $billingTime = date('H:i:s');
        $notaSequence = $pdo->prepare(
          "SELECT COALESCE(MAX(CONVERT(RIGHT(no_nota,4),SIGNED)),0)+1
             FROM nota_jalan WHERE tanggal = ? FOR UPDATE"
        );
        $notaSequence->execute([$billingDate]);
        $notaNumber = str_replace('-', '/', $billingDate).'/RJ'.str_pad((string) $notaSequence->fetchColumn(), 4, '0', STR_PAD_LEFT);

        $insertNota = $pdo->prepare('INSERT INTO nota_jalan (no_rawat,no_nota,tanggal,jam) VALUES (?,?,?,?)');
        $insertNota->execute([$noRawat, $notaNumber, $billingDate, $billingTime]);

        $insertBilling = $pdo->prepare(
          'INSERT INTO billing (noindex,no_rawat,tgl_byr,no,nm_perawatan,pemisah,biaya,jumlah,tambahan,totalbiaya,status) VALUES (?,?,?,?,?,?,?,?,?,?,?)'
        );
        $index = 0;
        $appendBilling = function ($no, $name, $cost = 0, $quantity = 0, $additional = 0, $rowTotal = 0, $status = '-') use (&$index, $insertBilling, $noRawat, $billingDate) {
          $insertBilling->execute([$index++, $noRawat, $billingDate, $no, $name, ':', $cost, $quantity, $additional, $rowTotal, $status]);
        };

        // Susunan identitas mengikuti tabel billing desktop Khanza.
        $appendBilling('No.Nota', $notaNumber);
        $appendBilling('Unit/Instansi', $visit['nm_poli']);
        $appendBilling('Tanggal & Jam', $billingDate.' '.$billingTime);
        $appendBilling('No.RM', $visit['no_rkm_medis']);
        $appendBilling('Nama Pasien', $visit['nm_pasien']);
        $appendBilling('Alamat Pasien', $visit['alamat'] ?: $visit['almt_pj']);
        $appendBilling('Dokter', $visit['nm_dokter'] ?: '-');

        $appendBilling('Registrasi', '');
        if ($registration > 0) {
          $appendBilling('', 'Registrasi', $registration, 1, 0, $registration, 'Registrasi');
        }

        $appendBilling('Tindakan', '');
        $serviceQueries = [
          ['rawat_jl_dr', 'Ralan Dokter'],
          ['rawat_jl_pr', 'Ralan Paramedis'],
          ['rawat_jl_drpr', 'Ralan Dokter Paramedis']
        ];
        foreach ($serviceQueries as $serviceQuery) {
          $statement = $pdo->prepare(
            "SELECT jp.nm_perawatan, r.biaya_rawat
               FROM {$serviceQuery[0]} r
               JOIN jns_perawatan jp ON jp.kd_jenis_prw = r.kd_jenis_prw
              WHERE r.no_rawat = ? ORDER BY r.tgl_perawatan, r.jam_rawat"
          );
          $statement->execute([$noRawat]);
          foreach ($statement->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $appendBilling('', $row['nm_perawatan'], $row['biaya_rawat'], 1, 0, $row['biaya_rawat'], $serviceQuery[1]);
          }
        }

        $appendBilling('Periksa Laboratorium', '');
        $labStatement = $pdo->prepare(
          "SELECT jl.nm_perawatan, pl.biaya
             FROM periksa_lab pl
             JOIN jns_perawatan_lab jl ON jl.kd_jenis_prw = pl.kd_jenis_prw
            WHERE pl.no_rawat = ? AND pl.status = 'Ralan'
            ORDER BY pl.tgl_periksa, pl.jam"
        );
        $labStatement->execute([$noRawat]);
        foreach ($labStatement->fetchAll(\PDO::FETCH_ASSOC) as $row) {
          $appendBilling('', $row['nm_perawatan'], $row['biaya'], 1, 0, $row['biaya'], 'Laborat');
        }

        $appendBilling('Periksa Radiologi', '');
        $radiologyStatement = $pdo->prepare(
          "SELECT jr.nm_perawatan, pr.biaya
             FROM periksa_radiologi pr
             JOIN jns_perawatan_radiologi jr ON jr.kd_jenis_prw = pr.kd_jenis_prw
            WHERE pr.no_rawat = ? AND pr.status = 'Ralan'
            ORDER BY pr.tgl_periksa, pr.jam"
        );
        $radiologyStatement->execute([$noRawat]);
        foreach ($radiologyStatement->fetchAll(\PDO::FETCH_ASSOC) as $row) {
          $appendBilling('', $row['nm_perawatan'], $row['biaya'], 1, 0, $row['biaya'], 'Radiologi');
        }

        $appendBilling('Obat & BHP', '');
        $medicineStatement = $pdo->prepare(
          "SELECT db.nama_brng, dpo.biaya_obat, dpo.jml,
                  (dpo.embalase + dpo.tuslah) AS tambahan, dpo.total
             FROM detail_pemberian_obat dpo
             JOIN databarang db ON db.kode_brng = dpo.kode_brng
            WHERE dpo.no_rawat = ? AND dpo.status = 'Ralan'
            ORDER BY dpo.tgl_perawatan, dpo.jam"
        );
        $medicineStatement->execute([$noRawat]);
        foreach ($medicineStatement->fetchAll(\PDO::FETCH_ASSOC) as $row) {
          $appendBilling('', $row['nama_brng'], $row['biaya_obat'], $row['jml'], $row['tambahan'], $row['total'], 'Obat');
        }

        $appendBilling('Operasi', '');
        $operationStatement = $pdo->prepare(
          "SELECT po.nm_perawatan,
                  (o.biayaoperator1+o.biayaoperator2+o.biayaoperator3+o.biayaasisten_operator1+o.biayaasisten_operator2+o.biayadokter_anak+o.biayaperawaat_resusitas+o.biayadokter_anestesi+o.biayaasisten_anestesi+o.biayabidan+o.biayaperawat_luar) AS total_operasi
             FROM operasi o
             LEFT JOIN paket_operasi po ON po.kode_paket = o.kode_paket
            WHERE o.no_rawat = ? AND o.status = 'Ralan'
            ORDER BY o.tgl_operasi"
        );
        $operationStatement->execute([$noRawat]);
        foreach ($operationStatement->fetchAll(\PDO::FETCH_ASSOC) as $row) {
          $appendBilling('', $row['nm_perawatan'] ?: 'Tindakan Operasi', $row['total_operasi'], 1, 0, $row['total_operasi'], 'Operasi');
        }
        $operationMedicineStatement = $pdo->prepare(
          "SELECT db.nama_brng, boo.hargasatuan, boo.jumlah,
                  (boo.hargasatuan * boo.jumlah) AS total
             FROM beri_obat_operasi boo
             JOIN databarang db ON db.kode_brng = boo.kd_obat
            WHERE boo.no_rawat = ?"
        );
        $operationMedicineStatement->execute([$noRawat]);
        foreach ($operationMedicineStatement->fetchAll(\PDO::FETCH_ASSOC) as $row) {
          $appendBilling('', $row['nama_brng'], $row['hargasatuan'], $row['jumlah'], 0, $row['total'], 'Operasi');
        }

        $appendBilling('', 'TOTAL TAGIHAN', 0, 0, 0, $total, 'Tagihan');

        $receivableAccount = $pdo->prepare("SELECT nama_bayar,kd_rek,kd_pj FROM akun_piutang WHERE kd_pj='BPJ' LIMIT 1");
        $receivableAccount->execute();
        $receivable = $receivableAccount->fetch(\PDO::FETCH_ASSOC);
        if (!$receivable || !$receivable['kd_rek']) {
          throw new \RuntimeException('Rekening Piutang BPJS belum dikonfigurasi pada akun_piutang.');
        }

        $insertDetailReceivable = $pdo->prepare('INSERT INTO detail_piutang_pasien (no_rawat,nama_bayar,kd_pj,totalpiutang,sisapiutang,tgltempo) VALUES (?,?,?,?,?,?)');
        $insertDetailReceivable->execute([$noRawat, $receivable['nama_bayar'], 'BPJ', $total, $total, $billingDate]);

        $insertReceivable = $pdo->prepare('INSERT INTO piutang_pasien (no_rawat,tgl_piutang,no_rkm_medis,status,totalpiutang,uangmuka,sisapiutang,tgltempo) VALUES (?,?,?,\'Belum Lunas\',?,0,?,?)');
        $insertReceivable->execute([$noRawat, $billingDate, $visit['no_rkm_medis'], $total, $total, $billingDate]);

        $accountColumns = array_values(array_unique(array_column($components, 'account_column')));
        $accountSql = 'SELECT '.implode(',', $accountColumns).' FROM set_akun_ralan LIMIT 1';
        $revenueAccounts = $pdo->query($accountSql)->fetch(\PDO::FETCH_ASSOC);
        if (!$revenueAccounts) {
          throw new \RuntimeException('Pemetaan rekening rawat jalan belum tersedia.');
        }

        $journalSequence = $pdo->prepare(
          "SELECT COALESCE(MAX(CONVERT(RIGHT(no_jurnal,6),SIGNED)),0)+1
             FROM jurnal WHERE tgl_jurnal = ? FOR UPDATE"
        );
        $journalSequence->execute([$billingDate]);
        $journalNumber = 'JR'.str_replace('-', '', $billingDate).str_pad((string) $journalSequence->fetchColumn(), 6, '0', STR_PAD_LEFT);
        $userName = $this->core->getUserInfo('fullname', null, true);

        $insertJournal = $pdo->prepare('INSERT INTO jurnal (no_jurnal,no_bukti,tgl_jurnal,jam_jurnal,jenis,keterangan) VALUES (?,?,?,?,\'U\',?)');
        $insertJournal->execute([$journalNumber, $noRawat, $billingDate, $billingTime, 'PIUTANG PASIEN RAWAT JALAN '.$noRawat.', OLEH '.$userName]);

        $journalLines = [$receivable['kd_rek'] => ['debit' => $total, 'credit' => 0.0]];
        foreach ($components as $component) {
          if ($component['amount'] <= 0) {
            continue;
          }
          $account = $revenueAccounts[$component['account_column']] ?? '';
          if ($account === '') {
            throw new \RuntimeException('Rekening '.$component['account_column'].' belum dikonfigurasi.');
          }
          if (!isset($journalLines[$account])) {
            $journalLines[$account] = ['debit' => 0.0, 'credit' => 0.0];
          }
          $journalLines[$account]['credit'] += $component['amount'];
        }

        $insertJournalLine = $pdo->prepare('INSERT INTO detailjurnal (no_jurnal,kd_rek,debet,kredit) VALUES (?,?,?,?)');
        foreach ($journalLines as $account => $line) {
          $insertJournalLine->execute([$journalNumber, $account, $line['debit'], $line['credit']]);
        }

        $billingCode = isset($_POST['kd_billing']) ? trim($_POST['kd_billing']) : '';
        $userId = (int) $this->core->getUserInfo('id');

        $updateStatus = $pdo->prepare("UPDATE reg_periksa SET status_bayar='Sudah Bayar' WHERE no_rawat=? AND status_bayar<>'Sudah Bayar'");
        $updateStatus->execute([$noRawat]);
        if ($updateStatus->rowCount() !== 1) {
          throw new \RuntimeException('Status bayar gagal diperbarui.');
        }

        $pdo->commit();

        // mlite_billing pada instalasi lama masih menggunakan MyISAM sehingga
        // tidak boleh dianggap bagian dari transaksi finansial InnoDB. Perbarui
        // jejak lama setelah commit, atau buat row baru bila belum tersedia.
        try {
          $existingMliteBilling = $pdo->prepare('SELECT 1 FROM mlite_billing WHERE no_rawat = ? LIMIT 1');
          $existingMliteBilling->execute([$noRawat]);
          if ($existingMliteBilling->fetchColumn()) {
            $updateMliteBilling = $pdo->prepare(
              "UPDATE mlite_billing
                  SET kd_billing=?, jumlah_total=?, potongan=0,
                      jumlah_harus_bayar=?, jumlah_bayar=0,
                      tgl_billing=?, jam_billing=?, id_user=?, keterangan='Piutang BPJS'
                WHERE no_rawat=?"
            );
            $updateMliteBilling->execute([
              $billingCode, round($total), round($total), $billingDate,
              $billingTime, $userId, $noRawat
            ]);
          } else {
            $insertMliteBilling = $pdo->prepare(
              "INSERT INTO mlite_billing
               (kd_billing,no_rawat,jumlah_total,potongan,jumlah_harus_bayar,
                jumlah_bayar,tgl_billing,jam_billing,id_user,keterangan)
               VALUES (?,?,?,0,?,0,?,?,?,'Piutang BPJS')"
            );
            $insertMliteBilling->execute([
              $billingCode, $noRawat, round($total), round($total),
              $billingDate, $billingTime, $userId
            ]);
          }
        } catch (\Throwable $mliteBillingException) {
          return [
            'ok' => true,
            'message' => 'Billing BPJS berhasil disimpan, tetapi ringkasan mLITE gagal diperbarui: '.$mliteBillingException->getMessage(),
            'no_nota' => $notaNumber
          ];
        }

        return ['ok' => true, 'message' => 'Billing BPJS berhasil disimpan sebagai Piutang BPJS.', 'no_nota' => $notaNumber];
      } catch (\Throwable $exception) {
        if ($pdo->inTransaction()) {
          $pdo->rollBack();
        }
        return ['ok' => false, 'message' => $exception->getMessage()];
      }
    }

    /**
     * Membuka kembali billing BPJS dengan jurnal pembatalan, mengikuti alur
     * "Hapus Nota Salah" Khanza tanpa menghapus jejak jurnal sebelumnya.
     */
    private function reopenBpjsReceivableBilling($noRawat)
    {
      $pdo = QueryWrapper::pdo();
      $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);

      try {
        $pdo->beginTransaction();

        $visitStatement = $pdo->prepare(
          "SELECT no_rawat,no_rkm_medis,kd_pj,status_lanjut,status_bayar
             FROM reg_periksa WHERE no_rawat=? FOR UPDATE"
        );
        $visitStatement->execute([$noRawat]);
        $visit = $visitStatement->fetch(\PDO::FETCH_ASSOC);
        if (!$visit) {
          throw new \RuntimeException('Kunjungan pasien tidak ditemukan.');
        }
        if ($visit['kd_pj'] !== 'BPJ' || $visit['status_lanjut'] !== 'Ralan') {
          throw new \RuntimeException('Buka billing ini hanya tersedia untuk piutang BPJS rawat jalan.');
        }
        if ($visit['status_bayar'] !== 'Sudah Bayar') {
          throw new \RuntimeException('Billing pasien sudah berstatus Belum Bayar.');
        }

        $paidReceivable = $pdo->prepare('SELECT 1 FROM bayar_piutang WHERE no_rawat=? LIMIT 1');
        $paidReceivable->execute([$noRawat]);
        if ($paidReceivable->fetchColumn()) {
          throw new \RuntimeException('Piutang sudah memiliki riwayat pembayaran/cicilan. Batalkan pembayaran piutang terlebih dahulu sebelum membuka billing.');
        }

        $journalStatement = $pdo->prepare(
          "SELECT no_jurnal FROM jurnal
            WHERE no_bukti=?
              AND keterangan LIKE 'PIUTANG PASIEN RAWAT JALAN%'
              AND keterangan NOT LIKE 'PEMBATALAN%'
            ORDER BY tgl_jurnal DESC,jam_jurnal DESC,no_jurnal DESC LIMIT 1"
        );
        $journalStatement->execute([$noRawat]);
        $sourceJournal = $journalStatement->fetchColumn();
        if (!$sourceJournal) {
          throw new \RuntimeException('Jurnal piutang BPJS asal tidak ditemukan; billing tidak dibuka untuk mencegah selisih akuntansi.');
        }

        $lineStatement = $pdo->prepare('SELECT kd_rek,debet,kredit FROM detailjurnal WHERE no_jurnal=?');
        $lineStatement->execute([$sourceJournal]);
        $sourceLines = $lineStatement->fetchAll(\PDO::FETCH_ASSOC);
        if (!$sourceLines) {
          throw new \RuntimeException('Detail jurnal piutang BPJS asal tidak ditemukan.');
        }

        $debit = 0.0;
        $credit = 0.0;
        foreach ($sourceLines as $line) {
          $debit += (float) $line['debet'];
          $credit += (float) $line['kredit'];
        }
        if (abs($debit - $credit) > 0.01) {
          throw new \RuntimeException('Jurnal asal tidak seimbang; pembukaan billing dibatalkan.');
        }

        $date = date('Y-m-d');
        $time = date('H:i:s');
        $sequence = $pdo->prepare(
          "SELECT COALESCE(MAX(CONVERT(RIGHT(no_jurnal,6),SIGNED)),0)+1
             FROM jurnal WHERE tgl_jurnal=? FOR UPDATE"
        );
        $sequence->execute([$date]);
        $reversalJournal = 'JR'.str_replace('-', '', $date).str_pad((string) $sequence->fetchColumn(), 6, '0', STR_PAD_LEFT);
        $userName = $this->core->getUserInfo('fullname', null, true);

        $insertJournal = $pdo->prepare(
          "INSERT INTO jurnal (no_jurnal,no_bukti,tgl_jurnal,jam_jurnal,jenis,keterangan)
           VALUES (?,?,?,?, 'U', ?)"
        );
        $insertJournal->execute([
          $reversalJournal,
          $noRawat,
          $date,
          $time,
          'PEMBATALAN PIUTANG PASIEN RAWAT JALAN '.$noRawat.', DIBATALKAN OLEH '.$userName
        ]);

        $insertLine = $pdo->prepare('INSERT INTO detailjurnal (no_jurnal,kd_rek,debet,kredit) VALUES (?,?,?,?)');
        foreach ($sourceLines as $line) {
          $insertLine->execute([
            $reversalJournal,
            $line['kd_rek'],
            (float) $line['kredit'],
            (float) $line['debet']
          ]);
        }

        foreach (['piutang_pasien', 'detail_piutang_pasien', 'nota_jalan', 'detail_nota_jalan', 'billing', 'mlite_billing'] as $table) {
          $delete = $pdo->prepare("DELETE FROM {$table} WHERE no_rawat=?");
          $delete->execute([$noRawat]);
        }

        $update = $pdo->prepare("UPDATE reg_periksa SET status_bayar='Belum Bayar' WHERE no_rawat=? AND status_bayar='Sudah Bayar'");
        $update->execute([$noRawat]);
        if ($update->rowCount() !== 1) {
          throw new \RuntimeException('Status bayar tidak berhasil dibuka kembali.');
        }

        $pdo->commit();
        return [
          'ok' => true,
          'message' => 'Billing BPJS berhasil dibuka kembali.',
          'jurnal_pembatalan' => $reversalJournal
        ];
      } catch (\Throwable $exception) {
        if ($pdo->inTransaction()) {
          $pdo->rollBack();
        }
        return ['ok' => false, 'message' => $exception->getMessage()];
      }
    }

    public function postOpenBilling()
    {
      header('Content-Type: application/json; charset=utf-8');
      $noRawat = isset($_POST['no_rawat']) ? trim((string) $_POST['no_rawat']) : '';
      if ($noRawat === '') {
        echo json_encode(['ok' => false, 'message' => 'Nomor rawat kosong.']);
        exit();
      }
      echo json_encode($this->reopenBpjsReceivableBilling($noRawat));
      exit();
    }

    public function postSave()
    {
      $noRawat = isset($_POST['no_rawat']) ? trim($_POST['no_rawat']) : '';
      $visit = $this->db('reg_periksa')->where('no_rawat', $noRawat)->oneArray();
      if ($visit && $visit['kd_pj'] === 'BPJ') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($this->saveBpjsReceivableBilling($noRawat));
        exit();
      }

      $_POST['id_user']	= $this->core->getUserInfo('id');

      if($this->settings('keuangan', 'jurnal_kasir') == 1) {
          // jurnal_pendaftaran //
          if($_POST['jurnal_pendaftaran'] != '0,00') {
            $no_jurnal_pendaftaran = $this->core->setNoJurnal();
            $keterangan = $this->db('mlite_rekening')
            ->where('kd_rek', $this->settings('keuangan', 'akun_kredit_pendaftaran'))
            ->oneArray();
            $query_jurnal_pendaftaran =  $this->db('mlite_jurnal')->save([
                'no_jurnal' => $no_jurnal_pendaftaran,
                'no_bukti' => $_POST['no_rawat'],
                'tgl_jurnal' => date('Y-m-d'),
                'jenis' => 'U',
                'kegiatan' => $keterangan['nm_rek'].' '.$_POST['no_rawat'].'. Diposting oleh '.$this->core->getUserInfo('fullname', null, true).'.',
                'keterangan' => $keterangan['nm_rek']
              ]);
            if($query_jurnal_pendaftaran) {
              $this->db('mlite_detailjurnal')->save([
                'no_jurnal' => $no_jurnal_pendaftaran,
                'kd_rek' => $this->settings('keuangan', 'akun_kredit_pendaftaran'),
                'arus_kas' => '1',
                'debet' => str_replace(".", "", substr($_POST['jurnal_pendaftaran'], 0, strpos($_POST['jurnal_pendaftaran'], ","))), 
                'kredit' => '0' 
              ]);
            }
            unset($_POST['jurnal_pendaftaran']);
          }
          // End jurnal_pendaftaran // 

          // jurnal_tindakan_ralan //
          if($_POST['jurnal_tindakan_ralan'] != '0,00') {
            $no_jurnal_tindakan_ralan = $this->core->setNoJurnal();
            $keterangan = $this->db('mlite_rekening')
            ->where('kd_rek', $this->settings('keuangan', 'akun_kredit_tindakan'))
            ->oneArray();
            $query_jurnal_tindakan_ralan =  $this->db('mlite_jurnal')->save([
                'no_jurnal' => $no_jurnal_tindakan_ralan,
                'no_bukti' => $_POST['no_rawat'],
                'tgl_jurnal' => date('Y-m-d'),
                'jenis' => 'U',
                'kegiatan' => 'Tindakan rawat jalan '.$_POST['no_rawat'].'. Diposting oleh '.$this->core->getUserInfo('fullname', null, true).'.',
                'keterangan' => $keterangan['nm_rek']
              ]);
            if($query_jurnal_tindakan_ralan) {
              $this->db('mlite_detailjurnal')->save([
                'no_jurnal' => $no_jurnal_tindakan_ralan,
                'kd_rek' => $this->settings('keuangan', 'akun_kredit_tindakan'),
                'arus_kas' => '1',
                'debet' => str_replace(".", "", substr($_POST['jurnal_tindakan_ralan'], 0, strpos($_POST['jurnal_tindakan_ralan'], ","))), 
                'kredit' => '0'
              ]);
            }
            unset($_POST['jurnal_tindakan_ralan']);
          }
          // End jurnal_tindakan_ralan //

          // jurnal_obat_bhp //
          if($_POST['jurnal_obat_bhp'] != '0,00') {
            $no_jurnal_obat_bhp = $this->core->setNoJurnal();
            $keterangan = $this->db('mlite_rekening')
            ->where('kd_rek', $this->settings('keuangan', 'akun_kredit_obat_bhp'))
            ->oneArray();
            $query_jurnal_obat_bhp =  $this->db('mlite_jurnal')->save([
                'no_jurnal' => $no_jurnal_obat_bhp,
                'no_bukti' => $_POST['no_rawat'],
                'tgl_jurnal' => date('Y-m-d'),
                'jenis' => 'U',
                'kegiatan' => 'Obat dan BHP '.$_POST['no_rawat'].'. Diposting oleh '.$this->core->getUserInfo('fullname', null, true).'.',
                'keterangan' => $keterangan['nm_rek']
              ]);
            if($query_jurnal_obat_bhp) {
              $this->db('mlite_detailjurnal')->save([
                'no_jurnal' => $no_jurnal_obat_bhp,
                'kd_rek' => $this->settings('keuangan', 'akun_kredit_obat_bhp'),
                'arus_kas' => '1',
                'debet' => str_replace(".", "", substr($_POST['jurnal_obat_bhp'], 0, strpos($_POST['jurnal_obat_bhp'], ","))),
                'kredit' => '0'
              ]);
            }
            unset($_POST['jurnal_obat_bhp']);
          }
          // End jurnal_obat_bhp //

          // jurnal_laboratorium //
          if($_POST['jurnal_laboratorium'] != '0,00') {
            $no_jurnal_laboratorium = $this->core->setNoJurnal();
            $keterangan = $this->db('mlite_rekening')
            ->where('kd_rek', $this->settings('keuangan', 'akun_kredit_laboratorium'))
            ->oneArray();
            $query_jurnal_laboratorium =  $this->db('mlite_jurnal')->save([
                'no_jurnal' => $no_jurnal_laboratorium,
                'no_bukti' => $_POST['no_rawat'],
                'tgl_jurnal' => date('Y-m-d'),
                'jenis' => 'U',
                'kegiatan' => 'Laboratorium '.$_POST['no_rawat'].'. Diposting oleh '.$this->core->getUserInfo('fullname', null, true).'.',
                'keterangan' => $keterangan['nm_rek']
              ]);
            if($query_jurnal_laboratorium) {
              $this->db('mlite_detailjurnal')->save([
                'no_jurnal' => $no_jurnal_laboratorium,
                'kd_rek' => $this->settings('keuangan', 'akun_kredit_laboratorium'),
                'arus_kas' => '1',
                'debet' => str_replace(".", "", substr($_POST['jurnal_laboratorium'], 0, strpos($_POST['jurnal_laboratorium'], ","))), 
                'kredit' => '0' 
              ]);
            }
            unset($_POST['jurnal_laboratorium']);
          }
          // End jurnal_laboratorium //

          // jurnal_radiologi//
          if($_POST['jurnal_radiologi'] != '0,00') {
            $no_jurnal_radiologi = $this->core->setNoJurnal();
            $keterangan = $this->db('mlite_rekening')
            ->where('kd_rek', $this->settings('keuangan', 'akun_kredit_radiologi'))
            ->oneArray();
            $query_jurnal_radiologi =  $this->db('mlite_jurnal')->save([
                'no_jurnal' => $no_jurnal_radiologi,
                'no_bukti' => $_POST['no_rawat'],
                'tgl_jurnal' => date('Y-m-d'),
                'jenis' => 'U',
                'kegiatan' => 'Radiologi '.$_POST['no_rawat'].'. Diposting oleh '.$this->core->getUserInfo('fullname', null, true).'.',
                'keterangan' => $keterangan['nm_rek']
              ]);
            if($query_jurnal_radiologi) {
              $this->db('mlite_detailjurnal')->save([
                'no_jurnal' => $no_jurnal_radiologi,
                'kd_rek' => $this->settings('keuangan', 'akun_kredit_radiologi'),
                'arus_kas' => '1',
                'debet' => str_replace(".", "", substr($_POST['jurnal_radiologi'], 0, strpos($_POST['jurnal_radiologi'], ","))), 
                'kredit' => '0' 
              ]);
            }
            unset($_POST['jurnal_radiologi']);
          }
          // End jurnal_radiologi //
      }

      unset($_POST['jurnal_pendaftaran']);
      unset($_POST['jurnal_tindakan_ralan']);
      unset($_POST['jurnal_obat_bhp']);
      unset($_POST['jurnal_laboratorium']);
      unset($_POST['jurnal_radiologi']);

      $query = $this->db('mlite_billing')->save($_POST);
      if($query) {
        $this->db('reg_periksa')->where('no_rawat', $_POST['no_rawat'])->update(['status_bayar' => 'Sudah Bayar']);
      }
      exit();
    }

    public function anyFaktur()
    {
      $settings = $this->settings('settings');
      $this->tpl->set('settings', $this->tpl->noParse_array(htmlspecialchars_array($settings)));
      $show = isset($_GET['show']) ? $_GET['show'] : "";
      switch($show){
       default:
        if($this->db('mlite_billing')->where('no_rawat', $_POST['no_rawat'])->like('kd_billing', 'RJ%')->oneArray()) {
          echo 'OK';
        }
        break;
        case "besar":
        $result = $this->db('mlite_billing')->where('no_rawat', $_GET['no_rawat'])->like('kd_billing', 'RJ%')->desc('id_billing')->oneArray();

        $result_detail['poliklinik'] = $this->db('poliklinik')
          ->join('reg_periksa', 'reg_periksa.kd_poli = poliklinik.kd_poli')
          ->where('reg_periksa.no_rawat', $_GET['no_rawat'])
          ->oneArray();

        $result_detail['rawat_jl_dr'] = $this->db('rawat_jl_dr')
          ->select('jns_perawatan.nm_perawatan')
          ->select(['biaya_rawat' => 'rawat_jl_dr.biaya_rawat'])
          ->select(['jml' => 'COUNT(rawat_jl_dr.kd_jenis_prw)'])
          ->select(['total_biaya_rawat_dr' => 'SUM(rawat_jl_dr.biaya_rawat)'])
          ->join('jns_perawatan', 'jns_perawatan.kd_jenis_prw = rawat_jl_dr.kd_jenis_prw')
          ->where('rawat_jl_dr.no_rawat', $_GET['no_rawat'])
          ->group('jns_perawatan.nm_perawatan')
          ->toArray();

        $total_rawat_jl_dr = 0;
        foreach ($result_detail['rawat_jl_dr'] as $row) {
          $total_rawat_jl_dr += $row['biaya_rawat'];
        }

        $result_detail['rawat_jl_pr'] = $this->db('rawat_jl_pr')
          ->select('jns_perawatan.nm_perawatan')
          ->select(['biaya_rawat' => 'rawat_jl_pr.biaya_rawat'])
          ->select(['jml' => 'COUNT(rawat_jl_pr.kd_jenis_prw)'])
          ->select(['total_biaya_rawat_pr' => 'SUM(rawat_jl_pr.biaya_rawat)'])
          ->join('jns_perawatan', 'jns_perawatan.kd_jenis_prw = rawat_jl_pr.kd_jenis_prw')
          ->where('rawat_jl_pr.no_rawat', $_GET['no_rawat'])
          ->group('jns_perawatan.nm_perawatan')
          ->toArray();

        $total_rawat_jl_pr = 0;
        foreach ($result_detail['rawat_jl_pr'] as $row) {
          $total_rawat_jl_pr += $row['biaya_rawat'];
        }

        $result_detail['rawat_jl_drpr'] = $this->db('rawat_jl_drpr')
          ->select('jns_perawatan.nm_perawatan')
          ->select(['biaya_rawat' => 'rawat_jl_drpr.biaya_rawat'])
          ->select(['jml' => 'COUNT(rawat_jl_drpr.kd_jenis_prw)'])
          ->select(['total_biaya_rawat_drpr' => 'SUM(rawat_jl_drpr.biaya_rawat)'])
          ->join('jns_perawatan', 'jns_perawatan.kd_jenis_prw = rawat_jl_drpr.kd_jenis_prw')
          ->where('rawat_jl_drpr.no_rawat', $_GET['no_rawat'])
          ->group('jns_perawatan.nm_perawatan')
          ->toArray();

        $total_rawat_jl_drpr = 0;
        foreach ($result_detail['rawat_jl_drpr'] as $row) {
          $total_rawat_jl_drpr += $row['biaya_rawat'];
        }

        $result_detail['detail_pemberian_obat'] = $this->db('detail_pemberian_obat')
          ->join('databarang', 'databarang.kode_brng=detail_pemberian_obat.kode_brng')
          ->where('no_rawat', $_GET['no_rawat'])
          ->where('detail_pemberian_obat.status', 'Ralan')
          ->toArray();

        $total_detail_pemberian_obat = 0;
        foreach ($result_detail['detail_pemberian_obat'] as $row) {
          $total_detail_pemberian_obat += $row['total'];
        }

        $result_detail['periksa_lab'] = $this->db('periksa_lab')
          ->join('jns_perawatan_lab', 'jns_perawatan_lab.kd_jenis_prw=periksa_lab.kd_jenis_prw')
          ->where('no_rawat', $_GET['no_rawat'])
          ->where('periksa_lab.status', 'Ralan')
          ->toArray();

        $total_periksa_lab = 0;
        foreach ($result_detail['periksa_lab'] as $row) {
          $total_periksa_lab += $row['biaya'];
        }

        $result_detail['periksa_radiologi'] = $this->db('periksa_radiologi')
          ->join('jns_perawatan_radiologi', 'jns_perawatan_radiologi.kd_jenis_prw=periksa_radiologi.kd_jenis_prw')
          ->where('no_rawat', $_GET['no_rawat'])
          ->where('periksa_radiologi.status', 'Ralan')
          ->toArray();

        $total_periksa_radiologi = 0;
        foreach ($result_detail['periksa_radiologi'] as $row) {
          $total_periksa_radiologi += $row['biaya'];
        }

        $jumlah_total_operasi = 0;
        $operasis = $this->db('operasi')->join('paket_operasi', 'paket_operasi.kode_paket=operasi.kode_paket')->where('no_rawat', $_GET['no_rawat'])->where('operasi.status', 'Ralan')->toArray();
        $result_detail['operasi'] = [];
        foreach ($operasis as $operasi) {
          $operasi['jumlah'] = $operasi['biayaoperator1']+$operasi['biayaoperator2']+$operasi['biayaoperator3']+$operasi['biayaasisten_operator1']+$operasi['biayaasisten_operator2']+$operasi['biayadokter_anak']+$operasi['biayaperawaat_resusitas']+$operasi['biayadokter_anestesi']+$operasi['biayaasisten_anestesi']+$operasi['biayabidan']+$operasi['biayaperawat_luar'];
          $jumlah_total_operasi += $operasi['jumlah'];
          $result_detail['operasi'][] = $operasi;
        }
        $jumlah_total_obat_operasi = 0;
        $obat_operasis = $this->db('beri_obat_operasi')->join('obatbhp_ok', 'obatbhp_ok.kd_obat=beri_obat_operasi.kd_obat')->where('no_rawat', $_GET['no_rawat'])->toArray();
        $result_detail['obat_operasi'] = [];
        foreach ($obat_operasis as $obat_operasi) {
          $obat_operasi['harga'] = $obat_operasi['hargasatuan'] * $obat_operasi['jumlah'];
          $jumlah_total_obat_operasi += $obat_operasi['harga'];
          $result_detail['obat_operasi'][] = $obat_operasi;
        }

        $reg_periksa = $this->db('reg_periksa')->where('no_rawat', $_GET['no_rawat'])->oneArray();
        $pasien = $this->db('pasien')->where('no_rkm_medis', $reg_periksa['no_rkm_medis'])->oneArray();

        $qr=QRCode::getMinimumQRCode($this->core->getUserInfo('fullname', null, true),QR_ERROR_CORRECT_LEVEL_L);
        $im=$qr->createImage(4,4);
        imagepng($im,BASE_DIR.'/'.ADMIN.'/tmp/qrcode.png');
        imagedestroy($im);

        $image = BASE_DIR."/".ADMIN."/tmp/qrcode.png";
        $qrCode = "../../".ADMIN."/tmp/qrcode.png";

        if (file_exists(UPLOADS.'/invoices/'.$result['kd_billing'].'.pdf')) {
          unlink(UPLOADS.'/invoices/'.$result['kd_billing'].'.pdf');
        }

        $mpdf = new \Mpdf\Mpdf([
          'mode' => 'utf-8',
          'format' => 'A4', 
          'orientation' => 'P'
        ]);
  
        $css = '
        <style>
          del { 
            display: none;
          }
          table {
            padding-top: 1cm;
            padding-bottom: 1cm;
          }
          td, th {
            border-bottom: 1px solid #dddddd;
            padding: 5px;
          }        
          tr:nth-child(even) {
            background-color: #ffffff;
          }
        </style>
        ';
        
        $url = url('admin/tmp/billing.besar.html');
        $html = file_get_contents($url);
        $mpdf->WriteHTML($this->core->setPrintCss(),\Mpdf\HTMLParserMode::HEADER_CSS);
        $mpdf->WriteHTML($css);
        $mpdf->WriteHTML($html);
    
        // Output a PDF file save to server
        $mpdf->Output(UPLOADS.'/invoices/'.$result['kd_billing'].'.pdf','F');
                
        echo $this->draw('billing.besar.html', ['wagateway' => $this->settings->get('wagateway'), 'billing' => $result, 'billing_besar_detail' => $result_detail, 'pasien' => $pasien, 'qrCode' => $qrCode, 'fullname' => $this->core->getUserInfo('fullname', null, true)]);
        break;
        case "kecil":
        $result = $this->db('mlite_billing')->where('no_rawat', $_GET['no_rawat'])->like('kd_billing', 'RJ%')->desc('id_billing')->oneArray();
        $reg_periksa = $this->db('reg_periksa')->where('no_rawat', $_GET['no_rawat'])->oneArray();
        $pasien = $this->db('pasien')->where('no_rkm_medis', $reg_periksa['no_rkm_medis'])->oneArray();
        echo $this->draw('billing.kecil.html', ['billing' => $result, 'pasien' => $pasien, 'fullname' => $this->core->getUserInfo('fullname', null, true)]);
        break;
      }
      exit();
    }

    public function postKirimEmail() {
      $email = $_POST['email'];
      $nama_lengkap = $_POST['receiver'];
      $file = $_POST['file'];
      $this->sendEmail($email, $nama_lengkap, $file);
      exit();
    }

    private function sendEmail($email, $receiver, $file)
    {
      $binary_content = file_get_contents($file);

      if ($binary_content === false) {
         throw new Exception("Could not fetch remote content from: '$file'");
      }

	    $mail = new PHPMailer(true);
      $temp  = @file_get_contents(MODULES."/kasir_rawat_jalan/email/email.send.html");

      $temp  = str_replace("{SITENAME}", $this->core->settings->get('settings.nama_instansi'), $temp);
      $temp  = str_replace("{ADDRESS}", $this->core->settings->get('settings.alamat')." - ".$this->core->settings->get('settings.kota'), $temp);
      $temp  = str_replace("{TELP}", $this->core->settings->get('settings.nomor_telepon'), $temp);
      //$temp  = str_replace("{NUMBER}", $number, $temp);

	    //$mail->SMTPDebug = SMTP::DEBUG_SERVER; // for detailed debug output
      $mail->isSMTP();
      $mail->Host = $this->settings->get('api.apam_smtp_host');
      $mail->SMTPAuth = true;
      $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
      $mail->Port = $this->settings->get('api.apam_smtp_port');

      $mail->Username = $this->settings->get('api.apam_smtp_username');
      $mail->Password = $this->settings->get('api.apam_smtp_password');

      // Sender and recipient settings
      $mail->setFrom($this->core->settings->get('settings.email'), $this->core->settings->get('settings.nama_instansi'));
      $mail->addAddress($email, $receiver);
      $mail->AddStringAttachment($binary_content, "invoice.pdf", $encoding = 'base64', $type = 'application/pdf');

      // Setting the email content
      $mail->IsHTML(true);
      $mail->Subject = "Detail pembayaran anda di ".$this->core->settings->get('settings.nama_instansi');
      $mail->Body = $temp;

      $mail->send();
    }

    public function postCekWaktu()
    {
      echo date('H:i:s');
      exit();
    }

    public function getJavascript()
    {
        header('Content-type: text/javascript');
        echo $this->draw(MODULES.'/kasir_rawat_jalan/js/admin/kasir_rawat_jalan.js');
        exit();
    }

    private function _addHeaderFiles()
    {
        $this->core->addCSS(url('assets/css/dataTables.bootstrap.min.css'));
        $this->core->addJS(url('assets/jscripts/jquery.dataTables.min.js'));
        $this->core->addJS(url('assets/jscripts/dataTables.bootstrap.min.js'));
        $this->core->addCSS(url('assets/css/bootstrap-datetimepicker.css'));
        $this->core->addJS(url('assets/jscripts/moment-with-locales.js'));
        $this->core->addJS(url('assets/jscripts/bootstrap-datetimepicker.js'));
        $this->core->addJS(url([ADMIN, 'kasir_rawat_jalan', 'javascript']), 'footer');
    }

}
