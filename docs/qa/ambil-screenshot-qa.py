"""Screenshot semua halaman KasUmmat (PC dan HP) dari server lokal untuk bahan QA/QC.

Hanya berjalan di localhost dengan akun seed pengembangan (ketua lembaga alhuda).
Hasil: docs/qa/screenshot/pc, docs/qa/screenshot/hp, dan docs/qa/checklist-qa-qc.md.
"""
import json
import os
import re
from playwright.sync_api import sync_playwright

BASE = "http://localhost:8010"
LEMBAGA = BASE + "/l/alhuda"
EMAIL = "ahmad@contoh.test"
SANDI = "rahasia123"

ROOT = r"C:\xampp\htdocs\kasummat\docs\qa"
DIR = {"pc": os.path.join(ROOT, "screenshot", "pc"), "hp": os.path.join(ROOT, "screenshot", "hp")}
VIEWPORT = {"pc": {"width": 1366, "height": 768}, "hp": {"width": 390, "height": 844}}

# (nama file tanpa nomor, path, butuh login)
HALAMAN = [
    # Publik, tanpa login
    ("beranda-pusat", "/", False),
    ("daftar-lembaga", "/daftar", False),
    ("daftar-akun", "/daftar/akun", False),
    ("daftar-lembaga-form", "/daftar/lembaga", False),
    ("daftar-modul", "/daftar/modul", False),
    ("kebijakan-privasi", "/kebijakan-privasi", False),
    ("masuk", "/l/alhuda/masuk", False),
    ("halaman-jamaah", "/l/alhuda/jamaah", False),
    ("laporan-jamaah-2026-10", "/l/alhuda/jamaah/laporan/2026-10", False),
    ("kalender", "/l/alhuda/kalender", False),
    ("kalender-tentang-khgt", "/l/alhuda/kalender/tentang-khgt", False),
    # Setelah masuk sebagai ketua
    ("beranda", "/l/alhuda/beranda", True),
    ("agenda", "/l/alhuda/agenda", True),
    ("data-jamaah", "/l/alhuda/data-jamaah", True),
    ("jadwal-ibadah", "/l/alhuda/jadwal-ibadah", True),
    ("buku-kas", "/l/alhuda/kas", True),
    ("buku-kas-pengaturan", "/l/alhuda/kas/pengaturan", True),
    ("buku-kas-transaksi-baru", "/l/alhuda/kas/transaksi/baru", True),
    ("ringkasan-dana", "/l/alhuda/keuangan", True),
    ("kuitansi", "/l/alhuda/kuitansi", True),
    ("kuitansi-baru", "/l/alhuda/kuitansi/baru", True),
    ("tabungan-qurban", "/l/alhuda/qurban", True),
    ("proyek", "/l/alhuda/proyek", True),
    ("proyek-detail", "/l/alhuda/proyek/1", True),
    ("rapat", "/l/alhuda/rapat", True),
    ("rapat-baru", "/l/alhuda/rapat/baru/buat", True),
    ("pengumuman", "/l/alhuda/pengumuman", True),
    ("takmir", "/l/alhuda/takmir", True),
    ("zakat-fitrah", "/l/alhuda/zakat", True),
    ("zakat-laporan", "/l/alhuda/zakat/laporan", True),
    ("data-santri", "/l/alhuda/santri", True),
    ("data-santri-ubah", "/l/alhuda/santri/1/ubah", True),
    ("modul", "/l/alhuda/modul", True),
    ("pengguna", "/l/alhuda/pengguna", True),
    ("profil-lembaga", "/l/alhuda/lembaga/pengaturan", True),
]


def masuk(page):
    page.goto(LEMBAGA + "/masuk", wait_until="load")
    page.fill("input[type=email]", EMAIL)
    page.fill("input[type=password]", SANDI)
    page.click("button[type=submit]")
    page.wait_for_load_state("load")


