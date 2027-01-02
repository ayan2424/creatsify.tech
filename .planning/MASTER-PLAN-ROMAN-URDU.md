# Creatsify ka master plan

Version 1.31

[Roadmap](ROADMAP.md) · [Taraqqi](STATE.md) · [Faislay](DECISIONS.md) · [History](CHANGELOG.md)

**Maqsad** — Duniya bhar ke clients services samjhein, agency ko hire karein, software khareedein aur apna project sambhalein. Staff aik agency chalata hai. Team profiles aur clients ke private records default mein share nahi hote.

**Plan kaise parhein** — Ye maalik ke liye Roman Urdu copy hai. English implementation plan mein bhi yahi kaam hain. Pehle se hui Next.js staff migration ka record alag hai. Planned mein mojooda cheez ko behtar karna ya jaanchna bhi shamil hai. Audit ke numbers misaal hain, code mein fix nahi karne.

## Kaam ka tareeqa

1. STATE, dono plans aur milestone ki checklist se shuru karein. Local changes bachayein, main ko fast-forward karein aur pehle mojooda rawayya dekhein. Jahan dastiyab ho GSD aur mutaliqa design, accessibility, Next.js ya 3D guidance use karein.

2. Maalik ki nayi hidayat dono copies mein aik hi commit mein aaye. Version, IDs, tarteeb, ahmiyat, dependencies, matlab, test aur status aik hon. Purane number badlay baghair P2.3A jaisi ID dein. Dono zabanain khud parhein aur staging ke baad node tools/check-plans.mjs --staged chalayein. Faislay, roadmap, checklist, history aur progress update karein.

3. Har alag test hone wali tabdeeli ka alag commit ho. Bara kaam code se pehle taqseem karein. Alag test data par jaanchein. git add . ke baad staged diff mein secrets aur ghair mutaliqa files dekhein. main ko origin aur old-creatsify par push karein, dono SHA milayein, aaPanel webhook aur live routes dekhein, phir creatsify-p0.1 jaisa release tag dono par verify karein. Jo verify na ho saaf batayein.

4. Nateeja, design ki screenshots, khatra, wapsi ka tareeqa aur agla qadam batayein. Har bare milestone par maalik ke review ke liye rukein. Wapsi ke liye git revert, tests aur dono push karein. Database mein pehle izafa karein. Data hatane se pehle verified backup aur saaf ijazat lein. Bheje messages aur payments ka hisaab alag milayein.

## Technical hudood

- Public, staff aur client ki tamam screens Next.js App Router, React aur TypeScript mein hon. PHP 8.4 custom MVC sirf JSON, validation, permissions, setup, jobs aur webhooks sambhale. MySQL ya MariaDB par PDO prepared queries hon. Purani API chalti rahe. Typed clients, module permissions, record ki had aur audit rakhein.

- Zaroorat par /api/v1/ aur /api/v1/admin/ mein commerce, finance, analytics, inbox aur ai barhayein. /api/v1/client/ verified clients aur /api/webhooks/ providers ke liye rakhein. Secrets server par hon. Business modules aur integrations admin ki marzi se on hon aur setup ke baghair bhi site chale.

- aaPanel par /www/wwwroot/creatsify.tech mein aik checkout rakhein. Nginx ka root /public aur Config aur URL rewrite alag rahen. PM2 creatsify-frontend frontend/ ko 127.0.0.1 port 3010 par Nginx aur Cloudflare ke peechay chalaye. PHP routing, SSL aur GitHub webhook bachayein.

- Website ki English professional ho, dono themes, reusable components, gol buttons aur apne dialogs hon. Official logo aur durust V7 bachayein. Blender, Three.js, WebGL, GSAP, Motion aur Lenis jahan zaroori hon use karein. Courier d57c242 ki reporting aur actions aur TeddyStore ebc2ee8 ke filters, attribution aur commerce se agency ke liye seekhein.

- Zaroorat ke mutabiq badlay pages 320, 360, 390, 430, 768, 1024, 1440 aur 1920 px par Chromium, WebKit aur Firefox mein dekhein. Jo asal mein test hua woh likhein. Keyboard, touch, slow device, kam motion, dono themes, loading, khali haalat, kamyabi, error aur recovery check karein.

**Events ka usool** — Purane naam aik dafa milayein. WhatsApp click bahar jane ka irada hai. Conversion sirf server ke tasdeeq shuda nateeje par ginein.

`page_view` `service_selected` `work_opened` `package_selected` `brief_started` `inquiry_accepted` `whatsapp_clicked` `chat_started` `handoff_requested` `first_staff_reply` `checkout_started` `purchase_verified` `project_won`

## M00 — Plan aur release ki history

### M00 [done] Dono zabanon mein handover

Dono plans, roadmap, har phase ki checklist, faislay, progress, release notes aur sync check repo mein rakhein. Migration ke purane checks bachayein aur component guide theek karein.

**Jaanch** — Jaan boojh kar farq daal kar check karein. Links, tests, build, live routes aur Git refs verify karein.

## P0 — Live website ke zaroori kaam

### P0.1 [done] Har jagah aik hi qeemat

**Tabdeeli** — CMS ki qeemat, optional UTC offers, availability aur checkout mode catalogue, Fluffy aur license form mein lag gaye. Service estimator alag hai. Offer expiry, badli qeemat, unavailable items, purane links aur paanch routes 360 aur 1440 px par check kiye. Purane orders aur quotes mehfooz hain.

Audit mein Cheetah Lite $99 aur form mein $49 tha, Cheezify $99 aur form mein $59 tha. Enterprise dono jagah $99 tha. Home, footer, store, detail, preview, contact, estimate aur Fluffy ko CMS se published product ki ID, currency, qeemat, availability aur checkout mode milein. Purane orders aur manzoor quotes mehfooz rahein. Tabdeeli aur offer khatam hone par cache taza ho.

**Jaanch** — Aik qeemat badal kar sab jagah, purane links, unavailable software aur purani quotes dekhein.

### P0.2 [active] Official Gumroad se khareedari

**Tabdeeli** — Gumroad product mapping, license terms, checkout modes aur server se tasdeeq wala ledger lag gaya. Ghalat link, seller, duplicate aur refund local test huay. Mobile par paanchon links khali thay aur inquiry mili. Provider account aur asli event ki jaanch abhi baqi hai. Koi access jari nahi hua.

Har product ka official checkout link aur provider ID set karein. Settings ke mutabiq Buy, Request ya Unavailable dikhayein. License aur sharaait wazeh hon. Server Gumroad se tasdeeq ke baad hi access de. Refund par access wapas lene ka record ho.

**Jaanch** — Test setup mein ghayab link, do baar event, ghalat tasdeeq aur refund check karein.

### P0.3 [done] Tasdeeq shuda rabtay

**Tabdeeli** — WhatsApp ke liye maalik ki tasdeeq zaroori hai. Sample aur internal numbers public nahi honge. Email, social links, waqt aur pata check kiye. Teen mobile pages par alternate rabta test hua. WhatsApp dikhane ke liye asli number ki tasdeeq baqi hai.

Sample 923000000000 hataein. Public WhatsApp E.164 format mein ho aur internal alerts ka number alag ho. Email, social links, waqt, pata aur service ki haalat check karein. Rabtay ka doosra rasta dein.

**Jaanch** — Khali, ghalat aur verified settings ke sath footer, links, chat aur metadata dekhein.

### P0.4 [done] Asli reviews aur daawon ki tasdeeq

**Tabdeeli** — Ab har review, media aur case link ke liye saboot aur ijazat chahiye. Purane reviews jaanch tak private hain. Banawati daaway, public private fields, sample seeding aur rating cap hata diye. Manual invitation, zero, aath perfect, mixed ratings, wapsi aur chaar mobile views test huay. Purane saboot ka owner review baqi hai.

Aath reviews sample se milte thay. Live par sample khud se add na hon. Mashkook entries delete kiye baghair review ke liye alag rakhein. Saboot, approval aur tasveer ki ijazat lein. Illustration ko wazeh likhein. 4.95 ki limit hataein jis se aath 5-star reviews ka score 4.9 tha. Ginti, distribution, schema, project ke nataij aur purchase links milayein. Invitations, spam control, video aur case studies rakhein.

**Jaanch** — Zero, aath perfect aur mixed approved ratings, review hatana aur photo ki ijazat wapas lena check karein.

### P0.5 [active] Inquiry mehfooz karna

**Tabdeeli** — Contact aur support dispatch se pehle aik martaba save hote hain. Retry par wohi receipt milti hai. Turnstile optional hai. Rollback, provider failure aur mobile draft retry test huay. Do live mobile loads 200 thay aur background error nahi mila. Purane 503 ki wajah ke liye server aur CDN logs chahiye. Live Turnstile test baqi hai.

