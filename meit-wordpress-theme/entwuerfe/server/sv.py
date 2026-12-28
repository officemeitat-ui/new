# Server zum Einbau im Netzwerkschrank, gleiche Materialien, Licht und Kamera wie das Notebook (../notebook/nb.py).
# python sv.py 1600 48 boden,netzteil,platine,ram,luefter,laufwerke,wand,deckel   (oder: alles)
import os,random
HIER=os.path.dirname(os.path.abspath(__file__))
Q=open(os.path.join(HIER,'..','notebook','nb.py'),encoding='utf-8').read()
exec(Q.split('W,D=3.16,2.2')[0])                      # Bausteine und Materialien
W,D,H=2.9,3.1,.60; F=-D/2                             # F = Vorderkante
STAHL=mat('stahl',(.40,.43,.45),.75,.45)
def rbx(part,w,d,h,x,y,z,m,ax=0,ay=0,**k):            # Quader, um seinen Mittelpunkt gekippt
    o=rb(part,w,d,h,0,0,-h/2,m,**k); 
    for v in o.data.vertices: v.co.z-=h/2
    o.location=(x,y,z); o.rotation_euler=(ax,ay,0); return o
R90=math.radians(90)
def cyl(part,r,h,x,y,z,m,n=48):                       # wie in nb.py, nur ohne bpy.ops (viel schneller bei hunderten Löchern)
    me=bpy.data.meshes.new('c'); bm=bmesh.new(); bmesh.ops.create_cone(bm,cap_ends=True,segments=n,radius1=r,radius2=r,depth=h); bm.to_mesh(me); bm.free()
    o=bpy.data.objects.new('c',me); sc.collection.objects.link(o); o.location=(x,y,z+h/2); me.materials.append(m)
    if n>16: b=o.modifiers.new('b','BEVEL'); b.width=min(.006,h/3); b.segments=2; b.limit_method='ANGLE'
    return add(part,o)
# ---- Wanne: Boden, rechte Wand, Rückkante
rb('boden',W,D,.03,0,0,0,ALU,.03,.006)
rb('boden',.03,D,H-.03,W/2-.015,0,.03,ALU,.006,.003)
for k in range(9): rb('boden',.05,.34,.003,.15+k*.09,-.2,.0305,BLK,.02,0)
for x in(-1.05,-.35,.35,1.05):
    for y in(-.45,.55,1.35): cyl('boden',.03,.05,x,y,.03,GOLD,24)
rb('boden',W-.1,.02,.10,0,F+.86,.03,ALUD,.004,0)
# ---- Linke Wand (liegt vorn, eigenes Bild)
rb('wand',.03,D,H-.03,-W/2+.015,0,.03,ALU,.006,.003)
for k in range(3): rb('wand',.012,.7,.02,-W/2-.004,-.95+k*.95,.29,ALUD,.004,.003)
for j in range(4):
    for i in range(12): 
        o=cyl('wand',.014,.004,0,0,0,BLK,12); o.rotation_euler=(0,R90,0); o.location=(-W/2-.001,.55+i*.055,.17+j*.055)
# ---- Netzteile: zwei gleiche Einschübe hinten links
for k in range(2):
    x=-1.14+k*.0; z=.05+k*.265
    rb('netzteil',.50,1.02,.235,x,1.0,z,STAHL,.015,.006)
    rb('netzteil',.46,.012,.20,x,.487,z+.018,BLK,.004,0)
    rb('netzteil',.30,.22,.0015,x,.75,z+.2352,WHT if k else BLK,.01,0)
    rb('netzteil',.30,.05,.002,x,.835,z+.2354,TRK,.006,0)
    for j in range(7): rb('netzteil',.36,.012,.0015,x,1.08+j*.045,z+.2352,BLK,.004,0)
    h=rbx('netzteil',.20,.03,.03,x-.08,1.56,z+.12,ORG,r=.012)
# ---- Hauptplatine
T=.095
rb('platine',2.05,2.02,.02,.36,.46,.075,PCB,.03,.003)
rb('platine',.62,.62,.03,.42,.35,T,SIL,.03)                                   # Prozessor mit Kühlkörper
rb('platine',.56,.56,.03,.42,.35,T+.03,CU,.02)
for k in range(17): rb('platine',.014,.56,.26,.42-.27+k*.03375,.35,T+.06,STAHL,.003,0)
for sx in(-1,1): cyl('platine',.026,.03,.42+sx*.285,.35,T+.03,GOLD,20)
BX=[-.42+k*.085 for k in range(4)]+[1.0+k*.085 for k in range(4)]             # acht Steckplätze, vier belegt
for x in BX:
    rb('platine',.035,1.02,.04,x,.35,T,BLK,.006,.002)
    for sy in(-1,1): rb('platine',.04,.05,.075,x,.35+sy*.52,T,WHT,.008,.002)
for k in range(3):                                                             # Erweiterungsplätze
    rb('platine',.05,.62,.05,.75+k*.19,1.13,T,BLK if k else TRK,.008,.002)
