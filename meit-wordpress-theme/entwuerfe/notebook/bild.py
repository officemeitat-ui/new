from PIL import Image,ImageEnhance
import json,os
out=[]
for k in ['boden','akku','platine','ssd','schirm','deck']:
    i=Image.open(f'r_{k}.png').convert('RGBA'); W=i.width; b=i.getchannel('A').point(lambda v:255 if v>6 else 0).getbbox(); b=(b[0]-2,b[1]-2,b[2]+2,b[3]+2)
    c=i.crop(b); a=c.getchannel('A'); r=ImageEnhance.Contrast(c.convert('RGB')).enhance(1.0)
    lut=[int(255*min(1,max(0,(v/255)*.9+ .22*((v/255)-.38)*(1-v/255)*2 +.06*(v/255)))) for v in range(256)]
    r=r.point(lut*3); r=ImageEnhance.Color(r).enhance(1.12); r.putalpha(a); r.save(f'nb-{k}.webp',quality=82,method=6,alpha_quality=90)
    w,h=c.size; out.append(f'<img data-p="{k}" data-r="{b[0]/W:.5f},{b[1]/W:.5f},{w/W:.5f},{h/w:.5f}" src="nb-{k}.webp" width="{w}" height="{h}" alt="" decoding="async">'); print(k,w,h,os.path.getsize(f'nb-{k}.webp'))
open('fertig.html','w').write(open('entwurf.html').read().replace('BILDER','\n   '.join(out)))
