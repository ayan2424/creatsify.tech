interface ServiceFilterProps {
  scope: 'work' | 'review';
  label: string;
  options: [string, string][];
  value: string;
  onChange: (value: string) => void;
}

export function ServiceFilter({ scope, label, options, value, onChange }: ServiceFilterProps) {
  return (
    <>
      <div role="group" className={scope + '-filters'} aria-label={label}>
        {options.map(([key, name]) => (
          <button key={key} type="button" aria-pressed={key === value} onClick={() => onChange(key)}>
            {name}
          </button>
        ))}
      </div>
      <select className={scope + '-select'} aria-label={label} value={value}
        onChange={e => onChange(e.target.value)}>
        {options.map(([key, name]) => <option key={key} value={key}>{name}</option>)}
      </select>
    </>
  );
}
