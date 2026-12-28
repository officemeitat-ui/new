import bpy,bmesh,math,sys
from mathutils import Vector
args=sys.argv[sys.argv.index('--')+1:] if '--' in sys.argv else sys.argv[1:]
RES=int(args[0]); SPP=int(args[1]); ONLY=args[2].split(',')
bpy.ops.wm.read_factory_settings(use_empty=True)
sc=bpy.context.scene
def mat(n,c,metal=0,rough=.5,emit=None,alpha=None):
    m=bpy.data.materials.new(n); m.use_nodes=True; b=m.node_tree.nodes['Principled BSDF']
    b.inputs['Base Color'].default_value=(*c,1); b.inputs['Metallic'].default_value=metal; b.inputs['Roughness'].default_value=rough
    return m
ALU=mat('alu',(.20,.225,.24),.7,.5); ALUD=mat('alud',(.30,.33,.35),.8,.42)
BLK=mat('blk',(.012,.014,.016),0,.45); KEY=mat('key',(.022,.025,.028),0,.55); GLASS=mat('glass',(.004,.005,.006),0,.12)
PCB=mat('pcb',(.003,.035,.04),.1,.4); CHIP=mat('chip',(.015,.015,.017),0,.35); GOLD=mat('gold',(.85,.55,.18),1,.3)
CU=mat('cu',(.80,.36,.17),1,.28); ORG=mat('org',(.95,.27,.02),0,.45); TRK=mat('trk',(.0,.36,.38),0,.4); WHT=mat('wht',(.8,.82,.82),0,.5)
BAT=mat('bat',(.03,.034,.038),0,.6); PAD=mat('pad',(.25,.28,.295),.6,.42); SIL=mat('sil',(.75,.76,.77),1,.3)
def tex(n,p,strength):
    m=bpy.data.materials.new(n); m.use_nodes=True; t=m.node_tree; b=t.nodes['Principled BSDF']
    i=t.nodes.new('ShaderNodeTexImage'); i.image=bpy.data.images.load(p)
    b.inputs['Base Color'].default_value=(0,0,0,1); b.inputs['Roughness'].default_value=.25
    t.links.new(i.outputs[0],b.inputs['Emission Color']); b.inputs['Emission Strength'].default_value=strength
    return m
parts={}
def add(part,o): parts.setdefault(part,[]).append(o); return o
def poly(w,d,r,n=10):
    P=[]
    for cx,cy,a0 in [(w/2-r,d/2-r,0),(-w/2+r,d/2-r,90),(-w/2+r,-d/2+r,180),(w/2-r,-d/2+r,270)]:
        for k in range(n+1):
            a=math.radians(a0+90*k/n); P.append((cx+r*math.cos(a),cy+r*math.sin(a)))
    return P
def rb(part,w,d,h,x,y,z,m,r=.03,bev=.006,seg=3,n=8):
    """abgerundeter Quader, z = Unterkante"""
    me=bpy.data.meshes.new('m'); bm=bmesh.new()
    f=bm.faces.new([bm.verts.new((px,py,0)) for px,py in poly(w,d,min(r,w/2-.0005,d/2-.0005),n)])
    e=bmesh.ops.extrude_face_region(bm,geom=[f]); bmesh.ops.translate(bm,vec=(0,0,h),verts=[v for v in e['geom'] if isinstance(v,bmesh.types.BMVert)])
    bmesh.ops.recalc_face_normals(bm,faces=bm.faces); bm.to_mesh(me); bm.free()
    o=bpy.data.objects.new('o',me); sc.collection.objects.link(o); o.location=(x,y,z); me.materials.append(m)
    if bev:
        b=o.modifiers.new('b','BEVEL'); b.width=min(bev,h/2.2); b.segments=seg; b.limit_method='ANGLE'; b.angle_limit=math.radians(40)
    for p in me.polygons: p.use_smooth=len(p.vertices)==4
    return add(part,o)
