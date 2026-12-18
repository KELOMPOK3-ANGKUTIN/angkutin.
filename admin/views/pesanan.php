<?php
if (!defined("ANGKUTIN_ADMIN")) {
    http_response_code(403);
    exit("Akses ditolak.");
}

// Ambil kurir aktif untuk dropdown penugasan
$daftarKurir = [];
$resKurir = mysqli_query(
    $conn,
    "SELECT id, username, email
     FROM users
     WHERE role = 'kurir' AND status_akun = 'aktif'
     ORDER BY username ASC"
);
if ($resKurir) {
    while ($k = mysqli_fetch_assoc($resKurir)) {
        $daftarKurir[] = $k;
    }
}

// Ambil daftar tahun penjemputan tersedia dari pesanan secara dinamis + rentang tahun relevan
$daftarTahunDb = [];
$resTahun = mysqli_query(
    $conn,
    "SELECT DISTINCT YEAR(tanggal_angkut) AS th
     FROM pesanan
     WHERE tanggal_angkut IS NOT NULL
     ORDER BY th DESC"
);
if ($resTahun) {
    while ($t = mysqli_fetch_assoc($resTahun)) {
        if (!empty($t["th"])) {
            $daftarTahunDb[] = (int) $t["th"];
        }
    }
}

$tahunSekarang = (int) date("Y");
$tahunMulai = min(
    $tahunSekarang - 3,
    !empty($daftarTahunDb) ? min($daftarTahunDb) : $tahunSekarang - 3
);
$tahunAkhir = max(
    $tahunSekarang + 4,
    !empty($daftarTahunDb) ? max($daftarTahunDb) : $tahunSekarang + 4
);
$daftarTahun = array_values(array_unique(array_merge(
    range($tahunMulai, $tahunAkhir),
    $daftarTahunDb
)));
rsort($daftarTahun);

// Filter parameter GET
$prosesValid = ["semua", "menunggu", "terkonfirm", "selesai", "dibatalkan", "ditolak_kurir"];
$filterProses = $_GET["proses"] ?? "semua";
if (!in_array($filterProses, $prosesValid, true)) {
    $filterProses = "semua";
}

$filterTanggal = trim((string) ($_GET["tanggal"] ?? ""));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $filterTanggal)) {
    $filterTanggal = "";
} else {
    $dtCek = DateTime::createFromFormat("!Y-m-d", $filterTanggal);
    if (!$dtCek || $dtCek->format("Y-m-d") !== $filterTanggal) {
        $filterTanggal = "";
    }
}

$filterBulan = isset($_GET["bulan"]) ? (int) $_GET["bulan"] : 0;
if ($filterBulan < 0 || $filterBulan > 12) {
    $filterBulan = 0;
}

$rawTahun = trim((string) ($_GET["tahun"] ?? ""));
if (
    $rawTahun === ""
    || strcasecmp($rawTahun, "semua") === 0
    || strcasecmp($rawTahun, "semua tahun") === 0
    || $rawTahun === "0"
) {
    $filterTahun = 0;
} elseif (preg_match('/^\d{1,4}$/', $rawTahun)) {
    $filterTahun = (int) $rawTahun;
} else {
    $filterTahun = 0;
}

$cariAkun = trim($_GET["q"] ?? "");
$cariNomor = trim((string) ($_GET["no_pesanan"] ?? ""));
$cariNomorBersih = ltrim($cariNomor, "# \t\n\r\0\x0B");
if ($cariNomorBersih === "" && $cariNomor !== "") {
    $cariNomorBersih = $cariNomor;
}

$perPage = 20;
$hal = isset($_GET["hal"]) ? (int) $_GET["hal"] : 1;
if ($hal < 1) {
    $hal = 1;
}

// Hitung statistik proses (berdasarkan tanggal penjemputan, pencarian akun, & nomor pesanan)
$statistik = [
    "semua" => 0,
    "menunggu" => 0,
    "terkonfirm" => 0,
    "selesai" => 0,
    "dibatalkan" => 0,
    "ditolak_kurir" => 0
];

$whereStat = [];
$typesStat = "";
$paramsStat = [];

if ($filterTanggal !== "") {
    $whereStat[] = "DATE(p.tanggal_angkut) = ?";
    $typesStat .= "s";
    $paramsStat[] = $filterTanggal;
}
if ($filterBulan > 0) {
    $whereStat[] = "MONTH(p.tanggal_angkut) = ?";
    $typesStat .= "i";
    $paramsStat[] = $filterBulan;
}
if ($filterTahun > 0) {
    $whereStat[] = "YEAR(p.tanggal_angkut) = ?";
    $typesStat .= "i";
    $paramsStat[] = $filterTahun;
}
if ($cariAkun !== "") {
    $whereStat[] = "(COALESCE(pelanggan.username, '') LIKE ? OR p.nama_pelanggan LIKE ?)";
    $typesStat .= "ss";
    $likeParam = "%" . $cariAkun . "%";
    $paramsStat[] = $likeParam;
    $paramsStat[] = $likeParam;
}
if ($cariNomorBersih !== "") {
    $whereStat[] = "CAST(p.id AS CHAR) LIKE ?";
    $typesStat .= "s";
    $paramsStat[] = "%" . $cariNomorBersih . "%";
}

