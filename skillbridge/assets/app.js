document.addEventListener('DOMContentLoaded',()=>{
  const b=document.querySelector('.hamb'),n=document.querySelector('nav');
  if(b&&n)b.onclick=()=>n.classList.toggle('open');
});
