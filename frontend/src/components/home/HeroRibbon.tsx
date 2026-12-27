// Curves taper through a common fold. Keep the background independent of
// Fluffy's renderer, with no additional canvas or per-frame JS.
export function HeroRibbon() {
  return (
    <div className="hero-ribbon" aria-hidden="true">
      <svg viewBox="0 0 1000 640" preserveAspectRatio="none" focusable="false">
        <defs>
          <linearGradient id="silk" x1="0" y1="1" x2="1" y2="0">
            <stop stopColor="#3636dc" stopOpacity="0" />
            <stop offset=".33" stopColor="#3762ff" stopOpacity=".65" />
            <stop offset=".52" stopColor="#71e7ff" />
            <stop offset=".74" stopColor="#1178ff" />
            <stop offset="1" stopColor="#8374ff" stopOpacity=".1" />
          </linearGradient>
          <linearGradient id="fold" gradientTransform="rotate(72 .5 .5)">
            <stop stopColor="#27cfff" stopOpacity=".1" />
            <stop offset=".35" stopColor="#3553fc" />
            <stop offset=".63" stopColor="#748aff" stopOpacity=".35" />
            <stop offset=".82" stopColor="#26d2ed" />
            <stop offset="1" stopColor="#293dff" stopOpacity=".02" />
          </linearGradient>
          <linearGradient id="thread">
            <stop stopColor="#5271ff" stopOpacity="0"/>
            <stop offset=".4" stopColor="#70deff"/>
            <stop offset=".87" stopColor="#dddfff"/>
            <stop offset="1" stopColor="#679cff" stopOpacity="0"/>
          </linearGradient>
          <path id="seam" d="M-50 572 C260 710 353 310 597 316 S890 428 1110 45" />
        </defs>
        <g className="silk-back">
          <path d="M-50 534 C230 610 321 144 627 267 S904 113 1070 -66 L1120 88 C900 413 726 447 502 379 S235 667 -50 534" fill="url(#fold)" opacity=".44" />
          <path d="M0 620 C390 537 153 168 604 256 S835 116 1030 13 C858 100 1027 523 596 371 S430 639 0 620" fill="url(#silk)" opacity=".33"/>
        </g>
        <g className="silk-front">
          <path d="M-50 572 C260 710 353 310 597 316 S890 428 1110 45 C920 588 718 556 529 407 S276 683 -50 572" fill="url(#silk)" opacity=".65" />
          <path d="M-50 572 C260 710 353 310 597 316 S890 428 1110 45 C930 418 748 501 541 359 S361 688 -50 572" fill="url(#fold)" opacity=".84"/>
          <g fill="none" stroke="url(#thread)" strokeWidth=".9">
            {Array.from({ length: 16 }, (_, i) => (
              <path key={i} opacity={.7 - i * .033}
                d={`M-50 572 C260 710 ${353 + 4*i} ${310 + 3*i} 597 ${316 + 6*i} S${890 + 2*i} ${428 + i*8} 1110 45`} />
            ))}
            <use href="#seam" strokeWidth="2" />
            <use href="#seam" className="silk-highlight" stroke="white" strokeWidth="2.4" strokeLinecap="round" />
          </g>
        </g>
      </svg>
    </div>
  );
}
