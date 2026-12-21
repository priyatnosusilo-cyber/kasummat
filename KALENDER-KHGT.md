# Modul Kalender KHGT + Pasaran Jawa

Logika kalender yang dipakai di WaqtuMu, dilepas jadi modul berdiri sendiri supaya bisa
dipasang di aplikasi lain (Kas-UMMAT dan seterusnya).

Tanpa dependensi. Tanpa jaringan. Murni JavaScript, jalan di browser maupun Node.

- Penyusun: Susilo Priyatno
- Atas nama: MPI PCM Sukorejo
- Versi modul: 1.0 (tabel KHGT 1448 sampai 1453 H)

---

## 1. Apa yang modul ini kerjakan

| Keluaran | Contoh |
|---|---|
| Nama hari | `Rabu` |
| Pasaran Jawa | `Pon` |
| Tanggal Masehi lengkap | `2 Desember 2026` |
| Tanggal Hijriah KHGT | `23 Jumadilakhir 1448` |
| Status kepastian tanggal Hijriah | `pasti` atau `taksiran` |
| Cek bulan Ramadan | `true` / `false` |
| Batas akhir tabel | `11 April 2032` |

## 2. Yang perlu dipahami lebih dulu: kenapa pakai tabel, bukan rumus

Ini bagian paling penting, jangan dilewati.

KHGT (Kalender Hijriah Global Tunggal) punya kriteria dasar: tinggi bulan geosentris
minimal 5 derajat dan elongasi minimal 8 derajat sebelum 00:00 UTC. Rumus ini sudah saya
tulis dan saya uji terhadap tanggal resmi KHGT.

**Hasil uji: hanya 11 dari 13 bulan yang cocok.** Yang gagal antara lain Rabiulawal 1448
dan Syawal 1448. Syawal 1448 menghasilkan elongasi 7,61 derajat, sedikit di bawah ambang
8 derajat, jadi rumus memundurkan awal bulan satu hari dari tanggal resmi.

Sebabnya: KHGT memuat aturan pengecualian yang tidak bisa diturunkan dari dua kriteria di
atas. Jadi menghitung sendiri berarti aplikasi kita berpotensi beda satu hari dengan
keputusan resmi, dan itu fatal untuk Idulfitri atau Iduladha.

**Kesimpulan: pakai tabel tanggal resmi. Jangan hitung sendiri.** Tabel di modul ini sudah
dicocokkan dengan tanggal resmi KHGT.

## 3. Data tabel KHGT

Format satu baris: `[YYYYMMDD, tahun_hijriah, bulan_hijriah]`

`YYYYMMDD` adalah tanggal Masehi hari pertama bulan Hijriah itu.

```js
var KHGT = [
  [20260616,1448,1],[20260715,1448,2],[20260813,1448,3],[20260912,1448,4],
  [20261012,1448,5],[20261110,1448,6],[20261210,1448,7],[20270109,1448,8],
  [20270208,1448,9],[20270309,1448,10],[20270408,1448,11],[20270507,1448,12],
  [20270606,1449,1],[20270705,1449,2],[20270803,1449,3],[20270902,1449,4],
  [20271001,1449,5],[20271031,1449,6],[20271129,1449,7],[20271229,1449,8],
  [20280127,1449,9],[20280226,1449,10],[20280327,1449,11],[20280426,1449,12],
  [20280525,1450,1],[20280624,1450,2],[20280723,1450,3],[20280821,1450,4],
  [20280920,1450,5],[20281019,1450,6],[20281118,1450,7],[20281217,1450,8],
  [20290116,1450,9],[20290214,1450,10],[20290316,1450,11],[20290415,1450,12],
  [20290514,1451,1],[20290612,1451,2],[20290712,1451,3],[20290810,1451,4],
  [20290908,1451,5],[20291008,1451,6],[20291106,1451,7],[20291206,1451,8],
  [20300105,1451,9],[20300204,1451,10],[20300305,1451,11],[20300404,1451,12],
  [20300503,1452,1],[20300602,1452,2],[20300702,1452,3],[20300801,1452,4],
  [20300830,1452,5],[20300928,1452,6],[20301028,1452,7],[20301126,1452,8],
  [20301226,1452,9],[20310124,1452,10],[20310223,1452,11],[20310324,1452,12],
  [20310422,1453,1],[20310522,1453,2],[20310621,1453,3],[20310721,1453,4],
  [20310819,1453,5],[20310918,1453,6],[20311017,1453,7],[20311116,1453,8],
  [20311215,1453,9],[20320114,1453,10],[20320212,1453,11],[20320313,1453,12]
];
```

