import type { ImgHTMLAttributes } from 'react';

// Only bundled case studies have both WebP widths. Preserve external and CMS URLs as-is.
const localPreview = /^\/assets\/images\/(cheetah-showcase|(?:apex|cheetah-lite|cheezify|kinetix|lumina|novagrowth|pulserank|restromaster|viddmate)-preview)\.(?:jpg|webp)$/;

export function ProjectImage({ src, alt, sizes, ...props }: ImgHTMLAttributes<HTMLImageElement> & { src: string; alt: string; sizes: string }) {
  const name = localPreview.exec(src)?.[1];
  if (!name) return <img src={src} alt={alt} decoding="async" {...props} />;
  const file = '/assets/images/' + name;
  const width = /^(kinetix|lumina|novagrowth)-/.test(name) ? 1080 : 1376;
  return (
    <picture style={{ display: 'contents' }}>
      <source type="image/webp" sizes={sizes} srcSet={file + '-640.webp 640w, ' + file + '.webp ' + width + 'w'} />
      <img src={src} alt={alt} decoding="async" {...props} />
    </picture>
  );
}