$sqlStat = "SELECT p.status, COUNT(*) AS jumlah
            FROM pesanan p
            LEFT JOIN users pelanggan ON p.user_id = pelanggan.id";
if (!empty($whereStat)) {
    $sqlStat .= " WHERE " . implode(" AND ", $whereStat);
}
$sqlStat .= " GROUP BY p.status";

$stmtStat = mysqli_prepare($conn, $sqlStat);
if ($stmtStat) {
    if ($typesStat !== "") {
        mysqli_stmt_bind_param($stmtStat, $typesStat, ...$paramsStat);
    }
    mysqli_stmt_execute($stmtStat);
    $resStat = mysqli_stmt_get_result($stmtStat);
    while ($rowStat = mysqli_fetch_assoc($resStat)) {
        $st = $rowStat["status"];
        $jml = (int) $rowStat["jumlah"];
        $statistik["semua"] += $jml;
        if ($st === "menunggu") {
            $statistik["menunggu"] += $jml;
        } elseif ($st === "terkonfirm" || $st === "diproses") {
            $statistik["terkonfirm"] += $jml;
        } elseif ($st === "selesai") {
            $statistik["selesai"] += $jml;
        } elseif ($st === "dibatalkan") {
            $statistik["dibatalkan"] += $jml;
        } elseif ($st === "ditolak_kurir") {
            $statistik["ditolak_kurir"] += $jml;
        }
    }
    mysqli_stmt_close($stmtStat);
}

// Query daftar pesanan sesuai semua filter
$whereOrders = $whereStat;
$typesOrders = $typesStat;
$paramsOrders = $paramsStat;

if ($filterProses === "menunggu") {
    $whereOrders[] = "p.status = 'menunggu'";
} elseif ($filterProses === "terkonfirm") {
    $whereOrders[] = "p.status IN ('terkonfirm', 'diproses')";
} elseif ($filterProses === "selesai") {
    $whereOrders[] = "p.status = 'selesai'";
} elseif ($filterProses === "dibatalkan") {
    $whereOrders[] = "p.status = 'dibatalkan'";
} elseif ($filterProses === "ditolak_kurir") {
    $whereOrders[] = "p.status = 'ditolak_kurir'";
}

$sqlCount = "SELECT COUNT(*) AS total
             FROM pesanan p
             LEFT JOIN users pelanggan ON p.user_id = pelanggan.id";
if (!empty($whereOrders)) {
    $sqlCount .= " WHERE " . implode(" AND ", $whereOrders);
}

$totalCocok = 0;
$stmtCount = mysqli_prepare($conn, $sqlCount);
if ($stmtCount) {
    if ($typesOrders !== "") {
        mysqli_stmt_bind_param($stmtCount, $typesOrders, ...$paramsOrders);
    }
    mysqli_stmt_execute($stmtCount);
    $rowCount = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtCount));
    $totalCocok = (int) ($rowCount["total"] ?? 0);
    mysqli_stmt_close($stmtCount);
}

$totalHalaman = max(1, (int) ceil($totalCocok / $perPage));
if ($hal > $totalHalaman) {
    $hal = $totalHalaman;
}
$offset = ($hal - 1) * $perPage;

$sqlOrders = "SELECT
                p.*,
                pelanggan.username AS username_pelanggan,
                pelanggan.status_akun AS status_akun_pelanggan,
                kurir.username AS username_kurir,
                kurir.status_akun AS status_akun_kurir
              FROM pesanan p
              LEFT JOIN users pelanggan ON p.user_id = pelanggan.id
              LEFT JOIN users kurir ON p.kurir_id = kurir.id";

if (!empty($whereOrders)) {
    $sqlOrders .= " WHERE " . implode(" AND ", $whereOrders);
}
if ($cariNomorBersih !== "") {
    $sqlOrders .= " ORDER BY (CAST(p.id AS CHAR) = ?) DESC, p.tanggal_angkut DESC, p.created_at DESC, p.id DESC LIMIT ? OFFSET ?";
    $typesFetch = $typesOrders . "sii";
    $paramsFetch = array_merge($paramsOrders, [$cariNomorBersih, $perPage, $offset]);
} else {
    $sqlOrders .= " ORDER BY p.tanggal_angkut DESC, p.created_at DESC, p.id DESC LIMIT ? OFFSET ?";
    $typesFetch = $typesOrders . "ii";
    $paramsFetch = array_merge($paramsOrders, [$perPage, $offset]);
}

$stmtOrders = mysqli_prepare($conn, $sqlOrders);
$kelompokBulan = [];
$totalTampil = 0;

