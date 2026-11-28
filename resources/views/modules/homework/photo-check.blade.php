<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="referrer" content="no-referrer">
  <title>{{ __('Camera check') }} · {{ $kid['name'] }}</title>
  <style>
    :root { color-scheme: light; font: 16px/1.4 system-ui, sans-serif; color: #1d1d1f; background: #f2f2f7; }
    body { margin: 0; padding: 16px; }
    .wrap { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.2fr); gap: 16px; max-width: 1200px; margin: auto; }
    @media (max-width: 760px) { .wrap { grid-template-columns: 1fr; } }
    .card { background: #fff; border-radius: 18px; padding: 16px 18px; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
    .photo img { width: 100%; border-radius: 12px; display: block; }
    h1 { font-size: 1.25rem; margin: 0 0 4px; }
    .sub { color: #6e6e73; margin: 0 0 12px; }
    .score { font-size: 2rem; font-weight: 700; margin: 0; font-variant-numeric: tabular-nums; }
    .score span { font-size: 1rem; font-weight: 500; color: #6e6e73; }
    table { width: 100%; border-collapse: collapse; margin-top: 12px; font-size: .95rem; }
    th, td { text-align: left; padding: 7px 6px; border-bottom: 1px solid #e5e5ea; vertical-align: top; }
    th { color: #6e6e73; font-weight: 600; font-size: .85rem; }
    td.mark { width: 28px; font-weight: 700; text-align: center; }
    tr.ok td.mark { color: #1E7A34; }
    tr.no td.mark { color: #B3261E; }
    tr.no td.written { color: #B3261E; font-weight: 600; }
    tr.unread td.mark { color: #A65A00; }
    small { color: #6e6e73; }
  </style>
</head>
<body>
  @php($scores = ['bien' => __('Good'), 'erreurs' => __('A few mistakes'), 'revoir' => __('Go over again')])
  <div class="wrap">
    <div class="card photo">
      @if ($photo)<img src="{{ $photo }}" alt="{{ __('Photo of the sheet') }}">@else<p class="sub">{{ __('The photo is no longer kept.') }}</p>@endif
    </div>
    <div class="card">
      <h1>{{ \App\Modules\Homework\HomeworkStore::sheetLabel((int) ($task['number'] ?? 0)) }} · {{ __(\App\Modules\Homework\HomeworkModule::TEMPLATES[$task['template']]['name'] ?? $task['template']) }}</h1>
      <p class="sub">{{ $kid['name'] }} · {{ \App\Support\TimeFormat::hm(\Carbon\CarbonImmutable::parse($check['at'])->setTimezone(\App\Modules\Homework\HomeworkModule::TIMEZONE)) }}</p>
      <p class="score">{{ $check['correct'] }} / {{ $check['total'] }} <span>{{ __('right answers') }}@if ($check['suggested']) · {{ __('suggested: :score', ['score' => $scores[$check['suggested']]]) }}@endif</span></p>
      @if ($check['unreadable'] > 0)<p class="sub">{{ trans_choice('{1} :n answer couldn’t be read.|[2,*] :n answers couldn’t be read.', $check['unreadable'], ['n' => $check['unreadable']]) }}</p>@endif
      <p class="sub">{{ __('The camera can misread handwriting: compare with the paper before approving.') }}</p>
      <table>
        <thead><tr><th></th><th>{{ __('Question') }}</th><th>{{ __('Written') }}</th><th>{{ __('Expected') }}</th></tr></thead>
        <tbody>
          @foreach ($check['items'] as $item)
            <tr class="{{ $item['ok'] === true ? 'ok' : ($item['ok'] === false ? 'no' : 'unread') }}">
              <td class="mark">{{ $item['ok'] === true ? '✓' : ($item['ok'] === false ? '✗' : '?') }}</td>
              <td>{{ $item['n'] }}. {{ \Illuminate\Support\Str::limit($item['question'], 90) }}</td>
              <td class="written">{{ $item['ok'] === null ? __('unreadable') : ($item['written'] === '' ? '—' : $item['written']) }}@if ($item['note'] !== '')<br><small>{{ $item['note'] }}</small>@endif</td>
              <td>{{ \Illuminate\Support\Str::limit($item['expected'], 90) }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
</body>
</html>
