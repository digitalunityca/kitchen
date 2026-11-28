{{-- Kids' homework: an avatar button per kid in the side menu, and the kid's own area in an overlay (screens from KidController). --}}
@if ($kids !== [])
@push('menu-items')
  @foreach ($kids as $kid)
    <span class="kid-btn-wrap">
      <button type="button" class="kid-btn{{ $kid['photo'] ? ' has-photo' : '' }}" data-kid="{{ $kid['id'] }}" style="--kid: {{ $kid['color'] }}" aria-label="{{ __(':name’s homework', ['name' => $kid['name']]) }}">@if ($kid['photo'])<img src="{{ $kid['photo'] }}" alt="" width="56" height="56">@else{{ $kid['badge'] }}@endif</button>
      <span class="kid-badge" data-kid-badge="{{ $kid['id'] }}" @if (! $kid['unseen']) hidden @endif>+{{ $kid['unseen'] }}</span>
    </span>
  @endforeach
  <span class="menu-divider" aria-hidden="true"></span>
@endpush

{{-- The celebration when a parent approves sheets or a reward is bought (from the tablet or a phone). --}}
<div class="hw-cheer" id="hw-cheer" hidden role="status" aria-live="polite" data-events="{{ route('modules.homework.events') }}" data-cursor="{{ $cursor }}" data-voice="{{ $voice ? '1' : '0' }}">
  <canvas class="hw-cheer-confetti" aria-hidden="true"></canvas>
  <div class="hw-cheer-card">
    <span class="hw-cheer-face" data-cheer-face></span>
    <p class="hw-cheer-title" data-cheer-title></p>
    <p class="hw-cheer-points"><b data-cheer-points>0</b> {{ __('points') }}</p>
    <p class="hw-cheer-note" data-cheer-note></p>
  </div>
