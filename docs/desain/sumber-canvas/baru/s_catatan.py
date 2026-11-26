from base import *
CAT=[('sop','Stok','Menerima barang dari pemasok','Diubah 3 Des',True,'tray-arrow-down'),
     ('sop','Stok','Hitung ulang stok mingguan','Diubah 30 Nov',False,'package'),
     ('sop','Pemasok','Retur barang rusak ke pemasok','Diubah 28 Nov',False,'arrow-counter-clockwise'),
     ('sop','Pesanan online','Memproses pesanan online','Diubah 5 Des',False,'shopping-bag'),
     ('faq','Kasir','Pembeli minta barang yang tercatat habis','Diubah 2 Des',False,'question'),
     ('faq','Kasir','Salah mencatat penjualan','Diubah 1 Des',False,'question')]
def tools(device):
    seg='<div class="seg w" style="align-self:flex-start"><span class="on">Semua <em>6</em></span><span>SOP <em>4</em></span><span>Tanya jawab <em>2</em></span></div>'
    chips='<div class="chips">'+''.join(f'<span class="chip{" on" if i==0 else ""}">{c}</span>' for i,c in enumerate(['Semua kategori','Stok','Pemasok','Kasir','Pesanan online']))+'</div>'
    sr=f'<div class="inp phd" style="background:#fff">{I("magnifying-glass","bold",18)}Cari catatan, mis. retur</div>'
    return f'<div style="display:flex;flex-direction:column;gap:12px">{sr}{seg}{chips}</div>'
def items(sel=True):
    return ''.join(f'''<div style="padding:14px 16px;border-radius:16px;display:flex;gap:12px;align-items:flex-start;{"border:2px solid #2F6B45;background:#F4F8F4" if (on and sel) else "border:1px solid #E6E9E4;background:#fff"}"><span class="tile" style="width:38px;height:38px;font-size:18px">{I(ic)}</span><div style="flex:1;min-width:0;display:flex;flex-direction:column;gap:4px"><b>{t}</b><div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap"><span class="badge {"ok" if j=="sop" else "warn"}" style="font-size:13px;padding:1px 8px">{"SOP" if j=="sop" else "Tanya jawab"}</span><span class="small muted">{c}</span><span class="small muted">{d}</span></div></div></div>''' for j,c,t,d,on,ic in CAT)
STEPS=['Cocokkan nama pemasok dan barang di nota dengan barang yang datang.','Hitung jumlah per satuan beli (karton, dus, karung). Pisahkan barang yang rusak atau bocor.','Buka <b>Barang masuk</b>, salin isi nota. Stok bertambah otomatis dalam satuan jual.','Barang rusak jangan ikut dicatat masuk. Catat di <b>Retur dan penyesuaian</b>, lalu kabari pemasok.','Simpan nota kertas di map nota bulan berjalan.']
def baca(device, owner=True):
    ol=''.join(f'<div style="display:flex;gap:12px"><span style="width:28px;height:28px;flex-shrink:0;border-radius:50%;background:#E7F0E8;color:#23472F;font-weight:800;font-size:14px;display:flex;align-items:center;justify-content:center">{i+1}</span><span style="line-height:1.6;padding-top:2px">{s}</span></div>' for i,s in enumerate(STEPS))
    ub=f'<span class="btn bs" style="height:40px">{I("pencil-simple")}Ubah</span>' if owner and device!='hp' else ''
    return f'''<section class="card" style="flex:1 1 420px;min-width:0;padding:24px;display:flex;flex-direction:column;gap:16px">
<div style="display:flex;gap:12px;align-items:flex-start"><div style="flex:1;display:flex;flex-direction:column;gap:8px"><div style="display:flex;gap:8px"><span class="badge ok">SOP</span><span class="badge neu">Stok</span></div><h2 style="font-size:22px;line-height:1.3">Menerima barang dari pemasok</h2><span class="small muted">Ditulis Pemilik toko. Diubah 3 Des 2026.</span></div>{ub}</div>
<div class="hr"></div>
<p style="margin:0;line-height:1.6">Dipakai setiap kali barang datang dari pemasok, supaya sisa stok di SMITH sama dengan barang di rak.</p>
<div style="display:flex;flex-direction:column;gap:12px">{ol}</div>
<div class="note">{I("link")}<span>Terkait layar: <b>Barang masuk</b>, <b>Retur dan penyesuaian</b>. Tombol <b>Lihat panduan</b> di layar itu membuka catatan ini.</span></div>
</section>'''
SUB='SOP dan tanya jawab toko. Pemilik menulis, pekerja bisa membaca dan mencari.'
def layar(device, owner=True):
    role='pemilik' if owner else 'pekerja'
    acts=f'<span class="btn bp">{I("plus","bold")}Tulis catatan</span>' if owner else ''
    if device=='hp':
        add=f'<span class="btn bp" style="width:100%">{I("plus","bold")}Tulis catatan</span>' if owner else ''
        body=f'<div class="stack">{tools(device)}{add}<div class="stack" style="gap:10px">{items(False)}</div></div>'
        return shell('hp',role,'catatan','Catatan toko',SUB if owner else 'SOP dan tanya jawab dari pemilik toko.',body)
    lw='360px' if device=='laptop' else '300px'
    body=f'<div class="stack">{tools(device)}<div class="row" style="align-items:flex-start"><div style="flex:0 0 {lw};display:flex;flex-direction:column;gap:10px">{items()}</div>{baca(device,owner)}</div></div>'
    return shell(device,role,'catatan','Catatan toko',SUB,body,acts)
