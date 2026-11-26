from base import *
X='''.pub{background:#F3F5F1;min-height:100vh}
.ptop{background:#fff;display:flex;align-items:center;gap:12px}
.pc{background:#fff;border-radius:16px;border:1px solid #E6E9E4;padding:14px;display:flex;flex-direction:column;gap:6px;position:relative}
.pc.on{border:2px solid #2F6B45;background:#F4F8F4}
.qty{position:absolute;top:12px;right:12px;width:28px;height:28px;border-radius:50%;background:#F2B63F;font-weight:800;font-size:14px;display:flex;align-items:center;justify-content:center}
.stp{display:flex;align-items:center;gap:8px;padding:4px;border-radius:999px;background:#F3F5F1;align-self:flex-start;margin-top:4px}
.stp b{min-width:22px;text-align:center}
.sb{width:34px;height:34px;border-radius:50%;background:#fff;box-shadow:0 1px 2px rgba(24,36,28,.12);display:flex;align-items:center;justify-content:center;font-size:16px}
.add{height:38px;border-radius:12px;border:1px solid #DDE2DC;background:#fff;display:flex;align-items:center;justify-content:center;gap:6px;font-weight:700;color:#2F6B45;margin-top:4px}
'''
PROD=[('beras','Beras','Rp14.000','kg','Sembako',5),('minyak','Minyak goreng','Rp18.000','botol','Sembako',2),
      ('gula','Gula pasir','Rp17.000','bungkus','Sembako',1),('mi','Mi instan','Rp3.500','bungkus','Makanan',0)]
def pcard(g,n,h,u,cat,q):
    ctrl=f'<div class="stp"><span class="sb">{I("minus","bold")}</span><b>{q}</b><span class="sb">{I("plus","bold")}</span></div>' if q else f'<div class="add">{I("plus","bold")}Tambah</div>'
    return f'<div class="pc{" on" if q else ""}">{G(g,30,52)}<b style="margin-top:6px">{n}</b><span><b>{h}</b> <span class="muted">/ {u}</span></span>{ctrl}</div>'

def tophead(wide):
    return f'''<header class="ptop" style="padding:{"16px 40px" if wide else "14px 16px"}"><span class="gt" style="width:44px;height:44px;background:#E7F0E8;color:#2F6B45">{I("storefront",size=24)}</span><div style="flex:1;display:flex;flex-direction:column"><b style="font-size:17px">Toko Berkah Jaya</b><span class="small muted">{"Pasar Sentral, Blok B no. 12. " if wide else ""}Buka 07.00 sampai 21.00</span></div><span class="badge d ok">Buka</span></header>'''

def katalog(device):
    wide=device!='hp'
    chips='<div class="chips">'+''.join(f'<span class="chip{" on" if i==0 else ""}">{c}</span>' for i,c in enumerate(['Semua','Sembako','Makanan','Minuman']))+'</div>'
    grid=f'<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax({170 if wide else 150}px,1fr));gap:12px">'+''.join(pcard(*p) for p in PROD)+'</div>'
    intro=f'<div style="display:flex;flex-direction:column;gap:4px"><h1 style="font-size:{26 if wide else 22}px">Pesan dari rumah, ambil atau diantar</h1><p class="sub" style="margin:0">Pilih barang, kirim pesanan, lalu toko menghubungi Anda. Bayar saat barang diterima.</p></div>'
    search=f'<div class="inp phd">{I("magnifying-glass","bold",18)}Cari barang</div>'
    foot='<p class="small muted" style="text-align:center;margin:8px 0 0">Barang yang habis tidak ditampilkan. Halaman ini dibuat dengan SMITH.</p>'
    if not wide:
        bottom=f'<div class="bottom"><div style="display:flex;flex-direction:column;flex:1"><span class="small muted">8 barang</span><b style="font-size:20px;font-weight:800">Rp123.000</b></div><span class="btn bp" style="flex:1.4;height:52px;border-radius:14px">Lanjut pesan</span></div>'
        return head('Toko',X)+f'<body><div class="pub">{tophead(False)}<main style="padding:20px 16px 28px;display:flex;flex-direction:column;gap:16px">{intro}{search}{chips}{grid}{foot}</main>{bottom}</div></body></html>'
    cart=''.join(f'<div style="display:flex;align-items:center;gap:10px;padding:10px 0;border-top:1px solid #EEF0EC">{G(g,22,40)}<div style="flex:1;display:flex;flex-direction:column"><b>{n}</b><span class="small muted">{q} {u}</span></div><b class="num">{s}</b></div>' for g,n,q,u,s in [('beras','Beras',5,'kg','Rp70.000'),('minyak','Minyak goreng',2,'botol','Rp36.000'),('gula','Gula pasir',1,'bungkus','Rp17.000')])
    side=f'<aside class="card" style="flex:0 0 340px;display:flex;flex-direction:column;gap:12px;position:sticky;top:20px"><div class="ch"><span class="tile">{I("shopping-bag")}</span><h2 style="flex:1">Pesanan Anda</h2><span class="badge neu">8 barang</span></div><div>{cart}</div><div style="display:flex;align-items:baseline;border-top:1px solid #E6E9E4;padding-top:12px"><span style="flex:1;font-weight:600">Total</span><b style="font-size:26px;font-weight:800">Rp123.000</b></div><span class="btn bp" style="height:52px;border-radius:14px">Lanjut pesan</span><p class="small muted" style="margin:0">Bayar saat barang diterima. Harga bisa berubah bila toko mengubah harga sebelum pesanan dikirim.</p></aside>'
    return head('Toko',X)+f'<body><div class="pub">{tophead(True)}<main style="max-width:1120px;margin:0 auto;padding:32px 40px 48px;display:flex;gap:24px;align-items:flex-start"><div style="flex:1;min-width:0;display:flex;flex-direction:column;gap:18px">{intro}<div style="display:flex;gap:12px;align-items:center"><div style="flex:1">{search}</div></div>{chips}{grid}{foot}</div>{side}</main></div></body></html>'

