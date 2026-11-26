# Kerangka dan komponen mockup SMITH (meniru App.src.html)
import html as H
NM='/home/claude/mock/node_modules'
A='/home/claude/mock'
def e(s): return H.escape(str(s))

CSS = '''
*{box-sizing:border-box}
html,body{margin:0}
body{font-family:'Plus Jakarta Sans',sans-serif;color:#18241C;background:#FFFFFF;font-size:15px;-webkit-font-smoothing:antialiased}
button{font-family:inherit}
.ph-duotone,.ph-bold,.ph{line-height:1}
.app{display:flex;min-height:100vh}
.side{flex-shrink:0;display:flex;flex-direction:column;background:#fff;min-height:100vh;align-self:flex-start;position:sticky;top:0}
.side.wide{width:264px;padding:24px 16px 16px}
.side.rail{width:88px;padding:24px 20px 16px;align-items:center}
.brand{display:flex;align-items:center;gap:10px;padding:0 2px}
.brand img{width:36px;height:36px}
.brand b{font-size:18px;font-weight:800;letter-spacing:.06em;color:#23472F;flex:1}
.ib{width:34px;height:34px;border:1px solid #E6E9E4;border-radius:10px;background:#fff;color:#5C6760;display:flex;align-items:center;justify-content:center;font-size:16px}
.nav{flex:1;display:flex;flex-direction:column;gap:2px;padding-top:16px}
.grp{padding:12px 12px 6px;font-size:14px;font-weight:600;color:#5C6760}
.grp:first-child{padding-top:0}
.ni{position:relative;display:flex;align-items:center;gap:12px;width:100%;min-height:42px;padding:0 12px;border-radius:12px;font-size:15px;white-space:nowrap;color:#3E4A43;font-weight:500}
.ni i{font-size:22px}
.ni.on{background:#E7F0E8;color:#23472F;font-weight:700}
.ni.on.mk::before{content:'';position:absolute;left:-16px;top:8px;bottom:8px;width:4px;background:#2F6B45;border-radius:0 4px 4px 0}
.ni .nb{margin-left:auto;min-width:24px;height:24px;border-radius:999px;background:#FDF1DC;color:#8A5300;font-size:13px;font-weight:800;display:flex;align-items:center;justify-content:center;padding:0 7px}
.rail .nav{align-items:center;gap:6px}
.ri{position:relative;width:48px;height:46px;border-radius:12px;display:flex;align-items:center;justify-content:center;color:#3E4A43;font-size:22px}
.ri.on{background:#E7F0E8;color:#23472F}
.ri .rb{position:absolute;top:2px;right:2px;min-width:18px;height:18px;border-radius:999px;background:#F2B63F;color:#18241C;font-size:11px;font-weight:800;display:flex;align-items:center;justify-content:center;padding:0 4px}
.rsep{width:48px;height:1px;background:#E6E9E4;margin:10px 0}
.promo{flex-shrink:0;margin-top:12px;border-radius:18px;background:#2F6B45;color:#fff;padding:14px;display:flex;flex-direction:column;gap:8px}
.promo .t{display:flex;align-items:center;gap:10px;font-size:16px;font-weight:700}
.promo .t span.l{width:34px;height:34px;padding:3px;border-radius:10px;background:#FCF5E9;display:block}
.promo .t img{width:100%;height:100%}
.promo p{margin:0;font-size:14px;color:#DCEADF;line-height:1.45}
.promo .b{height:38px;border-radius:12px;background:#fff;color:#23472F;font-weight:700;display:flex;align-items:center;justify-content:center}
.main{flex:1;min-width:0;display:flex;flex-direction:column}
.top{display:flex;align-items:center;gap:12px;background:#fff;flex-shrink:0}
.top.w{height:76px;padding:0 24px 0 8px}
.top.h{height:64px;padding:0 12px}
.search{flex:1 1 420px;max-width:420px;display:flex;align-items:center;gap:10px;height:46px;border-radius:14px;padding:0 8px 0 14px;background:#F3F5F1;color:#5C6760}
.search .s{flex:1;font-size:15px;white-space:nowrap;overflow:hidden}
.kbd{border:1px solid #DDE2DC;border-radius:8px;background:#fff;padding:3px 8px;font-size:13px;font-weight:700;color:#3E4A43}
.tb{width:44px;height:44px;border:1px solid #E6E9E4;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:20px;color:#18241C;position:relative;background:#fff;flex-shrink:0}
.tb.sq{border-radius:12px}
.dot{position:absolute;top:9px;right:10px;width:9px;height:9px;border-radius:50%;background:#F2B63F;border:2px solid #fff}
.av{width:42px;height:42px;border-radius:50%;background:#FBE3A6;color:#23472F;font-weight:800;font-size:16px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.who{display:flex;align-items:center;gap:10px}
.who b{display:block;font-size:15px}
.who small{display:block;font-size:14px;color:#5C6760}
.panel{flex:1;background:#F3F5F1}
.panel.w{margin:0 16px 16px 0;border-radius:24px;padding:28px 32px 40px}
.panel.t{margin:0 16px 16px 0;border-radius:24px;padding:24px 24px 36px}
.panel.h{padding:20px 16px 28px}
.head{display:flex;align-items:flex-start;gap:16px;margin-bottom:24px}
.head .tt{flex:1;min-width:0}
.h .head{margin-bottom:20px}
h1{margin:0;font-size:28px;font-weight:700;letter-spacing:-.02em;line-height:1.25}
.h h1{font-size:24px}
.sub{margin:4px 0 0;color:#5C6760;font-size:15px;line-height:1.5}
.back{display:inline-flex;align-items:center;gap:6px;color:#2F6B45;font-weight:700;font-size:15px;margin-bottom:8px}
.acts{display:flex;gap:10px;flex-shrink:0}
.card{background:#fff;border-radius:20px;padding:20px}
.stack{display:flex;flex-direction:column;gap:20px}
.h .stack{gap:12px}
.row{display:flex;flex-wrap:wrap;gap:20px;align-items:stretch}
.h .row{gap:12px}
.tile{width:42px;height:42px;flex-shrink:0;border:1px solid #E6E9E4;border-radius:12px;color:#2F6B45;display:flex;align-items:center;justify-content:center;font-size:20px}
.gt{flex-shrink:0;border-radius:12px;background:#FCF5E9;display:flex;align-items:center;justify-content:center}
.ch{display:flex;align-items:center;gap:12px}
h2{margin:0;font-size:17px;font-weight:700}
.btn{height:46px;padding:0 18px;border:0;border-radius:12px;font-size:15px;font-weight:700;display:inline-flex;align-items:center;justify-content:center;gap:8px;white-space:nowrap}
.btn i{font-size:20px}
.bp{background:#2F6B45;color:#fff}
.bd{background:#23472F;color:#fff;border-radius:14px}
.bs{background:#fff;color:#18241C;border:1px solid #DDE2DC}
.bw{background:#fff;color:#18241C}
.bt{min-height:38px;padding:0 10px;border-radius:10px;color:#2F6B45;font-size:15px;font-weight:700;display:inline-flex;align-items:center;gap:6px;white-space:nowrap}
.bdanger{background:#fff;color:#B3261E;border:1px solid #DDE2DC}
.badge{display:inline-flex;align-items:center;gap:6px;padding:3px 10px;border-radius:999px;font-size:14px;font-weight:700;line-height:20px;white-space:nowrap}
.badge.d::before{content:'';width:6px;height:6px;border-radius:50%;background:currentColor}
.ok{background:#E7F0E8;color:#23472F}.warn{background:#FDF1DC;color:#8A5300}.bad{background:#FBEAE8;color:#B3261E}.neu{background:#F3F5F1;color:#3E4A43}.neu2{background:#EEF0EC;color:#3E4A43}
.seg{display:inline-flex;gap:4px;padding:4px;border-radius:12px;background:#F3F5F1;max-width:100%;overflow:hidden}
.seg span{height:38px;padding:0 14px;border-radius:9px;display:inline-flex;align-items:center;gap:6px;font-size:15px;font-weight:600;color:#3E4A43;white-space:nowrap}
.seg span.on{background:#fff;color:#18241C;font-weight:700;box-shadow:0 1px 2px rgba(24,36,28,.12)}
.seg.w{background:#fff}.seg.w span.on{background:#E7F0E8;color:#23472F;box-shadow:none}
.seg span em{font-style:normal;font-weight:700;color:#5C6760}
.seg span.on em{color:#2F6B45}
.chips{display:flex;gap:8px;overflow:hidden}
.chip{height:40px;padding:0 16px;border:1px solid #DDE2DC;border-radius:12px;background:#fff;display:inline-flex;align-items:center;font-size:15px;font-weight:600;white-space:nowrap;flex-shrink:0}
.chip.on{background:#2F6B45;border-color:#2F6B45;color:#fff;font-weight:700}
table{width:100%;border-collapse:separate;border-spacing:0}
th{text-align:left;padding:11px 16px;font-size:14px;font-weight:600;color:#5C6760;background:#F3F5F1;white-space:nowrap}
th:first-child{border-radius:12px 0 0 12px}th:last-child{border-radius:0 12px 12px 0}
th.r,td.r{text-align:right}
td{padding:14px 16px;border-bottom:1px solid #EEF0EC;vertical-align:middle;font-size:15px}
tr:last-child td{border-bottom:0}
td.r{white-space:nowrap}
.muted{color:#5C6760}
.small{font-size:14px}
.inp{height:46px;width:100%;border:1px solid #8C968F;border-radius:12px;padding:0 14px;font-size:15px;font-weight:500;color:#18241C;background:#fff;display:flex;align-items:center;gap:10px}
.inp.phd{color:#5C6760;font-weight:400}
.ta{min-height:120px;height:auto;align-items:flex-start;padding:12px 14px;line-height:1.55}
.lab{display:flex;flex-direction:column;gap:6px;font-size:15px;font-weight:600}
.hint{font-size:14px;color:#5C6760;font-weight:400}
.note{display:flex;gap:10px;align-items:flex-start;padding:12px 14px;border-radius:14px;background:#F3F5F1;color:#3E4A43;font-size:14px;line-height:1.5}
.note i{font-size:20px;color:#2F6B45;flex-shrink:0}
.note.y{background:#FDF1DC;color:#5A3A00}.note.y i{color:#8A5300}
.note.r{background:#FBEAE8;color:#7A1A14}.note.r i{color:#B3261E}
.hr{height:1px;background:#EEF0EC}
.bar{height:8px;border-radius:99px;background:#E6E9E4;overflow:hidden}
.bar span{display:block;height:100%;border-radius:99px}
.num{font-variant-numeric:tabular-nums}
.bottom{position:relative;background:#fff;border-top:1px solid #E6E9E4;padding:12px 16px;display:flex;align-items:center;gap:12px}
'''

