'use client';
import {useState, useCallback} from 'react';
import type { ProjectItem } from '@/types/creatsify';
import type { ImgHTMLAttributes } from 'react';

// Bundled previews have two widths. CMS uploads advertise only the sizes present on disk.
const localPreview = /^\/assets\/images\/(cheetah-showcase|(?:apex|cheetah-lite|cheezify|kinetix|lumina|novagrowth|pulserank|restromaster|viddmate)-preview)\.(?:jpg|webp)$/;

export function isProjectArt(src?: string | null) {
  const name = src && localPreview.exec(src)?.[1];
  return !!name && !/^(kinetix|lumina|apex)-/.test(name);
}

type Props = ImgHTMLAttributes<HTMLImageElement> & {
  src:string; alt:string; sizes:string; variants?:ProjectItem['image_variants'];
};

const heights: Record<string,number> = {
  'apex-preview':768, 'cheetah-lite-preview':512, 'kinetix-preview':720, 'lumina-preview':696,
  'novagrowth-preview':486, 'pulserank-preview':502, 'restromaster-preview':512, 'viddmate-preview':502,
};

export function ProjectImage({src, alt, sizes, variants, ...props}:Props) {
  const [failed, fail] = useState('');
  const name = localPreview.exec(src)?.[1];
  const width = name ? isProjectArt(src) ? 789 : name.startsWith('apex-') ? 1376 : 1080 : variants?.width;
  const height = name ? heights[name] || 476 : variants?.height;
  const file = '/assets/images/' + name;
  const version = isProjectArt(src) ? '?v=2' : '';
  const webp = name ? file + '-640.webp' + version + ' 640w, ' + file + '.webp' + version + ' ' + width + 'w' : variants?.webp;
  const fallback = name ? file + '.jpg' + version : variants?.fallback || src;
  // A cached failure can fire before React attaches its error listener.
  const checkSource = useCallback((image:HTMLImageElement | null) => {
    if (webp && image?.complete && image.currentSrc && !image.naturalWidth) fail(src);
  }, [webp, src]);
  return (
    <picture style={{ display: 'contents' }}>
      {webp && failed!==src && <source type="image/webp" sizes={sizes} srcSet={webp} />}
      <img {...props} ref={checkSource} width={width || props.width} height={height || props.height}
        src={fallback} alt={alt} decoding="async" onError={event=>{
          if (webp && failed!==src) fail(src);
          else props.onError?.(event);
        }} />
    </picture>
  );
}
