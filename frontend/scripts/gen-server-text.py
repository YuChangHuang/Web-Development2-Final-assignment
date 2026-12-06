# Usage: python3 frontend/scripts/gen-server-text.py > frontend/src/i18n/locales/en/srv.json
# Collect user-facing English strings from the PHP API so the Vue app can show them in the visitor's language.
import re,glob,json,hashlib,sys
import os
ROOT=os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', '..', 'app', 'src') + '/'
files=sorted(glob.glob(ROOT+'Services/*.php')+glob.glob(ROOT+'Controllers/Api/*.php'))
skip={'Mailer.php','StripePremiumService.php','RateLimiter.php'}
out={}
lit=r"'((?:[^'\\]|\\.)*)'"
for f in files:
    if f.split('/')[-1] in skip: continue
    s=open(f).read()
    # join 'a' . 'b' concatenations
    s=re.sub(r"'\s*\.\s*\n?\s*'","",s)
    # Short labels (part and field names, options) are user-facing too, even as one word.
    short=set()
    for m in re.finditer(r"'(?:label|part|current|target)' => "+lit,s): short.add(m.group(1))
    for m in re.finditer(r"'options' => \[([^\]]*)\]",s):
        short.update(re.findall(r"=> "+lit,m.group(1)))
    for v in short:
        if re.match(r"^[A-Z][A-Za-z ()\-,]+$",v): out['k'+hashlib.md5(v.encode()).hexdigest()[:8]]=v
    for m in re.finditer(lit,s):
        v=m.group(1).replace("\\'","'")
        if len(v)<6 or not re.match(r"^[A-Z%(]",v): continue
        if not re.search(r"[a-z]{2,} [a-z]{2,}",v) and not re.search(r"[a-z]{3,}\.$",v): continue
        if re.search(r"SELECT|INSERT|UPDATE |DELETE |WHERE|<[a-z]|https?:|Content-|\\\\|^[A-Z_]+$|::",v): continue
        # placeholders
        n=[0]
        def ph(mm):
            i=n[0]; n[0]+=1; return '{'+str(i)+'}'
        msg=re.sub(r"%(\d\$)?[-+ 0]*\d*(\.\d+)?[dsfu]",ph,v)
        if '%%' in msg: msg=msg.replace('%%','%')
        k=hashlib.md5(msg.encode()).hexdigest()[:8]
        out['k'+k]=msg
print(len(out),file=sys.stderr)
json.dump(out,sys.stdout,ensure_ascii=False,indent=1)