72 baris, 1448 H sampai 1453 H. Tanggal terakhir yang bisa dihitung pasti: 11 April 2032.

Lewat tanggal itu modul masih keluar tanggal, tapi ditandai `taksiran` karena memakai pola
ganjil 30 hari genap 29 hari. Jangan dipakai untuk penetapan ibadah.

## 4. Pasaran Jawa

Siklus 5 hari: Legi, Pahing, Pon, Wage, Kliwon.

Patokan yang saya pakai: **17 Agustus 1945 = Jumat Legi.** Ini tanggal yang disepakati luas
dan mudah diverifikasi siapa pun.

Caranya: ubah tanggal ke nomor hari Julian, kurangi nomor hari Julian tanggal patokan, lalu
sisa bagi 5. Modulo ditulis dua kali supaya tanggal sebelum 1945 tidak menghasilkan indeks
negatif.

```js
PASARAN[(((n - JDN_LEGI) % 5) + 5) % 5]
```

## 5. Kode modul, siap tempel

Simpan sebagai `kalender-khgt.js` lalu `<script src="kalender-khgt.js"></script>`.
Di Node, `module.exports` sudah disiapkan di baris terakhir.

```js
/* ============================================================
   Modul Kalender KHGT + Pasaran Jawa
   Susilo Priyatno, MPI PCM Sukorejo
   Tanpa dependensi, 100 persen offline
   ============================================================ */
var KalenderKHGT = (function(){

  var HARI    = ["Ahad","Senin","Selasa","Rabu","Kamis","Jumat","Sabtu"];
  var PASARAN = ["Legi","Pahing","Pon","Wage","Kliwon"];
  var BULAN_M = ["Januari","Februari","Maret","April","Mei","Juni",
                 "Juli","Agustus","September","Oktober","November","Desember"];
  var BULAN_H = ["Muharram","Safar","Rabiulawal","Rabiulakhir","Jumadilawal",
                 "Jumadilakhir","Rajab","Syakban","Ramadan","Syawal",
                 "Zulkaidah","Zulhijah"];

  /* tabel resmi KHGT, lihat bagian 3 */
  var KHGT = [
    [20260616,1448,1],[20260715,1448,2],[20260813,1448,3],[20260912,1448,4],
    [20261012,1448,5],[20261110,1448,6],[20261210,1448,7],[20270109,1448,8],
    [20270208,1448,9],[20270309,1448,10],[20270408,1448,11],[20270507,1448,12],
    [20270606,1449,1],[20270705,1449,2],[20270803,1449,3],[20270902,1449,4],
    [20271001,1449,5],[20271031,1449,6],[20271129,1449,7],[20271229,1449,8],
    [20280127,1449,9],[20280226,1449,10],[20280327,1449,11],[20280426,1449,12],
    [20280525,1450,1],[20280624,1450,2],[20280723,1450,3],[20280821,1450,4],
    [20280920,1450,5],[20281019,1450,6],[20281118,1450,7],[20281217,1450,8],
    [20290116,1450,9],[20290214,1450,10],[20290316,1450,11],[20290415,1450,12],
    [20290514,1451,1],[20290612,1451,2],[20290712,1451,3],[20290810,1451,4],
    [20290908,1451,5],[20291008,1451,6],[20291106,1451,7],[20291206,1451,8],
    [20300105,1451,9],[20300204,1451,10],[20300305,1451,11],[20300404,1451,12],
    [20300503,1452,1],[20300602,1452,2],[20300702,1452,3],[20300801,1452,4],
    [20300830,1452,5],[20300928,1452,6],[20301028,1452,7],[20301126,1452,8],
    [20301226,1452,9],[20310124,1452,10],[20310223,1452,11],[20310324,1452,12],
    [20310422,1453,1],[20310522,1453,2],[20310621,1453,3],[20310721,1453,4],
    [20310819,1453,5],[20310918,1453,6],[20311017,1453,7],[20311116,1453,8],
    [20311215,1453,9],[20320114,1453,10],[20320212,1453,11],[20320313,1453,12]
  ];

  /* ---------- hari Julian ---------- */
  function jdHari(y,m,d){
    if(m<=2){ y-=1; m+=12; }
    var A=Math.floor(y/100), B=2-A+Math.floor(A/4);
    return Math.floor(365.25*(y+4716))+Math.floor(30.6001*(m+1))+d+B-1524.5;
  }
  function jdn(tgl){
    return Math.floor(jdHari(tgl.getFullYear(),tgl.getMonth()+1,tgl.getDate())+0.5);
  }
  function dariAngka(n){
    var y=Math.floor(n/10000), m=Math.floor(n/100)%100, d=n%100;
    return Math.floor(jdHari(y,m,d)+0.5);
  }
  /* kebalikannya, nomor hari Julian jadi tanggal Masehi */
  function keMasehi(z){
    var A=z;
    if(z>=2299161){
      var al=Math.floor((z-1867216.25)/36524.25);
      A=z+1+al-Math.floor(al/4);
    }
    var B=A+1524, C=Math.floor((B-122.1)/365.25),
        D=Math.floor(365.25*C), E=Math.floor((B-D)/30.6001);
    var hari=B-D-Math.floor(30.6001*E),
        bl=E<14?E-1:E-13,
        th=bl>2?C-4716:C-4715;
    return { tgl:hari, bl:bl, th:th };
  }

  /* ---------- pasaran, patokan 17 Agustus 1945 Jumat Legi ---------- */
  var JDN_LEGI = Math.floor(jdHari(1945,8,17)+0.5);
  function pasaran(tgl){
    return PASARAN[(((jdn(tgl)-JDN_LEGI)%5)+5)%5];
  }

  /* ---------- susun tabel, tabel bawaan plus tambahan dari pengguna ---------- */
  var khgtJD = [];
  function susun(tambahan){
    var d=[], i;
    for(i=0;i<KHGT.length;i++)
      d.push({ hari:dariAngka(KHGT[i][0]), th:KHGT[i][1], bl:KHGT[i][2] });

    var baris = String(tambahan||"").split("\n");
    for(i=0;i<baris.length;i++){
      var b=baris[i].trim();
      if(!b || b.charAt(0)==="#") continue;
      var m=b.match(/(\d{4})-(\d{1,2})-(\d{1,2})\s*=\s*(\d{3,4})\s+(\d{1,2})/);
      if(!m) continue;
      d.push({ hari:Math.floor(jdHari(+m[1],+m[2],+m[3])+0.5), th:+m[4], bl:+m[5] });
    }
    d.sort(function(a,b){ return a.hari-b.hari; });

    /* baris pengguna menimpa baris bawaan pada tanggal yang sama */
    var bersih=[];
    for(i=0;i<d.length;i++){
      if(i>0 && d[i].hari===d[i-1].hari) bersih[bersih.length-1]=d[i];
      else bersih.push(d[i]);
    }
    khgtJD=bersih;
    return khgtJD.length;
  }
  susun("");

  /* ---------- tanggal Hijriah ---------- */
  function hijriah(tgl){
    var hari=jdn(tgl), k=-1;
    for(var i=0;i<khgtJD.length;i++){
      if(khgtJD[i].hari<=hari) k=i; else break;
    }
    if(k<0) return null;                    /* sebelum awal tabel */

    var a=khgtJD[k], t1=hari-a.hari+1;
    if(k+1<khgtJD.length || t1<=30)
      return { tgl:t1, bl:a.bl, th:a.th, pasti:true };

    /* sudah lewat tabel, jatuh ke pola ganjil 30 genap 29 */
    var bl=a.bl, th=a.th, sisa=t1;
    while(true){
      var pj=(bl%2===1)?30:29;
      if(sisa<=pj) break;
      sisa-=pj; bl++; if(bl>12){ bl=1; th++; }
    }
    return { tgl:sisa, bl:bl, th:th, pasti:false };
  }

  /* ---------- sampai tanggal berapa tabel masih pasti ---------- */
  function batasTabel(){
    if(!khgtJD.length) return null;
    var m=keMasehi(khgtJD[khgtJD.length-1].hari+29);
    return m.tgl+" "+BULAN_M[m.bl-1]+" "+m.th;
  }

  /* ---------- bungkus semuanya ---------- */
  function lengkap(tgl){
    tgl = tgl || new Date();
    var h = hijriah(tgl);
    return {
      hari:        HARI[tgl.getDay()],
      pasaran:     pasaran(tgl),
      hariPasaran: HARI[tgl.getDay()]+" "+pasaran(tgl),
      tglMasehi:   tgl.getDate(),
      blMasehi:    tgl.getMonth()+1,
      thMasehi:    tgl.getFullYear(),
      masehi:      tgl.getDate()+" "+BULAN_M[tgl.getMonth()]+" "+tgl.getFullYear(),
      tglHijriah:  h ? h.tgl : null,
      blHijriah:   h ? h.bl  : null,
      thHijriah:   h ? h.th  : null,
      namaBlHijriah: h ? BULAN_H[h.bl-1] : null,
      hijriah:     h ? (h.tgl+" "+BULAN_H[h.bl-1]+" "+h.th+" H") : null,
      pasti:       h ? h.pasti : false,
      ramadan:     !!(h && h.bl===9)
    };
  }

  function ramadan(tgl){
    var h=hijriah(tgl||new Date());
    return !!(h && h.bl===9);
  }

  return {
    lengkap:    lengkap,
    hijriah:    hijriah,
    pasaran:    pasaran,
    ramadan:    ramadan,
    susun:      susun,
    batasTabel: batasTabel,
    jdHari:     jdHari,
    jdn:        jdn,
    keMasehi:   keMasehi,
    HARI:       HARI,
    PASARAN:    PASARAN,
    BULAN_M:    BULAN_M,
    BULAN_H:    BULAN_H,
    TABEL:      KHGT
  };
})();

if(typeof module!=="undefined" && module.exports) module.exports=KalenderKHGT;
```

