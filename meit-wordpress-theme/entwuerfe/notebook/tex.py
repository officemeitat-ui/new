# Texturen: Bildschirm (Höhenlinien), Tastenbeschriftung, Aufkleber
from PIL import Image, ImageDraw, ImageFont, ImageFilter
import math
F='/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf'; 
import os
if not os.path.exists(F):
    import subprocess; F=subprocess.run(['fc-match','-f','%{file}','sans'],capture_output=True,text=True).stdout
W,H=2000,1250
im=Image.new('RGB',(W,H)); px=im.load()
def f(x,y):
    v=0
    for cx,cy,s,a in [(.72,.40,.20,1),(.30,.75,.24,.8),(.08,.12,.2,.6),(.98,.95,.22,.6)]:
        v+=a*math.exp(-(((x-cx)*1.5)**2+(y-cy)**2)/(2*s*s))
    return v+.05*math.sin(6*x+3*y)
for j in range(H):
    for i in range(W):
        x,y=i/W,j/H; v=f(x,y); t=v*14; d=abs(t-round(t))
        g=math.hypot(f(x+.001,y)-v,f(x,y+.001)-v)*14*2+1e-6
        l=max(0,1-d/(g*1.5)); k=min(1,v)
        b=(int(6+18*k),int(52+92*k),int(66+92*k))
        c=(120,225,225) if round(t)!=9 else (255,150,50)
        l*=.55 if round(t)!=9 else 1
        px[i,j]=tuple(int(b[n]*(1-l)+c[n]*l) for n in range(3))
im.save('screen.png')
