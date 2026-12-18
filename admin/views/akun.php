<?php
if (!defined("ANGKUTIN_ADMIN")) {
    http_response_code(403);
    exit("Akses ditolak.");
}

// Statistik akun pelanggan & kurir
$statAkun = [
    "total" => 0,
    "pelanggan" => 0,
    "kurir" => 0,
    "aktif" => 0,
    "nonaktif" => 0
];

$resStatAkun = mysqli_query(
    $conn,
    "SELECT role, status_akun, COUNT(*) AS jml
     FROM users
     WHERE role IN ('pelanggan', 'kurir')
     GROUP BY role, status_akun"
);
if ($resStatAkun) {
    while ($r = mysqli_fetch_assoc($resStatAkun)) {
        $j = (int) $r["jml"];
        $statAkun["total"] += $j;
        if ($r["role"] === "pelanggan") $statAkun["pelanggan"] += $j;
        if ($r["role"] === "kurir") $statAkun["kurir"] += $j;
        if ($r["status_akun"] === "aktif") $statAkun["aktif"] += $j;
        if ($r["status_akun"] === "nonaktif") $statAkun["nonaktif"] += $j;
    }
}

$filterRole = $_GET["role"] ?? "semua";
if (!in_array($filterRole, ["semua", "pelanggan", "kurir"], true)) {
    $filterRole = "semua";
}

$filterStatusAkun = $_GET["status_akun"] ?? "semua";
if (!in_array($filterStatusAkun, ["semua", "aktif", "nonaktif"], true)) {
    $filterStatusAkun = "semua";
}

$cariUser = trim($_GET["q"] ?? "");

$whereAkun = ["u.role IN ('pelanggan', 'kurir')"];
$typesAkun = "";
$paramsAkun = [];

if ($filterRole !== "semua") {
    $whereAkun[] = "u.role = ?";
    $typesAkun .= "s";
    $paramsAkun[] = $filterRole;
}
if ($filterStatusAkun !== "semua") {
    $whereAkun[] = "u.status_akun = ?";
    $typesAkun .= "s";
    $paramsAkun[] = $filterStatusAkun;
}
if ($cariUser !== "") {
    $whereAkun[] = "(u.username LIKE ? OR u.email LIKE ?)";
    $typesAkun .= "ss";
    $likeUser = "%" . $cariUser . "%";
    $paramsAkun[] = $likeUser;
    $paramsAkun[] = $likeUser;
}

require_once __DIR__ . "/../../includes/password_reset_helper.php";
pastikanSkemaResetPassword($conn);
$adaLogResetAdmin = angkutinTabelAda($conn, "admin_password_reset_logs");

$sqlSelectReset = $adaLogResetAdmin
    ? "(SELECT MAX(l.created_at)
        FROM admin_password_reset_logs l
        WHERE l.target_user_id = u.id AND l.status_proses = 'berhasil_dikirim') AS reset_terakhir"
    : "NULL AS reset_terakhir";

$sqlAkun = "SELECT
                u.id,
                u.username,
                u.email,
                u.role,
                u.status_akun,
                u.created_at,
                (SELECT COUNT(*) FROM pesanan p WHERE p.user_id = u.id) AS jumlah_pesanan,
                (SELECT COUNT(*) FROM pesanan p WHERE p.kurir_id = u.id) AS jumlah_tugas,
                {$sqlSelectReset}
            FROM users u
            WHERE " . implode(" AND ", $whereAkun) . "
            ORDER BY u.role ASC, u.created_at DESC";

$stmtAkun = mysqli_prepare($conn, $sqlAkun);
$daftarAkun = [];
if ($stmtAkun) {
    if ($typesAkun !== "") {
        mysqli_stmt_bind_param($stmtAkun, $typesAkun, ...$paramsAkun);
    }
    mysqli_stmt_execute($stmtAkun);
    $resAkun = mysqli_stmt_get_result($stmtAkun);
    while ($row = mysqli_fetch_assoc($resAkun)) {
        $daftarAkun[] = $row;
    }
    mysqli_stmt_close($stmtAkun);
}

