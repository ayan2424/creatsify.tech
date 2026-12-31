# Fluffy V7 release reference

Keep the owner's original V7 Blender and GLB files and the corrected pair outside the public document root. File fingerprints are in [the V7 manifest](../tests/fluffy-v7.json). The corrected GLB matches the export used for the six website variants. The current web files retain their original geometry and artwork.

Run `node --test tests/fluffy-v7.test.mjs` before replacing any file. Compare front, profile, rear, closed mouth and raised palm to the approved render before updating the fingerprints. Use the full model for the primary interactive experience. Head-only and shorter gesture sets intentionally omit parts and tracks.

For this release Blender reported 27 rig tracks and 27 facial tracks. The Close shape key followed 0, 1, 0, 1, 0 at frames 1, 37, 76, 123, 145. The camera-facing palm component exceeded 0.97 in both high fives, Wave, Cheer and Celebrate. The packed artwork matches the approved chest and rear exports. The profile and back views show the hood, hem, crown, headset and shoe silhouette. The V7 files did not need another geometry edit.

Keep both the PNG and WebP textures. Lite reduces large texture dimensions and uses the same gestures as its corresponding full variant. Compare image formats and byte budgets as well as mesh and clip counts on each update.

## Gesture checks

Run `node --experimental-strip-types --test tests/fluffy-gestures.test.mjs` with Node 22.6+ to check repeat suppression and seasonal boundaries. Hero startup uses the Umm al-Qura calendar in Karachi time, with a nod during Ramadan and a celebration on 1–3 Shawwal and 10–12 Dhu al-Hijjah. Local moon sightings can differ. Unsupported calendars use the regular greeting. The choice is evaluated when the 3D hero starts.

Project selection, form failure or acceptance, and human handoff update the nearest character. On the staff sign-in and client onboarding screens Fluffy switches poses with touch, Enter or Space without starting WebGL. The private screens never pass account or form data to the player.