def head(title, extra=''):
    css_links=''.join(f'<link rel="stylesheet" href="file://{NM}/{p}">' for p in [
        '@fontsource/plus-jakarta-sans/400.css','@fontsource/plus-jakarta-sans/500.css','@fontsource/plus-jakarta-sans/600.css',
        '@fontsource/plus-jakarta-sans/700.css','@fontsource/plus-jakarta-sans/800.css',
        '@phosphor-icons/web/src/duotone/style.css','@phosphor-icons/web/src/bold/style.css','@phosphor-icons/web/src/regular/style.css'])
    return f'<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>{e(title)}</title>{css_links}<style>{CSS}{extra}</style></head>'

def I(n,s='duotone',size=None,col=None):
    st=[]
    if size: st.append(f'font-size:{size}px')
    if col: st.append(f'color:{col}')
    sty=f' style="{";".join(st)}"' if st else ''
    cls={'duotone':'ph-duotone','bold':'ph-bold','regular':'ph'}[s]
    return f'<i class="{cls} ph-{n}"{sty}></i>'

def G(name,size=28,box=48):
    return f'<span class="gt" style="width:{box}px;height:{box}px"><img src="file://{A}/barang-{name}.svg" width="{size}" height="{size}" alt=""></span>'

NAVDEF={
 'beranda':('Beranda','squares-four'),'jual':('Catat jual','receipt'),'pesanan':('Pesanan online','shopping-bag'),
 'stok':('Sisa stok','package'),'masuk':('Barang masuk','tray-arrow-down'),'pesan':('Pesan ke pemasok','chat-circle-text'),
 'rekap':('Rekap harian','chart-bar'),'barang':('Data barang','tag'),'catatan':('Catatan toko','book-open-text'),
 'penyesuaian':('Retur dan penyesuaian','arrow-counter-clockwise'),'pemasok':('Pemasok','truck'),'pengaturan':('Pengaturan','gear-six')}
