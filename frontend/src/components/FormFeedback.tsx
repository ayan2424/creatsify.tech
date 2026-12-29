'use client';

import { useEffect } from 'react';

// Keep HTML constraints and keyboard behaviour while using the same feedback in dialogs and pages.
export default function FormFeedback() {
  useEffect(() => {
    let clear = () => {};
    let pending = false;
    const invalid = (event: Event) => {
      const field = event.target;
      if (!(
        field instanceof HTMLInputElement ||
        field instanceof HTMLTextAreaElement ||
        field instanceof HTMLSelectElement
      ))
        return;
      event.preventDefault();
      if (pending) return;
      pending = true;
      queueMicrotask(() => {
        pending = false;
      });
      clear();
      const message = document.createElement('small');
      message.id = 'form-validation-message';
      message.setAttribute('role', 'alert');
      message.style.cssText =
        'display:block;font:500 0.84rem/1.45 system-ui;color:var(--validation-color, light-dark(#a31938,#ff9eb1));grid-column:1/-1;';
      message.textContent = field.validationMessage;
      const previous = field.getAttribute('aria-describedby');
      const original = field.getAttribute('aria-invalid');
      field.setAttribute('aria-invalid', 'true');
      field.setAttribute('aria-describedby', [previous, message.id].filter(Boolean).join(' '));
      field.after(message);
      field.focus();
      clear = () => {
        message.remove();
        if (previous === null) field.removeAttribute('aria-describedby');
        else field.setAttribute('aria-describedby', previous);
        if (original === null) field.removeAttribute('aria-invalid');
        else field.setAttribute('aria-invalid', original);
        field.removeEventListener('input', clear);
        clear = () => {};
      };
      field.addEventListener('input', clear);
    };
    document.addEventListener('invalid', invalid, true);
    return () => {
      document.removeEventListener('invalid', invalid, true);
      clear();
    };
  }, []);
  return null;
}