$currentAkunQuery = http_build_query([
    "role" => $filterRole,
    "status_akun" => $filterStatusAkun,
    "q" => $cariUser
]);
?>

<section class="stats-grid stats-5">
    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">Total Akun</span>
            <span class="stat-dot"></span>
        </div>
        <strong class="stat-value"><?= $statAkun["total"] ?></strong>
        <span class="stat-sub">Pelanggan &amp; Kurir</span>
    </div>
    <div class="stat-card accent-blue">
        <div class="stat-top">
            <span class="stat-label">Akun Pelanggan</span>
            <span class="stat-dot blue"></span>
        </div>
        <strong class="stat-value"><?= $statAkun["pelanggan"] ?></strong>
        <span class="stat-sub">Pengguna terdaftar</span>
    </div>
    <div class="stat-card accent-amber">
        <div class="stat-top">
            <span class="stat-label">Akun Kurir</span>
            <span class="stat-dot amber"></span>
        </div>
        <strong class="stat-value"><?= $statAkun["kurir"] ?></strong>
        <span class="stat-sub">Kurir pengangkutan</span>
    </div>
    <div class="stat-card accent-green">
        <div class="stat-top">
            <span class="stat-label">Akun Aktif</span>
            <span class="stat-dot green"></span>
        </div>
        <strong class="stat-value"><?= $statAkun["aktif"] ?></strong>
        <span class="stat-sub">Bisa login &amp; aktif</span>
    </div>
    <div class="stat-card accent-red">
        <div class="stat-top">
            <span class="stat-label">Akun Nonaktif</span>
            <span class="stat-dot red"></span>
        </div>
        <strong class="stat-value"><?= $statAkun["nonaktif"] ?></strong>
        <span class="stat-sub">Diblokir sementara</span>
    </div>
</section>