if ($stmtOrders) {
    mysqli_stmt_bind_param($stmtOrders, $typesFetch, ...$paramsFetch);
    mysqli_stmt_execute($stmtOrders);
    $resOrders = mysqli_stmt_get_result($stmtOrders);

    while ($row = mysqli_fetch_assoc($resOrders)) {
        $ymKey = !empty($row["tanggal_angkut"]) ? date("Y-m", strtotime($row["tanggal_angkut"])) : "lainnya";
        if (!isset($kelompokBulan[$ymKey])) {
            $kelompokBulan[$ymKey] = [
                "label" => $ymKey === "lainnya" ? "Tanggal Penjemputan Tidak Diketahui" : "Penjemputan " . formatBulanTahun($ymKey),
                "items" => [],
                "total_biaya" => 0.0
            ];
        }
        $kelompokBulan[$ymKey]["items"][] = $row;
        $kelompokBulan[$ymKey]["total_biaya"] += (float) $row["estimasi_biaya"];
        $totalTampil++;
    }
    mysqli_stmt_close($stmtOrders);
}

$labelStatus = [
    "menunggu" => "Menunggu",
    "terkonfirm" => "Terkonfirm",
    "diproses" => "Terkonfirm • Diproses Kurir",
    "selesai" => "Selesai",
    "dibatalkan" => "Batal (Admin)",
    "ditolak_kurir" => "Batal (Ditolak Kurir)"
];

$exportFilterQuery = http_build_query([
    "proses" => $filterProses,
    "tanggal" => $filterTanggal,
    "bulan" => $filterBulan,
    "tahun" => $filterTahun,
    "q" => $cariAkun,
    "no_pesanan" => $cariNomor
]);

$currentFilterQuery = http_build_query([
    "proses" => $filterProses,
    "tanggal" => $filterTanggal,
    "bulan" => $filterBulan,
    "tahun" => $filterTahun,
    "q" => $cariAkun,
    "no_pesanan" => $cariNomor,
    "hal" => $hal
]);

$buildProsesUrl = function (string $proses) use ($filterTanggal, $filterBulan, $filterTahun, $cariAkun, $cariNomor): string {
    return "index.php?" . http_build_query([
        "page" => "pesanan",
        "proses" => $proses,
        "tanggal" => $filterTanggal,
        "bulan" => $filterBulan,
        "tahun" => $filterTahun,
        "q" => $cariAkun,
        "no_pesanan" => $cariNomor
    ]);
};

$resetNomorParams = [
    "page" => "pesanan",
    "proses" => $filterProses
];
if ($filterTanggal !== "") {
    $resetNomorParams["tanggal"] = $filterTanggal;
}
if ($filterBulan > 0) {
    $resetNomorParams["bulan"] = $filterBulan;
}
if ($filterTahun > 0) {
    $resetNomorParams["tahun"] = $filterTahun;
}
if ($cariAkun !== "") {
    $resetNomorParams["q"] = $cariAkun;
}
$resetNomorUrl = "index.php?" . http_build_query($resetNomorParams);

$buildPageUrl = function (int $targetHal) use ($filterProses, $filterTanggal, $filterBulan, $filterTahun, $cariAkun, $cariNomor): string {
    $params = [
        "page" => "pesanan",
        "proses" => $filterProses,
        "hal" => $targetHal
    ];
    if ($filterTanggal !== "") {
        $params["tanggal"] = $filterTanggal;
    }
    if ($filterBulan > 0) {
        $params["bulan"] = $filterBulan;
    }
    if ($filterTahun > 0) {
        $params["tahun"] = $filterTahun;
    }
    if ($cariAkun !== "") {
        $params["q"] = $cariAkun;
    }
    if ($cariNomor !== "") {
        $params["no_pesanan"] = $cariNomor;
    }
    return "index.php?" . http_build_query($params);
};
?>

<section class="stats-grid stats-6">
    <a class="stat-card <?= $filterProses === 'semua' ? 'is-active' : '' ?>" href="<?= e($buildProsesUrl('semua')) ?>">
        <div class="stat-top">
            <span class="stat-label">Total Pesanan</span>
            <span class="stat-dot"></span>
        </div>
        <strong class="stat-value"><?= $statistik["semua"] ?></strong>
        <span class="stat-sub">Semua status</span>
    </a>

    <a class="stat-card accent-amber <?= $filterProses === 'menunggu' ? 'is-active' : '' ?>" href="<?= e($buildProsesUrl('menunggu')) ?>">
        <div class="stat-top">
            <span class="stat-label">Menunggu</span>
            <span class="stat-dot amber"></span>
        </div>
        <strong class="stat-value"><?= $statistik["menunggu"] ?></strong>
        <span class="stat-sub">Perlu konfirmasi</span>
    </a>

    <a class="stat-card accent-blue <?= $filterProses === 'terkonfirm' ? 'is-active' : '' ?>" href="<?= e($buildProsesUrl('terkonfirm')) ?>">
        <div class="stat-top">
            <span class="stat-label">Terkonfirm</span>
            <span class="stat-dot blue"></span>
        </div>
        <strong class="stat-value"><?= $statistik["terkonfirm"] ?></strong>
        <span class="stat-sub">Sedang berjalan</span>
    </a>

    <a class="stat-card accent-green <?= $filterProses === 'selesai' ? 'is-active' : '' ?>" href="<?= e($buildProsesUrl('selesai')) ?>">
        <div class="stat-top">
            <span class="stat-label">Selesai</span>
            <span class="stat-dot green"></span>
        </div>
        <strong class="stat-value"><?= $statistik["selesai"] ?></strong>
        <span class="stat-sub">Selesai dari kurir</span>
    </a>

    <a class="stat-card accent-red <?= $filterProses === 'dibatalkan' ? 'is-active' : '' ?>" href="<?= e($buildProsesUrl('dibatalkan')) ?>">
        <div class="stat-top">
            <span class="stat-label">Batal</span>
            <span class="stat-dot red"></span>
        </div>
        <strong class="stat-value"><?= $statistik["dibatalkan"] ?></strong>
        <span class="stat-sub">Ditolak admin</span>
    </a>

    <a class="stat-card accent-purple <?= $filterProses === 'ditolak_kurir' ? 'is-active' : '' ?>" href="<?= e($buildProsesUrl('ditolak_kurir')) ?>">
        <div class="stat-top">
            <span class="stat-label">Ditolak Kurir</span>
            <span class="stat-dot purple"></span>
        </div>
        <strong class="stat-value"><?= $statistik["ditolak_kurir"] ?></strong>
        <span class="stat-sub">Batal oleh kurir</span>
    </a>