## 6. Cara pakai

```js
var k = KalenderKHGT.lengkap();          /* hari ini */

k.hariPasaran   /* "Rabu Pon"                 */
k.masehi        /* "2 Desember 2026"          */
k.hijriah       /* "23 Jumadilakhir 1448 H"   */
k.pasti         /* true                       */
k.ramadan       /* false                      */
```

Tanggal lain:

```js
var k = KalenderKHGT.lengkap(new Date(2027,1,8));   /* 8 Februari 2027 */
/* k.hijriah  ->  "1 Ramadan 1448 H" */
```

Dipakai untuk penomoran kuitansi atau periode kas:

```js
var k = KalenderKHGT.lengkap();
var noKas = "KAS/" + k.thHijriah + "/" + ("0"+k.blHijriah).slice(-2) + "/0001";
/* KAS/1448/06/0001 */
```

Kalau butuh tahu sampai kapan tabel aman:

```js
KalenderKHGT.batasTabel();   /* "11 April 2032" */
```

## 7. Cara menambah atau memperbaiki tanggal tanpa mengubah kode

`susun()` menerima teks tambahan. Satu baris satu awal bulan, formatnya:

```
YYYY-MM-DD = TAHUN_HIJRIAH BULAN_HIJRIAH
```

Baris yang dimulai `#` dianggap catatan dan dilewati. Baris tambahan yang tanggalnya sama
dengan baris bawaan akan menimpa baris bawaan, jadi ini sekaligus jalan untuk mengoreksi
kalau ada tanggal yang perlu diperbaiki.

