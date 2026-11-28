{{-- The camera check: the kid holds a finished sheet up to the tablet's camera; the hub reads it and marks it, then a parent confirms. --}}
<div class="kz kz-scan" data-screen="scan" data-state="start"
     data-scan-url="{{ route('modules.homework.sheet-photo', $kid['id']) }}"
     @if ($picked) data-scan-date="{{ $picked['date'] }}" data-scan-task="{{ $picked['id'] }}" @endif>
  @include('modules.homework.kid._head', ['title' => 'Show my sheet'])
  @if ($sheets === [])
    <div class="kz-empty">
      <span class="kz-empty-icon">@include('modules.homework.kid._icon', ['name' => 'camera', 'size' => 44])</span>
      <b>{{ __('No sheet to check') }}</b>
      <p>{{ __('Print your homework first, then come back with the finished sheet.') }}</p>
    </div>
  @else
    <div class="kz-scan-grid">
      <div class="kz-cam" data-cam>
        <video data-cam-video autoplay playsinline muted></video>
        <img data-cam-still alt="" hidden>
        <div class="kz-cam-frame" aria-hidden="true"><i></i></div>
        <b class="kz-cam-count" data-cam-count hidden aria-live="assertive"></b>
        <div class="kz-cam-busy" data-cam-busy hidden><span class="kz-spinner"></span><b>{{ __('Checking your sheet…') }}</b></div>
        <p class="kz-cam-msg" data-cam-msg>{{ __('Starting the camera…') }}</p>
      </div>
      <div class="kz-scan-side" data-scan-side>
        <div data-scan-panel>
          <p class="kz-h">{{ $picked ? __('Sheet :number', ['number' => $picked['number']]) : __('Hold your finished sheet up to the camera') }}</p>
          <ol class="kz-scan-steps">
            <li>{{ __('Put the whole sheet inside the frame, with the number at the top.') }}</li>
            <li>{{ __('Tap the button, then hold still: the photo is taken after 3, 2, 1.') }}</li>
            <li>{{ __('A parent confirms the result with the PIN.') }}</li>
          </ol>
          @unless ($picked)
            <p class="kz-sub">{{ trans_choice('{1} :n sheet is waiting:|[2,*] :n sheets are waiting:', count($sheets), ['n' => count($sheets)]) }}
              @foreach ($sheets as $s)<span class="kz-no">{{ $s['number'] }}</span>@endforeach
            </p>
          @endunless
          <p class="kz-error" role="alert" data-error hidden></p>
          <button type="button" class="kz-print kz-scan-shoot" data-scan-shoot disabled>
            @include('modules.homework.kid._icon', ['name' => 'camera', 'size' => 28])<span>{{ __('Take the photo') }}</span>
          </button>
        </div>
        <div data-scan-result hidden></div>
      </div>
    </div>
  @endif
  @include('modules.homework.kid._parent')
</div>