def cyl(part,r,h,x,y,z,m,n=48):
    bpy.ops.mesh.primitive_cylinder_add(radius=r,depth=h,location=(x,y,z+h/2),vertices=n); o=bpy.context.object; o.data.materials.append(m)
    b=o.modifiers.new('b','BEVEL'); b.width=min(.006,h/3); b.segments=2; b.limit_method='ANGLE'; return add(part,o)
def cut(o,w,d,h,x,y,z,r):
    c=rb('cut',w,d,h,x,y,z,ALU,r,0); c.hide_render=True; c.hide_viewport=True
    k=o.modifiers.new('c','BOOLEAN'); k.object=c; k.operation='DIFFERENCE'; k.solver='EXACT'
    while o.modifiers[0].name!='c': o.modifiers.move(len(o.modifiers)-1,0)
def txt(part,s,size,x,y,z,m,al='CENTER',rot=0):
    c=bpy.data.curves.new('t','FONT'); c.body=s; c.size=size; c.align_x=al; c.align_y='CENTER'; c.extrude=.0004
    o=bpy.data.objects.new('t',c); sc.collection.objects.link(o); o.location=(x,y,z); o.rotation_euler[2]=rot; c.materials.append(m); return add(part,o)
W,D=3.16,2.2
# ---- Boden
t=rb('boden',W,D,.10,0,0,0,ALU,.13,.014); cut(t,W-.09,D-.09,.2,0,0,.025,.09)
for sx in(-1,1):
    rb('boden',.24,.72,.035,sx*1.36,-.62,.025,BLK,.03); 
    for k in range(9): rb('boden',.16,.012,.004,sx*1.36,-.9+k*.07,.06,ALUD,.005,0)
for x,y in[(-1.45,-.98),(1.45,-.98),(-1.45,.98),(1.45,.98),(0,.98),(0,-.0),(-.75,.98),(.75,.98)]: cyl('boden',.032,.05,x,y,.025,GOLD); cyl('boden',.016,.052,x,y,.025,BLK)
for k in range(22): rb('boden',.035,.3,.004,-.42+k*.04,.62,.026,BLK,.01,0)
for k in range(5): rb('boden',2.4,.012,.012,0,-.88+k*.17,.025,ALUD,.004,0)
# ---- Akku
for k in range(4): rb('akku',.575,.80,.048,-.9+k*.6,-.58,.03,BAT,.035,.012)
rb('akku',2.42,.06,.03,0,-.15,.034,BLK,.01); rb('akku',.34,.07,.02,.0,-.10,.034,WHT,.008)
rb('akku',2.36,.045,.0015,0,-.93,.0782,ORG,.004,0)
txt('akku','Li-Ion',.15,-1.12,-.52,.0785,WHT,'LEFT'); txt('akku','11,4 V   57 Wh',.06,-1.12,-.66,.0785,WHT,'LEFT')
for k in range(3): rb('akku',.5,.014,.001,.3+.6*0,-.45-k*.05,.0783,ALUD,.003,0)
rb('akku',.3,.3,.001,.9,-.56,.0783,ALUD,.02,0); txt('akku','+  −',.13,.9,-.56,.0795,WHT)
# ---- Hauptplatine
p=rb('platine',2.75,.80,.018,0,.54,.035,PCB,.04,.003)
T=.053
def fan(x):
    cyl('platine',.33,.045,x,.56,T-.018,ALUD); cyl('platine',.285,.05,x,.56,T-.018,BLK)
    for k in range(27):
        o=rb('platine',.16,.012,.01,0,0,T+.028,CHIP,.004,0); a=2*math.pi*k/27; o.location=(x+.185*math.cos(a),.56+.185*math.sin(a),T+.028); o.rotation_euler[2]=a+.55
    cyl('platine',.085,.014,x,.56,T+.03,ALUD); cyl('platine',.045,.003,x,.56,T+.044,TRK)