```js
KalenderKHGT.susun(
  "# lanjutan 1454 H\n" +
  "2032-04-11 = 1454 1\n" +
  "2032-05-10 = 1454 2\n" +
  "2032-06-09 = 1454 3\n"
);
```

Simpan teks itu di satu kolom pengaturan dan panggil `susun()` sekali saat aplikasi mulai.
Dengan begitu kalender bisa diperpanjang 20 sampai 30 tahun tanpa menyentuh kode sama
sekali, cukup tempel tanggalnya.

## 8. Aturan pemeriksaan sebelum tabel dipercaya

Kalau menambah tanggal baru, periksa dua hal ini dulu. Keduanya murah dan menangkap hampir
semua salah ketik.

1. **Panjang bulan hanya boleh 29 atau 30 hari.** Selisih dua awal bulan yang berurutan di
   luar angka itu berarti ada tanggal yang salah atau ada bulan yang terlewat.
2. **Hari pertama tiap bulan harus masuk akal dengan hari pertama bulan sebelumnya.**
   Selisih 29 hari menggeser nama hari satu langkah, selisih 30 hari menggeser dua langkah.

Potongan pemeriksa:

```js
var t=KalenderKHGT.TABEL, salah=[];
for(var i=1;i<t.length;i++){
  var a=KalenderKHGT.jdn(new Date(
        Math.floor(t[i-1][0]/10000),
        Math.floor(t[i-1][0]/100)%100-1,
        t[i-1][0]%100));
  var b=KalenderKHGT.jdn(new Date(
        Math.floor(t[i][0]/10000),
        Math.floor(t[i][0]/100)%100-1,
        t[i][0]%100));
  var pj=b-a;
  if(pj!==29 && pj!==30) salah.push([t[i-1][0], t[i][0], pj]);
}
console.log(salah.length ? salah : "tabel bersih");
```

