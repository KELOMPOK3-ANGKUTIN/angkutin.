<?php
session_start();
require_once "../koneksi.php";

define("ANGKUTIN_ADMIN", true);

// ==============================
// 1. CEK LOGIN, ROLE & STATUS AKUN ADMIN
// ==============================
if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/Form%20login.php");
    exit;
}

require_once __DIR__ . "/../includes/password_reset_helper.php";
if (!validasiVersiSesiLogin($conn)) {
    header("Location: ../auth/Form%20login.php?sesi=kedaluwarsa");
    exit;
}

$user_id = (int) $_SESSION["user_id"];

$stmt = mysqli_prepare(
    $conn,
    "SELECT username, role, status_akun, foto_profil FROM users WHERE id = ? LIMIT 1"
);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$user || $user["role"] !== "admin" || ($user["status_akun"] ?? "aktif") !== "aktif") {
    http_response_code(403);
    exit("Akses ditolak. Halaman ini khusus admin aktif.");
}

// ==============================
// 2. TOKEN KEAMANAN & HELPER
// ==============================
if (empty($_SESSION["csrf_admin"])) {
    $_SESSION["csrf_admin"] = bin2hex(random_bytes(32));
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

function rupiah($nominal): string
{
    return "Rp" . number_format((float) $nominal, 0, ",", ".");
}

function namaBulanIndo(int $bulan): string
{
    $nama = [
        1 => "Januari", 2 => "Februari", 3 => "Maret", 4 => "April",
        5 => "Mei", 6 => "Juni", 7 => "Juli", 8 => "Agustus",
        9 => "September", 10 => "Oktober", 11 => "November", 12 => "Desember"
    ];
    return $nama[$bulan] ?? (string) $bulan;
}

function formatBulanTahun(string $ym): string
{
    $parts = explode("-", $ym);
    if (count($parts) !== 2) {
        return $ym;
    }
    return namaBulanIndo((int) $parts[1]) . " " . $parts[0];
}

// ==============================
// 3. OTOMATISASI PESANAN KEDALUWARSA & HANDLE AKSI POST
// ==============================
require_once __DIR__ . "/../includes/pesanan_otomatis.php";
prosesPesananKedaluwarsa($conn);

require_once __DIR__ . "/proses.php";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    prosesAksiAdmin($conn, $user_id);
}

// ==============================
// 4. ROUTING HALAMAN SIDEBAR
// ==============================
$page = $_GET["page"] ?? "pesanan";
if (!in_array($page, ["pesanan", "akun", "ulasan", "penghasilan"], true)) {
    $page = "pesanan";
}

// Export laporan terstruktur (Excel .xls & CSV ;) untuk Kelola Pemesanan dan Kelola Penghasilan
$exportFormat = $_GET["export"] ?? "";
if (in_array($page, ["pesanan", "penghasilan"], true) && in_array($exportFormat, ["csv", "xls"], true)) {
    require_once __DIR__ . "/export_helper.php";
    prosesExportAdmin($conn, $page, $exportFormat);
}

// ==============================
// 5. RINGKASAN BADGE SIDEBAR & FLASH
// ==============================
$badgeMenunggu = 0;
$resMenunggu = mysqli_query($conn, "SELECT COUNT(*) AS c FROM pesanan WHERE status = 'menunggu'");
if ($resMenunggu && ($r = mysqli_fetch_assoc($resMenunggu))) {
    $badgeMenunggu = (int) $r["c"];
}

$badgeAkun = 0;
$resBadgeAkun = mysqli_query($conn, "SELECT COUNT(*) AS c FROM users WHERE role IN ('pelanggan', 'kurir')");
if ($resBadgeAkun && ($r = mysqli_fetch_assoc($resBadgeAkun))) {
    $badgeAkun = (int) $r["c"];
}