fan(-1.02); 
rb('platine',.5,.09,.05,-1.02,.905,T-.012,ALUD,.01)
rb('platine',.40,.36,.02,-.32,.56,T,SIL,.02); rb('platine',.30,.26,.012,-.32,.56,T+.02,CU,.015)
for dy in(.045,-.045): rb('platine',.95,.06,.02,-.62,.60+dy+.12,T+.03,CU,.03,.009)
for x,y in[(-.48,.42),(-.16,.42),(-.48,.70),(-.16,.70)]: cyl('platine',.022,.012,x,y,T+.02,GOLD,20)
# RAM
for k in range(2):
    y=.74-k*.27; rb('platine',.86,.045,.03,.45,y+.10,T,BLK,.008); rb('platine',.82,.17,.012,.45,y,T+.016,PCB,.008,.002)
    for j in range(8): rb('platine',.075,.10,.01,.45-.34+j*.097,y+.004,T+.028,CHIP,.006,.002)
import random; random.seed(4)
for k in range(95):
    x=random.uniform(-.05,1.32); y=random.uniform(.17,.30) if k%3 else random.uniform(.88,.92)
    rb('platine',random.choice([.02,.03,.045]),random.choice([.015,.022,.03]),.01,x,y,T,random.choice([CHIP,CHIP,GOLD,SIL]),.003,0)
for x,w in[(1.12,.16),(1.12,.12)]: rb('platine',w,w,.014,1.12,.82 if w==.16 else .60,T,CHIP,.008,.002)
rb('platine',.20,.27,.012,1.12,.40,T+.004,TRK,.01,.002); rb('platine',.14,.15,.012,1.12,.43,T+.016,SIL,.008)
# ---- SSD (M.2 2280: 80 x 22 mm)
rb('ssd',.80,.22,.012,.45,.22,.085,PCB,.006,.002); 
for x,w in[(.20,.17),(.40,.17),(.62,.14)]: rb('ssd',w,.15,.013,x,.22,.097,CHIP,.006,.002)
rb('ssd',.035,.19,.0125,.846,.22,.0848,GOLD,.002,0)
rb('ssd',.42,.165,.0012,.31,.22,.1102,TRK,.008,0); txt('ssd','SSD',.095,.21,.222,.1116,WHT); rb('ssd',.03,.165,.0014,.50,.22,.1102,ORG,.002,0)
# ---- Tastaturdeckel
d=rb('deck',W,D,.035,0,0,.10,ALU,.13,.012); cut(d,2.74,1.0,.03,0,.30,.122,.05); cut(d,1.06,.64,.02,0,-.66,.131,.04)
rb('deck',2.735,.995,.004,0,.30,.1222,BLK,.05,0); rb('deck',1.052,.632,.003,0,-.66,.1312,PAD,.038,.001)
rows=[["Esc"]+["F%d"%i for i in range(1,13)]+["Entf"],
 list("^1234567890ß´")+["←"], ["⇥"]+list("QWERTZUIOPÜ+")+["↵"], ["⇩"]+list("ASDFGHJKLÖÄ#")+["↵"], ["⇧","<"]+list("YXCVBNM,.-")+["⇧"], ["Strg","Fn","Win","Alt","","AltGr","Strg","◂","▴▾","▸"]]
wid=[[1]*14,[1]*13+[1.45],[1.3]+[1]*12+[1.15],[1.6]+[1]*12+[.85],[1.15,1]+[1]*10+[2.3],[1.2,1,1,1,5.25,1,1,1,1,1]]
fnt=None
import os
for q in['/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf']:
    if os.path.exists(q): fnt=bpy.data.fonts.load(q)
y=.30+.5-.03; X0=-1.345; full=2.69
for ri,(r,w) in enumerate(zip(rows,wid)):
    h=.10 if ri==0 else .168; u=full/sum(w); x=X0
    for lab,ww in zip(r,w):
        kw=u*ww-.022; cx=x+u*ww/2; cy=y-h/2
        rb('deck',kw,h-.022,.020,cx,cy,.1235,KEY,.018,.005,2,4)
        if lab:
            o=txt('deck',lab,(.042 if len(lab)>1 else .062) if ri else .036,cx,cy,.1438,WHT); 
            if fnt:o.data.font=fnt
        x+=u*ww
    y-=h
