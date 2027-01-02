// A static document in an opaque sandbox. Only a boolean crosses the boundary.
// No account data, application code, storage, navigation or network dependency.
export function sample(full: boolean) {
  return `<!doctype html>
<html lang="en"><head><meta charset="utf-8">
<meta http-equiv="Content-Security-Policy" content="default-src 'none'; base-uri 'none'; form-action 'none'; script-src 'unsafe-inline'; style-src 'unsafe-inline'">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Practice dispatch</title>
<style>
*{box-sizing:border-box}body{background:#111722;color:#f7f9ff;font:15px/1.5 system-ui;margin:0;padding:clamp(16px,3vw,32px)}
header,main,button{display:flex;justify-content:space-between;gap:12px}
header{align-items:center;margin-bottom:22px}header b{font-size:19px;letter-spacing:-.7px}
main{display:grid;grid-template-columns:1fr 1.4fr;gap:24px}
nav{display:grid;gap:8px;align-content:start}section{padding:22px;background:#192332;border-radius:18px}
button{align-items:center;min-height:52px;cursor:pointer;border:1px solid #364053;border-radius:14px;padding:12px;color:inherit;background:transparent;font:inherit;text-align:left}
button:focus-visible{outline:3px solid #fff;outline-offset:2px}
button[aria-pressed=true]{background:#2d261f;border-color:#ff873d}
small,summary{color:#c2cddd}strong{color:#ffa761}
h1{font-size:24px;margin:6px 0;letter-spacing:-.8px}p{color:#d6dce7;min-height:46px}
progress{width:100%;accent-color:#ff873d;height:8px}
#next{background:#ff873d;color:#271208;font-weight:700;justify-content:center;width:100%;border:none}
#next:disabled{background:#a4e7ce;color:#093929;cursor:default}
@media(max-width:640px){main{grid-template-columns:1fr;gap:14px}section{padding:16px}button{min-height:46px;padding:10px}header{margin-bottom:14px}header b{font-size:16px}h1{font-size:20px}}
</style></head>
<body>
<header><b>Cheetah${full ? '' : ' Lite'}</b><small id="count"></small></header>
<main><nav aria-label="Sample parcels"></nav><section>
<div aria-live="polite"><strong id="step"></strong><h1></h1><progress aria-label="Parcel progress"></progress><p></p></div>
<button id="next"></button>
</section></main>
<script>
const steps=[
${full ? "['Picking','Pick from bin A12','Confirm the parcel is ready for the dispatch desk.']," : ''}
['Ready','Assign courier','Alex is available on the north route. Assign this parcel to Alex.'],
['Assigned','Dispatch parcel','Send the parcel out on the north route.'],
['In transit','Confirm delivery','The parcel has arrived. Mark the delivery as complete.'],
['Delivered','Delivered ✓','Delivery confirmed. Choose another parcel or reset to start again.']
];
const parcels=['Garden Street','Park Avenue','River Road'];
const positions=[0,1,2], end=steps.length-1;
let current=0;
const find=s=>document.querySelector(s);
const buttons=parcels.map((name,i)=>{
 const b=document.createElement('button');
 b.onclick=()=>{current=i;render()};
 find('nav').appendChild(b);
 return b;
});
function render(){
 buttons.forEach((b,i)=>{
   const label=document.createElement('small');
   label.textContent=steps[positions[i]][0];
   b.textContent='CX-10'+(i+1);
   b.appendChild(label);
   b.setAttribute('aria-pressed',String(i===current));
 });
 const pos=positions[current], [status,action,detail]=steps[pos];
 find('#count').textContent=positions.filter(n=>n===end).length+' / 3 delivered';
 find('#step').textContent='CX-10'+(current+1)+' · '+status;
 find('h1').textContent=parcels[current];
 find('progress').max=end;
 find('progress').value=pos;
 find('p').textContent=detail;
 find('#next').textContent=action;
 find('#next').disabled=pos===end;
}
find('#next').onclick=()=>{if(positions[current]<end)positions[current]++;render()};
render();
</script></body></html>`;
}