$badgeUlasan = 0;
$resBadgeUlasan = mysqli_query($conn, "SELECT COUNT(*) AS c FROM ulasan");
if ($resBadgeUlasan && ($r = mysqli_fetch_assoc($resBadgeUlasan))) {
    $badgeUlasan = (int) $r["c"];
}

$flash = $_SESSION["flash_admin"] ?? null;
unset($_SESSION["flash_admin"]);

$judulHalaman = [
    "pesanan" => ["Kelola Pemesanan", "Pantau status, pengelompokan bulanan, filter akun, konfirmasi & tolak pesanan."],
    "akun" => ["Kelola Akun", "Aktifkan, nonaktifkan, atau hapus akun pelanggan dan kurir."],
    "ulasan" => ["Kelola Ulasan Pelanggan", "Tinjau rating bintang dan moderasi ulasan pelanggan."],
    "penghasilan" => ["Kelola Penghasilan", "Laporan pendapatan otomatis dari seluruh pesanan yang sudah selesai."]
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($judulHalaman[$page][0]) ?> — Dashboard Admin Angkutin</title>
    <?php require __DIR__ . "/../includes/favicon.php"; ?>
    <link rel="stylesheet" href="../assets/css/admin.css?v=20261218g">
</head>
<body>

<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar(false)"></div>

<div class="admin-shell">
    <aside class="sidebar" id="adminSidebar" aria-label="Navigasi Dashboard Admin">
        <div class="sidebar-brand">
            <img src="../Gambar/Logo_Usaha.png" alt="Logo Angkutin">
            <div class="sidebar-brand-text">
                <div class="sidebar-brand-name">Angkut<span>in.</span></div>
                <div class="sidebar-brand-sub">Admin Panel</div>
            </div>
        </div>

        <nav class="sidebar-nav">
            <div class="sidebar-label">Menu Utama</div>

            <a href="index.php?page=pesanan" class="nav-item <?= $page === 'pesanan' ? 'active' : '' ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 12h6"/><path d="M9 16h4"/></svg>
                <span>Kelola Pemesanan</span>
                <?php if ($badgeMenunggu > 0): ?>
                    <span class="nav-badge alert"><?= $badgeMenunggu ?></span>
                <?php endif; ?>
            </a>

            <a href="index.php?page=akun" class="nav-item <?= $page === 'akun' ? 'active' : '' ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                <span>Kelola Akun</span>
                <span class="nav-badge"><?= $badgeAkun ?></span>
            </a>

            <a href="index.php?page=ulasan" class="nav-item <?= $page === 'ulasan' ? 'active' : '' ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                <span>Kelola Ulasan</span>
                <span class="nav-badge"><?= $badgeUlasan ?></span>
            </a>

            <a href="index.php?page=penghasilan" class="nav-item <?= $page === 'penghasilan' ? 'active' : '' ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                <span>Kelola Penghasilan</span>
            </a>
        </nav>

        <div class="sidebar-footer">
            <?php
                $fotoAdmin = (!empty($user["foto_profil"]) && is_file(__DIR__ . "/../" . $user["foto_profil"]))
                    ? "../" . $user["foto_profil"]
                    : "";
            ?>
            <a href="../profil.php" class="admin-profile" title="Buka Profil Saya">
                <div class="admin-avatar">
                    <?php if ($fotoAdmin !== ""): ?>
                        <img src="<?= e($fotoAdmin) ?>" alt="Foto profil <?= e($user["username"]) ?>">
                    <?php else: ?>
                        <?= e(mb_strtoupper(mb_substr($user["username"], 0, 1))) ?>
                    <?php endif; ?>
                </div>
                <div class="admin-profile-info">
                    <strong><?= e($user["username"]) ?></strong>
                    <span>Administrator · Lihat Profil</span>
                </div>
            </a>

            <a href="../Halaman_utama.php" class="sidebar-link-btn">
                &larr; Halaman Utama
            </a>
            <a href="../auth/logout.php" class="sidebar-link-btn logout"
               onclick="return confirm('Yakin ingin logout dari Dashboard Admin?');">
                Logout
            </a>
        </div>
    </aside>

    <div class="main-area">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="menu-btn" onclick="toggleSidebar(true)" aria-label="Buka menu sidebar">&#9776;</button>
                <div class="topbar-title">
                    <h1><?= e($judulHalaman[$page][0]) ?></h1>
                    <p><?= e($judulHalaman[$page][1]) ?></p>
                </div>
            </div>
            <div class="topbar-date">
                <?= e(date("d ") . namaBulanIndo((int) date("n")) . date(" Y")) ?>
            </div>
        </header>

        <main class="content-wrap">
            <?php if ($flash): ?>
                <div class="notice notice-toast <?= e($flash["jenis"]) ?>" id="adminFlashToast" role="status">
                    <span><?= e($flash["pesan"]) ?></span>
                    <button type="button" class="toast-close" onclick="this.parentElement.remove()" aria-label="Tutup notifikasi">&times;</button>
                </div>
            <?php endif; ?>

            <?php require __DIR__ . "/views/" . $page . ".php"; ?>
        </main>
    </div>
</div>

<!-- Lightbox Preview Gambar -->
<div class="modal-backdrop" id="modalLightbox" aria-hidden="true">
    <div class="modal-card modal-image">
        <div class="modal-head">
            <h3 id="lightboxTitle">Pratinjau Gambar</h3>
            <button type="button" class="modal-close" onclick="tutupModal('modalLightbox')" aria-label="Tutup">&times;</button>
        </div>
        <img id="lightboxImg" class="lightbox-img" src="" alt="Pratinjau gambar">
        <div class="modal-actions">
            <a id="lightboxLink" href="#" target="_blank" rel="noopener" class="btn btn-blue">Buka Ukuran Penuh</a>
            <button type="button" class="btn btn-outline" onclick="tutupModal('modalLightbox')">Tutup</button>
        </div>
    </div>
</div>

<script>
function toggleSidebar(buka) {
    const sb = document.getElementById("adminSidebar");
    const ov = document.getElementById("sidebarOverlay");
    if (!sb || !ov) return;
    sb.classList.toggle("open", buka);
    ov.classList.toggle("open", buka);
}

function bukaModalTolak(idPesanan, namaPelanggan) {
    document.getElementById("tolakOrderId").value = idPesanan;
    document.getElementById("tolakOrderLabel").textContent = "#" + idPesanan;
    document.getElementById("tolakCustomerName").textContent = namaPelanggan;
    document.getElementById("tolakReasonInput").value = "";
    const modal = document.getElementById("modalTolak");
    modal.classList.add("open");
    modal.setAttribute("aria-hidden", "false");
    document.getElementById("tolakReasonInput").focus();
}

function isiAlasan(teks) {
    document.getElementById("tolakReasonInput").value = teks;
}

function bukaLightbox(src, judul) {
    document.getElementById("lightboxTitle").textContent = judul;
    document.getElementById("lightboxImg").src = src;
    document.getElementById("lightboxLink").href = src;
    const modal = document.getElementById("modalLightbox");
    modal.classList.add("open");
    modal.setAttribute("aria-hidden", "false");
}

function tutupModal(id) {
    const modal = document.getElementById(id);
    if (!modal) return;
    modal.classList.remove("open");
    modal.setAttribute("aria-hidden", "true");
}

function bukaModalResetPassword(btn) {
    const modal = document.getElementById("modalResetPassword");
    if (!modal || !btn) return;
    document.getElementById("resetTargetUserId").value = btn.dataset.userId || "";
    document.getElementById("resetTargetUsername").textContent = btn.dataset.username || "-";
    document.getElementById("resetTargetEmail").textContent = btn.dataset.email || "-";
    document.getElementById("resetTargetRole").textContent = btn.dataset.role || "-";
    modal.classList.add("open");
    modal.setAttribute("aria-hidden", "false");
}

document.addEventListener("keydown", function (e) {
    if (e.key === "Escape") {
        tutupModal("modalTolak");
        tutupModal("modalLightbox");
        tutupModal("modalResetPassword");
        toggleSidebar(false);
    }
});

document.querySelectorAll(".modal-backdrop").forEach(function (backdrop) {
    backdrop.addEventListener("click", function (e) {
        if (e.target === backdrop) {
            backdrop.classList.remove("open");
            backdrop.setAttribute("aria-hidden", "true");
        }
    });
});

// Pertahankan posisi scroll saat admin melakukan aksi penugasan/penolakan pesanan.
document.querySelectorAll("form.keep-scroll-form").forEach(function (form) {
    form.addEventListener("submit", function () {
        sessionStorage.setItem("admin_scroll_y", String(window.scrollY));
        const pid = form.querySelector('input[name="pesanan_id"]');
        if (pid && pid.value) {
            sessionStorage.setItem("admin_focus_order", pid.value);
        }
    });
});

(function () {
    const savedY = sessionStorage.getItem("admin_scroll_y");
    const focusOrder = sessionStorage.getItem("admin_focus_order");
    if (savedY !== null) {
        sessionStorage.removeItem("admin_scroll_y");
        window.scrollTo(0, parseInt(savedY, 10) || 0);
    }
    if (focusOrder) {
        sessionStorage.removeItem("admin_focus_order");
        const row = document.getElementById("order-row-" + focusOrder);
        if (row) {
            row.classList.add("row-highlight");
            setTimeout(function () { row.classList.remove("row-highlight"); }, 2600);
        }
    }
    const toast = document.getElementById("adminFlashToast");
    if (toast) {
        setTimeout(function () {
            toast.style.opacity = "0";
            toast.style.transition = "opacity 0.35s ease";
            setTimeout(function () { toast.remove(); }, 350);
        }, 5000);
    }
})();

(function () {
    const combobox = document.getElementById("yearCombobox");
    const input = document.getElementById("filterTahunInput");
    const clearBtn = document.getElementById("yearClearBtn");
    const toggleBtn = document.getElementById("yearToggleBtn");
    const dropdown = document.getElementById("yearDropdownList");
    const customHint = document.getElementById("yearCustomHint");
    if (!combobox || !input || !dropdown) return;

    const autoSubmit = combobox.dataset.autoSubmit === "1";
    const parentForm = combobox.closest("form");
    const options = Array.from(dropdown.querySelectorAll(".year-option"));
    let highlightedIndex = -1;

    function getVisibleOptions() {
        return options.filter(function (opt) { return !opt.hidden; });
    }

    function syncClearBtn() {
        if (clearBtn) {
            clearBtn.hidden = input.value.trim() === "";
        }
    }

    function syncSelectedState() {
        const val = input.value.trim();
        options.forEach(function (opt) {
            const isMatch = (opt.dataset.value || "") === val;
            opt.classList.toggle("is-selected", isMatch);
            opt.setAttribute("aria-selected", isMatch ? "true" : "false");
        });
    }

    function clearHighlight() {
        highlightedIndex = -1;
        options.forEach(function (opt) { opt.classList.remove("is-highlighted"); });
    }

    function openDropdown() {
        dropdown.hidden = false;
        input.setAttribute("aria-expanded", "true");
        filterOptions();
    }

    function closeDropdown() {
        dropdown.hidden = true;
        input.setAttribute("aria-expanded", "false");
        clearHighlight();
    }

    function filterOptions() {
        const query = input.value.trim();
        let exactMatch = false;

        options.forEach(function (opt) {
            const val = opt.dataset.value || "";
            if (val === "") {
                opt.hidden = false;
                if (query === "") exactMatch = true;
                return;
            }
            const visible = query === "" || val.indexOf(query) !== -1;
            opt.hidden = !visible;
            if (val === query) {
                exactMatch = true;
            }
        });

        if (customHint) {
            if (query !== "" && !exactMatch) {
                customHint.innerHTML = 'Gunakan tahun <strong>' + query.replace(/</g, "&lt;") + '</strong> (tekan Enter / tombol tampilkan)';
                customHint.hidden = false;
            } else {
                customHint.hidden = true;
            }
        }

        clearHighlight();
    }

    function selectValue(val, shouldSubmit) {
        input.value = val;
        syncClearBtn();
        syncSelectedState();
        closeDropdown();
        if (shouldSubmit && autoSubmit && parentForm) {
            parentForm.submit();
        }
    }

    input.addEventListener("focus", openDropdown);
    input.addEventListener("click", function () {
        if (dropdown.hidden) openDropdown();
    });

    input.addEventListener("input", function () {
        const cleaned = input.value.replace(/[^0-9]/g, "").slice(0, 4);
        if (input.value !== cleaned) {
            input.value = cleaned;
        }
        syncClearBtn();
        syncSelectedState();
        if (dropdown.hidden) {
            openDropdown();
        } else {
            filterOptions();
        }
    });

    input.addEventListener("keydown", function (e) {
        const visible = getVisibleOptions();
        if (e.key === "ArrowDown") {
            e.preventDefault();
            if (dropdown.hidden) openDropdown();
            const list = getVisibleOptions();
            if (!list.length) return;
            highlightedIndex = (highlightedIndex + 1) % list.length;
            list.forEach(function (o, idx) {
                o.classList.toggle("is-highlighted", idx === highlightedIndex);
            });
            list[highlightedIndex].scrollIntoView({ block: "nearest" });
        } else if (e.key === "ArrowUp") {
            e.preventDefault();
            if (dropdown.hidden) openDropdown();
            const list = getVisibleOptions();
            if (!list.length) return;
            highlightedIndex = highlightedIndex <= 0 ? list.length - 1 : highlightedIndex - 1;
            list.forEach(function (o, idx) {
                o.classList.toggle("is-highlighted", idx === highlightedIndex);
            });
            list[highlightedIndex].scrollIntoView({ block: "nearest" });
        } else if (e.key === "Enter") {
            if (!dropdown.hidden && highlightedIndex >= 0 && visible[highlightedIndex]) {
                e.preventDefault();
                selectValue(visible[highlightedIndex].dataset.value || "", true);
            } else {
                closeDropdown();
            }
        } else if (e.key === "Escape") {
            closeDropdown();
        }
    });

    options.forEach(function (opt) {
        opt.addEventListener("click", function () {
            selectValue(opt.dataset.value || "", true);
        });
    });

    if (customHint) {
        customHint.addEventListener("click", function () {
            closeDropdown();
            if (autoSubmit && parentForm) {
                parentForm.submit();
            }
        });
    }

    if (toggleBtn) {
        toggleBtn.addEventListener("click", function () {
            if (dropdown.hidden) {
                openDropdown();
                input.focus();
            } else {
                closeDropdown();
            }
        });
    }

    if (clearBtn) {
        clearBtn.addEventListener("click", function () {
            selectValue("", true);
            if (!autoSubmit) {
                input.focus();
                openDropdown();
            }
        });
    }

    document.addEventListener("click", function (e) {
        if (!combobox.contains(e.target)) {
            closeDropdown();
        }
    });

    syncClearBtn();
})();

document.querySelectorAll(".mobile-filter-toggle").forEach(function (btn) {
    btn.addEventListener("click", function () {
        const targetId = btn.getAttribute("data-filter-target") || "";
        const wrap = targetId ? document.getElementById(targetId) : btn.closest(".filter-collapse-wrap");
        if (!wrap) return;
        const isOpen = wrap.classList.toggle("is-open");
        btn.setAttribute("aria-expanded", isOpen ? "true" : "false");
    });
});
</script>

</body>
</html>
<?php
mysqli_close($conn);
?>
