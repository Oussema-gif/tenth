export type Role = 'admin' | 'owner' | 'manager' | 'staff' | 'customer';
export interface User {id:number;name:string;email:string;role:Role}
export interface Business {id:number;name:string;category?:string;settings?:{accent?:string}}
export interface Platform {name?:string;app_name?:string;contact_email?:string;footer_text?:string;default_language?:string; logo_url?:string}
export interface Props {user?:User|null;business?:Business|null;platform?:Platform|null;demo?:boolean}
export interface Design {title?:string;background?:string;foreground?:string;accent?:string;icon?:string;pattern?:string;shape?:string;typeface?:string}
export interface Program {id:number;public_id:string;name:string;type:'stamps'|'points';target:number;reward:string;template:string;status:'active'|'draft'|'archived'|'inactive';description?:string;starts_at?:string;ends_at?:string;eligible_branches?:number[];max_award?:number;min_interval?:number;reward_days?:number;balance_days?:number;points_per_purchase?:number;minor_units_per_point?:number;design?:Design;max_per_transaction?:number;min_interval_seconds?:number}
export interface Branch {id:number;name:string;address?:string;active?:boolean}
export interface Member {id:number;name:string;email:string;balance:number;target:number;code:string;program_id:number;program_name:string;type?:'stamps'|'points';reward?:string;template?:string;design?:Design;business_name?:string;created_at?:string}
export interface Reward {id:number;name:string;status:string;customer_name:string;program_name:string;expires_at?:string}
export interface Activity {id:number;type:string;amount:number;customer_name?:string;program_name?:string;branch_name?:string;created_at:string;reference?:string}
export interface Plan {id:number;name:string;customer_limit?:number|null;program_limit?:number|null;branch_limit?:number|null}
export interface State {user:User;business?:Business;programs:Program[];branches:Branch[];customers:Member[];activity:Activity[];rewards:Reward[];customer_page?:{page:number;last_page:number;total:number};notifications?:{id:string;data:Record<string,string>;read_at:string|null}[];metrics:{total_customers?:number;active_customers?:number;new_customers?:number;visits?:number;stamps_awarded?:number;points_awarded?:number;rewards_issued?:number;rewards_redeemed?:number;redemption_rate?:number;returning_rate?:number;timeline?:{date:string;visits:number}[];enrollments?:{date:string;count:number}[];program_performance?:{name:string;visits:number}[];branch_performance?:{name:string;visits:number}[];from?:string;to?:string};plans:Plan[];cards:Member[]}
export function home(role?:Role) {if(role==='admin')return '/admin';if(role==='staff')return '/scanner';if(role==='customer')return '/wallet';return '/dashboard';}
export function safeNext(value:string|null){return value && /^\/join\/[a-zA-Z0-9_-]+$/.test(value)?value:null;}
export async function api<T = {ok:boolean}>(path:string, body?:unknown, method?:string):Promise<T>{
  const xsrf = document.cookie.split('; ').find(c=>c.startsWith('XSRF-TOKEN='))?.slice(11);
  const csrf = xsrf ? decodeURIComponent(xsrf) : document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content || '';
  const response = await fetch('/api/'+path,{method:method??(body===undefined?'GET':'POST'),headers:{Accept:'application/json','Content-Type':'application/json',[xsrf?'X-XSRF-TOKEN':'X-CSRF-TOKEN']:csrf},credentials:'same-origin',body:body===undefined?undefined:JSON.stringify(body),cache:'no-store'});
  if (!response.ok) {
    const payload=await response.json().catch(()=>({}));
    if (payload.redirect === '/two-factor/challenge') location.assign(payload.redirect);
    const validation = Object.values(payload.errors??{}).flat().filter((message): message is string => typeof message === 'string');
    throw new Error(validation.join(' ') || payload.message || ('Request failed ('+response.status+').'));
  }
  return response.status===204?{} as T:response.json();
}
