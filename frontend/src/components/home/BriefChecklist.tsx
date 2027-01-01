import { ArrowUpRight, Check, Layers, Mail, NotebookPen } from 'lucide-react';

interface BriefChecklistProps {
  contact: boolean;
  service: boolean;
  details: boolean;
}

export function BriefChecklist({ contact, service, details }: BriefChecklistProps) {
  const steps = [
    { label: 'Your contact details', field: 'name', icon: Mail, complete: contact },
    { label: 'Service or package', field: 'project_type', icon: Layers, complete: service },
    { label: 'Goals and launch date', field: 'message', icon: NotebookPen, complete: details },
  ];
  function visit(name: string) {
    const form = document.querySelector<HTMLFormElement>('#form');
    const target = form?.elements.namedItem(name);
    if (target instanceof HTMLElement) {
      target.focus({ preventScroll: true });
      target.scrollIntoView({ block: 'center', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth' });
    }
  }
  return (
    <div className="brief-checklist" role="group" aria-label="Jump to a field">
      {steps.map(({ label, field, icon: Icon, complete }) => (
        <button key={field} type="button" onClick={() => visit(field)} data-filled={complete}>
          <Icon size={20} aria-hidden />{label}
          {complete ? <><Check size={18} aria-hidden /><span className="sr-only">Filled in</span></> : <ArrowUpRight size={18} aria-hidden />}
        </button>
      ))}
    </div>
  );
}
