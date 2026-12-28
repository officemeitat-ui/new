(()=>{
 const s=document.querySelector('.nbx'); if(!s) return;
 const inn=s.querySelector('.nbx__in'),g=s.querySelector('.nbx__geraet'),svg=s.querySelector('.nbx__linien:not(.hinten)'),hint=s.querySelector('.hinten'),sch=s.querySelector('.nbx__schatten');
 const li=[...s.querySelectorAll('li')], ruhig=matchMedia('(prefers-reduced-motion:reduce)');
 // je Teil: Beginn/Ende der Bewegung (Anteil am Scrollweg), Ziel x/y (Anteil der Gerätebreite), Zielgröße
 const T={schirm:[.06,.24,0,-.47,1],deck:[.26,.44,0,-.375,1],platine:[.40,.60,0,-.165,1],ssd:[.50,.66,.34,.035,1.5],akku:[.66,.82,0,.045,1],boden:[.62,.82,0,.09,1]};
 const an={schirm:.17,deck:.36,ssd:.6,akku:.77};
 const el={}; for(const k in T) el[k]=g.querySelector('[data-p="'+k+'"]');
 const e=x=>x<0?0:x>1?1:x*x*x*(x*(6*x-15)+10);
 const NS='http://www.w3.org/2000/svg', L=li.map(l=>{const q=document.createElementNS(NS,'g');q.innerHTML='<path pathLength="1"/><circle r="5"/>';(l.dataset.t=='ssd'?hint:svg).append(q);return q});
 // Ansatzpunkt der Linie im Teilbild (Anteile)
 const A={schirm:[.05,.62],deck:[.1,.47],ssd:[.04,.62],akku:[.1,.62]};
 let W,H,B,handy,ziel=0,ist=-1,lauft=false,oben;
 function mass(){ W=inn.clientWidth;H=inn.clientHeight;handy=innerWidth<900;const r=s.getBoundingClientRect();oben=r.top+scrollY;
  B=handy?Math.min(W*1.02,H*.40):Math.min(W*.64,(H-90)/1.27); g.style.width=B+'px'; ist=-1; }
 function male(p){
  const q=k=>e((p-T[k][0])/(T[k][1]-T[k][0])), a=e((p-.04)/.8);
  // Ausschnitt richtet sich nach der aktuellen Höhe des Geräts, damit nie etwas aus dem Bild fährt
  const oben_=.10+T.schirm[3]*q('schirm'), unten=.80+T.boden[3]*q('boden'), hoch=(handy?H*.52:H*.86)/((unten-oben_)*B);
  const max=handy?Math.min(W*1.1/B,1.3):Math.min(1.36,W*.7/B), z=Math.pow(Math.pow(max,-7)+Math.pow(hoch,-7),-1/7);
  const mx=handy?W/2:W*.70, my=handy?H*.465:H*.51;
  const x=mx-.525*B*z, y=my-(oben_+unten)/2*B*z;
  g.style.transform=`translate3d(${x}px,${y}px,0) scale(${z})`;
  const pos={};
  for(const k in T){const t=T[k],n=q(k);let X=t[2]*n*(handy&&k=='ssd'?.75:1)*B,Y=t[3]*n*B;const S=1+(t[4]-1)*n;
   if(k=='ssd') Y+=T.platine[3]*q('platine')*B; // fährt mit der Platine mit, gleitet dann heraus
   pos[k]=[X,Y,S];
   el[k].style.transform=`translate3d(${X}px,${Y}px,0) scale(${S})`;
   if(k!='boden'&&k!='deck'&&k!='schirm') el[k].style.visibility=p>.262?'visible':'hidden';}
  sch.style.transform=`translate3d(0,${pos.boden[1]+.03*B*a}px,0) rotate(-8deg)`; sch.style.opacity=1-.35*a;
  let j=-1; li.forEach((l,i)=>{const on=p>=an[l.dataset.t];l.classList.toggle('an',on);L[i].classList.toggle('an',on&&!handy);if(on)j=i;});
  li.forEach((l,i)=>l.classList.toggle('jetzt',i==j));
  if(!handy) li.forEach((l,i)=>{const k=l.dataset.t,b=el[k],[px,py]=A[k],[X,Y,S]=pos[k];
   const w=b._w*B,h=w*b._r, ex=x+z*(b._x*B+X+w/2+(px-.5)*w*S), ey=y+z*(b._y*B+Y+h/2+(py-.5)*h*S);
   const h3=l.firstElementChild, sx=l._sx+14, sy=l._sy; const kn=Math.max(sx+20,ex-Math.min(90,(ex-sx)*.4));
   L[i].firstChild.setAttribute('d',`M${sx} ${sy}H${kn}L${ex} ${ey}`); L[i].lastChild.setAttribute('cx',ex);L[i].lastChild.setAttribute('cy',ey);});
 }
 function texte(){const o=inn.getBoundingClientRect();li.forEach(l=>{const m=l.style.transform;l.style.transition='none';l.style.transform='none';const r=l.firstElementChild.getBoundingClientRect();l._sx=r.right-o.left;l._sy=r.top+r.height/2-o.top;l.style.transform=m;l.offsetWidth;l.style.transition='';});}
 function tick(){ziel=ruhig.matches?1:Math.min(1,Math.max(0,(scrollY-oben)/(s.offsetHeight-innerHeight)));
  if(ist<0) ist=ziel; ist+=(ziel-ist)*.14; if(Math.abs(ziel-ist)<.0004) ist=ziel; male(ist);
  if(ist!==ziel) requestAnimationFrame(tick); else lauft=false;}
 const los=()=>{if(!lauft){lauft=true;requestAnimationFrame(tick)}};
 for(const k in el){const b=el[k];[b._x,b._y,b._w,b._r]=b.dataset.r.split(',').map(Number);b.style.left=b._x*100+'%';b.style.top=b._y/.9*100+'%';b.style.width=b._w*100+'%';}
 const neu=()=>{mass();texte();los()}; addEventListener('resize',neu); addEventListener('scroll',los,{passive:true}); document.fonts.ready.then(neu); neu();
})();
