// A static vector echo of the public studio scenes. No canvas or animation loop in the desk.
export function WorkspaceArt() {
  return (
    <svg aria-hidden="true" className="workspace-art" viewBox="0 0 660 200" preserveAspectRatio="none"
      fill="none" stroke="currentColor" strokeWidth=".85">
      {Array.from({ length: 24 }, (_, i) => (
        <path key={i} opacity={0.15 + i / 54}
          d={`M-5 ${80 + i * 5} C170 ${-60 + i * 10} 265 ${280 - i * 9} 400 ${104 - i * 2} S575 ${-50 + i * 15} 674 ${78 + i * 2}`} />
      ))}
    </svg>
  );
}
