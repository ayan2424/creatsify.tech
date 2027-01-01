# Fluffy V7 release reference

Keep the owner's original V7 Blender and GLB files and the corrected pair outside the public document root. File fingerprints are in [the V7 manifest](../tests/fluffy-v7.json). Use the `hemBlink` pair for the current web release. The `original`, `corrected` and `headset` pairs identify earlier versions.

## V7.2 shirt and eyelids

The white panel has a single lower edge. The torso sits inside it as the character moves. Inspect the front and a three-quarter wave for extra horizontal ridges or fur poking through. The open eyes keep their original shape. At half closure, the lid fold and lash follow the iris. At full closure, the lashes curve up with the cheeks and a slight smile. Compare 0%, 50%, 80% and 100% closure, then check Sleep and Giggle. Check both sides in profile for detached lashes.

The reloaded Blender vertex positions and edited shape keys match the source GLB within 0.0000011 model units. All 27 clips and the headset are preserved. Cache revision 7.4 covers the six web models, player, poses and greeting loops. Run `FLUFFY_SOURCE_DIR=/path/to/private/files node --test tests/fluffy-v7.test.mjs` to include both Drive originals for this revision.

## V7.1 headset revision

Both cups, hinges and badges share a level axis. With the head at rest, the neutral outer ring plane normal has 0° vertical tilt on either side (previously 9.82°). The overall headset span is 7.18% narrower. The microphone uses the original 55 cross-sections aligned to a single cubic curve between the capsule and its socket. The maximum direction change between consecutive segments fell from 7.84° to 2.16°. Compare the front, rear, side and waving poses. Check that both audio badges remain flush, the headband meets the hinges, and the boom remains attached at each end.

The source GLB and reloaded Blender file agree on the 49,292 headset vertices and both 728-vertex badges. All unrelated mesh accessors, animation data and 22 embedded images matched the previous GLB. The six web variants, posters, 64-frame loops and review video were regenerated. Cache revision 7.3 updates the player and its media together. Check an existing browser profile after deployment. To verify the private pair, set `FLUFFY_SOURCE_DIR` to its directory when running the test below.

Run `node --test tests/fluffy-v7.test.mjs` before replacing any file. Compare front, profile, rear, closed mouth and raised palm to the approved render before updating the fingerprints. Use the full model for the primary interactive experience. Head-only and shorter gesture sets intentionally omit parts and tracks.

For this release Blender reported 27 rig tracks and 27 facial tracks. The Close shape key followed 0, 1, 0, 1, 0 at frames 1, 37, 76, 123, 145. The camera-facing palm component exceeded 0.97 in both high fives, Wave, Cheer and Celebrate. The packed artwork matches the approved chest and rear exports. The profile and back views show the hood, hem, crown, headset and shoe silhouette.

Keep both the PNG and WebP textures. Lite reduces large texture dimensions and uses the same gestures as its corresponding full variant. Compare image formats and byte budgets as well as mesh and clip counts on each update.

## Gesture checks

Run `node --experimental-strip-types --test tests/fluffy-gestures.test.mjs` with Node 22.6+ to check repeat suppression and seasonal boundaries. Hero startup uses the Umm al-Qura calendar in Karachi time, with a nod during Ramadan and a celebration on 1–3 Shawwal and 10–12 Dhu al-Hijjah. Local moon sightings can differ. Unsupported calendars use the regular greeting. The choice is evaluated when the 3D hero starts.

Project selection, form failure or acceptance, and human handoff update the nearest character. On the staff sign-in and client onboarding screens Fluffy switches poses with touch, Enter or Space without starting WebGL. The private screens never pass account or form data to the player.

## Adaptive loading

Each body player reads the same compressed bytes for its quality level. The page retains at most one lite and one full body blob. Each frame parses its own buffer, then owns its scene, gestures and renderer. Head-only chat uses separate assets. A failed download clears the matching cache entry so a retry can fetch a fresh copy.

Current body sizes are 10,436,144 bytes for lite and 13,581,256 for full. These earlier P6 measurements are the comparison baseline.

| Body | File bytes | Embedded PNG and WebP bytes | Median frame interval | JS heap |
| --- | ---: | ---: | ---: | ---: |
| web-lite | 10,440,856 | 4,431,748 | 920.5 ms | 65.0 MiB |
| web | 13,585,760 | 7,500,714 | 780.1 ms | 71.8 MiB |

These are Chromium SwiftShader observations at 280 × 310. CPU rendering was slow on both variants. The heap sample excludes GPU allocations. Measure real-device frame times separately before setting performance expectations. Both renders retained the V7 artwork.

To check the portfolio integration, use mobile emulation with reduced motion, disable HTTP caching and inspect GLB requests. Expect a poster until a tap, then a single lite body download. Switch tabs, return, scroll the hero offscreen for over 6.5 seconds and come back. Drawing should pause while hidden and the remounted hero should reuse the first download. Simulate context loss using WEBGL_lose_context in a test browser. Expect the poster while lost, then the character on restoration or a retry button after eight seconds. Also check an interrupted download and a fresh tap. Repeat on a hardware-accelerated desktop with motion allowed.
