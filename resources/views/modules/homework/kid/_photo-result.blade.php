{{-- The camera check's result, shown next to the photo: the score, what to look at again, and the parent's confirmation. --}}
@php($scores = ['bien' => __('Good'), 'erreurs' => __('A few mistakes'), 'revoir' => __('Go over again')])
@php($label = \App\Modules\Homework\HomeworkStore::sheetLabel((int) ($task['number'] ?? 0)))
@php($name = __(\App\Modules\Homework\HomeworkModule::TEMPLATES[$task['template']]['name'] ?? $task['template']))
@php($wrong = array_values(array_filter($check['items'], fn (array $i): bool => $i['ok'] === false)))
<div class="kz-result" data-result-ready>
  <p class="kz-sub"><span class="kz-no">{{ $label }}</span>{{ $name }}</p>
  <p class="kz-result-score"><b>{{ $check['correct'] }}</b> / {{ $check['total'] }} <span>{{ __('right answers') }}</span></p>
  @if ($check['comment'] !== '')<p class="kz-result-comment">{{ $check['comment'] }}</p>@endif
  @if ($check['unreadable'] > 0)
    <p class="kz-sub">{{ trans_choice('{1} :n answer couldn’t be read.|[2,*] :n answers couldn’t be read.', $check['unreadable'], ['n' => $check['unreadable']]) }}</p>
  @endif
  @if ($wrong !== [])
    <p class="kz-today-title">{{ __('To look at again') }}</p>
    <ul class="kz-result-list">
      @foreach (array_slice($wrong, 0, 6) as $item)
        <li><b>{{ $item['n'] }}.</b> <span>{{ \Illuminate\Support\Str::limit($item['question'], 70) }}</span>
          <small>{{ $item['written'] === '' ? __('No answer') : __('You wrote: :answer', ['answer' => $item['written']]) }}{{ $item['note'] !== '' ? ' · '.$item['note'] : '' }}</small></li>
      @endforeach
      @if (count($wrong) > 6)<li class="kz-sub">{{ __('and :n more', ['n' => count($wrong) - 6]) }}</li>@endif
    </ul>
  @endif
  <div class="kz-result-actions">
    <button type="button" class="kz-btn ghost" data-scan-retry>{{ __('Take it again') }}</button>
    <button type="button" class="kz-btn" data-parent-open="{{ route('modules.homework.check', [$kid['id'], $date, $task['id']]) }}" data-parent-scores="1" data-parent-points="{{ $task['points'] }}"
      @if ($check['suggested']) data-parent-suggest="{{ $check['suggested'] }}" data-parent-note="{{ __('Camera check: :correct / :total right · suggested: :score', ['correct' => $check['correct'], 'total' => $check['total'], 'score' => $scores[$check['suggested']]]) }}" @endif
      data-parent-title="{{ __('Check') }} {{ $label }} {{ $name }}">{{ __('A parent confirms') }}</button>
  </div>
</div>
