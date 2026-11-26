import sys, json, importlib, os
sys.path.insert(0,'/home/claude/mock')
mods=sys.argv[1:]
os.makedirs('/home/claude/mock/out',exist_ok=True)
jobs=[]
for m in mods:
    for name,html,w,h,full in importlib.import_module(m).boards():
        p=f'/home/claude/mock/out/{name}.html'; open(p,'w').write(html)
        jobs.append(dict(html=p,png=f'/home/claude/mock/out/{name}.png',w=w,h=h,full=full))
json.dump(jobs,open('/home/claude/mock/jobs.json','w'))