<section class="panel">
    <div class="panel-header">
        <div>
            <h2>Daftar Akun Pelanggan &amp; Kurir</h2>
            <p>Nonaktifkan sementara untuk memblokir login, atau hapus permanen tanpa menghilangkan rekap penghasilan.</p>
        </div>
        <span class="pill-tag"><?= count($daftarAkun) ?> akun ditemukan</span>
    </div>

    <?php
        $jumlahFilterAkunAktif = ($cariUser !== "" ? 1 : 0)
            + ($filterRole !== "semua" ? 1 : 0)
            + ($filterStatusAkun !== "semua" ? 1 : 0);
    ?>
    <div class="filter-collapse-wrap <?= $jumlahFilterAkunAktif > 0 ? 'is-open' : '' ?>" id="adminFilterAkun" style="margin-bottom:18px;">
        <div class="mobile-filter-bar">
            <button type="button" class="btn btn-outline btn-sm mobile-filter-toggle" data-filter-target="adminFilterAkun" aria-expanded="<?= $jumlahFilterAkunAktif > 0 ? 'true' : 'false' ?>">
                <span class="mobile-filter-toggle-label">
                    <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon></svg>
                    <span>Filter</span>
                    <?php if ($jumlahFilterAkunAktif > 0): ?>
                        <span class="filter-active-badge"><?= $jumlahFilterAkunAktif ?></span>
                    <?php endif; ?>
                </span>
                <span class="filter-chevron" aria-hidden="true">&#9662;</span>
            </button>
            <?php if ($jumlahFilterAkunAktif > 0): ?>
                <a href="index.php?page=akun" class="btn btn-outline btn-sm mobile-filter-reset-inline">Reset</a>
            <?php endif; ?>
        </div>

        <div class="filter-collapse-body">
            <form class="filter-bar" method="GET" action="index.php">
                <input type="hidden" name="page" value="akun">

                <div class="filter-field filter-field-search">
                    <label for="cariAkunUser">Cari Username / Email</label>
                    <input
                        type="text"
                        id="cariAkunUser"
                        name="q"
                        class="input-control"
                        value="<?= e($cariUser) ?>"
                        placeholder="Cari username atau email..."
                    >
                </div>

                <div class="filter-field">
                    <label for="filterRole">Role Akun</label>
                    <select id="filterRole" name="role" class="select-control">
                        <option value="semua" <?= $filterRole === "semua" ? "selected" : "" ?>>Semua Role</option>
                        <option value="pelanggan" <?= $filterRole === "pelanggan" ? "selected" : "" ?>>Pelanggan</option>
                        <option value="kurir" <?= $filterRole === "kurir" ? "selected" : "" ?>>Kurir</option>
                    </select>
                </div>

                <div class="filter-field">
                    <label for="filterStatusAkun">Status Akun</label>
                    <select id="filterStatusAkun" name="status_akun" class="select-control">
                        <option value="semua" <?= $filterStatusAkun === "semua" ? "selected" : "" ?>>Semua Status</option>
                        <option value="aktif" <?= $filterStatusAkun === "aktif" ? "selected" : "" ?>>Aktif</option>
                        <option value="nonaktif" <?= $filterStatusAkun === "nonaktif" ? "selected" : "" ?>>Nonaktif</option>
                    </select>
                </div>

                <div class="filter-actions">
                    <button type="submit" class="btn btn-blue">Filter</button>
                    <a href="index.php?page=akun" class="btn btn-outline">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="table-wrapper">
        <table class="table-compact">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Pengguna</th>
                    <th>Role</th>
                    <th>Status Akun</th>
                    <th>Aktivitas</th>
                    <th>Terdaftar</th>
                    <th>Aksi Kelola</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftarAkun)): ?>
                    <tr>
                        <td colspan="7">
                            <div class="empty-state">
                                <strong>Belum ada akun yang sesuai</strong>
                                <p>Coba ubah filter role, status akun, atau kata kunci pencarian.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($daftarAkun as $akun): ?>
                        <?php $isAktif = ($akun["status_akun"] === "aktif"); ?>
                        <tr>
                            <td data-label="ID">#<?= e($akun["id"]) ?></td>
                            <td data-label="Pengguna">
                                <strong><?= e($akun["username"]) ?></strong><br>
                                <span class="muted-text"><?= e($akun["email"]) ?></span>
                            </td>
                            <td data-label="Role">
                                <span class="badge badge-<?= e($akun["role"]) ?>">
                                    <?= $akun["role"] === "kurir" ? "Kurir" : "Pelanggan" ?>
                                </span>
                            </td>
                            <td data-label="Status Akun">
                                <span class="badge badge-<?= e($akun["status_akun"]) ?>">
                                    <?= $isAktif ? "Aktif" : "Nonaktif" ?>
                                </span>
                            </td>
                            <td data-label="Aktivitas">
                                <?php if ($akun["role"] === "kurir"): ?>
                                    <strong><?= (int) $akun["jumlah_tugas"] ?></strong> tugas angkut
                                <?php else: ?>
                                    <strong><?= (int) $akun["jumlah_pesanan"] ?></strong> pesanan
                                <?php endif; ?>
                            </td>
                            <td class="muted-text" data-label="Terdaftar">
                                <?= e(date("d M Y", strtotime($akun["created_at"]))) ?>
                                <?php if (!empty($akun["reset_terakhir"])): ?>
                                    <div style="margin-top:4px;font-size:11.5px;color:#1d4ed8;">
                                        Reset terakhir:<br><?= e(date("d M Y H:i", strtotime($akun["reset_terakhir"]))) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td data-label="Aksi Kelola">
                                <div class="akun-action-stack">
                                    <form method="POST" action="index.php"
                                          onsubmit="return confirm('<?= $isAktif ? 'Nonaktifkan akun ' . e($akun['username']) . '? Pengguna tidak akan bisa login.' : 'Aktifkan kembali akun ' . e($akun['username']) . '?' ?>');">
                                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION["csrf_admin"]) ?>">
                                        <input type="hidden" name="aksi" value="toggle_akun">
                                        <input type="hidden" name="redirect_page" value="akun">
                                        <input type="hidden" name="redirect_query" value="<?= e($currentAkunQuery) ?>">
                                        <input type="hidden" name="target_user_id" value="<?= e($akun["id"]) ?>">

                                        <button type="submit" class="btn btn-sm <?= $isAktif ? 'btn-warning' : 'btn-success' ?>">
                                            <?= $isAktif ? "Nonaktifkan" : "Aktifkan" ?>
                                        </button>
                                    </form>

                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-blue btn-reset-pw-akun"
                                        data-user-id="<?= (int) $akun["id"] ?>"
                                        data-username="<?= e($akun["username"]) ?>"
                                        data-email="<?= e($akun["email"]) ?>"
                                        data-role="<?= e($akun["role"] === "kurir" ? "Kurir" : "Pelanggan") ?>"
                                        onclick="bukaModalResetPassword(this)"
                                    >
                                        Reset Password
                                    </button>

                                    <form method="POST" action="index.php"
                                          onsubmit="return confirm('Hapus PERMANEN akun <?= e($akun['username']) ?> (<?= e($akun['role']) ?>)? Tindakan ini tidak bisa dibatalkan.');">
                                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION["csrf_admin"]) ?>">
                                        <input type="hidden" name="aksi" value="hapus_akun">
                                        <input type="hidden" name="redirect_page" value="akun">
                                        <input type="hidden" name="redirect_query" value="<?= e($currentAkunQuery) ?>">
                                        <input type="hidden" name="target_user_id" value="<?= e($akun["id"]) ?>">

                                        <button type="submit" class="btn btn-sm btn-danger">
                                            Hapus Akun
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- Modal Konfirmasi Reset Password Akun -->
<div class="modal-backdrop" id="modalResetPassword" aria-hidden="true">
    <div class="modal-card">
        <div class="modal-head">
            <h3>Konfirmasi Reset Password</h3>
            <button type="button" class="modal-close" onclick="tutupModal('modalResetPassword')" aria-label="Tutup">&times;</button>
        </div>

        <p class="muted-text" style="margin-bottom:12px;">
            Apakah Anda yakin ingin mengirimkan tautan reset password kepada akun ini?
        </p>

        <div class="reset-account-summary">
            <div class="reset-summary-row">
                <span>Username</span>
                <strong id="resetTargetUsername">-</strong>
            </div>
            <div class="reset-summary-row">
                <span>Email Terdaftar</span>
                <strong id="resetTargetEmail">-</strong>
            </div>
            <div class="reset-summary-row">
                <span>Role Akun</span>
                <strong id="resetTargetRole">-</strong>
            </div>
        </div>

        <p class="muted-text" style="margin-top:12px;font-size:12px;">
            Tautan reset password berlaku selama <strong>15 menit</strong>, hanya dapat digunakan <strong>1 kali</strong>, dan akan menonaktifkan tautan sebelumnya.
        </p>

        <form method="POST" action="index.php">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION["csrf_admin"]) ?>">
            <input type="hidden" name="aksi" value="reset_password_admin">
            <input type="hidden" name="redirect_page" value="akun">
            <input type="hidden" name="redirect_query" value="<?= e($currentAkunQuery) ?>">
            <input type="hidden" name="target_user_id" id="resetTargetUserId" value="">

            <div class="modal-actions">
                <button type="button" class="btn btn-outline" onclick="tutupModal('modalResetPassword')">Batal</button>
                <button type="submit" class="btn btn-blue">Ya, Kirim Reset Password</button>
            </div>
        </form>
    </div>
</div>
