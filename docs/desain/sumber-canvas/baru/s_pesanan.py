from base import *

ORD=[('PSN-7F3K','Ibu Rina','Antar','3 barang','Rp123.000','10.48','warn','Baru',True),
     ('PSN-2M9Q','Pak Dedi','Ambil di toko','2 barang','Rp38.000','10.21','warn','Baru',False)]
ITEMS=[('beras','Beras','5 kg','Rp14.000','Rp70.000'),('minyak','Minyak goreng','2 botol','Rp18.000','Rp36.000'),('gula','Gula pasir','1 bungkus','Rp17.000','Rp17.000')]

def seg(compact=False):
    it=[('Baru','2',True),('Diproses','1',False),('Siap','1',False),('Selesai','',False),('Dibatalkan','',False)]
    return '<div class="seg w" style="overflow-x:auto;align-self:flex-start">'+''.join(f'<span class="{"on" if on else ""}">{l}{" <em>"+n+"</em>" if n else ""}</span>' for l,n,on in it)+'</div>'

def olist(device, sel=True):
    o=''
    for kode,nm,cara,jml,tot,jam,cl,st,on in ORD:
        on = on and sel
        o+=f'''<div style="padding:16px;border-radius:16px;border:{"2px solid #2F6B45;background:#F4F8F4" if on else "1px solid #E6E9E4;background:#fff"};display:flex;flex-direction:column;gap:8px">
<div style="display:flex;align-items:center;gap:8px"><b style="flex:1">{nm}</b><span class="badge d {cl}">{st}</span></div>
<div class="small muted" style="display:flex;gap:14px;flex-wrap:wrap"><span>{kode}</span><span>Masuk {jam}</span></div>
<div style="display:flex;align-items:center;gap:8px"><span class="badge neu" style="font-weight:600">{I("truck" if cara=="Antar" else "storefront",size=16)}{cara}</span><span class="small muted" style="flex:1;white-space:nowrap">{jml}</span><b class="num">{tot}</b></div></div>'''
    return o

def detail(device):
    steps=[('Baru','',True),('Diproses','',False),('Siap','',False),('Selesai','',False)]
    st=''.join(f'<div style="flex:1;display:flex;flex-direction:column;gap:6px"><span style="height:6px;border-radius:99px;background:{"#2F6B45" if a else "#E6E9E4"}"></span><span class="small" style="font-weight:{700 if a else 500};color:{"#23472F" if a else "#5C6760"}">{l}{" "+t if t else ""}</span></div>' for l,t,a in steps)
    items=''.join(f'<div style="display:flex;align-items:center;gap:12px;padding:12px 0;{"border-top:1px solid #EEF0EC" if k else ""}">{G(g,24,44)}<div style="flex:1;display:flex;flex-direction:column"><b>{n}</b><span class="small muted">{q} x {h}</span></div><b class="num">{s}</b></div>' for k,(g,n,q,h,s) in enumerate(ITEMS))
    info=[('user','Pelanggan','Ibu Rina'),('phone','Nomor HP','08xx xxxx 4410'),('truck','Cara terima','Antar ke Pasar Sentral, Blok C no. 3'),('note-pencil','Catatan pelanggan','Antar sebelum jam 12, ya.')]
    inf=''.join(f'<div style="display:flex;gap:12px;align-items:flex-start">{I(ic,size=20,col="#2F6B45")}<div style="display:flex;flex-direction:column"><span class="small muted">{l}</span><span style="font-weight:600">{v}</span></div></div>' for ic,l,v in info)
    actions = '' if device=='hp' else f'<div style="display:flex;gap:10px;flex-wrap:wrap"><span class="btn bp" style="flex:1">{I("check","bold")}Proses pesanan</span><span class="btn bs">{I("whatsapp-logo")}Hubungi</span><span class="btn bdanger">Batalkan</span></div>'
    return f'''<section class="card" style="flex:1 1 420px;min-width:0;display:flex;flex-direction:column;gap:18px;padding:24px">
<div style="display:flex;align-items:flex-start;gap:12px"><div style="flex:1"><div class="small muted">Pesanan PSN-7F3K, hari ini 10.48</div><h2 style="font-size:20px;margin-top:2px">Ibu Rina</h2></div><span class="badge d warn">Baru</span></div>
<div style="display:flex;gap:8px">{st}</div>
<div style="display:grid;grid-template-columns:{"1fr" if device=="hp" else "1fr 1fr"};gap:14px">{inf}</div>
<div class="hr"></div>
<div><h2 style="font-size:16px">Barang dipesan</h2>{items}</div>
<div style="display:flex;align-items:baseline;padding-top:12px;border-top:1px solid #E6E9E4"><span style="flex:1;font-weight:600">Total, dibayar saat diterima</span><b style="font-size:24px;font-weight:800" class="num">Rp123.000</b></div>
<div class="note">{I("info")}<span>Stok belum berkurang. Saat pesanan ditandai <b>Selesai</b>, pesanan dicatat sebagai penjualan dan stok berkurang otomatis.</span></div>
{actions}</section>'''

def layar(device):
    acts=f'<span class="btn bs">{I("link")}Salin tautan toko</span>'
    sub='Pesanan pelanggan dari halaman toko. Stok berkurang saat pesanan selesai.'
    if device=='hp':
        body=f'<div class="stack">{seg()}<div class="stack" style="gap:12px">{olist(device,False)}</div><div class="note">{I("link")}<span>Halaman toko Anda: <b style="white-space:nowrap">smith.id/toko/berkah-jaya</b>. Bagikan ke pelanggan lewat WhatsApp.</span></div></div>'
        return shell('hp','pemilik','pesanan','Pesanan online',sub,body)
    lw='340px' if device=='laptop' else '300px'
    body=f'<div class="stack">{seg()}<div class="row" style="align-items:flex-start"><div style="flex:0 0 {lw};display:flex;flex-direction:column;gap:12px">{olist(device)}<div class="note">{I("link")}<span>Halaman toko: <b style="white-space:nowrap">smith.id/toko/berkah-jaya</b></span></div></div>{detail(device)}</div></div>'
    return shell(device,'pemilik','pesanan','Pesanan online',sub,body,acts)

def detail_hp():
    bottom=f'<div class="bottom" style="flex-direction:column;align-items:stretch;gap:8px"><span class="btn bp">{I("check","bold")}Proses pesanan</span><div style="display:flex;gap:8px"><span class="btn bs" style="flex:1">{I("whatsapp-logo")}Hubungi</span><span class="btn bdanger" style="flex:1">Batalkan</span></div></div>'
    return shell('hp','pemilik','pesanan','PSN-7F3K','Masuk hari ini 10.48 lewat halaman toko.',detail('hp'),back='Pesanan online',bottom=bottom)

def boards():
    return [('PesananLaptop',layar('laptop'),1280,800,True),('PesananTablet',layar('tablet'),1024,768,True),
            ('PesananHP',layar('hp'),390,844,True),('PesananDetailHP',detail_hp(),390,844,True)]