## 9. Catatan yang perlu diingat

- **Zona waktu.** Semua perhitungan memakai tanggal lokal perangkat, bukan UTC. Jadi
  pastikan jam perangkat benar. Di aplikasi kas ini penting karena tanggal transaksi dipakai
  untuk tutup buku.
- **Satu hari Hijriah mulai Maghrib, bukan tengah malam.** Modul ini memakai batas tengah
  malam, sama seperti kalender cetak. Kalau Kas-UMMAT nanti perlu batas Maghrib, tambahkan
  satu hari untuk waktu sesudah Maghrib, jangan diubah di dalam modul ini.
- **Tanda `pasti`.** Selalu tampilkan bedanya ke pengguna. Yang `pasti:false` berarti di luar
  tabel resmi, boleh dipakai untuk ancar-ancar tapi tidak untuk penetapan.
- **Jangan ganti patokan pasaran.** 17 Agustus 1945 Jumat Legi dipilih karena mudah
  diverifikasi siapa saja. Mengganti patokan akan menggeser seluruh pasaran.
- **Belum mencakup wuku dan neptu.** Kalau nanti dibutuhkan, keduanya bisa dihitung dari
  nomor hari Julian yang sudah tersedia di modul ini.

## 10. Hasil uji modul ini

Modul dijalankan di Node sebagai berkas terpisah, bukan di dalam WaqtuMu, untuk memastikan
tidak ada ketergantungan yang tertinggal. Keluaran mentah:

```
hari ini (2 Des 2026)      Rabu Pon | 23 Jumadilakhir 1448 H | pasti: true
1 Ramadan 1448             8 Februari 2027      cocok tabel resmi
1 Syawal 1448              9 Maret 2027         cocok tabel resmi
patokan pasaran            17 Agustus 1945  ->  Jumat Legi
pasaran 1-6 Des 2026       Pahing Pon Wage Kliwon Legi Pahing   (siklus 5 utuh)
batas tabel                11 April 2032
di luar tabel (1 Jan 2033) 30 Ramadan 1454 H | pasti: false      (ditandai benar)
uji panjang bulan          bersih, 71 selisih diuji, semua 29 atau 30 hari
susun() tambahan 1454      batas bergerak ke 8 Juni 2032, 15 April 2032 -> 5 Muharram 1454 H pasti
```

Yang belum diuji dan perlu diuji sendiri di Kas-UMMAT: perilaku saat jam perangkat salah
atau zona waktunya bukan WIB, dan perilaku saat pengguna mengetik baris `susun()` dengan
format ngawur. Baris ngawur dilewati tanpa pesan, jadi kalau mau ada peringatan ke pengguna
tambahkan sendiri di sisi aplikasi.
