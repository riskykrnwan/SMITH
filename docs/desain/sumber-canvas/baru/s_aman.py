from base import *
def masuk_kunci():
    X='.au{max-width:390px;margin:0 auto;padding:22px 24px}'
    body=f'''<body><div class="au"><div style="display:flex;align-items:center;gap:8px"><img src="{LOGO}" width="34" height="34"><b style="font-size:18px;font-weight:800;letter-spacing:.06em;color:#23472F;flex:1">SMITH</b><span style="display:flex;align-items:center;gap:6px;font-weight:600;color:#3E4A43">{I("caret-left","bold",16)}Halaman depan</span></div>
<div style="height:84px"></div><h1 style="font-size:30px">Masuk ke toko Anda</h1><p class="sub" style="margin-top:6px">Pemilik dan pekerja masuk di sini. Menu yang tampil menyesuaikan peran.</p>
<div class="seg" style="width:100%;margin:22px 0;background:#F3F5F1"><span class="on" style="flex:1;justify-content:center">Masuk</span><span style="flex:1;justify-content:center">Daftar toko baru</span></div>
<div style="display:flex;flex-direction:column;gap:18px"><label class="lab">Nama pengguna atau nomor HP<div class="inp" style="height:48px">kasir1</div></label>
<label class="lab"><span style="display:flex"><span style="flex:1">Kata sandi</span><span style="color:#2F6B45;font-weight:700">Lupa kata sandi?</span></span><div class="inp" style="height:48px">••••••••<span style="flex:1"></span><b style="color:#2F6B45">Tampilkan</b></div></label>
<div class="note r" role="alert">{I("lock-key")}<span><b>Terlalu banyak percobaan masuk.</b> Coba lagi dalam 58 detik. Lupa kata sandi? Pekerja minta pemilik toko mengganti kata sandi.</span></div>
<span class="btn" style="height:52px;border-radius:14px;background:#B9C4BC;color:#fff">Masuk (tunggu 58 detik)</span></div></div></body></html>'''
    return head('Masuk',X)+body
def tolak():
    body=f'''<section class="card" style="max-width:560px;margin:40px auto 0;padding:32px;display:flex;flex-direction:column;align-items:center;text-align:center;gap:12px">
<span style="width:64px;height:64px;border-radius:20px;background:#FDF1DC;color:#8A5300;display:flex;align-items:center;justify-content:center;font-size:32px">{I("lock-key")}</span>
<h2 style="font-size:22px">Halaman ini khusus pemilik</h2><p class="muted" style="margin:0;line-height:1.6">Akun Anda (Pekerja) tidak punya akses ke <b style="color:#18241C">Rekap harian</b>. Bila perlu, minta pemilik toko membukakannya.</p>
<span class="btn bp" style="margin-top:8px">{I("receipt")}Kembali ke Catat jual</span><span class="small muted">Kode 403. Percobaan ini tercatat.</span></section>'''
    return shell('laptop','pekerja','','Akses ditolak','',body)
def sesi():
    after=f'''<div style="position:fixed;inset:0;background:rgba(24,36,28,.45);display:flex;align-items:flex-end"><div style="background:#fff;border-radius:24px 24px 0 0;padding:24px 20px 28px;width:100%;display:flex;flex-direction:column;gap:12px;box-shadow:0 20px 48px rgba(24,36,28,.25)">
<span style="width:56px;height:56px;border-radius:18px;background:#E7F0E8;color:#2F6B45;display:flex;align-items:center;justify-content:center;font-size:28px">{I("clock-countdown")}</span>
<h2 style="font-size:20px">Sesi berakhir</h2><p class="muted" style="margin:0;line-height:1.6">Anda keluar otomatis setelah 2 jam tanpa aktivitas, supaya akun aman bila HP dipakai orang lain. Penjualan yang sudah disimpan tetap aman.</p>
<span class="btn bp" style="height:50px;margin-top:6px">Masuk lagi</span></div></div>'''
    body='<div class="stack"><section class="card" style="height:260px"></section><section class="card" style="height:200px"></section></div>'
    return shell('hp','pekerja','jual','Catat penjualan','Pilih barang yang dibeli, atur jumlahnya, lalu simpan.',body,after=after)