</div>
@php($cheerKids = collect($kids)->keyBy('id')->map(fn ($k) => \Illuminate\Support\Arr::only($k, ['name', 'badge', 'color', 'photo'])))
<script type="application/json" id="hw-kids">{!! json_encode($cheerKids, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>

<div class="kid-overlay" id="kid-overlay" hidden role="dialog" aria-modal="true" data-csrf="{{ csrf_token() }}">
  @foreach ($kids as $kid)
    <section class="kid-sheet" data-kid-sheet="{{ $kid['id'] }}" style="--kid: {{ $kid['color'] }}; --kid-ink: {{ \App\Modules\Homework\HomeworkModule::ink($kid['color']) }}" hidden aria-label="{{ __(':name’s homework', ['name' => $kid['name']]) }}"
      data-lock="{{ route('modules.homework.lock', $kid['id']) }}">
      <button type="button" class="kid-close" aria-label="{{ __('Close') }}">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
      </button>
      @if ($kid['background'] ?? null)
        <div class="kz-theme" aria-hidden="true"><img class="kz-theme-art kz-theme-photo" src="{{ $kid['background'] }}" alt=""></div>
      @elseif ($kid['theme'] ?? null)
        <div class="kz-theme" aria-hidden="true">@include('modules.homework.kid.themes.'.$kid['theme'])</div>
      @endif
      <div class="kid-body" data-src="{{ route('modules.homework.sheet', $kid['id']) }}"><p class="kz-loading">{{ __('Loading…') }}</p></div>
    </section>
  @endforeach
</div>

@push('styles')
<style>
  .kid-btn {
    width: 56px; height: 56px; border-radius: 999px; display: flex; align-items: center; justify-content: center;
    font-size: 24px; font-weight: 600; color: #fff; background: var(--kid); box-shadow: 0 2px 8px rgba(0,0,0,.12);
    transition: transform .15s ease;
  }
  .kid-btn:active { transform: scale(.94); }
  .kid-btn-wrap { position: relative; display: flex; }
  .kid-badge { position: absolute; top: -6px; right: -8px; min-width: 30px; height: 26px; padding: 0 7px; border-radius: 999px; background: #34C759; color: #fff; font-size: 14px; font-weight: 700; display: flex; align-items: center; justify-content: center; box-shadow: 0 0 0 2px var(--card); font-variant-numeric: tabular-nums; animation: kz-pop .4s cubic-bezier(.2,1.6,.4,1); }
  .kid-badge[hidden] { display: none; }
  @keyframes kz-pop { from { transform: scale(.3); opacity: 0; } }
  .hw-cheer { position: fixed; inset: 0; z-index: 95; display: flex; align-items: center; justify-content: center; background: rgba(0,0,0,.42); animation: kz-fade .25s ease; }
  .hw-cheer[hidden] { display: none; }
  .hw-cheer-confetti { position: absolute; inset: 0; width: 100%; height: 100%; pointer-events: none; }
  .hw-cheer-card { position: relative; background: var(--bg); border-radius: 32px; padding: 34px 56px 30px; display: flex; flex-direction: column; align-items: center; gap: 8px; box-shadow: 0 30px 80px rgba(0,0,0,.35); text-align: center; animation: hw-cheer-in .55s cubic-bezier(.2,1.4,.4,1); min-width: 420px; }
  body.night .hw-cheer-card { background: #1C1C1E; }
  @keyframes hw-cheer-in { from { transform: scale(.6) translateY(30px); opacity: 0; } }
  .hw-cheer-face { width: 132px; height: 132px; border-radius: 999px; border: 5px solid var(--kid, #34C759); overflow: hidden; display: flex; align-items: center; justify-content: center; background: var(--kid, #34C759); color: #fff; font-size: 60px; font-weight: 600; margin-bottom: 6px; }
  .hw-cheer-face img { width: 100%; height: 100%; object-fit: cover; }
  .hw-cheer-title { margin: 0; font-size: 34px; font-weight: 700; letter-spacing: -.02em; }
  .hw-cheer-points { margin: 0; font-size: 22px; color: var(--sub); }
  .hw-cheer-points b { font-size: 48px; color: var(--text); font-weight: 700; font-variant-numeric: tabular-nums; margin-right: 4px; }
  .hw-cheer-note { margin: 0; font-size: 18px; color: var(--sub); }
  @media (prefers-reduced-motion: reduce) { .hw-cheer-card, .kid-badge { animation: none; } }
  .kid-btn.has-photo { padding: 0; overflow: hidden; box-shadow: 0 0 0 3px var(--kid), 0 2px 8px rgba(0,0,0,.12); }
  .kid-btn img { width: 100%; height: 100%; object-fit: cover; border-radius: 999px; display: block; }
  .kid-overlay { position: fixed; inset: 0; z-index: 60; background: rgba(0,0,0,.35); display: flex; align-items: center; justify-content: center; padding: 16px; }
  .kid-overlay[hidden], .kid-sheet[hidden] { display: none; }
  .kid-sheet { position: relative; width: min(1180px, 100%); height: 100%; background: var(--bg); border-radius: 28px; padding: 20px 24px; box-shadow: 0 30px 80px rgba(0,0,0,.3); display: flex; flex-direction: column; }
  body.night .kid-sheet { background: #0E0E10; box-shadow: 0 0 0 1px rgba(255,255,255,.08); }
  .kid-close { position: absolute; top: 18px; right: 20px; z-index: 3; width: 52px; height: 52px; border-radius: 999px; background: var(--card); box-shadow: var(--shadow); display: flex; align-items: center; justify-content: center; color: var(--text); }
  .kid-close:active { transform: scale(.94); }
  .kid-body { flex: 1; min-height: 0; display: flex; flex-direction: column; position: relative; z-index: 1; }
  /* The kid's theme: a soft drawing behind the white cards, a little stronger on the home screen. */
  .kz-theme { position: absolute; inset: 0; border-radius: inherit; overflow: hidden; pointer-events: none; z-index: 0; opacity: .35; transition: opacity .3s ease; }
  .kid-sheet:has([data-screen="home"]) .kz-theme { opacity: .75; }
  .kz-theme-art { width: 100%; height: 100%; display: block; }
  .kz-theme-photo { object-fit: cover; object-position: center top; filter: saturate(.9); }
  body.night .kz-theme { opacity: .12; }
  body.night .kid-sheet:has([data-screen="home"]) .kz-theme { opacity: .2; }
  .kid-close { z-index: 2; }
  /* On the home screen the cards let the theme show through a little (text stays on near-white). */
  .kid-sheet:has(.kz-theme) .kz-home .kz-score, .kid-sheet:has(.kz-theme) .kz-home .kz-tile { background: rgba(255,255,255,.8); -webkit-backdrop-filter: blur(8px); backdrop-filter: blur(8px); }
  body.night .kid-sheet:has(.kz-theme) .kz-home .kz-score, body.night .kid-sheet:has(.kz-theme) .kz-home .kz-tile { background: rgba(28,28,30,.85); }
  .kz-loading { color: var(--sub); text-align: center; padding: 30px 0; margin: auto; }

  /* Every screen */
  .kz { flex: 1; min-height: 0; display: flex; flex-direction: column; gap: 14px; position: relative; }
  .kz-icon { flex: none; display: block; }
  .kz-head { display: flex; align-items: center; gap: 14px; min-height: 56px; padding-right: 72px; }
  .kz-head h2 { flex: 1; margin: 0; font-size: 28px; font-weight: 600; letter-spacing: -.02em; }
  .kz-avatar { width: 52px; height: 52px; border-radius: 999px; flex: none; display: flex; align-items: center; justify-content: center; background: var(--kid); color: #fff; font-size: 26px; font-weight: 600; }
  .kz-avatar.big { width: 160px; height: 160px; font-size: 64px; box-shadow: 0 8px 24px rgba(0,0,0,.14); }
  img.kz-avatar { object-fit: cover; background: var(--fill); border: 3px solid var(--kid); }
  img.kz-avatar.big { border-width: 5px; }
  .kz-back { width: 52px; height: 52px; border-radius: 999px; background: var(--card); box-shadow: var(--shadow); color: var(--text); display: flex; align-items: center; justify-content: center; flex: none; }
  .kz-points { display: inline-flex; align-items: center; gap: 6px; background: var(--card); box-shadow: var(--shadow); border-radius: 999px; padding: 10px 16px 10px 12px; color: var(--kid-ink); }
  body.night .kz-points { color: var(--kid); }
  .kz-points b { font-size: 20px; font-weight: 600; color: var(--text); font-variant-numeric: tabular-nums; }
  .kz-h { margin: 6px 0 0; font-size: 20px; font-weight: 600; letter-spacing: -.01em; }
  .kz-hint, .kz-quiet { margin: 0; color: var(--sub); font-size: 17px; }
  .kz-quiet b { color: var(--text); font-weight: 600; }
  .kz-sub { margin: 0; color: var(--sub); font-size: 16px; }
  .kz-error { margin: 0; color: #D70015; font-size: 17px; font-weight: 500; }
  body.night .kz-error { color: #FF6961; }
  .kz-pick[hidden], .kz-error[hidden], [data-done][hidden], .kz-parent[hidden], .kz-choice-count[hidden], [data-decision][hidden] { display: none; }
  .kz-scroll { overflow-y: auto; min-height: 0; flex: 1; overscroll-behavior: contain; }
  .kz-btn { flex: none; min-height: 52px; padding: 0 22px; border-radius: 16px; background: var(--kid-ink); color: #fff; font-size: 18px; font-weight: 600; }
  .kz-btn.ghost { background: var(--fill); color: var(--text); }
  .kz-btn:active, .kz-tile:active, .kz-choice:active, .kz-print:active, .kz-keys button:active, .kz-back:active { transform: scale(.97); }
  .kz button { transition: transform .12s cubic-bezier(.2,.8,.2,1), background-color .2s ease, opacity .2s ease; }
  .kz-empty { margin: auto; display: flex; flex-direction: column; align-items: center; gap: 10px; text-align: center; padding: 24px; }
  .kz-empty-icon, .kz-done-icon { width: 96px; height: 96px; border-radius: 999px; display: flex; align-items: center; justify-content: center; background: var(--card); box-shadow: var(--shadow); color: var(--kid-ink); margin-bottom: 6px; }
  body.night .kz-empty-icon, body.night .kz-done-icon { color: var(--kid); }
  .kz-empty b { font-size: 24px; font-weight: 600; }
  .kz-empty p { margin: 0; color: var(--sub); font-size: 18px; }

  /* PIN */
  .kz-pin { flex-direction: row; align-items: center; justify-content: center; gap: 72px; }
  .kz-pin-who { display: flex; flex-direction: column; align-items: center; gap: 10px; text-align: center; max-width: 360px; }
  .kz-pin-who h2 { margin: 6px 0 0; font-size: 32px; font-weight: 600; letter-spacing: -.02em; }
  .kz-pin-who p { margin: 0; color: var(--sub); font-size: 19px; line-height: 1.4; }
  .kz-pin-who .kz-error { color: #D70015; min-height: 24px; }
  .kz-pad { display: flex; flex-direction: column; align-items: center; gap: 18px; }
  .kz-dots { display: flex; gap: 16px; height: 18px; align-items: center; justify-content: center; }
  .kz-dots i { width: 16px; height: 16px; border-radius: 999px; border: 2px solid var(--sub); transition: background-color .15s ease, border-color .15s ease, transform .15s ease; }
  .kz-dots i.on { background: var(--text); border-color: var(--text); transform: scale(1.1); }
  .kz-keys { display: grid; grid-template-columns: repeat(3, 84px); gap: 14px; }
  .kz-keys button { height: 84px; border-radius: 999px; background: var(--card); box-shadow: var(--shadow); color: var(--text); font-size: 32px; font-weight: 500; display: flex; align-items: center; justify-content: center; font-variant-numeric: tabular-nums; }
  .kz-keys .kz-key-soft { background: transparent; box-shadow: none; color: var(--sub); }
  .kz-keys .kz-key-ok { background: var(--kid-ink); color: #fff; }
  .kz-keys .kz-key-ok:disabled { background: var(--fill); color: var(--sub); box-shadow: none; }
  .kz-keys button:disabled { cursor: default; }
  .kz-keys.locked button { opacity: .4; }
  @keyframes kz-shake { 0%, 100% { transform: translateX(0); } 20% { transform: translateX(-12px); } 40% { transform: translateX(10px); } 60% { transform: translateX(-6px); } 80% { transform: translateX(4px); } }
  .kz-dots.shake { animation: kz-shake .4s cubic-bezier(.36,.07,.19,.97); }
  .kz-dots.shake i { border-color: #FF3B30; }

  /* Home */
  .kz-home-grid { flex: 1; min-height: 0; display: grid; grid-template-columns: minmax(280px, 1fr) 2fr; gap: 18px; }
  .kz-score { background: var(--card); box-shadow: var(--shadow); border-radius: 26px; padding: 30px 28px; display: flex; flex-direction: column; justify-content: center; }
  .kz-score-num { font-size: 112px; line-height: .95; font-weight: 600; letter-spacing: -.04em; font-variant-numeric: tabular-nums; }
  .kz-score-label { font-size: 22px; color: var(--sub); font-weight: 500; margin-top: 4px; }
  .kz-today { margin-top: 30px; padding-top: 22px; border-top: 1px solid var(--line); display: flex; flex-direction: column; gap: 10px; }
  .kz-today p { margin: 0; font-size: 19px; }
  .kz-today .kz-sub { font-size: 16px; }
  .kz-today b { font-weight: 600; }
  .kz-steps { display: flex; gap: 6px; }
  .kz-steps i { flex: 1; height: 10px; border-radius: 99px; background: var(--fill); }
  .kz-steps i.on { background: var(--kid); }
  .kz-tiles { display: grid; grid-template-columns: repeat(3, 1fr); grid-template-rows: 1fr 1fr auto; gap: 18px; }
  .kz-tiles .kz-tile-main { grid-row: span 3; justify-content: space-between; }
  .kz-tile-main .kz-tile-sheets { display: flex; flex-wrap: wrap; gap: 8px; margin: auto 0 12px; }
  .kz-tile-sheets i { width: 40px; height: 40px; border-radius: 12px; background: var(--fill); color: var(--sub); display: flex; align-items: center; justify-content: center; font-style: normal; }
  .kz-tile-sheets i.checked { background: rgba(52,199,89,.18); color: #1E7A34; }
  .kz-tiles .kz-tile-small { grid-column: span 2; flex-direction: row; align-items: center; justify-content: flex-start; gap: 14px; padding: 14px 20px; }
  .kz-tile-small b { font-size: 20px; }
  .kz-tile-small small { font-size: 15px; }
  .kz-score-star { color: var(--kid); margin-bottom: 6px; }
  .kz-today-title { font-size: 15px !important; font-weight: 600; color: var(--sub); text-transform: uppercase; letter-spacing: .04em; }
  .kz-chore-emoji { font-size: 34px; line-height: 1; flex: none; }
  .kz-row-icon.kz-chore-emoji { font-size: 24px; }
  .kz-chore.is-done { opacity: .6; box-shadow: none; background: var(--fill); }
  .kz-chore-check { flex: none; width: 52px; height: 52px; border-radius: 999px; display: flex; align-items: center; justify-content: center; background: rgba(52,199,89,.16); color: #1E7A34; }
  .kz-tile { background: var(--card); box-shadow: var(--shadow); border-radius: 26px; padding: 24px; display: flex; flex-direction: column; align-items: flex-start; justify-content: flex-end; gap: 4px; text-align: left; color: var(--text); }
  .kz-tile-icon { width: 64px; height: 64px; border-radius: 20px; background: var(--kid); color: #fff; display: flex; align-items: center; justify-content: center; margin-bottom: auto; }
  .kz-tile b { font-size: 26px; font-weight: 600; letter-spacing: -.02em; }
  .kz-tile small { font-size: 17px; color: var(--sub); }

  /* Homework */
  .kz-pick { flex: 1; min-height: 0; display: flex; flex-direction: column; gap: 14px; }
  .kz-choices { flex: 1; min-height: 0; overflow-y: auto; display: grid; grid-template-columns: repeat(auto-fill, minmax(196px, 1fr)); grid-auto-rows: minmax(230px, auto); gap: 14px; align-content: start; padding: 2px; }
  .kz-choice { position: relative; background: var(--card); box-shadow: var(--shadow); border-radius: 24px; padding: 20px; display: flex; flex-direction: column; align-items: flex-start; gap: 2px; text-align: left; color: var(--text); border: 3px solid transparent; }
  .kz-choice-icon { width: 68px; height: 68px; border-radius: 20px; background: var(--fill); color: var(--text); display: flex; align-items: center; justify-content: center; margin-bottom: auto; transition: background-color .2s ease, color .2s ease; }
  .kz-choice b { font-size: 24px; font-weight: 600; margin-top: 14px; }
  .kz-choice small { font-size: 16px; color: var(--sub); }
  .kz-choice .kz-choice-left { font-size: 15px; }
  .kz-choice[aria-pressed="true"] { border-color: var(--kid-ink); }
  body.night .kz-choice[aria-pressed="true"] { border-color: var(--kid); }
  .kz-choice[aria-pressed="true"] .kz-choice-icon { background: var(--kid-ink); color: #fff; }
  .kz-choice:disabled { opacity: .45; box-shadow: none; }
  .kz-choice-wrap { position: relative; display: flex; }
  .kz-choice-wrap .kz-choice { flex: 1; }
  .kz-minus { position: absolute; right: 66px; top: 12px; width: 48px; height: 48px; border-radius: 999px; background: var(--fill); color: var(--text); font-size: 30px; font-weight: 500; line-height: 1; display: flex; align-items: center; justify-content: center; }
  .kz-minus[hidden] { display: none; }
  .kz-minus:active { transform: scale(.94); }
  .kz-choice-count { position: absolute; top: 16px; right: 16px; min-width: 40px; height: 40px; padding: 0 10px; border-radius: 999px; background: var(--kid-ink); color: #fff; font-size: 20px; font-weight: 600; display: flex; align-items: center; justify-content: center; font-variant-numeric: tabular-nums; }
  .kz-printbar { display: flex; align-items: center; gap: 16px; flex-wrap: wrap; background: var(--card); box-shadow: var(--shadow); border-radius: 24px; padding: 14px 14px 14px 24px; }
  .kz-printsum { margin: 0; font-size: 19px; color: var(--sub); }
  .kz-printsum b { color: var(--text); font-weight: 600; }
  .kz-printbar .kz-error { flex-basis: 100%; order: 3; }
  .kz-print { margin-left: auto; min-height: 64px; padding: 0 30px; border-radius: 20px; background: var(--kid-ink); color: #fff; font-size: 22px; font-weight: 600; display: inline-flex; align-items: center; gap: 12px; }
  .kz-print:disabled { background: var(--fill); color: var(--sub); }
  .kz-print.busy { opacity: .85; }
  .kz-print.busy .kz-icon { animation: kz-pulse 1.2s ease-in-out infinite; }
  @keyframes kz-pulse { 50% { transform: translateY(-3px); } }
  .kz-done { margin: auto; display: flex; flex-direction: column; align-items: center; gap: 12px; text-align: center; max-width: 520px; outline: none; animation: kz-in .35s cubic-bezier(.2,.8,.2,1); }
  .kz-done b { font-size: 30px; font-weight: 600; letter-spacing: -.02em; }
  .kz-done p { margin: 0 0 10px; font-size: 19px; color: var(--sub); line-height: 1.45; }
  .kz-done .kz-print { margin-left: 0; }
  @keyframes kz-in { from { opacity: 0; transform: translateY(12px) scale(.98); } }

  /* Rewards */
  .kz-toast { margin: 0; align-self: flex-start; background: rgba(52,199,89,.14); color: #1E7A34; border-radius: 14px; padding: 10px 16px; font-size: 18px; font-weight: 600; animation: kz-in .35s cubic-bezier(.2,.8,.2,1); }
  body.night .kz-toast { color: #4CD964; }
  .kz-toast-error { background: rgba(255,59,48,.12); color: #C4001A; }
  body.night .kz-toast-error { color: #FF6961; }
  .kz-rewards-list { list-style: none; margin: 10px 0 18px; padding: 0; display: grid; grid-template-columns: repeat(auto-fill, minmax(330px, 1fr)); gap: 12px; }
  .kz-reward { background: var(--card); box-shadow: var(--shadow); border-radius: 20px; padding: 16px 16px 16px 20px; display: flex; align-items: center; gap: 14px; min-height: 84px; border: 2px solid transparent; }
  .kz-reward-text { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 3px; }
  .kz-reward-text b { font-size: 19px; font-weight: 600; }
  .kz-reward-text small { font-size: 15px; color: var(--sub); }
  .kz-reward.is-ready { border-color: #34C759; }
  .kz-reward.is-ready small { color: #1E7A34; font-weight: 500; }
  body.night .kz-reward.is-ready small { color: #4CD964; }
  .kz-reward.is-locked, .kz-reward.is-reach { opacity: .5; box-shadow: none; background: var(--fill); }
  .kz-hint b { color: var(--text); font-weight: 600; }
  .kz-cost { flex: none; font-size: 22px; font-weight: 600; font-variant-numeric: tabular-nums; padding-right: 6px; }
  .kz-bar { display: block; height: 8px; border-radius: 99px; background: var(--fill); margin-top: 6px; overflow: hidden; }
  .kz-bar i { display: block; height: 100%; background: var(--kid); border-radius: 99px; }

  /* History */
  .kz-cols { flex: 1; min-height: 0; display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
  .kz-col { background: var(--card); box-shadow: var(--shadow); border-radius: 24px; padding: 20px 22px; display: flex; flex-direction: column; gap: 10px; min-height: 0; }
  .kz-col .kz-h { margin: 0; }
  .kz-list { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; }
  .kz-row { display: flex; align-items: center; gap: 14px; padding: 12px 0; border-top: 1px solid var(--line); }
  .kz-row:first-child { border-top: 0; }
  .kz-row-icon { width: 44px; height: 44px; border-radius: 14px; background: var(--fill); display: flex; align-items: center; justify-content: center; flex: none; }
  .kz-row-text { flex: 1; min-width: 0; display: flex; flex-direction: column; }
  .kz-row-text b { font-size: 19px; font-weight: 600; }
  .kz-row-text small { font-size: 15px; color: var(--sub); }
  .kz-day { margin: 14px 0 2px; font-size: 15px; font-weight: 600; color: var(--sub); }
  .kz-day:first-child { margin-top: 0; }
  .kz-line { display: flex; justify-content: space-between; gap: 12px; padding: 8px 0; font-size: 17px; border-top: 1px solid var(--line); }
  .kz-line:first-child { border-top: 0; }
  .kz-line b { font-weight: 600; font-variant-numeric: tabular-nums; }
  .kz-line .plus { color: #1E7A34; }
  body.night .kz-line .plus { color: #4CD964; }
  .kz-news-list:empty { display: none; }
  .kz-filters { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
  .kz-chip { min-height: 48px; padding: 0 18px; border-radius: 999px; background: var(--card); box-shadow: var(--shadow); color: var(--text); font-size: 17px; font-weight: 600; display: inline-flex; align-items: center; gap: 8px; }
  .kz-chip span { min-width: 26px; height: 26px; padding: 0 7px; border-radius: 999px; background: var(--fill); font-size: 14px; display: inline-flex; align-items: center; justify-content: center; font-variant-numeric: tabular-nums; }
  .kz-chip[aria-pressed="true"] { background: var(--kid-ink); color: #fff; }
  .kz-chip[aria-pressed="true"] span { background: rgba(255,255,255,.25); }
  .kz-week { margin-left: auto; }
  .kz-history-list { background: var(--card); box-shadow: var(--shadow); border-radius: 24px; padding: 6px 22px 16px; }
  .kz-history .kz-day { display: flex; justify-content: space-between; align-items: baseline; margin: 16px 0 2px; font-size: 16px; }
  .kz-day b { font-variant-numeric: tabular-nums; }
  .kz-day .plus, .kz-row-points.plus { color: #1E7A34; }
  .kz-day .minus, .kz-row-points.minus { color: var(--sub); }
  .kz-day-group[hidden], .kz-row[hidden], .kz-viewer[hidden], .kz-filter-empty[hidden] { display: none; }
  .kz-row { min-height: 72px; }
  .kz-row-points { font-size: 18px; font-variant-numeric: tabular-nums; padding-right: 4px; }
  .kz-no { display: inline-block; margin-right: 10px; padding: 1px 8px; border: 2px solid var(--text); border-radius: 8px; font-size: 15px; font-weight: 700; font-variant-numeric: tabular-nums; vertical-align: 2px; }
  .kz-badge { flex: none; border-radius: 999px; padding: 6px 12px; font-size: 14px; font-weight: 600; background: var(--fill); color: var(--sub); }
  .kz-badge.is-check { background: rgba(255,149,0,.16); color: #A65A00; }
  .kz-badge.is-done { background: rgba(52,199,89,.16); color: #1E7A34; }
  body.night .kz-badge.is-check { color: #FFB340; }
  body.night .kz-badge.is-done { color: #4CD964; }
  .kz-approved { flex: none; display: inline-flex; align-items: center; gap: 6px; min-height: 48px; padding: 0 16px; border-radius: 14px; background: rgba(52,199,89,.14); color: #1E7A34; font-size: 16px; font-weight: 600; font-variant-numeric: tabular-nums; }
  body.night .kz-approved { color: #4CD964; }
  .kz-row.is-done .kz-row-icon { background: #34C759; color: #fff; }
  .kz-row.is-done .kz-row-actions { display: none; } /* approved: nothing left to confirm */
  .kz-row.is-check .kz-row-icon { background: rgba(255,149,0,.18); color: #A65A00; }
  .kz-row.is-missed .kz-row-text b { color: var(--sub); text-decoration: line-through; text-decoration-thickness: 1.5px; }
  .kz-row-actions { display: flex; gap: 8px; flex: none; }
  .kz-row-actions .kz-btn { min-height: 48px; padding: 0 16px; font-size: 16px; }
  .kz-viewer { position: absolute; inset: -20px -24px; z-index: 5; border-radius: 28px; overflow: hidden; background: var(--bg); display: flex; flex-direction: column; animation: kz-fade .2s ease; }
  .kz-viewer-bar { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 14px 20px 10px 26px; }
  .kz-viewer-bar b { font-size: 22px; font-weight: 600; }
  .kz-viewer iframe { flex: 1; border: 0; width: 100%; background: #f2f2f7; }

  /* Parent check */
  .kz-parent { position: absolute; inset: -20px -24px; border-radius: 28px; background: rgba(0,0,0,.32); display: flex; align-items: center; justify-content: center; z-index: 4; animation: kz-fade .2s ease; }
  @keyframes kz-fade { from { opacity: 0; } }
  .kz-parent-card { background: var(--bg); border-radius: 28px; padding: 22px 30px 20px; display: flex; flex-direction: column; align-items: center; gap: 10px; box-shadow: 0 24px 60px rgba(0,0,0,.3); animation: kz-in .25s cubic-bezier(.2,.8,.2,1); }
  body.night .kz-parent-card { background: #1C1C1E; }
  .kz-parent-lock { color: var(--sub); }
  .kz-parent-card h3 { margin: 0; font-size: 21px; font-weight: 600; text-align: center; max-width: 340px; }
  .kz-parent-card .kz-keys { grid-template-columns: repeat(3, 72px); gap: 10px; }
  .kz-parent-card .kz-keys button { height: 72px; font-size: 28px; }
  .kz-parent-actions { display: flex; gap: 10px; margin-top: 4px; }
  .kz-scores { display: flex; gap: 10px; margin-top: 4px; }
  .kz-choice-level { font-size: 16px; color: var(--text); line-height: 1.3; text-align: left; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
  .kz-missions { margin-top: 18px; padding-top: 16px; border-top: 1px solid var(--line); display: flex; flex-direction: column; gap: 10px; }
  .kz-missions .kz-today-title { margin: 0; }
  .kz-mission { display: flex; align-items: center; gap: 10px; }
  .kz-mission-text { flex: 1; min-width: 0; display: flex; flex-direction: column; }
  .kz-mission-text b { font-size: 17px; font-weight: 600; }
  .kz-mission-text small { font-size: 14px; color: var(--sub); }
  .kz-mission .kz-btn { min-height: 48px; padding: 0 16px; font-size: 16px; }
  .kz-bonus-btn { min-height: 48px; padding: 0 16px; font-size: 16px; }
  .kz-bonus-fields { display: flex; flex-direction: column; gap: 10px; width: 100%; }
  .kz-bonus-fields[hidden] { display: none; }
  .kz-bonus-fields input[type=text] { font: inherit; font-size: 17px; padding: 12px 14px; border-radius: 14px; border: 1px solid var(--line); background: var(--card); color: var(--text); }
  .kz-bonus-points { display: flex; gap: 8px; justify-content: center; }
  .kz-bonus-points input { position: absolute; opacity: 0; }
  .kz-bonus-points span { display: inline-flex; min-width: 60px; min-height: 44px; align-items: center; justify-content: center; border-radius: 12px; background: var(--fill); font-weight: 600; }
  .kz-bonus-points input:checked + span { background: var(--kid-ink); color: #fff; }
  .kz-chip-revoir { display: inline-block; margin-top: 4px; border-radius: 999px; padding: 3px 10px; font-size: 14px; font-weight: 600; background: rgba(255,149,0,.16); color: #8A4B00; }
  body.night .kz-chip-revoir { color: #FFB340; }
  .kz-stuck { background: rgba(255,149,0,.14); color: #8A4B00; border-radius: 14px; padding: 10px 14px; margin: 0; }
  body.night .kz-stuck { color: #FFB340; }
  .kz-scores[hidden], .kz-keys [data-key="ok"][hidden] { display: none; }
  .kz-score-btn { min-width: 128px; min-height: 64px; padding: 8px 14px; border-radius: 16px; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 2px; color: #fff; }
  .kz-score-btn b { font-size: 17px; font-weight: 600; }
  .kz-score-btn small { font-size: 14px; opacity: .9; font-variant-numeric: tabular-nums; }
  .kz-score-btn.is-bien { background: #1E7A34; }
  .kz-score-btn.is-erreurs { background: #A65A00; }
  .kz-score-btn.is-revoir { background: #B3261E; }
  .kz-score-btn:active { transform: scale(.97); }
  .kz-score-tag { font-weight: 500; opacity: .85; }

  /* Camera check */
  .kz-tiles:has(.kz-tile-camera) .kz-tile-small { grid-column: span 1; }
  .kz-scan-grid { flex: 1; min-height: 0; display: grid; grid-template-columns: minmax(0, 1.25fr) minmax(300px, 1fr); gap: 18px; }
  .kz-cam { position: relative; border-radius: 24px; overflow: hidden; background: #111; box-shadow: var(--shadow); min-height: 0; }
  .kz-cam video, .kz-cam img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
  .kz-cam video { transform: scaleX(-1); }
  .kz-cam video[hidden], .kz-cam img[hidden], .kz-cam-count[hidden], .kz-cam-busy[hidden], .kz-cam-msg[hidden], [data-scan-panel][hidden], [data-scan-result][hidden], .kz-parent-note[hidden] { display: none; }
  .kz-cam img { object-fit: contain; background: #111; }
  .kz-cam-frame { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; pointer-events: none; }
  .kz-cam-frame i { height: 92%; aspect-ratio: 8.5 / 11; border: 4px dashed rgba(255,255,255,.85); border-radius: 14px; box-shadow: 0 0 0 9999px rgba(0,0,0,.28); }
  .kz-scan[data-state="sending"] .kz-cam-frame, .kz-scan[data-state="result"] .kz-cam-frame { display: none; }
  .kz-cam-count { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; font-size: 160px; font-weight: 700; color: #fff; text-shadow: 0 6px 30px rgba(0,0,0,.5); }
  .kz-cam-busy { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 16px; background: rgba(0,0,0,.45); color: #fff; font-size: 22px; }
  .kz-spinner { width: 54px; height: 54px; border-radius: 999px; border: 5px solid rgba(255,255,255,.35); border-top-color: #fff; animation: kz-spin 1s linear infinite; }
  @keyframes kz-spin { to { transform: rotate(360deg); } }
  .kz-cam-msg { position: absolute; left: 16px; right: 16px; bottom: 16px; margin: 0; padding: 12px 16px; border-radius: 14px; background: rgba(0,0,0,.6); color: #fff; font-size: 17px; text-align: center; }
  .kz-scan-side { background: var(--card); box-shadow: var(--shadow); border-radius: 24px; padding: 20px 22px; overflow-y: auto; min-height: 0; display: flex; flex-direction: column; }
  .kz-scan-side [data-scan-panel], .kz-result { display: flex; flex-direction: column; gap: 12px; flex: 1; }
  .kz-scan-steps { margin: 0; padding-left: 22px; font-size: 18px; line-height: 1.45; display: flex; flex-direction: column; gap: 6px; }
  .kz-scan-shoot { margin: auto 0 0; justify-content: center; }
  .kz-result-score { margin: 0; font-size: 22px; color: var(--sub); }
  .kz-result-score b { font-size: 56px; color: var(--text); font-variant-numeric: tabular-nums; }
  .kz-result-comment { margin: 0; font-size: 19px; }
  .kz-result-list { margin: 0; padding: 0; list-style: none; display: flex; flex-direction: column; gap: 8px; }
  .kz-result-list li { display: flex; flex-wrap: wrap; gap: 4px 8px; font-size: 17px; }
  .kz-result-list small { flex-basis: 100%; color: #B3261E; font-size: 15px; }
  body.night .kz-result-list small { color: #FF6961; }
  .kz-result-actions { display: flex; gap: 10px; margin-top: auto; justify-content: flex-end; }
  .kz-badge.is-photo { background: rgba(0,113,227,.14); color: #0058B0; }
  body.night .kz-badge.is-photo { color: #64A8FF; }
  .kz-score-btn.is-suggested { outline: 4px solid var(--text); outline-offset: 3px; }
  .kz-parent-note { margin: 0; max-width: 420px; text-align: center; font-size: 16px; font-weight: 600; color: #0058B0; }
  body.night .kz-parent-note { color: #64A8FF; }

  .kz button:focus-visible, .kid-close:focus-visible { outline: 3px solid var(--kid-ink); outline-offset: 3px; }
  @media (prefers-reduced-motion: reduce) { .kz *, .kz { animation: none !important; transition: none !important; } }
</style>
@endpush

@push('scripts')
<script>
  (function () {
    var overlay = document.getElementById('kid-overlay'), csrf = overlay.dataset.csrf, idle = 0;

    function sheet() { return overlay.querySelector('[data-kid-sheet]:not([hidden])'); }
    function body() { var s = sheet(); return s && s.querySelector('.kid-body'); }
    function post(url, data) {
      var form = new FormData(); Object.keys(data || {}).forEach(function (k) { form.append(k, data[k]); });
      return fetch(url, { method: 'POST', body: form, headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json, text/html' } });
    }
    function show(html) {
      var el = body(); if (!el) { return; }
      stopCam();
      el.innerHTML = html;
      var screen = el.querySelector('[data-screen]');
      if (screen && screen.dataset.screen === 'homework') { tally(screen); }
      if (screen && screen.dataset.screen === 'history') { filter(screen, screen.dataset.filter); }
      if (screen && screen.dataset.screen === 'scan') { startCam(screen); }
    }
    function go(screen, query) {
      var el = body(); if (!el) { return; }
      var url = el.dataset.src + (screen ? '?screen=' + screen + (query ? '&' + query : '') : '');
      return fetch(url, { headers: { 'Accept': 'text/html' } }).then(function (r) { return r.text(); }).then(show)
        .catch(function () { el.innerHTML = '<p class="kz-loading">' + __('Couldn’t load. Check the Wi-Fi and try again.') + '</p>'; });
    }
    function open(id) {
      overlay.querySelectorAll('[data-kid-sheet]').forEach(function (s) { s.hidden = s.dataset.kidSheet !== id; });
      overlay.hidden = false; body().innerHTML = '<p class="kz-loading">' + __('Loading…') + '</p>'; poke(); go();
    }
    /** ✕, Home, a tap outside or 5 minutes without a tap: close and sign the kid out. */
    function close() {
      var s = sheet(); clearTimeout(idle);
      stopCam();
      if (overlay.hidden) { return; }
      overlay.hidden = true;
      if (s) { post(s.dataset.lock).catch(function () {}); s.querySelector('.kid-body').innerHTML = ''; }
    }
    function poke() { clearTimeout(idle); idle = setTimeout(close, 5 * 60 * 1000); }

    /* Keypads (the kid's PIN and the parent check) */
    function pad(el) { return el.closest('[data-pad]'); }
    function digits(p) { return p.dataset.pin || ''; }
    function setPin(p, value) {
      p.dataset.pin = value;
      var dots = p.querySelector('[data-dots]');
      while (dots.children.length < Math.max(4, value.length)) { dots.appendChild(document.createElement('i')); }
      while (dots.children.length > Math.max(4, value.length)) { dots.lastElementChild.remove(); }
      Array.prototype.forEach.call(dots.children, function (dot, i) { dot.classList.toggle('on', i < value.length); });
      var ok = p.querySelector('[data-key="ok"]'); ok.disabled = value.length < 4;
    }
    function wrong(p, message, wait) {
      var dots = p.querySelector('[data-dots]'), err = p.querySelector('[data-error]'), keys = p.querySelector('.kz-keys');
      setPin(p, '');
      dots.classList.remove('shake'); void dots.offsetWidth; dots.classList.add('shake');
      err.hidden = false; err.textContent = message;
      if (wait) {
        keys.classList.add('locked'); keys.querySelectorAll('button').forEach(function (b) { b.disabled = true; });
        var left = wait, timer = setInterval(function () {
          left--; err.textContent = __('Too many tries. Wait :n seconds.').replace(':n', left);
          if (left <= 0 || !keys.isConnected) {
            clearInterval(timer); keys.classList.remove('locked'); err.hidden = true;
            keys.querySelectorAll('button').forEach(function (b) { b.disabled = false; }); setPin(p, '');
          }
        }, 1000);
      }
    }
    function key(p, k) {
      var value = digits(p);
      if (k === 'del') { setPin(p, value.slice(0, -1)); return; }
      if (k === 'ok') { submit(p); return; }
      var max = +(p.dataset.max || 8);
      if (value.length >= max) { return; }
      setPin(p, value + k); p.querySelector('[data-error]').hidden = true;
      // A kid's PIN is exactly 4 digits: check it as soon as the 4th is typed.
      if (p.dataset.screen === 'pin' && max === 4 && value.length + 1 === 4) { submit(p); }
    }
    function submit(p) {
      if (digits(p).length < 4 || p.dataset.busy) { return; }
      if (p.dataset.screen === 'pin') { unlock(p); } else if (!p.dataset.scored || p.dataset.suggest) { decide(p, p.dataset.suggest || p.dataset.decision || 'approve'); }
    }
    function unlock(p) {
      p.dataset.busy = '1';
      post(p.dataset.submit, { pin: digits(p) }).then(function (r) {
        if (r.ok) { return r.text().then(show); }
        return r.json().catch(function () { return {}; }).then(function (j) {
          // A 429 without our own message comes from the route throttle, not a wrong PIN.
          if (r.status === 429 && !j.error) { return wrong(p, __('Too many tries. Wait a minute.'), +(r.headers.get('Retry-After') || 60)); }
          wrong(p, j.error || __('That’s not the right PIN.'), j.wait);
        });
      }).catch(function () { wrong(p, __('Couldn’t check. Try again.')); })
        .finally(function () { delete p.dataset.busy; });
    }

    /* Parent check over Rewards and History */
    function openParent(btn) {
      var screen = btn.closest('[data-screen]'), p = screen.querySelector('[data-parent]');
      p.dataset.url = btn.dataset.parentOpen;
      p.querySelector('[data-parent-title]').textContent = btn.dataset.parentTitle || __('Parent check');
      p.dataset.decision = btn.dataset.parentDecision || 'approve';
      // A sheet's approval asks how it went (Bien / Quelques erreurs / À revoir) instead of ✓.
      var scored = !!btn.dataset.parentScores, pts = +(btn.dataset.parentPoints || 0);
      // The camera check suggests a score: PIN then ✓ takes it, or tap another score.
      var suggest = scored && btn.dataset.parentSuggest ? btn.dataset.parentSuggest : '';
      p.dataset.scored = scored ? '1' : '';
      p.dataset.suggest = suggest;
      p.querySelector('[data-scores]').hidden = !scored;
      p.querySelector('[data-key="ok"]').hidden = scored && !suggest;
      p.querySelectorAll('.kz-score-btn').forEach(function (b) { b.classList.toggle('is-suggested', b.dataset.decision === suggest); });
      var note = p.querySelector('[data-parent-note]');
      if (note) { note.textContent = suggest ? btn.dataset.parentNote || '' : ''; note.hidden = !suggest; }
      p.querySelector('[data-parent-hint]').textContent = suggest ? __('Parent PIN, then ✓ to accept, or pick another score') : (scored ? __('Parent PIN, then how it went') : __('Parent PIN, then ✓'));
      if (scored) {
        p.querySelector('[data-score-points="bien"]').textContent = '+' + pts;
        p.querySelector('[data-score-points="erreurs"]').textContent = '+' + pts;
        p.querySelector('[data-score-points="revoir"]').textContent = '+' + Math.ceil(pts / 2);
      }
      // A bonus asks what it is for and how many points.
      var bonus = !!btn.dataset.parentBonus, fields = p.querySelector('[data-bonus-fields]');
      if (fields) { fields.hidden = !bonus; if (bonus) { fields.querySelector('[data-field="reason"]').value = ''; } }
      p.dataset.bonus = bonus ? '1' : '';
      p.querySelector('[data-error]').hidden = true;
      setPin(p, ''); p.hidden = false;
    }
    /** The PIN was right but the action can't happen (e.g. "Already taken today"): say so plainly, no shake. */
    function showError(p, message) {
      var screen = p.closest('[data-screen]'), old = screen.querySelector('.kz-toast-error');
      if (old) { old.remove(); }
      var note = document.createElement('p'); note.className = 'kz-toast kz-toast-error'; note.setAttribute('role', 'alert'); note.textContent = message;
      screen.querySelector('.kz-head').insertAdjacentElement('afterend', note);
    }
    function decide(p, decision) {
      if (decision === 'cancel') { p.hidden = true; setPin(p, ''); return; }
      if (digits(p).length < 4) { wrong(p, __('Type the parent PIN first.')); return; }
      p.dataset.busy = '1';
      var data = { pin: digits(p), decision: decision };
      if (p.dataset.bonus) {
        data.reason = p.querySelector('[data-field="reason"]').value;
        var picked = p.querySelector('[data-field="points"]:checked'); data.points = picked ? picked.value : '';
      }
      post(p.dataset.url, data).then(function (r) {
        if (r.ok) { return r.text().then(show); }
        return r.json().catch(function () { return {}; }).then(function (j) {
          if (r.status === 401) { return go(); }
          if (r.status === 429 && !j.error) { return wrong(p, __('Too many tries. Wait a minute.')); }
          if (r.status === 422 && j.error) { p.hidden = true; setPin(p, ''); return showError(p, j.error); }
          wrong(p, j.error || __('Wrong parent PIN.'));
        });
      }).catch(function () { wrong(p, __('Something went wrong. Try again.')); })
        .finally(function () { delete p.dataset.busy; });
    }

    /* The camera check: the kid holds the finished sheet up to the front camera. */
    var cam = null, camTimer = 0;
    function stopCam() {
      clearInterval(camTimer); camTimer = 0;
      if (cam) { cam.getTracks().forEach(function (t) { t.stop(); }); cam = null; }
    }
    function camMsg(screen, text) { var m = screen.querySelector('[data-cam-msg]'); if (m) { m.textContent = text; m.hidden = !text; } }
    function startCam(screen) {
      var video = screen.querySelector('[data-cam-video]'), button = screen.querySelector('[data-scan-shoot]');
      if (!video) { return; }
      if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        camMsg(screen, __('This browser can’t use the camera. A parent must turn on webcam access in Fully (Web Content Settings).')); return;
      }
      screen.dataset.state = 'start';
      navigator.mediaDevices.getUserMedia({ audio: false, video: { facingMode: 'user', width: { ideal: 2560 }, height: { ideal: 1440 } } }).then(function (stream) {
        if (!document.body.contains(screen)) { stream.getTracks().forEach(function (t) { t.stop(); }); return; }
        stopCam(); cam = stream; video.srcObject = stream;
        var play = video.play(); if (play && play.catch) { play.catch(function () {}); }
        screen.dataset.state = 'live'; camMsg(screen, ''); if (button) { button.disabled = false; }
      }).catch(function (e) {
        camMsg(screen, e && e.name === 'NotAllowedError'
          ? __('The camera is blocked. A parent must allow it in Fully: Web Content Settings › Enable Webcam Access, and the camera permission.')
          : __('No camera found. Try again or ask a parent.'));
      });
    }
    /** The part of the frame inside the sheet guide (portrait, the full height), at the camera's own resolution. */
    function snap(video) {
      var w = video.videoWidth, h = video.videoHeight, cw = Math.min(w, Math.round(h * 0.82)), canvas = document.createElement('canvas');
      canvas.width = cw; canvas.height = h;
      canvas.getContext('2d').drawImage(video, (w - cw) / 2, 0, cw, h, 0, 0, cw, h);
      return canvas;
    }
    function shoot(screen) {
      var video = screen.querySelector('[data-cam-video]'), count = screen.querySelector('[data-cam-count]'), n = 3;
      if (!cam || screen.dataset.state !== 'live' || !video.videoWidth) { return; }
      screen.dataset.state = 'counting'; screen.querySelector('[data-error]').hidden = true;
      screen.querySelector('[data-scan-shoot]').disabled = true;
      count.textContent = n; count.hidden = false;
      camTimer = setInterval(function () {
        poke();
        if (--n > 0) { count.textContent = n; return; }
        clearInterval(camTimer); camTimer = 0; count.hidden = true;
        var canvas = snap(video), still = screen.querySelector('[data-cam-still]');
        still.src = canvas.toDataURL('image/jpeg', 0.6); still.hidden = false; video.hidden = true;
        canvas.toBlob(function (blob) { send(screen, blob); }, 'image/jpeg', 0.9);
      }, 1000);
    }
    function send(screen, blob) {
      var data = { photo: blob };
      if (screen.dataset.scanDate) { data.date = screen.dataset.scanDate; data.task = screen.dataset.scanTask; }
      screen.dataset.state = 'sending'; screen.querySelector('[data-cam-busy]').hidden = false;
      post(screen.dataset.scanUrl, data).then(function (r) {
        if (r.ok) {
          return r.text().then(function (html) {
            var result = screen.querySelector('[data-scan-result]');
            result.innerHTML = html; result.hidden = false; screen.querySelector('[data-scan-panel]').hidden = true;
            screen.dataset.state = 'result'; stopCam();
          });
        }
        return r.json().catch(function () { return {}; }).then(function (j) {
          if (r.status === 401) { return go(); }
          retake(screen, j.error || (r.status === 429 ? __('Too many photos. Wait a minute.') : __('Couldn’t check the sheet. Try again.')));
        });
      }).catch(function () { retake(screen, __('Couldn’t reach the hub. Try again.')); })
        .finally(function () { screen.querySelector('[data-cam-busy]').hidden = true; });
    }
    function retake(screen, error) {
      var err = screen.querySelector('[data-error]');
      err.textContent = error || ''; err.hidden = !error;
      screen.querySelector('[data-scan-result]').hidden = true; screen.querySelector('[data-scan-panel]').hidden = false;
      screen.querySelector('[data-cam-still]').hidden = true; screen.querySelector('[data-cam-video]').hidden = false;
      if (cam) { screen.dataset.state = 'live'; screen.querySelector('[data-scan-shoot]').disabled = false; } else { startCam(screen); }
    }

    /* Homework: pick, then Print all */
    function tally(screen) {
      var sheets = 0, points = 0;
      screen.querySelectorAll('[data-choice]').forEach(function (c) {
        var n = +(c.dataset.count || 0), badge = c.querySelector('[data-count]');
        sheets += n; points += n * +c.dataset.points;
        c.setAttribute('aria-pressed', n > 0 ? 'true' : 'false');
        badge.hidden = n === 0; badge.textContent = '×' + n;
        var minus = c.parentNode.querySelector('[data-minus]'); if (minus) { minus.hidden = n === 0; }
      });
      var sum = screen.querySelector('[data-summary]'), btn = screen.querySelector('[data-print-all]');
      if (!sum) { return; }
      sum.innerHTML = sheets === 0 ? __('Pick at least one sheet') : '<b>' + sheets + ' ' + (sheets === 1 ? __('sheet') : __('sheets')) + '</b> · ' + __('+:n points once checked').replace(':n', points);
      btn.disabled = sheets === 0 || !!screen.dataset.busy;
    }
    function total(screen) { var t = 0; screen.querySelectorAll('[data-choice]').forEach(function (c) { t += +(c.dataset.count || 0); }); return t; }
    function pick(c, step) {
      var screen = c.closest('[data-screen]'); if (screen.dataset.busy) { return; }
      if (step > 0 && total(screen) >= +screen.dataset.max) { return; }
      c.dataset.count = Math.max(0, +(c.dataset.count || 0) + step); tally(screen);
    }
    function printAll(screen) {
      var btn = screen.querySelector('[data-print-all]'), label = btn.querySelector('[data-print-label]'), err = screen.querySelector('[data-error]'), data = {};
      screen.querySelectorAll('[data-choice]').forEach(function (c) { if (+(c.dataset.count || 0) > 0) { data['counts[' + c.dataset.choice + ']'] = c.dataset.count; } });
      screen.dataset.busy = '1'; btn.disabled = true; btn.classList.add('busy'); err.hidden = true;
      label.textContent = __('Making your sheets…');
      post(screen.dataset.print, data).then(function (r) {
        return r.json().then(function (j) {
          if (r.status === 401) { return go(); }
          if (!r.ok) { throw new Error(j.error || __('Couldn’t print. Try again.')); }
          screen.querySelector('[data-pick]').hidden = true;
          var done = screen.querySelector('[data-done]'); done.hidden = false; done.focus();
        });
      }).catch(function (e) {
        err.hidden = false; err.textContent = e.message && e.message.indexOf('Failed to fetch') === -1 ? e.message : __('Couldn’t reach the hub. Try again.');
      }).finally(function () {
        delete screen.dataset.busy; btn.classList.remove('busy'); label.textContent = __('Print all'); tally(screen);
      });
    }

    /* Aider à la maison: "I'm done" (a parent checks it later in History) */
    function choreDone(btn, url) {
      if (btn.disabled) { return; }
      btn.disabled = true;
      post(url || btn.dataset.choreDone, {}).then(function (r) {
        if (r.ok) { return r.text().then(show); }
        return r.json().catch(function () { return {}; }).then(function (j) {
          if (r.status === 401) { return go(); }
          showError(btn, j.error || __('Something went wrong. Try again.')); btn.disabled = false;
        });
      }).catch(function () { showError(btn, __('Couldn’t reach the hub. Try again.')); btn.disabled = false; });
    }

    /* History: status filter and the worksheet preview */
    function filter(screen, key) {
      screen.dataset.filter = key;
      screen.querySelectorAll('[data-filter-chip]').forEach(function (c) { c.setAttribute('aria-pressed', c.dataset.filterChip === key ? 'true' : 'false'); });
      var any = false;
      screen.querySelectorAll('[data-day]').forEach(function (day) {
        var shown = 0;
        day.querySelectorAll('[data-status]').forEach(function (row) { row.hidden = key !== 'all' && row.dataset.status !== key; if (!row.hidden) { shown++; } });
        day.hidden = shown === 0; any = any || shown > 0;
      });
      var empty = screen.querySelector('[data-filter-empty]'); if (empty) { empty.hidden = any || !screen.querySelector('[data-day]'); }
    }
    function preview(btn) {
      var v = btn.closest('[data-screen]').querySelector('[data-viewer]');
      v.querySelector('[data-viewer-title]').textContent = btn.dataset.previewTitle;
      v.querySelector('[data-viewer-frame]').src = btn.dataset.preview; v.hidden = false;
    }

    document.addEventListener('click', function (e) { var b = e.target.closest('[data-kid]'); if (b) { open(b.dataset.kid); } });
    overlay.addEventListener('click', function (e) {
      poke();
      if (e.target === overlay || e.target.closest('.kid-close')) { close(); return; }
      var t;
      if ((t = e.target.closest('[data-key]'))) { key(pad(t), t.dataset.key); return; }
      if ((t = e.target.closest('[data-go]'))) { go(t.dataset.go, t.dataset.goQuery); return; }
      if ((t = e.target.closest('[data-scan-shoot]'))) { shoot(t.closest('[data-screen]')); return; }
      if ((t = e.target.closest('[data-scan-retry]'))) { retake(t.closest('[data-screen]')); return; }
      if ((t = e.target.closest('[data-minus]'))) { pick(t.parentNode.querySelector('[data-choice]'), -1); return; }
      if ((t = e.target.closest('[data-choice]'))) { pick(t, 1); return; }
      if ((t = e.target.closest('[data-print-all]'))) { printAll(t.closest('[data-screen]')); return; }
      if ((t = e.target.closest('[data-parent-open]'))) { openParent(t); return; }
      if ((t = e.target.closest('[data-chore-done]'))) { choreDone(t); return; }
      if ((t = e.target.closest('[data-mission-done]'))) { choreDone(t, t.dataset.missionDone); return; }
      if ((t = e.target.closest('[data-filter-chip]'))) { filter(t.closest('[data-screen]'), t.dataset.filterChip); return; }
      if ((t = e.target.closest('[data-preview]'))) { preview(t); return; }
      if ((t = e.target.closest('[data-viewer-close]'))) { var v = t.closest('[data-viewer]'); v.hidden = true; v.querySelector('iframe').removeAttribute('src'); return; }
      if ((t = e.target.closest('[data-decision]'))) { decide(pad(t), t.dataset.decision); }
    });
    document.addEventListener('keydown', function (e) {
      if (overlay.hidden) { return; }
      poke();
      var p = overlay.querySelector('.kz-parent:not([hidden])') || overlay.querySelector('[data-screen="pin"]');
      if (e.key === 'Escape') { close(); return; }
      if (!p) { return; }
      if (/^[0-9]$/.test(e.key)) { key(p, e.key); } else if (e.key === 'Backspace') { key(p, 'del'); } else if (e.key === 'Enter') { key(p, 'ok'); }
    });
    document.addEventListener('dashboard:home', close);

    /* Celebrations: approvals and rewards from anywhere (this tablet or a parent's phone). */
    var cheer = document.getElementById('hw-cheer'), kids = JSON.parse(document.getElementById('hw-kids').textContent);
    var queue = [], showing = false, cheerTimer = 0, KEY = 'hw.cursor';
    var cursor = +cheer.dataset.cursor;
    // Back after a reload (e.g. from YouTube Music): catch up on approvals from the last 10 minutes only, not older ones.
    try { var saved = JSON.parse(localStorage.getItem(KEY) || 'null'); if (saved && saved.c >= 0 && saved.c < cursor && Date.now() - saved.t < 600000) { cursor = saved.c; } } catch (e) {}
    function saveCursor() { try { localStorage.setItem(KEY, JSON.stringify({ c: cursor, t: Date.now() })); } catch (e) {} }
    function badges(map) {
      Object.keys(map || {}).forEach(function (id) {
        var b = document.querySelector('[data-kid-badge="' + id + '"]'); if (!b) { return; }
        var hide = !map[id]; if (!hide && b.textContent !== '+' + map[id]) { b.hidden = true; void b.offsetWidth; }
        b.textContent = '+' + map[id]; b.hidden = hide;
      });
    }
    function say(text) {
      if (cheer.dataset.voice !== '1' || !window.fully || typeof fully.textToSpeech !== 'function') { return; }
      if (document.querySelector('.ytm.playing')) { return; } // never talk over the music
      try { fully.textToSpeech(text, window.LOCALE.replace('-', '_')); } catch (e) {}
    }
    function confetti() {
      var c = cheer.querySelector('canvas'), ctx = c.getContext && c.getContext('2d'); if (!ctx) { return; }
      if (window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }
      var w = c.width = innerWidth, h = c.height = innerHeight, colors = ['#FF3B30', '#FF9500', '#FFCC00', '#34C759', '#0A84FF', '#AF52DE'], bits = [];
      for (var i = 0; i < 140; i++) { bits.push({ x: Math.random() * w, y: -20 - Math.random() * h * .5, s: 6 + Math.random() * 8, v: 2 + Math.random() * 4, a: Math.random() * 6, r: (Math.random() - .5) * .2, c: colors[i % colors.length] }); }
      var t0 = performance.now();
      (function frame(t) {
        if (cheer.hidden || t - t0 > 4500) { ctx.clearRect(0, 0, w, h); return; }
        ctx.clearRect(0, 0, w, h);
        bits.forEach(function (b) { b.y += b.v; b.x += Math.sin(b.a += .05) * 1.2; ctx.save(); ctx.translate(b.x, b.y); ctx.rotate(b.a); ctx.fillStyle = b.c; ctx.fillRect(-b.s / 2, -b.s / 4, b.s, b.s / 2); ctx.restore(); });
        requestAnimationFrame(frame);
      })(t0);
    }
    function countUp(el, from, to) {
      var t0 = performance.now();
      (function step(t) { var p = Math.min(1, (t - t0) / 1200); el.textContent = Math.round(from + (to - from) * (1 - Math.pow(1 - p, 3))); if (p < 1) { requestAnimationFrame(step); } })(t0);
    }
    function closeCheer() { clearTimeout(cheerTimer); cheer.hidden = true; showing = false; setTimeout(next, 400); }
    function next() {
      if (showing || !queue.length || document.hidden) { return; }
      var e = queue.shift(), kid = kids[e.kid]; if (!kid) { return next(); }
      showing = true;
      cheer.style.setProperty('--kid', kid.color);
      cheer.querySelector('[data-cheer-face]').innerHTML = kid.photo ? '<img src="' + kid.photo + '" alt="">' : kid.badge;
      var title, note, spoken;
      if (e.kind === 'bonus') {
        title = __('Bravo :name! +:n ⭐').replace(':name', kid.name).replace(':n', e.points);
        note = __('A reward from a parent: :reason').replace(':reason', e.name);
        spoken = __('Bravo :name! :n points!').replace(':name', kid.name).replace(':n', e.points);
        countUp(cheer.querySelector('[data-cheer-points]'), e.balance - e.points, e.balance);
        confetti();
      } else if (e.kind === 'chore') {
        title = __('Bravo :name! +:n ⭐').replace(':name', kid.name).replace(':n', e.points);
        note = __('Thanks for helping: :chore.').replace(':chore', e.name);
        spoken = __('Thanks for helping, :name! :n points!').replace(':name', kid.name).replace(':n', e.points);
        countUp(cheer.querySelector('[data-cheer-points]'), e.balance - e.points, e.balance);
        confetti();
      } else if (e.kind === 'approved') {
        title = __('Bravo :name! +:n ⭐').replace(':name', kid.name).replace(':n', e.points);
        note = e.sheets === 1 ? __('A parent approved your sheet.') : __('A parent approved :n sheets.').replace(':n', e.sheets);
        spoken = __('Bravo :name! :n points!').replace(':name', kid.name).replace(':n', e.points);
        countUp(cheer.querySelector('[data-cheer-points]'), e.balance - e.points, e.balance);
        confetti();
      } else {
        title = __('Enjoy, :name! 🎉').replace(':name', kid.name);
        note = e.name;
        spoken = __('Enjoy, :name!').replace(':name', kid.name) + ' ' + e.name + '.';
        cheer.querySelector('[data-cheer-points]').textContent = e.balance;
      }
      cheer.querySelector('[data-cheer-title]').textContent = title;
      cheer.querySelector('[data-cheer-note]').textContent = note;
      cheer.hidden = false;
      say(spoken);
      cheerTimer = setTimeout(closeCheer, 5500);
      // The kid's own area, if open, shows the new points straight away.
      var s = sheet();
      if (!overlay.hidden && s && s.dataset.kidSheet === e.kid) {
        var screen = s.querySelector('[data-screen]');
        if (screen && ['home', 'history', 'rewards'].indexOf(screen.dataset.screen) !== -1 && !screen.querySelector('.kz-parent:not([hidden])')) { go(screen.dataset.screen); }
      }
    }
    cheer.addEventListener('click', closeCheer);
    function poll() {
      if (document.hidden) { return; }
      fetch(cheer.dataset.events + '?after=' + cursor, { cache: 'no-store', headers: { Accept: 'application/json' } })
        .then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.json(); })
        .then(function (d) {
          cursor = d.next; saveCursor(); badges(d.badges);
          if (d.events.length) { queue = queue.concat(d.events); next(); }
        })
        .catch(function () {});
    }
    setInterval(poll, 5000);
    poll();
    document.addEventListener('visibilitychange', function () { if (!document.hidden) { poll(); next(); } });
    // Opening the kid's area clears their badge (the server marks it seen on sign-in).
    document.addEventListener('click', function (e) { var b = e.target.closest('[data-kid]'); if (b) { setTimeout(poll, 2500); } });
  })();
</script>
@endpush
@endif