Mobile Contact par background mein do 503 aaye. Form submit ko alag check karein. Next prefetch, service worker, CDN aur origin logs dekhein. Draft, estimator aur Plan with Fluffy ki maloomat bachayein. Notification se pehle record aik baar save ho. Contact aur support par retry, rate limit, honeypot aur optional Turnstile dein.

**Jaanch** — Do clicks, internet band aur provider fail hone par sirf aik record save hona chahiye.

### P0.6 [active] PWA aur search

**Tabdeeli** — Public manifest ka type, worker revalidation, reconnect update aur www sitemap links theek kiye. Local Nginx, dono apps, offline recovery aur headers pass huay. Live sitemap ke 23 pages, titles aur social images dekhe. Edge cache, purana aaPanel rule, installed device upgrade aur Search Console baqi hain.

Public manifest ka type application/manifest+json ho. Service worker ki chaar ghantay ki cache ko har update par dobara check karein. Public aur staff installs alag, offline recovery sahi aur private data cache se bahar ho. Robots, www sitemap, canonical, redirects, titles, social images, schema, links aur Search Console indexing dekhein.

**Jaanch** — Naya aur purana install, offline logout, reconnect aur public URLs ka crawl check karein.

### P0.6A [done] Service worker ki delivery

P0.6 ke baad bhi CDN JavaScript ko chaar ghantay cache kar raha tha. Wohi worker baghair extension ke no-store route se purane scope par dein. Purane installs ki file bhi rakhein.

**Jaanch** — Worker headers, activation, offline privacy aur reconnect ke baad wapsi check karein.

### P0.7 [done] Access aur session ki jaanch

**Tabdeeli** — Local HTTP par owner, admin, editor, assigned role, inactive aur guest test huay. CSRF, rotation, MFA dobara istemal, reset, upload aur export ki rok pass hui. Session expiry aur files ke tests aur CMS photo path theek kiye. Production login use nahi hua. Naye worker par live no-store bhi mil gaya.

Owner, admin, editor, custom, assigned, disabled aur guest access check karein. Super Admin har module ke actions aur records ki had tay kare. Owner ka access bachayein. CSRF, Argon2id ya bcrypt fallback aur rehash, session rotation, idle expiry, revocation, optional TOTP aur aik baar ke recovery codes jaanchein. Uploads, files aur exports ka audit ho.

**Jaanch** — API aur screen se mana kiye actions, doosron ke records, expired session aur code dobara chalana test karein.

### P0.8 [active] Server aur worker ki tayyari

**Tabdeeli** — Read-only readiness, build revision, webhook jaanch aur encrypted backup mein dono upload folders shamil kiye. Saat local deploy tests, worker heartbeat, Composer, CSV, XLSX aur PDF mein 1,100 rows aur 52 tables restore check huay. Production PM2, cron, keys, provider delivery aur restore ki host par tasdeeq baqi hai.

PHP, Node, Composer, PM2, cron, deploy lock, retry, SHA aur failures dekhein. Staging mein kam permissions ke sath deploy karein. CSV, XLSX, PDF, bare exports, worker heartbeat, encrypted restore aur SMTP, SMS, WhatsApp, backup aur newsletter ki tayyari check karein.

**Jaanch** — Build fail karke recovery azmayein. Jis server ya provider ka access na ho uska check pending likhein.

## P1 — Staff dashboard aur reports

### P1.1 [done] Mushtarka design

**Tabdeeli** — Glass aur controls ki shared styling, menu focus, notifications drawer, search focus, band hone wale messages aur retry shamil hain. Local Chromium par 320 aur 1440 px, dono themes, kam motion, keyboard aur session fail hone ke baad retry check kiya. Build aur types pass huay.

Dono themes mein glass panels, sidebar aur topbar ke gol kinare, faaslay, buttons aur controls aik jaisay hon. Tooltip, apna dialog, drawer, toast, skeleton, khali screen aur error retry dobara istemal karein. Browser alerts aur zyada pills se bachein.

**Jaanch** — 320px, keyboard focus, kam motion, loading, failure aur retry dekhein.

### P1.2 [done] Pehle analytics

**Tabdeeli** — Traffic filters aur saved chart settings workload cards se pehle hain. Team ki allocation, chats, ruke huay tasks aur alerts alag hain. Worker aur audit ki tafseel sirf Super Admin ko milti hai. Maali totals P2 tak chhupe rahenge. Chromium 320–1920 px, chaar roles, build aur types ke tests pass huay.

Pehle title, dates aur filters, phir traffic aur source charts, uske baad rangin KPI cards par asli trends, chhotay graphs aur tafseel kholne ki sahulat ho. Zaroori kaam, pipeline, revenue, workload, guftagu, activity, alerts, health aur saved preferences dikhayein.

**Jaanch** — Mobile ki tarteeb aur role ke totals asli, khali aur dair se aane wale data par dekhein.

### P1.3 [active] Privacy ke sath analytics

**Tabdeeli** — Ijazat, uski wapsi, DNT/GPC, bot filters, purane event names, pehla source, pages, browser, dobara visit ka andaza aur service, package, chat, handoff aur checkout ki ginti shamil hai. traffic_context aur traffic_sessions ki collation utf8mb4_unicode_ci par barabar ki gayi aur server se tasdeeq shuda nataij (first_staff_reply, purchase_verified, project_won) permission ke sath visitor attribution se alag jor diye gaye. Local PHP aur Chromium pass huay. GeoIP, campaign list aur 90 din ki safai ke liye server setup baqi hai.

Sessions, views, wapas aane wale browser ka andaza, taqreebi ilaqa ya unknown, device, OS, browser, landing, exit, depth, UTM aur pehla source record karein. Bots aur previews alag hon. Consent, DNT, GPC aur data rakhne ki muddat ka khayal ho. Neeche diye events use karein.

**Jaanch** — Opt-out, pehchan chupana, duplicate events aur verified conversions jaanchein.

### P1.4 [done] Interactive reports

**Tabdeeli** — Area, bars aur tables ke saath line, pie, donut aur radial views shamil hain. 12 reports mein pehla aur aakhri page, ilaqa, pehli service aur inquiry rate milta hai. Baghair record wale din alag dikhte hain. SQL aur Chromium mein filters, bari view, khaali results aur dono CSV totals check huay. Build aur types pass huay.

Area, line, bar, donut, pie aur radial charts par mushtarka filters, muqabla aur live views hon. Shehr, mulk, sources aur pages ki ranking, funnel ki tarteeb, service conversion, full screen, table aur export dein.

**Jaanch** — Export, graph aur table milayein. Ghayab din aur zero ko alag dikhayein.

### P1.5 [done] Karobari nataij

**Tabdeeli** — `/api/v1/admin/business` aur `/admin` par chhe hafton ya mahinon ki sargarmiyon ke saath P2 ledger ki asli maali reports chalu kar di gayin. Har currency alag dikhti hai: wasool shuda raqam (invoices minus refunds aur tasdeeq shuda Gumroad sales), baqaya aur overdue balance, recurring income aur schedules, ausat order, kharch, delivery labor cost, gross margin (unpriced ya ghair-ijazat waqt par chhupa rehta hai), tasdeeq shuda proposal jeet/haar/win rate aur ausat, client/service/source breakdowns, project munafa aur role ke mutabiq CSV export. Baghair ad-spend data ke ROI chhupa rehta hai. 21 isolated SQL/role checks, build, types aur aath widths par Chromium dark/light verification pass hui.

Client, service aur campaign ke hisaab se revenue, jeet, haar, ausat order, baqaya, recurring income, kharch, margin, ROI aur haftay ya maheenay ki reports dein. P2 ledger tayyar hone tak maali reports band rakhein.

**Jaanch** — Ledger, date range, currency aur role ki had se milayein. Ghair mojood numbers chupayein.

### P1.6 [done] Tables aur tez search

**Tabdeeli** — Ctrl/Cmd K par sirf ijazat wale pages aur paanch qisam ke records milte hain. Arrow keys aur session ke aakhri chhe records shamil hain. Search aur inquiry update par assignment dobara check hoti hai. Chromium mein mobile rows, columns, saved widths aur pagination pass huay. Local CSV, XLSX, PDF aur expiry tests pass huay. Live worker P0.8 mein verify hona hai.

Aik reusable table mein server pagination, rows per page, sorting, filters, columns dikhana, tarteeb, pin, width, saved views aur mobile actions hon. Bulk mein har row ki permission check ho. Print, CSV, XLSX, PDF, bare exports ki queue, history aur expiry dein. Ctrl/Cmd K se sirf allowed aur recent records keyboard se khulein.

**Jaanch** — Aakhri page, chupay columns, restricted data, expired download aur mobile par lambi rows azmayein.

## P2 — CRM, khareedari aur projects

### P2.1 [done] Lead se client tak

**Tabdeeli** — Inquiries ke board aur table mein ijazat ke mutabiq leads, stages ki settings, owner, source, score, raqam, imkaan, follow-up aur dair ke reminders hain. Lost ki wajah lazmi hai. Ek email wali duplicate inquiry review ke baad archive hoti hai aur restore tak ijazat wali history saath dikhti hai. Board ke liye MySQL 8 ya munasib MariaDB chahiye. Pipeline ke 15 tests, permissions, CSRF, production build, desktop drag aur table edit aur mobile merge review check kiye.

