<div class="row">
@foreach(['address'=>['Indirizzo e numero civico',255],'cap'=>['CAP',5],'phone'=>['Telefono',20],'note'=>['Note indirizzo (facoltative)',255]] as $key=>$field)
<div class="col-md-6 mb-3"><label for="{{ $prefix.$key }}">{{ $field[0] }}</label><input class="form-control" id="{{ $prefix.$key }}" name="{{ $prefix.$key }}" value="{{ old($prefix.$key,$saved?->{$key}) }}" maxlength="{{ $field[1] }}" @if($key !== 'note') required @endif @if($key === 'cap') pattern="[0-9]{5}" inputmode="numeric" @endif></div>
@endforeach
<div class="col-12 mb-3"><label for="{{ $prefix }}city_text">Comune</label><input class="form-control" id="{{ $prefix }}city_text" name="{{ $prefix }}city_text" data-city-search="{{ $prefix }}city_id" value="{{ old($prefix.'city_text',$saved?->city?->name) }}" autocomplete="off" required><input type="hidden" id="{{ $prefix }}city_id" name="{{ $prefix }}city_id" value="{{ old($prefix.'city_id',$saved?->city_id) }}"><div class="list-group" id="{{ $prefix }}city_id-results"></div></div>
</div>
