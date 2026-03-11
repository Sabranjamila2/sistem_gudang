<svg viewBox="0 0 512 512" xmlns="http://www.w3.org/2000/svg" aria-labelledby="title desc" {{ $attributes->merge(['class' => 'h-12 w-auto']) }}>
    <title id="title">April's Catering by JMA</title>
    <desc id="desc">Monoline gold crown and circular frame with text April's Catering by JMA.</desc>
    <defs>
        <linearGradient id="gold" x1="0%" y1="0%" x2="100%" y2="100%">
            <stop offset="0%" stop-color="#d5b275"/>
            <stop offset="50%" stop-color="#c0954f"/>
            <stop offset="100%" stop-color="#a77738"/>
        </linearGradient>
        <style>
            :root { --gold: #c59c58; }
            .ring { fill: none; stroke: var(--gold); stroke-width: 12; stroke-linecap: round; stroke-dasharray: 430 36 48 36; stroke-dashoffset: -14; }
            .crown { fill: none; stroke: var(--gold); stroke-width: 8; stroke-linecap: round; stroke-linejoin: round; }
            .mark { fill: url(#gold); }
        </style>
    </defs>
    <circle class="ring" cx="256" cy="256" r="200"/>
    <path class="crown" d="M180 212L197 236L214 212L234 240L256 196L278 240L298 212L315 236L332 212L342 242L170 242Z"/>
    <path class="crown" d="M204 236c16 16 33 22 52 22s36-6 52-22"/>
    <text x="256" y="308" class="mark" text-anchor="middle" font-family="'Great Vibes','Brush Script MT',cursive" font-size="78">April's Catering</text>
    <text x="256" y="355" fill="var(--gold)" text-anchor="middle" font-family="'Playfair Display','Cinzel','Times New Roman',serif" font-size="26" letter-spacing="6">BY JMA</text>
    <circle cx="156" cy="365" r="5" fill="var(--gold)"/>
    <circle cx="356" cy="365" r="5" fill="var(--gold)"/>
</svg>