Kanban aur table mein nayi inquiry se qualification, discovery, proposal, baat cheet, won ya lost, active aur retained tak stages badal sakein. Drag, owner, source, score, value, imkaan, follow-up, haar ki wajah, reminder aur tasdeeq ke baad duplicate merge dein.

**Jaanch** — Takrao, merged history aur baghair ijazat stage tabdeeli check karein.

### P2.2 [done] Client ki poori history

**Tabdeeli** — Har client ke saath 30 tak izafi contacts, meeting aur call ka record aur har safhay par 10 entries ki timeline hai. Record ID se link hota hai. Module aur assignment ke mutabiq ginti, notes ka khulasa aur editing ki ijazat check hoti hai. Purani contact revision se save nahi hota. Database ke 14 tests, local roles, CSRF, production build aur Chromium desktop aur mobile flows check kiye. P2.3 se private proposal drafts client ke saath hain. P2.2A mein timeline aur har currency ki kul raqam shamil hai. Meeting ka sirf andarooni record banta hai, invitation nahi jata.

Contacts, timeline, meetings, notes, inquiries, projects, contracts, proposals, invoices, payments, support, khareedari, files, tasks aur ab tak ki total value aik jagah jorein. Androoni notes private rahein.

**Jaanch** — Assigned access aur jure records ke totals dekhein.

### P2.2A [done] Client ki history aur kul raqam

**Tabdeeli** — Client ki timeline mein muahiday, proposals, invoices, payments aur private file versions jore hain. Har currency ke liye refunds nikaal kar payments aur tasdeeq shuda Gumroad sales ki kul raqam dikhayi hai. Seller, buyer, product aur sale ID check hote hain. 25 local tests aur 8 Chromium sizes pass hue. Asal Gumroad tasdeeq ke liye seller setup baqi hai.

**Jaanch** — Assignment, download, refund aur aik hi sale ko dobara jorne ki jaanch karein.

### P2.3 [done] Proposals aur quotes

**Tabdeeli** — Staff client profile par proposal ka private draft aur naya version save kar sakta hai. Items khud darj hote hain. Fixed discount ke baad tax aik dafa round hota hai. Kaam ki tafseel, exclusions, revisions, milestones aur muddat bhi hain. Do decimal wali 10 currencies hain. Har version mein client aur raqam ki us waqt ki copy aur draft PDF hai. Permissions aur assignment lagaye. 20 tests, CSRF, build, desktop PDF aur mobile revisions check kiye. Templates ki versions P2.3A mein shamil hain. Catalogue P2.3B mein shamil hai. P2.3C mein email ki tasdeeq ke baad faisla shamil hai. P2.3D mein project banana shamil hai. P2.5 har manzoor version ko aik invoice se jorta hai.

Templates, items, discount, tax, currency, kaam, exclusions, revisions, milestones aur waqt ki versions rakhein. PDF aur limited muddat ka mehfooz link dein. Client manzoor, inkar ya tabdeeli maang sake. Manzoor version se project aur invoice banayein.

**Jaanch** — Purane links aur dobara conversion rokein.

### P2.3A [done] Proposal templates ki versions

Team templates dekhne, banane aur edit karne ki alag permissions hain. Naya template khaali khulta hai aur raqam ka hisaab drafts jaisa hai. Latest template talash karein, purani versions dekhein aur latest se proposal banayein. Client ki details khud se template mein nahi aati. Draft mein asal version ka record rehta hai.

**Jaanch** — 14 local tests mein aik waqt ki edits, privacy, permissions aur safhay check hue. Production build, Chromium desktop aur 320 px mobile checks pass hue.

### P2.3B [done] Proposal mein catalogue se items

Drafts aur team templates mein active service packages aur available software ke fixed prices talash kar sakte hain. Dollar ki raqam USD samjhi jati hai. Sirf quote ki currency ke items dikhte hain aur billing unit saath rehti hai. Save par price, tafseel, promotion aur availability dobara check hoti hai. Manual price alag se chunna hota hai. Purani versions ki raqam nahi badalti.

**Jaanch** — 16 local tests mein CMS prices, mukhtalif currencies, promotion ki muddat, safhay, permissions aur purani versions check huin. Production build, Chromium desktop, 320 px mobile, picker band karna aur draft ka total bhi check kiya.

### P2.3C [done] Tasdeeq ke saath proposal ka faisla

Ijazat wala staff naye version ka mehdood muddat ka link bana, badal ya band karke khud bhej sakta hai. Sharaait dikhane se pehle client ke email par code se tasdeeq hoti hai. Naam aur rai ke saath sirf aik faisla darj hota hai. Client manzoor, inkar ya tabdeeli ki darkhwast kar sakta hai. Manzoor proposal lock hota hai. Email ki tasdeeq ko qanooni dastakhat na samjhein.

**Jaanch** — 37 local checks mein muddat, code ki had, purane links, ijazat aur dohray faisle check kiye. Build aur staff aur client ke alag Chromium sessions 320 px samait pass hue. Local test inbox istemal hua. Asal SMTP ki jaanch baqi hai.

### P2.3D [done] Manzoor proposal se project

Tasdeeq shuda manzoor version se sirf aik martaba planning project banayein. Client, kaam, sharaait, poori raqam aur currency mehfooz rakhein. Project sirf ijazat walon ko dikhayein. Is se payment ya aamdani darj nahi hoti.

**Jaanch** — Local jaanch mein ijazat, manzoori, sharaait, raqam, dohra project aur rollback check kiye. Build aur login ke saath Chromium checks pass hue.

### P2.4 [done] Muahiday

**Tabdeeli** — Scope, NDA aur maintenance ke har version ka alag link, email tasdeeq aur marzi se naam likh kar dastakhat ki raza mandi hai. Purani manzoori mehfooz rehti hai. Client record par 30 din pehle renewal yaad dilate hain. 15 local tests aur Chromium ki 8 widths check ki hain. Asal email aur qanooni certification ki tasdeeq nahi hui.

Scope, NDA aur maintenance ki versions, manzoori ka saboot, renewal reminders aur optional approved e-signature rakhein.

**Jaanch** — Tabdeeli ke baad sign karne wala, version aur access dekhein.

### P2.5 [done] Bill aur hisaab

**Tabdeeli** — Staff manzoor proposal, milestone ya manual item se number wala invoice bana sakta hai. Payments, juzvi refunds, credits, kharch, tax, cancellation, reminders aur invoice, rasheed aur statement ki PDF shamil hain. 39 local checks aur 8 screen sizes par browser test pass hua. Asal mail nahi bheji. Har currency ka hisaab alag hai.

Number ke sath branded PDF invoices dein. Milestone, qiston, pending, paid, overdue, refund, cancellation, credit, receipt, kharch, tax, reminder aur statement sambhalein. Asli currency aur durust raqam rakhein.

**Jaanch** — Partial refunds aur alag currencies ka hisaab milayein.

### P2.6 [done] Marzi se payment ke tareeqay

**Tabdeeli** — Super Admin inquiry, manual transfer ya manzoor online providers chun sakta hai. Link ki muddat, payments ka milan, subscription aur maintenance ke liye staff ki manzoori se dobara invoice banana shamil hai. Khud se paisa nahi kata jata. 43 local checks, build aur 8 browser sizes pass hue. Merchant ki tasdeeq aur asal provider tests alag hain.

Custom kaam ka default manual invoice ya transfer aur software ka Gumroad ho. Sirf inquiry, invoice links, eligible international checkout, JazzCash, Easypaisa, subscriptions aur maintenance retainers optional hon. Har provider alag release ho. Settings, sandbox, chupay secrets, signature, raqam, currency, duplicate rokna, refund aur hisaab ki history dein.

**Jaanch** — Band provider, sandbox, ghalat raqam, duplicate aur be-tarteeb callbacks azmayein.

### P2.6A [done] Stripe par payment

**Tabdeeli** — Eligible merchants ke liye Stripe Checkout default band hai. Waqt, signature, order, mode aur har refund check hota hai. Stripe ke 31 aur payments ke 43 local tests pass hue. Merchant sandbox aur live approval baqi hain.

**Jaanch** — Asal charge ke baghair payment aur refund ki tasdeeq karein.

### P2.6B [done] JazzCash par payment

**Tabdeeli** — PKR JazzCash ke liye password ke baghair hosted MPAY ka option band halat mein shamil hai. Form aur signature ke 16 local tests pass hue. Chalane se pehle merchant profile, signed refund aur sandbox ki tasdeeq karein.

**Jaanch** — Ghalat merchant, currency, signature aur dohray events rokein.

### P2.6C [done] Easypaisa par payment

