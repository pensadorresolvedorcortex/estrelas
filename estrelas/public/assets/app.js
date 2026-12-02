'use strict';
try { if(localStorage.getItem('reviewos-theme')==='dark') document.body.classList.add('dark'); } catch(e) {}
document.getElementById('theme')?.addEventListener('click',()=>{document.body.classList.toggle('dark');try{localStorage.setItem('reviewos-theme',document.body.classList.contains('dark')?'dark':'light');}catch(e){}});
document.getElementById('menu')?.addEventListener('click',()=>document.body.classList.toggle('menuopen'));
