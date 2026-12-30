'use client';
import { Component, useEffect, useRef, type ReactNode } from 'react';
import { X } from 'lucide-react';

export function Modal({
  title,
  children,
  close,
  wide = false,
  drawer = false,
}: {
  title: string;
  children: ReactNode;
  close: () => void;
  wide?: boolean;
  drawer?: boolean;
}) {
  const ref = useRef<HTMLDialogElement>(null);
  useEffect(() => {
    const el = ref.current!;
    const trigger = document.activeElement;
    el.showModal();
    el.querySelector<HTMLElement>('[data-initial-focus]')?.focus();
    const overflow = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
    return () => {
      el.close();
      if (trigger instanceof HTMLElement) trigger.focus({ preventScroll: true });
      document.body.style.overflow = overflow;
    };
  }, []);
  return (
    <dialog
      ref={ref}
      className={'desk-modal panel' + (wide ? ' wide' : '') + (drawer ? ' drawer' : '')}
      aria-label={title}
      onCancel={(event) => {
        event.preventDefault();
        close();
      }}
    >
      <div className="row spread modal-head">
        <h2>{title}</h2>
        <button type="button" className="icon-btn" onClick={close} aria-label="Close">
          <X />
        </button>
      </div>
      {children}
    </dialog>
  );
}

export function Skeleton({ rows = 4 }: { rows?: number }) {
  return (
    <div className="stack desk-loading" role="status" aria-label="Loading">
      {Array.from({ length: rows }, (_, i) => (
        <i key={i} />
      ))}
    </div>
  );
}
export function Failure({ message, retry }: { message: string; retry: () => void }) {
  return (
    <div className="panel stack" role="alert">
      <strong>{message}</strong>
      <button type="button" className="btn" onClick={retry}>
        Retry
      </button>
    </div>
  );
}

export function Empty({ children }: { children: ReactNode }) {
  return <p className="empty-state" role="status">{children}</p>;
}

export function Toast({ message, dismiss }: { message: string; dismiss: () => void }) {
  return <div className="desk-toast row" role="status">
    <span>{message}</span>
    <button type="button" className="icon-btn" aria-label="Dismiss message" onClick={dismiss}><X /></button>
  </div>;
}

export class WorkspaceBoundary extends Component<{ children: ReactNode }> {
  state = { failed: false };
  static getDerivedStateFromError() {
    return { failed: true };
  }
  render() {
    return this.state.failed
      ? <Failure message="This section couldn’t load." retry={() => this.setState({ failed: false })} />
      : this.props.children;
  }
}
