'use client';
import { track } from '@/lib/traffic';

import { useHomeBlock, useHomeLink } from './LayoutContext';

import { useRef, useState } from 'react';
import { AppWindow, ShoppingBag, Smartphone, PenTool, Search, Megaphone, ArrowLeft, ArrowRight, ArrowUpRight, Check, RotateCcw } from 'lucide-react';
import { Fluffy } from '@/components/ui/Fluffy';

const goals = [
  { name: 'Build a website', service: 'Custom Web Development', ideas: ['Get more enquiries', 'Showcase my work', 'Launch a web app'], action: 'Hop' },
  { name: 'Open an online store', service: 'E-Commerce & Online Store Build', ideas: ['Sell physical products', 'Sell downloads', 'Take online orders'], action: 'HighFive' },
  { name: 'Launch a mobile app', service: 'Mobile App Development (Flutter & Dart)', ideas: ['Test a prototype', 'Build a first release', 'Improve an existing app'], action: 'EarWiggle' },
  { name: 'Design a brand', service: 'Branding, Logo & Graphic Design', ideas: ['Create a logo', 'Refresh my brand', 'Build a design system'], action: 'Giggle' },
  { name: 'Improve search traffic', service: 'Search Engine Optimization (SEO)', ideas: ['Audit my site', 'Reach local customers', 'Improve search rankings'], action: 'Nod' },
  { name: 'Run paid campaigns', service: 'Social Media Marketing & Paid Ads', ideas: ['Reach a new audience', 'Generate leads', 'Increase online sales'], action: 'Surprise' },
];
const goalIcons = [AppWindow, ShoppingBag, Smartphone, PenTool, Search, Megaphone];
const timelines = ['Within a month', 'In 1–3 months', 'In 3–6 months', 'Flexible'];
const questions = ['What would you like to do?', 'What’s your main priority?', 'When would you like to launch?', 'Your project brief'];
const steps = ['Project', 'Priority', 'Timeline', 'Review'];

export function ProjectGuide({ onApply }: { onApply: (service: string, message: string) => void }) {
  const copy = useHomeBlock('plan');
  const href = useHomeLink();
  const [answers, setAnswers] = useState<string[]>([]);
  const [reaction, setReaction] = useState('Wave');
  const question = useRef<HTMLHeadingElement>(null);
  const step = answers.length;
  const goal = goals.find(item => item.name === answers[0]);
  const options = [goals.map(item => item.name), goal?.ideas || [], timelines][step];
  const summary = goal && step === 3
    ? 'I’d like to ' + goal.name.toLowerCase() + '. My priority is to ' + answers[1].toLowerCase() +
      '. ' + (answers[2] === 'Flexible' ? 'My launch date is flexible.' : 'My target launch is ' + answers[2].toLowerCase() + '.') +
      ' Please share a proposed scope, timeline and quote.'
    : '';

  function move(next: string[], action: string) {
    setReaction(action);
    setAnswers(next);
    requestAnimationFrame(() => question.current?.focus({ preventScroll: true }));
  }

  return (
    <section id="plan" aria-labelledby="guide-title">
      <div className="wrap guide-layout">
        <div className="guide-intro">
          <div>
            <h2 className="om-sec-heading" id="guide-title">{copy?.title || 'Plan with Fluffy'}</h2>
            <p className="om-sec-sub">{copy?.subtitle || 'Answer three questions to draft your project brief.'}</p>
          </div>
          <Fluffy placement="studio" cue={reaction} />
        </div>
        <div className="guide-steps">
          <div className="guide-status">
            <span>{step + 1} / 4 &nbsp; {steps[step]}</span>
            <div aria-hidden="true">{steps.map((label, i) => <i key={label} data-active={i <= step} />)}</div>
          </div>
          <h3 tabIndex={-1} ref={question}>{questions[step]}</h3>
          {options ? (
            <div className="guide-options">
              {options.map((label,index) => {
                const Icon = step === 0 ? goalIcons[index] : null;
                return (
                  <button key={label} type="button" onClick={() => {
                    if (step === 0) track('brief');
                    move([...answers, label], step === 0 ? goals[index].action : step === 1 ? 'Think' : 'Celebrate');
                  }}>
                    {Icon && <Icon size={19} aria-hidden />}<span>{label}</span> <ArrowUpRight size={17} aria-hidden />
                  </button>
                );
              })}
            </div>
          ) : (
            <div className="guide-summary">
              <p>{summary}</p>
              <button type="button" className="btn-brand" onClick={() => goal && onApply(goal.service, summary)}>Use this brief <Check size={17} /></button>
              <small>You can edit it before sending.</small>
            </div>
          )}
          <div className="guide-nav">
            {step > 0 && <button type="button" onClick={() => move(answers.slice(0,-1), 'Look')}><ArrowLeft size={16} /> Back</button>}
            {step > 1 && <button type="button" onClick={() => move([], 'Wave')}><RotateCcw size={15} /> Start over</button>}
            {step === 0 && <a href={href('contact', '/contact')}>Write my own brief <ArrowRight size={16} /></a>}
          </div>
        </div>
      </div>
    </section>
  );
}