rb('platine',.02,.70,.24,.56,1.10,T+.02,PCB,.004,.001); rb('platine',.05,.20,.13,.585,1.05,T+.08,SIL,.01,.003)  # Netzwerkkarte
rb('platine',.20,.20,.02,.02,1.13,T,CHIP,.01,.002); rb('platine',.14,.14,.05,.02,1.13,T+.02,ALUD,.008,.002)
for x,w in[(-.40,.16),(-.18,.16)]: rb('platine',w,.18,.15,x,1.38,T,SIL,.008,.003)
random.seed(7)
for k in range(120):
    x=random.uniform(-.6,1.33); y=random.choice([random.uniform(-.5,-.24),random.uniform(.95,1.2),random.uniform(1.3,1.42)])
    if .3<x<1.3 and y>.8: continue
    rb('platine',random.choice([.02,.03,.045]),random.choice([.018,.026,.036]),.012,x,y,T,random.choice([CHIP,CHIP,GOLD,SIL]),.003,0)
for k in range(6): cyl('platine',.026,.06,-.5+k*.07,-.38,T,CHIP if k%2 else ALUD,20)
# ---- Arbeitsspeicher: vier Riegel
for i in(0,2,4,6):
    x=BX[i]; rb('ram',.014,.95,.20,x,.35,T+.035,PCB,.004,.001)
    for j in range(9):
        if j!=4: rb('ram',.022,.075,.11,x,.35-.40+j*.1,T+.085,CHIP,.004,.001)
    rb('ram',.0235,.95,.018,x,.35,T+.217,TRK,.004,.001)
# ---- Lüfterwand: vier Lüfter quer
for k in range(4):
    x=-1.02+k*.68; y=F+1.02
    r=rbx('luefter',.62,.50,.20,x,y,.32,BLK,ax=R90,r=.05)
    def scheibe(rad,dick,vor,m,n=56):
        o=cyl('luefter',rad,dick,0,0,0,m,n); o.rotation_euler=(R90,0,0); o.location=(x,y-.10-vor,.32); return o
    scheibe(.232,.004,.001,ALUD); scheibe(.222,.006,.002,GLASS)
    for b_ in range(9):
        a=2*math.pi*b_/9; o=rb('luefter',.135,.05,.006,0,0,0,CHIP,.012,0); o.location=(x+.135*math.cos(a),y-.108,.32+.135*math.sin(a)); o.rotation_euler=(R90,-a-.5,0)
    scheibe(.075,.012,.008,ALUD); scheibe(.038,.004,.016,TRK)
    rb('luefter',.16,.05,.03,x,y,.57,ORG,.012,.004)
# ---- Laufwerke: acht Einschübe, zwei Reihen
for r_ in range(2):
    for c in range(4):
        x=-1.05+c*.665; z=.045+r_*.275; w=.645
        rb('laufwerke',w-.06,.72,.21,x,F+.42,z+.02,SIL,.01,.004)
        rb('laufwerke',w-.2,.36,.0015,x,F+.46,z+.2305,WHT,.01,0); rb('laufwerke',w-.2,.05,.002,x,F+.60,z+.2306,TRK,.004,0)
        for j,l in enumerate((.30,.22,.26)): rb('laufwerke',l,.018,.002,x-.18+l/2,F+.50-j*.06,z+.2306,STAHL,.004,0)
        rb('laufwerke',w,.05,.262,x,F+.025,z,BLK,.006,.004)
        for j in range(5):
            for i in range(11):
                o=cyl('laufwerke',.0125,.004,0,0,0,ALUD,6); o.rotation_euler=(R90,0,0); o.location=(x-.22+i*.0355,F-.001,z+.05+j*.0405)
        rb('laufwerke',.075,.022,.20,x+w/2-.075,F-.008,z+.031,STAHL,.008,.004)
        rb('laufwerke',.075,.008,.03,x+w/2-.075,F-.018,z+.175,ORG,.004,.002)
        o=cyl('laufwerke',.012,.006,0,0,0,TRK,16); o.rotation_euler=(R90,0,0); o.location=(x-w/2+.045,F-.002,z+.225)
rb('laufwerke',W-.075,.012,H-.05,0,F+.056,.045,BLK,.004,.001)                # dunkler Rahmen hinter den Einschüben
rb('laufwerke',.14,.05,H-.05,W/2-.115,F+.025,.045,ALUD,.006,.004)              # Bedienstreifen mit Einschalter
o=cyl('laufwerke',.032,.012,0,0,0,TRK,32); o.rotation_euler=(R90,0,0); o.location=(W/2-.115,F-.004,.50)
for k in range(2): rb('laufwerke',.06,.01,.028,W/2-.115,F-.002,.33-k*.07,BLK,.004,.001)
# ---- Deckel
rb('deckel',W,D,.028,0,0,H,ALU,.03,.007)
rb('deckel',W-.5,.012,.002,0,F+.80,H+.0275,ALUD,.004,0)
for j in range(5):
    for i in range(30): cyl('deckel',.017,.0015,-1.05+i*.0725,F+.95+j*.07,H+.0275,BLK,10)
rb('deckel',.44,.20,.004,0,.35,H+.0265,ALUD,.03,.002); rb('deckel',.36,.09,.02,0,.35,H+.028,BLK,.02,.006); rb('deckel',.08,.09,.022,.13,.35,H+.028,ORG,.012,.005)
for sx in(-1,1):
    for y in(-1.4,1.4): cyl('deckel',.03,.004,sx*1.33,y,H+.0275,ALUD,20)
# ---- Licht und Kamera wie beim Notebook, nur auf die Mitte des Servers gerichtet
exec('# ---- Licht'+Q.split('# ---- Licht')[1].replace('Vector((0,.25,.72))','Vector((0,0,.30))'))
