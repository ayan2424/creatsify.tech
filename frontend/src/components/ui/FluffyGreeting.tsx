'use client';

import { useState } from 'react';
import { gestureGate } from '@/lib/fluffyGestures';

// Private screens stay lightweight. Swap between the approved V7 poses on tap or Enter.
export function FluffyGreeting({ thinking = false, className }: { thinking?: boolean; className?: string }) {
  const [alternate, toggle] = useState(false);
  const [allow] = useState(() => gestureGate());
  const pose = thinking !== alternate ? 'think' : 'wave';
  function greet() {
    if (allow('greet', performance.now())) toggle(value => !value);
  }
  return <img className={className} alt="Fluffy" width={112} height={112}
    src={'/fluffy/poster-' + pose + '.webp?v=7.3'} data-pose={pose}
    role="button" tabIndex={0} aria-label="Change Fluffy’s pose" style={{cursor:'pointer'}}
    onClick={greet} onKeyDown={event => {
      if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        greet();
      }
    }} />;
}
