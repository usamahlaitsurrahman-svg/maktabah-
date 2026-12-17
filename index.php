<?php
/*
 * Maktabah: server kecil untuk form pinjam dan rekap pinjaman.
 * PENTING: ganti KUNCI_PENGELOLA dengan kata kunci rahasiamu sendiri sebelum diunggah.
 */
const KUNCI_PENGELOLA = '168712';
const FOLDER_DATA     = __DIR__ . '/data';
const FILE_REKAP      = FOLDER_DATA . '/rekap.json';

function bersih($teks) {
    return trim(str_replace(["\r", "\n"], ' ', (string) $teks));
}

function siapkan_folder() {
    if (!is_dir(FOLDER_DATA)) {
        mkdir(FOLDER_DATA, 0750, true);
        file_put_contents(FOLDER_DATA . '/.htaccess', "Require all denied\n");
    }
}

function baca_rekap() {
    if (!is_file(FILE_REKAP)) return [];
    $isi = json_decode((string) file_get_contents(FILE_REKAP), true);
    return is_array($isi) ? $isi : [];
}

function simpan_rekap(array $daftar) {
    siapkan_folder();
    file_put_contents(FILE_REKAP, json_encode(array_values($daftar), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
}

function kirim_json($data, $kode = 200) {
    http_response_code($kode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function buat_id() {
    return bin2hex(random_bytes(8));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    // Permintaan pinjam dari pengunjung: masuk rekap dengan status Menunggu
    if ($aksi === 'pinjam') {
        $judul   = bersih($_POST['judul'] ?? '');
        $nama    = bersih($_POST['nama'] ?? '');
        $kontak  = bersih($_POST['kontak'] ?? '');
        $tanggal = bersih($_POST['tanggal'] ?? '');
        $jenis   = ($_POST['jenis'] ?? '') === 'tunggu' ? 'Daftar tunggu' : 'Permintaan pinjam';

        if ($judul === '' || $nama === '' || $kontak === '') {
            kirim_json(['ok' => false, 'pesan' => 'Data belum lengkap.'], 400);
        }

        $daftar = baca_rekap();
        array_unshift($daftar, [
            'id'      => buat_id(),
            'waktu'   => date('c'),
            'jenis'   => $jenis,
            'judul'   => $judul,
            'nama'    => $nama,
            'kontak'  => $kontak,
            'tanggal' => $tanggal !== '' ? $tanggal : 'belum ditentukan',
            'status'  => 'menunggu',
        ]);
        simpan_rekap($daftar);
        kirim_json(['ok' => true, 'pesan' => 'Permintaan tercatat.']);
    }

    // Aksi pengelola: wajib memakai kunci
    if (in_array($aksi, ['daftar', 'catat', 'ubah', 'hapus'], true)) {
        $kunci = (string) ($_POST['kunci'] ?? '');
        if (KUNCI_PENGELOLA === '' || !hash_equals(KUNCI_PENGELOLA, $kunci)) {
            kirim_json(['ok' => false, 'pesan' => 'Kunci pengelola tidak cocok.'], 403);
        }

        if ($aksi === 'daftar') {
            kirim_json(['ok' => true, 'data' => baca_rekap()]);
        }

        // Catatan langsung dari pengelola, misalnya pengunjung datang ke meja layanan
        if ($aksi === 'catat') {
            $judul   = bersih($_POST['judul'] ?? '');
            $nama    = bersih($_POST['nama'] ?? '');
            $tanggal = bersih($_POST['tanggal'] ?? '');
            if ($judul === '' || $nama === '') {
                kirim_json(['ok' => false, 'pesan' => 'Isi judul dan nama peminjam.'], 400);
            }
            $daftar = baca_rekap();
            array_unshift($daftar, [
                'id'      => buat_id(),
                'waktu'   => date('c'),
                'jenis'   => 'Dicatat pengelola',
                'judul'   => $judul,
                'nama'    => $nama,
                'kontak'  => '-',
                'tanggal' => $tanggal !== '' ? $tanggal : 'belum ditentukan',
                'status'  => 'dipinjam',
            ]);
            simpan_rekap($daftar);
            kirim_json(['ok' => true]);
        }

        $id = (string) ($_POST['id'] ?? '');
        if (!preg_match('/^[a-f0-9]{16}$/', $id)) {
            kirim_json(['ok' => false, 'pesan' => 'ID tidak valid.'], 400);
        }

        if ($aksi === 'ubah') {
            $status = (string) ($_POST['status'] ?? '');
            if (!in_array($status, ['dipinjam', 'dikembalikan'], true)) {
                kirim_json(['ok' => false, 'pesan' => 'Status tidak valid.'], 400);
            }
            $daftar = baca_rekap();
            foreach ($daftar as &$r) {
                if (($r['id'] ?? '') === $id) {
                    $r['status'] = $status;
                }
            }
            unset($r);
            simpan_rekap($daftar);
            kirim_json(['ok' => true]);
        }

        // hapus
        simpan_rekap(array_filter(baca_rekap(), fn($r) => ($r['id'] ?? '') !== $id));
        kirim_json(['ok' => true]);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Maktabah — Perpustakaan Umum</title>
<meta name="claude:search" content="Halaman perpustakaan umum Maktabah di Cileungsi, Kabupaten Bogor. Setelah masuk dengan email dan kata sandi, pengunjung bisa menjelajahi koleksi buku, mencari judul atau pengarang, melihat jam buka, memilih kartu anggota, dan mengirim pesan ke pengelola. Tampilan hangat bernuansa kertas dengan animasi halus saat menggulir.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500..700&family=Source+Sans+3:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
  :root{
    --paper: #f7f1e6;
    --paper-dim: #efe6d4;
    --card: #fffdf8;
    --ink: #2a2119;
    --ink-soft: #5a4f42;
    --pine: #2f4538;
    --pine-deep: #203024;
    --oxblood: #8a3b34;
    --brass: #b5893f;
    --line: #d8cbb0;
    --font-display: "Fraunces", "Georgia", serif;
    --font-body: "Source Sans 3", "Segoe UI", sans-serif;
  }

  *{ box-sizing: border-box; }
  html{ scroll-behavior: smooth; }

  body{
    margin:0;
    background: var(--paper);
    color: var(--ink);
    font-family: var(--font-body);
    line-height: 1.6;
  }

  @media (prefers-reduced-motion: reduce){
    html{ scroll-behavior: auto; }
    *{ animation-duration: 0.001ms !important; transition-duration: 0.001ms !important; }
  }

  /* ---------- SAFE AREA, LENIS & ANIMASI ---------- */
  :root{
    padding-top: env(safe-area-inset-top, 0px);
    padding-bottom: env(safe-area-inset-bottom, 0px);
  }
  html{ scroll-padding-top: env(safe-area-inset-top, 0px); }
  body::before{
    content:"";
    position: fixed;
    inset: 0 0 auto;
    height: env(safe-area-inset-top, 0px);
    background: var(--paper);
    z-index: 10;
  }
  html.lenis, html.lenis body{ height: auto; }
  .lenis.lenis-smooth{ scroll-behavior: auto !important; }
  .lenis.lenis-stopped{ overflow: hidden; }
  .word{
    display: inline-block;
    overflow: hidden;
    vertical-align: top;
    padding: 0.08em 0 0.12em;
    margin: -0.08em 0 -0.12em;
  }
  .word-in{ display: inline-block; }

  /* ---------- LOGIN GATE ---------- */
  .login-gate{
    position: fixed; inset: 0;
    z-index: 200;
    background:
      radial-gradient(circle at 12% 8%, rgba(181,137,63,0.2), transparent 42%),
      var(--pine-deep);
    display: flex; flex-direction: column; align-items: center; justify-content: center;
    gap: 28px;
    padding: 24px;
  }
  .login-gate::after{
    content: "";
    position: absolute; left: 0; right: 0; bottom: 0;
    height: 6px;
    background: var(--brass);
  }
  .login-gate.hidden, html.authed .login-gate{ display: none; }
  .login-card{
    width: 100%; max-width: 400px;
    background: var(--card);
    border-top: 4px solid var(--brass);
    border-radius: 4px;
    padding: 36px 32px 32px;
    box-shadow: 0 30px 60px -30px rgba(0,0,0,0.6);
  }
  .login-brand{
    display: flex; align-items: center; gap: 10px;
    font-family: var(--font-display);
    font-size: 1.1rem;
    font-weight: 600;
    color: var(--pine-deep);
    margin-bottom: 18px;
  }
  .login-foot{ margin: 0; font-size: 0.8rem; color: #9c937e; letter-spacing: 0.02em; text-align: center; }
  .login-card h1{
    font-family: var(--font-display);
    font-size: 1.6rem;
    color: var(--pine-deep);
    margin: 0 0 6px;
  }
  .login-card .lead{ color: var(--ink-soft); font-size: 0.92rem; margin: 0 0 22px; }
  .login-card .contact-form{ gap: 14px; max-width: none; }
  .login-card button.btn{ width: 100%; cursor: pointer; }

  /* ---------- TOMBOL KELUAR ---------- */
  .logout-btn{
    background: none;
    border: none;
    border-bottom: 2px solid transparent;
    padding: 0 0 3px;
    font-family: var(--font-body);
    font-size: 0.95rem;
    color: var(--ink-soft);
    cursor: pointer;
    transition: border-color .2s, color .2s;
  }
  .logout-btn:hover{ color: var(--pine-deep); border-color: var(--brass); }
  @media (max-width: 760px){
    .logout-btn{ display: block; width: 100%; text-align: left; padding: 14px 24px; border-bottom: 1px solid var(--line); border-radius: 0; }
  }

  a{ color: inherit; }
  img{ max-width: 100%; display:block; }

  :focus-visible{
    outline: 3px solid var(--brass);
    outline-offset: 2px;
  }

  .wrap{
    max-width: 1120px;
    margin: 0 auto;
    padding: 0 24px;
  }

  /* ---------- HEADER ---------- */
  header{
    position: sticky;
    top: env(safe-area-inset-top, 0px);
    z-index: 50;
    background: rgba(247,241,230,0.92);
    backdrop-filter: blur(6px);
    border-bottom: 1px solid var(--line);
  }
  .navbar{
    display:flex;
    align-items:center;
    justify-content: space-between;
    padding: 16px 24px;
    max-width: 1120px;
    margin: 0 auto;
  }
  .brand{
    display:flex;
    align-items:center;
    gap:10px;
    font-family: var(--font-display);
    font-size: 1.3rem;
    font-weight: 600;
    color: var(--pine-deep);
    text-decoration:none;
  }
  .brand-mark{
    width: 34px; height: 34px;
    border: 2px solid var(--pine-deep);
    border-radius: 50%;
    display:flex; align-items:center; justify-content:center;
    font-family: var(--font-display);
    font-size: 1rem;
  }
  nav.links{
    display:flex;
    gap: 28px;
    list-style:none;
    margin:0; padding:0;
  }
  nav.links a{
    text-decoration:none;
    font-size: 0.95rem;
    color: var(--ink-soft);
    padding-bottom: 3px;
    border-bottom: 2px solid transparent;
    transition: border-color .2s, color .2s;
  }
  nav.links a:hover{ color: var(--pine-deep); border-color: var(--brass); }
  .menu-btn{
    display:none;
    background:none;
    border: 1px solid var(--line);
    border-radius: 6px;
    padding: 8px 10px;
    font-size: 1.1rem;
    cursor:pointer;
  }

  @media (max-width: 760px){
    nav.links{
      position:absolute;
      top: 100%; left:0; right:0;
      background: var(--paper);
      flex-direction:column;
      gap: 0;
      border-bottom: 1px solid var(--line);
      max-height: 0;
      overflow:hidden;
      transition: max-height .25s ease;
    }
    nav.links.open{ max-height: 320px; }
    nav.links a{
      padding: 14px 24px;
      border-bottom: 1px solid var(--line);
      width:100%;
    }
    .menu-btn{ display:block; }
  }

  /* ---------- HERO ---------- */
  .hero{
    padding: 72px 0 56px;
    border-bottom: 1px solid var(--line);
  }
  .hero-grid{
    display:grid;
    grid-template-columns: 1.1fr 0.9fr;
    gap: 48px;
    align-items:center;
  }
  @media (max-width: 860px){
    .hero-grid{ grid-template-columns: 1fr; }
  }
  .eyebrow-line{
    display:flex; align-items:center; gap: 10px;
    color: var(--oxblood);
    font-size: 0.85rem;
    margin-bottom: 18px;
  }
  .eyebrow-line::before{
    content:"";
    width: 28px; height: 1px;
    background: var(--oxblood);
  }
  h1.headline{
    font-family: var(--font-display);
    font-weight: 600;
    font-size: clamp(2.2rem, 4.6vw, 3.4rem);
    line-height: 1.08;
    margin: 0 0 20px;
    color: var(--pine-deep);
  }
  .hero p.lead{
    font-size: 1.08rem;
    color: var(--ink-soft);
    max-width: 46ch;
    margin: 0 0 28px;
  }
  .hero-actions{ display:flex; gap: 14px; flex-wrap:wrap; }

  .btn{
    display:inline-block;
    font-family: var(--font-body);
    font-size: 0.95rem;
    font-weight: 600;
    padding: 13px 22px;
    border-radius: 3px;
    text-decoration:none;
    cursor:pointer;
    border: 1px solid transparent;
    transition: transform .15s ease, background .2s ease;
  }
  .btn:hover{ transform: translateY(-1px); }
  .btn-primary{ background: var(--pine-deep); color: #fdf9ee; }
  .btn-primary:hover{ background: var(--pine); }
  .btn-outline{ background:transparent; border-color: var(--pine-deep); color: var(--pine-deep); }
  .btn-outline:hover{ background: var(--pine-deep); color:#fdf9ee; }

  /* card-catalog visual */
  .catalog-card{
    background: var(--card);
    border: 1px solid var(--line);
    box-shadow: 6px 6px 0 var(--brass);
    padding: 26px 28px;
    font-family: "Courier New", monospace;
    font-size: 0.92rem;
    color: var(--ink-soft);
    position: relative;
  }
  .catalog-card .tab{
    position:absolute; top:-14px; left: 24px;
    background: var(--oxblood);
    color: #fff;
    font-family: var(--font-body);
    font-size: 0.72rem;
    letter-spacing: 0.03em;
    padding: 5px 12px;
    border-radius: 2px;
  }
  .catalog-card dl{ margin: 14px 0 0; }
  .catalog-card dt{ color: var(--pine-deep); font-weight:700; margin-top: 10px; }
  .catalog-card dd{ margin: 2px 0 0; }
  .catalog-card .call-number{
    margin-top: 18px;
    padding-top: 14px;
    border-top: 1px dashed var(--line);
    font-size: 1.05rem;
    color: var(--pine-deep);
    font-weight: 700;
  }

  /* ---------- SECTION HEADINGS ---------- */
  section{ padding: 64px 0; }
  .section-head{
    display:flex;
    justify-content:space-between;
    align-items:flex-end;
    gap: 24px;
    margin-bottom: 34px;
    flex-wrap: wrap;
  }
  .section-head h2{
    font-family: var(--font-display);
    font-size: clamp(1.6rem, 3vw, 2.1rem);
    color: var(--pine-deep);
    margin: 0;
  }
  .section-head p{
    color: var(--ink-soft);
    max-width: 40ch;
    margin: 0;
  }

  /* ---------- STATS ---------- */
  .stats-strip{
    background: var(--pine-deep);
    color: #efe7d5;
    padding: 40px 0;
  }
  .stats-grid{
    display:grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
    text-align:center;
  }
  @media (max-width: 700px){ .stats-grid{ grid-template-columns: repeat(2, 1fr); } }
  .stat-num{
    font-family: var(--font-display);
    font-size: 2.1rem;
    color: #e7c98a;
  }
  .stat-label{ font-size: 0.85rem; color: #c9c0aa; margin-top: 4px; }

  /* ---------- KOLEKSI / KATALOG ---------- */
  .catalog-toolbar{
    display:flex;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 14px;
    align-items:center;
  }
  .search-box{
    flex: 1 1 260px;
    display:flex;
    align-items:center;
    gap: 8px;
    background: var(--card);
    border: 1px solid var(--line);
    border-radius: 4px;
    padding: 10px 14px;
  }
  .search-box input{
    border:none; outline:none; background:transparent;
    font-family: var(--font-body); font-size: 0.95rem;
    width:100%; color: var(--ink);
  }
  .filter-chip{
    border: 1px solid var(--line);
    background: var(--card);
    color: var(--ink-soft);
    padding: 9px 16px;
    border-radius: 20px;
    font-size: 0.85rem;
    cursor:pointer;
    transition: background .2s, color .2s, border-color .2s;
  }
  .filter-chip[aria-pressed="true"]{
    background: var(--pine-deep);
    border-color: var(--pine-deep);
    color: #fdf9ee;
  }

  .book-grid{
    display:grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: 22px;
  }
  .book-card{
    background: var(--card);
    border: 1px solid var(--line);
    border-radius: 4px;
    padding: 20px;
    cursor: pointer;
    transition: box-shadow .2s ease, border-color .2s ease;
  }
  .book-card:hover, .book-card:focus-visible{
    border-color: var(--brass);
    box-shadow: 0 18px 28px -18px rgba(42,33,25,0.5);
  }
  /* ---------- SAMPUL BUKU (ilustrasi) ---------- */
  .book-cover{
    position: relative;
    overflow: hidden;
    aspect-ratio: 3 / 4;
    border-radius: 2px 4px 4px 2px;
    padding: 18px 18px 16px 24px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    box-shadow: inset 7px 0 0 rgba(0,0,0,0.16), 0 8px 16px -12px rgba(42,33,25,0.55);
    margin-bottom: 16px;
  }
  .book-cover::after{
    content: "";
    position: absolute;
    right: -34px; bottom: -34px;
    width: 120px; height: 120px;
    border-radius: 50%;
    border: 1px solid currentColor;
    opacity: 0.22;
  }
  .book-art{
    position: absolute;
    left: 50%; top: 56%;
    width: 62%;
    height: auto;
    transform: translate(-50%, -50%);
    z-index: 0;
    pointer-events: none;
  }
  .book-cover-title{
    font-family: var(--font-display);
    font-size: 1.08rem;
    line-height: 1.22;
    position: relative;
    z-index: 1;
    hyphens: auto;
  }
  .book-cover-author{
    font-size: 0.74rem;
    opacity: 0.85;
    position: relative;
    z-index: 1;
  }

  .book-genre{
    font-size: 0.72rem;
    color: var(--oxblood);
    margin-bottom: 6px;
  }
  .book-title{
    font-family: var(--font-display);
    font-size: 1.08rem;
    color: var(--pine-deep);
    margin: 0 0 4px;
  }
  .book-author{ font-size: 0.88rem; color: var(--ink-soft); margin:0; }
  .book-status{
    display:inline-block;
    margin-top: 12px;
    font-size: 0.76rem;
    padding: 3px 10px;
    border-radius: 12px;
  }
  .status-tersedia{ background: #e4ecdf; color: #2f4538; }
  .status-dipinjam{ background: #f1e2df; color: #8a3b34; }

  .empty-state{
    text-align:center;
    padding: 48px 20px;
    color: var(--ink-soft);
    border: 1px dashed var(--line);
    border-radius: 6px;
    display:none;
  }

  /* ---------- MODAL ---------- */
  .modal-backdrop{
    position: fixed; inset:0;
    background: rgba(32,26,20,0.55);
    display:none;
    align-items:center;
    justify-content:center;
    padding: 20px;
    z-index: 100;
  }
  .modal-backdrop.open{ display:flex; }
  .modal{
    background: var(--paper);
    max-width: 480px;
    width:100%;
    border-radius: 6px;
    padding: 32px;
    position: relative;
    border: 1px solid var(--line);
  }
  .modal-close{
    position:absolute; top: 14px; right:14px;
    background:none; border:none;
    font-size: 1.3rem;
    cursor:pointer;
    color: var(--ink-soft);
    line-height:1;
    padding: 6px;
  }
  .modal h3{
    font-family: var(--font-display);
    color: var(--pine-deep);
    font-size: 1.4rem;
    margin: 6px 0 4px;
  }
  .modal .modal-author{ color: var(--ink-soft); margin: 0 0 18px; }
  .modal-meta{ display:grid; grid-template-columns: 1fr 1fr; gap: 12px 20px; margin-bottom: 20px;}
  .modal-meta div{ font-size: 0.86rem; }
  .modal-meta span{ display:block; color: var(--ink-soft); font-size: 0.75rem; margin-bottom:2px; }
  .modal-desc{ font-size: 0.94rem; color: var(--ink-soft); margin-bottom: 22px; }

  /* ---------- KEANGGOTAAN ---------- */
  .membership-grid{
    display:grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 22px;
  }
  @media (max-width: 860px){ .membership-grid{ grid-template-columns: 1fr; } }
  .member-card{
    background: var(--card);
    border: 1px solid var(--line);
    padding: 28px;
    border-radius: 4px;
    border-top: 4px solid var(--pine-deep);
  }
  .member-card.featured{ border-top-color: var(--brass); }
  .member-card{ transition: box-shadow .3s ease; }
  .member-card:hover{ box-shadow: 0 18px 28px -18px rgba(42,33,25,0.5); }
  .member-card h3{
    font-family: var(--font-display);
    color: var(--pine-deep);
    margin: 0 0 6px;
  }
  .member-price{
    font-size: 1.7rem;
    font-family: var(--font-display);
    color: var(--ink);
    margin: 12px 0 18px;
  }
  .member-price small{ font-size: 0.9rem; color: var(--ink-soft); font-family: var(--font-body); }
  .member-card ul{ padding-left: 18px; margin: 0 0 22px; color: var(--ink-soft); font-size: 0.9rem; }
  .member-card li{ margin-bottom: 8px; }

  /* ---------- JAM & LOKASI ---------- */
  .info-split{
    display:grid;
    grid-template-columns: 1fr 1fr;
    gap: 40px;
  }
  @media (max-width: 800px){ .info-split{ grid-template-columns: 1fr; } }
  table.hours{ width:100%; border-collapse: collapse; }
  table.hours td{
    padding: 12px 0;
    border-bottom: 1px solid var(--line);
    font-size: 0.95rem;
  }
  table.hours td:last-child{ text-align:right; color: var(--ink-soft); }
  .map-block{
    background: var(--paper-dim);
    border: 1px solid var(--line);
    border-radius: 6px;
    padding: 28px;
  }
  .map-block p{ margin: 4px 0; font-size: 0.94rem; color: var(--ink-soft); }
  .map-block h4{ font-family: var(--font-display); color: var(--pine-deep); margin: 0 0 12px; }

  /* ---------- KONTAK / FORM ---------- */
  .contact-form{
    display:grid;
    gap: 16px;
    max-width: 560px;
  }
  .form-row{ display:grid; gap: 6px; }
  .form-row label{ font-size: 0.85rem; color: var(--ink-soft); }
  .form-row input, .form-row textarea{
    font-family: var(--font-body);
    font-size: 0.95rem;
    padding: 11px 13px;
    border: 1px solid var(--line);
    border-radius: 4px;
    background: var(--card);
    color: var(--ink);
    resize: vertical;
  }
  .form-row input:focus, .form-row textarea:focus{
    border-color: var(--brass);
  }
  .form-msg{
    font-size: 0.9rem;
    padding: 12px 14px;
    border-radius: 4px;
    display:none;
  }
  .form-msg.show{ display:block; }
  .form-msg.ok{ background:#e4ecdf; color:#2f4538; }
  .form-msg.err{ background:#f1e2df; color:#8a3b34; }

  /* ---------- FOOTER ---------- */
  footer{
    background: var(--pine-deep);
    color: #cfc7b3;
    padding: 56px 0 28px;
  }
  .footer-grid{
    display: grid;
    grid-template-columns: 1.4fr 1fr 1.3fr 1fr;
    gap: 36px;
    margin-bottom: 36px;
  }
  @media (max-width: 860px){ .footer-grid{ grid-template-columns: 1fr 1fr; } }
  @media (max-width: 520px){ .footer-grid{ grid-template-columns: 1fr; gap: 28px; } }
  footer h5{
    display: flex; align-items: center; gap: 10px;
    color: #efe7d5; font-family: var(--font-display); font-weight: 600;
    margin: 0 0 12px; font-size: 1.1rem;
  }
  footer .brand-mark{ border-color: #e7c98a; color: #efe7d5; width: 30px; height: 30px; font-size: 0.9rem; }
  footer p{ font-size: 0.88rem; margin: 0; max-width: 36ch; line-height: 1.65; }
  .footer-contact{ margin-top: 10px !important; }
  .footer-links, .footer-hours{ list-style: none; margin: 0; padding: 0; font-size: 0.88rem; }
  .footer-links li{ margin-bottom: 8px; }
  .footer-links a{ text-decoration: none; }
  .footer-links a:hover{ color: #efe7d5; text-decoration: underline; text-underline-offset: 3px; }
  .footer-hours li{ display: flex; justify-content: space-between; gap: 12px; padding: 7px 0; border-bottom: 1px solid rgba(255,255,255,0.1); }
  .footer-hours li:last-child{ border-bottom: none; }
  .footer-bottom{
    border-top: 1px solid rgba(255,255,255,0.12);
    padding-top: 18px;
    font-size: 0.8rem;
    color: #9c937e;
    display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap;
  }
  .footer-bottom a{ color: #cfc7b3; text-decoration: none; }
  .footer-bottom a:hover{ color: #efe7d5; text-decoration: underline; }
  /* ---------- POLISH: KATALOG, MODAL, RITME ---------- */
  #filterChips{ margin-bottom: 28px; }
  .filter-chip:hover{ border-color: var(--brass); color: var(--pine-deep); }
  .band{
    background: var(--paper-dim);
    border-top: 1px solid var(--line);
    border-bottom: 1px solid var(--line);
  }
  section[id]{ scroll-margin-top: 76px; }
  .modal-head{
    display: grid;
    grid-template-columns: 104px 1fr;
    gap: 20px;
    align-items: end;
    margin-bottom: 22px;
  }
  .modal-info{ padding-right: 24px; }
  .modal-info h3{ margin-top: 4px; }
  .modal-head .modal-author{ margin: 0; }
  .modal-cover .book-cover{ margin: 0; padding: 12px 10px 10px 14px; }
  .modal-cover .book-cover-title{ font-size: 0.78rem; }
  .modal-cover .book-cover-author{ font-size: 0.6rem; }
  .modal-cover .book-art{ width: 56%; top: 58%; }
  @media (max-width: 640px){
    section{ padding: 48px 0; }
    .hero{ padding: 44px 0 40px; }
  }
  /* ---------- DASHBOARD ---------- */
  .dash-date{ font-size: 0.92rem; margin: 0; }
  .kpi-grid{ display: grid; grid-template-columns: repeat(4, 1fr); gap: 18px; margin-bottom: 18px; }
  @media (max-width: 860px){ .kpi-grid{ grid-template-columns: repeat(2, 1fr); } }
  .kpi{ background: var(--card); border: 1px solid var(--line); border-top: 3px solid var(--pine); border-radius: 4px; padding: 20px 22px; }
  .kpi-label{ font-size: 0.8rem; color: var(--ink-soft); }
  .kpi-value{ font-family: var(--font-display); font-size: 2rem; line-height: 1.1; color: var(--pine-deep); margin-top: 6px; }
  .kpi-note{ font-size: 0.8rem; color: var(--ink-soft); margin-top: 4px; }
  .dash-grid{ display: grid; grid-template-columns: 1.2fr 1fr; gap: 18px; }
  @media (max-width: 860px){ .dash-grid{ grid-template-columns: 1fr; } }
  .dash-panel{ background: var(--card); border: 1px solid var(--line); border-radius: 4px; padding: 24px; }
  .dash-panel h3{ font-family: var(--font-display); font-size: 1.15rem; color: var(--pine-deep); margin: 0 0 16px; }
  .bar-row{ display: grid; grid-template-columns: 92px 1fr 24px; gap: 12px; align-items: center; font-size: 0.88rem; margin-bottom: 12px; }
  .bar-row > span:last-child{ text-align: right; color: var(--ink-soft); }
  .bar-track{ height: 8px; background: var(--paper-dim); border-radius: 4px; overflow: hidden; }
  .bar-fill{ height: 100%; background: var(--pine); border-radius: 4px; }
  .loan-list{ list-style: none; margin: 0; padding: 0; }
  .loan-list li{ display: flex; justify-content: space-between; gap: 12px; padding: 12px 0; border-bottom: 1px solid var(--line); font-size: 0.92rem; }
  .loan-list li:last-child{ border-bottom: none; }
  .loan-list small{ display: block; color: var(--ink-soft); font-size: 0.8rem; }
  .loan-list li > span:last-child{ color: var(--ink-soft); text-align: right; }
  /* ---------- REKAP PEMINJAMAN ---------- */
  .recap{ margin-top: 18px; }
  .recap-form{
    display: grid;
    grid-template-columns: 1.4fr 1fr 1fr auto;
    gap: 14px;
    align-items: end;
    margin-bottom: 20px;
  }
  @media (max-width: 860px){ .recap-form{ grid-template-columns: 1fr; } }
  .recap-form .form-msg{ grid-column: 1 / -1; }
  .recap-form input, .recap-form select{ width: 100%; }
  .form-row select{
    font-family: var(--font-body);
    font-size: 0.95rem;
    padding: 11px 13px;
    border: 1px solid var(--line);
    border-radius: 4px;
    background: var(--card);
    color: var(--ink);
  }
  .row-end{ display: flex; align-items: center; gap: 10px; }
  .pill{ display: inline-block; font-size: 0.76rem; padding: 3px 10px; border-radius: 12px; white-space: nowrap; }
  .mini-btn{
    font-family: var(--font-body);
    font-size: 0.8rem;
    background: none;
    border: 1px solid var(--pine-deep);
    color: var(--pine-deep);
    border-radius: 3px;
    padding: 5px 10px;
    cursor: pointer;
    white-space: nowrap;
  }
  .mini-btn:hover{ background: var(--pine-deep); color: #fdf9ee; }
  .mini-danger{ border-color: var(--oxblood); color: var(--oxblood); }
  .mini-danger:hover{ background: var(--oxblood); color: #fdf9ee; }
  /* ---------- PREMIUM: SIDEBAR, TOPBAR & TAMPILAN ---------- */
  :root{
    --gold: #d9b26a;
    --sidebar-w: 264px;
    --shadow-sm: 0 1px 2px rgba(32,26,20,0.06), 0 6px 16px -10px rgba(32,26,20,0.22);
    --shadow-lg: 0 30px 60px -28px rgba(32,26,20,0.4);
  }
  body{ -webkit-font-smoothing: antialiased; }
  h1.headline{ letter-spacing: -0.025em; }
  .section-head h2, .login-card h1, .modal h3, .member-card h3{ letter-spacing: -0.01em; }
  .app-main{ min-height: 100vh; margin-left: var(--sidebar-w); }

  /* sidebar */
  .sidebar{
    position: fixed; top: 0; bottom: 0; left: 0;
    width: var(--sidebar-w);
    z-index: 120;
    display: flex; flex-direction: column; gap: 26px;
    padding: 30px 22px 26px;
    background: linear-gradient(180deg, #27402f 0%, #1b2d22 100%);
    color: #d8cfba;
    box-shadow: inset -1px 0 0 rgba(217,178,106,0.18);
    overflow-y: auto;
    transition: transform .35s cubic-bezier(.22,1,.36,1);
  }
  .sidebar .brand{ color: #fdf9ee; font-size: 1.25rem; padding: 0 6px; }
  .sidebar .brand-mark{ border-color: var(--gold); color: var(--gold); }
  .side-label{ margin: 0 6px; font-size: 0.72rem; letter-spacing: 0.14em; text-transform: uppercase; color: #9fb09a; }
  .sidebar nav.links{
    position: static; max-height: none; overflow: visible; transition: none;
    background: none; border: none;
    display: flex; flex-direction: column; gap: 4px; flex: 1;
  }
  .sidebar nav.links a{
    display: flex; align-items: center;
    padding: 11px 14px;
    border: none; border-radius: 10px;
    font-size: 0.95rem;
    color: #d8cfba;
    transition: background .2s ease, color .2s ease;
  }
  .sidebar nav.links a:hover{ background: rgba(255,255,255,0.07); color: #fdf9ee; border: none; }
  .sidebar .logout-btn{
    margin-top: auto;
    display: block; width: 100%; text-align: left;
    padding: 11px 14px;
    border: 1px solid rgba(217,178,106,0.35); border-radius: 10px;
    background: transparent; color: var(--gold);
    font-size: 0.95rem;
  }
  .sidebar .logout-btn:hover{ background: rgba(217,178,106,0.12); color: #fdf9ee; border-color: var(--gold); }
  .side-foot{ margin: 0; padding: 0 6px; font-size: 0.78rem; line-height: 1.5; color: #8ea08a; }
  .side-scrim{ display: none; position: fixed; inset: 0; z-index: 110; background: rgba(20,28,22,0.45); }

  /* topbar */
  .topbar{
    position: sticky; top: env(safe-area-inset-top, 0px); z-index: 50;
    background: rgba(247,241,230,0.85);
    backdrop-filter: saturate(1.4) blur(10px);
    -webkit-backdrop-filter: saturate(1.4) blur(10px);
    border-bottom: 1px solid rgba(216,203,176,0.7);
    box-shadow: 0 10px 24px -22px rgba(32,26,20,0.45);
  }
  .topbar-inner{ display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 14px 32px; }
  .topbar-note{ font-size: 0.88rem; color: var(--ink-soft); }
  .topbar-mini{ display: none; font-family: var(--font-display); font-weight: 600; color: var(--pine-deep); }
  .menu-btn{
    display: none; align-items: center; justify-content: center;
    width: 42px; height: 42px; padding: 0;
    background: var(--card); border: 1px solid var(--line); border-radius: 10px;
    box-shadow: var(--shadow-sm);
    font-size: 1.1rem; color: var(--pine-deep); cursor: pointer;
  }
  @media (max-width: 1023px){
    .app-main{ margin-left: 0; }
    .sidebar{ transform: translateX(-104%); box-shadow: var(--shadow-lg); }
    .sidebar.open{ transform: none; }
    .sidebar.open + .side-scrim{ display: block; }
    .menu-btn{ display: inline-flex; }
    .topbar-inner{ padding: 12px 20px; }
  }
  @media (max-width: 640px){
    .topbar-note{ display: none; }
    .topbar-mini{ display: inline; }
  }

  /* permukaan & tombol */
  .btn{ border-radius: 8px; letter-spacing: 0.01em; }
  .btn-primary{ background: linear-gradient(180deg, #2f4538 0%, #203024 100%); box-shadow: 0 12px 22px -14px rgba(32,48,36,0.8); }
  .btn-primary:hover{ background: linear-gradient(180deg, #365041 0%, #26392c 100%); box-shadow: 0 16px 26px -14px rgba(32,48,36,0.9); }
  .btn-outline:hover{ box-shadow: 0 12px 22px -14px rgba(32,26,20,0.6); }
  .catalog-card{ border-radius: 6px; box-shadow: 10px 10px 0 var(--brass), var(--shadow-sm); }
  .search-box, .filter-chip{ box-shadow: var(--shadow-sm); }
  .book-card, .member-card, .kpi, .dash-panel, .login-card{ border-radius: 10px; box-shadow: var(--shadow-sm); }
  .stats-strip{ background: linear-gradient(180deg, #223427 0%, #1b2a20 100%); }
  footer{ background: linear-gradient(180deg, #1d2e23 0%, #15231a 100%); }
  .modal{ border-radius: 12px; box-shadow: var(--shadow-lg); }
  .modal-backdrop{ z-index: 300; backdrop-filter: blur(3px); -webkit-backdrop-filter: blur(3px); }
  section[id]{ scroll-margin-top: 92px; }
  /* ---------- PINJAMAN BUKU ---------- */
  .pinjam-steps{ list-style: none; margin: 0 0 24px; padding: 0; display: grid; grid-template-columns: repeat(3, 1fr); gap: 18px; }
  @media (max-width: 860px){ .pinjam-steps{ grid-template-columns: 1fr; } }
  .pinjam-steps li{ display: flex; gap: 14px; align-items: flex-start; background: var(--card); border: 1px solid var(--line); border-radius: 10px; padding: 20px; box-shadow: var(--shadow-sm); }
  .step-no{ flex: 0 0 34px; height: 34px; border-radius: 50%; background: var(--pine-deep); color: #fdf9ee; display: grid; place-items: center; font-family: var(--font-display); font-weight: 600; }
  .pinjam-steps strong{ display: block; margin-bottom: 4px; color: var(--pine-deep); }
  .pinjam-steps p{ margin: 0; font-size: 0.9rem; line-height: 1.6; color: var(--ink-soft); }
  /* ---------- FORM PERMINTAAN PINJAM ---------- */
  .request{ margin-bottom: 18px; }
  .request-lead{ margin: 0 0 18px; font-size: 0.92rem; line-height: 1.6; color: var(--ink-soft); }
  .request-form{ display: grid; grid-template-columns: 1fr 1fr; gap: 14px; align-items: end; }
  @media (max-width: 640px){ .request-form{ grid-template-columns: 1fr; } }
  .request-form input, .request-form select{ width: 100%; }
  .request-form .wide, .request-form .form-msg{ grid-column: 1 / -1; }
  /* ---------- NOTIFIKASI PERMINTAAN ---------- */
  .notif{ margin-top: 18px; }
  .notif-key{ display: grid; grid-template-columns: 1fr auto; gap: 14px; align-items: end; margin-bottom: 18px; }
  @media (max-width: 640px){ .notif-key{ grid-template-columns: 1fr; } }
  .notif-key input{ width: 100%; }
  .notif-key .form-msg{ grid-column: 1 / -1; }
  /* ---------- PROFIL ---------- */
  .profil-grid{ display: grid; grid-template-columns: 1.3fr 1fr; gap: 18px; }
  @media (max-width: 860px){ .profil-grid{ grid-template-columns: 1fr; } }
  .profil-card{ padding: 28px; }
  .profil-card p{ font-size: 0.95rem; line-height: 1.7; color: var(--ink-soft); margin: 0 0 12px; }
  .profil-person{ display: flex; flex-direction: column; align-items: center; text-align: center; }
  .avatar{
    width: 84px; height: 84px; border-radius: 50%;
    display: grid; place-items: center;
    background: linear-gradient(180deg, #2f4538 0%, #203024 100%);
    color: #fdf9ee; font-family: var(--font-display); font-size: 1.6rem; font-weight: 600;
    border: 3px solid var(--brass);
    margin-bottom: 14px;
  }
  .profil-card .profil-role{ color: var(--oxblood); font-weight: 600; margin-bottom: 10px; }
  .profil-mail{ margin-top: 8px; color: var(--pine-deep); word-break: break-all; }
  .sosmed{ display: flex; flex-direction: column; gap: 2px; padding: 8px 0; border-bottom: 1px dashed var(--line); }
  .sosmed:last-child{ border-bottom: none; }
  .sosmed-nama{ font-size: 0.78rem; color: var(--ink-soft); }
  a.sosmed-user{ font-weight: 700; color: var(--pine-deep); text-decoration: none; word-break: break-all; }
  a.sosmed-user:hover{ text-decoration: underline; text-underline-offset: 3px; }
  /* ---------- VANTA, HIGHLIGHT & FITUR ---------- */
  .hero{ position: relative; overflow: hidden; }
  .hero-bg{ position: absolute; inset: 0; z-index: 0; }
  .hero .wrap{ position: relative; z-index: 1; }
  .hw{ display: inline-block; white-space: nowrap; }
  .hc{ display: inline-block; }
  .hw.hl{
    background: linear-gradient(rgba(217,178,106,0.5), rgba(217,178,106,0.5)) no-repeat 0 82%;
    background-size: 0% 40%;
    padding: 0 0.06em;
  }
  .fitur-cards{ display: grid; grid-template-columns: repeat(3, 1fr); gap: 18px; }
  @media (max-width: 860px){ .fitur-cards{ grid-template-columns: 1fr; } }
  .fitur-card{ display: flex; flex-direction: column; align-items: center; text-align: center; }
  .fitur-visual{ position: relative; width: 100%; margin-bottom: 52px; }
  .fitur-visual svg{ display: block; width: 100%; height: auto; border-radius: 8px; }
  .fitur-visual .lottie-box{
    position: absolute; left: 50%; bottom: -44px; transform: translateX(-50%);
    width: 96px; height: 60px; padding: 4px; margin: 0;
    background: var(--card); border: 1px solid var(--line); border-radius: 50%;
    box-shadow: var(--shadow-sm);
  }
  .fitur-card h3{ font-family: var(--font-display); font-size: 1.1rem; color: var(--pine-deep); margin: 0 0 8px; }
  .fitur-card p{ margin: 0; font-size: 0.92rem; line-height: 1.65; color: var(--ink-soft); }
  /* ---------- LOGIN: label mengambang, pendar fokus, tombol morph, getar pegas ---------- */
  .login-form .field{ position: relative; }
  .login-form .field input{
    width: 100%;
    padding: 18px 14px 8px;
    border: 1px solid var(--line);
    border-radius: 8px;
    background: var(--card);
    font: inherit; font-size: 0.98rem; color: var(--ink);
    transition: border-color .25s ease, box-shadow .35s ease;
  }
  .login-form .field input:focus{
    outline: none;
    border-color: var(--brass);
    box-shadow: 0 0 0 4px rgba(181,137,63,0.16), 0 0 22px rgba(181,137,63,0.28);
  }
  .login-form .field label{
    position: absolute; left: 14px; top: 50%;
    transform: translateY(-50%);
    padding: 0 4px;
    background: var(--card);
    font-size: 0.95rem; color: var(--ink-soft);
    pointer-events: none;
    transition: top .25s ease, transform .25s ease, color .25s ease;
  }
  .login-form .field input:focus + label,
  .login-form .field input:not(:placeholder-shown) + label{
    top: 0;
    transform: translateY(-50%) scale(0.82);
    color: var(--pine);
  }
  .login-card .login-btn{
    position: relative; display: flex; align-items: center; justify-content: center;
    height: 50px; overflow: hidden;
    transition: width .35s cubic-bezier(.22,1,.36,1), border-radius .35s ease, background .3s ease;
  }
  .login-btn .btn-spinner, .login-btn .btn-check{
    position: absolute; width: 22px; height: 22px; opacity: 0;
    transition: opacity .2s ease;
  }
  .login-btn .btn-spinner{ border: 3px solid rgba(253,249,238,0.35); border-top-color: #fdf9ee; border-radius: 50%; }
  .login-btn .btn-check{ width: 26px; height: 26px; }
  .login-btn .btn-label{ transition: opacity .2s ease; }
  .login-card .login-btn.is-loading,
  .login-card .login-btn.is-success{ width: 50px; margin: 0 auto; border-radius: 50%; }
  .login-card .login-btn.is-loading .btn-label,
  .login-card .login-btn.is-success .btn-label{ opacity: 0; }
  .login-card .login-btn.is-loading .btn-spinner{ opacity: 1; animation: lgSpin .8s linear infinite; }
  .login-card .login-btn.is-success{ background: #3c7a4a; box-shadow: 0 10px 20px -12px rgba(60,122,74,0.8); }
  .login-card .login-btn.is-success .btn-check{ opacity: 1; }
  @keyframes lgSpin{ to{ transform: rotate(360deg); } }
  .login-card.shake{ animation: loginShake .6s cubic-bezier(.36,.07,.19,.97); }
  @keyframes loginShake{
    0%  { transform: translateX(0); }
    15% { transform: translateX(-12px); }
    30% { transform: translateX(10px); }
    45% { transform: translateX(-8px); }
    60% { transform: translateX(5px); }
    75% { transform: translateX(-3px); }
    100%{ transform: translateX(0); }
  }
  /* ---------- ANIMASI UMUM ---------- */
  html.js-reveal [data-reveal]{ opacity: 0; transition: opacity .7s ease, transform .7s cubic-bezier(.22,1,.36,1); transition-delay: var(--delay, 0ms); }
  html.js-reveal [data-reveal="up"]{ transform: translateY(28px); }
  html.js-reveal [data-reveal="down"]{ transform: translateY(-28px); }
  html.js-reveal [data-reveal="scale"]{ transform: scale(0.92); }
  html.js-reveal [data-reveal].is-in{ opacity: 1; transform: none; }
  .pinjam-steps li.is-in .step-no{ animation: bounceIn .6s ease-out .25s both; }
  @keyframes bounceIn{ 0%{ transform: scale(0.6); opacity: 0; } 60%{ transform: scale(1.08); opacity: 1; } 100%{ transform: scale(1); } }
  @keyframes alertDown{ from{ opacity: 0; transform: translateY(-10px); } to{ opacity: 1; transform: none; } }
  .form-msg.show{ animation: alertDown .35s ease both; }
  @keyframes floatY{ 0%, 100%{ transform: translateY(0); } 50%{ transform: translateY(-8px); } }
  .fitur-visual svg{ animation: floatY 5s ease-in-out infinite; }
  @keyframes pulseSoft{ 0%, 100%{ transform: scale(1); } 50%{ transform: scale(1.04); } }
  .hero .btn-primary{ animation: pulseSoft 2.6s ease-in-out infinite; }
  .btn{ transition: transform .25s ease, box-shadow .25s ease, background .25s ease; }
  .btn:hover{ transform: translateY(-2px); }
  .btn:active{ transform: translateY(0) scale(0.98); }
  @keyframes shimmer{ 100%{ transform: translateX(100%); } }
  .skel-row .skeleton{ display: block; position: relative; overflow: hidden; height: 44px; border-radius: 8px; background: var(--paper-dim); }
  .skel-row .skeleton::after{
    content: ""; position: absolute; inset: 0;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.65), transparent);
    transform: translateX(-100%);
    animation: shimmer 1.4s infinite;
  }
  .modal-backdrop.open .modal{ animation: modalIn .35s cubic-bezier(.22,1,.36,1) both; }
  @keyframes modalIn{ from{ opacity: 0; transform: perspective(1000px) rotateX(-14deg) translateY(-14px); } to{ opacity: 1; transform: none; } }
  .modal{ transform-origin: top center; }
  .sidebar nav.links a{ position: relative; }
  .sidebar nav.links a::after{
    content: ""; position: absolute; left: 14px; right: 14px; bottom: 6px; height: 1px;
    background: var(--gold); transform: scaleX(0); transform-origin: left; transition: transform .35s ease;
  }
  .sidebar nav.links a:hover::after{ transform: scaleX(1); }
  .footer-links a{ position: relative; }
  .footer-links a::after{
    content: ""; position: absolute; left: 0; right: 0; bottom: -3px; height: 1px;
    background: var(--brass); transform: scaleX(0); transform-origin: left; transition: transform .35s ease;
  }
  .footer-links a:hover::after{ transform: scaleX(1); }
  .marquee{ overflow: hidden; background: var(--pine-deep); padding: 14px 0; }
  .marquee-track{ display: flex; width: max-content; animation: marquee 30s linear infinite; }
  .marquee:hover .marquee-track{ animation-play-state: paused; }
  .marquee-group{ display: flex; }
  .marquee-group span{ padding: 0 28px; font-family: var(--font-display); font-size: 1.1rem; color: #e7c98a; white-space: nowrap; }
  .marquee-group span::after{ content: "\2726"; margin-left: 56px; color: rgba(231,201,138,0.5); }
  @keyframes marquee{ to{ transform: translateX(-50%); } }
  /* ---------- NUANSA BUKU & KERTAS ---------- */
  .book-card{ position: relative; }
  .book-card .book-cover{
    transform-origin: left center;
    transition: transform .45s cubic-bezier(.22,1,.36,1), box-shadow .45s ease;
  }
  .book-card:hover .book-cover,
  .book-card:focus-visible .book-cover{
    transform: perspective(700px) rotateY(-8deg);
    box-shadow: inset 7px 0 0 rgba(0,0,0,0.16), 0 18px 28px -16px rgba(42,33,25,0.55);
  }
  .book-card::before{
    content: ""; position: absolute; top: 0; right: 22px; z-index: 2;
    width: 16px; height: 42px;
    background: var(--oxblood);
    clip-path: polygon(0 0, 100% 0, 100% 100%, 50% 80%, 0 100%);
    box-shadow: 0 6px 10px -6px rgba(42,33,25,0.5);
    opacity: 0; transform: translateY(-42px);
    transition: transform .5s cubic-bezier(.22,1,.36,1), opacity .3s ease;
    pointer-events: none;
  }
  .book-card:hover::before,
  .book-card:focus-visible::before{ opacity: 1; transform: translateY(0); }
  html.js-reveal [data-reveal="drawer"]{ transform: perspective(1000px) rotateX(-10deg) translateY(-18px); transform-origin: top center; }
  .view-hidden{ display: none !important; }
  /* ---------- ID CARD (hero, bisa digerakkan dengan kursor atau sentuhan) ---------- */
  .catalog-card{ background: none; border: none; box-shadow: none; padding: 0; }
  .id-card{
    position: relative; overflow: hidden;
    width: 100%; max-width: 440px; margin: 0 auto;
    background: linear-gradient(160deg, #fffdf7 0%, #f6efdf 100%);
    border: 1px solid rgba(216,203,176,0.9);
    border-radius: 16px;
    box-shadow: 0 30px 50px -28px rgba(32,26,20,0.45), inset 0 1px 0 rgba(255,255,255,0.7);
    transform-style: preserve-3d;
    transition: transform .25s ease-out;
    touch-action: pan-y;
    will-change: transform;
  }
  .id-hole{ width: 52px; height: 9px; margin: 12px auto 0; border-radius: 99px; background: var(--paper); box-shadow: inset 0 1px 2px rgba(0,0,0,0.25); }
  .id-head{
    margin-top: 12px; padding: 9px 16px;
    background: var(--pine-deep); color: #e7c98a;
    font-family: var(--font-display); font-size: 0.78rem; letter-spacing: 0.16em;
    text-align: center; text-transform: uppercase;
  }
  .id-body{ display: grid; grid-template-columns: 96px 1fr; gap: 18px; align-items: center; padding: 20px 22px 14px; }
  .id-body .avatar{ width: 96px; height: 96px; margin: 0; font-size: 1.8rem; }
  .id-body dl{ margin: 0; }
  .id-foot{ margin: 0 22px 16px; height: 12px; border-radius: 2px; opacity: 0.55; background: repeating-linear-gradient(90deg, var(--pine-deep) 0 2px, transparent 2px 5px); }
  .id-sheen{
    position: absolute; inset: 0; pointer-events: none;
    background: radial-gradient(circle at var(--sx, 50%) var(--sy, 50%), rgba(255,255,255,0.5), transparent 55%);
    mix-blend-mode: soft-light;
  }
</style>
<script>
  try{ if(sessionStorage.getItem("pi-auth") === "1") document.documentElement.classList.add("authed"); }catch(e){}
</script>
</head>
<body>

<div class="login-gate" id="loginGate" role="dialog" aria-modal="true" aria-labelledby="loginTitle">
  <div class="login-card">
    <div class="login-brand"><span class="brand-mark">M</span>Maktabah</div>
    <h1 id="loginTitle">Masuk untuk melanjutkan</h1>
    <p class="lead">Masukkan email dan kata sandi untuk membuka halaman ini.</p>
    <form class="contact-form login-form" id="loginForm" novalidate>
      <div class="field">
        <input type="email" id="loginEmail" name="email" autocomplete="username" placeholder=" " required>
        <label for="loginEmail">Email</label>
      </div>
      <div class="field">
        <input type="password" id="loginPassword" name="password" autocomplete="current-password" placeholder=" " required>
        <label for="loginPassword">Kata Sandi</label>
      </div>
      <div>
        <button type="submit" class="btn btn-primary login-btn"><span class="btn-label">Masuk</span><span class="btn-spinner" aria-hidden="true"></span><svg class="btn-check" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5" fill="none" stroke="#fdf9ee" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
      </div>
      <div class="form-msg" id="loginMsg" role="alert"></div>
    </form>
  </div>
  <p class="login-foot">Perpustakaan Umum · Cileungsi, Kabupaten Bogor</p>
</div>

<div class="app">

<aside class="sidebar" id="sidebar" aria-label="Menu utama">
  <a href="#top" class="brand">
    <span class="brand-mark">M</span>
    Maktabah
  </a>
  <p class="side-label">Menu</p>
  <nav class="links" id="navLinks">
    <a href="#top">Beranda</a>
    <a href="#dashboard">Dashboard</a>
    <a href="#pinjaman">Pinjaman Buku</a>
    <a href="#koleksi">Koleksi</a>
    <a href="#keanggotaan">Keanggotaan</a>
    <a href="#jam-lokasi">Jam &amp; Lokasi</a>
    <a href="#kontak">Kontak</a>
    <a href="#profil">Profil</a>
    <button type="button" class="logout-btn" id="logoutBtn">Keluar</button>
  </nav>
  <p class="side-foot">Perpustakaan Umum<br>Cileungsi, Kabupaten Bogor</p>
</aside>
<div class="side-scrim" id="sideScrim"></div>

<div class="app-main">
<header class="topbar">
  <div class="topbar-inner">
    <span class="topbar-note">Ruang baca terbuka untuk semua</span>
    <span class="topbar-mini">Maktabah</span>
    <button class="menu-btn" id="menuBtn" aria-expanded="false" aria-controls="sidebar" aria-label="Buka menu">☰</button>
  </div>
</header>

<main id="top">

  <!-- HERO -->
  <section class="hero">
    <div class="hero-bg" id="heroBg" aria-hidden="true"></div>
    <div class="wrap hero-grid">
      <div>
        <div class="eyebrow-line">Perpustakaan Umum Kecamatan</div>
        <h1 class="headline" data-hl="4-7">Rak-rak buku ini menyimpan lebih dari sekadar halaman.</h1>
        <p class="lead">Maktabah adalah ruang baca terbuka bagi siapa saja yang ingin membaca, meminjam, atau sekadar duduk lebih lama dengan sebuah buku. Gratis, tenang, dan selalu terbuka untuk anggota baru.</p>
        <div class="hero-actions">
          <a href="#koleksi" class="btn btn-primary">Jelajahi Koleksi</a>
          <a href="#keanggotaan" class="btn btn-outline">Daftar Anggota</a>
        </div>
      </div>
      <div class="catalog-card">
        <div class="id-card" id="idCard">
          <div class="id-hole" aria-hidden="true"></div>
          <div class="id-head">ID Card &middot; Maktabah</div>
          <div class="id-body">
            <div class="avatar" aria-hidden="true">UL</div>
        <dl>
          <dt>Pembuat website</dt>
          <dd>Usamah</dd>
          <dt>Nama lengkap</dt>
          <dd>Usamah Laitsurrahman</dd>
          <dt>Sosial media</dt>
          <dd>
            <div class="sosmed">
              <span class="sosmed-nama">Instagram</span>
              <a class="sosmed-user" href="https://www.instagram.com/u_laitsurrahman_03/" target="_blank" rel="noopener">u_laitsurrahman_03</a>
            </div>
            <div class="sosmed">
              <span class="sosmed-nama">TikTok</span>
              <a class="sosmed-user" href="https://www.tiktok.com/@NEXORA" target="_blank" rel="noopener">NEXORA</a>
            </div>
          </dd>
        </dl>
          </div>
          <div class="id-foot" aria-hidden="true"></div>
          <div class="id-sheen" aria-hidden="true"></div>
        </div>
      </div>
    </div>
  </section>

  <!-- STATS -->
  <div class="stats-strip">
    <div class="wrap stats-grid">
      <div><div class="stat-num">8.400+</div><div class="stat-label">Judul Buku</div></div>
      <div><div class="stat-num">2.150</div><div class="stat-label">Anggota Aktif</div></div>
      <div><div class="stat-num">12</div><div class="stat-label">Sudut Baca Tematik</div></div>
      <div><div class="stat-num">6</div><div class="stat-label">Hari Buka per Minggu</div></div>
    </div>
  </div>

  <!-- DASHBOARD -->
  <!-- MARQUEE -->
  <div class="marquee" aria-hidden="true">
    <div class="marquee-track">
      <div class="marquee-group"><span>Fiksi</span><span>Non-fiksi</span><span>Sains</span><span>Sejarah</span><span>Anak</span></div>
      <div class="marquee-group"><span>Fiksi</span><span>Non-fiksi</span><span>Sains</span><span>Sejarah</span><span>Anak</span></div>
    </div>
  </div>

  <!-- FITUR -->
  <section id="fitur">
    <div class="wrap">
      <div class="section-head">
        <h2>Fitur Maktabah</h2>
        <p>Tiga hal yang membuat ruang baca ini nyaman dikunjungi.</p>
      </div>
      <div class="fitur-cards" data-stagger>
        <article class="dash-panel fitur-card" data-reveal="up">
          <div class="fitur-visual">
            <svg viewBox="0 0 300 180" role="img" aria-label="Ilustrasi rak buku">
              <rect width="300" height="180" fill="#efe6d2"/>
              <rect x="28" y="128" width="244" height="8" rx="3" fill="#8a6a45"/>
              <rect x="48" y="62" width="22" height="66" fill="#203024"/>
              <rect x="72" y="48" width="18" height="80" fill="#b5893f"/>
              <rect x="92" y="70" width="24" height="58" fill="#8a3b34"/>
              <rect x="118" y="56" width="16" height="72" fill="#203024" opacity=".85"/>
              <rect x="136" y="78" width="26" height="50" fill="#b5893f" opacity=".9"/>
              <rect x="176" y="72" width="22" height="56" fill="#8a3b34" transform="rotate(-14 198 128)"/>
              <rect x="212" y="60" width="20" height="68" fill="#203024"/>
              <rect x="236" y="80" width="28" height="48" fill="#b5893f"/>
            </svg>
            <div class="lottie-box" id="lottieBuku" aria-hidden="true"></div>
          </div>
          <h3>Koleksi terkurasi</h3>
          <p>Buku dipilih dari berbagai genre, dari sastra hingga sains dan buku anak.</p>
        </article>
        <article class="dash-panel fitur-card" data-reveal="up">
          <div class="fitur-visual">
            <svg viewBox="0 0 300 180" role="img" aria-label="Ilustrasi kartu anggota dengan tanda centang">
              <rect width="300" height="180" fill="#f4ecdc"/>
              <rect x="72" y="40" width="156" height="100" rx="10" fill="#203024"/>
              <rect x="88" y="58" width="48" height="6" rx="3" fill="#b5893f"/>
              <rect x="88" y="72" width="90" height="4" rx="2" fill="#fdf9ee" opacity=".5"/>
              <rect x="88" y="82" width="70" height="4" rx="2" fill="#fdf9ee" opacity=".5"/>
              <circle cx="204" cy="104" r="20" fill="#b5893f"/>
              <path d="M194 104l7 7 13-14" fill="none" stroke="#203024" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <div class="lottie-box" id="lottiePinjam" aria-hidden="true"></div>
          </div>
          <h3>Peminjaman tanpa ribet</h3>
          <p>Ajukan pinjaman langsung dari situs, lalu ambil buku di meja layanan.</p>
        </article>
        <article class="dash-panel fitur-card" data-reveal="up">
          <div class="fitur-visual">
            <svg viewBox="0 0 300 180" role="img" aria-label="Ilustrasi malam dengan bulan dan buku terbuka">
              <rect width="300" height="180" fill="#1f3024"/>
              <circle cx="222" cy="52" r="22" fill="#d9b26a"/>
              <circle cx="232" cy="46" r="18" fill="#1f3024"/>
              <circle cx="60" cy="36" r="2" fill="#fdf9ee"/>
              <circle cx="110" cy="22" r="1.6" fill="#fdf9ee"/>
              <circle cx="150" cy="48" r="1.8" fill="#fdf9ee"/>
              <circle cx="268" cy="100" r="1.6" fill="#fdf9ee"/>
              <path d="M84 150q36-18 66 0q30-18 66 0v-44q-30-14-66 0q-36-14-66 0z" fill="#fdf9ee"/>
              <path d="M150 106v44" stroke="#1f3024" stroke-width="2"/>
            </svg>
            <div class="lottie-box" id="lottieTenang" aria-hidden="true"></div>
          </div>
          <h3>Ruang baca yang tenang</h3>
          <p>Tempat duduk yang nyaman untuk membaca lebih lama, jauh dari keramaian.</p>
        </article>
      </div>
    </div>
  </section>

  <section id="dashboard">
    <div class="wrap">
      <div class="section-head">
        <h2>Dashboard</h2>
        <p class="dash-date" id="dashDate"></p>
      </div>
      <div class="kpi-grid" data-stagger>
        <div class="kpi" data-reveal="up"><div class="kpi-label">Judul di Katalog</div><div class="kpi-value" id="kpiTotal">0</div><div class="kpi-note">Seluruh buku yang terdaftar</div></div>
        <div class="kpi" data-reveal="up"><div class="kpi-label">Tersedia</div><div class="kpi-value" id="kpiTersedia">0</div><div class="kpi-note">Siap dipinjam</div></div>
        <div class="kpi" data-reveal="up"><div class="kpi-label">Sedang Dipinjam</div><div class="kpi-value" id="kpiDipinjam">0</div><div class="kpi-note">Belum dikembalikan</div></div>
        <div class="kpi" data-reveal="up"><div class="kpi-label">Genre</div><div class="kpi-value" id="kpiGenre">0</div><div class="kpi-note">Kategori koleksi</div></div>
      </div>
      <div class="dash-grid">
        <div class="dash-panel">
          <h3>Koleksi per Genre</h3>
          <div id="genreBars"></div>
        </div>
        <div class="dash-panel">
          <h3>Sedang Dipinjam</h3>
          <ul class="loan-list" id="loanList"></ul>
        </div>
      </div>
    </div>
  </section>

  <!-- PINJAMAN BUKU -->
  <section id="pinjaman">
    <div class="wrap">
      <div class="section-head">
        <h2>Pinjaman Buku</h2>
        <p>Cara meminjam buku dan rekap peminjaman yang sedang berjalan.</p>
      </div>
      <ol class="pinjam-steps" data-stagger>
        <li data-reveal="up"><span class="step-no">1</span><div><strong>Pilih buku</strong><p>Cari judul di bagian Koleksi Buku, lalu buka detailnya.</p></div></li>
        <li data-reveal="up"><span class="step-no">2</span><div><strong>Datang ke meja layanan</strong><p>Tunjukkan judul yang dipilih dan kartu anggota kepada petugas.</p></div></li>
        <li data-reveal="up"><span class="step-no">3</span><div><strong>Petugas mencatat</strong><p>Peminjaman dan tanggal pinjam dicatat, lalu buku bisa dibawa pulang.</p></div></li>
      </ol>
      <div class="dash-panel request" data-reveal="drawer">
        <h3>Ajukan Permintaan Pinjam</h3>
        <p class="request-lead">Isi data di bawah ini. Permintaanmu akan tercatat di rekap pengelola.</p>
        <form class="request-form" id="requestForm" novalidate>
          <div class="form-row">
            <label for="reqBook">Buku</label>
            <select id="reqBook"></select>
          </div>
          <div class="form-row">
            <label for="reqName">Nama lengkap</label>
            <input type="text" id="reqName" autocomplete="name">
          </div>
          <div class="form-row">
            <label for="reqContact">Email atau nomor HP</label>
            <input type="text" id="reqContact" autocomplete="email">
          </div>
          <div class="form-row">
            <label for="reqDate">Rencana ambil (opsional)</label>
            <input type="date" id="reqDate">
          </div>
          <div class="wide">
            <button type="submit" class="btn btn-primary">Kirim lewat Email</button>
          </div>
          <div class="form-msg" id="reqMsg" role="status"></div>
        </form>
      </div>
      <div class="dash-panel recap" id="loanRecap" hidden>
        <h3>Rekap Peminjaman</h3>
        <form class="recap-form" id="recapForm" novalidate>
          <div class="form-row">
            <label for="recapBook">Buku</label>
            <select id="recapBook"></select>
          </div>
          <div class="form-row">
            <label for="recapName">Nama peminjam</label>
            <input type="text" id="recapName">
          </div>
          <div class="form-row">
            <label for="recapDate">Tanggal pinjam</label>
            <input type="date" id="recapDate">
          </div>
          <div>
            <button type="submit" class="btn btn-primary">Catat Peminjaman</button>
          </div>
          <div class="form-msg" id="recapMsg" role="status"></div>
        </form>
        <ul class="loan-list" id="recapList"></ul>
      </div>
    </div>
  </section>

  <!-- KOLEKSI -->
  <section id="koleksi">
    <div class="wrap">
      <div class="section-head">
        <h2>Koleksi Buku</h2>
        <p>Cari judul, pengarang, atau saring berdasarkan genre untuk melihat ketersediaannya.</p>
      </div>

      <div class="catalog-toolbar">
        <div class="search-box">
          <span aria-hidden="true">🔍</span>
          <input type="text" id="searchInput" placeholder="Cari judul atau pengarang..." aria-label="Cari buku">
        </div>
      </div>
      <div class="catalog-toolbar" id="filterChips" role="group" aria-label="Saring berdasarkan genre">
        <button class="filter-chip" data-genre="semua" aria-pressed="true">Semua</button>
        <button class="filter-chip" data-genre="fiksi" aria-pressed="false">Fiksi</button>
        <button class="filter-chip" data-genre="non-fiksi" aria-pressed="false">Non-Fiksi</button>
        <button class="filter-chip" data-genre="sains" aria-pressed="false">Sains</button>
        <button class="filter-chip" data-genre="sejarah" aria-pressed="false">Sejarah</button>
        <button class="filter-chip" data-genre="anak" aria-pressed="false">Anak</button>
      </div>

      <div class="book-grid" id="bookGrid"></div>
      <div class="empty-state" id="emptyState">Tidak ada buku yang cocok dengan pencarianmu. Coba kata kunci lain.</div>
    </div>
  </section>

  <!-- KEANGGOTAAN -->
  <section id="keanggotaan" class="band">
    <div class="wrap">
      <div class="section-head">
        <h2>Keanggotaan</h2>
        <p>Pilih jenis kartu anggota sesuai kebutuhan membacamu.</p>
      </div>
      <div class="membership-grid">
        <div class="member-card">
          <h3>Kartu Pelajar</h3>
          <div class="member-price">Gratis</div>
          <ul>
            <li>Pinjam maksimal 3 buku</li>
            <li>Masa pinjam 7 hari</li>
            <li>Akses ruang baca &amp; area diskusi</li>
          </ul>
          <a href="#kontak" class="btn btn-outline">Ajukan Kartu</a>
        </div>
        <div class="member-card featured">
          <h3>Kartu Umum</h3>
          <div class="member-price">Rp0 <small>/ tahun</small></div>
          <ul>
            <li>Pinjam maksimal 5 buku</li>
            <li>Masa pinjam 14 hari</li>
            <li>Bebas biaya perpanjangan online</li>
            <li>Undangan acara bedah buku</li>
          </ul>
          <a href="#kontak" class="btn btn-primary">Ajukan Kartu</a>
        </div>
        <div class="member-card">
          <h3>Kartu Komunitas</h3>
          <div class="member-price">Gratis</div>
          <ul>
            <li>Untuk kelompok belajar &amp; komunitas baca</li>
            <li>Reservasi ruang diskusi</li>
            <li>Pinjam kolektif hingga 15 buku</li>
          </ul>
          <a href="#kontak" class="btn btn-outline">Ajukan Kartu</a>
        </div>
      </div>
    </div>
  </section>

  <!-- JAM & LOKASI -->
  <section id="jam-lokasi">
    <div class="wrap info-split">
      <div>
        <div class="section-head" style="margin-bottom:20px;">
          <h2>Jam Operasional</h2>
        </div>
        <table class="hours">
          <tr><td>Senin – Jumat</td><td>08.00 – 19.00</td></tr>
          <tr><td>Sabtu</td><td>09.00 – 16.00</td></tr>
          <tr><td>Minggu</td><td>Tutup</td></tr>
          <tr><td>Hari Libur Nasional</td><td>Tutup</td></tr>
        </table>
      </div>
      <div class="map-block">
        <h4>Lokasi</h4>
        <p>Jl. Rw. Betan, RT.15/RW.06, Mekarsari, Kec. Cileungsi</p>
        <p>Kabupaten Bogor, Jawa Barat 16820</p>
        <p style="margin-top:14px;">Telepon: (021) 555-0192</p>
        <p>Email: usamahlaitsurrahman@gmail.com</p>
      </div>
    </div>
  </section>

  <!-- KONTAK -->
  <section id="kontak" class="band">
    <div class="wrap">
      <div class="section-head">
        <h2>Hubungi Kami</h2>
        <p>Ada pertanyaan seputar peminjaman atau ingin mendaftar jadi anggota? Kirim pesan.</p>
      </div>
      <form class="contact-form" id="contactForm" novalidate>
        <div class="form-row">
          <label for="namaInput">Nama Lengkap</label>
          <input type="text" id="namaInput" name="nama" required>
        </div>
        <div class="form-row">
          <label for="emailInput">Email</label>
          <input type="email" id="emailInput" name="email" required>
        </div>
        <div class="form-row">
          <label for="pesanInput">Pesan</label>
          <textarea id="pesanInput" name="pesan" rows="4" required></textarea>
        </div>
        <div>
          <button type="submit" class="btn btn-primary">Kirim Pesan</button>
        </div>
        <div class="form-msg" id="formMsg" role="status"></div>
      </form>
    </div>
  </section>

</main>

  <!-- PROFIL -->
  <section id="profil">
    <div class="wrap">
      <div class="section-head">
        <h2>Profil</h2>
        <p>Mengenal lebih dekat Maktabah dan orang di balik layanannya.</p>
      </div>
      <div class="profil-grid" data-stagger>
        <article class="dash-panel profil-card" data-reveal="fade">
          <h3>Tentang Maktabah</h3>
          <p>Maktabah adalah ruang baca umum yang terbuka bagi seluruh warga. Kami menyediakan koleksi buku dari berbagai genre, layanan peminjaman, dan tempat yang nyaman untuk membaca.</p>
        </article>
        <article class="dash-panel profil-card profil-person" data-reveal="scale">
          <div class="avatar" aria-hidden="true">UL</div>
          <h3>Usamah Laits Surrahman</h3>
          <p class="profil-role">Pengelola Perpustakaan</p>
          <p>Mengurus koleksi, layanan peminjaman, dan pertanyaan dari pengunjung.</p>
          <a class="profil-mail" href="mailto:usamahlaitsurrahman@gmail.com">usamahlaitsurrahman@gmail.com</a>
        </article>
      </div>
      <div class="dash-panel notif" id="notifPanel" data-reveal="drawer" hidden>
        <h3>Rekap Pinjaman</h3>
        <form class="notif-key" id="notifForm" novalidate>
          <div class="form-row">
            <label for="notifKey">Kunci pengelola</label>
            <input type="password" id="notifKey" autocomplete="off">
          </div>
          <div>
            <button type="submit" class="btn btn-primary">Buka Notifikasi</button>
          </div>
          <div class="form-msg" id="notifMsg" role="status"></div>
        </form>
        <form class="recap-form" id="catatForm" novalidate>
          <div class="form-row">
            <label for="catatBook">Buku</label>
            <select id="catatBook"></select>
          </div>
          <div class="form-row">
            <label for="catatName">Nama peminjam</label>
            <input type="text" id="catatName">
          </div>
          <div class="form-row">
            <label for="catatDate">Tanggal pinjam</label>
            <input type="date" id="catatDate">
          </div>
          <div>
            <button type="submit" class="btn btn-primary">Catat Peminjaman</button>
          </div>
          <div class="form-msg" id="catatMsg" role="status"></div>
        </form>
        <ul class="loan-list" id="notifList"></ul>
      </div>
    </div>
  </section>

<footer>
  <div class="wrap">
    <div class="footer-grid">
      <div class="footer-brand">
        <h5><span class="brand-mark">M</span>Maktabah</h5>
        <p>Ruang baca umum yang terbuka bagi seluruh warga, dikelola untuk menumbuhkan kebiasaan membaca sejak dini.</p>
      </div>
      <div>
        <h5>Jelajahi</h5>
        <ul class="footer-links">
          <li><a href="#dashboard">Dashboard</a></li>
          <li><a href="#pinjaman">Pinjaman Buku</a></li>
          <li><a href="#koleksi">Koleksi Buku</a></li>
          <li><a href="#keanggotaan">Keanggotaan</a></li>
          <li><a href="#jam-lokasi">Jam &amp; Lokasi</a></li>
          <li><a href="#kontak">Kontak</a></li>
          <li><a href="#profil">Profil</a></li>
        </ul>
      </div>
      <div>
        <h5>Kunjungi Kami</h5>
        <p>Jl. Rw. Betan, RT.15/RW.06, Mekarsari, Kec. Cileungsi, Kabupaten Bogor, Jawa Barat 16820</p>
        <p class="footer-contact">Telepon: (021) 555-0192<br>Email: usamahlaitsurrahman@gmail.com</p>
      </div>
      <div>
        <h5>Jam Buka</h5>
        <ul class="footer-hours">
          <li><span>Senin – Jumat</span><span>08.00 – 19.00</span></li>
          <li><span>Sabtu</span><span>09.00 – 16.00</span></li>
          <li><span>Minggu &amp; Libur</span><span>Tutup</span></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <span>© <span id="footYear">2026</span> Maktabah. Dibuat untuk komunitas pembaca.</span>
      <a href="#top">Kembali ke atas ↑</a>
    </div>
  </div>
</footer>

</div>
</div>

<!-- MODAL -->
<div class="modal-backdrop" id="modalBackdrop">
  <div class="modal" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
    <button class="modal-close" id="modalClose" aria-label="Tutup">✕</button>
    <div class="modal-head">
      <div class="modal-cover" id="modalCover"></div>
      <div class="modal-info">
        <div class="book-genre" id="modalGenre"></div>
        <h3 id="modalTitle"></h3>
        <p class="modal-author" id="modalAuthor"></p>
      </div>
    </div>
    <div class="modal-meta">
      <div><span>Rak</span><strong id="modalShelf"></strong></div>
      <div><span>Status</span><strong id="modalStatus"></strong></div>
    </div>
    <p class="modal-desc" id="modalDesc"></p>
    <button class="btn btn-primary" id="modalActionBtn">Pinjam Buku Ini</button>
  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/lenis@1.1.18/dist/lenis.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/motion@11.11.13/dist/motion.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r134/three.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/vanta@0.5.24/dist/vanta.net.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/lottie-web/5.12.2/lottie.min.js"></script>

<script>
(function(){
  "use strict";

  // ---------- DATA BUKU ----------
  const books = [
    { title:"Laut Bercerita", author:"Leila S. Chudori", genre:"fiksi", shelf:"Sastra Indonesia", status:"tersedia", desc:"Kisah tentang persahabatan, kehilangan, dan ingatan yang bertahan melewati masa kelam sejarah bangsa.", color:"var(--pine)" },
    { title:"Bumi Manusia", author:"Pramoedya Ananta Toer", genre:"fiksi", shelf:"Sastra Klasik", status:"dipinjam", desc:"Novel pembuka tetralogi Buru yang mengisahkan Minke, pemuda pribumi di masa kolonial Hindia Belanda.", color:"var(--oxblood)" },
    { title:"Sapiens: Riwayat Singkat Umat Manusia", author:"Yuval Noah Harari", genre:"non-fiksi", shelf:"Sejarah & Antropologi", status:"tersedia", desc:"Menelusuri perjalanan manusia dari pemburu-peramu hingga penguasa planet ini.", color:"var(--brass)" },
    { title:"Filosofi Teras", author:"Henry Manampiring", genre:"non-fiksi", shelf:"Pengembangan Diri", status:"tersedia", desc:"Pengantar filsafat Stoa yang dikemas ringan untuk kehidupan modern sehari-hari.", color:"var(--pine)" },
    { title:"Cosmos", author:"Carl Sagan", genre:"sains", shelf:"Astronomi", status:"tersedia", desc:"Perjalanan memukau melintasi alam semesta, dari partikel subatom hingga galaksi jauh.", color:"var(--oxblood)" },
    { title:"A Brief History of Time", author:"Stephen Hawking", genre:"sains", shelf:"Fisika", status:"dipinjam", desc:"Penjelasan mendalam namun mudah dipahami tentang ruang, waktu, dan lubang hitam.", color:"var(--brass)" },
    { title:"Gadjah Mada", author:"Langit Kresna Hariadi", genre:"sejarah", shelf:"Sejarah Nusantara", status:"tersedia", desc:"Kisah epik sang mahapatih dan sumpahnya untuk mempersatukan Nusantara.", color:"var(--pine)" },
    { title:"Indonesia dalam Arus Sejarah", author:"Tim Penulis", genre:"sejarah", shelf:"Referensi Sejarah", status:"tersedia", desc:"Rangkuman komprehensif perjalanan panjang bangsa dari masa prasejarah hingga kini.", color:"var(--oxblood)" },
    { title:"Si Kancil dan Buaya", author:"Cerita Rakyat Nusantara", genre:"anak", shelf:"Dongeng Anak", status:"tersedia", desc:"Kisah kecerdikan Si Kancil mengelabui Buaya untuk menyeberangi sungai.", color:"var(--brass)" },
    { title:"Petualangan Si Kucing Oren", author:"Ayu Wardani", genre:"anak", shelf:"Cerita Bergambar", status:"tersedia", desc:"Kucing oren yang gemar berpetualang keliling kampung mencari teman baru.", color:"var(--pine)" },
    { title:"Negeri 5 Menara", author:"Ahmad Fuadi", genre:"fiksi", shelf:"Sastra Indonesia", status:"tersedia", desc:"Perjalanan enam santri mengejar mimpi dari sebuah pesantren di Jawa Timur.", color:"var(--oxblood)" },
    { title:"Atomic Habits", author:"James Clear", genre:"non-fiksi", shelf:"Pengembangan Diri", status:"dipinjam", desc:"Kerangka praktis membangun kebiasaan kecil yang berdampak besar dalam jangka panjang.", color:"var(--brass)" },
    { title:"Laskar Pelangi", author:"Andrea Hirata", genre:"fiksi", shelf:"Sastra Indonesia", status:"tersedia", desc:"Kisah sepuluh anak dari sebuah sekolah kecil di Belitong yang tetap semangat belajar meski serba terbatas.", color:"var(--pine)" },
    { title:"Perahu Kertas", author:"Dee Lestari", genre:"fiksi", shelf:"Sastra Populer", status:"dipinjam", desc:"Kisah dua anak muda yang mengejar mimpi dan cinta, dengan perahu kertas sebagai lambang harapan.", color:"var(--brass)" },
    { title:"Filosofi Kopi", author:"Dee Lestari", genre:"fiksi", shelf:"Kumpulan Cerpen", status:"tersedia", desc:"Kumpulan cerita pendek tentang kopi, persahabatan, dan pilihan-pilihan dalam hidup.", color:"var(--brass)" },
    { title:"The Psychology of Money", author:"Morgan Housel", genre:"non-fiksi", shelf:"Keuangan Pribadi", status:"tersedia", desc:"Pelajaran tentang uang dan perilaku manusia, bukan sekadar rumus keuangan.", color:"var(--pine)" },
    { title:"Sejarah Hampir Segalanya", author:"Bill Bryson", genre:"sains", shelf:"Ilmu Pengetahuan Populer", status:"tersedia", desc:"Perjalanan panjang ilmu pengetahuan, dari terbentuknya alam semesta hingga kemunculan manusia.", color:"var(--oxblood)" },
    { title:"Jejak Rempah Nusantara", author:"Tim Penulis", genre:"sejarah", shelf:"Sejarah Maritim", status:"tersedia", desc:"Menelusuri peran rempah dalam membentuk jalur perdagangan dan pertemuan bangsa-bangsa di Nusantara.", color:"var(--brass)" },
    { title:"Burung-Burung Nusantara", author:"Tim Penulis", genre:"anak", shelf:"Buku Alam Anak", status:"tersedia", desc:"Mengenal burung-burung yang hidup di sekitar kita, lengkap dengan gambar dan cerita singkat.", color:"var(--pine)" },
    { title:"Buku Pintar Tata Surya", author:"Tim Penulis", genre:"anak", shelf:"Sains Anak", status:"dipinjam", desc:"Mengenal planet-planet di tata surya kita dengan bahasa yang ringan untuk anak-anak.", color:"var(--oxblood)" },
  ];

  // ---------- ILUSTRASI SAMPUL (SVG, mengikuti warna teks sampul) ----------
  const ART = {
    "Laut Bercerita": `<path d="M0 104q10-8 20 0t20 0t20 0t20 0t20 0t20 0V160H0Z" fill="currentColor" opacity=".85"/><path d="M0 124q10-8 20 0t20 0t20 0t20 0t20 0t20 0V160H0Z" fill="currentColor" opacity=".45"/><circle cx="88" cy="70" r="14" fill="currentColor" opacity=".7"/>`,
    "Bumi Manusia": `<path d="M40 150V78q0-28 20-28t20 28v72Z" fill="none" stroke="currentColor" stroke-width="3"/><path d="M60 50v100M40 96h40" stroke="currentColor" stroke-width="2"/><circle cx="20" cy="30" r="6" fill="currentColor"/>`,
    "Sapiens: Riwayat Singkat Umat Manusia": `<circle cx="60" cy="96" r="34" fill="none" stroke="currentColor" stroke-width="3"/><ellipse cx="60" cy="96" rx="14" ry="34" fill="none" stroke="currentColor" stroke-width="2"/><path d="M26 96h68M32 74h56M32 118h56" stroke="currentColor" stroke-width="2"/>`,
    "Filosofi Teras": `<path d="M26 132h68M34 120V74M52 120V74M68 120V74M86 120V74M24 74h72L60 46Z" fill="none" stroke="currentColor" stroke-width="3" stroke-linejoin="round"/>`,
    "Cosmos": `<circle cx="60" cy="92" r="20" fill="currentColor"/><ellipse cx="60" cy="92" rx="46" ry="12" fill="none" stroke="currentColor" stroke-width="2" transform="rotate(-14 60 92)"/><circle cx="22" cy="40" r="2" fill="currentColor"/><circle cx="100" cy="32" r="2.5" fill="currentColor"/><circle cx="96" cy="136" r="2" fill="currentColor"/><circle cx="18" cy="126" r="1.8" fill="currentColor"/>`,
    "A Brief History of Time": `<circle cx="60" cy="96" r="36" fill="none" stroke="currentColor" stroke-width="2" stroke-dasharray="5 4"/><circle cx="60" cy="96" r="22" fill="none" stroke="currentColor" stroke-width="2.5"/><circle cx="60" cy="96" r="9" fill="currentColor"/>`,
    "Gadjah Mada": `<path d="M24 138h72l-8-12H32ZM36 126l6-12h36l6 12ZM48 114l6-12h12l6 12ZM56 102v-6l4-6 4 6v6Z" fill="currentColor"/>`,
    "Indonesia dalam Arus Sejarah": `<ellipse cx="26" cy="92" rx="12" ry="5" fill="currentColor"/><ellipse cx="50" cy="78" rx="14" ry="6" fill="currentColor"/><ellipse cx="78" cy="96" rx="16" ry="6" fill="currentColor"/><ellipse cx="96" cy="70" rx="9" ry="4" fill="currentColor"/><ellipse cx="54" cy="114" rx="10" ry="4" fill="currentColor"/><path d="M14 134q12-8 24 0t24 0t24 0t24 0t24 0" fill="none" stroke="currentColor" stroke-width="2"/>`,
    "Si Kancil dan Buaya": `<path d="M0 120q10-8 20 0t20 0t20 0t20 0t20 0t20 0V160H0Z" fill="currentColor" opacity=".45"/><ellipse cx="60" cy="82" rx="20" ry="10" fill="currentColor"/><circle cx="80" cy="66" r="6" fill="currentColor"/><path d="M74 72l6-6M46 90v20M54 90v20M68 90v20M76 90v20" stroke="currentColor" stroke-width="3"/><path d="M82 62l4-12M86 62l8-8" stroke="currentColor" stroke-width="2"/>`,
    "Petualangan Si Kucing Oren": `<path d="M38 112q0-30 22-30t22 30q0 18-22 18t-22-18Z" fill="currentColor"/><path d="M40 92l-4-22 14 12ZM80 92l4-22-14 12Z" fill="currentColor"/><path d="M80 118q18-2 16-24" fill="none" stroke="currentColor" stroke-width="5" stroke-linecap="round"/><path d="M14 146h92" stroke="currentColor" stroke-width="2" stroke-dasharray="4 6"/>`,
    "Negeri 5 Menara": `<path d="M20 130V92l6-16 6 16v38ZM38 130V92l6-16 6 16v38ZM56 130V92l6-16 6 16v38ZM74 130V92l6-16 6 16v38ZM92 130V92l6-16 6 16v38Z" fill="currentColor"/><path d="M14 130h94" stroke="currentColor" stroke-width="3"/>`,
    "Atomic Habits": `<rect x="24" y="118" width="14" height="14" fill="currentColor"/><rect x="42" y="100" width="14" height="32" fill="currentColor"/><rect x="60" y="82" width="14" height="50" fill="currentColor"/><rect x="78" y="62" width="14" height="70" fill="currentColor"/>`,
    "Laskar Pelangi": `<path d="M14 118a46 46 0 0 1 92 0" fill="none" stroke="currentColor" stroke-width="5"/><path d="M26 118a34 34 0 0 1 68 0" fill="none" stroke="currentColor" stroke-width="4" opacity=".7"/><path d="M38 118a22 22 0 0 1 44 0" fill="none" stroke="currentColor" stroke-width="3" opacity=".5"/><path d="M14 130h92" stroke="currentColor" stroke-width="2"/>`,
    "Perahu Kertas": `<path d="M60 44v62" stroke="currentColor" stroke-width="2"/><path d="M56 50l-20 52h20z" fill="currentColor"/><path d="M64 60l22 42H64z" fill="currentColor" opacity=".6"/><path d="M32 110h56l-10 18H42z" fill="currentColor"/>`,
    "Filosofi Kopi": `<path d="M36 86h44v26a16 16 0 0 1-16 16H52a16 16 0 0 1-16-16z" fill="currentColor"/><path d="M80 94h6a9 9 0 0 1 0 18h-6" fill="none" stroke="currentColor" stroke-width="3"/><path d="M50 70q-5-8 0-14M62 70q-5-8 0-14" fill="none" stroke="currentColor" stroke-width="2"/>`,
    "The Psychology of Money": `<rect x="28" y="120" width="44" height="10" rx="5" fill="currentColor"/><rect x="34" y="106" width="44" height="10" rx="5" fill="currentColor"/><rect x="28" y="92" width="44" height="10" rx="5" fill="currentColor"/><rect x="40" y="78" width="44" height="10" rx="5" fill="currentColor" opacity=".6"/>`,
    "Sejarah Hampir Segalanya": `<path d="M52 48h16M56 48v34L38 116q-5 10 6 10h32q11 0 6-10L64 82V48" fill="none" stroke="currentColor" stroke-width="3" stroke-linejoin="round"/><circle cx="58" cy="108" r="4" fill="currentColor"/><circle cx="70" cy="100" r="2.5" fill="currentColor"/><circle cx="64" cy="118" r="2" fill="currentColor"/>`,
    "Jejak Rempah Nusantara": `<circle cx="60" cy="96" r="32" fill="none" stroke="currentColor" stroke-width="2.5"/><path d="M60 64v64M28 96h64M36 72l48 48M84 72l-48 48" stroke="currentColor" stroke-width="1.5"/><path d="M60 64l6 32-6 32-6-32z" fill="currentColor"/>`,
    "Burung-Burung Nusantara": `<ellipse cx="58" cy="98" rx="26" ry="16" fill="currentColor"/><circle cx="82" cy="80" r="11" fill="currentColor"/><path d="M92 78l12 4-12 4z" fill="currentColor"/><path d="M34 98L14 84v28z" fill="currentColor"/>`,
    "Buku Pintar Tata Surya": `<circle cx="60" cy="96" r="14" fill="currentColor"/><ellipse cx="60" cy="96" rx="44" ry="16" fill="none" stroke="currentColor" stroke-width="1.5"/><circle cx="104" cy="96" r="4" fill="currentColor"/><circle cx="60" cy="50" r="3" fill="currentColor"/>`
  };

  const bookGrid = document.getElementById("bookGrid");
  const emptyState = document.getElementById("emptyState");
  const searchInput = document.getElementById("searchInput");
  const filterChips = document.querySelectorAll(".filter-chip");
  let activeGenre = "semua";

  // ---------- ANIMASI: GSAP, Motion, Lenis ----------
  const reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  const useGSAP = !reduceMotion && !!(window.gsap && window.ScrollTrigger);
  const M = !reduceMotion && window.Motion && window.Motion.animate && window.Motion.inView ? window.Motion : null;
  const EASE_OUT = [0.22, 1, 0.36, 1];
  let lenis = null;
  let bookGridRevealed = false;

  function renderBooks(){
    const query = searchInput.value.trim().toLowerCase();
    const filtered = books.filter(b => {
      const matchGenre = activeGenre === "semua" || b.genre === activeGenre;
      const matchQuery = !query || b.title.toLowerCase().includes(query) || b.author.toLowerCase().includes(query);
      return matchGenre && matchQuery;
    });

    bookGrid.innerHTML = "";
    if(filtered.length === 0){
      emptyState.style.display = "block";
    } else {
      emptyState.style.display = "none";
      filtered.forEach((b, i) => {
        const card = document.createElement("div");
        card.className = "book-card";
        card.tabIndex = 0;
        card.setAttribute("role","button");
        card.setAttribute("aria-label", "Lihat detail buku " + b.title);
        card.innerHTML = `
          ${coverHTML(b)}
          <div class="book-genre">${labelGenre(b.genre)}</div>
          <h3 class="book-title">${b.title}</h3>
          <p class="book-author">${b.author}</p>
          <span class="book-status status-${b.status}">${b.status === "tersedia" ? "Tersedia" : "Sedang Dipinjam"}</span>
        `;
        if(M) card.style.opacity = "0";
        bindCardHover(card);
        card.addEventListener("click", () => openModal(b));
        card.addEventListener("keydown", (e) => {
          if(e.key === "Enter" || e.key === " "){ e.preventDefault(); openModal(b); }
        });
        bookGrid.appendChild(card);
      });
    }
    revealBookCards();
  }

  // ---------- SAMPUL: satu sumber untuk kartu dan modal ----------
  function coverHTML(b){
    const ink = b.color.includes("brass") ? "var(--pine-deep)" : "#fdf9ee";
    return `<div class="book-cover" aria-hidden="true" style="background:${b.color};color:${ink}">
      <span class="book-cover-title">${b.title}</span>
      <svg class="book-art" viewBox="0 0 120 160">${ART[b.title] || ""}</svg>
      <span class="book-cover-author">${b.author}</span>
    </div>`;
  }

  // ---------- DASHBOARD (dihitung dari data katalog) ----------
  function renderDashboard(){
    const genres = ["fiksi", "non-fiksi", "sains", "sejarah", "anak"];
    const dipinjam = books.filter(b => b.status === "dipinjam");
    const tersedia = books.length - dipinjam.length;

    document.getElementById("dashDate").textContent = new Date().toLocaleDateString("id-ID", { weekday: "long", day: "numeric", month: "long", year: "numeric" });
    document.getElementById("kpiTotal").textContent = books.length;
    document.getElementById("kpiTersedia").textContent = tersedia;
    document.getElementById("kpiDipinjam").textContent = dipinjam.length;
    document.getElementById("kpiGenre").textContent = genres.length;

    document.getElementById("genreBars").innerHTML = genres.map(g => {
      const n = books.filter(b => b.genre === g).length;
      const pct = books.length ? (n / books.length) * 100 : 0;
      return `<div class="bar-row"><span>${labelGenre(g)}</span><div class="bar-track"><div class="bar-fill" style="width:${pct}%"></div></div><span>${n}</span></div>`;
    }).join("");

    document.getElementById("loanList").innerHTML = dipinjam.length
      ? dipinjam.map(b => `<li><span>${b.title}<small>${b.shelf}</small></span><span>${b.author}</span></li>`).join("")
      : `<li><span>Tidak ada buku yang sedang dipinjam.</span></li>`;
  }

  // ---------- REKAP PEMINJAMAN (db claude; hanya pengelola yang melihat dan mencatat) ----------
  const esc = s => String(s).replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", "\"": "&quot;", "'": "&#39;" }[c]));
  const todayISO = () => { const d = new Date(); return new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 10); };

  async function initLoanRecap(){
    if(!window.claude) return;
    const db = await window.claude.use("db");
    if(!db) return;
    const user = await window.claude.use("user");
    const canEdit = user ? ((await user.canEdit()) ?? false) : false;
    if(!canEdit) return;

    const panel = document.getElementById("loanRecap");
    const listEl = document.getElementById("recapList");
    const formEl = document.getElementById("recapForm");
    const msgEl = document.getElementById("recapMsg");
    const bookSel = document.getElementById("recapBook");
    const nameEl = document.getElementById("recapName");
    const dateEl = document.getElementById("recapDate");
    const col = db.collection("peminjaman");

    const showMsg = (text, kind) => {
      msgEl.textContent = text;
      msgEl.className = "form-msg show " + kind;
    };

    panel.hidden = false;
    bookSel.innerHTML = books.map(b => `<option value="${esc(b.title)}">${esc(b.title)}</option>`).join("");
    dateEl.value = todayISO();

    col.onSnapshot(snap => {
      const rows = snap.docs.map(d => ({ id: d.id, ...d.data() }))
        .sort((a, b) => String(b.tanggalPinjam).localeCompare(String(a.tanggalPinjam)));
      listEl.innerHTML = rows.length ? rows.map(r => `
        <li>
          <span>${esc(r.judul)}<small>${esc(r.peminjam)}${r.kontak ? " \u00b7 " + esc(r.kontak) : ""} \u00b7 ${esc(r.tanggalPinjam)}</small></span>
          <span class="row-end">
            <span class="pill ${r.status === "dipinjam" ? "status-dipinjam" : "status-tersedia"}">${({ menunggu: "Menunggu", dipinjam: "Dipinjam", dikembalikan: "Sudah kembali" })[r.status] || "Sudah kembali"}</span>
            ${r.status === "menunggu" ? `<button type="button" class="mini-btn" data-return="${esc(r.id)}" data-set="dipinjam">Tandai dipinjam</button>` : ""}${r.status === "dipinjam" ? `<button type="button" class="mini-btn" data-return="${esc(r.id)}" data-set="dikembalikan">Tandai kembali</button>` : ""}
            <button type="button" class="mini-btn mini-danger" data-delete="${esc(r.id)}">Hapus</button>
          </span>
        </li>`).join("") : `<li><span>Belum ada peminjaman yang dicatat.</span></li>`;
    }, () => showMsg("Rekap belum bisa dimuat. Coba muat ulang halaman.", "err"));

    formEl.addEventListener("submit", async (e) => {
      e.preventDefault();
      const peminjam = nameEl.value.trim();
      if(!peminjam || !dateEl.value){
        showMsg("Isi nama peminjam dan tanggal pinjam.", "err");
        return;
      }
      try {
        await col.add({ judul: bookSel.value, peminjam, tanggalPinjam: dateEl.value, status: "dipinjam", tanggalKembali: null });
        formEl.reset();
        dateEl.value = todayISO();
        showMsg("Peminjaman sudah dicatat.", "ok");
      } catch(err){
        showMsg("Peminjaman belum tersimpan. Coba lagi sebentar.", "err");
      }
    });

    listEl.addEventListener("click", async (e) => {
      const ret = e.target.closest("[data-return]");
      if(ret){
        try {
          await col.doc(ret.dataset.return).update({ status: ret.dataset.set, tanggalKembali: ret.dataset.set === "dikembalikan" ? todayISO() : null });
        } catch(err){
          showMsg("Status belum bisa diubah. Coba lagi sebentar.", "err");
        }
        return;
      }
      const del = e.target.closest("[data-delete]");
      if(!del) return;
      // Konfirmasi dua langkah: halaman ini tidak bisa memakai confirm() bawaan browser
      if(del.dataset.armed !== "1"){
        del.dataset.armed = "1";
        del.textContent = "Klik lagi untuk hapus";
        setTimeout(() => {
          if(del.isConnected && del.dataset.armed === "1"){
            delete del.dataset.armed;
            del.textContent = "Hapus";
          }
        }, 4000);
        return;
      }
      try {
        await col.doc(del.dataset.delete).delete();
      } catch(err){
        showMsg("Data belum bisa dihapus. Coba lagi sebentar.", "err");
      }
    });
  }

  // ---------- FORM PERMINTAAN PINJAM (dikirim ke rekap pengelola di server) ----------

  // Kirim permintaan ke server PHP (index.php di hosting). Di pratinjau claude.ai tidak ada server, jadi hasilnya false dan form memakai email biasa.
  async function kirimPermintaan(data){
    // Di claude.ai, permintaan masuk ke rekap (database claude). Hanya pengelola yang login yang bisa menulis.
    if(window.claude){
      try {
        const db = await window.claude.use("db");
        if(!db) return false;
        await db.collection("peminjaman").add({
          judul: data.judul,
          peminjam: data.nama,
          kontak: data.kontak,
          tanggalPinjam: data.tanggal || todayISO(),
          status: "menunggu",
          jenis: data.jenis === "tunggu" ? "Daftar tunggu" : "Permintaan pinjam"
        });
        return true;
      } catch(err){
        return false;
      }
    }
    // Di hosting PHP, permintaan disimpan di rekap.json lewat index.php
    try {
      const res = await fetch(location.href, {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: new URLSearchParams({ aksi: "pinjam", ...data })
      });
      const json = await res.json();
      return json.ok === true;
    } catch(err){
      return false;
    }
  }

  function initPinjamForm(){
    const sel = document.getElementById("reqBook");
    const form = document.getElementById("requestForm");
    const msg = document.getElementById("reqMsg");
    sel.innerHTML = books.map(b => `<option value="${esc(b.title)}">${esc(b.title)}</option>`).join("");

    form.addEventListener("submit", async (e) => {
      e.preventDefault();
      const nama = document.getElementById("reqName").value.trim();
      const kontak = document.getElementById("reqContact").value.trim();
      const tanggal = document.getElementById("reqDate").value;
      if(!nama || !kontak){
        msg.textContent = "Isi nama dan kontak kamu dulu ya.";
        msg.className = "form-msg show err";
        return;
      }
      const jenis = books.find(b => b.title === sel.value)?.status === "dipinjam" ? "tunggu" : "pinjam";
      msg.textContent = "Mengirim permintaan...";
      msg.className = "form-msg show ok";

      if(await kirimPermintaan({ jenis, judul: sel.value, nama, kontak, tanggal })){
        msg.textContent = "Permintaan sudah tercatat. Pengelola akan menghubungi kamu.";
        form.reset();
      } else {
        msg.textContent = "Permintaan belum tersimpan. Coba lagi sebentar.";
        msg.className = "form-msg show err";
      }
    });
  }

  // ---------- NOTIFIKASI PERMINTAAN (server PHP di hosting; dibuka dengan kunci pengelola) ----------
  async function phpPost(data){
    const res = await fetch(location.href, {
      method: "POST",
      headers: { "Content-Type": "application/x-www-form-urlencoded" },
      body: new URLSearchParams(data)
    });
    return res.json();
  }

  function initNotifikasi(){
    if(window.claude) return;   // di claude.ai tidak ada server PHP, jadi panel tetap tersembunyi
    const panel = document.getElementById("notifPanel");
    const formEl = document.getElementById("notifForm");
    const keyEl = document.getElementById("notifKey");
    const listEl = document.getElementById("notifList");
    const msgEl = document.getElementById("notifMsg");
    const getKey = () => { try { return sessionStorage.getItem("pi-kunci") || ""; } catch(e){ return ""; } };
    const setKey = (k) => { try { sessionStorage.setItem("pi-kunci", k); } catch(e){} };
    const showMsg = (text, kind) => { msgEl.textContent = text; msgEl.className = "form-msg show " + kind; };

    const muat = async () => {
      try {
        listEl.innerHTML = `<li class="skel-row"><span class="skeleton"></span></li>`.repeat(3);
        const json = await phpPost({ aksi: "daftar", kunci: getKey() });
        if(!json.ok){ listEl.innerHTML = ""; showMsg(json.pesan, "err"); return; }
        msgEl.className = "form-msg";
        listEl.innerHTML = json.data.length ? json.data.map(r => `
          <li>
            <span>${esc(r.judul)}<small>${esc(r.jenis)} · ${esc(r.nama)} · ${esc(r.kontak)}</small><small>Rencana ambil: ${esc(r.tanggal)} · masuk ${esc(new Date(r.waktu).toLocaleString("id-ID"))}</small></span>
            <span class="row-end"><span class="pill ${(r.status || "menunggu") === "dikembalikan" ? "status-tersedia" : "status-dipinjam"}">${({ menunggu: "Menunggu", dipinjam: "Dipinjam", dikembalikan: "Sudah kembali" })[r.status || "menunggu"]}</span>${(r.status || "menunggu") === "menunggu" ? `<button type="button" class="mini-btn" data-ubah="${esc(r.id)}" data-status="dipinjam">Tandai dipinjam</button>` : ""}${r.status === "dipinjam" ? `<button type="button" class="mini-btn" data-ubah="${esc(r.id)}" data-status="dikembalikan">Tandai kembali</button>` : ""}<button type="button" class="mini-btn mini-danger" data-hapus="${esc(r.id)}">Hapus</button></span>
          </li>`).join("") : `<li><span>Belum ada permintaan masuk.</span></li>`;
      } catch(err){
        listEl.innerHTML = "";
        showMsg("Notifikasi belum bisa dimuat. Pastikan halaman dibuka dari hosting PHP.", "err");
      }
    };

    panel.hidden = false;
    formEl.addEventListener("submit", (e) => {
      e.preventDefault();
      setKey(keyEl.value);
      keyEl.value = "";
      muat();
    });
    listEl.addEventListener("click", async (e) => {
      const btn = e.target.closest("[data-hapus],[data-ubah]");
      if(!btn) return;
      const payload = btn.dataset.hapus !== undefined
        ? { aksi: "hapus", id: btn.dataset.hapus, kunci: getKey() }
        : { aksi: "ubah", id: btn.dataset.ubah, status: btn.dataset.status, kunci: getKey() };
      try {
        const json = await phpPost(payload);
        if(!json.ok){ showMsg(json.pesan, "err"); return; }
      } catch(err){
        showMsg("Permintaan belum bisa dihapus.", "err");
        return;
      }
      muat();
    });
    // Catat peminjaman langsung oleh pengelola (misalnya pengunjung datang ke meja layanan)
    const catatForm = document.getElementById("catatForm");
    const catatBook = document.getElementById("catatBook");
    const catatMsg = document.getElementById("catatMsg");
    catatBook.innerHTML = books.map(b => `<option value="${esc(b.title)}">${esc(b.title)}</option>`).join("");
    document.getElementById("catatDate").value = todayISO();
    catatForm.addEventListener("submit", async (e) => {
      e.preventDefault();
      const nama = document.getElementById("catatName").value.trim();
      const tanggal = document.getElementById("catatDate").value;
      if(!nama){
        catatMsg.textContent = "Isi nama peminjam.";
        catatMsg.className = "form-msg show err";
        return;
      }
      try {
        const json = await phpPost({ aksi: "catat", judul: catatBook.value, nama, tanggal, kunci: getKey() });
        if(!json.ok){
          catatMsg.textContent = json.pesan;
          catatMsg.className = "form-msg show err";
          return;
        }
        catatForm.reset();
        document.getElementById("catatDate").value = todayISO();
        catatMsg.textContent = "Peminjaman sudah dicatat.";
        catatMsg.className = "form-msg show ok";
        muat();
      } catch(err){
        catatMsg.textContent = "Peminjaman belum tersimpan.";
        catatMsg.className = "form-msg show err";
      }
    });
    if(getKey()) muat();
  }

  // ---------- MOTION & GSAP HELPERS ----------
  function bindCardHover(card){
    if(!M) return;
    const lift = () => M.animate(card, { transform: "translateY(-10px)" }, { duration: 0.3, easing: EASE_OUT });
    const settle = () => M.animate(card, { transform: "translateY(0px)" }, { duration: 0.4, easing: EASE_OUT });
    card.addEventListener("mouseenter", lift);
    card.addEventListener("mouseleave", settle);
    card.addEventListener("focus", lift);
    card.addEventListener("blur", settle);
  }

  function revealBookCards(){
    if(!M || !bookGridRevealed) return;
    M.animate(
      bookGrid.querySelectorAll(".book-card"),
      { opacity: [0, 1], transform: ["translateY(44px) scale(0.96)", "translateY(0px) scale(1)"] },
      { duration: 0.8, delay: M.stagger(0.1), easing: EASE_OUT }
    );
  }

  function onceInView(el, fn){
    let done = false;
    M.inView(el, () => { if(!done){ done = true; fn(); } });
  }

  function splitWords(el){
    const words = el.textContent.trim().split(/\s+/);
    el.innerHTML = words.map(w => `<span class="word"><span class="word-in">${w}</span></span>`).join(" ");
    return el.querySelectorAll(".word-in");
  }

  function labelGenre(g){
    const map = { "fiksi":"Fiksi", "non-fiksi":"Non-Fiksi", "sains":"Sains", "sejarah":"Sejarah", "anak":"Anak" };
    return map[g] || g;
  }

  filterChips.forEach(chip => {
    chip.addEventListener("click", () => {
      filterChips.forEach(c => c.setAttribute("aria-pressed","false"));
      chip.setAttribute("aria-pressed","true");
      activeGenre = chip.dataset.genre;
      renderBooks();
    });
  });

  searchInput.addEventListener("input", renderBooks);

  // ---------- MODAL ----------
  const modalBackdrop = document.getElementById("modalBackdrop");
  const modalTitle = document.getElementById("modalTitle");
  const modalAuthor = document.getElementById("modalAuthor");
  const modalGenre = document.getElementById("modalGenre");
  const modalShelf = document.getElementById("modalShelf");
  const modalStatus = document.getElementById("modalStatus");
  const modalDesc = document.getElementById("modalDesc");
  const modalCover = document.getElementById("modalCover");
  const modalActionBtn = document.getElementById("modalActionBtn");
  const modalClose = document.getElementById("modalClose");
  let lastFocused = null;

  function openModal(book){
    lastFocused = document.activeElement;
    modalTitle.textContent = book.title;
    modalCover.innerHTML = coverHTML(book);
    modalAuthor.textContent = book.author;
    modalGenre.textContent = labelGenre(book.genre);
    modalShelf.textContent = book.shelf;
    modalStatus.textContent = book.status === "tersedia" ? "Tersedia" : "Sedang Dipinjam";
    modalDesc.textContent = book.desc;
    modalActionBtn.textContent = book.status === "tersedia" ? "Ajukan Pinjam" : "Daftar Tunggu";
    modalActionBtn.onclick = () => {
      closeModal();
      document.getElementById("reqBook").value = book.title;
      tampilkanBagian("pinjaman");
      const target = document.getElementById("pinjaman");
      if(lenis) lenis.scrollTo(target, { offset: -80 }); else target.scrollIntoView({ behavior: "smooth" });
      setTimeout(() => document.getElementById("reqName").focus({ preventScroll: true }), 600);
    };
    modalActionBtn.disabled = false;
    modalBackdrop.classList.add("open");
    if(lenis) lenis.stop();
    modalClose.focus();
    document.addEventListener("keydown", handleModalKeydown);
  }

  function closeModal(){
    modalBackdrop.classList.remove("open");
    if(lenis) lenis.start();
    document.removeEventListener("keydown", handleModalKeydown);
    if(lastFocused) lastFocused.focus();
  }

  function handleModalKeydown(e){
    if(e.key === "Escape") closeModal();
  }

  modalClose.addEventListener("click", closeModal);
  modalBackdrop.addEventListener("click", (e) => {
    if(e.target === modalBackdrop) closeModal();
  });

  // ---------- MOBILE MENU ----------
  const menuBtn = document.getElementById("menuBtn");
  const navLinks = document.getElementById("sidebar");
  menuBtn.addEventListener("click", () => {
    const isOpen = navLinks.classList.toggle("open");
    menuBtn.setAttribute("aria-expanded", String(isOpen));
  });
  navLinks.querySelectorAll("a").forEach(link => {
    link.addEventListener("click", () => {
      navLinks.classList.remove("open");
      menuBtn.setAttribute("aria-expanded","false");
    });
  });

  document.getElementById("sideScrim").addEventListener("click", () => {
    navLinks.classList.remove("open");
    menuBtn.setAttribute("aria-expanded", "false");
  });

  // ---------- FORM KONTAK ----------
  const contactForm = document.getElementById("contactForm");
  const formMsg = document.getElementById("formMsg");

  contactForm.addEventListener("submit", (e) => {
    e.preventDefault();
    const nama = document.getElementById("namaInput").value.trim();
    const email = document.getElementById("emailInput").value.trim();
    const pesan = document.getElementById("pesanInput").value.trim();
    const emailValid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);

    formMsg.classList.remove("show","ok","err");

    if(!nama || !email || !pesan){
      formMsg.textContent = "Mohon lengkapi semua kolom sebelum mengirim pesan.";
      formMsg.classList.add("show","err");
      return;
    }
    if(!emailValid){
      formMsg.textContent = "Format email belum benar. Periksa kembali alamat emailmu.";
      formMsg.classList.add("show","err");
      return;
    }

    formMsg.textContent = "Terima kasih, " + nama + ". Pesanmu sudah kami terima dan akan segera dibalas.";
    formMsg.classList.add("show","ok");
    contactForm.reset();
  });

  // ---------- VANTA (latar hero) & LOTTIE (fitur) ----------
  function initVanta(){
    if(reduceMotion || !window.VANTA || !window.THREE) return;
    window.VANTA.NET({
      el: "#heroBg", mouseControls: true, touchControls: true, gyroControls: false,
      minHeight: 200.0, minWidth: 200.0, scale: 1.0, scaleMobile: 1.0,
      color: 0xb5893f, backgroundColor: 0xf7f1e6, points: 9.0, maxDistance: 20.0, spacing: 18.0
    });
  }

  // ---------- LOTTIE: ikon animasi untuk kartu fitur (data JSON ditulis langsung di halaman) ----------
  const LOTTIE_WARNA = { emas: [0.71, 0.54, 0.25, 1], pine: [0.17, 0.24, 0.19, 1] };
  const kf = (keys, fn) => ({ a: 1, k: keys.map(([t, ...v]) => ({ t, s: fn(...v) })) });
  function lapisBentuk(ind, nama, tipe, ukuran, warna, ks){
    return {
      ddd: 0, ind, ty: 4, nm: nama, sr: 1, ao: 0, ip: 0, op: 120, st: 0, bm: 0,
      ks: Object.assign({ o: { a: 0, k: 100 }, r: { a: 0, k: 0 }, p: { a: 0, k: [0, 0, 0] }, a: { a: 0, k: [0, 0, 0] }, s: { a: 0, k: [100, 100, 100] } }, ks),
      shapes: [{ ty: "gr", nm: nama, it: [
        tipe === "el"
          ? { ty: "el", d: 1, nm: "bentuk", p: { a: 0, k: [0, 0] }, s: { a: 0, k: ukuran } }
          : { ty: "rc", d: 1, nm: "bentuk", p: { a: 0, k: [0, 0] }, s: { a: 0, k: ukuran }, r: { a: 0, k: 6 } },
        { ty: "fl", nm: "isi", c: { a: 0, k: LOTTIE_WARNA[warna] }, o: { a: 0, k: 100 }, r: 1 },
        { ty: "tr", nm: "transformasi", p: { a: 0, k: [0, 0] }, a: { a: 0, k: [0, 0] }, s: { a: 0, k: [100, 100] }, r: { a: 0, k: 0 }, o: { a: 0, k: 100 }, sk: { a: 0, k: 0 }, sa: { a: 0, k: 0 } }
      ] }]
    };
  }
  const lottieData = (layers) => ({ v: "5.7.4", fr: 30, ip: 0, op: 120, w: 200, h: 120, nm: "ikon", ddd: 0, assets: [], layers });

  // Buku: tiga rak yang naik turun bergantian, satu putaran 4 detik
  const bukuData = lottieData([0, 1, 2].map(i => lapisBentuk(i + 1, "buku " + (i + 1), "rc", [22, 64 + i * 12], i === 1 ? "pine" : "emas", {
    p: { a: 0, k: [72 + i * 28, 62, 0] },
    s: kf([[0, 100], [i * 10 + 1, 100], [i * 10 + 31, 120], [i * 10 + 61, 100], [120, 100]], v => [100, v, 100])
  })));

  // Pinjam: lingkaran yang mengembang lalu memudar, dengan titik di tengah yang bernapas
  const pinjamData = lottieData([
    lapisBentuk(1, "cincin", "el", [80, 80], "emas", {
      p: { a: 0, k: [100, 60, 0] },
      s: kf([[0, 70], [120, 140]], v => [v, v, 100]),
      o: kf([[0, 60], [120, 0]], v => [v])
    }),
    lapisBentuk(2, "pusat", "el", [44, 44], "pine", {
      p: { a: 0, k: [100, 60, 0] },
      s: kf([[0, 100], [60, 112], [120, 100]], v => [v, v, 100])
    })
  ]);

  // Tenang: bulan yang melayang pelan dan dua bintang yang berkedip
  const tenangData = lottieData([
    lapisBentuk(1, "bulan", "el", [56, 56], "emas", {
      p: kf([[0, 100, 70], [60, 100, 50], [120, 100, 70]], (x, y) => [x, y, 0])
    }),
    lapisBentuk(2, "bintang 1", "el", [6, 6], "pine", {
      p: { a: 0, k: [52, 34, 0] },
      o: kf([[0, 100], [60, 20], [120, 100]], v => [v])
    }),
    lapisBentuk(3, "bintang 2", "el", [6, 6], "pine", {
      p: { a: 0, k: [150, 30, 0] },
      o: kf([[0, 20], [60, 100], [120, 20]], v => [v])
    })
  ]);

  function initLottieFitur(){
    if(!window.lottie) return;
    [["lottieBuku", bukuData], ["lottiePinjam", pinjamData], ["lottieTenang", tenangData]].forEach(([id, data]) => {
      const el = document.getElementById(id);
      if(el) lottie.loadAnimation({ container: el, renderer: "svg", loop: !reduceMotion, autoplay: true, animationData: data });
    });
  }

  // ---------- ANIMASI SAAT MUNCUL (fade, slide up/down, scale, dan berurutan) ----------
  function initReveal(){
    document.querySelectorAll("[data-stagger]").forEach(grup => {
      [...grup.children].forEach((el, i) => el.style.setProperty("--delay", (i * 90) + "ms"));
    });
    if(reduceMotion || !("IntersectionObserver" in window)) return;
    document.documentElement.classList.add("js-reveal");
    const io = new IntersectionObserver((entries) => {
      entries.forEach(en => {
        if(en.isIntersecting){
          en.target.classList.add("is-in");
          io.unobserve(en.target);
        }
      });
    }, { threshold: 0.15 });
    document.querySelectorAll("[data-reveal]").forEach(el => io.observe(el));
  }

  // ---------- SETIAP MENU PUNYA HALAMAN SENDIRI ----------
  // Klik menu: hanya bagian itu yang tampil. Beranda: seluruh situs tampil lagi.
  const BAGIAN_TERSENDIRI = ["dashboard", "pinjaman", "koleksi", "keanggotaan", "jam-lokasi", "kontak", "profil"];

  function tampilkanBagian(id){   // id null = seluruh situs
    document.querySelectorAll(".app-main section, .app-main .marquee, .app-main footer").forEach(el => {
      el.classList.toggle("view-hidden", id !== null && el.id !== id);
    });
    document.documentElement.classList.toggle("view-aktif", id !== null);
    if(window.ScrollTrigger) ScrollTrigger.refresh();
    if(lenis) lenis.resize();
  }

  function initTampilanBagian(){
    // Fase capture: tampilan berubah dulu, baru Lenis atau scroll bawaan menuju target
    document.addEventListener("click", (e) => {
      const tautan = e.target.closest('a[href^="#"]');
      if(!tautan) return;
      const id = tautan.getAttribute("href").slice(1);
      if(BAGIAN_TERSENDIRI.includes(id)) tampilkanBagian(id);
      else if(document.documentElement.classList.contains("view-aktif")) tampilkanBagian(null);
    }, true);
  }

  // ---------- ID CARD: miring mengikuti kursor atau jari ----------
  function initIdCard(){
    const kartu = document.getElementById("idCard");
    if(!kartu || reduceMotion) return;
    const MAKS = 12;
    const datar = "perspective(900px) rotateX(0deg) rotateY(0deg) scale(1)";
    const perbarui = (e) => {
      const r = kartu.getBoundingClientRect();
      const x = (e.clientX - r.left) / r.width;
      const y = (e.clientY - r.top) / r.height;
      const rotY = (x - 0.5) * 2 * MAKS;
      const rotX = (0.5 - y) * 2 * MAKS;
      kartu.style.transform = `perspective(900px) rotateX(${rotX.toFixed(2)}deg) rotateY(${rotY.toFixed(2)}deg) scale(1.02)`;
      kartu.style.setProperty("--sx", (x * 100).toFixed(1) + "%");
      kartu.style.setProperty("--sy", (y * 100).toFixed(1) + "%");
    };
    const reset = () => { kartu.style.transform = datar; };
    kartu.addEventListener("pointermove", perbarui);
    kartu.addEventListener("pointerdown", perbarui);
    kartu.addEventListener("pointerleave", reset);
    kartu.addEventListener("pointerup", reset);
    kartu.addEventListener("pointercancel", reset);
  }

  // init
  renderBooks();
  renderDashboard();
  initLoanRecap();
  initPinjamForm();
  initNotifikasi();
  initVanta();
  initLottieFitur();
  initReveal();
  initTampilanBagian();
  initIdCard();
  document.getElementById("footYear").textContent = new Date().getFullYear();

  // ---------- HERO: kata melayang, huruf bergeser, dan fokus dari buram ----------
  function initHeroText(){
    const h = document.querySelector("h1.headline");
    if(!h) return;
    const teks = h.textContent.trim();
    const rentang = h.dataset.hl ? h.dataset.hl.split("-").map(Number) : [-1, -1];
    h.setAttribute("aria-label", teks);
    h.innerHTML = teks.split(/\s+/).map((kata, i) => {
      const sorot = i >= rentang[0] && i <= rentang[1] ? " hl" : "";
      return `<span class="hw${sorot}" aria-hidden="true">${[...kata].map(c => `<span class="hc">${c}</span>`).join("")}</span>`;
    }).join(" ");

    const tl = gsap.timeline({ defaults: { ease: "power2.out" } });
    h.querySelectorAll(".hw").forEach((w, i) => {
      const mulai = i * 0.28;
      tl.fromTo(w, { y: 18 }, { y: 0, duration: 1.1 }, mulai);
      tl.fromTo(w.querySelectorAll(".hc"),
        { x: -10, opacity: 0, filter: "blur(10px)" },
        { x: 0, opacity: 1, filter: "blur(0px)", duration: 0.9, stagger: 0.03 }, mulai);
      if(w.classList.contains("hl")){
        tl.to(w, { backgroundSize: "100% 40%", duration: 0.7 }, mulai + 0.8);
      }
    });
  }

  // ---------- START SITE: animasi & smooth scroll dimulai setelah login ----------
  let siteStarted = false;
  function startSite(){
  if(siteStarted) return;
  siteStarted = true;

  // ---------- GSAP + SCROLLTRIGGER: judul muncul per kata ----------
  if(useGSAP){
    gsap.registerPlugin(ScrollTrigger);
    initHeroText();
    document.querySelectorAll(".section-head h2").forEach(h => {
      const words = splitWords(h);
      if(h.dataset.hl){
        const [desde, sampai] = h.dataset.hl.split("-").map(Number);
        const kata = [...words].slice(desde, sampai + 1);
        gsap.to(kata, {
          backgroundSize: "100% 40%", duration: 0.7, ease: "power2.out", stagger: 0.1, delay: 0.5,
          scrollTrigger: { trigger: h, start: "top 85%", once: true }
        });
      }
      gsap.from(words, {
        yPercent: 110,
        duration: 0.9,
        ease: "power4.out",
        stagger: 0.09,
        scrollTrigger: { trigger: h, start: "top 85%", once: true }
      });
    });
  }

  // ---------- MOTION: animasi masuk kartu & hover ----------
  if(M){
    const heroCard = document.querySelector(".catalog-card");
    const memberCards = document.querySelectorAll(".member-card");

    if(heroCard){
      heroCard.style.opacity = "0";
      onceInView(heroCard, () => {
        M.animate(heroCard,
          { opacity: [0, 1], transform: ["translateX(32px) rotate(2deg)", "translateX(0px) rotate(0deg)"] },
          { duration: 0.8, easing: EASE_OUT });
      });
    }

    memberCards.forEach(c => { c.style.opacity = "0"; bindCardHover(c); });
    onceInView(document.querySelector(".membership-grid"), () => {
      M.animate(memberCards,
        { opacity: [0, 1], transform: ["translateY(56px) scale(0.96)", "translateY(0px) scale(1)"] },
        { duration: 0.9, delay: M.stagger(0.14), easing: EASE_OUT });
    });

    onceInView(bookGrid, () => {
      bookGridRevealed = true;
      revealBookCards();
    });
  }

  // ---------- LENIS: smooth scroll (disinkronkan dengan GSAP ticker) ----------
  if(!reduceMotion && window.Lenis){
    lenis = new Lenis({ duration: 1.1, anchors: true });
    if(useGSAP){
      lenis.on("scroll", ScrollTrigger.update);
      gsap.ticker.add(time => lenis.raf(time * 1000));
      gsap.ticker.lagSmoothing(0);
    } else {
      const loop = t => { lenis.raf(t); requestAnimationFrame(loop); };
      requestAnimationFrame(loop);
    }
  }

  }

  // ---------- LOGIN GATE (email & kata sandi) ----------
  const LOGIN_EMAIL = "usamahlaitsurrahman@gmail.com";
  const LOGIN_PASSWORD = "usamahaja";
  const loginGate = document.getElementById("loginGate");
  const loginForm = document.getElementById("loginForm");
  const loginMsg = document.getElementById("loginMsg");
  const loginEmail = document.getElementById("loginEmail");
  const loginPassword = document.getElementById("loginPassword");

  function openSite(){
    loginGate.classList.add("hidden");
    document.documentElement.classList.add("authed");
    document.body.style.overflow = "";
    try { sessionStorage.setItem("pi-auth", "1"); } catch(e){}
    startSite();
    if(lenis) lenis.start();
  }

  const loginBtn = loginForm.querySelector("button");
  const loginCard = document.querySelector(".login-card");
  loginForm.addEventListener("submit", (e) => {
    e.preventDefault();
    if(loginBtn.classList.contains("is-loading") || loginBtn.classList.contains("is-success")) return;
    const email = loginEmail.value.trim().toLowerCase();
    const cocok = email === LOGIN_EMAIL && loginPassword.value === LOGIN_PASSWORD;
    loginBtn.disabled = true;
    loginBtn.classList.add("is-loading");
    setTimeout(() => {
      if(cocok){
        loginBtn.classList.remove("is-loading");
        loginBtn.classList.add("is-success");
        loginMsg.textContent = "Berhasil login! Selamat datang di Maktabah.";
        loginMsg.classList.remove("err");
        loginMsg.classList.add("show", "ok");
        setTimeout(openSite, 1200);
        return;
      }
      loginBtn.classList.remove("is-loading");
      loginBtn.disabled = false;
      loginMsg.textContent = "Email atau kata sandi belum sesuai. Coba periksa kembali.";
      loginMsg.classList.remove("ok");
      loginMsg.classList.add("show", "err");
      loginPassword.value = "";
      loginCard.classList.remove("shake");
      void loginCard.offsetWidth;
      loginCard.classList.add("shake");
      loginPassword.focus();
    }, 700);
  });

  // ---------- KELUAR ----------
  document.getElementById("logoutBtn").addEventListener("click", () => {
    try { sessionStorage.removeItem("pi-auth"); } catch(e){}
    document.documentElement.classList.remove("authed");
    loginGate.classList.remove("hidden");
    loginForm.reset();
    loginMsg.textContent = "";
    loginMsg.classList.remove("show","err","ok");
    loginBtn.disabled = false;
    loginBtn.classList.remove("is-loading", "is-success");
    navLinks.classList.remove("open");
    menuBtn.setAttribute("aria-expanded","false");
    if(lenis) lenis.stop();
    window.scrollTo(0, 0);
    document.body.style.overflow = "hidden";
    loginEmail.focus();
  });

  let authed = false;
  try { authed = sessionStorage.getItem("pi-auth") === "1"; } catch(e){}
  if(authed){
    openSite();
  } else {
    document.body.style.overflow = "hidden";
    loginEmail.focus();
  }
})();
</script>

</body>
</html>
