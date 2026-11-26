from base import *

DAYS=['Sel','Rab','Kam','Jum','Sab','Min','Hari ini']
VALS=[1900000,2100000,2000000,1750000,2450000,2200000,2350000]
def rp(n): return 'Rp'+f'{n:,}'.replace(',','.')

def stats(device):
    S=[('money','Penjualan hari ini','Rp2.350.000','ok','+6%','dari kemarin'),
       ('tray-arrow-down','Barang masuk','Rp1.150.000','neu2','2 nota','dari 2 pemasok'),
       ('package','Perlu dipesan','3 barang','bad','1 habis','air mineral')]
    if device=='hp':
        rows=''.join(f'<div style="display:flex;align-items:center;gap:12px;padding:12px 0;{"border-top:1px solid #EEF0EC" if k else ""}"><span class="tile">{I(ic)}</span><span style="flex:1;display:flex;flex-direction:column"><span class="small">{l}</span><b style="font-size:20px;font-weight:800" class="num">{v}</b></span><span class="small muted">{bt} {nt if k==0 else ""}</span></div>' for k,(ic,l,v,cl,bt,nt) in enumerate(S))
        return f'<section class="card" style="padding:8px 16px">{rows}</section>'
    return '<div class="row">'+''.join(f'<section class="card" style="flex:1 1 220px;min-width:0;display:flex;flex-direction:column;gap:12px"><div class="ch"><span class="tile">{I(ic)}</span><span style="font-weight:600">{l}</span></div><div style="font-size:30px;font-weight:800;letter-spacing:-.02em" class="num">{v}</div><div style="display:flex;align-items:center;gap:8px"><span class="badge {cl}">{bt}</span><span class="small muted">{nt}</span></div></section>' for ic,l,v,cl,bt,nt in S)+'</div>'

def chart7(device):
    hpx=260 if device!='hp' else 270
    grid=''.join(f'<div style="position:absolute;left:0;right:0;bottom:{v/3e6*hpx}px;display:flex;align-items:center;gap:8px"><span class="small muted" style="width:30px;text-align:right">{l}</span><span style="flex:1;border-top:1px dashed #DDE2DC"></span></div>' for v,l in [(0,'0'),(1e6,'1 jt'),(2e6,'2 jt'),(3e6,'3 jt')])
    bars=''.join(f'<div style="flex:1;display:flex;flex-direction:column;align-items:center;justify-content:flex-end;height:100%;gap:0"><span style="width:100%;max-width:46px;height:{v/3e6*hpx}px;border-radius:4px 4px 0 0;background:{"#2F6B45" if i==6 else "#CFE0D0"}"></span></div>' for i,v in enumerate(VALS))
    labels=''.join(f'<span style="flex:1;text-align:center;font-size:13px;white-space:nowrap;{"font-weight:800;color:#18241C" if i==6 else "color:#5C6760"}">{d}</span>' for i,d in enumerate(DAYS))
    tip='<div style="position:absolute;right:0;top:-6px;background:#fff;border-radius:12px;padding:8px 12px;box-shadow:0 6px 20px rgba(24,36,28,.14)"><div class="small muted">Senin, 7 Des</div><b>Rp2.350.000</b></div>'
    title='<h2 style="flex:1;line-height:1.35">Penjualan 7 hari terakhir</h2>' if device!='hp' else '<h2 style="flex:1;line-height:1.45">Penjualan 7 hari<br>terakhir</h2>'
    return f'''<section class="card" style="flex:999 1 460px;min-width:0;display:flex;flex-direction:column;gap:16px">
<div class="ch"><span class="tile">{I("chart-bar")}</span>{title}<span class="btn neu" style="height:38px;padding:0 12px;border-radius:10px;background:#F3F5F1;font-weight:600">7 hari {I("caret-down","bold",14)}</span></div>
<div style="position:relative;height:{hpx+10}px;margin-top:14px">{grid}<div style="position:absolute;left:38px;right:0;bottom:0;top:0;display:flex;gap:{14 if device!="hp" else 8}px;align-items:flex-end">{bars}</div>{tip}</div>
<div style="display:flex;gap:{14 if device!="hp" else 8}px;padding-left:38px">{labels}</div></section>'''

