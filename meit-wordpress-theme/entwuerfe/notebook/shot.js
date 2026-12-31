// node shot.js pc|handy hell|dunkel p1,p2,...
const {chromium}=require('playwright'),fs=require('fs');
module.exports=async(ger,schema,vid)=>{const pc=ger=='pc';const b=await chromium.launch();
 const c=await b.newContext({viewport:pc?{width:1440,height:900}:{width:390,height:844},deviceScaleFactor:vid?1:pc?1:2,isMobile:!pc,hasTouch:!pc,recordVideo:vid?{dir:'vid',size:pc?{width:1440,height:900}:{width:390,height:844}}:undefined});
 await c.addInitScript(d=>{sessionStorage.setItem('meitIntro','1');if(d)localStorage.setItem('meitScheme','dark')},schema=='dunkel');
 const p=await c.newPage();p.on('pageerror',e=>console.log('JS:',e.message));
 await p.route('**/nb-*.webp',r=>r.fulfill({path:__dirname+'/'+r.request().url().split('/').pop(),contentType:'image/webp'}));
 await p.goto('http://localhost:8890/hardware-verkauf/');
 await p.addStyleTag({path:'entwurf.css'});
 await p.evaluate(h=>{const z=document.querySelector('.sz__title').closest('section');z.insertAdjacentHTML('beforebegin',h)},fs.readFileSync('fertig.html','utf8'));
 await p.waitForFunction(()=>[...document.querySelectorAll('.nbx img')].every(i=>i.complete&&i.naturalWidth));
 await p.addScriptTag({path:'entwurf.js'});await p.waitForTimeout(400);
 const m=await p.evaluate(()=>{const s=document.querySelector('.nbx');const r=s.getBoundingClientRect();return[r.top+scrollY,s.offsetHeight-innerHeight]});
 return{b,c,p,m}};
if(require.main===module)(async()=>{const[g,s,ps]=process.argv.slice(2);const{b,p,m}=await module.exports(g,s);
 for(const q of ps.split(',')){await p.evaluate(y=>scrollTo({top:y,behavior:'instant'}),m[0]+m[1]*q);await p.waitForTimeout(1700);await p.screenshot({path:`s-${g}-${s}-${q}.jpg`,type:'jpeg',quality:85});}
 console.log(await p.evaluate(()=>document.documentElement.scrollWidth-innerWidth));await b.close()})();
