import { useState } from 'react';
import { Bookmark, Trash2 } from 'lucide-react';
import { Modal } from './Controls';
import { useDesk } from './client';

export function MessageBody({ text }: { text: string }) {
  return (
    <p dir="auto">
      {text.split(/(https?:\/\/[^\s<>]+|\*\*?[^*\n]{1,160}\*\*?|^> [^\n]+)/gm).map((part, i) => {
        if (part.startsWith('> ')) return <q key={i}>{part.slice(2)}</q>;
        if (part.startsWith('*') && part.endsWith('*') && part.length > 2)
          return <strong key={i}>{part.replace(/^\*+|\*+$/g, '')}</strong>;
        if (/^https?:\/\//.test(part))
          return (
            <a key={i} href={part} target="_blank" rel="noopener noreferrer nofollow">
              {part}
            </a>
          );
        return part;
      })}
    </p>
  );
}

export function SavedReplies({
  text,
  insert,
  max,
}: {
  text: string;
  insert: (value: string) => void;
  max: number;
}) {
  const { user, confirm } = useDesk();
  const key = 'desk.replies.' + user.id;
  const [saved, set] = useState<string[]>(() => {
    try {
      return JSON.parse(sessionStorage.getItem(key) || '[]');
    } catch {
      return [];
    }
  });
  const [opened, open] = useState(false),
    [error, fail] = useState('');
  function save(values: string[]) {
    try {
      sessionStorage.setItem(key, JSON.stringify(values));
      set(values);
    } catch {
      fail('Browser storage is unavailable.');
    }
  }
  return (
    <>
      <button type="button" className="icon-btn" aria-label="Saved replies" onClick={() => open(true)}>
        <Bookmark size={17} />
      </button>
      {opened && (
        <Modal title="Saved replies" close={() => open(false)}>
          <div className="stack">
            <p>
              Available in this tab for this account. Save up to 20 reusable replies. Leave client details
              out.
            </p>
            <button
              className="btn"
              type="button"
              disabled={!text.trim() || saved.length >= 20 || saved.includes(text.trim())}
              onClick={() => save([...saved, text.trim()])}
            >
              Save current draft
            </button>
            {error && <p role="alert">{error}</p>}
            {saved.map((value, i) => (
              <div key={i} className="record-item">
                <p style={{ overflowWrap: 'anywhere' }}>{value}</p>
                <div className="row">
                  <button
                    type="button"
                    className="btn"
                    disabled={value.length > max}
                    onClick={async () => {
                      if (!text || (await confirm('Replace this draft?'))) {
                        insert(value);
                        open(false);
                      }
                    }}
                  >
                    Insert
                  </button>
                  <button
                    type="button"
                    className="icon-btn"
                    aria-label="Remove saved reply"
                    onClick={() => save(saved.filter((v) => v !== value))}
                  >
                    <Trash2 />
                  </button>
                </div>
              </div>
            ))}
          </div>
        </Modal>
      )}
    </>
  );
}
