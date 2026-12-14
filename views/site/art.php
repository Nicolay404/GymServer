<?php
/**
 * Parcial: ilustración original por categoría de producto ($cat).
 * Solo marcado estático; los colores vienen de las variables CSS --a y --b.
 */

if ($cat === 'supplement') : ?>
    <svg viewBox="0 0 200 220" aria-hidden="true">
        <ellipse cx="100" cy="204" rx="62" ry="9" fill="#000" opacity=".28"/>
        <rect x="54" y="28" width="92" height="28" rx="8" fill="#131417"/>
        <path d="M46 62q0-10 10-10h88q10 0 10 10v128q0 12-12 12H58q-12 0-12-12z" fill="var(--a)"/>
        <path d="M46 96l108-30v62L46 158z" fill="var(--b)"/>
        <path d="M62 56v146h12V56z" fill="#fff" opacity=".18"/>
        <text x="100" y="124" text-anchor="middle" font-family="Big Shoulders Display, sans-serif" font-weight="900" font-size="34" fill="#131417" transform="rotate(-15 100 112)">FUERZA</text>
    </svg>
<?php elseif ($cat === 'beverage') : ?>
    <svg viewBox="0 0 200 220" aria-hidden="true">
        <ellipse cx="100" cy="206" rx="40" ry="8" fill="#000" opacity=".28"/>
        <rect x="84" y="14" width="32" height="22" rx="5" fill="#131417"/>
        <path d="M82 36h36l2 18q16 10 16 32v106q0 12-12 12H76q-12 0-12-12V86q0-22 16-32z" fill="var(--a)"/>
        <path d="M64 110q18-16 36 0t36 0v54q-18 16-36 0t-36 0z" fill="var(--b)"/>
        <path d="M76 70v126" stroke="#fff" stroke-width="8" stroke-linecap="round" opacity=".3"/>
        <circle cx="116" cy="90" r="4" fill="#fff" opacity=".6"/><circle cx="108" cy="182" r="6" fill="#fff" opacity=".4"/>
    </svg>
<?php elseif ($cat === 'accessory') : ?>
    <svg viewBox="0 0 200 220" aria-hidden="true">
        <ellipse cx="102" cy="204" rx="60" ry="9" fill="#000" opacity=".28"/>
        <g transform="rotate(-9 100 110)">
            <path d="M58 196V104q0-10 10-10t10 10V62q0-10 10-10t10 10v-10q0-10 10-10t10 10v16q0-9 10-9t10 9v56l12-18q8-10 16-4t2 18l-26 56v30z" fill="var(--a)"/>
            <path d="M58 166h78v30H58z" fill="#131417"/>
            <path d="M78 104v30M98 62v60M118 68v54" stroke="var(--b)" stroke-width="6" stroke-linecap="round"/>
        </g>
    </svg>
<?php else : ?>
    <svg viewBox="0 0 200 220" aria-hidden="true">
        <ellipse cx="100" cy="204" rx="58" ry="8" fill="#000" opacity=".28"/>
        <path d="M70 30l-48 26 16 42 22-8v108h80V90l22 8 16-42-48-26q-8 18-30 18T70 30z" fill="var(--a)"/>
        <path d="M60 128l80-34v20l-80 34z" fill="var(--b)"/>
        <text x="100" y="178" text-anchor="middle" font-family="Big Shoulders Display, sans-serif" font-weight="900" font-size="28" fill="var(--b)">FORJA</text>
    </svg>
<?php endif; ?>