**Tabdeeli** — PKR ke liye optional hosted form aur server se tasdeeq ke baad payment aur poori wapsi darj hoti hai. 22 local tests pass hue. Stripe aur dono wallets band hain. Merchant profile, live callbacks aur sandbox accounts ki jaanch baqi hai. Easypaisa ki juzvi wapsi ka milan khud karna hoga.

**Jaanch** — Merchant ke order aur poori raqam ki tasdeeq karein. Sirf browser ki wapsi se payment na maanein.

### P2.7 [done] Project ki delivery

**Tabdeeli** — Task ki dependencies, workload, waqt, lagat, deadlines, private file versions, staff approval, discussion, handover checklist, project ki haalat aur retainers shamil hain. File ki had 2 MB hai. Margin ka andaza project ki qeemat se darj shuda mehnat ki lagat nikaal kar hai, baqi kharch alag hain. 47 local checks, private download, build aur 8 screen sizes pass hue.

Tasks, dependencies, workload, waqt, billable kharch, files ki versions, deadlines, baat cheet, approvals, handover checklist, haalat, margin aur retainers track karein.

**Jaanch** — Rukay tasks, revisions aur role ke mutabiq kharch dekhein.

## P3 — Client ka private portal

### P3.1 [done] Client ki pehchan

**Tabdeeli** — CRM se dawat dein. Signup pehle band hai. Khareedari se activation ke liye staff ki jori hui sale aur email ki tasdeeq chahiye. Local access aur aath screen sizes pass. SMTP, MFA key aur live dawat ki jaanch baqi hai.

/client ke login, activation, security, recovery, MFA aur devices staff se alag rakhein. Verified email par dawat ya khareedari aur email dono ka saboot lein. Public signup default band ho aur approval optional ho. Aik client ke kai contacts hon.

**Jaanch** — Expired dawat, doosray record ki ID, hataye gaye contact aur staff ki judai jaanchein.

### P3.2 [done] Client ka dashboard

**Tabdeeli** — Khali aur kai projects wale accounts ki jaanch pass. Aath sizes par Fluffy ki rehnumai aur band karne ki setting theek hain. Files P3.3 aur meetings P3.6 se aayengi.

Progress, aglay milestones, payments, approvals, meetings, messages, files aur support client ke hisaab se dikhayein. Pehli dafa Fluffy rehnumai kare.

**Jaanch** — Pehli visit, khali aur kai projects wala account dekhein.

### P3.3 [done] Mil kar kaam

**Tabdeeli** — Staff Delivery ke Files se manzoor files aur updates share kar sakta hai. Das local checks aur aath sizes pass. Download, access wapsi, comments aur version ke faislay jaanchay.

Timeline, design previews, version ke sath downloads, comments, revisions, approval, delivery ki tasdeeq aur client updates share karein.

**Jaanch** — Private files mehfooz aur approval usi version ka ho.

### P3.4 [done] Client ka hisaab

**Tabdeeli** — Tax, credit, payment aur refund ke baad P2 se hisaab mila. Invoice aur do receipt PDFs aur aath screen sizes jaanchay. Payment ke liye staff ka jaari kiya hua link chahiye. Asal payments band hain.

Manzoor quotes, contracts, invoices, on kiye payment tareeqay, baqaya, receipts, subscriptions aur renewals dikhayein.

**Jaanch** — Client ka balance P2 se milayein.

### P3.5 [done] Khareeda hua software

**Tabdeeli** — Library ke nau checks aur aath screen sizes pass. ZIP ki link aik dafa aur paanch minute tak chalti hai. Refund par tayyar link bhi band. Asal orders ke liye Gumroad events aur private release file ki setting chahiye.

Tasdeeq shuda orders par license, mehfooz download, versions, tabdeeliyan, docs, installation, upgrade aur support dein. Refund par access wapas lein.

**Jaanch** — Expired links, wapas liye orders aur allowed upgrades azmayein.

### P3.6 [done] Madad aur bookings

**Tabdeeli** — Support ke barah local checks aur aath screen sizes pass. Super Admin aadhe ghante ke slots deta hai. Har company ki teen aanay wali bookings ho sakti hain. Jawab aur booking ki khabar portal mein aati hai. Bahar ka calendar ya email istemal nahi hua.

Portal inbox, ticket priority, status, files, local waqt ka calendar, booking, waqt badalna, cancellation, notifications aur feedback dein.

**Jaanch** — Aik waqt ki do bookings, cancellation aur private files dekhein.

## P4 — Rabtay aur marketing

### P4.1 [done] Mushtarka inbox

**Tabdeeli** — Mushtarka inbox mein chat aur phone links ke sath email inquiries, portal projects aur tickets hain. Aath sizes par access, back, drawer, drafts aur scroll jaanchay. Bahar koi paigham nahi bheja.

Live chat, WhatsApp, SMS, email, portal aur tickets ke mojooda routes bachayein. Desktop par list, guftagu aur tafseel hon. Phone par aik waqt mein aik screen, back aur drawer dein.

**Jaanch** — Seedha link, back, scroll aur draft ka bachna dekhein.

### P4.2 [done] Saaf guftagu

**Tabdeeli** — Browser mein lambay links, keyboard, nakaam send ka draft, hawala, file aur aath sizes check kiye. Saved replies isi tab mein rehti hain. Client se juray tickets par 2 MB tak private upload hai.

Bubble ka contrast, tareekh, waqt, delivery, reply ka hawala, formatting, lamba matn, attachments, saved replies aur chhota composer behtar karein. Connection band ho to sahi batayein.

**Jaanch** — Lambay URLs, keyboard, failed send aur chhoti screen dekhein.

### P4.3 [done] Staff ko zimmedari

**Tabdeeli** — Aik hi waqt mein doosra claim reject hota hai. Transfer, release, private notes, tags, availability, archive, waqt ke targets aur responsive layout check kiye. Inbox assignment se CRM access nahi milta.

Guftagu lena, chhorna, transfer aur assign karna dein. Availability, internal notes, priority, tags, unread, archive, search, history aur pehle jawab aur hal ka waqt track karein.

**Jaanch** — Aik waqt ke do claims aur private notes check karein.

### P4.4 [done] Channels ka rabta

**Tabdeeli** — WhatsApp window aur opt-out, SMS units, der se aane wali receipts, signed events, duplicate aur ghair yaqeeni sends check kiye. Static Meta templates, provider keys aur USD estimates ki setup baqi hai. Live message nahi bheja.

Meta templates aur waqt ki had, Twilio aur local SMS, GSM-7 aur Unicode segments, SMTP, optional inbound, receipts, opt-out, rok, istemal aur kharch sambhalein. Mashkook send dobara bhejne se pehle check karein.

**Jaanch** — Duplicates, dair se receipt aur blocked numbers azmayein.

### P4.5 [done] Integration ki settings

**Tabdeeli** — Sirf Super Admin inbox modes, sandbox, TLS check, kharch, had aur provider ka faisla control kar sakta hai. Access, secrets, holds aur aath screen sizes check kiye. Live provider login aur worker ki tasdeeq baqi hai.

Har integration ka switch, guide, chupay credentials, connection test, sandbox, aakhri kamyabi, errors, retries, quota, worker aur webhook health, pause, resume aur audit dein.

**Jaanch** — Permission aur secrets chhupna check karein.

### P4.6 [done] Newsletter

**Tabdeeli** — Tags aur A/B drafts, consent history, approval ke baad unsubscribe aur dobara signup, signed feedback, suppression aur verified retry check kiye. Mobile SMS composer aur read state bhi check hue. Live delivery, worker aur conversion feed ki tasdeeq alag se baqi hai.

Do martaba razamandi, tags, segments, templates, preview, test, schedule aur approval dein. Unsubscribe, rok, bounce, complaint, consent record, results, conversion, A/B aur failed jobs sambhalein.

**Jaanch** — Schedule ke baad send se pehle unsubscribe azmayein.

## P5 — AI aur automation

### P5.1 [done] AI ka control

**Tabdeeli** — Default local guide hai. Super Admin OpenAI model aur rozana calls ki had tay karta hai. Band service, private data, budget, timeout aur aath screen sizes test kiye. Paid request nahi bheji.

Models aur providers optional hon. Budget, istemal, private data chupana, manzoor maloomat aur timeout par local jawab dein.

**Jaanch** — Band service, budget khatam aur timeout dekhein.

### P5.2 [done] Fluffy ki rehnumai

**Tabdeeli** — English aur Roman Urdu brief, current package qeemat aur support rehnumai shamil hain. Ghayab maloomat, badli qeemat, handoff aur consent banner aath widths par check kiye. Live alert nahi bheja.

Services aur packages batayein, zarooriyat lein, editable brief, approved estimate, FAQ, support aur insani madad dein. English ke sath doosri zaban optional ho. Qeemat, guarantee, nateeja ya waqt khud se na banayein.

**Jaanch** — Ghayab maloomat, badli qeemat aur handoff ki tafseel dekhein.