def menipis(device):
    R=[('air','Air mineral','Habis','#B3261E',4,'#B3261E','Batas pesan 3 dus'),
       ('minyak','Minyak goreng','3 karton','#8A5300',60,'#F2B63F','Batas pesan 5 karton'),
       ('beras','Beras','1 karung','#8A5300',50,'#F2B63F','Batas pesan 2 karung')]
    rows=''.join(f'<div style="display:flex;gap:12px;align-items:center;padding:14px;border-radius:16px;background:#F3F5F1">{G(g,26,44)}<div style="flex:1;display:flex;flex-direction:column;gap:6px"><div style="display:flex"><b style="flex:1">{n}</b><b style="color:{c};font-size:14px">{s}</b></div><div class="bar"><span style="width:{w}%;background:{bc}"></span></div><span class="small muted">{bt}</span></div></div>' for g,n,s,c,w,bc,bt in R)
    return f'<section class="card" style="flex:1 1 340px;min-width:0;display:flex;flex-direction:column;gap:14px"><div class="ch"><span class="tile">{I("package")}</span><h2 style="flex:1">Stok menipis</h2><span class="bt">Lihat semua</span></div>{rows}<span class="btn bs" style="width:100%">{I("chat-circle-text")}Buat pesan ke pemasok</span></section>'

# --- BARU: grafik kedua ---
LAKU=[('mi','Mi instan',152),('air','Air mineral',118),('beras','Beras',97),('minyak','Minyak goreng',84),('gula','Gula pasir',61)]
def laku(device):
    mx=160
    rows=''.join(f'<div style="display:flex;align-items:center;gap:12px">{G(g,22,36)}<div style="flex:1;min-width:0;display:flex;flex-direction:column;gap:6px"><div style="display:flex;align-items:baseline"><span style="flex:1;font-weight:600">{n}</span><b class="num">{v}</b><span class="small muted" style="margin-left:4px">transaksi</span></div><div style="height:12px;border-radius:4px;background:#F3F5F1"><span style="display:block;height:100%;width:{v/mx*100:.0f}%;border-radius:4px;background:{"#2F6B45" if i==0 else "#CFE0D0"}"></span></div></div></div>' for i,(g,n,v) in enumerate(LAKU))
    return f'''<section class="card" style="flex:999 1 420px;min-width:0;display:flex;flex-direction:column;gap:18px">
<div class="ch"><span class="tile">{I("trend-up")}</span><h2 style="flex:1">Paling sering dibeli, 7 hari</h2><span class="btn" style="height:38px;padding:0 12px;border-radius:10px;background:#F3F5F1;font-weight:600">Transaksi {I("caret-down","bold",14)}</span></div>
{rows}<p class="small muted" style="margin:0">Jumlah transaksi yang memuat barang itu, 1 sampai 7 Des.</p></section>'''

def online(device):
    return f'''<section class="card" style="flex:1 1 300px;min-width:0;display:flex;flex-direction:column;gap:14px">
<div class="ch"><span class="tile">{I("shopping-bag")}</span><h2 style="flex:1">Pesanan online</h2><span class="bt">Buka</span></div>
<div style="display:flex;gap:10px">
<div style="flex:1;padding:12px;border-radius:14px;background:#FDF1DC"><div class="small" style="color:#8A5300;font-weight:700">Baru</div><b style="font-size:24px;font-weight:800">2</b></div>
<div style="flex:1;padding:12px;border-radius:14px;background:#F3F5F1"><div class="small muted" style="font-weight:600">Diproses</div><b style="font-size:24px;font-weight:800">1</b></div>
<div style="flex:1;padding:12px;border-radius:14px;background:#F3F5F1"><div class="small muted" style="font-weight:600">Siap</div><b style="font-size:24px;font-weight:800">1</b></div></div>
<div class="hr"></div>
<div style="display:flex;align-items:baseline;gap:8px"><span style="flex:1" class="muted">Penjualan online, 7 hari</span><b class="num">Rp312.000</b></div>
<div style="display:flex;align-items:baseline;gap:8px"><span style="flex:1" class="muted">Bagian dari total penjualan</span><b>2%</b></div>
</section>'''

# --- BARU: tabel analisis ---
AN=[('air','Air mineral','Minuman','168 botol','24 botol','0 botol','0 hari','bad','Pesan sekarang'),
    ('beras','Beras','Sembako','84 kg','12 kg','25 kg','2 hari','bad','Pesan sekarang'),
    ('minyak','Minyak goreng','Sembako','70 botol','10 botol','36 botol','3 hari','warn','Pesan minggu ini'),
    ('gula','Gula pasir','Sembako','63 bungkus','9 bungkus','80 bungkus','8 hari','ok','Aman'),
    ('mi','Mi instan','Makanan','210 bungkus','30 bungkus','240 bungkus','8 hari','ok','Aman')]
