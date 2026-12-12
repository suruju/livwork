<x-mail::message>
# {{ __('New contact message') }}

**{{ __('From') }}:** {{ $senderName }} <{{ $senderEmail }}>

@if (filled($subjectLine))
**{{ __('Subject') }}:** {{ $subjectLine }}
@endif

{!! nl2br(e($messageText)) !!}

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
