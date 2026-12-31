# Schneidet die gerenderten Teile zu: python bild.py <Ordner mit r_*.png>  →  sv-*.webp und masse.json (Tonwerte wie beim Notebook)
from PIL import Image,ImageEnhance
import json,os,sys
hier=os.path.dirname(os.path.abspath(__file__)); m={}
lut=[int(255*min(1,max(0,(v/255)*.9+ .22*((v/255)-.38)*(1-v/255)*2 +.06*(v/255)))) for v in range(256)]
for k in ['boden','netzteil','platine','ram','luefter','laufwerke','wand','deckel']:
    i=Image.open(os.path.join(sys.argv[1],f'r_{k}.png')).convert('RGBA'); W=i.width
    b=i.getchannel('A').point(lambda v:255 if v>6 else 0).getbbox(); b=(b[0]-2,b[1]-2,b[2]+2,b[3]+2)
    c=i.crop(b); a=c.getchannel('A'); r=ImageEnhance.Color(c.convert('RGB').point(lut*3)).enhance(1.12); r.putalpha(a)
    p=os.path.join(hier,f'sv-{k}.webp'); r.save(p,quality=82,method=6,alpha_quality=90); w,h=c.size
    m[k]=dict(r=[round(b[0]/W,5),round(b[1]/W,5),round(w/W,5),round(h/w,5)],px=[w,h]); print(k,m[k],os.path.getsize(p))
json.dump(m,open(os.path.join(hier,'masse.json'),'w'),indent=1)