def form():
    seg=f'<div class="seg" style="width:100%;background:#F3F5F1"><span style="flex:1;justify-content:center">{I("storefront",size=18)}Ambil di toko</span><span class="on" style="flex:1;justify-content:center">{I("truck",size=18)}Diantar</span></div>'
    items=''.join(f'<div style="display:flex;padding:8px 0"><span style="flex:1">{n}</span><b class="num">{s}</b></div>' for n,s in [('Beras 5 kg','Rp70.000'),('Minyak goreng 2 botol','Rp36.000'),('Gula pasir 1 bungkus','Rp17.000')])
    body=f'''<main style="padding:20px 16px 28px;display:flex;flex-direction:column;gap:16px">
<div class="back" style="margin:0">{I("caret-left","bold",18)}Kembali pilih barang</div>
<div><h1 style="font-size:24px">Data pemesan</h1><p class="sub">Toko memakai data ini untuk menghubungi Anda tentang pesanan ini.</p></div>
<section class="card" style="display:flex;flex-direction:column;gap:16px">
<label class="lab">Nama<div class="inp">Rina</div></label>
<label class="lab">Nomor HP atau WhatsApp<div class="inp">08xx xxxx 4410</div><span class="hint">Dipakai bersama kode pesanan untuk melihat status.</span></label>
<div class="lab">Cara terima{seg}</div>
<label class="lab">Alamat antar<div class="inp ta" style="min-height:76px">Pasar Sentral, Blok C no. 3</div><span class="hint">Wajib bila memilih Diantar.</span></label>
<label class="lab">Catatan untuk toko <span class="hint" style="display:inline">(boleh kosong)</span><div class="inp">Antar sebelum jam 12, ya.</div></label>
</section>
<section class="card"><h2 style="font-size:16px;margin-bottom:4px">Ringkasan</h2>{items}<div style="display:flex;align-items:baseline;border-top:1px solid #E6E9E4;padding-top:12px;margin-top:4px"><span style="flex:1;font-weight:600">Total, bayar saat diterima</span><b style="font-size:22px;font-weight:800">Rp123.000</b></div></section>
<div class="note">{I("shield-check")}<span>Nama, nomor HP, dan alamat hanya dilihat oleh Toko Berkah Jaya untuk pesanan ini.</span></div>
<span class="btn bp" style="height:52px;border-radius:14px">{I("paper-plane-tilt")}Kirim pesanan</span>
</main>'''
    return head('Pesan',X)+f'<body><div class="pub">{tophead(False)}{body}</div></body></html>'

def status():
    steps=[('Baru','Pesanan diterima toko, 10.48',True,True),('Diproses','Toko menyiapkan barang',False,False),('Siap','Siap diambil atau diantar',False,False),('Selesai','Barang diterima dan dibayar',False,False)]
    st=''.join(f'<div style="display:flex;gap:12px"><div style="display:flex;flex-direction:column;align-items:center"><span style="width:26px;height:26px;border-radius:50%;background:{"#2F6B45" if a else "#fff"};border:2px solid {"#2F6B45" if a else "#DDE2DC"};color:#fff;display:flex;align-items:center;justify-content:center;font-size:14px">{I("check","bold") if a else ""}</span>{"" if k==3 else "<span style=\"width:2px;flex:1;min-height:22px;background:#E6E9E4\"></span>"}</div><div style="padding-bottom:14px"><b style="color:{"#23472F" if a else "#5C6760"}">{l}</b><div class="small muted">{d}</div></div></div>' for k,(l,d,a,_) in enumerate(steps))
    body=f'''<main style="padding:28px 16px;display:flex;flex-direction:column;gap:16px;align-items:stretch">
<div style="display:flex;flex-direction:column;align-items:center;text-align:center;gap:8px"><span style="width:80px;height:80px;border-radius:50%;background:#E7F0E8;color:#2F6B45;display:flex;align-items:center;justify-content:center;font-size:40px">{I("check-circle")}</span><h1 style="font-size:24px">Pesanan terkirim</h1><p class="sub" style="margin:0">Toko Berkah Jaya akan menghubungi Anda lewat WhatsApp.</p></div>
<section class="card" style="display:flex;flex-direction:column;gap:6px;align-items:center;text-align:center"><span class="small muted">Kode pesanan</span><b style="font-size:28px;font-weight:800;letter-spacing:.04em">PSN-7F3K</b><span class="small muted">Simpan kode ini. Untuk melihat status, buka halaman toko lalu pilih Cek pesanan.</span></section>
<section class="card"><h2 style="font-size:16px;margin-bottom:14px">Status</h2>{st}</section>
<span class="btn bs" style="height:50px">{I("whatsapp-logo")}Hubungi toko</span>
<span class="bt" style="justify-content:center">Kembali ke halaman toko</span>
</main>'''
    return head('Status',X)+f'<body><div class="pub">{tophead(False)}{body}</div></body></html>'

def boards():
    return [('TokoOnlineHP',katalog('hp'),390,844,True),('TokoOnlineLaptop',katalog('laptop'),1280,800,True),
            ('TokoPesanHP',form(),390,844,True),('TokoStatusHP',status(),390,844,True)]
