@if(config('f19-analytics.enabled'))
<div hidden data-f19-stat-event="{{ $event }}" @if(isset($id)) data-id="{{ (int)$id }}" @endif @if(isset($term)) data-term="{{ $term }}" data-zero="{{ $zero?'1':'0' }}" @endif></div>
@endif
