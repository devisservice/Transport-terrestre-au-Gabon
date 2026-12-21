// Interactions légères de la maquette (aucune donnée réelle, aucun serveur)
document.querySelectorAll('.seat:not(.taken):not(.gap)').forEach(s=>s.addEventListener('click',()=>{
  document.querySelectorAll('.seat.sel').forEach(x=>x.classList.remove('sel'));
  s.classList.add('sel');
  const o=document.getElementById('seat-out'); if(o) o.textContent='Siège '+s.textContent;
}));
document.querySelectorAll('.pay').forEach(p=>p.addEventListener('click',()=>{
  document.querySelectorAll('.pay').forEach(x=>x.classList.remove('sel'));
  p.classList.add('sel'); const r=p.querySelector('input'); if(r) r.checked=true;
}));
const f=document.getElementById('filter');
if(f){f.addEventListener('input',()=>{const q=f.value.toLowerCase();
  document.querySelectorAll('tbody tr').forEach(tr=>{tr.style.display=tr.textContent.toLowerCase().includes(q)?'':'none';});});}