OWNER_MAIN=['beranda','jual','pesanan','stok','masuk','pesan','rekap']
OWNER_KELOLA=['barang','catatan','penyesuaian','pemasok','pengaturan']
WORKER=['jual','pesanan','stok','catatan']
BADGE={'pesanan':'2','stok':'3'}

def navlist(role,active,laptop=True):
    o=[]
    def item(k):
        l,ic=NAVDEF[k]; on=' on' if k==active else ''
        b=f'<span class="nb">{BADGE[k]}</span>' if k in BADGE and (role=='pemilik' or k=='pesanan') else ''
        return f'<div class="ni{on}{" mk" if laptop else ""}">{I(ic,size=22)}<span>{l}</span>{b}</div>'
    if role=='pemilik':
        o.append('<div class="grp">Harian</div>'); o+= [item(k) for k in OWNER_MAIN]
        o.append('<div class="grp">Kelola toko</div>'); o+= [item(k) for k in OWNER_KELOLA]
    else:
        o+= [item(k) for k in WORKER]
    return ''.join(o)

def railitems(role,active):
    o=[]
    def it(k):
        on=' on' if k==active else ''
        b=f'<span class="rb">{BADGE[k]}</span>' if k in BADGE and (role=='pemilik' or k=='pesanan') else ''
        return f'<div class="ri{on}">{I(NAVDEF[k][1],size=22)}{b}</div>'
    if role=='pemilik':
        o+= [it(k) for k in OWNER_MAIN]; o.append('<div class="rsep"></div>'); o+= [it(k) for k in OWNER_KELOLA]
    else: o+= [it(k) for k in WORKER]
    return ''.join(o)