def baca_hp(owner=True):
    bottom=f'<div class="bottom"><span class="btn bs" style="flex:1">{I("pencil-simple")}Ubah catatan</span></div>' if owner else ''
    return shell('hp','pemilik' if owner else 'pekerja','catatan','Catatan','',baca('hp',owner),back='Catatan toko',bottom=bottom)
def tulis():
    seg='<div class="seg" style="background:#F3F5F1;align-self:flex-start"><span class="on">SOP (langkah kerja)</span><span>Tanya jawab</span></div>'
    body=f'''<section class="card" style="max-width:760px;padding:24px;display:flex;flex-direction:column;gap:18px">
<div class="lab">Jenis{seg}</div>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px"><label class="lab">Kategori<div class="inp">Stok<span style="flex:1"></span>{I("caret-down","bold",16)}</div><span class="hint">Pilih atau ketik kategori baru.</span></label><label class="lab">Terkait layar <span class="hint" style="display:inline">(boleh kosong)</span><div class="inp">Barang masuk<span style="flex:1"></span>{I("caret-down","bold",16)}</div><span class="hint">Catatan muncul sebagai panduan di layar itu.</span></label></div>
<label class="lab">Judul<div class="inp">Menerima barang dari pemasok</div></label>
<label class="lab">Isi<div class="inp ta" style="min-height:180px;display:block">1. Cocokkan nama pemasok dan barang di nota dengan barang yang datang.<br>2. Hitung jumlah per satuan beli (karton, dus, karung). Pisahkan barang yang rusak atau bocor.<br>3. Buka Barang masuk, salin isi nota. Stok bertambah otomatis dalam satuan jual.<br>4. Barang rusak jangan ikut dicatat masuk ...</div><span class="hint">Tulis satu langkah per baris. Pekerja membaca catatan ini dari HP.</span></label>
<div style="display:flex;gap:10px;justify-content:flex-end"><span class="btn bs">Batal</span><span class="btn bp">Simpan catatan</span></div></section>'''
    return shell('laptop','pemilik','catatan','Tulis catatan','Catatan langsung bisa dibaca semua pekerja toko ini.',body,back='Catatan toko')
def boards():
    return [('CatatanLaptop',layar('laptop'),1280,800,True),('CatatanTablet',layar('tablet'),1024,768,True),
            ('CatatanHP',layar('hp'),390,844,True),('CatatanPekerjaHP',layar('hp',False),390,844,True),
            ('CatatanBacaHP',baca_hp(),390,844,True),('CatatanTulisLaptop',tulis(),1280,800,True)]
