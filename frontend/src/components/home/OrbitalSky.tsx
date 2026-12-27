'use client';

import { renderingMode } from '@/lib/rendering';
import { useEffect, useRef } from 'react';

// The visible hemisphere is solved analytically, with a tilted polar axis.
// Separate longitude offsets let the cloud deck move across the surface.
const fragment = `
precision highp float;
uniform sampler2D terrain, lights, clouds;
uniform vec2 size;
uniform float travel, time, day, compact;
void main() {
  vec2 uv = gl_FragCoord.xy / size;
  vec2 p = (uv - vec2(mix(1.01,.84,compact),-.90 + .13*travel))
         * vec2(mix(2.,1.12,compact),1.) / 1.52;
  float d = length(p);
  if (d > 1.11) discard;
  vec3 n = vec3(p, sqrt(max(0., 1.-dot(p,p))));
  float tilt = .48 + travel*.24;
  vec2 yz = mat2(cos(tilt),sin(tilt),-sin(tilt),cos(tilt))*n.yz;
  vec2 st = vec2(.69 + atan(n.x,yz.y)/6.283185 + time*.007 + .135*travel,
                 .5 - asin(clamp(yz.x,-1.,1.))/3.141593);
  vec3 land = texture2D(terrain,st).rgb;
  float city = texture2D(lights,st).r;
  float vapor = texture2D(clouds,st+vec2(time*.002,0.)).r;
  float sun = exp(-abs(p.x+.555)*8.);
  float rim = exp(-abs(1.-d)*19.);
  vec3 blue = mix(vec3(.065,.29,.85),vec3(.22,.64,1.),day);
  vec3 dusk = vec3(.01,.034,.094)+land*vec3(.21,.34,.52)+city*vec3(1.55,1.,.54);
  vec3 noon = land*vec3(1.,1.2,1.32)+vec3(.012,.16,.29);
  vec3 earth = mix(dusk,noon,day);
  earth += vapor*mix(vec3(.23,.4,.6),vec3(.65,.67,.74),day);
  earth *= .42+.46*day+.34*rim+.31*sun;
  vec3 color = earth + blue*rim*(.53+.36*sun);
  color += vec3(.48,.8,1.)*exp(-abs(d-1.)*175.);
  if (d>1.) color=blue+vec3(.69,.83,1.)*exp((1.-d)*120.);
  color += mix(vec3(.38,.85,1.),vec3(1.,.8,.56),day)*sun*sun*exp(-abs(1.-d)*36.)*1.9;
  float alpha = d<1.?1.:exp((1.-d)*42.);
  color = mix(mix(vec3(.024,.039,.07),vec3(.97,.98,1.),day),color,smoothstep(0.,.20,uv.y));
  alpha *= mix(smoothstep(.38,.61,uv.x),1.,compact);
  gl_FragColor = vec4(color,alpha);
}`;