LOGO=f'file://{A}/logo-smith.svg'

def shell(device, role, active, title, sub, body, acts='', back=None, bottom='', extra_css='', after=''):
    owner=role=='pemilik'
    ini='P' if owner else 'K'; nm='Pemilik toko' if owner else 'kasir1'; rl='Pemilik' if owner else 'Pekerja'
    bk=f'<div class="back">{I("caret-left","bold",18)}{e(back)}</div>' if back else ''
    hd=f'<div class="head"><div class="tt">{bk}<h1>{e(title)}</h1><p class="sub">{e(sub)}</p></div>{"<div class=acts>"+acts+"</div>" if acts and device!="hp" else ""}</div>'
    if device=='laptop':
        promo=f'<div class="promo"><div class="t"><span class="l"><img src="{LOGO}"></span>Masa uji coba</div><p>Semua fitur terbuka sampai uji coba selesai.</p><div class="b">Lihat paket</div></div>' if owner else ''
        side=f'<aside class="side wide"><div class="brand"><img src="{LOGO}"><b>SMITH</b><span class="ib">{I("caret-double-left","bold",16)}</span></div><nav class="nav">{navlist(role,active)}</nav>{promo}</aside>'
        top=f'<header class="top w"><div class="search">{I("magnifying-glass","bold",18)}<span class="s">Cari barang, nota, atau pemasok</span><span class="kbd">Ctrl K</span></div><div style="flex:1"></div><span class="tb">{I("question","regular",20)}</span><span class="tb">{I("bell","regular",20)}<span class="dot"></span></span><div class="who"><span class="av">{ini}</span><span><b>{nm}</b><small>{rl}</small></span>{I("caret-down","bold",16,"#5C6760")}</div></header>'
        return head(title,extra_css)+f'<body><div class="app">{side}<div class="main">{top}<main class="panel w">{hd}{body}</main></div></div>{after}</body></html>'
    if device=='tablet':
        side=f'<aside class="side rail"><img src="{LOGO}" width="36" height="36"><nav class="nav" style="padding-top:22px">{railitems(role,active)}</nav></aside>'
        top=f'<header class="top w"><span class="tb sq">{I("list","bold",20)}</span><div class="search">{I("magnifying-glass","bold",18)}<span class="s">Cari barang, nota, atau pemasok</span></div><div style="flex:1"></div><span class="tb">{I("question","regular",20)}</span><span class="tb">{I("bell","regular",20)}<span class="dot"></span></span><span class="av">{ini}</span></header>'
        return head(title,extra_css)+f'<body><div class="app">{side}<div class="main">{top}<main class="panel t">{hd}{body}</main></div></div>{after}</body></html>'
    # hp
    top=f'<header class="top h"><span class="tb sq">{I("list","bold",20)}</span><span style="display:flex;align-items:center;gap:8px;flex:1"><img src="{LOGO}" width="32" height="32"><b style="font-size:18px;font-weight:800;letter-spacing:.06em;color:#23472F">SMITH</b></span><span class="tb">{I("bell","regular",20)}<span class="dot"></span></span><span class="av">{ini}</span></header>'
    return head(title,extra_css)+f'<body class="h"><div class="main h">{top}<main class="panel h">{hd}{body}</main>{bottom}</div>{after}</body></html>'