### P5.3 [done] Staff ki madad

**Tabdeeli** — CRM, support, delivery, traffic aur content ke liye 11 local drafts hain. Record access, mana kiye gaye actions, editing aur aath widths check kiye. Staff asal workflow mein matn check aur approve karega.

Jawab, khulasa, lead ki priority, proposal, zarooriyat, tasks, meeting notes, analytics, SEO, blog aur agla qadam draft karein. Send, publish ya maali kaam se pehle authorized approval ho.

**Jaanch** — Record ki had aur khud se send na hona dekhein.

### P5.4 [done] Automation banana

**Tabdeeli** — 14 triggers par team alerts, inquiry assignment aur approved welcome email ke options hain. Dry run, delay cancel, duplicate, retry, unsubscribe, access wapsi aur aath widths pass hue. Production worker aur mail provider ki tasdeeq alag hai.

Trigger, shart, dair, action aur nateeja set karein. Assignment, follow-up, bejawab chat, proposal expiry, invoices, deadlines, milestones, onboarding, reviews, renewal, escalation, payment failure aur welcome ke rules hon. Dry run, retry, history, duplicate rokna, consent aur band karna dein.

**Jaanch** — Event dobara chala kar aur delayed job waqt se pehle band karke dekhein.

## P6 — Website, CMS aur Fluffy

### P6.1 [done] Design ki jaanch

**Tabdeeli** — Dono themes mein 17 routes ki tasveerain leen. Mobile 404 par 578 px ka overflow theek kiya. Aath widths aur keyboard se jaanch ki.

Har page par tarteeb, matn, faasla, contrast, asli images, responsive layout, interactions, band rastay aur conversion dekhein.

**Jaanch** — Dono themes mein pehle aur baad ki tasveer rakhein.

### P6.2 [done] Hero aur homepage ki tarteeb

**Tabdeeli** — Software ab work ke baad aur sawal form ke neeche hain. Pehle se publish ki gayi tarteeb mehfooz hai. Dobara visit, poster, dono haath ke links aur buttons check kiye.

Pehli nazar mein services, faida aur agla qadam samajh aaye. Light theme ki apni roshni aur gehraai, Fluffy ke haathon par service chips, halki scroll aur pehli visit ka chhota loader ho. Earth hataein. Hero, technology aur bharosa, services, phir work, software, process, packages, verified reviews, Plan with Fluffy, contact, FAQ aur footer rakhein.

**Jaanch** — CTA, chips ke links, doosri visit aur slow loading par page ka na rukna dekhein.

### P6.3 [done] Kaam ki numaish

**Tabdeeli** — Preview, keyboard focus, Escape aur kam motion check kiye. Pehle ka layout samjhane ke liye wireframe hai. Client ki purani tasveer nahi mili.

Achi mockups, demos, scroll parallax, touch aur hover, pehle aur baad ka farq, verified case studies aur accessible previews dein.

**Jaanch** — Modal mein focus, Escape, focus ki wapsi aur kam motion check karein.

### P6.3A [done] Scroll par projects

**Tabdeeli** — Version 1.3 mein malik ki hidayat par preview popup hata diya. Dono pages par har screen mein aik project, chhoti detail aur case ka link hai. Touch, wapsi, filters, kam motion aur default menu check kiye.

P6.3 ka popup hata diya jaye. Home aur portfolio par har screen mein aik project ho. Chhoti detail tasveer ke saath aur phone par neeche aaye. Button se poora case khule. Demo aur muqabla detail page par rahein.

**Jaanch** — 3D scroll, category, keyboard, touch, wapsi aur kam motion check karein. Preview popup na khule.

### P6.4 [done] Andar ke pages

**Tabdeeli** — Har page ka agla qadam, login rehnumai aur error par wapsi behtar ki. Seedha link, foran wapsi aur offline retry check kiye. Live server band nahi kiya.

About, service, portfolio, store, pricing, review, journal, guided contact, support, privacy, login, 404, 500 aur offline screens har maqsad ke mutabiq hon. Transition ke dauran bhi action ho sake.

**Jaanch** — Seedha link, back, darmiyan mein page badalna aur recovery azmayein.

### P6.5 [done] CMS se publish karna

**Tabdeeli** — Draft, schedule, mansookhi, purani tarteeb, chhupay projects, profile ki ijazat aur editor check kiye. Menu, logo, credit aur tasveer ke controls shamil hain. Live worker ka waqt verify nahi hua.

CMS menu alag ho. Typed sections, tarteeb, visibility, draft, preview, version wapsi, schedule, optimized media, alt text, team, CV, portfolio, menu, brand, footer, SEO aur cache refresh dein. Chhupa hua aur unavailable alag hon.

**Jaanch** — Draft, waqt par publish aur purana version wapas lana dekhein.

### P6.6 [done] Footer

**Tabdeeli** — Newsletter aur links ke neeche safed logo aur us ke baad credit aur wapsi ka link rakha. Dono themes mein keyboard, spacing aur newsletter aath widths par check kiye.

Links aur newsletter ke neeche bara safed halka faded official logo beech mein rakhein. Credit aur Back to top us se neeche hon.

**Jaanch** — Contrast, line tootna aur keyboard se wapsi dekhein.

### P6.7 [done] Fluffy V7 ki shakal

**Tabdeeli** — Paanch angles, Blender ke 27 tracks, munh ka band hona, seedhi hatheli, logo aur chhay models check kiye. Durust V7 ki shakal aur frontend files qaim rakheen.

Durust Blender aur GLB ki history bachayein. Naram baal aur shoes, munh ka khulna band hona, seedhay headphones, chin, aik hem, saaf hood, uthi hatheli, official logo aur gestures qaim rakhein.

**Jaanch** — Front, side, peechay, idle aur uthi hatheli approved V7 se milayein.

### P6.8 [done] Mauqay ke mutabiq gestures

**Tabdeeli** — Project, form, chat, login aur onboarding par Fluffy ke ishare check kiye. Ramadan aur Eid ke liye Karachi waqt aur Umm al-Qura calendar hai. Maqami chand ki tareekh mukhtalif ho sakti hai.

Nazar, idle, tap, drag, high five, welcome, handoff, khushi, service selection, project, form feedback, onboarding, admin aur waqt ke mutabiq Eid ya Ramadan ke gestures dein.

**Jaanch** — Touch, error, dobara trigger aur event ki muddat dekhein.

### P6.9 [done] Device ke mutabiq 3D

**Tabdeeli** — Lite aur full model ki download dobara istemal hoti hai. Mobile poster, kam motion, tab ki wapsi, retry aur WebGL recovery Chromium par check ki. Software timings docs/fluffy-v7.md mein hain. Asli phone ki jaanch P7 mein hogi.

Taqreeban 10 MB lite aur 13 MB full ko madde nazar rakh kar shared progressive loading aur texture compression naapain. Nazar se bahar ya hidden tab mein rokein. WebGL recovery, mobile poster aur kam motion dein.

**Jaanch** — Frame time, memory, tab ki wapsi aur shakal ka muqabla karein.

## P7 — Release ka mayaar aur hifazat

### P7.1 [active] Raftaar aur stability

**Tabdeeli** — Pehli load ki JS 234 se 192 kB. 21 rastay aur aath widths check huin. Local Lighthouse LCP 5.6 s aur CLS 0. Ijazat par metrics jama hote hain. Asli phones, GPU aur field p75 baqi hain.

Asli traffic mein p75 LCP ≤2.5s, INP ≤200ms, CLS ≤0.1, desktop 60 fps aur kamzor device par 3D 30 fps maqsad ho. Lighthouse, bundle, fonts, images, lazy load, queries aur CDN naapain.

**Jaanch** — Asli iOS aur Android, JavaScript errors aur tootay links dekhein. Lab aur live numbers alag rakhein.

### P7.2 [done] Sab ke liye istemal

**Tabdeeli** — Axe ke 24 route checks pass. Chart announcements, table, focus ki wapsi, kam motion aur 200% jitni chhoti screen check ki. Asli device par screen reader review alag baqi hai.

Contrast, touch, screen reader, 200% zoom, keyboard, motion, tables, charts aur dialogs ko WCAG 2.2 AA ke mutabiq karein.

**Jaanch** — Aham rastay khud aur automatic checks se azmayein.

### P7.3 [done] Security aur privacy

**Tabdeeli** — Clean install aur npm audit pass. Fluffy samait saat local screens par report-only CSP check hui. Sirf rozana directive counts aur saaf incident logs rehte hain. Enforcement se pehle live reports dekhein.

Pehle CSP report-only, phir enforcement karein. Dependencies, log se private data hatana, retention, alerts, band demo routes, login aur webhook tasdeeq jaanchein.

**Jaanch** — Release se pehle permissions dobara aur policy reports check karein.

### P7.4 [done] Backup se wapsi

**Tabdeeli** — Local staging mein 105 tables aur 897 rows 1.12 second mein wapas aaye. Retention, alag key, uploads, kharab backup aur farzi S3 failure check kiye. Live bucket aur production keys nahi badlein.

