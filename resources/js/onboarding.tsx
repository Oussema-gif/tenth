import { useState } from 'react';
import { Designer, Enrollment } from './designer';
import { api, type State } from './types';
import { Feedback, Kicker, LinkButton, Submit, useAction, useLocale, values } from './ui';

export function Onboarding({ state }: { state: State }) {
  const { t } = useLocale();
  const action = useAction();
  const branch = state.branches[0];
  const active = state.programs.find(program => program.status === 'active');
  const requested = new URLSearchParams(location.search).get('step');
  const [step, setStep] = useState(requested || (active ? 'launch' : branch?.address ? 'program' : state.business?.category ? 'branch' : 'profile'));

  return <section className="narrow">
    <Kicker>{t('Set up your loyalty program')}</Kicker>
    <nav className="segmented block-gap" aria-label={t('Onboarding steps')}>
      {['profile','branch','program','launch'].map((id,i) =>
        <button key={id} disabled={id==='launch' && !active} className={step===id?'active':''} aria-current={step===id?'step':undefined} onClick={()=>setStep(id)}>
          {t(['Business profile','First location','Card designer','Launch'][i])}
        </button>
      )}
    </nav>
    {step==='profile' && <form className="form-grid box" onSubmit={event=>{
      const data=values(event);
      void action.run(async()=>{
        await api('business', data, 'PATCH');
        setStep('branch');
      });
    }}>
      <h1>{t('Business profile')}</h1>
      <label>{t('Business name')}<input name="name" required maxLength={100} defaultValue={state.business?.name}/></label>
      <label>{t('Business category')}<input name="category" required maxLength={100} defaultValue={state.business?.category} placeholder={t('Coffee shop')}/></label>
      <label>{t('Brand accent')}<input name="accent" type="color" defaultValue={state.business?.settings?.accent || '#18382d'}/></label>
      <Submit label="Continue" busy={action.busy}/>
    </form>}
    {step==='branch' && branch && <form className="form-grid box" onSubmit={event=>{
      const data=values(event);
      void action.run(async()=>{
        await api('branches/'+branch.id, data, 'PATCH');
        setStep('program');
      });
    }}>
      <h1>{t('First location')}</h1>
      <label>{t('Branch name')}<input name="name" required maxLength={120} defaultValue={branch.name}/></label>
      <label>{t('Address')}<input name="address" required maxLength={255} defaultValue={branch.address}/></label>
      <Submit label="Continue to card designer" busy={action.busy}/>
    </form>}
    {step==='program' && <Designer state={state} program={state.programs[0]} onboarding/>}
    {step==='launch' && active && <>
      <h1>{t('Your program is live.')}</h1>
      <p>{t('Display the enrollment code where customers can see it.')}</p>
      <Enrollment program={active}/>
      <LinkButton href="/dashboard">{t('Open workspace')}</LinkButton>
    </>}
    <Feedback error={action.error}/>
  </section>;
}