def analisis(device):
    hdr='<div class="ch" style="flex-wrap:wrap"><span class="tile">'+I('table')+'</span><h2 style="flex:1">Analisis stok dan penjualan, 7 hari</h2><span class="btn bs" style="height:40px">'+I('download-simple')+'Unduh</span></div>'
    if device=='hp':
        rows=''.join(f'<div style="display:flex;gap:12px;padding:14px 0;{"border-top:1px solid #EEF0EC" if k else ""}">{G(g,24,44)}<div style="flex:1;display:flex;flex-direction:column;gap:4px"><div style="display:flex;align-items:center;gap:8px"><b style="flex:1">{n}</b><span class="badge d {cl}">{sr}</span></div><span class="small muted">Terjual {t}, rata-rata {ra} per hari</span><span class="small">Sisa {s}, <b>cukup untuk {c}</b></span></div></div>' for k,(g,n,cat,t,ra,s,c,cl,sr) in enumerate(AN))
        return f'<section class="card" style="display:flex;flex-direction:column;gap:6px">{hdr}<div style="margin-top:6px">{rows}</div><div class="note">{I("info")}<span>Cukup untuk = sisa dibagi rata-rata terjual per hari. Urut dari yang paling cepat habis.</span></div></section>'
    body=''.join(f'<tr><td><span style="display:flex;align-items:center;gap:12px">{G(g,26,44)}<span style="display:flex;flex-direction:column;line-height:1.35"><b>{n}</b><span class="small muted">{cat}</span></span></span></td><td class="r num">{t}</td><td class="r num">{ra}</td><td class="r num muted">{s}</td><td class="r num"><b>{c}</b></td><td><span class="badge d {cl}">{sr}</span></td></tr>' for g,n,cat,t,ra,s,c,cl,sr in AN)
    narrow = device=='tablet'
    th=f'<tr><th>Barang</th><th class="r">Terjual</th><th class="r">Rata-rata per hari</th><th class="r">Sisa</th><th class="r">Cukup untuk</th><th>Saran</th></tr>'
    return f'<section class="card" style="display:flex;flex-direction:column;gap:16px">{hdr}<div style="overflow:hidden"><table>{th}{body}</table></div><div class="note">{I("info")}<span>Cukup untuk = sisa dibagi rata-rata terjual per hari. Urut dari yang paling cepat habis. Saran: kurang dari 3 hari, pesan sekarang; kurang dari 7 hari, pesan minggu ini.</span></div></section>'

LAST=[('10.42','Beras 2 kg, minyak goreng 1 botol','kasir1','Kasir','Rp46.000','ok','Tersimpan'),
      ('10.31','Mi instan 5 bungkus','pelayan1','Kasir','Rp17.500','ok','Tersimpan'),
      ('10.18','Air mineral 2 botol','kasir1','Kasir','Rp8.000','neu','Dibatalkan'),
      ('09.55','Pesanan PSN-4T8H: mi instan, gula pasir','kasir1','Online','Rp38.000','ok','Tersimpan')]
def terakhir(device):
    hdr=f'<div class="ch"><span class="tile">{I("receipt")}</span><h2 style="flex:1">Penjualan terakhir</h2><span class="bt">Lihat rekap</span></div>'
    if device=='hp':
        rows=''.join(f'<div style="display:flex;gap:10px;padding:12px 0;{"border-top:1px solid #EEF0EC" if k else ""}"><span class="small muted" style="width:40px;padding-top:2px">{w}</span><div style="flex:1;display:flex;flex-direction:column;gap:2px"><span style="font-weight:600">{b}</span><span class="small muted">{o}, {src.lower()}</span></div><div style="display:flex;flex-direction:column;align-items:flex-end;gap:4px"><b class="num">{t}</b><span class="badge {cl}" style="font-size:13px;padding:1px 8px">{st}</span></div></div>' for k,(w,b,o,src,t,cl,st) in enumerate(LAST))
        return f'<section class="card">{hdr}<div style="margin-top:8px">{rows}</div></section>'
    body=''.join(f'<tr><td class="muted">{w}</td><td>{b}</td><td>{o}</td><td><span class="badge {"warn" if src=="Online" else "neu"}">{src}</span></td><td class="r num"><b>{t}</b></td><td><span class="badge d {cl}">{st}</span></td></tr>' for w,b,o,src,t,cl,st in LAST)
    return f'<section class="card" style="display:flex;flex-direction:column;gap:16px">{hdr}<table><tr><th>Waktu</th><th>Barang</th><th>Dicatat oleh</th><th>Sumber</th><th class="r">Total</th><th>Status</th></tr>{body}</table></section>'

def beranda(device):
    acts=f'<span class="btn bw">{I("calendar-blank")}Senin, 7 Des 2026</span><span class="btn bd">{I("download-simple")}Unduh rekap</span>'
    body=f'<div class="stack">{stats(device)}<div class="row">{chart7(device)}{menipis(device)}</div><div class="row">{laku(device)}{online(device)}</div>{analisis(device)}{terakhir(device)}</div>'
    return shell(device,'pemilik','beranda','Selamat pagi','Ringkasan Toko Berkah Jaya hari ini.',body,acts)

def boards():
    return [('BerandaDasborLaptop',beranda('laptop'),1280,800,True),
            ('BerandaDasborTablet',beranda('tablet'),1024,768,True),
            ('BerandaDasborHP',beranda('hp'),390,844,True)]
