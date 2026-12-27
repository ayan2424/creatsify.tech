// Software WebGL advertises the same features as a GPU but can take seconds
// per frame for the full character. Check once, then release the probe.
let capability: 'accelerated' | 'software' | 'unavailable' | undefined;
export function renderingMode() {
  if (capability) return capability;
  try {
    const context = document.createElement('canvas').getContext('webgl2');
    if (!context) return capability = 'unavailable' as const;
    const info = context.getExtension('WEBGL_debug_renderer_info');
    const renderer = info ? context.getParameter(info.UNMASKED_RENDERER_WEBGL) : '';
    capability = /swiftshader|llvmpipe|softpipe|software rasterizer|microsoft basic render/i.test(renderer)
      ? 'software' : 'accelerated';
    context.getExtension('WEBGL_lose_context')?.loseContext();
  } catch {
    capability = 'unavailable';
  }
  return capability;
}
