import {createContext,useContext,useEffect,useState,type PropsWithChildren,type FormEvent} from 'react';
import {ArrowRight,ArrowUpRight,Check,Globe,Moon,Sun,Monitor,Menu,X} from 'lucide-react';
import * as Dialog from '@radix-ui/react-dialog';
import {translations} from './words';
import type {Props,Platform} from './types';
import {home} from './types';
export type Locale='en'|'fr'|'ar';
const LocaleContext=createContext({locale:'en' as Locale,setLocale:(_value:Locale)=>{},t:(key:string)=>key});
export const useLocale=()=>useContext(LocaleContext);
export function Preferences({children,initial}:{children:React.ReactNode;initial?:string}){
  const [locale,setLocale]=useState<Locale>(()=>{const val=localStorage.getItem('tenth.locale')||initial;return val==='fr'||val==='ar'?val:'en'});
  useEffect(()=>{document.documentElement.lang=locale;document.documentElement.dir=locale==='ar'?'rtl':'ltr';localStorage.setItem('tenth.locale',locale)},[locale]);
  return <LocaleContext.Provider value={{locale,setLocale,t:(key)=> translations[key]?.[locale==='fr'?0:1] && locale!=='en'?translations[key][locale==='fr'?0:1]:key}}>{children}</LocaleContext.Provider>;
}
export function Appearance(){const {locale,setLocale,t}=useLocale();const [theme,setTheme]=useState(()=>localStorage.getItem('tenth.theme')||'system');
  useEffect(()=>{const pref=matchMedia('(prefers-color-scheme: dark)');const apply=()=>{document.documentElement.dataset.theme=theme==='system'?(pref.matches?'dark':'light'):theme;};apply();localStorage.setItem('tenth.theme',theme);pref.addEventListener('change',apply);return ()=>pref.removeEventListener('change',apply)},[theme]);
  const Icon=theme==='dark'?Moon:theme==='light'?Sun:Monitor;
  return <div className="appearance"><label><Globe size={15}/><select aria-label={t('Language')} value={locale} onChange={e=>setLocale(e.target.value as Locale)}><option value="en">EN</option><option value="fr">FR</option><option value="ar">عربي</option></select></label><button aria-label={t('Theme')+' · '+theme} title={t('Theme')+' · '+theme} onClick={()=>setTheme(theme==='system'?'light':theme==='light'?'dark':'system')}><Icon size={16}/></button></div>;
}
export function Logo({platform}:{platform?:Platform|null}){const name=platform?.app_name||platform?.name||'Tenth';return <a className="wordmark" href="/" aria-label={name}>{platform?.logo_url?<img src={platform.logo_url} alt=""/>:<svg viewBox="0 0 50 44" aria-hidden="true"><path fill="currentColor" d="M13 3h9l-2 12h10l2-12h9l-2 12h7l-2 8h-7l-3 15h-9l3-15H18l-3 15H6l3-15H3l2-8h6z"/></svg>}{name.toLowerCase()}{name.toLowerCase()==='tenth'&&<span>.</span>}</a>}
export function Header(props:Props){const {t}=useLocale();const [open,setOpen]=useState(false);const links=[['Features','/features'],['How it works','/how-it-works'],['Templates','/#templates'],['Pricing','/pricing']];return <header className="site-header"><div className="site-width navrow"><Logo platform={props.platform}/><nav className={open?'open':''} aria-label={t('Navigation')}>{links.map(([l,h])=><a key={l} href={h} onClick={()=>setOpen(false)}>{t(l)}</a>)}</nav><div className="nav-actions">{props.user?<LinkButton href={home(props.user.role)}>{t('Open workspace')}</LinkButton>:<><a className="login-link" href="/login">{t('Log in')}</a><LinkButton href="/register">{t('Get started')}</LinkButton></>}<button className="menu-button" aria-label={t('Navigation')} aria-expanded={open} onClick={()=>setOpen(!open)}>{open?<X/>:<Menu/>}</button></div></div></header>}
export function LinkButton({href,children,outline=false}:{href:string;children:React.ReactNode;outline?:boolean}){return <a className={'btn '+(outline?'secondary':'')} href={href}>{children}<ArrowUpRight size={16}/></a>}
export function Footer({platform}:{platform?:Platform|null}){const {t}=useLocale();return <footer className="site-footer"><div className="site-width footer-inner"><Logo platform={platform}/><span>{platform?.footer_text||t('Every visit counts.')}</span><nav><a href="/faq">{t('FAQ')}</a><a href="/contact">{t('Contact')}</a><a href="/privacy">{t('Privacy')}</a><a href="/terms">{t('Terms')}</a></nav><Appearance/></div></footer>}
export function Kicker({children}:PropsWithChildren){return <div className="kicker"><span/>{children}</div>}
export function Feedback({error,success}:{error?:string;success?:string}){if(error)return <p role="alert" className="feedback error">{error}</p>;if(success)return <p role="status" className="feedback success"><Check size={16}/>{success}</p>;return null}
export function useAction(){const [busy,setBusy]=useState(false);const [error,setError]=useState('');const [message,setMessage]=useState('');
  async function run(fn:()=>Promise<void>){if(busy)return;setBusy(true);setError('');setMessage('');try{await fn()}catch(e){setError(e instanceof Error?e.message:String(e))}finally{setBusy(false)}}return {busy,error,message,setMessage,run};
}
export function Submit({label,busy}:{label:string;busy:boolean}){const {t}=useLocale();return <button disabled={busy} className="btn" type="submit">{busy?t('Working…'):t(label)}<ArrowRight size={16}/></button>}
export function values(e:FormEvent<HTMLFormElement>){e.preventDefault();return Object.fromEntries(new FormData(e.currentTarget))}
export function Modal({title,open,onClose,children}:{title:string;open:boolean;onClose:()=>void;children:React.ReactNode}){const {t}=useLocale();return <Dialog.Root open={open} onOpenChange={o=>{if(!o)onClose()}}><Dialog.Portal><Dialog.Overlay className="overlay"/><Dialog.Content aria-describedby={undefined} className="modal"><div className="row between"><Dialog.Title>{title}</Dialog.Title><Dialog.Close aria-label={t('Close')} className="icon-button"><X size={18}/></Dialog.Close></div>{children}</Dialog.Content></Dialog.Portal></Dialog.Root>}
