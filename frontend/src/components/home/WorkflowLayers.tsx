import { useId } from 'react';

// Each isometric sheet depicts the artifact produced in one step.
const drawings = [
  <g key="scope">
    <path d="M-78 -51h112M-78 -36h79" strokeWidth="6" />
    {[-10, 16, 42].map(y => <path key={y} d={`M-78 ${y}l6 6 13-15m22 8h102`} />)}
  </g>,
  <g key="design">
    <rect x="-85" y="-60" width="170" height="120" rx="9" />
    <path d="M-85 -37H85M-70 -48h2m9 0h2m9 0h2M-69 -16h52m-52 16h38m-38 16h52" />
    <rect x="3" y="-21" width="65" height="65" rx="6" />
    <path d="M5 34l27-30 16 18 18-8" />
  </g>,
  <path key="build" d="M-35 -32l-44 32 44 32M35 -32l44 32-44 32M15 -50l-30 100" strokeWidth="9" />,
  <g key="delivery">
    <path d="M-75 -26L0 -63l75 37v57L0 68l-75-37zM-75 -26L0 10l75-36M0 10v58M-36 -44l73 36" />
    <path d="M22 28l10 6 23-25" strokeWidth="5" />
  </g>,
];

export function WorkflowLayers({ active }: { active: number }) {
  const id = useId();
  return (
    <svg className="process-art" viewBox="0 0 510 346" aria-hidden="true" fill="none">
      <defs>
        <linearGradient id={id} x1="0" y1="0" x2="1" y2="1">
          <stop stopColor="#88f5ff" /><stop offset=".44" stopColor="#257fff" /><stop offset="1" stopColor="#3425bd" />
        </linearGradient>
        <pattern id={id + 'grid'} width="26" height="26" patternUnits="userSpaceOnUse">
          <path d="M0 26V0H26" stroke="currentColor" strokeOpacity=".24" strokeWidth="1.5" />
        </pattern>
      </defs>
      <g stroke="currentColor" strokeOpacity=".26" strokeDasharray="3 7">
        <path d="M87 63v183M255 13v310M423 63v183M24 219l365-179M486 219L121 40M24 156l350 171M486 156L136 327" />
      </g>
      {drawings.map((_, depth) => {
        const i = (active + depth) % drawings.length;
        const drawing = drawings[i];
        const lit = active === i;
        return (
          <g key={i} className="process-layer" style={{ transform: `translate(255px, ${86 + depth * 54}px)` }}>
            <g transform="matrix(.88 .42 -.88 .42 0 0)">
              <rect x="-112" y="-87" width="238" height="190" rx="21" fill={lit ? '#1435aa' : 'var(--glass)'} stroke="currentColor" strokeOpacity=".42" />
              <rect x="-119" y="-95" width="238" height="190" rx="21" fill={lit ? 'url(#' + id + ')' : 'var(--surface)'} stroke={lit ? '#a9faff' : 'currentColor'} strokeWidth="2" />
              <rect x="-119" y="-95" width="238" height="190" rx="21" fill={'url(#' + id + 'grid)'} />
              <g stroke={lit ? 'white' : 'currentColor'} opacity={lit ? 1 : .44} strokeWidth="3" strokeLinecap="round" strokeLinejoin="round">{drawing}</g>
            </g>
          </g>
        );
      }).reverse()}
    </svg>
  );
}
