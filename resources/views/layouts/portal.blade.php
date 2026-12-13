<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>@yield('title', 'Reserva tu habitación · Hotel Sistema Hospedaje')</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--bg:#fbf7f8;--surface:#fff;--ink:#1d1218;--muted:#6f6269;--line:#eadfe3;--brand:#e11d48;--brand-dk:#be123c;--brand-tx:#be123c;--soft:#fff0f3;--deep:#3d0b1c;--deep2:#5e1130;--gold:#d99a2b;--ok:#15803d;--sh:0 10px 30px rgba(61,11,28,.12);box-sizing:border-box;padding-top:env(safe-area-inset-top,0px);padding-bottom:env(safe-area-inset-bottom,0px)}
*,*::before,*::after{box-sizing:border-box}
html{scroll-behavior:smooth;scroll-padding-top:calc(76px + env(safe-area-inset-top,0px))}
body{margin:0;background:var(--bg);color:var(--ink);font:400 15px/1.5 'Plus Jakarta Sans',system-ui,sans-serif;-webkit-font-smoothing:antialiased}
body::before{content:"";position:fixed;inset:0 0 auto;height:env(safe-area-inset-top,0px);background:var(--surface);z-index:60}
button,input,select{font:inherit;color:inherit}
:focus-visible{outline:3px solid var(--gold);outline-offset:2px}
svg.i{width:1em;height:1em;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;flex:none}
.wrap{max-width:1560px;margin:auto;padding:0 32px}
/* header */
.top{position:sticky;top:env(safe-area-inset-top,0px);z-index:50;background:rgba(255,255,255,.92);border-bottom:1px solid rgba(234,223,227,.9);box-shadow:0 8px 24px rgba(61,11,28,.06);backdrop-filter:blur(16px);color:var(--ink)}
.top .wrap{display:flex;align-items:center;justify-content:space-between;min-height:76px}
.top .brand{display:flex;align-items:center;gap:12px;color:var(--ink);font-size:1.03rem;letter-spacing:-.02em;text-decoration:none}
.mark{display:grid;place-items:center;width:42px;height:42px;border:1px solid rgba(225,29,72,.18);border-radius:14px;background:linear-gradient(145deg,#f43d64,var(--brand));color:#fff;font-size:21px;box-shadow:0 8px 20px rgba(225,29,72,.2)}
.brand-copy{display:grid;gap:2px}.brand-copy strong{font-weight:800}.brand-copy small{color:var(--muted);font-size:.61rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase}
.top-nav{display:flex;align-items:center;gap:6px;font-size:.78rem;font-weight:650;color:var(--muted)}
.top-link{position:relative;display:inline-flex;align-items:center;gap:6px;padding:10px 12px;border-radius:10px;color:var(--muted);text-decoration:none;transition:.18s ease}.top-link:hover,.top-link.is-active{color:var(--brand-tx);background:var(--soft)}.top-link.is-active::after{content:"";position:absolute;left:12px;right:12px;bottom:3px;height:2px;border-radius:4px;background:var(--brand)}.top-link .i{font-size:.88rem}.favorite-count{display:inline-grid;place-items:center;min-width:18px;height:18px;padding:0 5px;border-radius:999px;background:var(--brand);color:#fff;font-size:.63rem;font-weight:800;line-height:1}
.secure-chip{display:inline-flex;align-items:center;gap:7px;margin-left:8px;padding:8px 11px;border:1px solid rgba(21,128,61,.16);border-radius:999px;background:rgba(21,128,61,.05);color:var(--ok);font-size:.72rem}.secure-chip .i{color:var(--ok)}.top-action{display:inline-flex;align-items:center;gap:5px;margin-left:7px;padding:11px 14px;border-radius:11px;background:var(--brand);color:#fff;text-decoration:none;box-shadow:0 7px 16px rgba(225,29,72,.22);transition:.18s ease}.top-action:hover{background:#f43d64;color:#fff;transform:translateY(-1px)}.top-action .i{font-size:.82rem}
.theme{border:1px solid rgba(255,255,255,.25);background:transparent;color:#fff;width:36px;height:36px;border-radius:50%;cursor:pointer;display:grid;place-items:center}
/* hero */
.hero{position:relative;overflow:hidden;color:#fff;background:linear-gradient(130deg,var(--deep) 0%,var(--deep2) 60%,#8a1c40 100%);padding:64px 0 120px}
.hero::before{content:"";position:absolute;right:-120px;top:-140px;width:520px;height:520px;border-radius:50%;border:1px solid rgba(255,255,255,.14);box-shadow:0 0 0 60px rgba(255,255,255,.04),0 0 0 120px rgba(255,255,255,.03)}
.hero::after{content:"";position:absolute;left:-80px;bottom:-200px;width:420px;height:420px;border-radius:50%;background:radial-gradient(closest-side,rgba(225,29,72,.45),transparent)}
.hero .wrap{position:relative;z-index:1}
.hero h1{margin:0 0 14px;max-width:16ch;font-size:clamp(2.3rem,6vw,4.1rem);line-height:1.02;font-weight:800;letter-spacing:-.035em}
.hero p{margin:0;max-width:52ch;color:rgba(255,255,255,.8);font-size:1.08rem}
.perks{display:flex;flex-wrap:wrap;gap:10px;margin-top:26px}
.perks span{display:flex;gap:8px;align-items:center;padding:8px 14px;border-radius:999px;border:1px solid rgba(255,255,255,.2);background:rgba(255,255,255,.08);font-size:.84rem;font-weight:600}
.perks svg{color:#f7b6c4}
/* search */
.search{position:sticky;top:calc(76px + env(safe-area-inset-top,0px));z-index:20;margin:28px auto 0;max-width:960px;display:grid;grid-template-columns:1.1fr 1.1fr 1fr auto;gap:0;padding:8px;border:1px solid var(--line);border-radius:24px;background:rgba(255,255,255,.96);box-shadow:var(--sh);backdrop-filter:blur(14px)}
.field{display:flex;flex-direction:column;justify-content:center;padding:10px 20px;border-right:1px solid var(--line);border-radius:16px;min-height:62px}
.field:last-of-type{border-right:0}
.field:focus-within{background:var(--soft)}
.field label,.field .lbl{font-size:.74rem;font-weight:700;color:var(--muted)}
.field input[type=date]{border:0;background:transparent;font-weight:600;font-size:.95rem;padding:2px 0;outline:0;width:100%;color-scheme:inherit}.date-field{position:relative}.date-trigger{display:flex;align-items:center;justify-content:space-between;gap:10px;width:100%;padding:2px 0;border:0;background:transparent;color:var(--ink);text-align:left;cursor:pointer}.date-trigger strong{font-size:.95rem;font-weight:700}.date-trigger .i{width:17px;height:17px;color:var(--muted);transition:.16s ease}.date-trigger:hover strong,.date-trigger[aria-expanded=true] strong{color:var(--brand-tx)}.date-trigger[aria-expanded=true] .i{color:var(--brand);transform:translateY(-1px)}.date-popover{position:absolute;z-index:35;top:calc(100% + 10px);left:8px;width:286px;padding:13px;border:1px solid var(--line);border-radius:17px;background:var(--surface);box-shadow:0 18px 38px rgba(61,11,28,.18);color:var(--ink)}.date-popover[hidden]{display:none}.calendar-head{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:11px}.calendar-head strong{font-size:.78rem;text-transform:capitalize}.calendar-nav{display:flex;gap:4px}.calendar-nav button{display:grid;place-items:center;width:29px;height:29px;border:1px solid var(--line);border-radius:8px;background:var(--surface);color:var(--muted);cursor:pointer}.calendar-nav button:hover{border-color:var(--brand);color:var(--brand-tx);background:var(--soft)}.calendar-grid{display:grid;grid-template-columns:repeat(7,1fr);gap:3px}.calendar-weekday{padding:4px 0;color:var(--muted);font-size:.57rem;font-weight:800;text-align:center;text-transform:uppercase}.calendar-day{display:grid;place-items:center;min-height:31px;border:1px solid transparent;border-radius:8px;background:transparent;color:var(--ink);font-size:.68rem;cursor:pointer}.calendar-day:hover:not(:disabled){border-color:rgba(225,29,72,.28);background:var(--soft);color:var(--brand-tx)}.calendar-day.is-muted{color:#b8adb2}.calendar-day.is-today{border-color:rgba(217,154,43,.6);color:#a06b00;font-weight:800}.calendar-day.is-selected{border-color:var(--brand);background:var(--brand);color:#fff;font-weight:800;box-shadow:0 4px 10px rgba(225,29,72,.2)}.calendar-day:disabled{cursor:not-allowed;opacity:.35}.calendar-footer{display:flex;justify-content:space-between;gap:8px;margin-top:10px;padding-top:9px;border-top:1px solid var(--line)}.calendar-footer button{border:0;background:transparent;color:var(--brand-tx);font-size:.65rem;font-weight:800;cursor:pointer}.calendar-footer button:hover{text-decoration:underline}
.stepper{display:flex;align-items:center;gap:12px;margin-top:2px}
.stepper button{display:grid;place-items:center;width:28px;height:28px;border-radius:50%;border:1px solid var(--line);background:var(--surface);cursor:pointer}
.stepper button:hover{border-color:var(--brand);color:var(--brand-tx)}
.stepper output{min-width:78px;text-align:center;font-weight:600;font-size:.95rem}
.go{display:flex;align-items:center;gap:8px;border:0;border-radius:18px;padding:0 26px;background:var(--brand);color:#fff;font-weight:700;cursor:pointer;box-shadow:0 8px 20px rgba(225,29,72,.35);transition:background .15s}
.go:hover{background:var(--brand-dk)}
/* booking experience */
.portal-notice{display:flex;align-items:center;gap:9px;margin-top:20px;padding:12px 15px;border:1px solid var(--line);border-radius:14px;background:var(--surface);font-size:.84rem}
.portal-notice.success{color:var(--ok);border-color:rgba(21,128,61,.2);background:rgba(21,128,61,.07)}
.portal-notice.error{color:#b42318;border-color:rgba(180,35,24,.2);background:#fff1f0}
.detail-meta>svg{display:block;margin-bottom:9px;color:var(--brand-tx);font-size:1.05rem}
.trust-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin:22px auto 0;max-width:1180px}
.trust-item{display:flex;align-items:center;gap:11px;padding:14px 16px;border:1px solid var(--line);border-radius:16px;background:var(--surface);box-shadow:0 5px 18px rgba(61,11,28,.05)}
.trust-item>span{display:grid;place-items:center;width:34px;height:34px;border-radius:11px;color:var(--brand-tx);background:var(--soft);font-size:17px}
.trust-item strong,.trust-item small{display:block}.trust-item strong{font-size:.78rem}.trust-item small{margin-top:2px;color:var(--muted);font-size:.7rem}
.section-kicker{display:block;margin-bottom:5px;color:var(--brand-tx);font-size:.68rem;font-weight:800;letter-spacing:.13em}
.results-total{color:var(--muted);font-size:.82rem;white-space:nowrap}
.sort-control{display:flex;align-items:center;gap:8px;color:var(--muted);font-size:.75rem;font-weight:700;white-space:nowrap}.sort-picker{position:relative;min-width:164px}.sort-trigger{display:flex;align-items:center;justify-content:space-between;gap:12px;width:100%;min-height:40px;padding:0 12px;border:1px solid var(--line);border-radius:12px;background:var(--surface);color:var(--ink);font-size:.78rem;font-weight:700;cursor:pointer;transition:.16s ease}.sort-trigger:hover,.sort-trigger[aria-expanded=true]{border-color:var(--brand);box-shadow:0 0 0 3px rgba(225,29,72,.1)}.sort-trigger .i{width:15px;height:15px;color:var(--muted);transition:transform .16s ease}.sort-trigger[aria-expanded=true] .i{transform:rotate(180deg);color:var(--brand)}.sort-options{position:absolute;z-index:20;top:calc(100% + 7px);left:0;right:0;display:grid;gap:3px;padding:5px;border:1px solid var(--line);border-radius:14px;background:var(--surface);box-shadow:0 16px 30px rgba(61,11,28,.16)}.sort-options[hidden]{display:none}.sort-options button{width:100%;padding:9px 10px;border:0;border-radius:9px;background:transparent;color:var(--muted);font:inherit;font-size:.76rem;font-weight:650;text-align:left;cursor:pointer}.sort-options button:hover,.sort-options button[aria-selected=true]{background:var(--soft);color:var(--brand-tx)}.sort-options button[aria-selected=true]::after{content:"✓";float:right;font-weight:900}.sort-native{position:absolute;width:1px;height:1px;overflow:hidden;opacity:0;pointer-events:none}
/* layout */
.layout{display:grid;grid-template-columns:190px minmax(0,1fr) 380px;gap:26px;align-items:start;padding:44px 0 60px}
.portal-side-rail{display:grid;gap:14px;position:sticky;top:calc(88px + env(safe-area-inset-top,0px))}.side-card{padding:18px;border:1px solid var(--line);border-radius:20px;background:var(--surface);box-shadow:0 7px 24px rgba(61,11,28,.06)}.side-card-main{position:relative;overflow:hidden;background:linear-gradient(145deg,#fff,var(--soft))}.side-card-main::after{content:"";position:absolute;right:-36px;bottom:-40px;width:115px;height:115px;border:1px solid rgba(225,29,72,.13);border-radius:50%;box-shadow:0 0 0 20px rgba(225,29,72,.035),0 0 0 40px rgba(225,29,72,.025)}.side-card-kicker{position:relative;z-index:1;display:flex;align-items:center;gap:5px;color:var(--brand-tx);font-size:.62rem;font-weight:800;letter-spacing:.1em}.side-card-kicker svg{width:13px;height:13px}.side-card h3{position:relative;z-index:1;margin:14px 0 7px;font-size:1.08rem;line-height:1.15}.side-card p{position:relative;z-index:1;margin:0;color:var(--muted);font-size:.72rem;line-height:1.55}.side-stat{position:relative;z-index:1;display:flex;align-items:center;gap:9px;margin-top:17px;padding-top:14px;border-top:1px solid var(--line)}.side-stat strong{color:var(--brand-tx);font-size:1.45rem;line-height:1}.side-stat span{color:var(--muted);font-size:.62rem;line-height:1.35}.side-card-list{display:grid;gap:11px}.side-list-title{color:var(--ink);font-size:.74rem}.side-card-list span{display:flex;align-items:flex-start;gap:7px;color:var(--muted);font-size:.65rem;line-height:1.35}.side-card-list span svg{width:14px;height:14px;color:var(--ok)}.side-contact{display:grid;gap:7px}.side-contact strong{font-size:.74rem}.side-contact a{display:flex;align-items:flex-start;gap:7px;color:var(--muted);font-size:.63rem;text-decoration:none;overflow-wrap:anywhere}.side-contact a:hover{color:var(--brand-tx)}.side-contact a svg{width:14px;height:14px;color:var(--brand-tx)}
.head{display:flex;justify-content:space-between;align-items:flex-end;gap:16px;flex-wrap:wrap;margin-bottom:18px}
.head h2{margin:0;font-size:1.6rem;font-weight:800;letter-spacing:-.025em}
.head p{margin:2px 0 0;color:var(--muted);font-size:.92rem}
.tools{display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-bottom:22px}
.chips{display:flex;gap:8px;overflow-x:auto;scrollbar-width:none;flex:1}
.chip{padding:8px 16px;border-radius:999px;border:1px solid var(--line);background:var(--surface);font-weight:600;font-size:.85rem;cursor:pointer;white-space:nowrap}
.chip[aria-pressed=true]{background:var(--deep);border-color:var(--deep);color:#fff}
.sort{padding:8px 12px;border-radius:12px;border:1px solid var(--line);background:var(--surface);font-weight:600;font-size:.85rem}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(235px,1fr));gap:26px 20px}
.room{position:relative}
.pick{display:block;width:100%;padding:0;border:0;background:none;color:inherit;text-align:left;text-decoration:none;cursor:pointer}
.media{position:relative;height:200px;border-radius:20px;overflow:hidden;display:grid;place-items:center;color:rgba(255,255,255,.9);font-size:64px;transition:transform .2s,box-shadow .2s}
.media::after{content:"";position:absolute;inset:0;background:repeating-linear-gradient(135deg,transparent 0 18px,rgba(255,255,255,.06) 18px 20px)}
.media img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
.media img+*{position:relative}
.media-placeholder{position:absolute;inset:0;display:grid;place-items:center;align-content:center;gap:8px;padding:18px;color:#fff;background:radial-gradient(circle at 80% 15%,rgba(255,255,255,.22),transparent 25%),radial-gradient(circle at 12% 88%,rgba(255,255,255,.14),transparent 28%),linear-gradient(135deg,#5e1130,#e11d72 72%,#f43d64)}
.media-placeholder::before,.media-placeholder::after{content:"";position:absolute;border:1px solid rgba(255,255,255,.18);border-radius:50%}.media-placeholder::before{width:170px;height:170px;right:-55px;top:-65px}.media-placeholder::after{width:220px;height:220px;left:-105px;bottom:-130px}.media-placeholder .placeholder-kicker,.media-placeholder strong,.media-placeholder small{position:relative;z-index:1}.media-placeholder .placeholder-kicker{display:inline-flex;align-items:center;gap:6px;padding:6px 10px;border:1px solid rgba(255,255,255,.32);border-radius:999px;background:rgba(255,255,255,.12);font-size:.62rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em}.media-placeholder .placeholder-kicker .i{width:14px;height:14px}.media-placeholder strong{font-size:1.15rem;letter-spacing:-.03em}.media-placeholder small{color:rgba(255,255,255,.72);font-size:.63rem}.media-reference{position:absolute;z-index:2;left:12px;bottom:12px;display:inline-flex;align-items:center;gap:5px;padding:5px 9px;border-radius:999px;background:rgba(29,18,24,.68);backdrop-filter:blur(6px);color:#fff;font-size:.61rem;font-weight:700}.media-reference .i{width:13px;height:13px;color:#ffd36a}
.media svg{position:relative;z-index:1;opacity:.92}
.pick:hover .media{transform:translateY(-3px);box-shadow:var(--sh)}
.room.on .media{outline:3px solid var(--brand);outline-offset:3px}
.tag{position:absolute;z-index:2;left:12px;top:12px;display:flex;gap:5px;align-items:center;padding:5px 10px;border-radius:999px;background:rgba(255,255,255,.95);color:#1d1218;font-size:.7rem;font-weight:700}
.tag svg{color:#15803d}
.tag.is-unavailable{background:#fff1f3;color:#a33a58}.tag.is-unavailable svg{color:#c2415c}.room.is-unavailable .media{filter:saturate(.72)}
.fav{position:absolute;z-index:3;right:10px;top:10px;display:grid;place-items:center;width:38px;height:38px;border:1px solid rgba(255,255,255,.7);border-radius:50%;background:rgba(29,18,24,.34);color:#fff;font-size:17px;cursor:pointer;backdrop-filter:blur(5px);touch-action:manipulation;transition:transform .16s ease,background .16s ease,color .16s ease,box-shadow .16s ease}.fav:hover{background:#fff;color:var(--brand);transform:scale(1.07)}.fav:focus-visible{outline:3px solid var(--gold);outline-offset:3px}.fav[aria-pressed=true],.fav.is-saved{background:var(--brand);border-color:var(--brand);color:#fff;box-shadow:0 5px 14px rgba(225,29,72,.3)}.fav[aria-pressed=true] svg,.fav.is-saved svg{fill:currentColor;stroke:currentColor}
.info{padding:12px 2px 0}
.row{display:flex;justify-content:space-between;gap:8px;align-items:center}
.row strong{font-size:1rem}
.rate{display:flex;gap:4px;align-items:center;font-size:.8rem;font-weight:600}
.rate svg{color:var(--gold);fill:var(--gold)}
.sub{margin:2px 0 8px;color:var(--muted);font-size:.85rem}
.am{display:flex;gap:6px;flex-wrap:wrap}
.am span{padding:3px 9px;border-radius:7px;background:var(--soft);color:var(--brand-tx);font-size:.72rem;font-weight:600}
.price{margin-top:10px;color:var(--muted);font-size:.85rem}
.price strong{color:var(--ink);font-size:1.1rem;font-weight:800}
.empty{grid-column:1/-1;padding:44px;text-align:center;border:1px dashed var(--line);border-radius:20px;color:var(--muted)}
.empty strong{display:block;color:var(--ink);font-size:1.05rem;margin-bottom:4px}
/* panel */
.panel{position:sticky;top:calc(88px + env(safe-area-inset-top,0px));padding:24px;border:1px solid var(--line);border-radius:24px;background:var(--surface);box-shadow:var(--sh)}
@media (min-width:1001px){.layout>.panel{transform:translateX(120px)}}
.layout:not(.has-room-selected){grid-template-columns:190px minmax(0,1fr)}
.layout:not(.has-room-selected)>.panel{display:none}
.panel h3{margin:0 0 14px;font-size:1.2rem;font-weight:800;letter-spacing:-.02em}
.sel{display:flex;gap:12px;align-items:center;padding:12px;border-radius:14px;border:1px dashed var(--line);background:var(--soft);font-size:.85rem;color:var(--muted)}
.sel.has{border-style:solid;border-color:transparent;color:var(--ink)}
.sel .dot{display:grid;place-items:center;width:42px;height:42px;border-radius:12px;color:#fff;font-size:20px}
.selected-dot{display:grid;place-items:center;width:42px;height:42px;border-radius:12px;color:#fff;background:var(--brand);font-size:20px}
.sel b{display:block}
.sel small{display:block;margin-top:2px;color:var(--muted)}
.panel-label{color:var(--brand-tx);font-size:.68rem;font-weight:800;letter-spacing:.13em}
.dates{display:flex;justify-content:space-between;align-items:center;margin:12px 0;padding:12px 14px;border:1px solid var(--line);border-radius:14px;font-size:.85rem}
.dates small{display:block;color:var(--muted);font-size:.7rem}
.dates b{text-transform:capitalize}
.sum{margin:0 0 16px;padding:0;list-style:none;font-size:.88rem}
.sum li{display:flex;justify-content:space-between;padding:5px 0;color:var(--muted)}
.sum li.t{margin-top:6px;padding-top:12px;border-top:1px solid var(--line);color:var(--ink);font-size:1.05rem;font-weight:800}
.fg{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.fg .w{grid-column:1/-1}
.fg label{display:block;margin-bottom:5px;font-size:.78rem;font-weight:700;color:var(--muted)}
.fg input{width:100%;min-height:44px;padding:0 12px;border:1px solid var(--line);border-radius:12px;background:var(--bg);font-size:.9rem}
.fg input:focus{outline:0;border-color:var(--brand);box-shadow:0 0 0 3px rgba(225,29,72,.18)}
.fg input:user-invalid{border-color:#dc2626}
.book{width:100%;min-height:52px;margin-top:18px;border:0;border-radius:14px;background:var(--brand);color:#fff;font-weight:700;font-size:.95rem;cursor:pointer;box-shadow:0 8px 20px rgba(225,29,72,.3);transition:background .15s}
.book:hover:not(:disabled){background:var(--brand-dk)}
.book:disabled{background:var(--line);color:var(--muted);box-shadow:none;cursor:not-allowed}
.safe{display:flex;gap:6px;justify-content:center;align-items:center;margin:12px 0 0;color:var(--muted);font-size:.74rem}
.safe svg{color:var(--ok)}
.mobile-booking-bar{display:none}
@media (max-width:1250px){.portal-side-rail{display:none}.layout{grid-template-columns:minmax(0,1fr) 380px}}
@media (max-width:1250px){.layout:not(.has-room-selected){grid-template-columns:1fr}}
/* room detail experience */
.room-detail-modal[hidden]{display:none}.room-detail-modal{position:fixed;inset:0;z-index:80;display:grid;place-items:center;padding:24px}.room-detail-backdrop{position:absolute;inset:0;background:rgba(29,18,24,.58);backdrop-filter:blur(7px)}.room-detail-dialog{position:relative;z-index:1;width:min(1160px,100%);max-height:calc(100vh - 48px);overflow:auto;border:1px solid var(--line);border-radius:26px;background:var(--surface);box-shadow:0 30px 90px rgba(29,18,24,.28)}.room-detail-close{position:absolute;z-index:4;right:16px;top:16px;display:grid;place-items:center;width:38px;height:38px;border:1px solid rgba(255,255,255,.75);border-radius:50%;background:rgba(29,18,24,.55);color:#fff;cursor:pointer}.room-detail-close:hover{background:var(--brand)}.detail-gallery{display:grid;grid-template-columns:2fr 1fr 1fr;grid-template-rows:150px 150px;height:300px;gap:4px;overflow:hidden;border-radius:26px 26px 0 0;background:#eadfe3}.detail-gallery-main{grid-row:1/3;position:relative;overflow:hidden}.detail-gallery-main img,.detail-gallery-tile{width:100%;height:100%;object-fit:cover}.detail-gallery-tile{position:relative;display:grid;place-items:end start;padding:13px;color:#fff;background:linear-gradient(145deg,#8e244b,#e11d72);background-size:cover;background-position:center}.detail-gallery-tile::before{content:"";position:absolute;inset:0;background:linear-gradient(transparent 35%,rgba(29,18,24,.58))}.detail-gallery-tile span{position:relative;z-index:1;font-size:.68rem;font-weight:700}.detail-gallery-placeholder{display:grid;place-items:center;align-content:center;gap:8px;height:100%;color:#fff;background:linear-gradient(145deg,#7f1d3d,#e11d72);font-size:54px}.detail-gallery-placeholder span{font-size:.8rem;font-weight:700}.detail-layout{display:grid;grid-template-columns:minmax(0,1fr) 340px;gap:34px;padding:30px 34px 36px}.detail-copy-top{display:flex;justify-content:space-between;gap:16px;align-items:flex-start}.detail-copy h2{margin:4px 0 4px;font-size:1.7rem;letter-spacing:-.03em}.detail-copy-top p{margin:0;color:var(--muted);font-size:.9rem}.detail-share{display:inline-flex;align-items:center;gap:6px;padding:8px 10px;border:0;background:transparent;color:var(--ink);font-size:.78rem;font-weight:700;cursor:pointer}.detail-share:hover{color:var(--brand-tx)}.detail-rating-row{display:flex;align-items:center;gap:7px;margin:18px 0;padding-bottom:18px;border-bottom:1px solid var(--line);font-size:.78rem;color:var(--muted)}.detail-rating-stars{color:var(--gold);letter-spacing:2px}.detail-host{display:flex;align-items:center;gap:12px;padding:4px 0 22px;border-bottom:1px solid var(--line)}.detail-host-icon{display:grid;place-items:center;width:42px;height:42px;border-radius:50%;color:var(--brand-tx);background:var(--soft)}.detail-host strong,.detail-host small{display:block}.detail-host strong{font-size:.86rem}.detail-host small{margin-top:2px;color:var(--muted);font-size:.74rem}.detail-description,.detail-amenities{padding-top:22px}.detail-description h3,.detail-amenities h3{margin:0 0 8px;font-size:1rem}.detail-description p{margin:0;color:var(--muted);font-size:.86rem;line-height:1.65}.detail-amenities>div{display:flex;flex-wrap:wrap;gap:8px}.detail-amenities span{display:inline-flex;align-items:center;padding:7px 10px;border-radius:9px;background:var(--soft);color:var(--brand-tx);font-size:.73rem;font-weight:650}.detail-reserve-card{align-self:start;position:sticky;top:0;padding:22px;border:1px solid var(--line);border-radius:20px;background:var(--surface);box-shadow:var(--sh)}.detail-price{display:flex;align-items:baseline;gap:5px;margin-bottom:17px}.detail-price strong{font-size:1.25rem}.detail-price span{color:var(--muted);font-size:.78rem}.detail-reserve-dates{display:grid;grid-template-columns:1fr 1fr;border:1px solid var(--line);border-radius:12px;overflow:hidden}.detail-reserve-dates span{padding:11px}.detail-reserve-dates span+span{border-left:1px solid var(--line)}.detail-reserve-dates small,.detail-reserve-dates b{display:block}.detail-reserve-dates small,.detail-reserve-guests small{color:var(--muted);font-size:.67rem}.detail-reserve-dates b{margin-top:3px;font-size:.76rem}.detail-reserve-guests{display:flex;justify-content:space-between;align-items:center;padding:13px 11px;border:1px solid var(--line);border-top:0;border-radius:0 0 12px 12px}.detail-reserve-guests strong{font-size:.78rem}.detail-reserve-total{display:flex;justify-content:space-between;margin:18px 0;color:var(--muted);font-size:.78rem}.detail-reserve-total strong{color:var(--ink);font-size:.95rem}.detail-reserve-button{width:100%;min-height:48px;border:0;border-radius:13px;background:var(--brand);color:#fff;font-weight:800;cursor:pointer;box-shadow:0 8px 18px rgba(225,29,72,.24)}.detail-reserve-button:hover{background:var(--brand-dk)}.detail-safe{display:flex;align-items:center;justify-content:center;gap:5px;margin-top:11px;color:var(--muted);font-size:.66rem}.detail-safe svg{color:var(--ok)}body.detail-open{overflow:hidden}
/* reservation detail */
.detail-top{display:flex;align-items:center;justify-content:space-between;gap:18px;margin:30px 0 14px}.detail-back{display:inline-flex;align-items:center;gap:7px;color:var(--brand-tx);font-size:.8rem;font-weight:700;text-decoration:none}.detail-back:hover{text-decoration:underline}
.detail-hero{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:24px;align-items:start;padding:28px;border:1px solid var(--line);border-radius:24px;background:linear-gradient(135deg,var(--surface),var(--soft));box-shadow:var(--sh)}
.detail-kicker{color:var(--brand-tx);font-size:.68rem;font-weight:800;letter-spacing:.14em}.detail-hero h1{margin:7px 0 5px;font-size:clamp(1.55rem,3vw,2.25rem);letter-spacing:-.035em}.detail-hero p{margin:0;color:var(--muted);font-size:.9rem}.detail-code{display:flex;flex-direction:column;align-items:flex-end;gap:8px}.detail-code strong{padding:10px 14px;border:1px dashed rgba(225,29,72,.35);border-radius:11px;color:var(--brand-tx);background:var(--surface);font-size:.95rem;letter-spacing:.08em}.detail-status{display:inline-flex;align-items:center;gap:6px;padding:6px 10px;border-radius:999px;color:var(--ok);background:rgba(21,128,61,.1);font-size:.72rem;font-weight:700}
.detail-meta-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin:14px 0 24px}.detail-meta{padding:16px;border:1px solid var(--line);border-radius:16px;background:var(--surface)}.detail-meta small{display:block;margin-bottom:5px;color:var(--muted);font-size:.7rem}.detail-meta strong{font-size:.9rem}.detail-meta i{display:block;margin-bottom:9px;color:var(--brand-tx);font-size:1.05rem}
.detail-content{display:grid;grid-template-columns:minmax(0,1.15fr) minmax(320px,.85fr);gap:18px;align-items:start}.detail-column{display:grid;gap:18px}.detail-card{padding:22px;border:1px solid var(--line);border-radius:20px;background:var(--surface);box-shadow:0 7px 24px rgba(61,11,28,.05)}.detail-card-head{display:flex;align-items:flex-start;gap:11px;margin-bottom:17px}.detail-card-icon{display:grid;place-items:center;flex:0 0 38px;width:38px;height:38px;border-radius:12px;color:var(--brand-tx);background:var(--soft);font-size:18px}.detail-card-head h2{margin:0;font-size:1rem}.detail-card-head p{margin:3px 0 0;color:var(--muted);font-size:.76rem}
.detail-form-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}.detail-form-grid .wide{grid-column:1/-1}.detail-form-grid label{display:block;margin-bottom:5px;color:var(--muted);font-size:.76rem;font-weight:700}.detail-form-grid input,.detail-form-grid select,.detail-form-grid textarea{width:100%;min-height:43px;padding:0 11px;border:1px solid var(--line);border-radius:11px;background:var(--bg);font-size:.82rem}.detail-form-grid textarea{min-height:82px;padding-top:10px;resize:vertical}.detail-form-grid input:focus,.detail-form-grid select:focus,.detail-form-grid textarea:focus{outline:0;border-color:var(--brand);box-shadow:0 0 0 3px rgba(225,29,72,.14)}.detail-button{display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:42px;padding:0 16px;border:0;border-radius:11px;color:#fff;background:var(--brand);font-size:.8rem;font-weight:700;cursor:pointer}.detail-button:hover{background:var(--brand-dk)}.detail-button.secondary{color:var(--brand-tx);border:1px solid rgba(225,29,72,.25);background:transparent}.detail-button.secondary:hover{background:var(--soft)}.detail-form-actions{display:flex;justify-content:flex-end;gap:8px;margin-top:13px}
.detail-success{display:flex;align-items:center;gap:9px;padding:12px 13px;border-radius:12px;color:var(--ok);background:rgba(21,128,61,.08);font-size:.8rem}.detail-success i{font-size:1.1rem}.detail-list{display:grid;gap:0;margin-top:17px}.detail-list-row{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:11px 0;border-top:1px solid var(--line);font-size:.78rem}.detail-list-row small{color:var(--muted)}.detail-list-row .muted{color:var(--muted)}.detail-list-row .state{color:var(--ok);font-size:.7rem;font-weight:700}.detail-rating{display:flex;gap:4px;margin-bottom:10px;color:var(--gold);font-size:1.25rem}.detail-rating .is-muted{color:#d7cdd0}.detail-empty{margin:0;color:var(--muted);font-size:.8rem}.detail-review-recorded{padding:15px;border:1px solid rgba(21,128,61,.18);border-radius:14px;background:rgba(21,128,61,.05)}.detail-review-badge{display:inline-flex;align-items:center;gap:6px;margin-bottom:12px;color:var(--ok);font-size:.72rem;font-weight:800}.detail-review-recorded .detail-rating{margin-bottom:4px}.detail-review-recorded>strong{display:block;color:var(--ink);font-size:.84rem}.detail-review-recorded p{margin:10px 0 0;color:var(--ink);font-size:.82rem;line-height:1.5}.detail-review-recorded small{display:block;margin-top:11px;color:var(--muted);font-size:.7rem}
.rating-picker{display:flex;align-items:center;gap:5px;margin:3px 0 7px}.rating-star{width:36px;height:36px;padding:0;border:1px solid var(--line);border-radius:10px;color:#c8b9bd;background:var(--surface);font-size:1.35rem;line-height:1;cursor:pointer;transition:.16s ease}.rating-star:hover,.rating-star.is-active{border-color:var(--gold);color:var(--gold);background:#fff8e8;transform:translateY(-1px)}.rating-star:focus-visible{outline:3px solid rgba(217,154,43,.28);outline-offset:2px}.rating-helper{margin:0;color:var(--muted);font-size:.75rem}.rating-helper strong{color:var(--ink)}.rating-value{position:absolute!important;width:1px!important;height:1px!important;padding:0!important;margin:-1px!important;overflow:hidden!important;clip:rect(0,0,0,0)!important;white-space:nowrap!important;border:0!important}
.file-drop{position:relative;display:flex;align-items:center;gap:10px;min-height:64px;padding:10px 12px;border:1px dashed var(--line);border-radius:12px;background:var(--bg);cursor:pointer;transition:.16s ease}.file-drop:hover,.file-drop:focus-within,.file-drop.is-dragging{border-color:var(--brand);background:var(--soft)}.file-drop.has-file{border-style:solid;border-color:rgba(21,128,61,.4);background:rgba(21,128,61,.06)}.file-drop-icon{display:grid;place-items:center;flex:0 0 34px;width:34px;height:34px;border-radius:10px;color:var(--brand-tx);background:var(--surface);font-size:1rem}.file-drop-copy{min-width:0}.file-drop-copy strong,.file-drop-copy small{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.file-drop-copy strong{font-size:.76rem}.file-drop-copy small{margin-top:3px;color:var(--muted);font-size:.65rem}.file-drop input{position:absolute;width:1px;height:1px;opacity:0;pointer-events:none}
@media (max-width:1000px){.detail-content{grid-template-columns:1fr}.detail-meta-grid{grid-template-columns:repeat(2,1fr)}}
@media (max-width:600px){.detail-top{margin-top:20px}.detail-hero{grid-template-columns:1fr;padding:21px}.detail-code{align-items:flex-start;flex-direction:row;flex-wrap:wrap}.detail-meta-grid{grid-template-columns:1fr 1fr;gap:8px}.detail-meta{padding:13px}.detail-card{padding:18px}.detail-form-grid{grid-template-columns:1fr}.detail-form-grid .wide{grid-column:auto}.detail-form-actions{justify-content:stretch}.detail-button{width:100%}}
/* dialog + bar */
dialog{width:min(440px,92vw);padding:32px;border:0;border-radius:24px;background:var(--surface);color:var(--ink);box-shadow:0 30px 80px rgba(0,0,0,.35);text-align:center}
dialog::backdrop{background:rgba(29,8,16,.6);backdrop-filter:blur(4px)}
dialog[open]{animation:pop .3s ease}
@keyframes pop{from{opacity:0;transform:translateY(12px) scale(.97)}}
.okic{display:grid;place-items:center;width:64px;height:64px;margin:0 auto 14px;border-radius:50%;background:var(--ok);color:#fff;font-size:30px}
dialog h3{margin:0 0 6px;font-size:1.4rem;font-weight:800}
.code{display:inline-block;margin:12px 0;padding:8px 16px;border-radius:10px;background:var(--soft);color:var(--brand-tx);font-weight:800;letter-spacing:.08em}
.bar{display:none}
footer{padding:28px 0 40px;text-align:center;color:var(--muted);font-size:.85rem}
@media (max-width:1000px){.layout{grid-template-columns:1fr}.panel{position:static}.mobile-booking-bar{position:fixed;left:0;right:0;bottom:0;z-index:40;display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 18px calc(12px + env(safe-area-inset-bottom,0px));background:var(--surface);border-top:1px solid var(--line);box-shadow:0 -8px 24px rgba(0,0,0,.12);transform:translateY(110%);transition:transform .25s}.mobile-booking-bar.show{transform:none}.mobile-booking-bar strong{font-size:1.05rem}.mobile-booking-bar small{display:block;color:var(--muted)}.mobile-booking-bar button{border:0;border-radius:12px;padding:12px 22px;background:var(--brand);color:#fff;font-weight:700}}
@media (max-width:760px){.wrap{padding:0 16px}.top .wrap{min-height:68px}.top nav .top-link{display:none}.top-nav{gap:4px}.top-action{margin-left:0;padding:9px 11px;font-size:.72rem}.top-action .i{display:none}.hero{padding:44px 0 110px}.search{top:68px;grid-template-columns:1fr 1fr;width:100%;border-radius:18px;padding:6px}.field{min-height:58px;padding:9px 12px;border-right:0;border-bottom:1px solid var(--line)}.field.g{grid-column:1/-1;border-bottom:0}.go{grid-column:1/-1;min-height:48px;justify-content:center;margin-top:5px;border-radius:14px}.date-popover{left:0;max-width:calc(100vw - 32px)}.trust-grid{grid-template-columns:1fr;gap:8px;margin-top:14px}.trust-item{padding:11px 12px;border-radius:13px}.trust-item>span{width:30px;height:30px;border-radius:9px;font-size:15px}.trust-item strong{font-size:.73rem}.trust-item small{font-size:.65rem}.layout{gap:24px;padding:28px 0 90px}.portal-side-rail{display:none}.head{align-items:flex-start;margin-bottom:14px}.head h2{font-size:1.35rem}.head p{font-size:.8rem}.results-total{display:none}.tools{align-items:stretch;flex-direction:column;gap:9px;margin-bottom:18px}.chips{padding-bottom:3px}.chip{padding:7px 13px;font-size:.76rem}.sort-control{justify-content:space-between}.sort-control select{flex:1}.sort-picker{flex:1;min-width:0}.grid{grid-template-columns:1fr;gap:24px}.media{height:220px;border-radius:18px}.info{padding-top:10px}.row strong{font-size:.95rem}.sub{font-size:.8rem}.price strong{font-size:1.05rem}.fg{grid-template-columns:1fr;gap:10px}.fg .w{grid-column:auto}.panel{padding:18px;border-radius:20px}.panel h3{font-size:1.1rem}.safe{font-size:.68rem}.mobile-booking-bar{padding-left:16px;padding-right:16px}.mobile-booking-bar button{padding:11px 16px}}
@media (max-width:480px){.top .wrap{padding:0 12px}.top .brand{font-size:.78rem}.mark{width:36px;height:36px;border-radius:11px}.brand-copy small{display:none}.secure-chip{margin-left:0;padding:7px}.secure-chip span{display:none}.top-action{padding:8px 9px;font-size:.66rem}.search{margin-top:18px}.date-trigger strong{font-size:.82rem}.field span,.field .lbl{font-size:.66rem}.stepper{gap:8px}.stepper output{min-width:65px;font-size:.82rem}.calendar-head strong{font-size:.74rem}.calendar-day{min-height:29px}.media{height:205px}.panel{padding:16px}.dates{padding:10px 11px;font-size:.78rem}}
@media (max-width:760px){.room-detail-modal{padding:0}.room-detail-dialog{width:100%;height:100%;max-height:none;border-radius:0}.room-detail-close{top:12px;right:12px}.detail-gallery{height:230px;grid-template-columns:1fr;grid-template-rows:1fr;border-radius:0}.detail-gallery-main{grid-row:auto}.detail-gallery-tile{display:none}.detail-layout{grid-template-columns:1fr;gap:22px;padding:22px 18px 34px}.detail-copy h2{font-size:1.35rem}.detail-copy-top{padding-right:38px}.detail-share{padding:5px 0}.detail-rating-row{margin:13px 0;padding-bottom:13px}.detail-reserve-card{position:static;padding:18px;border-radius:17px}.detail-description,.detail-amenities{padding-top:18px}}
@media (prefers-reduced-motion:reduce){*,*::before,*::after{transition:none!important;animation:none!important}html{scroll-behavior:auto}}
</style>
</head>
<body>
<svg width="0" height="0" style="position:absolute" aria-hidden="true"><defs>
<symbol id="bed" viewBox="0 0 24 24"><path d="M2 4v16M2 8h18a2 2 0 0 1 2 2v10M2 17h20M6 8v9"/></symbol>
<symbol id="srch" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></symbol>
<symbol id="heart" viewBox="0 0 24 24"><path d="M19 14c1.5-1.5 3-3.2 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.8 0-3 .5-4.5 2-1.5-1.5-2.7-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4 3 5.5l7 7Z"/></symbol>
<symbol id="star" viewBox="0 0 24 24"><path d="m12 2 3.1 6.6 6.9.7-5 4.8 1.2 6.9-6.2-3.2-6.2 3.2L7 14.1 2 9.3l6.9-.7z"/></symbol>
<symbol id="ck" viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></symbol>
<symbol id="sh" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/></symbol>
<symbol id="cl" viewBox="0 0 24 24"><path d="m6 6 12 12M18 6 6 18"/></symbol>
<symbol id="pl" viewBox="0 0 24 24"><path d="M5 12h14M12 5v14"/></symbol>
<symbol id="mi" viewBox="0 0 24 24"><path d="M5 12h14"/></symbol>
<symbol id="ar" viewBox="0 0 24 24"><path d="M5 12h14m-6-6 6 6-6 6"/></symbol>
<symbol id="bk" viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"/></symbol>
<symbol id="mo" viewBox="0 0 24 24"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></symbol>
<symbol id="tag" viewBox="0 0 24 24"><path d="M20 12 12 20 3 11V3h8z"/><circle cx="7.5" cy="7.5" r=".5"/></symbol>
</defs></svg>

@yield('content')
{{--
<header class="top"><div class="wrap">
  <div class="brand"><span class="mark"><svg class="i"><use href="#bed"/></svg></span>Hotel Sistema Hospedaje</div>
  <nav><span class="l"><svg class="i"><use href="#sh"/></svg>Reserva segura</span>
  <button class="theme" id="theme" aria-label="Cambiar tema"><svg class="i"><use href="#mo"/></svg></button></nav>
</div></header>

<div class="wrap">
  <div class="search" role="search">
    <div class="field"><label for="ci">Entrada</label><input type="date" id="ci"></div>
    <div class="field"><label for="co">Salida</label><input type="date" id="co"></div>
    <div class="field g"><span class="lbl">Huéspedes</span>
      <div class="stepper"><button type="button" id="gm" aria-label="Menos huéspedes"><svg class="i"><use href="#mi"/></svg></button><output id="gn" aria-live="polite">1 adulto</output><button type="button" id="gp" aria-label="Más huéspedes"><svg class="i"><use href="#pl"/></svg></button></div></div>
    <button class="go" id="go"><svg class="i"><use href="#srch"/></svg>Ver disponibilidad</button>
  </div>

  <div class="layout" id="rooms">
    <section>
      <div class="head"><div><h2>Alojamientos disponibles</h2><p id="meta">Elige una habitación para reservar.</p></div></div>
      <div class="tools"><div class="chips" id="chips"></div>
        <select class="sort" id="sort" aria-label="Ordenar"><option value="rec">Recomendadas</option><option value="lo">Precio: menor a mayor</option><option value="hi">Precio: mayor a menor</option><option value="rt">Mejor valoradas</option></select></div>
      <div class="grid" id="grid"></div>
    </section>

    <aside class="panel" id="panel" aria-label="Tu reserva">
      <h3>Completa tu reserva</h3>
      <div class="sel" id="sel">Selecciona una habitación para continuar.</div>
      <div class="dates"><span><small>Entrada</small><b id="d1"></b></span><svg class="i"><use href="#ar"/></svg><span style="text-align:right"><small>Salida</small><b id="d2"></b></span></div>
      <ul class="sum" id="sum"></ul>
      <form id="f" novalidate>
        <div class="fg">
          <div><label for="n">Nombres *</label><input id="n" required autocomplete="given-name"></div>
          <div><label for="a">Apellidos *</label><input id="a" required autocomplete="family-name"></div>
          <div class="w"><label for="e">Correo electrónico *</label><input id="e" type="email" required autocomplete="email"></div>
          <div><label for="t">Teléfono</label><input id="t" type="tel" autocomplete="tel"></div>
          <div><label for="dn">Documento *</label><input id="dn" required inputmode="numeric" minlength="8"></div>
        </div>
        <button class="book" id="book" disabled>Selecciona una habitación</button>
      </form>
      <p class="safe"><svg class="i"><use href="#sh"/></svg>Pagas en el hotel. Cancelación gratuita hasta 24 h antes.</p>
    </aside>
  </div>
  <footer>Hotel Sistema Hospedaje · Portal de huéspedes</footer>
</div>

<div class="bar" id="bar"><div><b id="bt"></b><small id="bn"></small></div><button id="bgo">Reservar</button></div>

<dialog id="ok"><div class="okic"><svg class="i"><use href="#ck"/></svg></div>
  <h3>¡Reserva solicitada!</h3><p id="okp" style="margin:0;color:var(--muted)"></p>
  <div class="code" id="code"></div><p style="margin:0 0 18px;color:var(--muted);font-size:.85rem">Guarda este código para tu llegada.</p>
  <button class="book" style="margin:0" id="close">Entendido</button></dialog>

<script>
const ROOMS=[
{id:102,type:'Doble',cap:2,price:140,rt:4.9,am:['Wifi','TV','Escritorio'],h:345},
{id:103,type:'Individual',cap:1,price:90,rt:4.9,am:['Wifi','Aire acondicionado','TV'],h:352},
{id:104,type:'Triple',cap:3,price:210,rt:4.9,am:['Estadía cómoda','Wifi'],h:335},
{id:105,type:'Doble',cap:2,price:150,rt:4.8,am:['Wifi','TV','Balcón'],h:8},
{id:106,type:'Suite',cap:4,price:320,rt:5.0,am:['Sala','Tina','Wifi'],h:320},
{id:107,type:'Individual',cap:1,price:95,rt:4.7,am:['Wifi','Escritorio'],h:0}
];
const $=s=>document.querySelector(s);
const S={sel:null,type:'Todas',sort:'rec',g:1,favs:[]};
try{S.favs=JSON.parse(localStorage.getItem('favs')||'[]')}catch(e){}
const iso=d=>new Date(d.getTime()-d.getTimezoneOffset()*6e4).toISOString().slice(0,10);
const D=v=>new Date(v+'T00:00:00');
const fmt=v=>D(v).toLocaleDateString('es-PE',{weekday:'short',day:'numeric',month:'short'});
const money=n=>'S/ '+n.toFixed(2);
const ci=$('#ci'),co=$('#co'),today=new Date();
const add=(d,n)=>{const x=new Date(d);x.setDate(x.getDate()+n);return x};
ci.min=iso(today);ci.value=iso(add(today,1));co.value=iso(add(today,2));co.min=iso(add(today,2));
const nights=()=>Math.max(1,Math.round((D(co.value)-D(ci.value))/864e5));
const bg=h=>`linear-gradient(140deg,hsl(${h} 70% 28%),hsl(${h} 75% 46%))`;

function chips(){const t=['Todas','Individual','Doble','Triple','Suite'];
 $('#chips').innerHTML=t.map(x=>`<button class="chip" data-t="${x}" aria-pressed="${x===S.type}">${x}</button>`).join('')}

function grid(){
 let L=ROOMS.filter(r=>r.cap>=S.g&&(S.type==='Todas'||r.type===S.type));
 const s={lo:(a,b)=>a.price-b.price,hi:(a,b)=>b.price-a.price,rt:(a,b)=>b.rt-a.rt}[S.sort];
 if(s)L=[...L].sort(s);
 if(S.sel&&!L.some(r=>r.id===S.sel))S.sel=null;
 $('#meta').textContent=`${L.length} ${L.length===1?'opción':'opciones'} para ${S.g} ${S.g===1?'huésped':'huéspedes'} · ${nights()} ${nights()===1?'noche':'noches'}`;
 $('#grid').innerHTML=L.length?L.map(r=>`<article class="room${r.id===S.sel?' on':''}">
  <button class="pick" data-id="${r.id}" aria-pressed="${r.id===S.sel}">
   <div class="media" style="background:${bg(r.h)}"><span class="tag"><svg class="i"><use href="#ck"/></svg>Disponible</span><svg class="i"><use href="#bed"/></svg></div>
   <div class="info"><div class="row"><strong>Habitación ${r.id}</strong><span class="rate"><svg class="i"><use href="#star"/></svg>${r.rt.toFixed(1)}</span></div>
   <p class="sub">${r.type} · hasta ${r.cap} ${r.cap===1?'persona':'personas'}</p>
   <div class="am">${r.am.map(a=>`<span>${a}</span>`).join('')}</div>
   <div class="price"><strong>${money(r.price)}</strong> por noche</div></div></button>
  <button class="fav" data-f="${r.id}" aria-pressed="${S.favs.includes(r.id)}" aria-label="Guardar en favoritos"><svg class="i"><use href="#heart"/></svg></button>
 </article>`).join(''):`<div class="empty"><strong>No hay habitaciones para esa búsqueda</strong>Prueba con menos huéspedes o cambia el tipo de habitación.</div>`;
 panel();
}

function panel(){
 const r=ROOMS.find(x=>x.id===S.sel),n=nights();
 $('#d1').textContent=fmt(ci.value);$('#d2').textContent=fmt(co.value);
 const sel=$('#sel'),book=$('#book'),bar=$('#bar');
 sel.classList.toggle('has',!!r);
 if(r){
  sel.innerHTML=`<span class="dot" style="background:${bg(r.h)}"><svg class="i"><use href="#bed"/></svg></span><span><b>Habitación ${r.id}</b>${r.type} · hasta ${r.cap} ${r.cap===1?'persona':'personas'}</span>`;
  $('#sum').innerHTML=`<li><span>${money(r.price)} × ${n} ${n===1?'noche':'noches'}</span><span>${money(r.price*n)}</span></li><li><span>Impuestos y cargos</span><span>Incluidos</span></li><li class="t"><span>Total</span><span>${money(r.price*n)}</span></li>`;
  book.disabled=false;book.textContent='Solicitar reserva';
  $('#bt').textContent=money(r.price*n);$('#bn').textContent=`Hab. ${r.id} · ${n} ${n===1?'noche':'noches'}`;
  bar.classList.add('show');
 }else{
  sel.textContent='Selecciona una habitación para continuar.';$('#sum').innerHTML='';
  book.disabled=true;book.textContent='Selecciona una habitación';bar.classList.remove('show');
 }
}

$('#chips').onclick=e=>{const b=e.target.closest('.chip');if(!b)return;S.type=b.dataset.t;chips();grid()};
$('#sort').onchange=e=>{S.sort=e.target.value;grid()};
$('#grid').onclick=e=>{
 const f=e.target.closest('.fav');
 if(f){const id=+f.dataset.f;S.favs=S.favs.includes(id)?S.favs.filter(x=>x!==id):[...S.favs,id];
  try{localStorage.setItem('favs',JSON.stringify(S.favs))}catch(x){}
  f.setAttribute('aria-pressed',S.favs.includes(id));return}
 const p=e.target.closest('.pick');if(!p)return;
 S.sel=+p.dataset.id;grid();
 if(innerWidth<=1000)$('#bar').classList.add('show');
};
const gset=()=>{$('#gn').textContent=`${S.g} ${S.g===1?'adulto':'adultos'}`;grid()};
$('#gm').onclick=()=>{if(S.g>1){S.g--;gset()}};
$('#gp').onclick=()=>{if(S.g<4){S.g++;gset()}};
ci.onchange=()=>{const min=iso(add(D(ci.value),1));co.min=min;if(co.value<min)co.value=min;grid()};
co.onchange=grid;
$('#go').onclick=()=>$('#rooms').scrollIntoView();
$('#bgo').onclick=()=>$('#panel').scrollIntoView();
$('#f').onsubmit=e=>{
 e.preventDefault();
 const f=e.target;if(!f.checkValidity()){f.reportValidity();return}
 const r=ROOMS.find(x=>x.id===S.sel);if(!r)return;
 $('#okp').textContent=`${$('#n').value}, tu Habitación ${r.id} está reservada del ${fmt(ci.value)} al ${fmt(co.value)}. Total: ${money(r.price*nights())}.`;
 $('#code').textContent='HSP-'+Math.random().toString(36).slice(2,8).toUpperCase();
 $('#ok').showModal();f.reset();
};
$('#close').onclick=()=>$('#ok').close();
$('#theme').onclick=()=>{const d=document.documentElement,dark=(d.dataset.theme||(matchMedia('(prefers-color-scheme:dark)').matches?'dark':'light'))==='dark';d.dataset.theme=dark?'light':'dark'};
chips();gset();
</script>
--}}
</body>
</html>
