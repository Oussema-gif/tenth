import {createRoot} from 'react-dom/client';
import {createInertiaApp} from '@inertiajs/react';
import {lazy,Suspense} from 'react';
import '@fontsource-variable/dm-sans';
import '@fontsource/instrument-serif/latin-400.css';
import '@fontsource/instrument-serif/latin-400-italic.css';
import '@fontsource-variable/noto-sans-arabic';
import '../css/app.css';
import '../css/scroll-motion.css';
import {Auth,Join,PublicSite} from './public';
import {Preferences} from './ui';
import type {Props} from './types';
const Portal=lazy(()=>import('./portal').then(v=>({default:v.Portal})));
function Tenth(props:Props){const path=location.pathname;const portal=/^\/(dashboard|programs|onboarding|customers|rewards|transactions|analytics|scanner|wallet|branches|notifications)(\/|$)/.test(path);const auth=['/login','/register','/demo'].includes(path);return <Preferences initial={props.platform?.default_language}><a href="#content" className="skip-link">Skip to content</a><Suspense fallback={<main className="loading">Loading…</main>}>{portal?<Portal {...props}/>:auth?<Auth {...props}/>:path.startsWith('/join/')?<Join {...props}/>:<PublicSite {...props}/>}</Suspense></Preferences>}
createInertiaApp({resolve:()=>Tenth,setup({el,App,props}){createRoot(el).render(<App {...props}/>)}});
if('serviceWorker' in navigator && import.meta.env.PROD){window.addEventListener('load',()=>{navigator.serviceWorker.register('/sw.js').catch(()=>{})})}
