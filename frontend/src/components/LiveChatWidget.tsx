'use client';

import React, { useCallback, useEffect, useRef, useState } from 'react';
import { usePathname } from 'next/navigation';
import { Fluffy } from '@/components/ui/Fluffy';
import { AnimatePresence, motion } from 'motion/react';
import { ArrowUpRight, MessageCircleMore, Send, X } from 'lucide-react';

import { FluffyBrief } from './FluffyBrief';
import { useLiveChat } from './useLiveChat';

const TOPICS = [
  { label: 'Packages and pricing', message: 'What are your service packages and pricing?' },
  { label: 'Support & FAQs', message: 'How do I get support?' },
  { label: 'Web and app technology', message: 'What is your web and mobile app tech stack?' },
  { label: 'Talk to a person', message: 'I want to talk to a human specialist' },
];

export function LiveChatWidget() {
  const path = usePathname();
  const [planning,plan]=useState(false);
  const [overControls, setOverControls] = useState(false);
  const [open, setOpen] = useState(false);
  const {messages,status,rated,input,setInput,sending,unread,error,offline,sendMessage,restart,rate} = useLiveChat(open);
  const isHandoff = status !== 'assistant';
  const [launcherCheer, setLauncherCheer] = useState(0);
  const [headerCheer, setHeaderCheer] = useState(0);
  const scrollRef = useRef<HTMLDivElement>(null);
  const closeButton = useRef<HTMLButtonElement>(null);

  // Keep the launcher clear of forms and touch controls as the page scrolls.
  useEffect(() => {
    let observer: IntersectionObserver | undefined;
    const measure = () => {
      observer?.disconnect();
      const controls = document.querySelectorAll(
        'main form, #reviews-grid, .service-links, .om-prod-actions, .guide-steps, .service-options, .work-select, .ag-faq-mini, .project-actions'
      );
      setOverControls(false);
      if (!controls.length) return;
      const hits = new Set<Element>();
      const top = Math.max(0, window.innerHeight - 106);
      const left = Math.max(0, window.innerWidth - 126);
      observer = new IntersectionObserver(entries => {
        entries.forEach(entry => {
          if (entry.isIntersecting) hits.add(entry.target);
          else hits.delete(entry.target);
        });
        setOverControls(hits.size > 0);
      }, { rootMargin: `-${top}px 0px 0px -${left}px` });
      controls.forEach(control => observer?.observe(control));
    };
    measure();
    window.addEventListener('resize', measure);
    return () => {
      observer?.disconnect();
      window.removeEventListener('resize', measure);
    };
  }, [path]);

  const scrollToBottom = useCallback(() => {
    requestAnimationFrame(() => {
      if (scrollRef.current) {
        scrollRef.current.scrollTop = scrollRef.current.scrollHeight;
      }
    });
  }, []);

  useEffect(() => {
    if (!open) return;
    const opener = document.activeElement;
    closeButton.current?.focus({ preventScroll: true });
    const dismiss = (e: KeyboardEvent) => { if (e.key === 'Escape' && !document.querySelector('dialog[open]')) setOpen(false); };
    window.addEventListener('keydown', dismiss);
    return () => {
      window.removeEventListener('keydown', dismiss);
      if (opener instanceof HTMLElement && opener.isConnected) opener.focus({ preventScroll: true });
    };
  }, [open]);

  useEffect(() => {
    const onExternalOpen = () => {
      setOpen(true);
      setHeaderCheer((n) => n + 1);
    };
    window.addEventListener('creatsify:open-chat', onExternalOpen);
    return () => window.removeEventListener('creatsify:open-chat', onExternalOpen);
  }, []);

  useEffect(() => {
    if (open && messages.length) {
      scrollToBottom();
      if (!isHandoff) setHeaderCheer(n=>n+1);
    }
  }, [open, messages.length, scrollToBottom, isHandoff]);

  return (
    <div className="fixed bottom-3 right-3 sm:bottom-5 sm:right-5 z-[65]" hidden={!open && overControls}>
      <AnimatePresence>
        {open && (
          <motion.div
            initial={{ opacity: 0, scale: 0.94, y: 12 }}
            animate={{ opacity: 1, scale: 1, y: 0 }}
            exit={{ opacity: 0, scale: 0.94, y: 12 }}
            transition={{ duration: 0.24, ease: [0.16, 1, 0.3, 1] }}
            style={{ transformOrigin: 'bottom right' }}
            className="chat-sheet flex h-[min(610px,calc(100dvh-2.5rem))] w-[min(376px,calc(100vw-2.5rem))] flex-col overflow-hidden rounded-2xl border border-[var(--line-strong)] bg-[var(--surface)] shadow-[var(--shadow-elevated)]"
            role="dialog"
            aria-label="Creatsify Live Chat"
          >
            <div className="flex items-center justify-between border-b border-[var(--line)] bg-[var(--bg-subtle)] px-4 py-2.5">
              <div className="flex items-center gap-2.5">
                <Fluffy placement="chat"
                  feedback={error ? 'error' : status === 'closed' ? 'closed' : isHandoff ? 'handoff' : undefined}
                  busy={sending && !isHandoff} reply={!isHandoff && messages.at(-1)?.sender_type === 'bot' ? messages.at(-1)?.message : undefined} cue={headerCheer} className="-my-1 -ml-1 h-[58px] w-[62px]" />
                <div>
                  <p className="font-display text-sm font-bold text-[var(--text)]">
                    {isHandoff ? 'Creatsify support' : 'Fluffy · Creatsify'}
                  </p>
                  <p className="text-[11.5px] text-[var(--muted)]">
                    {offline ? 'Reconnecting…' : {
                      assistant: sending ? 'Typing…' : 'Studio assistant',
                      waiting: 'Waiting for the team', assigned: 'A specialist has joined', closed: 'Resolved'
                    }[status]}
                  </p>
                </div>
              </div>
              <button
                type="button"
                ref={closeButton}
                onClick={() => setOpen(false)}
                aria-label="Close live chat"
                className="flex h-11 w-11 items-center justify-center rounded-lg text-[var(--muted)] transition-colors hover:bg-[var(--surface-hover)] hover:text-[var(--text)] cursor-pointer"
              >
                <X className="h-4 w-4" />
              </button>
            </div>

            {planning && !isHandoff ? <FluffyBrief back={()=>plan(false)} send={value=>{sendMessage(value);plan(false)}} busy={sending}/> : <>
            <div ref={scrollRef} data-lenis-prevent role="log" aria-live="polite" className="flex-1 space-y-3 overflow-y-auto p-4 text-[13.5px]">
              <p className="font-display text-lg font-semibold leading-snug text-[var(--text)]">
                What would you like to build?
              </p>
              {!isHandoff && <div className="chat-topics"><button type="button" disabled={sending} onClick={()=>plan(true)}>Build a project brief <ArrowUpRight size={16}/></button></div>}
              {messages.length === 0 && !isHandoff && (
                <div className="chat-topics">
                  {TOPICS.map(({ label, message }) => (
                    <button key={label} type="button" onClick={() => sendMessage(message)} disabled={sending}>
                      {label} <ArrowUpRight size={16} />
                    </button>
                  ))}
                </div>
              )}

              {messages.map((m) => {
                const isVisitor = m.sender_type === 'visitor';
                return (
                  <div
                    key={String(m.id)}
                    className={`flex ${isVisitor ? 'justify-end' : 'justify-start'}`}
                  >
                    <div
                      className={`max-w-[85%] [overflow-wrap:anywhere] whitespace-pre-line rounded-2xl px-3.5 py-2.5 leading-relaxed ${
                        isVisitor
                          ? 'rounded-tr-sm bg-[var(--accent)] font-medium text-[var(--on-accent)]'
                          : 'rounded-tl-sm border border-[var(--line)] bg-[var(--bg-subtle)] text-[var(--text)]'
                      }`}
                    >
                      {m.sender_type === 'bot' ? m.message.replace(/\*\*/g, '').split(/(\/(?:services|packages|contact|software|support)\b)/).map((part,i) =>
                        /^\/(services|packages|contact|software|support)$/.test(part) ?
                          <a key={i} href={part} className="underline">{part.slice(1)}</a> : part
                      ) : m.message}
                    </div>
                  </div>
                );
              })}
            </div>

            {error && <p role="alert" className="px-4 py-1 text-sm">{error}</p>}
            {status === 'closed' ? (
              <div className="border-t border-[var(--line)] p-3 text-center text-sm">
                <p>{rated ? 'Thanks for your private feedback.' : 'Rate your support privately (optional)'}</p>
                {!rated && <div className="flex justify-center gap-1 my-2">
                  {[1,2,3,4,5].map(n=><button key={n} disabled={sending} type="button" onClick={()=>rate(n)}
                    aria-label={n+' out of 5'} className="rounded-full size-11 border border-[var(--line)]">{n}</button>)}
                </div>}
                <button type="button" disabled={sending} onClick={restart} className="py-2 underline">Start a new chat</button>
              </div>
            ) : <form
              onSubmit={(e) => {
                e.preventDefault();
                sendMessage(input);
              }}
              className="flex items-center gap-2 border-t border-[var(--line)] bg-[var(--bg-subtle)] p-3"
            >
              <input
                type="text"
                value={input}
                onChange={(e) => setInput(e.target.value)}
                maxLength={1000} aria-label="Your message"
                placeholder="Type a message…"
                className="min-w-0 flex-1 rounded-xl border border-[var(--line)] bg-[var(--surface)] px-3.5 py-2.5 text-base text-[var(--text)] placeholder:text-[var(--muted)] focus:border-[var(--accent)] focus:outline-none"
                disabled={sending}
              />
              <button
                type="submit"
                disabled={sending || !input.trim()}
                aria-label="Send message"
                className="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[var(--accent)] text-[var(--on-accent)] transition-transform active:scale-95 disabled:opacity-40 cursor-pointer"
              >
                <Send className="h-4 w-4" />
              </button>
            </form>}
            </>}
          </motion.div>
        )}
      </AnimatePresence>

      <div className={open ? "hidden" : "group relative flex items-center justify-end"}>
        <button
          type="button"
          onClick={() => setOpen((v) => !v)}
          onMouseEnter={() => {
            if (!open) setLauncherCheer((n) => n + 1);
          }}
          onFocus={() => setLauncherCheer((n) => n + 1)}
          aria-expanded={open}
          aria-label={open ? 'Close live chat' : 'Open live chat'}
          className="relative ml-auto flex items-center justify-center transition-transform duration-200 hover:scale-105 active:scale-95 cursor-pointer h-[62px] w-[78px] sm:h-[78px] sm:w-[98px] overflow-visible border-0 bg-transparent p-0 drop-shadow-[0_14px_22px_rgba(4,12,32,0.45)]"
        >
          {!open && <Fluffy placement="launcher" cue={launcherCheer + unread} className="w-full h-full" />}
          {!unread && !open && (
            <MessageCircleMore aria-hidden="true" className="pointer-events-none absolute bottom-0 right-0 size-6 fill-[#39dfff] text-[#041021] sm:size-7" />
          )}
          {unread > 0 && !open && (
            <span className="absolute right-1 top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-rose-500 px-1 text-[11px] font-bold text-white tabular-nums">
              {unread}
            </span>
          )}
        </button>
      </div>
    </div>
  );
}