</section>

<section class="panel">
    <!-- Tab Pengelompokan Proses & Counter -->
    <div class="toolbar-tabs-row">
        <div class="status-tabs" role="tablist" aria-label="Filter proses pesanan" style="margin-bottom:0;padding-bottom:0;border-bottom:0;">
            <a class="tab-pill <?= $filterProses === 'semua' ? 'active' : '' ?>" href="<?= e($buildProsesUrl('semua')) ?>">
                Semua <span class="tab-count"><?= $statistik["semua"] ?></span>
            </a>
            <a class="tab-pill <?= $filterProses === 'menunggu' ? 'active' : '' ?>" href="<?= e($buildProsesUrl('menunggu')) ?>">
                Menunggu <span class="tab-count"><?= $statistik["menunggu"] ?></span>
            </a>
            <a class="tab-pill <?= $filterProses === 'terkonfirm' ? 'active' : '' ?>" href="<?= e($buildProsesUrl('terkonfirm')) ?>">
                Terkonfirm <span class="tab-count"><?= $statistik["terkonfirm"] ?></span>
            </a>
            <a class="tab-pill <?= $filterProses === 'selesai' ? 'active' : '' ?>" href="<?= e($buildProsesUrl('selesai')) ?>">
                Selesai (Kurir) <span class="tab-count"><?= $statistik["selesai"] ?></span>
            </a>
            <a class="tab-pill <?= $filterProses === 'dibatalkan' ? 'active' : '' ?>" href="<?= e($buildProsesUrl('dibatalkan')) ?>">
                Batal <span class="tab-count"><?= $statistik["dibatalkan"] ?></span>
            </a>
            <a class="tab-pill <?= $filterProses === 'ditolak_kurir' ? 'active' : '' ?>" href="<?= e($buildProsesUrl('ditolak_kurir')) ?>">
                Batal Ditolak Kurir <span class="tab-count"><?= $statistik["ditolak_kurir"] ?></span>
            </a>
        </div>
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <span class="pill-tag">
                <?= $totalHalaman > 1 ? ($totalTampil . " dari " . $totalCocok . " pesanan") : ($totalTampil . " pesanan ditampilkan") ?>
            </span>
            <a href="index.php?page=pesanan&<?= e($exportFilterQuery) ?>&export=xls" class="btn btn-sm btn-success">Export Excel (Tabel)</a>
            <a href="index.php?page=pesanan&<?= e($exportFilterQuery) ?>&export=csv" class="btn btn-sm btn-outline">Export CSV</a>
        </div>
    </div>

    <?php
        $jumlahFilterPesananAktif = ($cariAkun !== "" ? 1 : 0)
            + ($filterTanggal !== "" ? 1 : 0)
            + ($filterBulan > 0 ? 1 : 0)
            + ($filterTahun > 0 ? 1 : 0);
    ?>
    <div class="filter-collapse-wrap <?= $jumlahFilterPesananAktif > 0 ? 'is-open' : '' ?>" id="adminFilterPesanan">
        <div class="mobile-filter-bar">
            <button type="button" class="btn btn-outline btn-sm mobile-filter-toggle" data-filter-target="adminFilterPesanan" aria-expanded="<?= $jumlahFilterPesananAktif > 0 ? 'true' : 'false' ?>">
                <span class="mobile-filter-toggle-label">
                    <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon></svg>
                    <span>Filter</span>
                    <?php if ($jumlahFilterPesananAktif > 0): ?>
                        <span class="filter-active-badge"><?= $jumlahFilterPesananAktif ?></span>
                    <?php endif; ?>
                </span>
                <span class="filter-chevron" aria-hidden="true">&#9662;</span>
            </button>
            <?php if ($jumlahFilterPesananAktif > 0): ?>
                <a href="index.php?page=pesanan" class="btn btn-outline btn-sm mobile-filter-reset-inline">Reset</a>
            <?php endif; ?>
        </div>

        <div class="filter-collapse-body">
            <!-- Filter Pencarian Akun + Tanggal/Bulan/Tahun Penjemputan -->
            <form class="filter-bar filter-bar-orders" method="GET" action="index.php">
                <input type="hidden" name="page" value="pesanan">
                <input type="hidden" name="proses" value="<?= e($filterProses) ?>">
                <?php if ($cariNomor !== ""): ?>
                    <input type="hidden" name="no_pesanan" value="<?= e($cariNomor) ?>">
                <?php endif; ?>

                <div class="filter-field filter-field-search">
                    <label for="filterCariAkun">Cari Nama Akun / Pelanggan</label>
                    <input
                        type="text"
                        id="filterCariAkun"
                        name="q"
                        class="input-control"
                        value="<?= e($cariAkun) ?>"
                        placeholder="Ketik username akun atau nama pelanggan..."
                    >
                </div>

                <div class="filter-field">
                    <label for="filterTanggal">Tanggal Penjemputan</label>
                    <input
                        type="date"
                        id="filterTanggal"
                        name="tanggal"
                        class="input-control"
                        value="<?= e($filterTanggal) ?>"
                    >
                </div>

                <div class="filter-field">
                    <label for="filterBulan">Bulan Penjemputan</label>
                    <select id="filterBulan" name="bulan" class="select-control">
                        <option value="0">Semua Bulan</option>
                        <?php for ($b = 1; $b <= 12; $b++): ?>
                            <option value="<?= $b ?>" <?= $filterBulan === $b ? "selected" : "" ?>>
                                <?= e(namaBulanIndo($b)) ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="filter-field">
                    <label for="filterTahunInput">Tahun Penjemputan</label>
                    <div class="year-combobox" id="yearCombobox">
                        <input
                            type="text"
                            id="filterTahunInput"
                            name="tahun"
                            class="input-control year-input"
                            value="<?= $filterTahun > 0 ? e((string) $filterTahun) : "" ?>"
                            placeholder="Semua Tahun (atau ketik tahun...)"
                            inputmode="numeric"
                            maxlength="4"
                            autocomplete="off"
                            role="combobox"
                            aria-autocomplete="list"
                            aria-expanded="false"
                            aria-controls="yearDropdownList"
                        >
                        <button
                            type="button"
                            class="year-clear-btn"
                            id="yearClearBtn"
                            title="Pilih Semua Tahun"
                            aria-label="Hapus filter tahun (Semua Tahun)"
                            <?= $filterTahun > 0 ? "" : "hidden" ?>
                        >&times;</button>
                        <button
                            type="button"
                            class="year-toggle-btn"
                            id="yearToggleBtn"
                            title="Tampilkan daftar tahun"
                            aria-label="Tampilkan daftar tahun"
                        >&#9662;</button>

                        <div class="year-dropdown" id="yearDropdownList" role="listbox" hidden>
                            <button
                                type="button"
                                class="year-option year-option-all <?= $filterTahun === 0 ? "is-selected" : "" ?>"
                                data-value=""
                                role="option"
                                aria-selected="<?= $filterTahun === 0 ? "true" : "false" ?>"
                            >
                                <span>Semua Tahun</span>
                                <small>Tampilkan semua</small>
                            </button>
                            <?php foreach ($daftarTahun as $th): ?>
                                <button
                                    type="button"
                                    class="year-option <?= $filterTahun === $th ? "is-selected" : "" ?>"
                                    data-value="<?= $th ?>"
                                    role="option"
                                    aria-selected="<?= $filterTahun === $th ? "true" : "false" ?>"
                                >
                                    <span><?= $th ?></span>
                                    <?php if ($th === $tahunSekarang): ?>
                                        <small>Tahun ini</small>
                                    <?php elseif (in_array($th, $daftarTahunDb, true)): ?>
                                        <small>Ada data</small>
                                    <?php endif; ?>
                                </button>
                            <?php endforeach; ?>
                            <div class="year-custom-hint" id="yearCustomHint" hidden></div>
                        </div>
                    </div>
                </div>

                <div class="filter-actions">
                    <button type="submit" class="btn btn-blue">Terapkan</button>
                    <a href="index.php?page=pesanan" class="btn btn-outline">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Kontrol Pencarian Nomor Pesanan (Tepat di Atas Tabel) -->
    <div class="order-number-toolbar">
        <form class="order-number-search-form" method="GET" action="index.php" role="search" aria-label="Pencarian nomor pesanan">
            <input type="hidden" name="page" value="pesanan">
            <input type="hidden" name="proses" value="<?= e($filterProses) ?>">
            <?php if ($cariAkun !== ""): ?>
                <input type="hidden" name="q" value="<?= e($cariAkun) ?>">
            <?php endif; ?>
            <?php if ($filterTanggal !== ""): ?>
                <input type="hidden" name="tanggal" value="<?= e($filterTanggal) ?>">
            <?php endif; ?>
            <?php if ($filterBulan > 0): ?>
                <input type="hidden" name="bulan" value="<?= e($filterBulan) ?>">
            <?php endif; ?>
            <?php if ($filterTahun > 0): ?>
                <input type="hidden" name="tahun" value="<?= e($filterTahun) ?>">
            <?php endif; ?>

            <label for="searchOrderNo" class="order-search-label">Nomor Pesanan</label>

            <div class="order-search-input-wrap">
                <svg class="order-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"></circle>
                    <path d="m21 21-4.3-4.3"></path>
                </svg>
                <input
                    type="text"
                    id="searchOrderNo"
                    name="no_pesanan"
                    class="input-control order-search-input"
                    value="<?= e($cariNomor) ?>"
                    placeholder="Cari nomor pesanan..."
                    autocomplete="off"
                >
            </div>

            <div class="order-search-actions">
                <button type="submit" class="btn btn-blue order-search-btn">Cari</button>
                <a href="<?= e($resetNomorUrl) ?>" class="btn btn-outline order-search-reset-btn">Reset</a>
            </div>
        </form>

        <div class="order-search-meta">
            <?php if ($cariNomor !== ""): ?>
                <span class="order-search-active-pill">
                    Hasil nomor: <strong>#<?= e($cariNomorBersih) ?></strong> · <?= $totalCocok ?> cocok
                </span>
            <?php else: ?>
                <span class="muted-text order-search-hint">
                    Ketik nomor lengkap atau sebagian (mis. <code>25</code> atau <code>#25</code>).
                </span>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php if (empty($kelompokBulan)): ?>
    <section class="panel">
        <div class="empty-state">
            <?php if ($cariNomor !== ""): ?>
                <strong>Pesanan tidak ditemukan.</strong>
                <p>Tidak ada pesanan dengan nomor yang cocok dengan "<?= e($cariNomor) ?>". Periksa kembali nomor pesanan atau tekan Reset.</p>
            <?php else: ?>
                <strong>Tidak ada pesanan yang cocok</strong>
                <p>Ubah filter proses, tanggal/bulan/tahun, atau kata kunci pencarian akun pengguna.</p>
            <?php endif; ?>
        </div>
    </section>
<?php else: ?>
    <?php foreach ($kelompokBulan as $grup): ?>
        <section class="month-group">
            <div class="month-banner">
                <div class="month-banner-title">
                    <span>📅 <?= e($grup["label"]) ?></span>
                </div>
                <div class="month-banner-meta">
                    <span class="pill-tag"><?= count($grup["items"]) ?> Pesanan</span>
                    <span class="pill-tag">Total Nilai: <?= e(rupiah($grup["total_biaya"])) ?></span>
                </div>
            </div>

            <div class="table-wrapper">
                <table class="orders-table">
                    <thead>
                        <tr>
                            <th>Pesanan</th>
                            <th>Akun &amp; Pelanggan</th>
                            <th>Detail Perjalanan</th>
                            <th>Jadwal &amp; Biaya</th>
                            <th>Status &amp; Bukti</th>
                            <th>Aksi Admin &amp; Kurir</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($grup["items"] as $p): ?>
                            <?php
                                $status = $p["status"];
                                $infoBatal = in_array($status, ["dibatalkan", "ditolak_kurir", "ditolak"], true)
                                    ? tentukanSumberPembatalan($p)
                                    : null;
                                $label = $infoBatal ? $infoBatal["label"] : ($labelStatus[$status] ?? $status);
                                $bisaKelola = in_array($status, ["menunggu", "terkonfirm", "diproses", "ditolak_kurir"], true);
                                $usernamePelanggan = $p["username_pelanggan"] ?? null;
                            ?>
                            <tr id="order-row-<?= (int) $p["id"] ?>">
                                <td data-label="Pesanan">
                                    <strong>#<?= e($p["id"]) ?></strong><br>
                                    <span class="muted-text">
                                        <?= $p["user_id"] ? "User ID " . e($p["user_id"]) : "Akun dihapus" ?>
                                    </span>
                                </td>

                                <td class="cell-stack" data-label="Akun &amp; Pelanggan">
                                    <p><strong><?= e($p["nama_pelanggan"]) ?></strong></p>
                                    <p>
                                        <?php if ($usernamePelanggan !== null): ?>
                                            <span class="username-badge">@<?= e($usernamePelanggan) ?></span>
                                            <?php if (($p["status_akun_pelanggan"] ?? "aktif") === "nonaktif"): ?>
                                                <span class="badge badge-nonaktif">Akun Nonaktif</span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="muted-text">Akun pengguna dihapus</span>
                                        <?php endif; ?>
                                    </p>
                                    <p class="muted-text">WA: <?= e($p["nomor_whatsapp"]) ?></p>
                                </td>

                                <td class="cell-stack" data-label="Detail Perjalanan">
                                    <p><strong><?= e($p["kendaraan"]) ?></strong> • <?= e($p["jarak_km"]) ?> km</p>
                                    <p class="route-line" title="<?= e($p["alamat_penjemputan"]) ?>"><strong>Dari:</strong> <?= e($p["alamat_penjemputan"]) ?></p>
                                    <p class="route-line" title="<?= e($p["alamat_tujuan"]) ?>"><strong>Ke:</strong> <?= e($p["alamat_tujuan"]) ?></p>
                                    <p class="muted-text">Catatan: <?= e($p["catatan"] ?: "-") ?></p>
                                </td>

                                <td class="cell-stack" data-label="Jadwal &amp; Biaya">
                                    <p><strong>Angkut:</strong> <?= e($p["tanggal_angkut"]) ?></p>
                                    <p class="muted-text">Dibuat: <?= e(date("d M Y H:i", strtotime($p["created_at"]))) ?></p>
                                    <?php if (!empty($p["selesai_pada"])): ?>
                                        <p class="muted-text">Selesai: <?= e(date("d M Y H:i", strtotime($p["selesai_pada"]))) ?></p>
                                    <?php endif; ?>
                                    <p style="margin-top:6px;">
                                        <strong style="font-size:15px;color:var(--navy);">
                                            <?= e(rupiah($p["estimasi_biaya"])) ?>
                                        </strong>
                                    </p>
                                </td>

                                <td class="cell-stack" data-label="Status &amp; Bukti">
                                    <p>
                                        <span class="badge badge-<?= e($status) ?>">
                                            <?= e($label) ?>
                                        </span>
                                    </p>
                                    <p>
                                        <span class="badge <?= !empty($p["bukti_pembayaran"]) ? 'badge-selesai' : 'badge-diproses' ?>">
                                            <?= !empty($p["bukti_pembayaran"]) ? "Pembayaran: Diunggah" : "Pembayaran: Menunggu" ?>
                                        </span>
                                    </p>

                                    <?php
                                        $adaBuktiBayar = !empty($p["bukti_pembayaran"]) && is_file(__DIR__ . "/../../" . $p["bukti_pembayaran"]);
                                        $adaFotoKurir = !empty($p["foto_bukti"]) && is_file(__DIR__ . "/../../" . $p["foto_bukti"]);
                                    ?>
                                    <?php if (!empty($p["bukti_pembayaran"]) || !empty($p["foto_bukti"])): ?>
                                        <div class="proof-pair">
                                            <?php if ($adaBuktiBayar): ?>
                                                <button
                                                    type="button"
                                                    class="proof-thumb"
                                                    onclick="bukaLightbox('../<?= e($p['bukti_pembayaran']) ?>', 'Bukti Pembayaran Pesanan #<?= e($p['id']) ?>')"
                                                    title="Klik untuk memperbesar bukti pembayaran"
                                                >
                                                    <img src="../<?= e($p["bukti_pembayaran"]) ?>" alt="Bukti bayar #<?= e($p["id"]) ?>">
                                                    <span>Bukti Bayar</span>
                                                </button>
                                            <?php elseif (!empty($p["bukti_pembayaran"])): ?>
                                                <span class="proof-missing">Bukti bayar hilang</span>
                                            <?php endif; ?>

                                            <?php if ($adaFotoKurir): ?>
                                                <button
                                                    type="button"
                                                    class="proof-thumb"
                                                    onclick="bukaLightbox('../<?= e($p['foto_bukti']) ?>', 'Foto Penyelesaian Kurir #<?= e($p['id']) ?>')"
                                                    title="Klik untuk memperbesar foto kurir"
                                                >
                                                    <img src="../<?= e($p["foto_bukti"]) ?>" alt="Foto kurir #<?= e($p["id"]) ?>">
                                                    <span>Foto Kurir</span>
                                                </button>
                                            <?php elseif (!empty($p["foto_bukti"])): ?>
                                                <span class="proof-missing">Foto kurir hilang</span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>

                                    <?php if ($infoBatal !== null): ?>
                                        <div class="reason-box" title="<?= e($infoBatal["keterangan"]) ?>">
                                            <strong>Sumber: <?= e($infoBatal["sumber"]) ?></strong><br>
                                            <?= e($infoBatal["keterangan"]) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <td data-label="Aksi Admin &amp; Kurir">
                                    <div class="order-action-stack">
                                        <div class="muted-text">
                                            Kurir:
                                            <?php if (!empty($p["kurir_id"]) && !empty($p["username_kurir"])): ?>
                                                <strong><?= e($p["username_kurir"]) ?></strong>
                                                <?php if (isset($p["status_akun_kurir"]) && $p["status_akun_kurir"] === "nonaktif"): ?>
                                                    <span class="badge badge-nonaktif">Nonaktif</span>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <strong>Belum ditugaskan</strong>
                                            <?php endif; ?>
                                        </div>

                                        <?php if ($bisaKelola): ?>
                                            <?php if (count($daftarKurir) > 0): ?>
                                                <form method="POST" action="index.php" class="cell-stack keep-scroll-form">
                                                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION["csrf_admin"]) ?>">
                                                    <input type="hidden" name="aksi" value="tugaskan">
                                                    <input type="hidden" name="redirect_page" value="pesanan">
                                                    <input type="hidden" name="redirect_query" value="<?= e($currentFilterQuery) ?>">
                                                    <input type="hidden" name="pesanan_id" value="<?= e($p["id"]) ?>">

                                                    <select name="kurir_id" class="select-control" required>
                                                        <option value="">-- Pilih kurir aktif --</option>
                                                        <?php foreach ($daftarKurir as $k): ?>
                                                            <option value="<?= e($k["id"]) ?>" <?= (int) $p["kurir_id"] === (int) $k["id"] ? "selected" : "" ?>>
                                                                <?= e($k["username"]) ?> (ID <?= e($k["id"]) ?>)
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>

                                                    <button type="submit" class="btn btn-sm btn-primary btn-block" style="margin-top:6px;">
                                                        <?php if ($status === "menunggu"): ?>
                                                            Konfirmasi &amp; Tugaskan
                                                        <?php elseif ($status === "ditolak_kurir"): ?>
                                                            Tugaskan Kurir Lain
                                                        <?php else: ?>
                                                            Perbarui Kurir
                                                        <?php endif; ?>
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <span class="muted-text">Tidak ada akun kurir aktif.</span>
                                            <?php endif; ?>

                                            <button
                                                type="button"
                                                class="btn btn-sm btn-outline-danger btn-block"
                                                onclick="bukaModalTolak(<?= (int) $p['id'] ?>, '<?= e($p['nama_pelanggan']) ?>')"
                                            >
                                                Tolak Pesanan
                                            </button>
                                        <?php else: ?>
                                            <span class="muted-text">Aksi dikunci untuk status ini.</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endforeach; ?>

    <?php if ($totalHalaman > 1): ?>
        <nav class="pagination-bar" aria-label="Navigasi halaman daftar pesanan">
            <div class="pagination-info">
                Halaman <strong><?= $hal ?></strong> dari <strong><?= $totalHalaman ?></strong>
                <span class="muted-text">• Total <?= $totalCocok ?> pesanan</span>
            </div>

            <div class="pagination-links">
                <?php if ($hal > 1): ?>
                    <a class="page-btn" href="<?= e($buildPageUrl($hal - 1)) ?>">&larr; Sebelumnya</a>
                <?php else: ?>
                    <span class="page-btn is-disabled" aria-disabled="true">&larr; Sebelumnya</span>
                <?php endif; ?>

                <?php
                    $startPage = max(1, $hal - 2);
                    $endPage = min($totalHalaman, $hal + 2);
                ?>
                <?php if ($startPage > 1): ?>
                    <a class="page-btn" href="<?= e($buildPageUrl(1)) ?>">1</a>
                    <?php if ($startPage > 2): ?>
                        <span class="page-ellipsis">&hellip;</span>
                    <?php endif; ?>
                <?php endif; ?>

                <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                    <a class="page-btn <?= $i === $hal ? 'is-active' : '' ?>"
                       href="<?= e($buildPageUrl($i)) ?>"
                       <?= $i === $hal ? 'aria-current="page"' : '' ?>>
                        <?= $i ?>
                    </a>
                <?php endfor; ?>

                <?php if ($endPage < $totalHalaman): ?>
                    <?php if ($endPage < $totalHalaman - 1): ?>
                        <span class="page-ellipsis">&hellip;</span>
                    <?php endif; ?>
                    <a class="page-btn" href="<?= e($buildPageUrl($totalHalaman)) ?>"><?= $totalHalaman ?></a>
                <?php endif; ?>

                <?php if ($hal < $totalHalaman): ?>
                    <a class="page-btn" href="<?= e($buildPageUrl($hal + 1)) ?>">Berikutnya &rarr;</a>
                <?php else: ?>
                    <span class="page-btn is-disabled" aria-disabled="true">Berikutnya &rarr;</span>
                <?php endif; ?>
            </div>
        </nav>
    <?php endif; ?>
