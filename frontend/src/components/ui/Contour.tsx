// A set of rising curves. Each tier or discipline gets its own silhouette.
export function Contour({ variant = 0 }: { variant?: number }) {
  return (
    <svg viewBox="0 0 460 124" preserveAspectRatio="none" className="contour" aria-hidden="true">
      {Array.from({ length: 16 }, (_, i) => {
        const y = i * 5;
        const rise = (variant % 4) * 18;
        return (
          <path key={i} opacity={0.16 + i * 0.032}
            d={`M-10 ${72 + y * 0.4} C120 ${25 + y + rise} 154 ${158 - y} 264 ${62 + y * 0.62} S395 ${-24 + rise + y} 490 ${33 + y * 1.15}`} />
        );
      })}
    </svg>
  );
}