Snapshots encrypt karein, keys alag rakhein, retention aur optional off-site S3 set karein. Staging mein restore karke data aur waqt check karein.

**Jaanch** — Sahi restore aur kharab backup reject hone ka record rakhein.

### P7.5 [done] Nigrani

**Tabdeeli** — Route alert, dobara alert rokna, recovery, expiry aur local revert check kiye. 23 preflight checks pass. Monitor ki scheduling server par baqi hai. Local worker idle tha aur proxy ki wajah se certificate expiry check nahi hui.

Uptime, Node, PHP, queue, errors, disk, database, backups, providers, SSL aur links dekhein. Zimmedar shakhs, dobara checks, deployment recovery aur rollback likhein.

**Jaanch** — Alerts, route failure aur aakhri theek release wapas lana azmayein.

### P7.6 [done] Chhota chart icon switcher

**Tabdeeli** — Version 1.4 mein malik ki hidayat par trend aur breakdown charts ke options aik mushtarka compact icon toolbar mein jama kiye. Vertical separator, keyboard arrow navigation, saved breakdown mode aur anchored tooltips shamil hain. Aath widths, dono themes, expand modal aur local routes check kiye.

Overview aur analytics charts par alag gol buttons ki jagah aik compact icon switcher dein jismein accessible labels, keyboard navigation, theme contrast aur fullscreen expand mehfooz hon.

**Jaanch** — Dark aur light themes, 320px se aath widths, keyboard navigation, saved mode aur fullscreen dialog check karein.

### P7.7 [done] Charts ke mazeed andaaz aur kam dropdowns

**Tabdeeli** — Nayi ledger aur outcomes ki tabdeeliyan rakhein. Overview aur analytics ke 11 chart groups, seedhe filters aur export controls, keyboard, saved views aur payment aur backup form values check kiye. Dono themes mein sample data se aath widths check kiye.

Mushtarka switcher aur tasdeeq shuda revenue reports barqarar rakhein. Chhoti lists aur forms mein seedhe options dein. Aapas mein milte groups ka sirf muqabla dikhayein aur sirf alag groups ke liye pie aur donut dein.

**Jaanch** — Dono themes mein aath widths, har chart, keyboard, yaad rehne wali selection, form values, table exports aur expand check karein.

### P7.8 [done] Fluffy ke headphones aur mic

**Tabdeeli** — Dono cups ka 9.82 degree jhukao khatam kiya, chaudai 7.18 feesad kam ki aur mic ke 55 rings ko naya mor diya. Drive ki dono nayi files ke SHA-256, 27 clips, chhay web models, paanch poses, animation, mobile tap, pause, WebGL recovery aur dobara load check kiye. Chehra barqarar hai.

Website ki tabdeeli ke baad 3D mein dono cups aur badges seedhe aur qareeb karein, mic ki dandi ka mor narm karein. Chehra, branding aur animation mehfooz rakhein. Drive ke handover folder mein alag editable aur runtime files dein.

**Jaanch** — Saamne, side aur peechhe ka view, dono hatheliyan, mun band hona, animations, chhay web models, posters aur Drive ki nayi copies check karein.

### P7.9 [done] Fluffy ki shirt ka kinara aur palkein

**Tabdeeli** — V7.2 mein shirt ki do ubhri lakeeron ko ek saaf kinara diya aur jism ko shirt ke andar rakha. Palkein jhapakte waqt halki si murti hain aur gaal uthte hain. Blender aur GLB ki tabdeeliyan, Drive ki dono files ke checksums, 27 clips, chhay web models, greeting loops, paanch poses aur mobile browser emulation mein WebGL ki bahaali check ki.

Khuli aankhein aur headset barqarar rakhein. Safed shirt ka kinara saaf ho aur aankhein aadhi ya poori band hone par bhi chehre ki raunaq rahe. Drive ki purani files mehfooz rakhein.

**Jaanch** — Saamne aur tirchhe angle se Wave, palkein band hone ke chaar marahil, Sleep aur Giggle dekhein. Artwork, poses, mobile rendering aur Drive ki dono nayi files check karein.

### P7.10 [done] Fluffy ki harkat aur camera ka jaiza

**Tabdeeli** — 27 clips aur teen bulandiyon se poora chakkar mila kar 198 tasveerein dekhin. 1,397 frames mein jism ki hadain naapin. Camera paon ke hisaab se adjust hota hai aur hawa mein saya halka ho jata hai. V7.2 ka rig barqarar hai.

Poore kirdar ko harkat mein dekh kar chehra aur artwork barqarar rakhein.

**Jaanch** — Paon, chhalang ki jagah, poora jism, chehra, pause aur bahaali check karein.

### P7.11 [done] Footer mein logo ke asli rang

**Tabdeeli** — Halka safed logo pointer ya touch ke neeche apne asli rang dikhata hai. Keyboard focus par poora logo rang mein aata hai. Home link aur kam harkat ki setting barqarar hain.

Footer ka bara logo aam haalat mein halka safed rakhein aur pointer ke neeche asli rang dikhayein.

**Jaanch** — Dono themes mein pointer ki jagah, bahar nikalna, keyboard focus, touch aur kam harkat check karein.

### P7.12 [done] Poori screen par projects

**Tabdeeli** — Homepage aur portfolio par ab ek waqt mein ek project nazar aata hai. Scroll par 3D andaaz mein agla project aata hai. Baayen taraf service aur daayen taraf project chunein aur seedha case study kholein.

Ek waqt mein ek kaam dikhayein aur touch, wheel aur keyboard se dono taraf scroll khula rakhein.

**Jaanch** — Tamam projects, service filters, private kaam ki darkhwast, keyboard, kam harkat, mobile aur agle section tak scroll check karein.

### P7.13 [done] Dropdown ke teer ka faasla

**Tabdeeli** — Next.js ke har hissay mein dropdown ka teer kinare se andar hai aur matn ki jagah alag hai. Daayen se baayen likhai mein teer doosri taraf chala jata hai. Multiple selection, listboxes aur forced colors ka asal andaaz barqarar hai.

Website, staff aur client screens par naye dropdowns mein bhi yahi faasla rakhein.

**Jaanch** — Desktop, mobile, keyboard se intikhab, ulat simt, forced colors aur naye controls check karein.

### P7.14 [done] Homepage ka tareeqa, software aur project brief

**Tabdeeli** — Chaar marahil ki interactive tasveer banayi, software aur pricing ki headings milayi, guide ke options behtar kiye aur checklist ko contact form se jora. Dono themes mein paanch widths, pricing, form focus aur guide se brief ki muntaqili check ki.

Services aur work ka andaaz baqi homepage mein bhi rakhein. Form aur software ke asli links chalte rahein.

**Jaanch** — Chaar marahil ke natayij, mobile layout, pricing tabs, brief aur keyboard check karein. Live inquiry na bhejein.

### P7.15 [done] Studio ke pages aur mobile forms

**Tabdeeli** — Services, About, Software, Packages, Reviews, Support aur Contact mein mushtarka roshni aur alag Fluffy reactions hain. Services ka menu scroll ke saath badalta hai. Support form chhoti screen mein fit hai aur misaal alag scroll hoti hai.

Andar ke pages ko homepage jaisa banayein aur quote, review ya support ticket tak pohanchna aasaan rakhein.

**Jaanch** — Build aur typecheck ke saath 320, 390 aur 1366 px ke test mein dono themes dekhein. Aam aur kam motion mein service selection, form focus, review link, package tabs aur estimator check karein. Live form submit na karein.

### P7.16 [done] Portfolio, blog aur parhne ke layouts

**Tabdeeli** — Case studies, blog, articles aur privacy par bhi Fluffy ke interactive scenes lagaye. Demo, license aur project links ko saaf kiya. Stories ki formatting, privacy shortcuts aur 404 artwork behtar kiye. Portfolio ki pehli screen par header ki jagah ab do baar nahin li jaati. Chhupe hue projects ek saath load karne ki jagah case study kholne par load hoti hai.

Homepage wala scroll se chalne wala work deck barkarar rakhein. Public pages mein usi design ki jhalak ho. Pehli screen ke saath mobile menu aur parhne ka tajurba bhi check karein.

**Jaanch** — Build, types, CMS text, article links, project comparison aur privacy menu check karein. Chromium mein 28 local guest routes ko 320, 390, 768 aur 1440 px par dekhein. Badle hue layouts dobara aur deployment ke baad live sitemap mobile par dekhein. Login ya payment na karein.

### P7.17 [done] Staff dashboard aur mobile controls

**Tabdeeli** — Staff ke 30 modules mein navigation, analytics, login, inbox, security, CRM details aur mushtarka design behtar kiya. Mobile tables mein sort karne ki alag window, selection aur zaroorat par pagination hai. Desktop par columns resize aur pin kar sakte hain.

