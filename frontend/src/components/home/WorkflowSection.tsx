'use client';

import { useState } from 'react';
import { ClipboardList, PanelsTopLeft, CodeXml, PackageCheck, ChevronRight } from 'lucide-react';
import { useHomeBlock } from './LayoutContext';
import { WorkflowLayers } from './WorkflowLayers';

const steps = [
  { title: 'Scope', icon: ClipboardList, detail: 'Meet your project team and agree on deliverables, milestones and costs.', output: 'Project brief and estimate' },
  { title: 'Design', icon: PanelsTopLeft, detail: 'Review a clickable prototype and refine the key screens with your designer.', output: 'Interactive prototype' },
  { title: 'Build', icon: CodeXml, detail: 'Test working features on a private site and share feedback directly with developers.', output: 'Working preview' },
  { title: 'Handover', icon: PackageCheck, detail: 'We launch together and hand over your source code, design files and access.', output: 'Source files and account access' },
];

export function WorkflowSection() {
  const copy = useHomeBlock('workflow');
  const [active, select] = useState(0);

  return (
    <section id="how" aria-labelledby="process-heading">
      <div className="wrap process-layout">
        <div className="process-intro">
          <h2 className="om-sec-heading" id="process-heading">{copy?.title || 'How we work'}</h2>
          <p className="om-sec-sub">{copy?.subtitle || 'Work directly with one team from the first meeting to handover.'}</p>
          <WorkflowLayers active={active} />
        </div>
        <ol className="process-steps">
          {steps.map(({ title, icon: Icon, detail, output }, i) => (
            <li key={title}>
              <h3>
                <button type="button" aria-expanded={active === i} aria-controls={'step-' + i}
                  aria-disabled={active === i} onClick={() => select(i)}>
                  <span>0{i + 1}</span><Icon size={23} aria-hidden />{title}<ChevronRight size={19} aria-hidden />
                </button>
              </h3>
              <div id={'step-' + i} hidden={active !== i}>
                <p>{detail}</p>
                <strong>{output}</strong>
              </div>
            </li>
          ))}
        </ol>
      </div>
    </section>
  );
}