def pengaturan():
    tog=lambda on: f'<span style="width:48px;height:28px;border-radius:999px;background:{"#2F6B45" if on else "#DDE2DC"};position:relative;flex-shrink:0"><span style="position:absolute;top:3px;{"right" if on else "left"}:3px;width:22px;height:22px;border-radius:50%;background:#fff"></span></span>'
    rows=''.join(f'<tr><td><span style="display:flex;align-items:center;gap:12px">{G(g,24,40)}<b>{n}</b></span></td><td class="r num muted">{s}</td><td class="r">{tog(o)}</td></tr>' for g,n,s,o in [('beras','Beras','25 kg',True),('minyak','Minyak goreng','36 botol',True),('gula','Gula pasir','80 bungkus',True),('mi','Mi instan','240 bungkus',True),('air','Air mineral','0 botol, tidak tampil',True)])
    body=f'''<div class="stack" style="max-width:900px">
<section class="card" style="padding:24px;display:flex;flex-direction:column;gap:18px">
<div class="ch"><span class="tile">{I("shopping-bag")}</span><h2 style="flex:1">Pesanan online</h2>{tog(True)}</div>
<p class="muted" style="margin:0;line-height:1.6">Pelanggan bisa memesan dari halaman toko. Pesanan masuk ke menu Pesanan online dan stok berkurang saat pesanan selesai.</p>
<label class="lab">Alamat halaman toko<div style="display:flex;gap:10px"><div class="inp" style="flex:1"><span class="muted">smith.id/toko/</span>berkah-jaya</div><span class="btn bs">{I("copy")}Salin</span><span class="btn bs">{I("whatsapp-logo")}Bagikan</span></div><span class="hint">Huruf kecil dan tanda hubung. Mengubah alamat membuat tautan lama tidak berlaku.</span></label>
</section>
<section class="card" style="padding:24px;display:flex;flex-direction:column;gap:12px"><div class="ch"><span class="tile">{I("tag")}</span><h2 style="flex:1">Barang yang tampil di halaman toko</h2></div>
<table><tr><th>Barang</th><th class="r">Sisa</th><th class="r">Tampil online</th></tr>{rows}</table>
<div class="note">{I("info")}<span>Barang dengan sisa 0 otomatis disembunyikan dan muncul lagi setelah barang masuk.</span></div></section></div>'''
    return shell('laptop','pemilik','pengaturan','Pengaturan','Profil toko, paket, akun pekerja, dan pesanan online.',body)
def menu_hp(owner=True):
    from base import navlist
    ini,nm,rl=('P','Pemilik toko','Pemilik') if owner else ('K','kasir1','Pekerja')
    after=f'''<div style="position:fixed;inset:0;background:rgba(24,36,28,.45)"><aside style="position:absolute;left:0;top:0;bottom:0;width:292px;background:#fff;border-radius:0 24px 24px 0;padding:22px 16px 16px;display:flex;flex-direction:column">
<div class="brand"><img src="{LOGO}"><b>SMITH</b><span class="tb sq" style="width:40px;height:40px">{I("x","bold",18)}</span></div>
<nav class="nav" style="padding-top:18px">{navlist("pemilik" if owner else "pekerja","pesanan",False)}</nav>
<div style="border-top:1px solid #E6E9E4;padding-top:14px;display:flex;align-items:center;gap:10px"><span class="av">{ini}</span><span style="flex:1"><b style="display:block">{nm}</b><span class="small muted">{rl}</span></span><span class="btn bs" style="height:40px">Keluar</span></div></aside></div>'''
    return shell('hp','pemilik' if owner else 'pekerja','pesanan','Pesanan online','',f'<div style="height:700px"></div>',after=after)
def boards():
    return [('MasukTerkunciHP',masuk_kunci(),390,844,False),('AksesDitolakLaptop',tolak(),1280,800,False),
            ('SesiBerakhirHP',sesi(),390,844,False),('PengaturanOnlineLaptop',pengaturan(),1280,800,True),
            ('MenuBaruHPBuka',menu_hp(True),390,844,False),('MenuBaruPekerjaHPBuka',menu_hp(False),390,844,False)]
