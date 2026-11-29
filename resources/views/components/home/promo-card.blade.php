{{-- Home page promotion card, managed in Admin → Promotions. Each layout keeps the exact markup of the original design. --}}
@props(['promo'])
@php
    $p = $promo;
    $parts = $p->highlightParts();
    $fallback = (string) $p->extra('highlight_fallback', '');
    $hover = "onmouseover=\"this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 18px rgba(0,0,0,0.1)';\" onmouseout=\"this.style.transform='none'; this.style.boxShadow='0 2px 10px rgba(0,0,0,0.06)';\"";
@endphp
<a href="{{ $p->cta_url }}" class="text-decoration-none flex-shrink-0" style="display: block; width: 340px; height: 152px; border-radius: 16px; overflow: hidden; position: relative; box-shadow: 0 2px 10px rgba(0,0,0,0.06); transition: transform 0.2s, box-shadow 0.2s;" {!! $hover !!}>
@switch($p->layout)
    @case('brand')
                        <div style="position: absolute; top: 10px; left: 10px; z-index: 5; background: {{ $p->badge_bg }}; color: {{ $p->extra('badge_color', '#854d0e') }}; padding: 2.5px 8px; border-radius: 6px; font-size: 10px; font-weight: 800; display: inline-flex; align-items: center; gap: 4px; box-shadow: 0 2px 6px rgba(0,0,0,0.12);">
                            <i class="{{ $p->icon }}" style="font-size: 9px;"></i> {{ $p->badge_text }}
                        </div>

                        <div style="display: flex; height: 100%; width: 100%;">
                            <div style="width: 44%; height: 100%; position: relative; overflow: hidden;">
                                <img src="{{ media_url($p->image_url, asset('images/placeholder-hotel.svg')) }}" alt="{{ $p->title }}" style="width: 100%; height: 100%; object-fit: cover;">
                            </div>

                            <div style="width: 56%; height: 100%; background: {{ $p->bg_color }}; padding: 14px 16px; display: flex; flex-direction: column; justify-content: space-between; text-align: left;">
                                <div>
                                    <div style="color: {{ $p->text_color }}; font-weight: 800; font-size: 11px; letter-spacing: 0.5px; margin-bottom: 6px; display: flex; align-items: center; gap: 5px;">
                                        <span style="border: 1px solid rgba(255,255,255,0.7); padding: 1px 4px; border-radius: 3px; font-size: 9.5px; font-weight: 800;">{{ $p->cta_text }}</span> {{ $p->extra('brand_suffix', '') }}
                                    </div>
                                    <div style="color: {{ $p->text_color }}; font-size: 15px; font-weight: 800; line-height: 1.25; margin-bottom: 4px;">
                                        {{ $p->title }}
                                    </div>
                                    <div style="color: rgba(255,255,255,0.85); font-size: 11px; font-weight: 500; line-height: 1.3;">
                                        {{ $p->subtitle }}
                                    </div>
                                </div>
                                <div style="color: rgba(255,255,255,0.5); font-size: 8.5px;">
                                    {{ $p->fine_print }}
                                </div>
                            </div>
                        </div>
        @break
    @case('cover')
                        <div style="position: absolute; inset: 0; background: url('{{ media_url($p->image_url, asset('images/placeholder-hotel.svg')) }}') center/cover no-repeat;">
                            <div style="position: absolute; inset: 0; background: linear-gradient(180deg, rgba(15, 23, 42, 0.85) 0%, rgba(30, 27, 75, 0.75) 50%, rgba(15, 23, 42, 0.95) 100%);"></div>
                        </div>

                        <div style="position: relative; z-index: 2; height: 100%; padding: 16px 20px; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center;">
                            <div style="display: inline-flex; align-items: center; gap: 5px; background: linear-gradient(90deg, #fef08a, #fde047); color: #713f12; padding: 3px 12px; border-radius: 14px; font-size: 10.5px; font-weight: 800; box-shadow: 0 2px 8px rgba(253, 224, 71, 0.35); margin-bottom: 10px;">
                                <i class="fa-solid fa-star" style="font-size: 8px;"></i> {{ $p->badge_text }} <i class="fa-solid fa-star" style="font-size: 8px;"></i>
                            </div>

                            <div style="color: {{ $p->text_color }}; font-size: 18px; font-weight: 900; letter-spacing: -0.2px; line-height: 1.2; text-shadow: 0 2px 8px rgba(0,0,0,0.5);">
                                {{ $p->title }}
                            </div>

                            <div style="color: rgba(255,255,255,0.65); font-size: 9px; margin-top: 6px;">
                                {{ $p->fine_print }}
                            </div>
                        </div>
        @break
    @case('deal')
                        <div style="position: absolute; top: 10px; left: 10px; z-index: 5; background: {{ $p->badge_bg }}; color: {{ $p->extra('badge_color', '#991b1b') }}; padding: 2.5px 8px; border-radius: 6px; font-size: 10px; font-weight: 800; display: inline-flex; align-items: center; gap: 4px;">
                            <i class="{{ $p->icon }} text-danger" style="font-size: 9px;"></i> {{ $p->badge_text }}
                        </div>
                        <div style="display: flex; height: 100%; width: 100%;">
                            <div style="width: 44%; height: 100%; position: relative; overflow: hidden;">
                                <img src="{{ media_url($p->image_url, asset('images/placeholder-hotel.svg')) }}" alt="{{ $p->badge_text ?: $p->title }}" style="width: 100%; height: 100%; object-fit: cover;">
                            </div>
                            <div style="width: 56%; height: 100%; background: linear-gradient(135deg, {{ $p->bg_color }} 0%, {{ $p->bg_color_end ?: $p->bg_color }} 100%); padding: 14px 16px; display: flex; flex-direction: column; justify-content: space-between; text-align: left;">
                                <div>
                                    <div style="color: {{ $p->text_color }}; font-size: 15px; font-weight: 800; line-height: 1.25; margin-bottom: 4px; margin-top: 18px;">
                                        {{ $p->title }}
                                    </div>
                                    <div style="color: #fde047; font-size: 14px; font-weight: 900;">
                                        {{ $parts ? implode('', $parts) : $fallback }}
                                    </div>
                                    <div style="color: rgba(255,255,255,0.85); font-size: 10.5px; margin-top: 2px;">
                                        {{ $p->subtitle }}
                                    </div>
                                </div>
                                <div style="color: rgba(255,255,255,0.5); font-size: 8.5px;">
                                    {{ $p->fine_print }}
                                </div>
                            </div>
                        </div>
        @break
    @default
                        <div style="position: absolute; top: 12px; left: 12px; z-index: 5; background: {{ $p->badge_bg }}; color: #ffffff; width: 26px; height: 26px; border-radius: 7px; display: flex; align-items: center; justify-content: center; box-shadow: 0 2px 6px {{ $p->extra('icon_shadow', 'rgba(0,0,0,0.25)') }};">
                            <i class="{{ $p->icon }}" style="{{ $p->extra('icon_rotate') ? 'transform: rotate(' . (int) $p->extra('icon_rotate') . 'deg); ' : '' }}font-size: 12px;"></i>
                        </div>

                        <div style="display: flex; height: 100%; width: 100%;">
                            <div style="width: 44%; height: 100%; position: relative; {{ $p->extra('left_bg') ? 'background: ' . $p->extra('left_bg') . '; ' : '' }}overflow: hidden;">
                                <img src="{{ media_url($p->image_url, asset('images/placeholder-hotel.svg')) }}" alt="{{ $p->title }}" style="width: 100%; height: 100%; object-fit: cover;{{ $p->extra('image_filter') ? ' filter: ' . $p->extra('image_filter') . ';' : '' }}">
                                @if($p->extra('image_overlay'))
                                <div style="position: absolute; inset: 0; background: {{ $p->extra('image_overlay') }};"></div>
                                @endif
                            </div>

                            <div style="width: 56%; height: 100%; background: linear-gradient(135deg, {{ $p->bg_color }} 0%, {{ $p->bg_color_end ?: $p->bg_color }} 100%); padding: 14px 16px; display: flex; flex-direction: column; justify-content: space-between; text-align: left;">
                                <div>
                                    <div style="display: inline-flex; align-items: center; gap: 4px; background: rgba(255,255,255,0.22); color: #ffffff; border-radius: 12px; padding: 2px 8px; font-size: 10px; font-weight: 600; margin-bottom: 5px;">
                                        <i class="{{ $p->icon_secondary }}" style="font-size: 9px;"></i> {{ $p->badge_text }}
                                    </div>
                                    <div style="color: {{ $p->text_color }}; font-size: 15px; font-weight: 800; line-height: 1.2; margin-bottom: 3px;">
                                        {{ $p->title }}
                                    </div>
                                    <div style="color: {{ $p->text_color }}; font-size: 13px; font-weight: 700;{{ $p->extra('highlight_line_height') ? ' line-height: ' . $p->extra('highlight_line_height') . ';' : '' }}">
                                        @if($parts){{ $parts[0] }}@if($parts[1] !== '')<span style="font-size: {{ (int) $p->extra('highlight_size', 16) }}px; font-weight: 900; color: #fde047;">{{ $parts[1] }}</span>@endif{{ $parts[2] }}@else{{ $fallback }}@endif
                                    </div>
                                    <div style="color: rgba(255,255,255,0.9); font-size: 10.5px; font-weight: 500; margin-top: 2px;">
                                        {{ $p->subtitle }}
                                    </div>
                                </div>
                                <div style="color: rgba(255,255,255,0.55); font-size: 8.5px;">
                                    {{ $p->fine_print }}
                                </div>
                            </div>
                        </div>
@endswitch
</a>
