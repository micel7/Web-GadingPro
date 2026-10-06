import Alpine from 'alpinejs';
import AOS from 'aos';
import 'aos/dist/aos.css';
window.Alpine=Alpine;
Alpine.data('imageUpload',()=>({previews:[],previewFiles(event){this.previews.forEach(url=>URL.revokeObjectURL(url));this.previews=Array.from(event.target.files).map(file=>URL.createObjectURL(file));}}));
Alpine.start();
const reduced=window.matchMedia('(prefers-reduced-motion: reduce)').matches;
if(!reduced){AOS.init({duration:650,offset:40,once:true});const observer=new IntersectionObserver(entries=>entries.forEach(entry=>{if(entry.isIntersecting){const el=entry.target,target=Number(el.dataset.count),start=performance.now();const tick=now=>{const ratio=Math.min((now-start)/1000,1);el.textContent=Math.round(target*(1-Math.pow(1-ratio,3)));if(ratio<1)requestAnimationFrame(tick);};requestAnimationFrame(tick);observer.unobserve(el);}}));document.querySelectorAll('[data-count]').forEach(el=>observer.observe(el));}

if ('serviceWorker' in navigator && window.isSecureContext) { window.addEventListener('load',()=>navigator.serviceWorker.register('/sw.js').catch(()=>{})); }
