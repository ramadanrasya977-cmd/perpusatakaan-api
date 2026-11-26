<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Perpustakaan</title>
    <link rel="stylesheet" href="{{ asset('css/library.css') }}">
    <script src="{{ asset('js/library.js') }}" defer></script>
</head>
<body>
    <section class="login-screen" id="login-screen">
        <div class="login-card">
            <a class="brand brand-dark" href="/">
                <span class="brand-mark">P</span>
                <span>Ruang Baca<small>PERPUSTAKAAN</small></span>
            </a>
            <p class="eyebrow">SELAMAT DATANG</p>
            <h1>Masuk ke perpustakaan</h1>
            <p class="muted">Kelola buku, anggota, dan transaksi dalam satu tempat.</p>
            <form id="login-form">
                <label for="login-email">Email</label>
                <input id="login-email" name="email" type="email" autocomplete="username" required value="admin@example.com">
                <label for="login-password">Kata sandi</label>
                <input id="login-password" name="password" type="password" autocomplete="current-password" required value="password">
                <p class="form-message" id="login-message" role="alert"></p>
                <button class="button button-primary button-wide" type="submit">Masuk</button>
            </form>
            <p class="login-hint">Akun demo: admin@example.com / password</p>
        </div>
        <div class="login-art" aria-hidden="true">
            <div class="art-circle"></div>
            <div class="book-stack">
                <span></span><span></span><span></span><span></span>
            </div>
            <p>Temukan cerita,<br>rawat pengetahuan.</p>
        </div>
    </section>

    <div class="app-shell" id="app-shell" hidden>
        <aside class="sidebar">
            <a class="brand" href="/">
                <span class="brand-mark">P</span>
                <span>Ruang Baca<small>PERPUSTAKAAN</small></span>
            </a>
            <p class="nav-label">MENU UTAMA</p>
            <nav class="main-nav" aria-label="Navigasi utama">
                <button class="nav-item active" data-page="overview"><span>◫</span> Ringkasan</button>
                <button class="nav-item" data-page="books"><span>▤</span> Buku</button>
                <button class="nav-item" data-page="members"><span>♙</span> Anggota</button>
                <button class="nav-item" data-page="loans"><span>⇄</span> Peminjaman</button>
            </nav>
            <div class="sidebar-bottom">
                <a class="docs-link" href="/api/documentation" target="_blank" rel="noreferrer">Dokumentasi API ↗</a>
                <button class="nav-item logout-button" id="logout-button"><span>↪</span> Keluar</button>
            </div>
        </aside>

        <main class="main-content">
            <header class="topbar">
                <div>
                    <p class="eyebrow" id="page-eyebrow">DASHBOARD</p>
                    <h1 id="page-heading">Ringkasan</h1>
                </div>
                <div class="profile-chip">
                    <span class="profile-avatar" id="profile-avatar">A</span>
                    <span id="profile-name">Admin</span>
                </div>
            </header>

            <div class="notice" id="notice" role="status" hidden></div>

            <section class="page-view" id="page-overview">
                <div class="welcome-banner">
                    <div>
                        <p class="eyebrow">PANEL PERPUSTAKAAN</p>
                        <h2>Selamat datang kembali<span class="accent">.</span></h2>
                        <p>Berikut gambaran singkat aktivitas perpustakaan Anda.</p>
                    </div>
                    <div class="banner-icon" aria-hidden="true">▤</div>
                </div>
                <div class="stat-grid">
                    <article class="stat-card">
                        <span class="stat-icon icon-lilac">▤</span>
                        <p>Total judul buku</p>
                        <strong id="stat-books">—</strong>
                        <small>Judul terdaftar</small>
                    </article>
                    <article class="stat-card">
                        <span class="stat-icon icon-mint">♙</span>
                        <p>Anggota</p>
                        <strong id="stat-members">—</strong>
                        <small>Anggota terdaftar</small>
                    </article>
                    <article class="stat-card">
                        <span class="stat-icon icon-peach">⇄</span>
                        <p>Sedang dipinjam</p>
                        <strong id="stat-borrowed">—</strong>
                        <small>Belum dikembalikan</small>
                    </article>
                </div>
                <div class="content-card">
                    <div class="card-heading">
                        <div>
                            <p class="eyebrow">AKTIVITAS</p>
                            <h2>Peminjaman terbaru</h2>
                        </div>
                        <button class="button button-secondary" data-go-page="loans">Lihat peminjaman</button>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>Anggota</th><th>Buku</th><th>Tanggal pinjam</th><th>Jatuh tempo</th><th>Status</th></tr></thead>
                            <tbody id="recent-loans"></tbody>
                        </table>
                        <p class="empty-state" id="recent-empty" hidden>Belum ada transaksi peminjaman.</p>
                    </div>
                </div>
            </section>

            <section class="page-view" id="page-books" hidden>
                <div class="content-card">
                    <div class="card-heading">
                        <div><p class="eyebrow">KOLEKSI</p><h2>Daftar buku</h2></div>
                        <div class="heading-actions">
                            <input class="search-input" id="book-search" type="search" placeholder="Cari buku...">
                            <button class="button button-primary" id="add-book">+ Tambah buku</button>
                        </div>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>Kode</th><th>Judul buku</th><th>Penulis</th><th>Kategori</th><th>Stok</th><th>Aksi</th></tr></thead>
                            <tbody id="books-table"></tbody>
                        </table>
                        <p class="empty-state" id="books-empty" hidden>Belum ada buku yang cocok.</p>
                    </div>
                </div>
            </section>

            <section class="page-view" id="page-members" hidden>
                <div class="content-card">
                    <div class="card-heading">
                        <div><p class="eyebrow">PEMUSTAKA</p><h2>Daftar anggota</h2></div>
                        <div class="heading-actions">
                            <input class="search-input" id="member-search" type="search" placeholder="Cari anggota...">
                            <button class="button button-primary" id="add-member">+ Tambah anggota</button>
                        </div>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>No. anggota</th><th>Nama</th><th>Alamat</th><th>Kontak</th><th>Aksi</th></tr></thead>
                            <tbody id="members-table"></tbody>
                        </table>
                        <p class="empty-state" id="members-empty" hidden>Belum ada anggota yang cocok.</p>
                    </div>
                </div>
            </section>

            <section class="page-view" id="page-loans" hidden>
                <div class="content-card">
                    <div class="card-heading">
                        <div><p class="eyebrow">SIRKULASI</p><h2>Peminjaman & pengembalian</h2></div>
                        <button class="button button-primary" id="add-loan">+ Catat peminjaman</button>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>Anggota</th><th>Buku</th><th>Tanggal pinjam</th><th>Jatuh tempo</th><th>Dikembalikan</th><th>Status</th><th>Aksi</th></tr></thead>
                            <tbody id="loans-table"></tbody>
                        </table>
                        <p class="empty-state" id="loans-empty" hidden>Belum ada transaksi peminjaman.</p>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <dialog class="form-dialog" id="form-dialog">
        <form id="entity-form">
            <div class="dialog-heading">
                <div><p class="eyebrow" id="dialog-eyebrow">FORM DATA</p><h2 id="dialog-title">Tambah data</h2></div>
                <button class="icon-button" id="close-dialog" type="button" aria-label="Tutup">×</button>
            </div>
            <div class="form-fields" id="form-fields"></div>
            <div class="dialog-actions">
                <button class="button button-secondary" id="cancel-dialog" type="button">Batal</button>
                <button class="button button-primary" id="save-entity" type="submit">Simpan</button>
            </div>
        </form>
    </dialog>

    <dialog class="detail-dialog" id="detail-dialog">
        <div class="dialog-heading">
            <div><p class="eyebrow">INFORMASI</p><h2>Detail data</h2></div>
            <button class="icon-button" id="close-detail" type="button" aria-label="Tutup">×</button>
        </div>
        <dl id="detail-content"></dl>
    </dialog>
</body>
</html>
