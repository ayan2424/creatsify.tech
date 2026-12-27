import type { ImgHTMLAttributes } from 'react';

// Only bundled case studies have both WebP widths. Preserve external and CMS URLs as-is.
const localPreview = /^\/assets\/images\/(cheetah-showcase|(?:apex|cheetah-lite|cheezify|kinetix|lumina|novagrowth|pulserank|restromaster|viddmate)-preview)\.(?:jpg|webp)$/;

export function isProjectArt(src?: string | null) {
  const name = src && localPreview.exec(src)?.[1];
  return !!name && !/^(kinetix|lumina|apex)-/.test(name);
}

export function ProjectImage({ src, alt, sizes, ...props }: ImgHTMLAttributes<HTMLImageElement> & { src: string; alt: string; sizes: string }) {
  const name = localPreview.exec(src)?.[1];
  if (!name) return <img src={src} alt={alt} decoding="async" {...props} />;
  const file = '/assets/images/' + name;
  const width = isProjectArt(src) ? 789 : name.startsWith('apex-') ? 1376 : 1080;
  const version = isProjectArt(src) ? '?v=2' : '';
  return (
    <picture style={{ display: 'contents' }}>
      <source type="image/webp" sizes={sizes} srcSet={file + '-640.webp' + version + ' 640w, ' + file + '.webp' + version + ' ' + width + 'w'} />
      <img src={src + version} alt={alt} decoding="async" {...props} />
    </picture>
  );
}
