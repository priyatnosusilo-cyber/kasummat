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
