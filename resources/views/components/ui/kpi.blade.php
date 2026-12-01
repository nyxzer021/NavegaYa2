@props(['label', 'value', 'hint' => null, 'icon' => null, 'tone' => 'leaf'])
<article {{ $attributes->merge(['class' => 'ny-ui-kpi is-'.$tone]) }}>
    @if($icon)<span class="ny-icon-chip is-{{ $tone }}"><x-ui.icon :name="$icon" class="h-4 w-4" /></span>@endif
    <span>{{ $label }}</span>
    <strong>{{ $value }}</strong>
    @if($hint)<small>{{ $hint }}</small>@endif
</article>