def ambil(browser, mode, hasil):
    ctx = browser.new_context(viewport=VIEWPORT[mode], device_scale_factor=1)
    page = ctx.new_page()
    galat_konsol = []
    page.on("pageerror", lambda e: galat_konsol.append("JS: " + str(e)[:200]))
    page.on("console", lambda m: galat_konsol.append("console: " + m.text[:200]) if m.type == "error" else None)

    sudah_masuk = False
    for urutan, (nama, path, perlu_masuk) in enumerate(HALAMAN, start=1):
        # Halaman publik dibuka sebelum masuk, supaya /masuk tidak dialihkan ke beranda.
        if perlu_masuk and not sudah_masuk:
            masuk(page)
            sudah_masuk = True
        galat_konsol.clear()
        resp = page.goto(BASE + path, wait_until="load")
        page.wait_for_timeout(400)
        berkas = f"{urutan:02d}-{nama}.png"
        page.screenshot(path=os.path.join(DIR[mode], berkas), full_page=True)
        hasil.setdefault(nama, {"path": path, "masuk": perlu_masuk, "urutan": urutan})
        hasil[nama][mode] = {
            "file": berkas,
            "status": resp.status if resp else None,
            "akhir_url": page.url.replace(BASE, ""),
            "galat_konsol": list(dict.fromkeys(galat_konsol))[:5],
        }
        print(mode, resp.status if resp else None, path, "->", berkas, flush=True)
    ctx.close()


def tulis_daftar(hasil):
    baris = []
    for nama, info in sorted(hasil.items(), key=lambda kv: kv[1]["urutan"]):
        pc = info.get("pc", {})
        hp = info.get("hp", {})
        galat = []
        for vers in (pc, hp):
            if vers.get("status") and vers["status"] >= 400:
                galat.append(f"HTTP {vers['status']}")
            galat += vers.get("galat_konsol", [])
        catatan_teknis = "; ".join(dict.fromkeys(galat)) if galat else ""
        baris.append(
            f"| {info['urutan']:02d} | {nama} | `{info['path']}` | "
            f"{'Ya' if info['masuk'] else 'Tidak'} | "
            f"[{pc.get('file', '-')}](screenshot/pc/{pc.get('file', '')}) | "
            f"[{hp.get('file', '-')}](screenshot/hp/{hp.get('file', '')}) | "
            f"{catatan_teknis} | ☐ | |"
        )

    md = [
        "# Daftar cek QA/QC KasUmmat",
        "",
        "Screenshot semua halaman dari server lokal (localhost:8010, lembaga `alhuda`, akun ketua).",
        "Kolom **Status** dan **Catatan** diisi saat pengecekan satu per satu. Kolom **Galat teknis** berisi HTTP error atau error console yang terekam otomatis.",
        "",
        "Cakupan: halaman publik, halaman setelah masuk sebagai ketua, dan detail contoh (proyek 1, ubah santri 1).",
        "Belum tercakup: peran sekretaris, bendahara, dan petugas (tab terbatas); pengecekan per aksi (simpan, hapus, unduh); mode gelap; data lembaga lain.",
        "",
        "| No | Halaman | URL | Perlu masuk | PC | HP | Galat teknis | Status | Catatan |",
        "|---|---|---|---|---|---|---|---|---|",
        *baris,
        "",
    ]
    with open(os.path.join(ROOT, "checklist-qa-qc.md"), "w", encoding="utf-8") as f:
        f.write("\n".join(md))
    with open(os.path.join(ROOT, "hasil-screenshot.json"), "w", encoding="utf-8") as f:
        json.dump(hasil, f, ensure_ascii=False, indent=2)


os.makedirs(DIR["pc"], exist_ok=True)
os.makedirs(DIR["hp"], exist_ok=True)

hasil = {}
with sync_playwright() as p:
    browser = p.chromium.launch(channel="msedge", headless=True)
    for mode in ("pc", "hp"):
        ambil(browser, mode, hasil)
    browser.close()

tulis_daftar(hasil)
print("SELESAI", len(hasil), "halaman")