Dashboard par analytics pehle aur rounded glass design rakhein. Mobile par staff ke actions aasaan hon. Local login ke baad screens aur live guest checks ko alag jaanchein.

**Jaanch** — Build aur typecheck ke baad staff login aur 30 modules ko 320, 390, 768 aur 1366 px par dekhein. CRM, CMS, settings aur channels ke mazeed views 320 aur 390 px par dekhein. Sort, columns, saved views, page size, menu, theme, analytics filters aur search check karein.

### P7.18 [done] Mobile aur desktop par client portal

**Tabdeeli** — Login aur chhe client views mein aik jaisa design, rounded cards, light aur dark theme, password dikhane ka control aur zaroori kaamon ke seedhe links diye. Phone ke menu mein teen teen links ki do barabar rows hain.

Refresh aur Back ya Forward par sahi tab khule. Dawat ka token parhte hi address bar se hat jaye. Payments, software aur projects ki access mojooda PHP endpoints hi sambhalein.

**Jaanch** — Build aur typecheck ke baad login aur chhe views 320 se 1366 px tak saat sizes par dekhein. Local test mein account access, projects aur support ke links, tickets, history, theme aur sign out jaanchein. 320 aur 390 px par invoice, software aur files ka sample data bhi dekhein.

## P8 — Cheetah ki products aur sales

### P8.1 [done] Sirf do public products

**Tabdeeli** — Nayi offers sirf Cheetah aur Cheetah Lite ki hain. Purani products ke sales links, seed aur nayi quotes mein selection hatayi. Purane buyers ki support aur history mehfooz hain. Local API, sitemap, price, purani quotes, refund, downloads, build, types aur aath routes chaar sizes par pass hue. Koi record delete ya bahar ki listing tabdeel nahi ki.

Cheetah (cheetah-enterprise) aur Cheetah Lite (cheetah-lite) rakhein. PHP mein public catalogue ka aik rule ho. Cheezify, RestroMaster POS aur ViddMate ko sales aur public product list se hata dein. Project records, purane orders, files, doosre kaam aur services mehfooz rahein.

**Jaanch** — Home, software, portfolio, detail, API, Fluffy, inquiry, support, sitemap, search, seeds aur cache dekhein. Dono software flags, chhati product, purane buyer ki support aur band download test karein. Visibility wapas karne ke liye database restore na karna pare.

### P8.2 [done] Dono editions ka muqabla

**Tabdeeli** — Home aur software par dono editions ke responsive cards, CMS price, availability, license aur customization ke sahi links diye. Build, types, chaar sizes par aath routes, mobile ke aath buttons aur direct, unavailable aur aik edition wale tests pass hue. P8.1 live par do products aur 23 checks pass hue.

Home aur software par do barabar cards hon. Phone par aik ke neeche aik aaye. Naam Cheetah ho aur purana Enterprise URL aur aliases chalte rahein. Courier, warehouse aur picker ka tasdeeq shuda farq dikhayein. CMS ki qeemat aur har edition ka apna inquiry ya checkout button rakhein.

**Jaanch** — Dono themes, keyboard aur touch jaanchein. Har button sahi edition khole. Teesra farzi card, ghalat discount ya baghair tasdeeq demo na lagayein.

### P8.3 [active] Har edition ka checkout

**Tabdeeli** — Super Admin ke liye har edition ka seller, URL aur product verify karne ka control diya. Tasdeeq tak inquiry chalegi. Local tests mein ghalat seller, edition badalna, duplicate sale, refund, downloads, teen sizes par admin UI, build aur types pass hue. P8.3 aur P0.2 asal seller aur events ki tasdeeq tak khule hain. Koi bahar ki request ya khareedari nahi ki.

P0.2 mein seller, URL aur product verify karein. Pehle aik edition test karein phir doosra. Jab tak mapping pass na ho inquiry mode rakhein. Seller ki tayyari sirf ijazat wale staff ko dikhe.

**Jaanch** — Test sale par duplicate event, ghalat edition, refund, access ki bandish aur purane buyer ka dobara download dekhein. Bahar ki tasdeeq tak P0.2 khula rahe.

