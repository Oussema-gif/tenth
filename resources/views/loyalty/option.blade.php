<form method="post" action="/catalog/options{{ $option ? '/'.$option->id : '' }}">@csrf
<label>{{ __('Program') }}<select required name="program_id">@foreach($programs as $p)<option value="{{ $p->id }}" @selected($option?->program_id===$p->id)>{{ $p->name }}</option>@endforeach</select></label>
<label>{{ __('Reward name') }}<input required name="name" maxlength="120" value="{{ $option?->name }}"></label>
<label>{{ __('Reward type') }}<select name="kind">@foreach(['free_product'=>'Free product','fixed_discount'=>'Fixed discount','percentage_discount'=>'Percentage discount','service'=>'Complimentary service','custom'=>'Custom reward'] as $value=>$label)<option value="{{ $value }}" @selected($option?->kind===$value)>{{ __($label) }}</option>@endforeach</select></label>
<label>{{ __('Discount value (minor currency units or whole percent)') }}<input type="number" min="1" name="value" value="{{ $option?->value }}"></label>
<label>{{ __('Point cost') }}<input required type="number" min="1" max="100000" name="points" value="{{ $option?->points }}"></label>
@foreach(['member_limit'=>'Limit per member','total_limit'=>'Total available','valid_days'=>'Days to redeem after exchange'] as $field=>$label)<label>{{ __($label) }}<input type="number" min="1" name="{{ $field }}" value="{{ $option?->$field }}"></label>@endforeach
<label>{{ __('Available from') }}<input type="date" name="starts_at" value="{{ $option?->starts_at }}"></label>
<label>{{ __('Available through') }}<input type="date" name="ends_at" value="{{ $option?->ends_at }}"></label>
<label><input type="checkbox" name="active" value="1" @checked(!$option || $option->active)>{{ __('Available') }}</label>
<button>{{ __('Save reward') }}</button></form>