for sx in(-1,1):
    for i in range(3):
        for j in range(26): cyl('deck',.006,.0012,sx*(1.42+i*.028),-.12+j*.034,.1346,BLK,8)
cyl('deck',.03,.002,1.40,-.98,.1345,TRK,20)
# ---- Bildschirm
piv=bpy.data.objects.new('piv',None); sc.collection.objects.link(piv); SH=2.06
def L(o): o.parent=piv; return o
L(rb('schirm',W,SH,.045,0,SH/2,0,ALU,.12,.012)); L(rb('schirm',W-.03,SH-.03,.004,0,SH/2,.0445,GLASS,.107,.001))
me=bpy.data.meshes.new('s'); a,b,c,e=-1.49,1.49,.13,1.98
me.from_pydata([(a,c,.0492),(b,c,.0492),(b,e,.0492),(a,e,.0492)],[],[(0,1,2,3)]); uv=me.uv_layers.new(); 
for i,u in enumerate([(0,0),(1,0),(1,1),(0,1)]): uv.data[i].uv=u
s=bpy.data.objects.new('s',me); sc.collection.objects.link(s); me.materials.append(tex('scr',os.path.abspath('screen.png'),1.0)); add('schirm',L(s))
L(cyl('schirm',.012,.001,0,2.02,.0487,TRK,20))
L(rb('schirm',2.2,.07,.07,0,.0,-.02,BLK,.02))
piv.location=(0,D/2-.03,.135); piv.rotation_euler[0]=math.radians(108)  # Fläche zeigt nach vorn
# ---- Licht
w=bpy.data.worlds.new('w'); sc.world=w; w.use_nodes=True; w.node_tree.nodes['Background'].inputs[0].default_value=(.75,.86,.9,1); w.node_tree.nodes['Background'].inputs[1].default_value=.45
def area(loc,size,power,col=(1,1,1)):
    l=bpy.data.lights.new('a','AREA'); l.size=size; l.energy=power; l.color=col; o=bpy.data.objects.new('a',l); sc.collection.objects.link(o); o.location=loc
    o.rotation_euler=(Vector((0,0,.3))-Vector(loc)).to_track_quat('-Z','Y').to_euler()
area((-5,-1,6),5,360); area((5,-1,3.5),2,150,(1,.93,.85)); area((0,5,5),6,230,(.85,.97,1))
# ---- Kamera (parallel, daher ist Anheben im Bild reines Verschieben)
EL,AZ=math.radians(31),math.radians(-27); cam=bpy.data.cameras.new('c'); cam.type='ORTHO'; cam.ortho_scale=4.6
co=bpy.data.objects.new('c',cam); sc.collection.objects.link(co); tgt=Vector((0,.25,.72)); dv=Vector((math.sin(AZ)*math.cos(EL),-math.cos(AZ)*math.cos(EL),math.sin(EL)))
co.location=tgt+dv*12; co.rotation_euler=(-dv).to_track_quat('-Z','Y').to_euler(); sc.camera=co
r=sc.render; r.engine='CYCLES'; sc.cycles.samples=SPP; sc.cycles.use_denoising=True; sc.cycles.device='CPU'; r.threads_mode='FIXED'; r.threads=4
r.film_transparent=True; r.resolution_x=RES; r.resolution_y=int(RES*.9); r.image_settings.file_format='PNG'; r.image_settings.color_mode='RGBA'
sc.view_settings.view_transform='Standard'
for on in ONLY:
    for k,os_ in parts.items():
        for o in os_: o.hide_render = k=='cut' or (on!='alles' and k!=on)
    r.filepath=os.path.abspath(('t_' if RES<1000 else 'r_')+on+'.png'); bpy.ops.render.render(write_still=True)