P12 ke baad official Gumroad account par Cheetah aur Cheetah Lite ki listings banayein. Owner ne abhi listings nahi banayin. Connector dobara dekhein ya signed-in seller panel use karein. Har edition ki release files, qeemat, shartein, seller aur product IDs, test sale aur refund verify karne ke baad inquiry se direct checkout par jayein.
Listing ka matn owner ki bheji hui tafseel se tayyar karein. Publish karne se pehle dono editions apne apne demo se milayein. [Cheetah](https://cheetah.creatsify.tech) · [Cheetah Lite](https://cheetah-lite.creatsify.tech)

### P8.4 [done] Project ka estimate aur PDF

**Tabdeeli** — Scope ka estimate, 14 din ka PDF aur CRM mein aik baar brief save karna shamil kiya. Do ya zyada alag extras par 15% riayat hai. Package ki asal qeemat barqarar hai. Doosri currency ke liye staff se rabta hoga. Build, types, server par hisaab, expiry, chaar screen sizes aur mobile par local PDF aur retry pass hue. Live estimate bana lekin export libraries ke baghair PDF par 503 mila. aaPanel ki build ab Composer lock se alag jagah install karne ki koshish karti hai. Local nayi install, dobara build aur PDF pass hue. Deploy ke baad library mili lekin PDF par phir 503 mila. Font cache ab app ki storage mein hai. Agar wahan likhna mumkin na ho to har request ki alag mehfooz jagah istemal hoti hai. Dono suratain aur safai local test mein pass huin. Live site par PDF login ke baghair download hua. Inquiry bheje baghair $425 total aur 14 din ki muddat check ki.

Package aur Fluffy mein scope, extras aur delivery ka waqt shamil karein. PDF par tareekh, muddat aur jo kaam shamil nahi woh likhein. Submit par poori brief aik CRM inquiry ke saath jorein. Final quote staff approve kare.

**Jaanch** — Server par dobara hisaab karein. Badli qeemat, do baar submit, offline retry, mobile download aur access test karein. Newsletter lazmi na ho.

### P8.5 [done] Discovery call aur availability

**Tabdeeli** — Inquiry email ke private links, mushtarka slots, waqt badalna, cancel, local time, calendar files aur alag project capacity shamil hue. Aik slot par do bookings, mock mail, CSRF aur expiry samet 39 local checks pass hue. Browser mein chaar sizes aur test delivery use hui. Live booking HTTPS, key, secure SMTP aur worker ki tayyari tak band hai. Rollback se pehle nayi bookings rokein aur baqi appointments tak slot ki hifazat rakhein.

Inquiry ke baad tasdeeq shuda leads ko mojooda slots dein. Local waqt, cancel, waqt badalne aur calendar file ki sahulat ho. Project shuru karne ki gunjaish staff alag rakhe aur expiry set kare.

**Jaanch** — Aik slot par do bookings, waqt ki tabdeeli, expired link aur calendar updates test karein. Purani capacity chhup jaye. Worker aur email P0.8 mein jaanchein.

### P8.6 [done] Aik service ka pilot

**Tabdeeli** — Logo & Identity Starter ke liye advance ka ikhtiyari option banaya. Base pack CMS se aata hai. Super Admin merchant, do extras ki qeemat, advance ka feesad aur cancellation ki shartein confirm karta hai. Invoice se pehle staff client ki manzoori confirm karta hai. Option shuru mein band hai. Duplicate refund aur milaan samet 24 local checks, chaar screen sizes, build aur type checking pass hue. Payment events test ke thay. Asli provider ka sandbox test aur merchant activation baqi hain. Revert se pehle naye links band karein aur purani payments ka hisaab mila lein.

Aik service ka kaam, extras, cancellation aur advance saaf likhein. Sirf approved payment method chale. Custom projects review se guzrein aur software Gumroad par rahe.

**Jaanch** — Sandbox mein band checkout, duplicate refund aur ledger ka milan dekhein. Paisa lene se pehle merchant setup verify ho.

## P9 — Portfolio aur publishing

### P9.1 [active] Tasdeeq shuda case studies

**Tabdeeli** — Case editor mein private draft, preview, saboot aur ijazat ki jaanch, withdrawal aur purani revision ki bahali shamil hain. Portfolio mein industry aur technology filters hain. Do local misaalon, keyboard, mobile aur desktop par jaanch ki. Navigation ke neeche chhupta filter theek kiya. Do asli cases ke liye saboot aur ijazat baqi hain. Owner ke mutabiq Gumroad listing P12 ke baad hogi.

Do approved cases mein masla, hal, saboot aur nateeja reusable sections se dikhayein. Mojooda CMS mein industry aur stack filters aur editor ke saath preview dein.

**Jaanch** — Ijazat wapas lene, keyboard comparison, draft ki privacy aur purani revision ki bahali ko test karein. Wireframe ko asal purana design na kahein.

### P9.2 [done] Mehfooz product demos

**Tabdeeli** — Dono editions mein click par alag browser origin mein sample delivery khulti hai. Sirf Cheetah mein picking hai. Yeh workflow ki interactive misaal hai. Asal courier backend, credentials, payments aur messages istemal nahi hote. Chaar sizes par dono flows, text fallback, reset aur launch se pehle frame aur bahar ki requests na hone ki jaanch ki.

Cheetah ka demo click par alag origin par sample data se khule. Asal credentials aur paid actions band hon.

**Jaanch** — Session reset, alag data, bahar message na jane aur mobile fallback ko jaanchein. Pehli visit par demo load na ho.

### P9.3 [done] Media aur sharing

**Tabdeeli** — CMS ki public original file mehfooz rehti hai. GD se WebP sizes, WebP ka PNG fallback aur social JPEG bante hain. Media mein preview, original download aur dobara banana shamil hain. GD ke baghair, retry aur original ki bahali test hui. Local Cheetah tasveer mobile par 35,760 aur desktop par 72,068 bytes thi. Layout nahi hila. WebP fail hone par JPEG dikha. Metadata mila. Fluffy ki files nahi badlin. Public upload se pehle private metadata hata dein. Server par GD ki tasdeeq baqi hai. Dobara jaanch mein loading par desktop footer 0.206 hila aur kabhi React tayyar hone se pehle WebP fail hua. Ab loading screen poori jagah rakhti hai aur pehle fail hui tasveer ko bhi fallback milta hai. Mobile, desktop aur WebP failure do baar check kiye. Test mein layout shift 0.1 se kam hona zaroori hai.

WebP ke saath mukhtalif sizes, fallback formats aur social previews dein. Original files bachayein aur Fluffy ki har nayi copy khud dekhein.

**Jaanch** — Download size, layout ki harkat, metadata, retry aur original ki bahali jaanchein. Model badle to V7 ki sab animations dekhein.

### P9.4 [done] Schedule ke saath site controls

**Tabdeeli** — Homepage publisher aik announcement ko muddat ke saath laga sakta hai. Sirf Super Admin 24 ghante tak maintenance screen laga sakta hai. Save se pehle preview private hai. Permissions, purani tabdeeli, expiry aur band karna test hua. Local maintenance mein admin, client, release, API aur callback chalte rahe. Chaar projects ki sharing aur structured data check hui. Public screen ka HTTP response mamool ke mutabiq hai. Live maintenance on nahi ki. Rollback se pehle schedule hata dein.

Publishing mein muddat wale announcements aur wapas hatne wala maintenance preview dein. Social cards aur structured data ko published maloomat se milayein.

**Jaanch** — Expiry aur permissions test karein. Admin, callbacks aur monitoring chalte rahein. Dobara deploy kiye baghair mode hat sake.

## P10 — Karobar ki reports

### P10.1 [done] Mahwar recurring revenue

**Tabdeeli** — Har currency mein mahana aamdani, refund ke baad wasooli aur aglay 30 din ke mutawaqqa bills alag hain. Mahana hisaab tax se pehle hai aur purane records mein total se hai. Forecast mein tax shamil hai. Saalana USD 1200 ka mahana USD 100, saath chalne wale schedules, cancellations, refunds, export ki ijazat aur chaar screen sizes local data se jaanche.

Har currency mein active agreements ka mahwar hisaab, asal receipts aur andaza alag rakhein. Finance ki ijazat lazmi ho.

**Jaanch** — Salana, mahwar, cancel, overlap aur refund ke cases dekhein. Active USD 1200 salana contract ka mahwar hissa USD 100 ho.

### P10.2 [done] Role ke mutabiq zaroori kaam

**Tabdeeli** — Analytics sab se pehle hai. Action queue mein ijazat ke mutabiq overdue bills, late milestones, bejawab live chats aur 100% se zyada allocation dikhte hain. Escalation staff ko nazar aati hai, khud se message nahi jata. Chat ke liye 15 working minute, Mon–Fri 09:00–17:00 app time hain. Milestone ka contact sab se zyada allocation wala shakhs hai. Assignment, privacy, weekend, duplicate, resolution aur chaar widths jaanchi hain.

Analytics pehle rahe. Ijazat ke mutabiq overdue invoices, dair wale milestones, jawab ke muntazir messages aur kaam ka bojh dikhayein. Zimmedar shakhs, deadline aur escalation shamil hon.

**Jaanch** — Assignment, working hours, duplicate alerts aur hal shuda items jaanchein. Finance ki pabandi counts aur exports par bhi ho.

### P10.3 [done] Inquiry se sale tak

**Tabdeeli** — Ijazat par har session mein estimate shuru hona, PDF banna ya estimate brief qabool hona, inquiry aur discovery booking ek ek baar ginte hain. Baad mein booking cancel hone se pehla event nahi mitta. Tasdeeq shuda sales aur project wins alag hain. Chaar widths, opt-out, form ka text mehfooz rehna, adhoore steps, duplicate events aur filters jaanche.

P1.3 par estimate ka aaghaz, mukammal estimate, inquiry, confirm booking aur verified nateeja ginein. Product sale aur agency ka won project alag rakhein.

**Jaanch** — Consent wapas lene, duplicate aur adhoore safar jaanchein. Form ki likhai record na karein aur checkout click ko sale na ginein.

### P10.4 [done] Wajah ke saath lead score

**Tabdeeli** — Contact par ikhtiyari checklist aur budget aur timing ke fields hain. Service ke 40, budget maujood hone ke 30 aur timing ke 30 marks hain. Staff wajah dekh kar score badal sakta hai. Koi lead khud reject nahi hoti. Conversion par suggestion band ho jati hai. Newsletter ki nayi tasdeeq shuda signup par alag ijazat se ek checklist email hai. Conversion, budget ke baghair, ijazat, unsubscribe, duplicate rokna aur chaar widths jaanchi hain. Email mock thi. Live delivery ke liye newsletter aur worker chalne chahiye. P10 review ke liye tayyar hai.

Service, budget aur waqt se score ki wajah batayein. Staff badal sake. Mojooda newsletter se aik optional checklist aur ijazat wala follow-up azmayein.

**Jaanch** — Budget na hone, opt-out, sale aur unsubscribe ko test karein. Khud se lead reject ya baar baar marketing na ho.

## P11 — Client ke projects

### P11.1 [planned] Approval ki list

Pending milestones, file revisions aur staging previews ki client list banayein. Private review links rakhein aur aham approval se pehle dobara tasdeeq karein.

**Jaanch** — Ghalat account, purani revision, double approval, inkar aur history test karein. Agla kaam do baar shuru na ho.

### P11.2 [planned] Feedback aur adhoore replies

Ticket ko project aur file revision se jorein. Shamil tabdeeli, bug aur izafi kaam alag rakhein. Tab badalne par adhoora reply session ki memory mein rahe aur record ka apna link ho.

**Jaanch** — Back aur Forward, draft hatana, logout par safai aur doosre account ke links jaanchein. Draft mein credentials ya files na rakhein.

### P11.3 [planned] Project ki files

Private revisions ko deliverable ke folders mein rakhein. Mehdood uploads aur expiry wale links dein. Password manager ya delegated account se access dein.

**Jaanch** — Upload ki had, file ki jaanch, access hatana, expired links aur clients ke darmiyan privacy test karein.

### P11.4 [planned] Retainer ke ghante

Receipts ke saath manzoor shuda istemal, baqi ghante aur reset date dikhayein. Izafi kaam ki approval aur naya payment link mangwane ki sahulat dein.

**Jaanch** — Nayi muddat par staff records milayein. Pending waqt shamil na ho, andarooni laagat zahir na ho aur request par payment na kate.

## P12 — System ki bharosemandi

### P12.1 [planned] Live saboot aur bahali

P8.1 ke saath saboot jama karein. P0.2 seller, P0.5 background 503, P0.6 installed PWA, P0.8 workers aur restore, P1.3 field analytics aur P7.1 phone performance alag track karein. Offsite retention aur audit copies jaanchein.

**Jaanch** — Har nateeja ya rukawat tareekh ke saath asal phase mein likhein. Alag jagah restore karke files, rows aur asli phones ke nateeje dekhein. Sirf guest check par items band na karein.

### P12.2 [planned] Publish ke baad cache

CMS tabdeeli par sirf mutaliqa public pages ka cache taza karein. Waqt ke mutabiq fallback rakhein. Login, billing, token aur preview responses alag rahein.

**Jaanch** — Publish, unpublish, rollback, ghalat signature, CDN ki dair aur alag private sessions test karein.

### P12.3 [planned] Notifications ki delivery

Inbox ki dair aur worker ka bojh naapein. Queue aur recovery behtar karein. Polling se hadaf poora na ho to server se seedhi notifications ka pilot karein.

**Jaanch** — Dobara connection, duplicate se bachao, ijazat ki tabdeeli aur fallback dekhein. Jis message ki delivery maloom na ho usay baghair jaanch dobara na bhejein.
