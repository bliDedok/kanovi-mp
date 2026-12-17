@php
    $palette = match($code){
        'MNU-01'=>['#ecdac3','#552a19','#9d5329'],
        'MNU-02'=>['#f1cfb9','#bf7342','#f6e7cc'],
        'MNU-03'=>['#e0e4dc','#eac99e','#b57047'],
        'MNU-04'=>['#dfe9d1','#789445','#f3f1cb'],
        'MNU-05'=>['#f7e8be','#c68338','#eedb97'],
        default=>['#dedde6','#663b23','#f5e3c7'],
    };
@endphp
<span class="product-art" style="background:{{ $palette[0] }}" aria-hidden="true">
<svg viewBox="0 0 180 154" fill="none" stroke="#443024" stroke-width="2.6" stroke-linejoin="round" stroke-linecap="round">
    <ellipse cx="95" cy="137" rx="54" ry="7" fill="#543625" opacity=".14" stroke="none"/>
    @if($code==='MNU-05')
        <g transform="rotate(-12 90 85)">
            <path d="M24 106Q34 52 74 53Q119 45 154 104Q159 117 145 113L120 99Q88 85 56 103L31 116Q19 122 24 106Z" fill="#b05b23"/>
            <path d="M29 93Q37 56 58 57L77 90Q49 111 42 105ZM150 92Q143 54 121 56L105 91Q134 111 139 102Z" fill="#f0a543"/>
            <path d="M45 65Q54 44 77 45L91 91Q65 101 60 98ZM135 66Q122 43 102 46L90 90Q116 103 121 97Z" fill="#cf7829"/>
            <path d="M63 49Q89 31 116 49L107 92Q89 101 73 92Z" fill="#ffbc55"/>
            <path d="M74 52Q88 46 103 51M90 58L103 58M54 62L63 55M37 88L43 77M119 57L126 64M135 70L141 83" stroke="#fff1b2" stroke-width="4"/>
            <path d="M76 86Q89 91 101 85M65 89L69 84M112 85L118 89M52 96L57 92" stroke="#a54b1e"/>
        </g>
    @elseif($code==='MNU-06')
        <ellipse cx="90" cy="121" rx="67" ry="13" fill="#fffaf0"/>
        <path d="M126 73C175 55 164 114 120 106L123 96C150 100 153 74 126 83Z" fill="#fffaf0"/>
        <path d="M44 66Q48 120 78 120H98Q125 116 130 66Z" fill="#fffaf0"/>
        <ellipse cx="87" cy="66" rx="43" ry="11" fill="#fffaf0"/>
        <ellipse cx="87" cy="68" rx="35" ry="7" fill="#754224"/>
        <path d="M60 68Q76 61 100 66" stroke="#ffce85"/>
        <path d="M57 83Q60 106 80 111M78 45C65 33 91 32 79 18M95 43Q89 37 99 29"/>
    @else
        <path d="M53 32L61 128Q91 141 119 128L127 32Z" fill="#fffaf0"/>
        <path d="M58 48L65 125Q89 135 115 125L122 48Z" fill="{{ $palette[1] }}" stroke="none"/>
        <path d="M58 48Q76 45 120 46L118 86Q103 72 95 88Q76 100 61 77Z" fill="{{ $palette[2] }}" stroke="none"/>
        @if($code==='MNU-02')<path d="M64 111Q76 101 91 118L116 110L115 125Q90 135 65 125Z" fill="#844723" stroke="none"/>@endif
        <ellipse cx="90" cy="32" rx="37" ry="9" fill="#fffaeb"/>
        <ellipse cx="90" cy="34" rx="31" ry="6" fill="{{ $palette[1] }}" stroke-width="1.6"/>
        <g stroke-width="1.45" fill="#fff5d9" opacity=".76">
            <rect x="66" y="30" width="17" height="16" rx="4" transform="rotate(-18 66 30)"/>
            <rect x="95" y="23" width="19" height="16" rx="4" transform="rotate(14 95 23)"/>
            <rect x="78" y="44" width="18" height="16" rx="4" transform="rotate(15 78 44)"/>
            <rect x="98" y="49" width="15" height="14" rx="4" transform="rotate(-10 98 49)"/>
        </g>
        <path d="M65 54L67 74M69 96L71 119" stroke="#fff8e5" stroke-width="3.5"/>
        <circle cx="91" cy="87" r="15" fill="#fdf4df" stroke-width="1.5"/>
        <path d="M87 77V95M96 82L87 88L96 95" stroke="#164839" stroke-width="3"/>
    @endif
</svg>
<span class="sku">{{ $code }}</span>
</span>