function globe(canvas: HTMLCanvasElement, maps: HTMLImageElement[]) {
  const software = renderingMode() === 'software';
  const gl = canvas.getContext('webgl', { antialias: false, depth: false, premultipliedAlpha: false, powerPreference: 'low-power' });
  const program = gl?.createProgram();
  if (!gl || !program) return;
  function compile(type: number, source: string) {
    const shader = gl!.createShader(type);
    if (!shader) return;
    gl!.shaderSource(shader, source);
    gl!.compileShader(shader);
    gl!.attachShader(program!, shader);
    gl!.deleteShader(shader);
  }
  compile(gl.VERTEX_SHADER, 'attribute vec2 p; void main(){gl_Position=vec4(p,0.,1.);}');
  compile(gl.FRAGMENT_SHADER, fragment);
  gl.linkProgram(program);
  if (!gl.getProgramParameter(program, gl.LINK_STATUS)) {
    gl.deleteProgram(program);
    return;
  }
  gl.useProgram(program);
  const buffer = gl.createBuffer();
  gl.bindBuffer(gl.ARRAY_BUFFER, buffer);
  gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1,-1,3,-1,-1,3]), gl.STATIC_DRAW);
  const point = gl.getAttribLocation(program, 'p');
  gl.enableVertexAttribArray(point);
  gl.vertexAttribPointer(point, 2, gl.FLOAT, false, 0, 0);
  const uniform = (key: string) => gl.getUniformLocation(program, key);
  const textures = maps.map((map, i) => {
    const texture = gl.createTexture();
    gl.activeTexture(gl.TEXTURE0 + i);
    gl.bindTexture(gl.TEXTURE_2D, texture);
    gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGB, gl.RGB, gl.UNSIGNED_BYTE, map);
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
    gl.generateMipmap(gl.TEXTURE_2D);
    gl.uniform1i(uniform(['terrain','lights','clouds'][i]), i);
    return texture;
  });
  const travel = uniform('travel'), time = uniform('time'), day = uniform('day');
  const resize = new ResizeObserver(([{contentRect: rect}]) => {
    const factor = Math.min(devicePixelRatio, (software ? 660 : 1440) / rect.width, software ? 1 : 1.65);
    canvas.width = Math.round(rect.width * factor);
    canvas.height = Math.round(rect.height * factor);
    gl.viewport(0,0,canvas.width,canvas.height);
    gl.uniform2f(uniform('size'), canvas.width, canvas.height);
    gl.uniform1f(uniform('compact'), Number(matchMedia('(max-width:760px)').matches));
  });
  resize.observe(canvas);
  canvas.dataset.active = 'true';
  let frame = 0, last = 0, seconds = 0, previous = -1, visible = false;
  function render(now: number) {
    frame = requestAnimationFrame(render);
    const position = window.scrollY;
    if (now - last < (software ? 83 : 40) && position === previous) return;
    previous = position;
    seconds += Math.min(now-last, 240)/1000;
    last = now;
    gl!.uniform1f(time, seconds);
    gl!.uniform1f(travel, Math.min(1, position / Math.max(1,canvas.clientHeight)));
    gl!.uniform1f(day, Number(document.documentElement.dataset.theme === 'light'));
    gl!.clear(gl!.COLOR_BUFFER_BIT);
    gl!.drawArrays(gl!.TRIANGLES, 0, 3);
  }
  const toggle = () => {
    cancelAnimationFrame(frame);
    if (visible && !document.hidden) frame = requestAnimationFrame(render);
  };
  const observer = new IntersectionObserver(([entry]) => { visible = entry.isIntersecting; toggle(); });
  observer.observe(canvas);
  document.addEventListener('visibilitychange', toggle);
  return () => {
    cancelAnimationFrame(frame);
    delete canvas.dataset.active;
    document.removeEventListener('visibilitychange', toggle);
    observer.disconnect();
    resize.disconnect();
    textures.forEach(texture => gl.deleteTexture(texture));
    gl.deleteBuffer(buffer);
    gl.deleteProgram(program);
    gl.clear(gl.COLOR_BUFFER_BIT);
  };
}

export function OrbitalSky() {
  const ref = useRef<HTMLCanvasElement>(null);
  useEffect(() => {
    const canvas = ref.current!;
    const motion = matchMedia('(prefers-reduced-motion: reduce)');
    let dispose: (() => void) | undefined, revision = 0;
    async function start() {
      const ticket = ++revision;
      dispose?.();
      dispose = undefined;
      if (motion.matches || renderingMode() === 'unavailable') return;
      const maps = ['terrain','lights','clouds'].map(name => {
        const image = new Image();
        image.src = '/sky/' + name + '.webp';
        return image;
      });
      try {
        await Promise.all(maps.map(map => map.decode()));
        if (revision === ticket) dispose = globe(canvas, maps);
      } catch { /* Keep the static sky if the textures are unavailable. */ }
    }
    start();
    motion.addEventListener('change', start);
    canvas.addEventListener('webglcontextrestored',start);
    return () => {
      revision++;
      dispose?.();
      motion.removeEventListener('change', start);
      canvas.removeEventListener('webglcontextrestored',start);
    };
  }, []);
  return <div className="hero-sky" aria-hidden="true"><i /><i /><canvas ref={ref} /></div>;
}
