import re
COLS=['size','stack','reach','stl_type','stl','ett','hta','sta','htl','bbdrop','bbh','cs','fc','wb','offset','forklen','standover','tire','tiremax','bsd']
def read(path):
    blocks=[]; cur=None
    for line in open(path):
        line=line.rstrip('\n')
        if not line: continue
        if line.startswith('## '):
            h=line[3:].split('|')
            cur={'key':h[0],'name':h[1],'cat':h[2],'mat':h[3],'src':'|'.join(h[4:-1]),'sum':float(h[-1][4:]),'rows':[]}
            blocks.append(cur)
        else:
            cur['rows'].append(dict(zip(COLS,line.split(','))))
    return blocks
def check(blocks):
    ok=True
    for b in blocks:
        s=0
        for r in b['rows']:
            for c in COLS[1:]:
                try: s+=float(r[c])
                except: pass
        if abs(s-b['sum'])>0.01: print('SUM MISMATCH',b['key'],s,b['sum']); ok=False
    return ok
if __name__=='__main__':
    import sys; b=read(sys.argv[1]); print(len(b),'blocks', 'ok' if check(b) else 'BAD')