<?php endif; ?>

<!-- Modal Tolak Pesanan -->
<div class="modal-backdrop" id="modalTolak" aria-hidden="true">
    <div class="modal-card">
        <div class="modal-head">
            <h3>Tolak Pesanan <span id="tolakOrderLabel">#</span></h3>
            <button type="button" class="modal-close" onclick="tutupModal('modalTolak')" aria-label="Tutup">&times;</button>
        </div>
        <form method="POST" action="index.php" class="keep-scroll-form">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION["csrf_admin"]) ?>">
            <input type="hidden" name="aksi" value="tolak_admin">
            <input type="hidden" name="redirect_page" value="pesanan">
            <input type="hidden" name="redirect_query" value="<?= e($currentFilterQuery) ?>">
            <input type="hidden" name="pesanan_id" id="tolakOrderId" value="">

            <p class="muted-text">Pesanan untuk <strong id="tolakCustomerName"></strong> akan dibatalkan dan alasan akan tampil ke pelanggan.</p>

            <div class="reason-chips">
                <button type="button" class="chip-btn" onclick="isiAlasan('Bukti pembayaran tidak valid atau buram.')">Bukti bayar tidak valid</button>
                <button type="button" class="chip-btn" onclick="isiAlasan('Armada tidak tersedia pada tanggal yang dipilih.')">Armada penuh</button>
                <button type="button" class="chip-btn" onclick="isiAlasan('Alamat penjemputan/tujuan di luar jangkauan layanan.')">Di luar jangkauan</button>
            </div>

            <label for="tolakReasonInput" style="display:block;font-size:13px;font-weight:700;margin-bottom:6px;">
                Alasan Penolakan
            </label>
            <textarea
                id="tolakReasonInput"
                name="alasan_penolakan"
                class="textarea-control"
                rows="3"
                maxlength="500"
                placeholder="Tulis alasan penolakan pesanan..."
                required
            ></textarea>

            <div class="modal-actions">
                <button type="button" class="btn btn-outline" onclick="tutupModal('modalTolak')">Batal</button>
                <button type="submit" class="btn btn-danger">Tolak &amp; Batalkan Pesanan</button>
            </div>
        </form>
    </div>
</div>
